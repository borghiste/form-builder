<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use Illuminate\Http\Request;

use App\Services\VerifyUserService;
use App\Models\User;
use App\Services\LoginService;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use App\Services\RegistrationService;
use App\Mail\WelcomeEmail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;



class AuthController extends Controller
{
 
    private RegistrationService $registrationService;
    private LoginService $loginService;
    private VerifyUserService $verifyUserService;

    public function __construct()
    {
        $this->registrationService = new RegistrationService();
        $this->loginService = new LoginService();
        $this->verifyUserService = new verifyUserService();
    }
  

    public function  registerUser(Request $request)
    {
        $validated = $request->validate([
            'organization_name' => 'required|string|max:255',
            'owner_name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'accepted_terms' => 'required|boolean|accepted',
            'password' => [
                'required',
                'string',
                'confirmed',
                Password::min(8)
                    ->letters()
                    ->mixedCase()
                    ->numbers()
                    ->symbols()
                    ->uncompromised(),
            ],
        ]);

        try {
            $result = $this->registrationService->registration($validated);

            return response()->json([
                'message' => 'Registration successful. Please check your email for verification.',
                'organization' => $result['organization'],
                'user' => $result['user'],
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Registration failed. Please try again later.',
            ], 500);
        }

    }

    public function verifyUser(Request $request, User $user)
    {
        return $this->verifyUserService->verifyUser($request, $user);
       
    }

    public function requestNewMagicLink(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
        ]);

        $user = User::where('email', $validated['email'])->first();

        if ($user) {
            $magicLink = URL::temporarySignedRoute(
                'verify.email',
                now()->addMinutes(60),
                [
                    'user' => $user->id,
                    'tag' => $user->last_login_at?->timestamp ?? 0,
                ]
            );

            Mail::to($user->email)
                ->queue(new WelcomeEmail($user->name, $magicLink));
        }

        return response()->json([
            'message' => 'New magic link sent to your email.',
        ], 200);
    }

    public function getAuthenticatedUser(Request $request)
    {
        $user = $request->user()?->load('organization');

        if (!$user) {
            return response()->json(['message' => 'No authenticated user'], 401);
        }

        return response()->json([
            'message' => 'Authenticated user retrieved successfully',
            'user' => $user,
            'organization' => $user->organization,
        ], 200);
    }



    public function login(Request $request)
    {
        try {
            //valiidate the incoming request data to ensure that the email and password fields are present and correctly formatted. If the validation fails, a ValidationException will be thrown, which is caught in the catch block to return a JSON response with the validation errors and a 422 status code.
            $credentials = $request->validate([
                'email' => 'required|email',
                'password' => 'required|string|min:8',
            ]);

            $result = $this->loginService->login($request, $credentials);

            return response()->json([
                'message' => 'Login successful',
                'user' => $result['user'],
                'organization' => $result['organization']
            ], 200);
            
        } 
        catch (ValidationException $e) {
            return response()->json(['message' => $e->getMessage(), 'errors' => $e->errors()], 422);
        }

        catch (AuthenticationException $e) {
            return response()->json(['message' => $e->getMessage()], 401);
        }

        

      
        
    }

    public function logout(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();


        return response()->json(['message' => 'Logout successful'], 200);
    }

}

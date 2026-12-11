<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Models\User;
use App\Services\RegistrationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class RegisterController extends Controller
{
    public function __construct(
        protected RegistrationService $registrationService
    ) {}

    
    public function register(Request $request)
    {
        $data = $request->validate([
            'organization_name' => 'required|string|max:255',
            'owner_name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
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
            'plan' => 'nullable|string|in:free,pro,enterprise',
        ]);

        try {
            
            $result = $this->registrationService->registration($data);

            return response()->json([
                'message' => 'Registration successful. Please check your email for verification.',
                'organization' => $result['organization'],
                'user' => $result['user'],
            ]);
        } catch (\Throwable $e) {
            return response()->json(['message' => 'Registration failed. Please try again later.'], 500);
        }
    }

    public function registerInvitation(Request $request)
    {
        $validated = $request->validate([
            'token' => 'required|string',
            'name' => 'required|string',
            'email' => 'required|email|unique:users,email',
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
            'accepted_terms' => 'required|boolean|accepted',
        ]);

        $user = DB::transaction(function () use ($validated) {
            $invitation = Invitation::where('token', hash('sha256', $validated['token']))
                ->where('status', 'pending')
                ->lockForUpdate()
                ->first();

            if (!$invitation) {
                abort(422, 'Invitation not found or already used.');
            }

            if (!$invitation->expires_at || $invitation->expires_at->isPast()) {
                abort(422, 'Invitation expired');
            }

            if (strtolower($invitation->email) !== strtolower($validated['email'])) {
                abort(422, "Email doesn't match the invitation.");
            }

            $user = User::create([
                'organization_id' => $invitation->organization_id,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => $invitation->role,
                'is_active' => true,
                'invited_by' => $invitation->invited_by,
                'email_verified_at' => now(),
            ]);

            $invitation->update([
                'user_id' => $user->id,
                'status' => 'accepted',
                'accepted_at' => now(),
            ]);

            return $user;
        });

        return response()->json([
            'message' => 'Registration successful.',
            'user' => $user,
        ], 201);
    }
}
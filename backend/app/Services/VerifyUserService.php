<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class VerifyUserService
{

    public function verifyUser(Request $request, User $user)
    {
        $user = DB::transaction(function () use ($request, $user) {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $expectedTag = $lockedUser->last_login_at?->timestamp ?? 0;

            if ((string) $request->query('tag') !== (string) $expectedTag) {
                abort(403, 'Link is not valid');
            }

            $lockedUser->update([
                'last_login_at' => now(),
                'email_verified_at' => now(),
            ]);

            return $lockedUser;
        });

        Auth::login($user);

        $subdomain = $user->organization->subdomain; 
        $url = config('app.frontend_url') . '/' . $subdomain. '/forms';
        
        return redirect()->away($url);
    }
}
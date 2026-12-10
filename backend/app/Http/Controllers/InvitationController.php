<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Invitation;
use App\Services\SendInvitationsService;


class InvitationController extends Controller
{
   private SendInvitationsService $sendInvitationService;
    public function __construct()
    {
        $this->sendInvitationService = new SendInvitationsService();

    }
public function getInvitations(Request $request)
{
    $user = $request->user();
   
    
    $invitations = Invitation::where('organization_id', $user->organization_id)->get();
        
    return response()->json($invitations);
}

public function sendInvitations(Request $request)
 {
 

    $validated = $request->validate([
        'invitations' => 'required|array',
        'invitations.*.email' => 'required|email',
        'invitations.*.role' => 'required|required|in:admin,user',
        'invitations.*.message' => 'nullable|string'
    ]);



    return $this->sendInvitationService->sendInvitations($validated['invitations'],
$request->user());

    

}


public function acceptInvitation(Request $request)
{
    $plainToken = $request->route('token')
        ?? $request->query('token')
        ?? $request->input('token');

    if (!$plainToken) {
        abort(404);
    }

    $invitation = Invitation::where(
        'token',
        hash('sha256', $plainToken)
    )->first();

    if (!$invitation) {
        abort(404);
    }

    if ($invitation->status === 'accepted') {
        abort(422, 'This invitation has already been accepted.');
    }

    if (!$invitation->expires_at || $invitation->expires_at->isPast()) {
        abort(422, 'Invitation expired');
    }

    $frontendUrl = rtrim(
        config('app.frontend_url') ?: config('app.url'),
        '/'
    );

    return redirect(
        $frontendUrl
        . '/signup?email=' . urlencode($invitation->email)
        . '#token=' . urlencode($plainToken)
    );
}

}
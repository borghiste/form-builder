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
    abort_unless(
        $user->canManageTeam(),
        403,
        'Only organization owners and admins can view invitations.'
    );
    
    $invitations = Invitation::where('organization_id', $user->organization_id)->get();
        
    return response()->json($invitations);
}

public function sendInvitations(Request $request)
 {
    abort_unless(
        $request->user()->canManageTeam(),
        403,
        'Only organization owners and admins can send invitations.'
    );

    $validated = $request->validate([
        'invitations' => 'required|array',
        'invitations.*.email' => 'required|email',
        'invitations.*.role' => 'required|string',
        'invitations.*.message' => 'nullable|string'
    ]);



    return $this->sendInvitationService->sendInvitations($validated['invitations'],
$request->user());

    

}

public function acceptInvitation(string $token, Request $request)
{
    $invitation = Invitation::where('token', $token)->firstOrFail();

    if ($invitation->accepted_at !== null || $invitation->status === 'accepted') {
        return response()->json([
            'message' => 'This invitation has already been accepted.'
        ], 422);
    }

    if (!$invitation->expires_at || $invitation->expires_at->isPast()) {
        return response()->json([
            'message' => 'Invitation expired'
        ], 422);
    }

    if ($request->isMethod('post')) {
        $invitation->markAsAccepted();

        return response()->json([
            'message' => 'Invitation accepted successfully.',
            'redirect_to' => rtrim(config('app.frontend_url') ?: config('app.url'), '/') . '/signup?token=' . urlencode($invitation->token),
            'invitation' => [
                'email' => $invitation->email,
                'role' => $invitation->role,
            ],
        ], 200);
    }

    $frontendUrl = rtrim(config('app.frontend_url') ?: config('app.url'), '/');

    return redirect($frontendUrl . '/signup?token=' . urlencode($invitation->token) . '&email=' . urlencode($invitation->email));
}


}
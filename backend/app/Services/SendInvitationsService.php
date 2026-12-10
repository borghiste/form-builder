<?php
namespace App\Services;

use App\Models\Invitation;
use Illuminate\Support\Facades\Mail;
use App\Mail\InvitationMail;

class SendInvitationsService
{
    public function sendInvitations(array $invitations, $invitedBy): void
    {

        foreach ($invitations as $item) {
            $plainToken = Invitation::generateToken();
            $invitation = Invitation::create([
                'organization_id' => $invitedBy->organization_id,
                'invited_by'      => $invitedBy->id,
                'user_id'         => $invitedBy->id,
                'email'           => $item['email'],
                'role'            => $item['role'],
                'message'         => $item['message'] ?? null,
                'status'          => 'pending',
                'token'           => hash('sha256', $plainToken),
                'expires_at'      => now()->addDays(7),
            ]);

            $frontendUrl = rtrim(config('app.frontend_url'), '/');
            $invitationLink = $frontendUrl . '/signup?email=' . urlencode($invitation->email)
                . '#token=' . urlencode($plainToken);


            Mail::to($invitation->email)->queue(new InvitationMail(
                invitedBy: $invitedBy->name ?? $invitedBy->email,
                role: $item['role'],
                invitationMessage: $item['message'] ?? null,
                invitationLink: $invitationLink
            ));
        }
    }
}
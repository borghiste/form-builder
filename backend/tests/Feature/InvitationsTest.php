<?php

namespace Tests\Feature;

use App\Mail\InvitationMail;
use App\Models\Invitation;
use App\Models\User;
use App\Services\SendInvitationsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class InvitationsTest extends TestCase
{
    use RefreshDatabase;

    private const SEND_INVITATIONS_ROUTE = '/api/invitations/sendinvite';
    private const INVITATION_EMAIL = 'member@example.com';
    private const FRONTEND_URL = 'http://localhost:5173';
    private const PLAIN_TOKEN = 'valid-token-abc123';
    private const TEST_PASSWORD = 'G7#mK2!pQ9$vL4@';

    public function test_owner_can_send_invitations(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);

        $this->actingAs($owner)
            ->postJson(self::SEND_INVITATIONS_ROUTE, [
                'invitations' => [
                    ['email' => self::INVITATION_EMAIL, 'role' => 'user'],
                ],
            ])
            ->assertOk();

        $this->assertDatabaseHas('invitations', [
            'email' => self::INVITATION_EMAIL,
            'invited_by' => $owner->id,
        ]);
    }

    public function test_user_cannot_send_invitations(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->postJson(self::SEND_INVITATIONS_ROUTE, [
                'invitations' => [
                    ['email' => self::INVITATION_EMAIL, 'role' => 'user'],
                ],
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('invitations', [
            'email' => self::INVITATION_EMAIL,
        ]);
    }

    public function test_sending_an_invitation_creates_it_for_the_authenticated_user(): void
    {
        $user = User::factory()->create(['role' => 'owner']);

        $this->actingAs($user)
            ->postJson(self::SEND_INVITATIONS_ROUTE, [
                'invitations' => [
                    [
                        'email' => 'invitee@example.com',
                        'role' => 'user',
                        'message' => 'Welcome!',
                    ],
                ],
            ])
            ->assertOk();

        $this->assertDatabaseHas('invitations', [
            'email' => 'invitee@example.com',
            'role' => 'user',
            'message' => 'Welcome!',
            'invited_by' => $user->id,
        ]);
    }

    public function test_invitation_email_link_includes_invitee_email_and_token(): void
    {
        Mail::fake();
        $owner = User::factory()->create(['role' => 'owner']);

        app(SendInvitationsService::class)->sendInvitations([
            ['email' => self::INVITATION_EMAIL, 'role' => 'user'],
        ], $owner);

        Mail::assertQueued(InvitationMail::class, function (InvitationMail $mail): bool {
            $query = [];
            parse_str((string) parse_url($mail->invitationLink, PHP_URL_QUERY), $query);

            return ($query['email'] ?? null) === self::INVITATION_EMAIL
                && str_contains($mail->invitationLink, '#token=');
        });
    }

    public function test_admin_can_list_organization_invitations_without_tokens(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $invitation = Invitation::factory()->create([
            'organization_id' => $admin->organization_id,
            'token' => 'private-invitation-token',
        ]);

        $this->actingAs($admin)
            ->getJson('/api/invitations')
            ->assertOk()
            ->assertJsonFragment(['email' => $invitation->email])
            ->assertJsonMissingPath('0.token');
    }

    public function test_user_cannot_list_invitations(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->getJson('/api/invitations')
            ->assertForbidden();
    }

    public function test_valid_invitation_token_redirects_to_signup(): void
    {
        $user = User::factory()->create();
        $invitation = $this->createInvitationWithPlainToken(self::PLAIN_TOKEN, [
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->postJson('/api/invitations/' . self::PLAIN_TOKEN . '/accept')
            ->assertRedirect($this->signupUrl($invitation, self::PLAIN_TOKEN));
    }

    public function test_invalid_invitation_token_returns_not_found(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/invitations/unknown-token/accept')
            ->assertNotFound();
    }

    public function test_already_accepted_invitation_cannot_be_accepted_again(): void
    {
        $user = User::factory()->create();
        $this->createInvitationWithPlainToken(self::PLAIN_TOKEN, [
            'user_id' => $user->id,
            'status' => 'accepted',
            'accepted_at' => now(),
        ]);

        $this->actingAs($user)
            ->postJson('/api/invitations/' . self::PLAIN_TOKEN . '/accept')
            ->assertUnprocessable()
            ->assertJson(['message' => 'This invitation has already been accepted.']);
    }

    public function test_expired_invitation_token_is_rejected(): void
    {
        $user = User::factory()->create();
        $this->createInvitationWithPlainToken('expired-token', [
            'user_id' => $user->id,
            'expires_at' => now()->subDay(),
        ]);

        $this->actingAs($user)
            ->postJson('/api/invitations/expired-token/accept')
            ->assertUnprocessable()
            ->assertJson(['message' => 'Invitation expired']);
    }

    public function test_signed_invitation_link_redirects_without_accepting_invitation(): void
    {
        $invitation = $this->createInvitationWithPlainToken(self::PLAIN_TOKEN, [
            'email' => 'invitee@example.com',
        ]);
        $signedUrl = URL::temporarySignedRoute(
            'invitations.accept',
            now()->addDays(2),
            ['token' => self::PLAIN_TOKEN],
        );

        $this->get($signedUrl)
            ->assertRedirect($this->signupUrl($invitation, self::PLAIN_TOKEN));

        $this->assertDatabaseHas('invitations', [
            'id' => $invitation->id,
            'status' => 'pending',
        ]);
    }

    public function test_registration_with_invalid_token_is_rejected(): void
    {
        $this->postJson('/api/register-invitation', [
            'token' => 'unknown-token',
            'email' => 'invitee@example.com',
            'name' => 'Invitee',
            'password' => self::TEST_PASSWORD,
            'password_confirmation' => self::TEST_PASSWORD,
            'accepted_terms' => true,
        ])
            ->assertUnprocessable()
            ->assertJson(['message' => 'Invitation not found or already used.']);
    }

    public function test_registration_with_wrong_email_is_rejected(): void
    {
        $this->createInvitationWithPlainToken(self::PLAIN_TOKEN, [
            'email' => 'right@example.com',
        ]);

        $this->postJson('/api/register-invitation', [
            'token' => self::PLAIN_TOKEN,
            'email' => 'wrong@example.com',
            'name' => 'Invitee',
            'password' => self::TEST_PASSWORD,
            'password_confirmation' => self::TEST_PASSWORD,
            'accepted_terms' => true,
        ])
            ->assertUnprocessable()
            ->assertJson(['message' => "Email doesn't match the invitation."]);
    }

    public function test_registration_rejects_expired_invitation(): void
    {
        $this->createInvitationWithPlainToken(self::PLAIN_TOKEN, [
            'email' => 'invitee@example.com',
            'expires_at' => now()->subDay(),
        ]);

        $this->postJson('/api/register-invitation', [
            'token' => self::PLAIN_TOKEN,
            'email' => 'invitee@example.com',
            'name' => 'Invitee',
            'password' => self::TEST_PASSWORD,
            'password_confirmation' => self::TEST_PASSWORD,
            'accepted_terms' => true,
        ])
            ->assertUnprocessable()
            ->assertJson(['message' => 'Invitation expired']);
    }

    public function test_registration_with_valid_invitation_creates_user_and_accepts_invitation(): void
    {
        $email = 'invitee@example.com';
        $invitation = $this->createInvitationWithPlainToken(self::PLAIN_TOKEN, [
            'email' => $email,
        ]);

        $this->postJson('/api/register-invitation', [
            'token' => self::PLAIN_TOKEN,
            'email' => $email,
            'name' => 'New Member',
            'password' => self::TEST_PASSWORD,
            'password_confirmation' => self::TEST_PASSWORD,
            'accepted_terms' => true,
        ])
            ->assertCreated()
            ->assertJsonPath('message', 'Registration successful.')
            ->assertJsonStructure(['message', 'user' => ['id', 'name', 'email']]);

        $this->assertDatabaseHas('users', [
            'email' => $email,
            'organization_id' => $invitation->organization_id,
        ]);
        $this->assertNotNull($invitation->fresh()->accepted_at);
        $this->assertSame('accepted', $invitation->fresh()->status);
    }

    public function test_invitation_acceptance_flow_completes_only_after_valid_registration(): void
    {
        $inviter = User::factory()->create();
        $email = 'newmember@example.com';
        $invitation = $this->createInvitationWithPlainToken('flow-token-123', [
            'organization_id' => $inviter->organization_id,
            'invited_by' => $inviter->id,
            'user_id' => $inviter->id,
            'email' => $email,
            'role' => 'user',
        ]);
        $signedUrl = URL::temporarySignedRoute(
            'invitations.accept',
            now()->addDays(7),
            ['token' => 'flow-token-123'],
        );

        $this->get($signedUrl)
            ->assertRedirect($this->signupUrl($invitation, 'flow-token-123'));

        $this->assertDatabaseHas('invitations', [
            'id' => $invitation->id,
            'status' => 'pending',
        ]);

        $this->postJson('/api/register-invitation', [
            'token' => 'flow-token-123',
            'name' => 'New Member',
            'email' => $email,
            'password' => self::TEST_PASSWORD,
            'password_confirmation' => self::TEST_PASSWORD,
            'accepted_terms' => true,
        ])
            ->assertCreated()
            ->assertJsonPath('user.email', $email)
            ->assertJsonPath('user.organization_id', $invitation->organization_id);

        $newUser = User::where('email', $email)->firstOrFail();

        $this->assertDatabaseHas('invitations', [
            'id' => $invitation->id,
            'status' => 'accepted',
            'user_id' => $newUser->id,
        ]);
    }

    private function createInvitationWithPlainToken(
        string $plainToken,
        array $attributes = [],
    ): Invitation {
        return Invitation::factory()->create(array_merge($attributes, [
            'token' => hash('sha256', $plainToken),
        ]));
    }

    private function signupUrl(Invitation $invitation, string $plainToken): string
    {
        return self::FRONTEND_URL
            . '/signup?email=' . urlencode($invitation->email)
            . '#token=' . urlencode($plainToken);
    }
}

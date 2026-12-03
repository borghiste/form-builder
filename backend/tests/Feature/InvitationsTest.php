<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use App\Models\User;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;
use App\Models\Invitation;

class InvitationsTest extends TestCase
{
    public const ROUTE = '/api/invitations/sendinvite';
    public const INVITATIONS_EMAIL = 'member@example.com';
    /**
     * A basic feature test example.
     */

     use RefreshDatabase;
    public function test_send_invitations(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        

        $data = [
            'invitations' => [
                [
                'email' => 'ter@jhg.u',
                'role' => 'user',
                'message' => 'ciao'
                ]
            ]
            ];
        $response = $this->postJson(self::ROUTE, $data);

        $response->assertStatus(200);

        $this->assertDatabaseHas('invitations', [
            'email' => 'ter@jhg.u',
            'role' => 'user',
            'message' => 'ciao',
            'invited_by' => $user->id
        ]);
    }

    public function test_owner_can_send_invitations(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);

        $this->actingAs($owner)
            ->postJson(self::ROUTE, [
                'invitations' => [
                    ['email' => self::INVITATIONS_EMAIL, 'role' => 'user'],
                ],
            ])
            ->assertOk();

        $this->assertDatabaseHas('invitations', [
            'email' => self::INVITATIONS_EMAIL,
            'invited_by' => $owner->id,
        ]);
    }

    public function test_user_cannot_send_invitations(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->postJson(self::ROUTE, [
                'invitations' => [
                    ['email' => self::INVITATIONS_EMAIL, 'role' => 'user'],
                ],
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('invitations', [
            'email' => self::INVITATIONS_EMAIL,
        ]);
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




    // TEST 1: caso felice — token valido
    public function test_accept_invitation_with_valid_token(): void

    {
        $user = User::factory()->create();
        $invitation = Invitation::factory()->create([
            'token' => 'valid-token-abc123',
            'user_id' => $user->id
        ]);

        $response = $this->actingAs($user)->postJson("/api/invitations/{$invitation->token}/accept");

        $response->assertStatus(200);
    }

    // // TEST 2: token inesistente → 404
     public function test_accept_invitation_with_invalid_token_returns_404(): void
     {
        $user = User::factory()->create();
        
         $response = $this->actingAs($user)->postJson('/api/invitations/token-che-non-esiste/accept');

         $response->assertStatus(404);
     }

     // TEST 3: verifica che l'invito sia marcato come accettato nel DB
     public function test_invitation_is_marked_as_accepted_in_database(): void
     {
        $user = User::factory()->create();

         $invitation = Invitation::factory()->create([
             'token'      => 'valid-token-abc123',
             'accepted_at' => null,
         ]);

         $this->actingAs($user)->postJson("/api/invitations/{$invitation->token}/accept");

         $this->assertNotNull($invitation->fresh()->accepted_at);
     }

     // TEST 4: accettare due volte lo stesso invito → 422 o 409
     public function test_cannot_accept_already_accepted_invitation(): void
     {
            $user = User::factory()->create();
         $invitation = Invitation::factory()->create([
             'token'       => 'already-used-token',
             'accepted_at' => now(),
         ]);

         $response = $this->actingAs($user)->postJson("/api/invitations/{$invitation->token}/accept");

         $response->assertStatus(422);
     }

     // TEST 5: token scaduto → 422
public function test_expired_token_is_rejected(): void
{
    $user = User::factory()->create();
    $invitation = Invitation::factory()->create([
        'token'      => 'expired-token',
        'user_id'    => $user->id,
        'status'     => 'pending',
        'expires_at' => now()->subDay(),
    ]);

    $this->actingAs($user)
         ->postJson('/api/invitations/expired-token/accept')
         ->assertStatus(422)
         ->assertJson(['message' => 'Invitation expired']);
}

 // TEST 6: accettazione restituisce redirect e dati invitation
 public function test_acceptance_returns_redirect_to_register(): void
 {
     $user = User::factory()->create();
     $invitation = Invitation::factory()->create([
         'token'   => 'valid-token-abc123',
         'user_id' => $user->id,
         'status'  => 'pending',
         'email'   => 'invitato@example.com',
     ]);

     $this->actingAs($user)
          ->postJson('/api/invitations/valid-token-abc123/accept')
          ->assertStatus(200)
          ->assertJsonStructure([
              'message',
              'redirect_to',
              'invitation' => ['email', 'role'],
          ]);
 }

  // TEST 7: registrazione con email sbagliata → 403
  public function test_registration_with_wrong_email_is_rejected(): void
  {

  $rightEmail = 'giusto@example.com';
  
      Invitation::factory()->create([
          'token'    => 'valid-token',
          'status'   => 'pending',
          'email'    => $rightEmail,
          'expires_at' => now()->addDays(2),
      ]);

      $user = User::factory()->create();

      $this->postJson('api/register-invitation', [
          'token'    => 'valid-token',
          'email'    => 'sbagliato@example.com',
          'name'     => 'Mario',
          'password' => 'G7#mK2!pQ9$vL4@',
          'password_confirmation' => 'G7#mK2!pQ9$vL4@',
      ])
      ->assertStatus(422)
      ->assertJson(['message' => "Email doesn't match the invitation."]);
  }

 // TEST 8: registrazione corretta → utente creato
 public function test_registration_with_correct_email_creates_user(): void
 {
    $rightEmail = 'giusto@example.com';
     Invitation::factory()->create([
         'token'    => 'valid-token',
         
         'email'    => $rightEmail,
         'expires_at' => now()->addDays(2),
     ]);

     $this->postJson('/api/register-invitation', [
         'token'    => 'valid-token',
         'email'    => 'giusto@example.com',
         'name'     => 'Mario Rossi',
         'password' => 'G7#mK2!pQ9$vL4@',
         'password_confirmation' => 'G7#mK2!pQ9$vL4@',
     ])
     ->assertStatus(201)
     ->assertJsonStructure(['user' => ['id', 'name', 'email']]);

     $this->assertDatabaseHas('users', ['email' => 'giusto@example.com']);
 }

 public function test_invitation_link_redirects_without_marking_it_accepted(): void
 {
     $invitation = Invitation::factory()->create([
         'token' => 'link-token-123',
         'status' => 'pending',
         'expires_at' => now()->addDays(2),
         'email' => 'invitee@example.com',
     ]);

     $url = URL::temporarySignedRoute(
        'invitations.accept',
        now()->addDays(2),
        ['token' => $invitation->token]
    );

    $this->from('/')->get($url)
        ->assertRedirectContains('/signup?token=' . $invitation->token)
        ->assertStatus(302);

     $this->assertDatabaseHas('invitations', [
         'token' => 'link-token-123',
         'status' => 'pending',
     ]);
 }

 public function test_registration_requires_a_pending_valid_invitation(): void
 {
     $invitation = Invitation::factory()->create([
         'token' => 'pending-valid-token',
         'status' => 'pending',
         'email' => 'giusto@example.com',
         'expires_at' => now()->subDay(),
     ]);

     $this->postJson('/api/register-invitation', [
         'token' => 'pending-valid-token',
         'email' => 'giusto@example.com',
         'name' => 'Luigi Verdi',
         'password' => 'G7#mK2!pQ9$vL4@',
         'password_confirmation' => 'G7#mK2!pQ9$vL4@',
     ])
     ->assertStatus(422)
     ->assertJson(['message' => 'Invitation expired']);
 }

 public function test_invitation_acceptance_flow_completes_registration_only_after_valid_signup(): void
 {
     $inviter = User::factory()->create();
     $invitation = Invitation::factory()->create([
         'organization_id' => $inviter->organization_id,
         'invited_by' => $inviter->id,
         'user_id' => $inviter->id,
         'email' => 'newmember@example.com',
         'role' => 'user',
         'status' => 'pending',
         'token' => 'flow-token-123',
         'expires_at' => now()->addDays(3),
         'accepted_at' => null,
     ]);

     $signedUrl = URL::temporarySignedRoute(
         'invitations.accept',
         now()->addDays(3),
         ['token' => $invitation->token]
     );

     $this->get($signedUrl)
         ->assertRedirectContains('/signup?token=' . $invitation->token)
         ->assertStatus(302);

     $this->assertDatabaseHas('invitations', [
         'token' => 'flow-token-123',
         'status' => 'pending',
     ]);

     $this->postJson('/api/register-invitation', [
         'token' => 'flow-token-123',
         'name' => 'New Member',
         'email' => 'newmember@example.com',
         'password' => 'G7#mK2!pQ9$vL4@',
         'password_confirmation' => 'G7#mK2!pQ9$vL4@',
     ])->assertStatus(201)
       ->assertJsonPath('user.email', 'newmember@example.com')
       ->assertJsonPath('user.organization_id', $invitation->organization_id);

     $this->assertDatabaseHas('users', [
         'email' => 'newmember@example.com',
         'organization_id' => $invitation->organization_id,
     ]);

     $this->assertDatabaseHas('invitations', [
         'token' => 'flow-token-123',
         'status' => 'accepted',
         'user_id' => User::where('email', 'newmember@example.com')->first()->id,
     ]);
 }
}

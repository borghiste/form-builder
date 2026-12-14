<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InsertNewFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_insert_new_form(): void

    {
        $formName = 'Test Form';
        $organization = Organization::create([
            'name' => 'Acme Organization',
            'subdomain' => 'acme-organization',
            'slug' => 'acme-organization',
        ]);

        $user = User::create([
            'organization_id' => $organization->id,
            'name' => 'John Doe',
            'email' => 'john@acme.com',
            'password' => Hash::make('password123'),
            'role' => 'owner',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $newFormData = [
            'name' => $formName,
            'description' => 'This is a test form',
            'form_fields' => [
                [
                    'label' => 'Field 1',
                    'type' => 'text',
                    'required' => true,
                ],
                [
                    'label' => 'Field 2',
                    'type' => 'number',
                    'required' => false,
                ],
                [
                    'label' => 'Country',
                    'type' => 'select',
                    'required' => true,
                    'options' => [['label' => 'Italy', 'value' => 'IT']],
                ],
            ],
        ];

        $this->actingAs($user, 'sanctum');

        $response = $this->postJson('/api/forms', $newFormData);

        $response
            ->assertOk()
            ->assertJsonPath('message', 'form created successfully')
            ->assertJsonPath('form.name', $formName)
            ->assertJsonPath(
                'form.form_fields.2.options',
                [['label' => 'Italy', 'value' => 'IT']],
            );

        $formId = $response->json('form.id');

        $this->assertDatabaseHas('forms', [
            'id' => $formId,
            'name' => $formName,
            'description' => 'This is a test form',
        ]);

        $this->assertDatabaseHas('form_fields', [
            'form_id' => $formId,
            'label' => 'Field 1',
            'type' => 'text',
            'required' => true,
        ]);

        $this->assertDatabaseHas('form_fields', [
            'form_id' => $formId,
            'label' => 'Field 2',
            'type' => 'number',
            'required' => false,
        ]);
    }

    public function test_user_cannot_create_a_form(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $this->actingAs($user, 'sanctum');

        $this->postJson('/api/forms', [
            'name' => 'User form',
            'form_fields' => [['label' => 'Name', 'type' => 'text']],
        ])->assertForbidden();

        $this->assertDatabaseMissing('forms', ['name' => 'User form']);
    }
}


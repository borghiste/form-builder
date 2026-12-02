<?php

namespace Tests\Feature;

use App\Models\Form;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    private User $userA;
    private Form $formB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->userA = User::factory()->create(['role' => 'admin']);

        $this->formB = Form::factory()->create([
            'organization_id' => Organization::factory()->create()->id,
        ]);

        $this->actingAs($this->userA, 'sanctum');
    }

    public function test_scope_hides_other_organization_forms(): void
    {
        $this->assertNull(Form::find($this->formB->id));
        $this->assertSame(0, Form::count());
    }

    public function test_user_cannot_read_form_of_another_organization(): void
    {
        $this->getJson("/api/forms/{$this->formB->id}")->assertStatus(404);
    }

    public function test_user_cannot_delete_form_of_another_organization(): void
    {
        $this->deleteJson("/api/forms/{$this->formB->id}")->assertStatus(404);

        $this->assertDatabaseHas('forms', ['id' => $this->formB->id]);
    }

    public function test_user_can_read_and_delete_own_form(): void
    {
        $own = Form::factory()->create([
            'organization_id' => $this->userA->organization_id,
        ]);

        $this->getJson("/api/forms/{$own->id}")->assertOk();
        $this->deleteJson("/api/forms/{$own->id}")->assertOk();

        $this->assertDatabaseMissing('forms', ['id' => $own->id]);
    }
}
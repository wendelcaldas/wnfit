<?php

namespace Tests\Feature;

use App\Models\Organizacao;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffWelcome2027Test extends TestCase
{
    use RefreshDatabase;

    public function test_staff_welcome_is_personal_persistent_and_limited_to_2027(): void
    {
        $this->travelTo(now()->setDate(2027, 1, 2));
        $organization = Organizacao::create(['nome_fantasia' => 'Studio', 'slug' => 'welcome-staff', 'tipo' => 'studio', 'ativa' => true]);
        $teacher = User::factory()->create();
        $other = User::factory()->create();
        $teacher->organizacoes()->attach($organization, ['papel' => 'admin', 'status' => 'ativo']);
        $this->postJson('/api/welcome-2027/seen')->assertUnauthorized();
        $this->actingAs($other)->postJson('/api/welcome-2027/seen')->assertForbidden();
        $this->actingAs($teacher)->getJson('/api/me')->assertJsonPath('user.showWelcome2027', true);
        $this->travelTo(now()->setYear(2028));
        $this->getJson('/api/me')->assertJsonPath('user.showWelcome2027', false);
        $this->travelTo(now()->setYear(2027));
        $this->postJson('/api/welcome-2027/seen', ['user_id' => $other->id])->assertNoContent();
        $seen = $teacher->fresh()->welcome_2027_seen_at;
        $this->assertNotNull($seen);
        $this->assertNull($other->fresh()->welcome_2027_seen_at);
        $this->travel(1)->days();
        $this->postJson('/api/welcome-2027/seen')->assertNoContent();
        $this->assertEquals($seen, $teacher->fresh()->welcome_2027_seen_at);
        $this->actingAs($teacher->fresh())->getJson('/api/me')->assertJsonPath('user.showWelcome2027', false);
    }
}

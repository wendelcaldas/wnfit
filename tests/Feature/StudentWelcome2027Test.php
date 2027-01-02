<?php

namespace Tests\Feature;

use App\Models\Aluno;
use App\Models\Organizacao;
use App\Models\StudentAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentWelcome2027Test extends TestCase
{
    use RefreshDatabase;

    public function test_welcome_is_once_per_account_and_only_during_2027(): void
    {
        $this->travelTo(now()->setDate(2027, 1, 2));
        $organization = Organizacao::create(['nome_fantasia' => 'Studio', 'slug' => 'welcome', 'tipo' => 'studio', 'ativa' => true]);
        $student = Aluno::create(['organizacao_id' => $organization->id, 'nome' => 'Wendell', 'status' => 'ativo']);
        $account = StudentAccount::create(['aluno_id' => $student->id, 'username' => 'welcome', 'password' => 'WelcomeTest123!', 'must_change_password' => false, 'credential_version' => 1]);
        $this->postJson('/api/student/welcome-2027/seen')->assertUnauthorized();
        $this->actingAs($account, 'student')->withSession(['student_credential_version' => 1]);
        $this->getJson('/api/student/me')->assertJsonPath('student.showWelcome2027', true);
        $this->travelTo(now()->setYear(2028));
        $this->getJson('/api/student/me')->assertJsonPath('student.showWelcome2027', false);
        $this->travelTo(now()->setYear(2027));
        $account->update(['must_change_password' => true]);
        $this->getJson('/api/student/me')->assertJsonPath('student.showWelcome2027', false);
        $account->update(['must_change_password' => false]);
        $this->postJson('/api/student/welcome-2027/seen', ['aluno_id' => 999])->assertNoContent();
        $seen = $account->fresh()->welcome_2027_seen_at;
        $this->assertNotNull($seen);
        $this->travel(1)->days();
        $this->postJson('/api/student/welcome-2027/seen')->assertNoContent();
        $this->assertEquals($seen, $account->fresh()->welcome_2027_seen_at);
        $this->actingAs($account->fresh(), 'student');
        $this->getJson('/api/student/me')->assertJsonPath('student.showWelcome2027', false);
    }
}

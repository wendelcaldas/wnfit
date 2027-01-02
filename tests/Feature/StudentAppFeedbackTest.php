<?php

namespace Tests\Feature;

use App\Models\Aluno;
use App\Models\Organizacao;
use App\Models\StudentAccount;
use App\Models\StudentAppFeedback;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class StudentAppFeedbackTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $slug = 'feedback'): StudentAccount
    {
        $organization = Organizacao::create(['nome_fantasia' => 'Studio', 'slug' => $slug, 'tipo' => 'studio', 'ativa' => true]);
        $student = Aluno::create(['organizacao_id' => $organization->id, 'nome' => 'Aluno '.$slug, 'status' => 'ativo']);
        return StudentAccount::create(['aluno_id' => $student->id, 'username' => $slug, 'password' => 'FeedbackTest123!', 'must_change_password' => false, 'credential_version' => 1]);
    }

    private function signIn(StudentAccount $account): void
    {
        $this->actingAs($account, 'student')->withSession(['student_credential_version' => $account->credential_version]);
    }

    public function test_feedback_requires_student_login_and_uses_only_the_authenticated_students_identity(): void
    {
        $this->getJson('/api/student/app-feedback')->assertUnauthorized();
        $this->postJson('/api/student/app-feedback', ['sentiment' => 'positive'])->assertUnauthorized();
        $account = $this->account();
        $other = $this->account('other');
        $this->signIn($account);
        $this->postJson('/api/student/app-feedback', ['sentiment' => 'positive', 'comment' => '  Gostei do aplicativo  ', 'aluno_id' => $other->aluno_id, 'organizacao_id' => $other->aluno->organizacao_id])->assertCreated();
        $this->assertDatabaseHas('student_app_feedback', ['aluno_id' => $account->aluno_id, 'organizacao_id' => $account->aluno->organizacao_id, 'comment' => 'Gostei do aplicativo', 'sentiment' => 'positive']);
        $this->assertDatabaseCount('student_app_feedback', 1);
    }

    public function test_feedback_accepts_a_suggestion_without_rating_and_validates_empty_or_invalid_input(): void
    {
        $this->signIn($this->account());
        $this->postJson('/api/student/app-feedback', ['comment' => '   '])->assertUnprocessable();
        $this->postJson('/api/student/app-feedback', ['sentiment' => 'invalid'])->assertUnprocessable();
        $this->postJson('/api/student/app-feedback', ['comment' => ['invalid']])->assertUnprocessable();
        $this->postJson('/api/student/app-feedback', ['comment' => str_repeat('x', 1001)])->assertUnprocessable();
        $this->postJson('/api/student/app-feedback', ['comment' => '0'])->assertCreated();
        $this->assertDatabaseHas('student_app_feedback', ['sentiment' => null, 'comment' => '0']);
    }

    public function test_prompt_waits_thirty_days_after_feedback_and_does_not_use_another_students_response(): void
    {
        $this->travelTo(Carbon::parse('2027-01-01 12:00:00'));
        $account = $this->account();
        $other = $this->account('other');
        StudentAppFeedback::create(['aluno_id' => $other->aluno_id, 'organizacao_id' => $other->aluno->organizacao_id, 'sentiment' => 'neutral']);
        $this->signIn($account);
        $this->getJson('/api/student/app-feedback')->assertOk()->assertJsonPath('showPrompt', true);
        $this->postJson('/api/student/app-feedback', ['sentiment' => 'neutral'])->assertCreated();
        $this->getJson('/api/student/app-feedback')->assertJsonPath('showPrompt', false);
        $this->travelTo(Carbon::parse('2027-01-30 12:00:00'));
        $this->getJson('/api/student/app-feedback')->assertJsonPath('showPrompt', false);
        $this->travelTo(Carbon::parse('2027-01-31 12:00:00'));
        $this->getJson('/api/student/app-feedback')->assertJsonPath('showPrompt', true);
    }

    public function test_repeated_submission_is_rejected_until_thirty_days_without_blocking_other_students(): void
    {
        $this->travelTo(Carbon::parse('2027-01-01 12:00:00'));
        $account = $this->account();
        $other = $this->account('other-repeat');
        $this->signIn($account);
        $this->postJson('/api/student/app-feedback', ['sentiment' => 'positive'])->assertCreated();
        $this->postJson('/api/student/app-feedback', ['sentiment' => 'negative'])->assertUnprocessable()->assertJsonValidationErrors('comment');
        $this->assertDatabaseCount('student_app_feedback', 1);
        $this->signIn($other);
        $this->postJson('/api/student/app-feedback', ['comment' => 'Uma ideia'])->assertCreated();
        $this->signIn($account);
        $this->travelTo(Carbon::parse('2027-01-31 12:00:00'));
        $this->postJson('/api/student/app-feedback', ['sentiment' => 'neutral'])->assertCreated();
        $this->assertDatabaseCount('student_app_feedback', 3);
    }

    public function test_only_explicit_wnfit_internal_staff_can_read_or_review_feedback(): void
    {
        $account = $this->account();
        $item = StudentAppFeedback::create(['aluno_id' => $account->aluno_id, 'organizacao_id' => $account->aluno->organizacao_id, 'sentiment' => 'negative', 'comment' => 'Uma sugestão']);
        $url = '/api/internal/student-feedback';
        $this->getJson($url)->assertUnauthorized();
        $owner = User::factory()->create();
        $this->actingAs($owner)->getJson($url)->assertForbidden();
        $this->patchJson($url.'/'.$item->id.'/review')->assertForbidden();
        $internal = User::factory()->create();
        $internal->forceFill(['is_wnfit_internal' => true])->save();
        $this->actingAs($internal)->getJson($url.'?status=new&sentiment=negative')->assertOk()->assertJsonPath('data.0.comment', 'Uma sugestão')->assertJsonPath('data.0.reviewed', false);
        $this->patchJson($url.'/'.$item->id.'/review')->assertOk()->assertJsonPath('reviewed', true);
        $this->getJson($url.'?status=new')->assertJsonCount(0, 'data');
        $this->getJson($url.'?status=reviewed')->assertJsonCount(1, 'data');
    }
}

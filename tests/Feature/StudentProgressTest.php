<?php

namespace Tests\Feature;

use App\Models\Aluno;
use App\Models\Organizacao;
use App\Models\StudentWorkoutPlan;
use App\Models\StudentWorkoutSession;
use App\Models\User;
use App\Services\StudentProgressService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class StudentProgressTest extends TestCase
{
    use RefreshDatabase;

    private function student(string $slug): array
    {
        $owner = User::factory()->create();
        $organization = Organizacao::create(['nome_fantasia' => 'Studio', 'slug' => $slug, 'tipo' => 'studio', 'ativa' => true]);
        $student = Aluno::create(['organizacao_id' => $organization->id, 'nome' => 'Aluno', 'status' => 'ativo']);
        $plan = StudentWorkoutPlan::create(['aluno_id' => $student->id, 'published_by' => $owner->id,
            'status' => 'ativo', 'snapshot' => ['name' => 'Ficha'], 'starts_on' => today()->subYear(), 'ends_on' => today()->addYear()]);
        return [$student, $plan];
    }

    private function createSession(Aluno $student, StudentWorkoutPlan $plan, string $date, string $status = 'completed'): StudentWorkoutSession
    {
        return StudentWorkoutSession::create(['aluno_id' => $student->id, 'student_workout_plan_id' => $plan->id,
            'day_index' => 0, 'snapshot' => ['name' => 'Treino A', 'focus' => 'Peito', 'exercises' => []],
            'progress' => [], 'status' => $status, 'started_at' => $date, 'finished_at' => $date]);
    }

    public function test_first_workout_prompt_ignores_other_students_and_unfinished_sessions(): void
    {
        $this->travelTo(Carbon::parse('2027-01-06 12:00:00'));
        [$student, $plan] = $this->student('mine');
        [$other, $otherPlan] = $this->student('other');
        $this->createSession($student, $plan, '2027-01-05 10:00:00', 'abandoned');
        $this->createSession($other, $otherPlan, '2027-01-05 10:00:00');
        \Illuminate\Support\Facades\DB::enableQueryLog();
        \Illuminate\Support\Facades\DB::flushQueryLog();
        $result = app(StudentProgressService::class)->highlight($student->id, 0, 3);
        $this->assertCount(1, \Illuminate\Support\Facades\DB::getQueryLog());
        \Illuminate\Support\Facades\DB::disableQueryLog();
        $this->assertSame('first_workout', $result['kind']);
        $this->assertSame(0, $result['count']);
    }

    public function test_first_completion_is_celebrated_today_then_uses_the_monthly_summary(): void
    {
        $this->travelTo(Carbon::parse('2027-01-06 12:00:00'));
        [$student, $plan] = $this->student('first');
        $this->createSession($student, $plan, '2027-01-06 10:00:00');
        $service = app(StudentProgressService::class);
        $this->assertSame('first_completed', $service->highlight($student->id, 1, 1)['kind']);
        $this->travelTo(Carbon::parse('2027-01-07 12:00:00'));
        $result = $service->highlight($student->id, 1, 3);
        $this->assertSame('monthly', $result['kind']);
        $this->assertSame(1, $result['count']);
    }

    public function test_monthly_total_excludes_other_months_future_sessions_and_other_students(): void
    {
        $this->travelTo(Carbon::parse('2027-01-06 12:00:00'));
        [$student, $plan] = $this->student('month');
        [$other, $otherPlan] = $this->student('other-month');
        foreach (['2026-12-31 10:00:00', '2027-01-02 10:00:00', '2027-01-05 10:00:00', '2027-01-08 10:00:00'] as $date) {
            $this->createSession($student, $plan, $date);
        }
        $this->createSession($other, $otherPlan, '2027-01-04 10:00:00');
        $service = app(StudentProgressService::class);
        $result = $service->highlight($student->id, 1, 3);
        $this->assertSame('monthly', $result['kind']);
        $this->assertSame(2, $result['count']);
        $this->travelTo(Carbon::parse('2027-02-01 12:00:00'));
        $this->assertSame('new_month', $service->highlight($student->id, 0, 3)['kind']);
    }

    public function test_weekly_frequency_has_priority_over_monthly_count_and_requires_a_goal(): void
    {
        $this->travelTo(Carbon::parse('2027-01-06 12:00:00'));
        [$student, $plan] = $this->student('weekly');
        foreach (['2027-01-04 10:00:00', '2027-01-05 10:00:00', '2027-01-06 10:00:00'] as $date) {
            $this->createSession($student, $plan, $date);
        }
        $service = app(StudentProgressService::class);
        $result = $service->highlight($student->id, 3, 3);
        $this->assertSame('weekly_goal', $result['kind']);
        $this->assertSame(3, $result['count']);
        $this->assertSame('monthly', $service->highlight($student->id, 3, 0)['kind']);
    }
}

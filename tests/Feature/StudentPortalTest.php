<?php

namespace Tests\Feature;

use App\Models\Aluno;
use App\Models\Exercicio;
use App\Models\Organizacao;
use App\Models\StudentAccount;
use App\Models\StudentWorkoutSession;
use App\Models\Treino;
use App\Models\User;
use App\Services\StudentAccessService;
use App\Services\WorkoutPublishingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class StudentPortalTest extends TestCase
{
    use RefreshDatabase;

    private function setupStudent(string $slug = 'studio'): array
    {
        $owner = User::factory()->create();
        $organization = Organizacao::create(['nome_fantasia' => 'Studio de teste', 'slug' => $slug, 'tipo' => 'studio', 'ativa' => true]);
        $organization->usuarios()->attach($owner, ['papel' => 'proprietario', 'status' => 'ativo']);
        $student = Aluno::create(['organizacao_id' => $organization->id, 'nome' => 'Wendel Souza Caldas', 'status' => 'ativo']);

        return [$owner, $organization, $student];
    }

    private function workout(User $owner, Organizacao $organization): Treino
    {
        $exercise = Exercicio::create(['nome' => 'Supino reto', 'grupo_muscular' => 'Peito', 'instrucoes' => 'Controle a descida.']);
        $workout = Treino::create(['organizacao_id' => $organization->id, 'criado_por' => $owner->id, 'nome' => 'Programa ABC', 'objetivo' => 'Hipertrofia', 'status' => 'ativo', 'duracao_semanas' => 8]);
        $day = $workout->dias()->create(['nome' => 'Treino A', 'foco' => 'Peito']);
        $day->exercicios()->create(['exercicio_id' => $exercise->id, 'nome' => 'Supino reto', 'series' => 3, 'repeticoes' => '8-12', 'carga' => '20 kg', 'descanso_segundos' => 60]);

        return $workout;
    }

    private function loginStudent(Aluno $student, bool $ready = true): array
    {
        $credentials = app(StudentAccessService::class)->issue($student);
        if ($ready) {
            StudentAccount::where('aluno_id', $student->id)->update(['must_change_password' => false]);
        }
        $this->postJson('/api/student/login', ['username' => $credentials['username'], 'password' => $credentials['temporaryPassword']])->assertOk();

        return $credentials;
    }

    public function test_home_week_days_count_only_own_completed_sessions_in_the_current_week(): void
    {
        $this->travelTo(Carbon::parse('2026-11-11 12:00:00'));
        [$owner, $organization, $student] = $this->setupStudent();
        $plan = app(WorkoutPublishingService::class)->publish($student, $this->workout($owner, $organization), $owner->id);
        [, , $other] = $this->setupStudent('other-week');
        foreach ([
            [$student->id, 'completed', '2026-11-08 23:59:59'],
            [$student->id, 'completed', '2026-11-09 08:00:00'],
            [$student->id, 'completed', '2026-11-09 18:00:00'],
            [$student->id, 'completed', '2026-11-11 10:00:00'],
            [$student->id, 'completed', '2026-11-16 00:00:00'],
            [$student->id, 'abandoned', '2026-11-10 10:00:00'],
            [$other->id, 'completed', '2026-11-10 10:00:00'],
        ] as [$studentId, $status, $finished]) {
            StudentWorkoutSession::create(['aluno_id' => $studentId, 'student_workout_plan_id' => $plan->id,
                'day_index' => 0, 'snapshot' => $plan->snapshot['days'][0], 'progress' => [],
                'status' => $status, 'started_at' => $finished, 'finished_at' => $finished]);
        }
        $this->loginStudent($student);
        $this->getJson('/api/student/home')->assertOk()->assertJsonPath('weekCompleted', 3)
            ->assertJsonCount(7, 'weekDays')->assertJsonPath('weekDays.0.date', '2026-11-09')
            ->assertJsonPath('weekDays.0.completed', 2)->assertJsonPath('weekDays.1.completed', 0)
            ->assertJsonCount(2, 'weekDays.0.sessions')->assertJsonCount(0, 'weekDays.1.sessions')
            ->assertJsonPath('weekDays.0.sessions.0.name', 'Treino A')
            ->assertJsonPath('weekDays.2.completed', 1)->assertJsonPath('weekDays.2.isToday', true)
            ->assertJsonPath('weekDays.3.isFuture', true)->assertJsonPath('weekDays.6.date', '2026-11-15');
    }

    public function test_achievements_count_only_own_completed_workouts_in_2027_up_to_today(): void
    {
        $this->travelTo(Carbon::parse('2027-01-04 12:00:00'));
        [$owner, $organization, $student] = $this->setupStudent();
        $plan = app(WorkoutPublishingService::class)->publish($student, $this->workout($owner, $organization), $owner->id);
        [, , $other] = $this->setupStudent('other-achievements');
        foreach ([
            [$student->id, 'completed', '2026-12-31 12:00:00'],
            [$student->id, 'completed', '2027-01-01 12:00:00'],
            [$student->id, 'completed', '2027-01-03 12:00:00'],
            [$student->id, 'abandoned', '2027-01-02 12:00:00'],
            [$student->id, 'completed', '2027-01-05 12:00:00'],
            [$other->id, 'completed', '2027-01-02 12:00:00'],
        ] as [$studentId, $status, $finished]) {
            StudentWorkoutSession::create(['aluno_id' => $studentId, 'student_workout_plan_id' => $plan->id,
                'day_index' => 0, 'snapshot' => $plan->snapshot['days'][0], 'progress' => [],
                'status' => $status, 'started_at' => $finished, 'finished_at' => $finished]);
        }
        $this->loginStudent($student);
        $this->getJson('/api/student/profile')->assertOk()->assertJsonPath('achievementProgress.year', 2027)
            ->assertJsonPath('achievementProgress.completedWorkouts', 2);
    }

    public function test_student_can_upload_and_replace_only_their_own_private_profile_photo(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $this->getJson('/api/student/photo')->assertUnauthorized();
        $this->postJson('/api/student/photo')->assertUnauthorized();
        [, , $student] = $this->setupStudent();
        [, , $other] = $this->setupStudent('other-photo');
        $this->loginStudent($student);
        $this->postJson('/api/student/photo', ['photo' => \Illuminate\Http\UploadedFile::fake()->create('bad.txt', 1, 'text/plain')])->assertUnprocessable();
        $this->postJson('/api/student/photo', ['aluno_id' => $other->id, 'photo' => \Illuminate\Http\UploadedFile::fake()->image('avatar.jpg')])
            ->assertOk()->assertJsonStructure(['photoUrl']);
        $first = $student->fresh()->foto_path;
        $thumbnail = app(\App\Services\StudentPhotoService::class)->thumbnailPath($first);
        \Illuminate\Support\Facades\Storage::disk('local')->assertExists($first);
        $this->assertNull($other->fresh()->foto_path);
        $this->getJson('/api/student/profile')->assertJsonPath('profile.photoUrl', '/api/student/photo?v='.sha1($first));
        $photo = $this->get('/api/student/photo?aluno_id='.$other->id)->assertOk()
            ->assertHeader('Cache-Control', 'max-age=0, must-revalidate, private');
        $tag = $photo->headers->get('ETag');
        $this->withHeader('If-None-Match', $tag)->get('/api/student/photo')->assertStatus(304);
        $this->flushHeaders();
        $this->postJson('/api/student/photo', ['photo' => \Illuminate\Http\UploadedFile::fake()->image('second.png')])->assertOk();
        \Illuminate\Support\Facades\Storage::disk('local')->assertMissing($first);
        \Illuminate\Support\Facades\Storage::disk('local')->assertMissing($thumbnail);
        $replaced = $this->withHeader('If-None-Match', $tag)->get('/api/student/photo')->assertOk();
        $this->assertNotSame($tag, $replaced->headers->get('ETag'));
        $this->flushHeaders();
        \Illuminate\Support\Facades\Storage::disk('local')->assertExists($student->fresh()->foto_path);
        $this->loginStudent($other);
        $this->getJson('/api/student/photo?aluno_id='.$student->id)->assertNotFound();
    }

    public function test_profile_does_not_query_or_expose_unused_physical_assessments(): void
    {
        [, , $student] = $this->setupStudent();
        $this->loginStudent($student);
        \Illuminate\Support\Facades\DB::enableQueryLog();
        \Illuminate\Support\Facades\DB::flushQueryLog();
        $this->getJson('/api/student/profile')->assertOk()->assertJsonMissingPath('profile.measurements');
        $queries = \Illuminate\Support\Facades\DB::getQueryLog();
        \Illuminate\Support\Facades\DB::disableQueryLog();
        $this->assertFalse(collect($queries)->contains(fn ($query) => str_contains($query['query'], 'student_physical_assessments')));
    }

    public function test_home_summary_preserves_next_workout_and_calendar_without_full_history(): void
    {
        [$owner, $organization, $student] = $this->setupStudent();
        $plan = app(WorkoutPublishingService::class)->publish($student, $this->workout($owner, $organization), $owner->id);
        $this->loginStudent($student);
        $this->getJson('/api/student/home?view=summary')->assertOk()
            ->assertJsonPath('nextWorkout.name', 'Treino A')->assertJsonPath('nextWorkout.exercises.0.sets', 3)
            ->assertJsonPath('plan.assignmentId', $plan->id)->assertJsonCount(7, 'weekDays')
            ->assertJsonMissingPath('plan.days')->assertJsonCount(0, 'history');
        $this->getJson('/api/student/home')->assertOk()->assertJsonPath('plan.days.0.exercises.0.instructions', 'Controle a descida.');
        $sessionId = $this->postJson('/api/student/sessions', ['dayIndex' => 0])->json('session.id');
        $this->getJson('/api/student/home?view=summary')->assertOk()->assertJsonPath('activeSession.id', $sessionId)
            ->assertJsonPath('activeSession.snapshot.name', 'Treino A')->assertJsonMissingPath('activeSession.snapshot.exercises.0.instructions');
        $plan->update(['status' => 'encerrado']);
        $this->getJson('/api/student/home?view=summary')->assertOk()->assertJsonPath('plan', null)
            ->assertJsonPath('nextWorkout', null)->assertJsonPath('activeSession', null);
    }

    public function test_profile_photo_is_a_private_thumbnail_and_cannot_bypass_revoked_credentials(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        [, , $student] = $this->setupStudent();
        $file = \Illuminate\Http\UploadedFile::fake()->image('wide.jpg', 2400, 1200);
        $path = $file->store('student-photos/'.$student->organizacao_id, 'local');
        $student->update(['foto_path' => $path]);
        $this->loginStudent($student);
        $response = $this->get('/api/student/photo')->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $thumbnail = $response->baseResponse->getFile()->getPathname();
        $dimensions = getimagesize($thumbnail);
        $this->assertSame(256, $dimensions[0]);
        $this->assertSame(256, $dimensions[1]);
        $this->assertLessThan(\Illuminate\Support\Facades\Storage::disk('local')->size($path), filesize($thumbnail));
        $this->assertSame(2400, getimagesize(\Illuminate\Support\Facades\Storage::disk('local')->path($path))[0]);
        $tag = $response->headers->get('ETag');
        StudentAccount::where('aluno_id', $student->id)->increment('credential_version');
        Auth::guard('student')->forgetUser();
        $this->withHeader('If-None-Match', $tag)->getJson('/api/student/photo')->assertUnauthorized();
    }

    public function test_suggested_workout_advances_through_current_plan_and_prioritizes_an_open_session(): void
    {
        [$owner, $organization, $student] = $this->setupStudent();
        $workout = $this->workout($owner, $organization);
        foreach (['Treino B', 'Treino C'] as $index => $name) {
            $day = $workout->dias()->create(['nome' => $name, 'ordem' => $index + 1]);
            $day->exercicios()->create(['nome' => 'Exercício de teste', 'series' => 3, 'repeticoes' => '10']);
        }
        $service = app(WorkoutPublishingService::class);
        $plan = $service->publish($student, $workout, $owner->id);
        $this->loginStudent($student);
        $this->getJson('/api/student/home')->assertOk()->assertJsonPath('nextDayIndex', 0);
        $create = fn ($index, $status, $finished) => StudentWorkoutSession::create([
            'aluno_id' => $student->id, 'student_workout_plan_id' => $plan->id, 'day_index' => $index,
            'snapshot' => $plan->snapshot['days'][$index], 'progress' => [], 'status' => $status,
            'started_at' => now()->subDays(3), 'finished_at' => $finished,
        ]);
        $create(0, 'completed', now()->subDays(2));
        $this->getJson('/api/student/home')->assertJsonPath('nextDayIndex', 1);
        $create(1, 'abandoned', now()->subDay());
        $this->getJson('/api/student/home')->assertJsonPath('nextDayIndex', 1);
        $create(1, 'completed', now()->subDay());
        // A later insertion of an older session must not replace the latest completion.
        $create(0, 'completed', now()->subDays(2));
        $this->getJson('/api/student/home')->assertJsonPath('nextDayIndex', 2);
        $open = $create(1, 'in_progress', null);
        $this->getJson('/api/student/home')->assertJsonPath('nextDayIndex', 1)->assertJsonPath('activeSession.id', $open->id);
        $open->update(['status' => 'abandoned', 'finished_at' => now()]);
        $create(2, 'completed', now());
        $this->getJson('/api/student/home')->assertJsonPath('nextDayIndex', 0);
        $create(1, 'completed', now());
        $this->getJson('/api/student/home')->assertJsonPath('nextDayIndex', 2);
        $new = $service->renew($student, $plan, $owner->id);
        $this->getJson('/api/student/home')->assertJsonPath('nextDayIndex', 0)->assertJsonPath('plan.assignmentId', $new->id);
    }

    public function test_student_profile_requires_login_and_returns_only_the_authenticated_students_information(): void
    {
        $this->getJson('/api/student/profile')->assertUnauthorized();
        [, , $student] = $this->setupStudent();
        $student->update(['email' => 'aluno@example.test', 'data_nascimento' => '2000-05-10']);
        [, , $other] = $this->setupStudent('other-profile');
        $other->update(['email' => 'outro@example.test']);
        $this->loginStudent($student);

        $this->getJson('/api/student/profile?aluno_id='.$other->id)
            ->assertOk()
            ->assertJsonPath('profile.email', 'aluno@example.test')
            ->assertJsonPath('profile.birthDate', '2000-05-10')
            ->assertJsonPath('profile.organization', 'Studio de teste')
            ->assertJsonMissing(['email' => 'outro@example.test'])
            ->assertJsonMissingPath('profile.password');
    }

    public function test_student_schedule_lists_open_spots_and_own_confirmed_appointments_only(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 7)->setTime(8, 0));
        [, $organization, $student] = $this->setupStudent();
        [, $other] = $this->setupStudent('other');
        $fields = [
            'titulo' => 'Aula coletiva', 'inicio_em' => '2026-11-07 09:00', 'fim_em' => '2026-11-07 10:00',
            'publicar_vagas' => true, 'capacidade' => 1, 'observacoes' => 'Nota privada',
        ];
        $available = $organization->agendamentos()->create($fields);
        $confirmed = $organization->agendamentos()->create(['publicar_vagas' => false] + $fields);
        $confirmed->alunos()->attach($student);
        $organization->agendamentos()->create(['publicar_vagas' => false] + $fields);
        $organization->agendamentos()->create(['capacidade' => null] + $fields);
        $organization->agendamentos()->create(['status' => 'cancelado'] + $fields);
        $organization->agendamentos()->create(['inicio_em' => '2026-11-07 07:00'] + $fields);
        $organization->agendamentos()->create(['inicio_em' => '2027-01-07 09:00', 'fim_em' => '2027-01-07 10:00'] + $fields);
        $other->agendamentos()->create($fields);

        $this->getJson('/api/student/schedule')->assertUnauthorized();
        $this->loginStudent($student);
        $this->getJson('/api/student/me')->assertJsonPath('student.canAccessSchedule', true);
        $this->getJson('/api/student/schedule')->assertOk()
            ->assertJsonCount(2, 'events')
            ->assertJsonPath('events.0.id', $available->id)
            ->assertJsonPath('events.0.availableSpots', 1)
            ->assertJsonPath('events.1.id', $confirmed->id)
            ->assertJsonPath('events.1.confirmed', true)
            ->assertJsonMissingPath('events.1.participants')
            ->assertDontSee('Nota privada');
    }

    public function test_student_reservation_shares_capacity_with_public_link_and_survives_stale_staff_edits(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 7)->setTime(8, 0));
        [$owner, $organization, $student] = $this->setupStudent();
        [, $other] = $this->setupStudent('other');
        $fields = [
            'titulo' => 'Aula coletiva', 'inicio_em' => '2026-11-07 09:00', 'fim_em' => '2026-11-07 10:00',
            'publicar_vagas' => true, 'capacidade' => 2,
        ];
        $event = $organization->agendamentos()->create($fields);
        $private = $organization->agendamentos()->create(['publicar_vagas' => false] + $fields);
        $foreign = $other->agendamentos()->create($fields);
        $slot = ['date' => '2026-11-07', 'start' => '09:00', 'end' => '10:00'];
        $publicUrl = '/api/public/schedule/studio';
        $guest = $slot + ['eventId' => $event->id, 'name' => 'Visitante', 'phone' => '71999991234', 'requestId' => (string) Str::uuid()];
        $this->postJson($publicUrl.'/reservations', $guest)->assertCreated();

        $this->loginStudent($student);
        $url = "/api/student/schedule/{$event->id}/reservations";
        $this->getJson('/api/student/schedule')->assertJsonCount(1, 'events')->assertJsonPath('events.0.availableSpots', 1);
        $this->postJson("/api/student/schedule/{$foreign->id}/reservations", $slot)->assertConflict();
        $this->postJson("/api/student/schedule/{$private->id}/reservations", $slot)->assertConflict();
        $this->postJson($url, [...$slot, 'start' => '09:15'])->assertConflict();
        $this->postJson($url, $slot)->assertCreated()->assertJsonPath('event.confirmed', true);
        $this->postJson($url, $slot)->assertOk()->assertJsonPath('event.confirmed', true);
        $this->getJson($publicUrl.'/availability?date='.$slot['date'])->assertJsonCount(0, 'events');
        $this->postJson($publicUrl.'/reservations', [...$guest, 'phone' => '71999995678', 'requestId' => (string) Str::uuid()])->assertConflict();

        $this->postJson('/api/student/logout')->assertOk();
        $this->loginStudent($organization->alunos()->create(['nome' => 'Outro aluno', 'status' => 'ativo']));
        $this->postJson($url, $slot)->assertConflict();
        $this->getJson('/api/student/schedule')->assertJsonCount(0, 'events');

        $this->actingAs($owner)->putJson("/api/schedule/{$event->id}", [
            'title' => 'Aula editada', 'type' => 'coletiva', 'status' => 'agendado',
            'starts_at' => '2026-11-07T09:00', 'ends_at' => '2026-11-07T10:00',
            'modality' => 'presencial', 'capacity' => 2, 'participant_ids' => [], 'expected_confirmed_participant_ids' => [],
        ])->assertConflict();
        $this->getJson('/api/schedule?start=2026-11-07&end=2026-11-07')->assertOk()
            ->assertJsonPath('events.0.participantCount', 2)->assertJsonPath('events.0.participants.0.id', $student->id);
        $this->getJson('/api/notifications')->assertOk()
            ->assertJsonPath('unreadCount', 2)
            ->assertJsonPath('notifications.0.type', 'public_booking_created')
            ->assertJsonPath('notifications.0.data.source', 'student_portal')
            ->assertJsonPath('notifications.0.data.guestName', $student->nome)
            ->assertJsonPath('notifications.0.data.href', '/agenda?date=2026-11-07&event='.$event->id)
            ->assertJsonMissingPath('notifications.1.data.source');
        $this->assertDatabaseCount('agendamento_aluno', 1);
    }

    public function test_student_can_cancel_only_their_own_upcoming_commitment_and_reopen_the_spot(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 7)->setTime(8, 0));
        [, $organization, $student] = $this->setupStudent();
        $other = $organization->alunos()->create(['nome' => 'Outro aluno', 'status' => 'ativo']);
        $fields = [
            'titulo' => 'Aula coletiva', 'inicio_em' => '2026-11-07 09:00', 'fim_em' => '2026-11-07 10:00',
            'publicar_vagas' => true, 'capacidade' => 2,
        ];
        $event = $organization->agendamentos()->create($fields);
        $event->alunos()->attach([$student->id, $other->id]);
        $past = $organization->agendamentos()->create(['inicio_em' => '2026-11-07 07:00'] + $fields);
        $past->alunos()->attach($student->id);
        $othersOnly = $organization->agendamentos()->create($fields);
        $othersOnly->alunos()->attach($other->id);

        $url = "/api/student/schedule/{$event->id}/reservations";
        $this->deleteJson($url)->assertUnauthorized();
        $this->loginStudent($student);
        $this->deleteJson("/api/student/schedule/{$past->id}/reservations")->assertConflict();
        $this->deleteJson("/api/student/schedule/{$othersOnly->id}/reservations")->assertNotFound();
        $this->deleteJson($url)->assertNoContent();
        $this->deleteJson($url)->assertNoContent();

        $this->assertDatabaseHas('agendamento_aluno', ['agendamento_id' => $event->id, 'aluno_id' => $student->id, 'status' => 'cancelado']);
        $this->assertDatabaseHas('agendamento_aluno', ['agendamento_id' => $event->id, 'aluno_id' => $other->id, 'status' => 'confirmado']);
        $this->getJson('/api/student/schedule')->assertOk()
            ->assertJsonPath('events.0.confirmed', false)->assertJsonPath('events.0.availableSpots', 1);
        $this->getJson('/api/public/schedule/studio/availability?date=2026-11-07')->assertOk()
            ->assertJsonPath('events.0.id', $event->id)->assertJsonPath('events.0.availableSpots', 1);
        $this->postJson($url, ['date' => '2026-11-07', 'start' => '09:00', 'end' => '10:00'])->assertCreated()
            ->assertJsonPath('event.confirmed', true);
    }

    public function test_registration_creates_unique_access_atomically_and_only_returns_temporary_password_once(): void
    {
        [$owner] = $this->setupStudent();
        $data = ['modalidade' => 'presencial', 'nome' => 'Wendel Souza Caldas', 'telefone' => '(71) 99999-0000', 'plano' => 'Mensal', 'status' => 'ativo', 'data_inicio' => today()->toDateString(), 'data_vencimento' => today()->addMonth()->toDateString()];
        $first = $this->actingAs($owner)->postJson('/api/students', $data)->assertCreated();
        $second = $this->postJson('/api/students', $data)->assertCreated();
        $this->assertSame('wendel', $first->json('credentials.username'));
        $this->assertSame('wendel2', $second->json('credentials.username'));
        $password = $first->json('credentials.temporaryPassword');
        $this->assertMatchesRegularExpression('/^[1-9][0-9]{7}$/', $password);
        $this->assertMatchesRegularExpression('/^[1-9][0-9]{7}$/', $second->json('credentials.temporaryPassword'));
        $this->assertNotSame('123456', $password);
        $account = StudentAccount::where('aluno_id', $first->json('student.id'))->firstOrFail();
        $this->assertTrue(Hash::check($password, $account->password));
        $this->assertTrue($account->must_change_password);
        $this->getJson('/api/students/'.$account->aluno_id.'/access')->assertOk()->assertJsonMissing(['temporaryPassword' => $password])->assertJsonMissing(['password' => $account->password]);
        $this->postJson('/api/students', [...$data, 'username' => 'wendel'])->assertUnprocessable();
        $this->assertDatabaseCount('student_accounts', 2);
        $this->assertDatabaseCount('alunos', 3);
    }

    public function test_first_access_requires_password_change_and_student_cannot_access_management(): void
    {
        [, , $student] = $this->setupStudent();
        $credentials = $this->loginStudent($student, false);
        $this->getJson('/api/student/home')->assertForbidden();
        $this->getJson('/api/workouts')->assertUnauthorized();
        $this->getJson('/api/finance')->assertUnauthorized();
        $this->putJson('/api/student/password', ['current_password' => 'wrong', 'password' => 'NovaSenha123', 'password_confirmation' => 'NovaSenha123'])->assertUnprocessable();
        $this->putJson('/api/student/password', ['current_password' => $credentials['temporaryPassword'], 'password' => 'NovaSenha123', 'password_confirmation' => 'NovaSenha123'])->assertOk()->assertJsonPath('student.mustChangePassword', false);
        $this->getJson('/api/student/home')->assertOk()->assertJsonPath('plan', null);
        $this->postJson('/api/student/logout')->assertOk();
        $this->getJson('/api/student/home')->assertUnauthorized();
        $this->postJson('/api/student/login', ['username' => $credentials['username'], 'password' => $credentials['temporaryPassword']])->assertUnprocessable();
        $this->postJson('/api/student/login', ['username' => strtoupper($credentials['username']), 'password' => 'NovaSenha123'])->assertOk();
    }

    public function test_access_creation_and_reset_are_scoped_and_reset_revokes_existing_sessions(): void
    {
        [$owner, , $student] = $this->setupStudent();
        [$outsider] = $this->setupStudent('other');
        $this->actingAs($outsider)->postJson("/api/students/{$student->id}/access", ['username' => 'wendel'])->assertNotFound();
        $issued = $this->actingAs($owner)->postJson("/api/students/{$student->id}/access", ['username' => 'wendel'])->assertOk();
        $this->postJson("/api/students/{$student->id}/access", [])->assertUnprocessable();
        $account = StudentAccount::where('aluno_id', $student->id)->firstOrFail();
        $oldVersion = $account->credential_version;
        $reset = $this->postJson("/api/students/{$student->id}/access", ['reset' => true])->assertOk();
        $this->assertMatchesRegularExpression('/^[1-9][0-9]{7}$/', $reset->json('credentials.temporaryPassword'));
        $this->assertNotSame($issued->json('credentials.temporaryPassword'), $reset->json('credentials.temporaryPassword'));
        $account->refresh();
        $this->assertTrue($account->must_change_password);
        $this->assertTrue(Hash::check($reset->json('credentials.temporaryPassword'), $account->password));
        $this->assertGreaterThan($oldVersion, $account->credential_version);
        $this->withSession(['student_credential_version' => $oldVersion]);
        Auth::guard('student')->login($account);
        $this->getJson('/api/student/home')->assertUnauthorized();
    }

    public function test_publication_freezes_prescription_and_replacement_preserves_old_sessions(): void
    {
        [$owner, $organization, $student] = $this->setupStudent();
        $workout = $this->workout($owner, $organization);
        $publishing = app(WorkoutPublishingService::class);
        $plan = $publishing->publish($student, $workout, $owner->id);
        $this->loginStudent($student);
        $this->getJson('/api/student/home')->assertOk()->assertJsonPath('plan.days.0.exercises.0.instructions', 'Controle a descida.');
        $started = $this->postJson('/api/student/sessions', ['dayIndex' => 0])->assertOk();
        $sessionId = $started->json('session.id');
        $workout->dias->first()->exercicios->first()->update(['carga' => '40 kg']);
        $this->getJson('/api/student/home')->assertJsonPath('plan.days.0.exercises.0.load', '20 kg');
        $next = $publishing->publish($student, $workout->fresh(), $owner->id);
        $this->getJson('/api/student/home')->assertJsonPath('plan.days.0.exercises.0.load', '40 kg');
        $this->getJson("/api/student/sessions/{$sessionId}")->assertForbidden()->assertJsonPath('code', 'workout_unavailable');
        $this->assertSame('20 kg', StudentWorkoutSession::findOrFail($sessionId)->snapshot['exercises'][0]['load']);
        $this->assertSame('encerrado', $plan->fresh()->status);
        $this->assertNotSame($plan->id, $next->id);
        $newSession = $this->postJson('/api/student/sessions', ['dayIndex' => 0])->assertOk()->json('session.id');
        $this->assertNotSame($sessionId, $newSession);
        $this->assertSame($next->id, StudentWorkoutSession::findOrFail($newSession)->student_workout_plan_id);
        $this->assertDatabaseCount('student_workout_sessions', 2);
    }

    public function test_session_progress_is_restored_finish_is_idempotent_and_completed_history_is_immutable(): void
    {
        [$owner, $organization, $student] = $this->setupStudent();
        app(WorkoutPublishingService::class)->publish($student, $this->workout($owner, $organization), $owner->id);
        $this->loginStudent($student);
        $id = $this->postJson('/api/student/sessions', ['dayIndex' => 0])->json('session.id');
        $progress = [['exerciseIndex' => 0, 'setIndex' => 0, 'done' => true, 'load' => '22 kg', 'repetitions' => 12]];
        $this->patchJson("/api/student/sessions/{$id}", ['progress' => $progress])->assertOk();
        $this->getJson("/api/student/sessions/{$id}")->assertJsonPath('session.progress.0.load', '22 kg');
        $this->patchJson("/api/student/sessions/{$id}", ['progress' => $progress, 'finish' => true])->assertJsonPath('session.status', 'completed');
        $this->patchJson("/api/student/sessions/{$id}", ['progress' => [], 'finish' => true])->assertJsonPath('session.progress.0.load', '22 kg');
        $this->getJson('/api/student/home')->assertJsonPath('weekCompleted', 1)->assertJsonPath('activeSession', null)->assertJsonCount(1, 'history');
        $this->postJson('/api/student/sessions', ['dayIndex' => 0])->assertOk();
        $this->assertDatabaseCount('student_workout_sessions', 2);
        $activity = $this->actingAs($owner)->getJson("/api/students/{$student->id}")
            ->assertOk()->assertJsonCount(7, 'student.recentActivity')
            ->assertJsonPath('student.recentActivity.6.date', today()->toDateString())
            ->assertJsonPath('student.recentActivity.6.completedSessions', 1)
            ->json('student.recentActivity');
        $this->assertSame(1, array_sum(array_column($activity, 'completedSessions')));
        $completed = StudentWorkoutSession::findOrFail($id);
        $secondCompletion = $completed->replicate();
        $secondCompletion->save();
        $this->getJson('/api/dashboard')->assertOk()->assertJsonPath('chart.6.value', 1);

        $completed->update(['finished_at' => today()->subDays(6)]);
        $secondCompletion->update(['finished_at' => today()->subDays(7)->endOfDay()]);
        $dashboard = $this->getJson('/api/dashboard')->assertOk()->assertJsonCount(7, 'chart')->json('chart');
        $this->assertSame([1, 0, 0, 0, 0, 0, 0], array_column($dashboard, 'value'));
        $this->actingAs($owner)->getJson("/api/students/{$student->id}")
            ->assertJsonPath('student.recentActivity.6.completedSessions', 0);
        $this->actingAs($owner)->getJson('/api/students')->assertOk()->assertJsonPath('students.0.lastWorkout', StudentWorkoutSession::findOrFail($id)->finished_at->format('d/m/Y H:i'));

        $secondCompletion->update(['finished_at' => today()->subDays(14)]);
        $this->getJson('/api/dashboard?days=15')->assertOk()->assertJsonCount(15, 'chart')
            ->assertJsonPath('chart.0.value', 1)->assertJsonPath('chart.14.value', 0);

        $secondCompletion->update(['finished_at' => today()->subDays(29)]);
        $this->getJson('/api/dashboard?days=30')->assertOk()->assertJsonCount(30, 'chart')
            ->assertJsonPath('chart.0.value', 1)->assertJsonPath('chart.29.value', 0);
        $this->getJson('/api/dashboard?days=8')->assertUnprocessable()->assertJsonValidationErrors('days');
    }

    public function test_invalid_days_series_duplicates_and_empty_finish_are_rejected(): void
    {
        [$owner, $organization, $student] = $this->setupStudent();
        $workout = $this->workout($owner, $organization);
        app(WorkoutPublishingService::class)->publish($student, $workout, $owner->id);
        $this->loginStudent($student);
        $this->postJson('/api/student/sessions', ['dayIndex' => 6])->assertUnprocessable();
        $id = $this->postJson('/api/student/sessions', ['dayIndex' => 0])->json('session.id');
        $item = ['exerciseIndex' => 0, 'setIndex' => 3, 'done' => true];
        $this->patchJson("/api/student/sessions/{$id}", ['progress' => [$item]])->assertUnprocessable();
        $item['setIndex'] = 0;
        $this->patchJson("/api/student/sessions/{$id}", ['progress' => [$item, $item]])->assertUnprocessable();
        $this->patchJson("/api/student/sessions/{$id}", ['progress' => [], 'finish' => true])->assertUnprocessable();
        $this->patchJson("/api/student/sessions/{$id}", ['progress' => [], 'abandon' => true])->assertJsonPath('session.status', 'abandoned');
        $this->getJson('/api/student/home')->assertJsonPath('weekCompleted', 0)->assertJsonPath('activeSession', null);
    }

    public function test_student_cannot_read_or_write_other_students_sessions(): void
    {
        [$owner, $organization, $student] = $this->setupStudent();
        [, , $other] = $this->setupStudent('other');
        $plan = app(WorkoutPublishingService::class)->publish($student, $this->workout($owner, $organization), $owner->id);
        $session = StudentWorkoutSession::create(['aluno_id' => $student->id, 'student_workout_plan_id' => $plan->id, 'day_index' => 0, 'snapshot' => $plan->snapshot['days'][0], 'progress' => [], 'started_at' => now()]);
        $this->loginStudent($other);
        $this->getJson('/api/student/home')->assertJsonPath('plan', null)->assertJsonPath('activeSession', null);
        $this->getJson("/api/student/sessions/{$session->id}")->assertNotFound();
        $this->patchJson("/api/student/sessions/{$session->id}", ['progress' => [], 'abandon' => true])->assertNotFound();
    }

    public function test_expired_plans_and_drafts_cannot_start_new_sessions(): void
    {
        [$owner, $organization, $student] = $this->setupStudent();
        $workout = $this->workout($owner, $organization);
        $plan = app(WorkoutPublishingService::class)->publish($student, $workout, $owner->id);
        $plan->update(['ends_on' => today()->subDay()]);
        $this->loginStudent($student);
        $this->postJson('/api/student/sessions', ['dayIndex' => 0])->assertUnprocessable();
        $workout->update(['status' => 'rascunho']);
        $this->actingAs($owner)->postJson("/api/students/{$student->id}/workouts/{$workout->id}")->assertUnprocessable();
    }

    public function test_expiry_blocks_existing_sessions_and_preserves_completed_history_and_saved_progress(): void
    {
        [$owner, $organization, $student] = $this->setupStudent();
        $plan = app(WorkoutPublishingService::class)->publish($student, $this->workout($owner, $organization), $owner->id);
        $this->loginStudent($student);
        $progress = [['exerciseIndex' => 0, 'setIndex' => 0, 'done' => true, 'load' => '22 kg', 'repetitions' => 10]];
        $completedId = $this->postJson('/api/student/sessions', ['dayIndex' => 0])->json('session.id');
        $this->patchJson("/api/student/sessions/{$completedId}", ['progress' => $progress, 'finish' => true])->assertOk();
        $activeId = $this->postJson('/api/student/sessions', ['dayIndex' => 0])->json('session.id');
        $this->patchJson("/api/student/sessions/{$activeId}", ['progress' => $progress])->assertOk();
        $plan->update(['ends_on' => today()->subDay()]);

        $this->getJson('/api/student/home')->assertOk()->assertJsonPath('plan', null)
            ->assertJsonPath('activeSession', null)->assertJsonPath('planAccess.status', 'expired')->assertJsonCount(1, 'history');
        $this->postJson('/api/student/sessions', ['dayIndex' => 0])->assertUnprocessable()->assertJsonPath('code', 'workout_unavailable');
        $this->getJson("/api/student/sessions/{$activeId}")->assertForbidden()->assertJsonMissingPath('session.snapshot');
        foreach ([[], ['finish' => true], ['abandon' => true]] as $action) {
            $this->patchJson("/api/student/sessions/{$activeId}", ['progress' => $progress, ...$action])
                ->assertForbidden()->assertJsonPath('planAccess.status', 'expired');
        }
        $this->assertSame($progress, StudentWorkoutSession::findOrFail($activeId)->progress);
        $this->assertSame('in_progress', StudentWorkoutSession::findOrFail($activeId)->status);
        $this->getJson("/api/student/sessions/{$completedId}")->assertOk()->assertJsonPath('session.status', 'completed');
        $this->patchJson("/api/student/sessions/{$completedId}", ['progress' => [], 'finish' => true])
            ->assertOk()->assertJsonPath('session.progress.0.load', '22 kg');
    }

    public function test_validity_includes_the_end_date_and_blocks_at_the_next_local_midnight(): void
    {
        $this->travelTo(Carbon::parse('2026-10-27 23:59:59', config('app.timezone')));
        [$owner, $organization, $student] = $this->setupStudent();
        $plan = app(WorkoutPublishingService::class)->publish($student, $this->workout($owner, $organization), $owner->id, '2026-10-27');
        $this->loginStudent($student);
        $this->getJson('/api/student/home')->assertJsonPath('planAccess.status', 'available')
            ->assertJsonPath('plan.expiresAt', '2026-10-28T00:00:00-03:00');
        $id = $this->postJson('/api/student/sessions', ['dayIndex' => 0])->assertOk()->json('session.id');
        $this->travel(1)->seconds();
        $this->getJson('/api/student/home')->assertJsonPath('plan', null)->assertJsonPath('planAccess.status', 'expired');
        $this->getJson("/api/student/sessions/{$id}")->assertForbidden();
        $this->travelBack();
    }

    public function test_legacy_expiry_uses_frozen_duration_and_does_not_fall_back_to_an_older_plan(): void
    {
        [$owner, $organization, $student] = $this->setupStudent();
        $workout = $this->workout($owner, $organization);
        $service = app(WorkoutPublishingService::class);
        $older = $service->publish($student, $workout, $owner->id);
        $plan = $service->publish($student, $workout, $owner->id);
        $older->update(['status' => 'ativo']);
        $plan->update(['starts_on' => today()->subWeeks(9), 'ends_on' => null]);
        $workout->update(['duracao_semanas' => 52]);
        $this->loginStudent($student);
        $this->getJson('/api/student/home')->assertJsonPath('plan', null)->assertJsonPath('planAccess.status', 'expired')
            ->assertJsonPath('planAccess.endsOn', today()->subWeek()->toDateString());
        $this->postJson('/api/student/sessions', ['dayIndex' => 0])->assertUnprocessable();
        $this->assertNull($plan->fresh()->ends_on);
        $plan->update(['starts_on' => today()->subWeek()]);
        $this->getJson('/api/student/home')->assertJsonPath('plan.durationWeeks', 8)
            ->assertJsonPath('plan.endsOn', today()->addWeeks(7)->toDateString());
        $inactiveHistory = $plan->replicate();
        $inactiveHistory->status = 'encerrado';
        $inactiveHistory->save();
        $this->getJson('/api/student/home')->assertJsonPath('plan.assignmentId', $plan->id);
    }

    public function test_undated_plan_without_a_valid_frozen_duration_requires_teacher_review(): void
    {
        [$owner, $organization, $student] = $this->setupStudent();
        $plan = app(WorkoutPublishingService::class)->publish($student, $this->workout($owner, $organization), $owner->id);
        $snapshot = $plan->snapshot;
        unset($snapshot['durationWeeks']);
        $plan->update(['snapshot' => $snapshot, 'ends_on' => null]);
        $this->loginStudent($student);
        $this->getJson('/api/student/home')->assertJsonPath('plan', null)->assertJsonPath('planAccess.status', 'unavailable');
        $this->postJson('/api/student/sessions', ['dayIndex' => 0])->assertUnprocessable();
    }

    public function test_teacher_renewal_restores_access_with_a_new_period_and_the_same_frozen_prescription(): void
    {
        [$owner, $organization, $student] = $this->setupStudent();
        $workout = $this->workout($owner, $organization);
        $plan = app(WorkoutPublishingService::class)->publish($student, $workout, $owner->id);
        $plan->update(['ends_on' => today()->subDay()]);
        $workout->dias->first()->exercicios->first()->update(['carga' => '99 kg']);
        $workout->update(['duracao_semanas' => 52]);
        $oldSnapshot = $plan->snapshot;
        $renewed = $this->actingAs($owner)->postJson("/api/students/{$student->id}/workout-plans/{$plan->id}/renew")
            ->assertOk()->assertJsonPath('workout.days.0.exercises.0.load', '20 kg')
            ->assertJsonPath('workout.status', 'ativo')->assertJsonPath('workout.accessStatus', 'available')
            ->assertJsonPath('workout.startsOn', today()->toDateString())
            ->assertJsonPath('workout.endsOn', today()->addWeeks(8)->toDateString())->json('workout.assignmentId');
        $this->assertNotSame($plan->id, $renewed);
        $this->assertSame($oldSnapshot, $plan->fresh()->snapshot);
        $this->assertSame('encerrado', $plan->fresh()->status);
        $this->loginStudent($student);
        $this->getJson('/api/student/home')->assertJsonPath('plan.assignmentId', $renewed);
        $this->postJson('/api/student/sessions', ['dayIndex' => 0])->assertOk()
            ->assertJsonPath('session.student_workout_plan_id', $renewed);
    }

    public function test_renewal_is_scoped_to_the_teacher_organization_and_matching_student(): void
    {
        [$owner, $organization, $student] = $this->setupStudent();
        [$outsider, , $otherStudent] = $this->setupStudent('renew-outsider');
        $plan = app(WorkoutPublishingService::class)->publish($student, $this->workout($owner, $organization), $owner->id);
        $this->actingAs($outsider)->postJson("/api/students/{$student->id}/workout-plans/{$plan->id}/renew")->assertNotFound();
        $this->actingAs($owner)->postJson("/api/students/{$otherStudent->id}/workout-plans/{$plan->id}/renew")->assertNotFound();
        $this->postJson("/api/students/{$student->id}/workout-plans/{$plan->id}/renew", ['endsOn' => today()->subDay()->toDateString()])
            ->assertUnprocessable();
        $this->assertDatabaseCount('student_workout_plans', 1);
    }

    public function test_incomplete_draft_can_be_saved_but_not_published_and_duplicate_archive_restore_work(): void
    {
        [$owner] = $this->setupStudent();
        $data = ['nome' => 'Rascunho', 'objetivo' => 'Força', 'nivel' => 'iniciante', 'sessoes_semana' => 3, 'duracao_semanas' => 4, 'status' => 'rascunho', 'days' => [['name' => 'Treino A', 'exercises' => []]]];
        $id = $this->actingAs($owner)->postJson('/api/workouts', $data)->assertCreated()->json('workout.id');
        $this->putJson("/api/workouts/{$id}", [...$data, 'status' => 'ativo'])->assertUnprocessable();
        $copy = $this->postJson("/api/workouts/{$id}/duplicate")->assertCreated();
        $this->assertNotSame($id, $copy->json('workout.id'));
        $this->patchJson("/api/workouts/{$id}/status", ['status' => 'arquivado'])->assertJsonPath('workout.status', 'arquivado');
        $this->patchJson("/api/workouts/{$id}/status", ['status' => 'rascunho'])->assertJsonPath('workout.status', 'rascunho');
    }

    public function test_personalization_uses_published_snapshot_and_edit_preserves_ids_and_rejects_stale_revision(): void
    {
        [$owner, $organization, $student] = $this->setupStudent();
        $workout = $this->workout($owner, $organization);
        $plan = app(WorkoutPublishingService::class)->publish($student, $workout, $owner->id);
        $workout->dias->first()->exercicios->first()->update(['carga' => '99 kg']);
        $copy = $this->actingAs($owner)->postJson("/api/students/{$student->id}/workout-plans/{$plan->id}/personalize")->assertCreated()->json('workout');
        $this->assertSame('20 kg', $copy['days'][0]['exercises'][0]['load']);
        $data = ['nome' => $copy['name'], 'objetivo' => $copy['objective'], 'nivel' => $copy['level'], 'sessoes_semana' => $copy['sessionsPerWeek'], 'duracao_semanas' => $copy['durationWeeks'], 'status' => 'ativo', 'days' => $copy['days'], 'revision' => $copy['revision'], 'studentId' => $student->id];
        $this->travel(2)->seconds();
        $updated = $this->putJson('/api/workouts/'.$copy['id'], $data)->assertOk();
        $this->assertSame($copy['days'][0]['id'], $updated->json('workout.days.0.id'));
        $this->assertSame($copy['days'][0]['exercises'][0]['id'], $updated->json('workout.days.0.exercises.0.id'));
        $this->putJson('/api/workouts/'.$copy['id'], $data)->assertConflict();
        $this->assertDatabaseCount('student_workout_plans', 2);
    }

    public function test_migration_preserves_legacy_assignments_without_generating_accounts(): void
    {
        [$owner, $organization, $student] = $this->setupStudent();
        $workout = $this->workout($owner, $organization);
        $student->treinos()->attach($workout->id, ['ativo' => true]);
        $migration = require database_path('migrations/2026_10_02_000001_create_student_portal.php');
        $deadlines = require database_path('migrations/2026_10_27_000001_add_workout_plan_deadline_notifications.php');
        $deadlines->down();
        $migration->down();
        $migration->up();
        $deadlines->up();
        $this->assertDatabaseCount('student_accounts', 0);
        $this->assertDatabaseCount('student_workout_plans', 1);
        $this->assertSame('20 kg', app(WorkoutPublishingService::class)->current($student->id)->snapshot['days'][0]['exercises'][0]['load']);
    }

    public function test_session_rejects_stale_progress_from_a_second_tab(): void
    {
        [$owner, $organization, $student] = $this->setupStudent();
        app(WorkoutPublishingService::class)->publish($student, $this->workout($owner, $organization), $owner->id);
        $this->loginStudent($student);
        $session = $this->postJson('/api/student/sessions', ['dayIndex' => 0])->json('session');
        $progress = [['exerciseIndex' => 0, 'setIndex' => 0, 'done' => true, 'load' => '25 kg', 'repetitions' => 10]];
        $saved = $this->patchJson('/api/student/sessions/'.$session['id'], ['progress' => $progress, 'revision' => $session['revision']])->assertOk();
        $this->assertNotSame($session['revision'], $saved->json('session.revision'));
        $this->patchJson('/api/student/sessions/'.$session['id'], ['progress' => [], 'revision' => $session['revision']])->assertConflict();
        $this->getJson('/api/student/sessions/'.$session['id'])->assertJsonPath('session.progress.0.load', '25 kg');
    }

    public function test_catalog_search_reaches_exercises_beyond_the_first_hundred_and_paginates(): void
    {
        [$owner] = $this->setupStudent();
        for ($index = 0; $index < 105; $index++) {
            Exercicio::create(['nome' => sprintf('Exercício %03d', $index), 'grupo_muscular' => 'Peito']);
        }
        Exercicio::create(['nome' => 'Z exercício específico', 'grupo_muscular' => 'Costas']);
        $this->actingAs($owner)->getJson('/api/exercises')->assertOk()->assertJsonCount(40, 'exercises')->assertJsonPath('pagination.total', 106);
        $this->getJson('/api/exercises?page=3')->assertOk()->assertJsonCount(26, 'exercises');
        $this->getJson('/api/exercises?q=espec%C3%ADfico')->assertOk()->assertJsonCount(1, 'exercises')->assertJsonPath('exercises.0.name', 'Z exercício específico');
    }
}

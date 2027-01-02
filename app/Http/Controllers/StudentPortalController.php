<?php

namespace App\Http\Controllers;

use App\Models\Aluno;
use App\Models\StudentWorkoutPlan;
use App\Models\StudentWorkoutSession;
use App\Services\WorkoutNotificationService;
use App\Services\WorkoutPublishingService;
use App\Services\StudentPhotoService;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class StudentPortalController extends Controller
{
    public function profile()
    {
        $account = Auth::guard('student')->user();
        $student = $account->aluno()->firstOrFail();
        return response()->json(['profile' => [
            'name' => $student->nome,
            'username' => $account->username,
            'email' => $student->email,
            'phone' => $student->telefone,
            'birthDate' => $student->data_nascimento?->format('Y-m-d'),
            'organization' => $student->organizacao->nome_fantasia,
            'trainer' => $student->treinador,
            'goal' => $student->objetivo,
            'modality' => Aluno::MODALIDADES[$student->modalidade] ?? null,
            'photoUrl' => $student->foto_path ? '/api/student/photo?v='.sha1($student->foto_path) : null,
        ], 'achievementProgress' => $this->achievementProgress($student->id)]);
    }

    public function home(Request $request, WorkoutPublishingService $service)
    {
        $studentId = Auth::guard('student')->user()->aluno_id;
        $latest = $service->latest($studentId);
        $planAccess = $service->access($latest);
        $plan = $planAccess['status'] === 'available' ? $latest : null;
        $activeSession = $plan ? StudentWorkoutSession::where('aluno_id', $studentId)
            ->where('student_workout_plan_id', $plan->id)->where('status', 'in_progress')->latest('id')->first() : null;
        $summary = $request->query('view') === 'summary';
        $sessions = $summary ? collect() : StudentWorkoutSession::where('aluno_id', $studentId)->latest('id')->limit(30)->get();
        $weekStart = today()->startOfWeek(\Carbon\Carbon::MONDAY);
        $weekSessions = StudentWorkoutSession::where('aluno_id', $studentId)->where('status', 'completed')
            ->where('finished_at', '>=', $weekStart)->where('finished_at', '<', $weekStart->copy()->addWeek())->get(['id', 'finished_at', 'started_at', 'snapshot', 'progress']);
        $completedByDate = $weekSessions->groupBy(fn ($session) => $session->finished_at->toDateString());
        $weekDays = collect(range(0, 6))->map(function ($offset) use ($weekStart, $completedByDate) {
            $day = $weekStart->copy()->addDays($offset);

            return ['date' => $day->toDateString(), 'label' => ['Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb', 'Dom'][$offset],
                'day' => $day->day, 'isToday' => $day->isToday(), 'isFuture' => $day->gt(today()),
                'completed' => $completedByDate->get($day->toDateString(), collect())->count(),
                'sessions' => $completedByDate->get($day->toDateString(), collect())->map(fn ($session) => [
                    'id' => $session->id, 'name' => $session->snapshot['name'] ?? 'Treino concluído',
                    'focus' => $session->snapshot['focus'] ?? null,
                    'exercisesCount' => count($session->snapshot['exercises'] ?? []),
                    'completedSets' => collect($session->progress ?? [])->where('done', true)->count(),
                    'durationMinutes' => $session->started_at ? (int) $session->started_at->diffInMinutes($session->finished_at) : null,
                ])->values()];
        });

        $nextDayIndex = $activeSession ? (int) $activeSession->day_index : ($plan ? $service->nextDayIndex($plan) : null);
        $briefWorkout = static fn (array $day) => [
            'name' => $day['name'] ?? '', 'focus' => $day['focus'] ?? null,
            'exercises' => array_map(static fn ($exercise) => ['sets' => $exercise['sets'] ?? 0], $day['exercises'] ?? []),
        ];
        $planPayload = $plan ? $service->payload($plan) : null;
        if ($summary && $planPayload) {
            $planPayload = array_intersect_key($planPayload, array_flip(['name', 'sessionsPerWeek', 'assignmentId', 'expiresAt', 'accessStatus']));
        }
        $activePayload = $summary && $activeSession
            ? ['id' => $activeSession->id, 'day_index' => $activeSession->day_index, 'snapshot' => $briefWorkout($activeSession->snapshot)]
            : $activeSession;

        return response()->json([
            'plan' => $planPayload,
            'nextWorkout' => $summary && $plan && $nextDayIndex !== null ? $briefWorkout($plan->snapshot['days'][$nextDayIndex]) : null,
            'planAccess' => $planAccess,
            'activeSession' => $activePayload,
            'nextDayIndex' => $nextDayIndex,
            'history' => $sessions->where('status', 'completed')->values(),
            'weekCompleted' => $weekSessions->count(),
            'weekDays' => $weekDays,
            'progressHighlight' => $summary ? app(\App\Services\StudentProgressService::class)->highlight(
                $studentId, $weekSessions->count(), (int) ($plan?->snapshot['sessionsPerWeek'] ?? 0)) : null,
        ]);
    }

    private function achievementProgress(int $studentId): array
    {
        $achievementPreview = app()->environment('local') && config('database.default') === 'sqlite'
            ? \Illuminate\Support\Facades\Cache::store('file')->get('student-achievements-preview:'.$studentId)
            : null;

        return [
                'year' => 2027,
                'simulation' => $achievementPreview !== null,
                'completedWorkouts' => $achievementPreview ?? StudentWorkoutSession::where('aluno_id', $studentId)->where('status', 'completed')
                    ->where('finished_at', '>=', '2027-01-01 00:00:00')->where('finished_at', '<', '2028-01-01 00:00:00')
                    ->where('finished_at', '<=', now())->count(),
            ];
    }

    public function uploadPhoto(Request $request)
    {
        $student = Auth::guard('student')->user()->aluno()->firstOrFail();
        $request->validate(['photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=6000,max_height=6000']]);
        $path = $request->file('photo')->store('student-photos/'.$student->organizacao_id, 'local');
        abort_unless($path, 500, 'Não foi possível salvar a foto.');
        try {
            $previous = DB::transaction(function () use ($student, $path) {
                $locked = Aluno::whereKey($student->id)->lockForUpdate()->firstOrFail();
                $previous = $locked->foto_path;
                $locked->update(['foto_path' => $path]);
                return $previous;
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }
        if ($previous && $previous !== $path) {
            Storage::disk('local')->delete($previous);
            app(StudentPhotoService::class)->discardThumbnail($previous);
        }
        return response()->json(['photoUrl' => '/api/student/photo?v='.sha1($path)])->header('Cache-Control', 'no-store');
    }

    public function photo(Request $request, StudentPhotoService $photos)
    {
        return $photos->response($request, Auth::guard('student')->user()->aluno()->firstOrFail());
    }

    public function start(Request $request, WorkoutPublishingService $service)
    {
        $data = $request->validate(['dayIndex' => ['required', 'integer', 'min:0', 'max:6']]);
        $studentId = Auth::guard('student')->user()->aluno_id;
        $session = DB::transaction(function () use ($studentId, $service, $data) {
            Aluno::whereKey($studentId)->lockForUpdate()->firstOrFail();
            $plan = $service->current($studentId);
            if (! $plan) {
                $this->denyPlanAccess($service->access($service->latest($studentId)), 422);
            }
            $active = StudentWorkoutSession::where('aluno_id', $studentId)
                ->where('student_workout_plan_id', $plan->id)->where('status', 'in_progress')->first();
            if ($active) {
                return $active;
            }
            $day = $plan->snapshot['days'][$data['dayIndex']] ?? null;
            abort_unless($day && count($day['exercises']) > 0, 422, 'Este dia não possui exercícios.');

            return StudentWorkoutSession::create([
                'aluno_id' => $studentId, 'student_workout_plan_id' => $plan->id, 'day_index' => $data['dayIndex'],
                'snapshot' => ['planName' => $plan->snapshot['name'], ...$day], 'progress' => [], 'started_at' => now(),
            ]);
        });

        return response()->json(['session' => $this->sessionPayload($session)]);
    }

    public function show(StudentWorkoutSession $session, WorkoutPublishingService $service)
    {
        $this->authorizeSession($session);
        if ($session->status !== 'completed') {
            $this->assertSessionAvailable($session, $service);
        }

        return response()->json(['session' => $this->sessionPayload($session)]);
    }

    public function update(Request $request, StudentWorkoutSession $session, WorkoutPublishingService $service)
    {
        $this->authorizeSession($session);
        $data = $request->validate([
            'revision' => ['sometimes', 'string'],
            'progress' => ['present', 'array', 'list', 'max:2000'], 'progress.*' => ['array:exerciseIndex,setIndex,done,load,repetitions'],
            'progress.*.exerciseIndex' => ['required', 'integer', 'min:0'], 'progress.*.setIndex' => ['required', 'integer', 'min:0'],
            'progress.*.done' => ['required', 'boolean'], 'progress.*.load' => ['nullable', 'string', 'max:50'],
            'progress.*.repetitions' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'finish' => ['sometimes', 'boolean'], 'abandon' => ['sometimes', 'boolean'],
        ]);
        $keys = [];
        foreach ($data['progress'] as $item) {
            $exercise = $session->snapshot['exercises'][$item['exerciseIndex']] ?? null;
            $key = $item['exerciseIndex'].':'.$item['setIndex'];
            abort_unless($exercise && $item['setIndex'] < $exercise['sets'] && ! isset($keys[$key]), 422, 'Série inválida ou repetida.');
            $keys[$key] = true;
        }
        $session = DB::transaction(function () use ($session, $data, $request, $service) {
            // Publication and session writes serialize on the same student lock.
            Aluno::whereKey($session->aluno_id)->lockForUpdate()->firstOrFail();
            $locked = StudentWorkoutSession::whereKey($session->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'completed') {
                $this->assertSessionAvailable($locked, $service);
            }
            // Repeated finish requests return the same completed session; history is never overwritten.
            if ($locked->status !== 'in_progress') {
                abort_unless($request->boolean('finish') || $request->boolean('abandon'), 409, 'Esta sessão já foi encerrada. Carregue o registro salvo.');

                return $locked;
            }
            if (isset($data['revision'])) {
                abort_unless($this->sessionPayload($locked)['revision'] === $data['revision'], 409, 'Esta sessão foi alterada em outra tela. Carregue o registro salvo antes de continuar.');
            }
            if ($request->boolean('finish')) {
                abort_unless(collect($data['progress'])->contains(fn ($item) => $item['done']), 422, 'Conclua ao menos uma série antes de finalizar.');
            }
            $locked->update([
                'progress' => $data['progress'],
                'status' => $request->boolean('abandon') ? 'abandoned' : ($request->boolean('finish') ? 'completed' : 'in_progress'),
                'finished_at' => ($request->boolean('finish') || $request->boolean('abandon')) ? now() : null,
            ]);

            if ($locked->status === 'completed') {
                app(WorkoutNotificationService::class)->completed($locked);
            }

            return $locked;
        });

        return response()->json(['session' => $this->sessionPayload($session)]);
    }

    private function sessionPayload(StudentWorkoutSession $session): array
    {
        $session->refresh();

        $plan = $session->status === 'in_progress' ? StudentWorkoutPlan::find($session->student_workout_plan_id) : null;

        return [...$session->toArray(), 'expiresAt' => $plan?->expiresAt(),
            'planAccess' => $plan ? app(WorkoutPublishingService::class)->access($plan) : null,
            'revision' => hash('sha256', json_encode($session->progress).$session->status.$session->updated_at->toISOString())];
    }

    private function assertSessionAvailable(StudentWorkoutSession $session, WorkoutPublishingService $service): void
    {
        $current = $service->current($session->aluno_id);
        if ($current?->id === $session->student_workout_plan_id) {
            return;
        }

        $plan = StudentWorkoutPlan::whereKey($session->student_workout_plan_id)->where('aluno_id', $session->aluno_id)->first();
        $access = $service->access($plan);
        if ($access['status'] === 'available') {
            $access['status'] = 'closed';
            $access['message'] = 'Esta ficha foi substituída ou encerrada. Consulte seus treinos ou fale com seu professor.';
        }
        $this->denyPlanAccess($access);
    }

    private function denyPlanAccess(array $access, int $status = 403): never
    {
        throw new HttpResponseException(response()->json([
            'code' => 'workout_unavailable', 'message' => $access['message'], 'planAccess' => $access,
        ], $status));
    }

    private function authorizeSession(StudentWorkoutSession $session): void
    {
        abort_unless($session->aluno_id === Auth::guard('student')->user()->aluno_id, 404);
    }
}

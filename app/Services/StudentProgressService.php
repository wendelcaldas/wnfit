<?php

namespace App\Services;

use App\Models\StudentWorkoutSession;
use Illuminate\Support\Carbon;

class StudentProgressService
{
    public function highlight(int $studentId, int $weeklyCompleted, int $weeklyGoal): array
    {
        $monthStart = today()->startOfMonth();
        $stats = StudentWorkoutSession::where('aluno_id', $studentId)->where('status', 'completed')
            ->whereNotNull('finished_at')->where('finished_at', '<=', now())
            ->selectRaw('COUNT(*) as total_count, SUM(CASE WHEN finished_at >= ? AND finished_at < ? THEN 1 ELSE 0 END) as month_count, MAX(finished_at) as last_completed_at',
                [$monthStart->toDateTimeString(), $monthStart->copy()->addMonth()->toDateTimeString()])->first();
        $total = (int) $stats->total_count;
        $monthly = (int) $stats->month_count;
        if ($total === 0) {
            return ['kind' => 'first_workout', 'count' => 0, 'message' => 'Seu primeiro treino começa aqui.'];
        }
        if ($total === 1 && Carbon::parse($stats->last_completed_at)->isToday()) {
            return ['kind' => 'first_completed', 'count' => 1, 'message' => 'Primeiro treino concluído. Sua evolução começou!'];
        }
        if ($weeklyGoal > 0 && $weeklyCompleted >= $weeklyGoal) {
            return ['kind' => 'weekly_goal', 'count' => $weeklyCompleted,
                'message' => 'Você atingiu a frequência de '.$weeklyGoal.($weeklyGoal === 1 ? ' treino' : ' treinos').' da sua ficha nesta semana.'];
        }
        if ($monthly > 0) {
            return ['kind' => 'monthly', 'count' => $monthly,
                'message' => 'Você concluiu '.$monthly.($monthly === 1 ? ' treino' : ' treinos').' neste mês.'];
        }

        return ['kind' => 'new_month', 'count' => 0, 'message' => 'Que tal seu primeiro treino deste mês?'];
    }
}

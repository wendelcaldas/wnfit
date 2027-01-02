<?php

namespace App\Http\Controllers;

use App\Models\StaffNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StaffNotificationController extends Controller
{
    private function inbox(Request $request): Builder
    {
        $organization = $request->user()->organizacoes()->where('organizacoes.ativa', true)->wherePivot('status', 'ativo')->firstOrFail();

        return StaffNotification::where('organizacao_id', $organization->id)->where('user_id', $request->user()->id)->whereNull('dismissed_at');
    }

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate(['before' => ['nullable', 'integer', 'min:1']]);
        $query = $this->inbox($request);
        $unreadCount = (clone $query)->whereNull('read_at')->count();
        $items = $query->when($data['before'] ?? null, fn ($q, $id) => $q->where('id', '<', $id))->latest('id')->limit(21)->get();
        $hasMore = $items->count() > 20;
        $items = $items->take(20);

        return response()->json([
            'notifications' => $items->map->payload()->values(), 'unreadCount' => $unreadCount,
            'nextCursor' => $hasMore ? $items->last()->id : null,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function readAll(Request $request): JsonResponse
    {
        return $this->bulkUpdate($request, false);
    }

    public function clear(Request $request): JsonResponse
    {
        return $this->bulkUpdate($request, true);
    }

    private function bulkUpdate(Request $request, bool $clear): JsonResponse
    {
        $data = $request->validate(['through' => [$clear ? 'required' : 'nullable', 'integer', 'min:1']]);
        $query = $this->inbox($request);
        $last = (clone $query)->latest('id')->first();
        if ($last) {
            $through = min($data['through'] ?? $last->id, $last->id);
            $updates = $clear ? ['dismissed_at' => now(), 'read_at' => now()] : ['read_at' => now()];
            $changed = (clone $query)->where('id', '<=', $through)
                ->when(! $clear, fn ($q) => $q->whereNull('read_at'))->update($updates);
            if ($changed) {
                try {
                    event(new \App\Events\StaffNotificationChanged($clear ? 'cleared' : 'read', $last->organizacao_id, $last->user_id, []));
                } catch (\Throwable $error) {
                    report($error);
                }
            }
        }

        return $this->index($request);
    }

    public function read(Request $request, int $notification): JsonResponse
    {
        $query = $this->inbox($request);
        $item = (clone $query)->whereKey($notification)->firstOrFail();
        DB::transaction(function () use ($query, $notification) {
            $item = (clone $query)->whereKey($notification)->lockForUpdate()->firstOrFail();
            if ($item->read_at === null) {
                $item->update(['read_at' => now()]);
            }
        });

        return response()->json([
            'notification' => $item->fresh()->payload(),
            'unreadCount' => (clone $query)->whereNull('read_at')->count(),
        ])->header('Cache-Control', 'private, no-store');
    }
}

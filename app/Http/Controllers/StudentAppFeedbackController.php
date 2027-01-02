<?php

namespace App\Http\Controllers;

use App\Models\StudentAppFeedback;
use App\Models\Aluno;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StudentAppFeedbackController extends Controller
{
    public function availability(Request $request)
    {
        $last = StudentAppFeedback::where('aluno_id', $request->user('student')->aluno_id)->latest('created_at')->first(['created_at']);

        return response()->json(['showPrompt' => ! $last || $last->created_at->lte(now()->subDays(30))]);
    }

    public function store(Request $request)
    {
        if (is_string($request->input('comment'))) {
            $request->merge(['comment' => trim($request->input('comment'))]);
        }
        $data = $request->validate([
            'sentiment' => ['nullable', Rule::in(['positive', 'neutral', 'negative'])],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);
        if (empty($data['sentiment']) && ($data['comment'] ?? '') === '') {
            throw ValidationException::withMessages(['comment' => 'Escolha uma resposta ou escreva sua sugestão.']);
        }
        DB::transaction(function () use ($request, $data) {
            $student = Aluno::whereKey($request->user('student')->aluno_id)->lockForUpdate()->firstOrFail();
            $last = StudentAppFeedback::where('aluno_id', $student->id)->latest('created_at')->first(['created_at']);
            if ($last && $last->created_at->gt(now()->subDays(30))) {
                throw ValidationException::withMessages(['comment' => 'Sua opinião anterior já foi recebida. Você poderá enviar outra a partir de '.$last->created_at->copy()->addDays(30)->format('d/m/Y').'.']);
            }
            StudentAppFeedback::create([
                'aluno_id' => $student->id, 'organizacao_id' => $student->organizacao_id,
                'sentiment' => $data['sentiment'] ?? null, 'comment' => ($data['comment'] ?? '') !== '' ? $data['comment'] : null,
            ]);
        });

        return response()->json(['message' => 'Opinião enviada. Obrigado por ajudar a melhorar o WNFit!'], 201);
    }

    public function index(Request $request)
    {
        abort_unless($request->user()->is_wnfit_internal, 403);
        $data = $request->validate([
            'sentiment' => ['nullable', Rule::in(['positive', 'neutral', 'negative'])],
            'status' => ['nullable', Rule::in(['new', 'reviewed'])],
        ]);
        $feedback = StudentAppFeedback::query()->with(['student:id,nome', 'organization:id,nome_fantasia'])
            ->when($data['sentiment'] ?? null, fn ($query, $sentiment) => $query->where('sentiment', $sentiment))
            ->when(($data['status'] ?? null) === 'new', fn ($query) => $query->whereNull('reviewed_at'))
            ->when(($data['status'] ?? null) === 'reviewed', fn ($query) => $query->whereNotNull('reviewed_at'))
            ->latest('id')->paginate(20)->through(fn ($item) => [
                'id' => $item->id, 'studentName' => $item->student?->nome,
                'organizationName' => $item->organization?->nome_fantasia,
                'sentiment' => $item->sentiment, 'comment' => $item->comment,
                'createdAt' => $item->created_at->format('d/m/Y H:i'), 'reviewed' => $item->reviewed_at !== null,
            ]);

        return response()->json($feedback)->header('Cache-Control', 'private, no-store');
    }

    public function review(Request $request, int $feedback)
    {
        abort_unless($request->user()->is_wnfit_internal, 403);
        $item = StudentAppFeedback::findOrFail($feedback);
        if (! $item->reviewed_at) $item->update(['reviewed_at' => now()]);

        return response()->json(['reviewed' => true]);
    }
}

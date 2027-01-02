<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentAppFeedback extends Model
{
    protected $table = 'student_app_feedback';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Aluno::class, 'aluno_id');
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organizacao::class, 'organizacao_id');
    }
}

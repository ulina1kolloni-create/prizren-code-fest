<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CaseAssistantSummary extends Model
{
    protected $fillable = [
        'consultation_request_id',
        'lawyer_id',
        'summary',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'summary' => 'array',
            'approved_at' => 'datetime',
        ];
    }

    public function consultationRequest(): BelongsTo
    {
        return $this->belongsTo(ConsultationRequest::class);
    }

    public function lawyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lawyer_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class ConsultationRequest extends Model
{
    use SoftDeletes;

    protected $fillable = ['user_id', 'lawyer_id', 'message', 'appointment_at', 'status'];

    protected function casts(): array
    {
        return [
            'appointment_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lawyer(): BelongsTo
    {
        return $this->belongsTo(Lawyer::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ConversationMessage::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(LawyerReview::class);
    }

    public function caseAssistantSummary(): HasOne
    {
        return $this->hasOne(CaseAssistantSummary::class);
    }

    public function caseAssistantTasks(): HasMany
    {
        return $this->hasMany(CaseAssistantTask::class);
    }

    public function caseAssistantAuditLogs(): HasMany
    {
        return $this->hasMany(CaseAssistantAuditLog::class);
    }
}

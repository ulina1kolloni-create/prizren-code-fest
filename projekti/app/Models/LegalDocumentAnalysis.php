<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LegalDocumentAnalysis extends Model
{
    protected $fillable = [
        'user_id',
        'specialization_id',
        'source_filename',
        'analysis',
    ];

    protected function casts(): array
    {
        return [
            'analysis' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function specialization(): BelongsTo
    {
        return $this->belongsTo(Specialization::class);
    }
}

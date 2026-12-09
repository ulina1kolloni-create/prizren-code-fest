<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lawyer extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'slug',
        'name',
        'title',
        'specialization',
        'specialization_description',
        'city',
        'years_experience',
        'languages',
        'summary',
        'biography',
        'services',
        'qualifications',
        'education',
        'email',
        'phone',
        'photo_url',
        'consultation_fee',
        'is_demo',
        'verified_at',
        'account_status',
        'verification_status',
        'verification_notes',
        'is_featured',
        'credential_document_path',
    ];

    protected function casts(): array
    {
        return [
            'languages' => 'array',
            'is_demo' => 'boolean',
            'verified_at' => 'datetime',
            'is_featured' => 'boolean',
        ];
    }

    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->where($query->getModel()->qualifyColumn('verification_status'), 'approved')
            ->whereNotNull($query->getModel()->qualifyColumn('verified_at'))
            ->where($query->getModel()->qualifyColumn('account_status'), 'active')
            ->where(function (Builder $query) {
                $query->whereNull($query->getModel()->qualifyColumn('user_id'))
                    ->orWhereHas('user', fn (Builder $userQuery) => $userQuery->where('is_active', true));
            });
    }

    public static function homepageFeatured(int $limit = 3): Collection
    {
        $query = static::query()->publiclyVisible();
        $hasFeatured = (clone $query)->where('is_featured', true)->exists();

        return $query->when($hasFeatured, fn (Builder $query) => $query->where('is_featured', true))
            ->latest()
            ->take($limit)
            ->get();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function savedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'saved_lawyers')->withTimestamps();
    }

    public function consultationRequests(): HasMany
    {
        return $this->hasMany(ConsultationRequest::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(LawyerReview::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(LawyerDocument::class);
    }
}

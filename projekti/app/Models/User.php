<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            $user->is_active ??= true;
        });
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'role',
        'password',
        'phone',
        'city',
        'is_active',
        'admin_permissions',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'admin_permissions' => 'array',
        ];
    }

    public function hasAdminPermission(string $permission): bool
    {
        return $this->role === 'super_admin'
            || ($this->role === 'admin' && in_array($permission, $this->admin_permissions ?? [], true))
            || ($this->role === 'moderator' && in_array($permission, ['dashboard', 'verifications'], true));
    }

    public function lawyerProfile(): HasOne
    {
        return $this->hasOne(Lawyer::class);
    }

    public function consultationRequests(): HasMany
    {
        return $this->hasMany(ConsultationRequest::class);
    }

    public function savedLawyers(): BelongsToMany
    {
        return $this->belongsToMany(Lawyer::class, 'saved_lawyers')->withTimestamps();
    }

    public function conversationMessages(): HasMany
    {
        return $this->hasMany(ConversationMessage::class, 'sender_id');
    }

    public function lawyerReviews(): HasMany
    {
        return $this->hasMany(LawyerReview::class);
    }

    public function legalDocumentAnalyses(): HasMany
    {
        return $this->hasMany(LegalDocumentAnalysis::class);
    }

    public function adminNotifications(): HasMany
    {
        return $this->hasMany(AdminNotification::class, 'recipient_id');
    }
}

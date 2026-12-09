<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;

class AdminNotification extends Model
{
    private const LOCALIZED_TITLES = [
        'New lawyer registration' => 'new_lawyer_registration',
        'New client registration' => 'new_client_registration',
        'Suspicious sign-in activity' => 'suspicious_sign_in_activity',
        'New appointment request' => 'new_appointment_request',
        'Lawyer verification requested' => 'lawyer_verification_requested',
        'Lawyer verification updated' => 'lawyer_verification_updated',
        'Appointment updated' => 'appointment_updated',
        'Lawyer account status changed' => 'lawyer_account_status_changed',
        'Client account status changed' => 'client_account_status_changed',
        'Lawyer profile updated' => 'lawyer_profile_updated',
    ];

    protected $fillable = [
        'recipient_id',
        'type',
        'title',
        'body',
        'subject_type',
        'subject_id',
        'read_at',
    ];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    public function getLocalizedTypeAttribute(): string
    {
        $key = 'admin.permissions.'.$this->type;

        return Lang::has($key) ? __($key) : Str::headline($this->type);
    }

    public function getLocalizedTitleAttribute(): string
    {
        $key = self::LOCALIZED_TITLES[$this->title] ?? null;

        return $key ? __('admin.notifications.titles.'.$key) : $this->title;
    }

    public function getLocalizedBodyAttribute(): string
    {
        $key = self::LOCALIZED_TITLES[$this->title] ?? null;
        if ($key === null) {
            return $this->body;
        }

        $parameters = match ($key) {
            'new_lawyer_registration', 'new_client_registration' => $this->matchBody('/^(?<name>.+) created a (?<role>lawyer|client) account\.$/u'),
            'suspicious_sign_in_activity' => $this->body === 'Repeated unsuccessful sign-ins exceeded the alert threshold. Review access and audit activity.'
                ? []
                : null,
            'new_appointment_request' => $this->matchBody('/^(?<client>.+) requested an appointment with (?<lawyer>.+)\.$/u'),
            'lawyer_verification_requested' => $this->matchBody('/^(?<name>.+) submitted a profile for credential review\.$/u'),
            'lawyer_verification_updated' => $this->matchBody('/^(?<name>.+) verification status is now (?<status>.+)\.$/u'),
            'appointment_updated' => $this->matchBody('/^Appointment #(?<id>\d+) status is now (?<status>.+)\.$/u'),
            'lawyer_account_status_changed' => $this->matchBody('/^(?<name>.+) account status is now (?<status>.+)\.$/u'),
            'client_account_status_changed' => $this->matchBody('/^(?<name>.+) account is (?<status>active|suspended)\.$/u'),
            'lawyer_profile_updated' => $this->matchBody('/^(?<name>.+) approved AI-assisted profile changes and requested profile review\.$/u'),
            default => null,
        };

        if ($parameters === null) {
            return $this->body;
        }
        if (isset($parameters['role'])) {
            $parameters['role'] = __('admin.notifications.roles.'.$parameters['role']);
        }
        if (isset($parameters['status'])) {
            $statusKey = 'admin.statuses.'.$parameters['status'];
            $parameters['status'] = Lang::has($statusKey) ? __($statusKey) : Str::headline($parameters['status']);
        }

        return __('admin.notifications.bodies.'.$key, $parameters);
    }

    public static function notifyAdministrators(array $permissions, string $title, string $body, ?Model $subject = null): void
    {
        User::query()
            ->whereIn('role', ['super_admin', 'admin', 'moderator'])
            ->where('is_active', true)
            ->get()
            ->filter(fn (User $user) => collect($permissions)->contains(fn (string $permission) => $user->hasAdminPermission($permission)))
            ->each(fn (User $user) => self::create([
                'recipient_id' => $user->id,
                'type' => $permissions[0] ?? 'platform',
                'title' => $title,
                'body' => $body,
                'subject_type' => $subject ? $subject::class : null,
                'subject_id' => $subject?->getKey(),
            ]));
    }

    private function matchBody(string $pattern): ?array
    {
        return preg_match($pattern, $this->body, $matches) === 1
            ? array_filter($matches, fn (string|int $key) => is_string($key), ARRAY_FILTER_USE_KEY)
            : null;
    }
}

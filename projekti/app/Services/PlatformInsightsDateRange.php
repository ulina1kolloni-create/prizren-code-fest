<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PlatformInsightsDateRange
{
    public function fromRequest(Request $request): array
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $defaultEnd = now()->toDateString();
        $defaultStart = now()->startOfMonth()->subMonths(5)->toDateString();
        $from = Carbon::createFromFormat('!Y-m-d', $filters['from'] ?? $defaultStart);
        $to = Carbon::createFromFormat('!Y-m-d', $filters['to'] ?? $defaultEnd);

        if ($from->gt($to)) {
            throw ValidationException::withMessages(['to' => __('admin.insights.invalid_range')]);
        }

        if ($from->diffInDays($to) > 365) {
            throw ValidationException::withMessages(['from' => __('admin.insights.range_too_large')]);
        }

        return [$from->startOfDay(), $to->endOfDay()];
    }
}

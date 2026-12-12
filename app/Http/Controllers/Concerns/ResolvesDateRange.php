<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

trait ResolvesDateRange
{
    /**
     * @return array{0: Carbon, 1: Carbon, 2: string}
     */
    protected function resolveDateRange(Request $request, string $defaultPeriod = 'month'): array
    {
        $validated = $request->validate([
            'period' => ['nullable', 'in:today,7d,next7,month,last_month,custom'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $period = $validated['period'] ?? null;

        if ($period === null && (isset($validated['from']) || isset($validated['to']))) {
            $period = 'custom';
        }

        $period ??= $defaultPeriod;
        $today = Carbon::today();

        [$from, $to] = match ($period) {
            'today' => [
                $today->copy()->startOfDay(),
                $today->copy()->endOfDay(),
            ],
            '7d' => [
                $today->copy()->subDays(6)->startOfDay(),
                $today->copy()->endOfDay(),
            ],
            'next7' => [
                $today->copy()->startOfDay(),
                $today->copy()->addDays(6)->endOfDay(),
            ],
            'last_month' => [
                $today->copy()->subMonthNoOverflow()->startOfMonth(),
                $today->copy()->subMonthNoOverflow()->endOfMonth(),
            ],
            'custom' => [
                isset($validated['from'])
                    ? Carbon::parse($validated['from'])->startOfDay()
                    : $today->copy()->startOfMonth(),
                isset($validated['to'])
                    ? Carbon::parse($validated['to'])->endOfDay()
                    : $today->copy()->endOfDay(),
            ],
            default => [
                $today->copy()->startOfMonth(),
                $today->copy()->endOfDay(),
            ],
        };

        if ($from->greaterThan($to)) {
            [$from, $to] = [
                $to->copy()->startOfDay(),
                $from->copy()->endOfDay(),
            ];
        }

        return [$from, $to, $period];
    }
}

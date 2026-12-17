<?php

namespace App\Services\Centers;

use App\Models\Center;
use App\Models\CenterSettlement;
use App\Models\Refund;
use App\Models\Transaction;
use Carbon\Carbon;

/**
 * What a center took in and what it owes the main center under their agreement.
 * Amounts are kept per currency and never added across currencies.
 */
class CenterStatement
{
    /** @return array{gross: array<string, float>, refunded: array<string, float>, net: array<string, float>, due: array<string, float>, paid: array<string, float>} */
    public function forPeriod(Center $center, ?Carbon $from = null, ?Carbon $to = null): array
    {
        $gross = Transaction::withoutGlobalScopes()
            ->join('courses', 'courses.id', '=', 'transactions.course_id')
            ->where('courses.center_id', $center->id)
            ->where('transactions.status', Transaction::STATUS_SUCCEEDED)
            ->where('transactions.type', Transaction::TYPE_SUBSCRIPTION_PAYMENT)
            ->when($from, fn ($q) => $q->where('transactions.paid_at', '>=', $from->copy()->startOfDay()))
            ->when($to, fn ($q) => $q->where('transactions.paid_at', '<=', $to->copy()->endOfDay()))
            ->selectRaw('transactions.currency as currency, sum(transactions.amount) as total')
            ->groupBy('transactions.currency')
            ->pluck('total', 'currency')
            ->map(fn ($v) => (float) $v)->all();

        $refunded = Refund::withoutGlobalScopes()
            ->join('transactions', 'transactions.id', '=', 'refunds.transaction_id')
            ->join('courses', 'courses.id', '=', 'transactions.course_id')
            ->where('courses.center_id', $center->id)
            ->when($from, fn ($q) => $q->where('refunds.processed_at', '>=', $from->copy()->startOfDay()))
            ->when($to, fn ($q) => $q->where('refunds.processed_at', '<=', $to->copy()->endOfDay()))
            ->selectRaw('transactions.currency as currency, sum(refunds.amount) as total')
            ->groupBy('transactions.currency')
            ->pluck('total', 'currency')
            ->map(fn ($v) => (float) $v)->all();

        $net = [];
        foreach (array_unique([...array_keys($gross), ...array_keys($refunded)]) as $currency) {
            $net[$currency] = round(($gross[$currency] ?? 0) - ($refunded[$currency] ?? 0), 2);
        }

        $due = [];
        if ($center->finance_model === Center::FINANCE_PERCENTAGE && $center->share_percent) {
            foreach ($net as $currency => $amount) {
                $due[$currency] = round($amount * (float) $center->share_percent / 100, 2);
            }
        }

        $paid = CenterSettlement::where('center_id', $center->id)
            ->when($from, fn ($q) => $q->where('paid_on', '>=', $from->toDateString()))
            ->when($to, fn ($q) => $q->where('paid_on', '<=', $to->toDateString()))
            ->selectRaw('currency, sum(amount) as total')->groupBy('currency')
            ->pluck('total', 'currency')->map(fn ($v) => (float) $v)->all();

        return compact('gross', 'refunded', 'net', 'due', 'paid');
    }

    /** What is still owed, from the first day to today, per currency (zero and negative amounts are left out). */
    public function balance(Center $center): array
    {
        $all = $this->forPeriod($center);
        $balance = [];

        foreach ($all['due'] as $currency => $due) {
            $left = round($due - ($all['paid'][$currency] ?? 0), 2);

            if ($left > 0) {
                $balance[$currency] = $left;
            }
        }

        return $balance;
    }

    /** none | valid | expiring (within 30 days) | expired */
    public function licenseState(Center $center): string
    {
        if ($center->finance_model !== Center::FINANCE_LICENSE || ! $center->license_expires_at) {
            return 'none';
        }

        $today = now()->startOfDay();

        return match (true) {
            $center->license_expires_at->lt($today) => 'expired',
            $center->license_expires_at->lte($today->copy()->addDays(30)) => 'expiring',
            default => 'valid',
        };
    }

    public function termsLabel(Center $center): string
    {
        return match ($center->finance_model) {
            Center::FINANCE_PERCENTAGE => __('Share of :percent% of net revenue', ['percent' => rtrim(rtrim((string) $center->share_percent, '0'), '.')]),
            Center::FINANCE_LICENSE => __('Annual license: :fee :currency', ['fee' => number_format((float) $center->license_fee, 2), 'currency' => $center->license_currency]),
            default => __('No payment owed'),
        };
    }
}
<?php

namespace App\Console\Commands;

use App\Models\Center;
use App\Models\User;
use App\Notifications\CenterAgreementReminder;
use App\Services\Centers\CenterStatement;
use App\Support\Money;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class RemindCenters extends Command
{
    protected $signature = 'centers:remind';

    protected $description = 'Remind centers (and the main center) about a license ending or an amount still open';

    public function handle(CenterStatement $statements): int
    {
        $sent = 0;

        foreach (Center::where('is_active', true)->where('is_mother', false)->get() as $center) {
            // Once every two weeks at most.
            if ($center->last_reminded_at && $center->last_reminded_at->gt(now()->subDays(14))) {
                continue;
            }

            $lines = [];
            $state = $statements->licenseState($center);

            if ($state === 'expired') {
                $lines[] = __('The license of :center ended on :date.', ['center' => $center->name, 'date' => $center->license_expires_at->toDateString()]);
            } elseif ($state === 'expiring') {
                $lines[] = __('The license of :center ends on :date.', ['center' => $center->name, 'date' => $center->license_expires_at->toDateString()]);
            }

            $balance = $statements->balance($center);
            if ($balance !== []) {
                $lines[] = __('The amount still open under the agreement is :amount.', ['amount' => Money::format($balance)]);
            }

            if ($lines === []) {
                continue;
            }

            $admins = $center->members()->wherePivot('is_admin', true)->get();
            $staff = User::role('super_administrator')->get();

            Notification::send($admins->merge($staff)->unique('id'), new CenterAgreementReminder($center, $lines));
            $center->forceFill(['last_reminded_at' => now()])->save();
            $sent++;
        }

        $this->info("Reminders sent for {$sent} center(s).");

        return self::SUCCESS;
    }
}
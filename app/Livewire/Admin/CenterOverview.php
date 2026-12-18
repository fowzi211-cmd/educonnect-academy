<?php

namespace App\Livewire\Admin;

use App\Models\Center;
use App\Models\Course;
use App\Services\Centers\CenterStatement;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/** One page for the platform to compare every center: people, courses, revenue and what is agreed. */
#[Layout('layouts.app')]
class CenterOverview extends Component
{
    /** month | year | all */
    #[Url]
    public string $period = 'year';

    #[Url]
    public string $currency = '';

    private function range(): array
    {
        return match ($this->period) {
            'month' => [now()->startOfMonth(), now()],
            'all' => [null, null],
            default => [now()->startOfYear(), now()],
        };
    }

    public function render(CenterStatement $statements)
    {
        [$from, $to] = $this->range();

        $members = DB::table('center_user')
            ->selectRaw('center_id, count(*) as total, sum(is_lecturer) as lecturers, sum(is_admin) as admins')
            ->groupBy('center_id')->get()->keyBy('center_id');

        $published = Course::withoutGlobalScopes()->where('status', Course::STATUS_PUBLISHED)
            ->selectRaw('center_id, count(*) as total')->groupBy('center_id')->pluck('total', 'center_id');

        $rows = [];
        foreach (Center::orderByDesc('is_mother')->orderBy('name')->get() as $center) {
            $period = $statements->forPeriod($center, $from, $to);
            $m = $members[$center->id] ?? null;

            $rows[] = [
                'center' => $center,
                'people' => (int) ($m->total ?? 0),
                'lecturers' => (int) ($m->lecturers ?? 0),
                'students' => max(0, (int) ($m->total ?? 0) - (int) ($m->lecturers ?? 0) - (int) ($m->admins ?? 0)),
                'courses' => (int) ($published[$center->id] ?? 0),
                'net' => $period['net'],
                'due' => $period['due'],
                'balance' => $center->is_mother ? [] : $statements->balance($center),
                'terms' => $center->is_mother ? '—' : $statements->termsLabel($center),
                'license' => $statements->licenseState($center),
            ];
        }

        $currencies = collect($rows)->flatMap(fn ($r) => array_keys($r['net']))->unique()->values()->all();
        $currency = in_array($this->currency, $currencies, true) ? $this->currency : ($currencies[0] ?? '');
        $max = collect($rows)->max(fn ($r) => $r['net'][$currency] ?? 0) ?: 0;

        $totals = [];
        foreach ($rows as $r) {
            foreach ($r['net'] as $cur => $amount) {
                $totals[$cur] = ($totals[$cur] ?? 0) + $amount;
            }
        }

        return view('livewire.admin.center-overview', compact('rows', 'currencies', 'currency', 'max', 'totals'));
    }
}
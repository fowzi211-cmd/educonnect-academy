<?php

namespace App\Livewire\Admin;

use App\Models\AuditLog;
use App\Models\Center;
use App\Models\CenterSettlement;
use App\Services\Centers\CenterStatement;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** The agreement with one center, what it owes, and the payments it made. Platform staff only. */
#[Layout('layouts.app')]
class CenterTerms extends Component
{
    #[Locked]
    public int $centerId;

    public string $financeModel = Center::FINANCE_NONE;

    public ?string $sharePercent = null;

    public ?string $licenseFee = null;

    public string $licenseCurrency = '';

    public ?string $licenseExpiresAt = null;

    public ?string $termsNotes = null;

    public string $startDate = '';

    public string $endDate = '';

    public ?string $amount = null;

    public string $currency = '';

    public string $paidOn = '';

    public ?string $note = null;

    public ?string $status = null;

    public function mount(Center $center): void
    {
        abort_if($center->is_mother, 404);

        $this->centerId = $center->id;
        $this->financeModel = $center->finance_model ?? Center::FINANCE_NONE;
        $this->sharePercent = $center->share_percent !== null ? (string) $center->share_percent : null;
        $this->licenseFee = $center->license_fee !== null ? (string) $center->license_fee : null;
        $this->licenseCurrency = $center->license_currency ?: Money::defaultCurrency();
        $this->licenseExpiresAt = $center->license_expires_at?->toDateString();
        $this->termsNotes = $center->terms_notes;
        $this->startDate = now()->startOfYear()->toDateString();
        $this->endDate = now()->toDateString();
        $this->currency = Money::defaultCurrency();
        $this->paidOn = now()->toDateString();
    }

    private function center(): Center
    {
        return Center::findOrFail($this->centerId);
    }

    public function saveTerms(): void
    {
        $this->validate([
            'financeModel' => ['required', 'in:none,percentage,license'],
            'sharePercent' => ['nullable', 'required_if:financeModel,percentage', 'numeric', 'min:0', 'max:100'],
            'licenseFee' => ['nullable', 'required_if:financeModel,license', 'numeric', 'min:0'],
            'licenseCurrency' => ['nullable', 'required_if:financeModel,license', 'string', 'size:3'],
            'licenseExpiresAt' => ['nullable', 'required_if:financeModel,license', 'date'],
            'termsNotes' => ['nullable', 'string', 'max:2000'],
        ]);

        $center = $this->center();
        $center->update([
            'finance_model' => $this->financeModel,
            'share_percent' => $this->financeModel === Center::FINANCE_PERCENTAGE ? $this->sharePercent : null,
            'license_fee' => $this->financeModel === Center::FINANCE_LICENSE ? $this->licenseFee : null,
            'license_currency' => $this->financeModel === Center::FINANCE_LICENSE ? strtoupper($this->licenseCurrency) : null,
            'license_expires_at' => $this->financeModel === Center::FINANCE_LICENSE ? $this->licenseExpiresAt : null,
            'terms_notes' => $this->termsNotes,
            'last_reminded_at' => null,
        ]);

        AuditLog::record('center.terms_changed', subject: $center, new: ['model' => $this->financeModel, 'percent' => $this->sharePercent, 'fee' => $this->licenseFee]);
        $this->status = __('Terms saved.');
    }

    public function recordSettlement(): void
    {
        $this->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'currency' => ['required', 'string', 'size:3'],
            'paidOn' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $center = $this->center();
        CenterSettlement::create([
            'center_id' => $center->id, 'amount' => $this->amount, 'currency' => strtoupper($this->currency),
            'paid_on' => $this->paidOn, 'note' => $this->note, 'recorded_by' => Auth::id(),
        ]);

        AuditLog::record('center.settlement_recorded', subject: $center, new: ['amount' => $this->amount, 'currency' => $this->currency]);
        $this->reset(['amount', 'note']);
        $this->status = __('Payment recorded.');
    }

    public function deleteSettlement(int $id): void
    {
        $settlement = CenterSettlement::where('center_id', $this->centerId)->findOrFail($id);
        AuditLog::record('center.settlement_deleted', subject: $this->center(), old: ['amount' => $settlement->amount, 'currency' => $settlement->currency]);
        $settlement->delete();
    }

    public function render(CenterStatement $statements)
    {
        $center = $this->center();
        $period = $statements->forPeriod($center, Carbon::parse($this->startDate), Carbon::parse($this->endDate));

        return view('livewire.admin.center-terms', [
            'center' => $center,
            'period' => $period,
            'balance' => $statements->balance($center),
            'licenseState' => $statements->licenseState($center),
            'settlements' => $center->settlements()->latest('paid_on')->latest('id')->get(),
            'currencies' => Money::courseCurrencies($this->licenseCurrency),
        ]);
    }
}
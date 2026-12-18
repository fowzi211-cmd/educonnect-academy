<?php

namespace App\Livewire\Center;

use App\Models\AuditLog;
use App\Models\Center;
use App\Models\CenterLecturerPayment;
use App\Services\Centers\CenterLecturerStatement;
use App\Support\CenterContext;
use App\Support\Money;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** What the center owes its lecturers, and the payments it made them. */
#[Layout('layouts.app')]
class LecturerPayouts extends Component
{
    public ?string $sharePercent = null;

    public ?int $userId = null;

    public ?string $amount = null;

    public string $currency = '';

    public string $paidOn = '';

    public ?string $note = null;

    public ?string $status = null;

    public function mount(): void
    {
        $center = $this->center();
        $this->sharePercent = $center->lecturer_share_percent !== null ? (string) $center->lecturer_share_percent : null;
        $this->currency = Money::defaultCurrency();
        $this->paidOn = now()->toDateString();
    }

    private function center(): Center
    {
        $id = CenterContext::restrictedId();
        abort_unless($id, 403);

        return Center::findOrFail($id);
    }

    public function saveShare(): void
    {
        $this->validate(['sharePercent' => ['nullable', 'numeric', 'min:0', 'max:100']]);

        $center = $this->center();
        $center->update(['lecturer_share_percent' => $this->sharePercent === null || $this->sharePercent === '' ? null : $this->sharePercent]);
        AuditLog::record('center.lecturer_share_changed', subject: $center, new: ['percent' => $this->sharePercent]);
        $this->status = __('Saved.');
    }

    public function recordPayment(): void
    {
        $center = $this->center();
        $this->validate([
            'userId' => ['required', 'integer'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'currency' => ['required', 'string', 'size:3'],
            'paidOn' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        // Only a lecturer of this center can be paid here.
        abort_unless($center->members()->where('users.id', $this->userId)->wherePivot('is_lecturer', true)->exists(), 404);

        CenterLecturerPayment::create([
            'center_id' => $center->id, 'user_id' => $this->userId, 'amount' => $this->amount, 'currency' => strtoupper($this->currency),
            'paid_on' => $this->paidOn, 'note' => $this->note, 'recorded_by' => Auth::id(),
        ]);

        AuditLog::record('center.lecturer_paid', subject: $center, new: ['user_id' => $this->userId, 'amount' => $this->amount, 'currency' => $this->currency]);
        $this->reset(['amount', 'note']);
        $this->status = __('Payment recorded.');
    }

    public function deletePayment(int $id): void
    {
        $payment = CenterLecturerPayment::where('center_id', $this->center()->id)->findOrFail($id);
        AuditLog::record('center.lecturer_payment_deleted', subject: $this->center(), old: ['user_id' => $payment->user_id, 'amount' => $payment->amount]);
        $payment->delete();
    }

    public function render(CenterLecturerStatement $statements)
    {
        $center = $this->center();

        return view('livewire.center.lecturer-payouts', [
            'center' => $center,
            'rows' => $statements->forCenter($center),
            'lecturers' => $center->members()->wherePivot('is_lecturer', true)->orderBy('users.name')->get(),
            'payments' => CenterLecturerPayment::where('center_id', $center->id)->with('user')->latest('paid_on')->latest('id')->limit(50)->get(),
            'currencies' => Money::courseCurrencies($this->currency),
        ]);
    }
}
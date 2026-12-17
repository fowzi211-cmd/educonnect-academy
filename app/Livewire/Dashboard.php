<?php

namespace App\Livewire;

use App\Support\Money;
use App\Models\Course;
use App\Models\CourseCompletion;
use App\Models\Enrolment;
use App\Models\LiveClass;
use App\Models\PayoutRequest;
use App\Models\Refund;
use App\Models\Subscription;
use App\Models\SupportTicket;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Dashboard extends Component
{
    public function render()
    {
        $user = Auth::user();
        $isStaff = $user->can('access admin panel');

        return view('livewire.dashboard', [
            'isStaff' => $isStaff,
            'operational' => $isStaff ? $this->operationalStats() : null,
            'financial' => $isStaff && $user->can('manage finances') ? $this->financialStats() : null,
            'support' => $isStaff && $user->can('manage support tickets') ? $this->supportStats() : null,
        ]);
    }

    protected function operationalStats(): array
    {
        $people = $this->peopleCounts();

        return [
            'total_users' => $people[0],
            'active_students' => $people[1],
            'active_lecturers' => $people[2],
            'published_courses' => Course::where('status', Course::STATUS_PUBLISHED)->count(),
            'courses_awaiting_review' => Course::where('status', Course::STATUS_UNDER_REVIEW)->count(),
            'upcoming_live_classes' => LiveClass::where('status', LiveClass::STATUS_SCHEDULED)->where('starts_at', '>=', now())->count(),
            'completion_rate' => $this->overallCompletionRate(),
        ];
    }

    /** @return array{0: int, 1: int, 2: int} everyone, students, lecturers: platform-wide, or for the center being worked in */
    protected function peopleCounts(): array
    {
        $centerId = \App\Support\CenterContext::restrictedId();

        if ($centerId === null) {
            return [User::count(), User::role('student')->count(), User::role('lecturer')->count()];
        }

        $members = \Illuminate\Support\Facades\DB::table('center_user')->where('center_id', $centerId);

        return [
            (clone $members)->count(),
            (clone $members)->where('is_admin', false)->where('is_lecturer', false)->count(),
            (clone $members)->where('is_lecturer', true)->count(),
        ];
    }

    protected function overallCompletionRate(): float
    {
        $enrolled = Enrolment::where('status', Enrolment::STATUS_ACTIVE)->count();

        if ($enrolled === 0) {
            return 0.0;
        }

        return round((CourseCompletion::count() / $enrolled) * 100, 1);
    }

    protected function financialStats(): array
    {
        return [
            'active_subscriptions' => Subscription::whereIn('status', Subscription::ACCESS_GRANTING_STATUSES)->count(),
            'mrr' => Money::totals(Subscription::whereIn('status', Subscription::ACCESS_GRANTING_STATUSES), 'monthly_price'),
            'total_revenue' => Money::totals(Transaction::where('status', Transaction::STATUS_SUCCEEDED)),
            'failed_payments' => Transaction::where('status', Transaction::STATUS_FAILED)->where('created_at', '>=', now()->subDays(30))->count(),
            'refunds_30d' => Money::totals(
                Refund::join('transactions', 'transactions.id', '=', 'refunds.transaction_id')->where('refunds.processed_at', '>=', now()->subDays(30)),
                'refunds.amount',
                'transactions.currency',
            ),
            'outstanding_payouts' => Money::totals(PayoutRequest::whereIn('status', [PayoutRequest::STATUS_REQUESTED, PayoutRequest::STATUS_APPROVED])),
        ];
    }

    protected function supportStats(): array
    {
        return [
            'open_tickets' => SupportTicket::whereIn('status', SupportTicket::OPEN_STATUSES)->count(),
            'unassigned_tickets' => SupportTicket::whereIn('status', SupportTicket::OPEN_STATUSES)->whereNull('assigned_to')->count(),
        ];
    }
}

<?php

namespace App\Services\Centers;

use App\Models\Center;
use App\Models\CenterLecturerPayment;
use App\Models\Course;
use App\Models\Refund;
use App\Models\Transaction;
use App\Models\User;

/**
 * What a center owes the lecturers of its courses: a set share of each course's net revenue,
 * given to the course's main lecturer. Amounts stay per currency.
 */
class CenterLecturerStatement
{
    /**
     * @return array<int, array{user: User, net: array<string, float>, due: array<string, float>, paid: array<string, float>, balance: array<string, float>}>
     *                                                                                                                                                       keyed by lecturer id
     */
    public function forCenter(Center $center): array
    {
        $percent = (float) $center->lecturer_share_percent;
        $courses = Course::withoutGlobalScopes()->where('center_id', $center->id)->with('lecturers', 'creator')->get();
        $courseIds = $courses->pluck('id');

        $gross = Transaction::withoutGlobalScopes()
            ->whereIn('course_id', $courseIds)
            ->where('status', Transaction::STATUS_SUCCEEDED)
            ->where('type', Transaction::TYPE_SUBSCRIPTION_PAYMENT)
            ->selectRaw('course_id, currency, sum(amount) as total')->groupBy('course_id', 'currency')->get();

        $refunded = Refund::withoutGlobalScopes()
            ->join('transactions', 'transactions.id', '=', 'refunds.transaction_id')
            ->whereIn('transactions.course_id', $courseIds)
            ->selectRaw('transactions.course_id as course_id, transactions.currency as currency, sum(refunds.amount) as total')
            ->groupBy('transactions.course_id', 'transactions.currency')->get();

        $netByCourse = [];
        foreach ($gross as $row) {
            $netByCourse[$row->course_id][$row->currency] = ($netByCourse[$row->course_id][$row->currency] ?? 0) + (float) $row->total;
        }
        foreach ($refunded as $row) {
            $netByCourse[$row->course_id][$row->currency] = ($netByCourse[$row->course_id][$row->currency] ?? 0) - (float) $row->total;
        }

        $rows = [];
        foreach ($courses as $course) {
            $lecturer = $course->lecturers->firstWhere('pivot.is_primary', true) ?? $course->lecturers->first() ?? $course->creator;

            if (! $lecturer) {
                continue;
            }

            $rows[$lecturer->id] ??= ['user' => $lecturer, 'net' => [], 'due' => [], 'paid' => [], 'balance' => []];

            foreach ($netByCourse[$course->id] ?? [] as $currency => $amount) {
                $rows[$lecturer->id]['net'][$currency] = round(($rows[$lecturer->id]['net'][$currency] ?? 0) + $amount, 2);
            }
        }

        $payments = CenterLecturerPayment::where('center_id', $center->id)
            ->selectRaw('user_id, currency, sum(amount) as total')->groupBy('user_id', 'currency')->get();

        foreach ($payments as $payment) {
            $rows[$payment->user_id] ??= ['user' => User::find($payment->user_id), 'net' => [], 'due' => [], 'paid' => [], 'balance' => []];
            $rows[$payment->user_id]['paid'][$payment->currency] = (float) $payment->total;
        }

        foreach ($rows as $id => $row) {
            foreach ($row['net'] as $currency => $net) {
                $rows[$id]['due'][$currency] = round($net * $percent / 100, 2);
            }

            foreach (array_unique([...array_keys($rows[$id]['due']), ...array_keys($rows[$id]['paid'])]) as $currency) {
                $left = round(($rows[$id]['due'][$currency] ?? 0) - ($rows[$id]['paid'][$currency] ?? 0), 2);

                if ($left != 0) {
                    $rows[$id]['balance'][$currency] = $left;
                }
            }
        }

        return $rows;
    }

    /** What one lecturer is owed in each center that pays a share. @return list<array{center: Center, row: array}> */
    public function forLecturer(User $user): array
    {
        $result = [];

        foreach ($user->centers()->where('is_mother', false)->wherePivot('is_lecturer', true)->get() as $center) {
            if ($center->lecturer_share_percent === null) {
                continue;
            }

            $row = $this->forCenter($center)[$user->id] ?? null;

            if ($row) {
                $result[] = ['center' => $center, 'row' => $row];
            }
        }

        return $result;
    }
}
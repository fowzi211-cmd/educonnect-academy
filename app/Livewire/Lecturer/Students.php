<?php

namespace App\Livewire\Lecturer;

use App\Mail\CourseMessage;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\Enrolment;
use App\Services\Assessments\CourseResults;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

#[Layout('layouts.app')]
class Students extends Component
{
    use WithPagination;

    /** Gmail allows about 500 messages a day. */
    public const MAX_RECIPIENTS = 500;

    public Course $course;

    public string $search = '';

    public bool $composing = false;

    /** null means every active student of the course. */
    public ?int $recipientId = null;

    public string $subject = '';

    public string $message = '';

    public ?string $sentStatus = null;

    public function mount(Course $course): void
    {
        $this->course = $course;
        $this->authorizeCourse();
    }

    private function authorizeCourse(): void
    {
        abort_unless($this->course->isTaughtBy(Auth::user()) || Auth::user()->can('manage enrolments'), 403);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    private function students()
    {
        return $this->course->enrolments()
            ->where('status', Enrolment::STATUS_ACTIVE)
            ->with('user.profile')
            ->when($this->search !== '', fn ($query) => $query->whereHas('user', fn ($user) => $user
                ->where(fn ($q) => $q->where('name', 'like', "%{$this->search}%")->orWhere('email', 'like', "%{$this->search}%"))))
            ->latest('enrolled_at');
    }

    /** Open the message form for one student, or for all of them. */
    public function compose(?int $studentId = null): void
    {
        $this->authorizeCourse();
        $this->resetErrorBag();
        $this->sentStatus = null;
        $this->recipientId = $studentId;
        $this->composing = true;
    }

    public function cancelCompose(): void
    {
        $this->composing = false;
    }

    public function send(): void
    {
        $this->authorizeCourse();
        $this->validate([
            'subject' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        // Only active students of this course can ever receive it, whatever id the browser sends.
        $this->search = '';
        $recipients = $this->students()
            ->when($this->recipientId, fn ($query) => $query->where('user_id', $this->recipientId))
            ->get()
            ->pluck('user')
            ->filter();

        if ($recipients->isEmpty()) {
            $this->addError('message', __('There are no students to send to.'));

            return;
        }

        if ($recipients->count() > self::MAX_RECIPIENTS) {
            $this->addError('message', __('Send to at most :max students at a time.', ['max' => self::MAX_RECIPIENTS]));

            return;
        }

        $key = 'course-mail:'.Auth::id();

        if (RateLimiter::tooManyAttempts($key, 20)) {
            $this->addError('message', __('Too many messages sent. Try again in an hour.'));

            return;
        }

        RateLimiter::hit($key, 3600);
        set_time_limit(300);

        $sent = 0;
        $failed = 0;

        // One message per student, so addresses are never shared between them.
        foreach ($recipients as $student) {
            try {
                Mail::to($student->email)->send(new CourseMessage(
                    $this->subject, $this->message, $this->course->title, Auth::user()->name, Auth::user()->email, $student->name,
                    $this->course->center && ! $this->course->center->is_mother ? $this->course->center->senderName() : null,
                ));
                $sent++;
            } catch (Throwable $e) {
                report($e);
                $failed++;
            }
        }

        AuditLog::record('course.students_emailed', subject: $this->course, new: ['subject' => $this->subject, 'sent' => $sent, 'failed' => $failed]);

        $this->sentStatus = $failed
            ? __('Sent: :sent. Failed: :failed.', ['sent' => $sent, 'failed' => $failed])
            : __('Message sent to :sent student(s).', ['sent' => $sent]);
        $this->composing = false;
        $this->reset(['subject', 'message', 'recipientId']);
    }

    public function export(): StreamedResponse
    {
        $this->authorizeCourse();
        $this->search = '';

        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();
        $sheet->setRightToLeft(app()->getLocale() === 'ar');

        $enrolments = $this->students()->get();
        $results = app(CourseResults::class)->for($this->course, $enrolments->pluck('user_id'));

        $rows = [[__('Name'), __('Email'), __('Mobile Number'), __('Enrolled'), __('Progress'), ...$results['columns'], __('Average')]];

        foreach ($enrolments as $enrolment) {
            $mine = $results['students'][$enrolment->user_id];
            $progress = $this->course->videoProgressPercentFor($enrolment->user);
            $rows[] = [
                $enrolment->user->name,
                $enrolment->user->email,
                $enrolment->user->profile?->mobile_number,
                $enrolment->enrolled_at?->format('Y-m-d'),
                $progress === null ? '' : $progress.'%',
                ...array_column($mine['items'], 'value'),
                $mine['average'] === null ? '' : $mine['average'].'%',
            ];
        }

        // Written as text, so a name starting with "=" is never run as a formula.
        foreach ($rows as $r => $row) {
            foreach ($row as $c => $value) {
                $sheet->setCellValueExplicit([$c + 1, $r + 1], (string) $value, DataType::TYPE_STRING);
            }
        }

        $last = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($rows[0]));
        $sheet->getStyle("A1:{$last}1")->getFont()->setBold(true);
        foreach (range(6, count($rows[0])) as $index) {
            $sheet->getColumnDimensionByColumn($index)->setWidth(24);
        }
        foreach (['A' => 30, 'B' => 34, 'C' => 20, 'D' => 14, 'E' => 12] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        return response()->streamDownload(
            fn () => (new Xlsx($book))->save('php://output'),
            'students-'.Str::limit($this->course->slug, 60, '').'.xlsx',
        );
    }

    public function render()
    {
        $enrolments = $this->students()->paginate(25);

        return view('livewire.lecturer.students', [
            'enrolments' => $enrolments,
            'results' => app(CourseResults::class)->for($this->course, $enrolments->pluck('user_id')),
            'total' => $this->course->enrolments()->where('status', Enrolment::STATUS_ACTIVE)->count(),
            'recipient' => $this->recipientId
                ? $this->course->enrolments()->where('user_id', $this->recipientId)->with('user')->first()?->user
                : null,
        ]);
    }
}
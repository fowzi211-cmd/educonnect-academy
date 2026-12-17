<?php

namespace App\Services\Centers;

use App\Models\Center;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\Transaction;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Everything a center owns, as one Excel file: its people, courses, enrolments and payments. */
class CenterExport
{
    public function build(Center $center): Spreadsheet
    {
        $book = new Spreadsheet;

        $this->sheet($book, 0, 'Members', ['Name', 'Email', 'Role', 'Joined by', 'Joined on'],
            $center->members()->orderBy('users.name')->get()->map(fn ($u) => [
                $u->name, $u->email,
                $u->pivot->is_admin ? 'center administrator' : ($u->pivot->is_lecturer ? 'lecturer' : 'student'),
                $u->pivot->joined_via, (string) $u->pivot->created_at,
            ])->all());

        $courses = Course::withoutGlobalScopes()->where('center_id', $center->id)->orderBy('title')->get();
        $this->sheet($book, 1, 'Courses', ['Title', 'Status', 'Monthly price', 'Currency'],
            $courses->map(fn ($c) => [$c->title, $c->status, $c->monthly_price, $c->currency])->all());

        $courseIds = $courses->pluck('id');

        $this->sheet($book, 2, 'Enrolments', ['Student', 'Email', 'Course', 'Status', 'Enrolled on'],
            Enrolment::withoutGlobalScopes()->whereIn('course_id', $courseIds)->with('user:id,name,email', 'course:id,title')->get()->map(fn ($e) => [
                $e->user?->name, $e->user?->email, $e->course?->title, $e->status, (string) $e->enrolled_at,
            ])->all());

        $this->sheet($book, 3, 'Payments', ['Date', 'Student', 'Course', 'Amount', 'Currency', 'Status', 'Method'],
            Transaction::withoutGlobalScopes()->whereIn('course_id', $courseIds)->with('user:id,name', 'course:id,title')->latest('id')->get()->map(fn ($t) => [
                (string) ($t->paid_at ?? $t->created_at), $t->user?->name, $t->course?->title, $t->amount, $t->currency, $t->status, $t->gateway,
            ])->all());

        $book->setActiveSheetIndex(0);

        return $book;
    }

    public function download(Center $center): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $book = $this->build($center);
        $name = 'center-'.$center->slug.'-'.now()->format('Y-m-d').'.xlsx';

        return response()->streamDownload(function () use ($book) {
            (new Xlsx($book))->save('php://output');
        }, $name, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    private function sheet(Spreadsheet $book, int $index, string $title, array $headings, array $rows): void
    {
        $sheet = $index === 0 ? $book->getActiveSheet() : $book->createSheet($index);
        $sheet->setTitle($title);
        $sheet->fromArray($headings, null, 'A1');
        $sheet->getStyle('A1:'.chr(64 + count($headings)).'1')->getFont()->setBold(true);

        if ($rows !== []) {
            $sheet->fromArray($rows, null, 'A2');
        }
    }
}
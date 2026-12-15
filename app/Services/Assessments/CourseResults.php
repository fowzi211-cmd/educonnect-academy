<?php

namespace App\Services\Assessments;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use Illuminate\Support\Collection;

/** Every student's marks on a course's graded quizzes, exams and assignments. */
class CourseResults
{
    /**
     * @param  Collection<int, int>  $userIds
     * @return array{columns: array<int, string>, students: array<int, array{items: array<int, array{title: string, value: string, tone: string}>, average: ?float}>}
     */
    public function for(Course $course, Collection $userIds): array
    {
        $quizzes = Quiz::where('course_id', $course->id)->where('is_published', true)
            ->where('type', '!=', Quiz::TYPE_SURVEY)->orderBy('id')->get();
        $assignments = Assignment::where('course_id', $course->id)->where('is_published', true)->orderBy('id')->get();

        $attempts = QuizAttempt::whereIn('quiz_id', $quizzes->pluck('id'))->whereIn('user_id', $userIds)->get()
            ->groupBy(fn ($attempt) => $attempt->user_id.':'.$attempt->quiz_id);
        $submissions = AssignmentSubmission::whereIn('assignment_id', $assignments->pluck('id'))->whereIn('user_id', $userIds)->get()
            ->keyBy(fn ($submission) => $submission->user_id.':'.$submission->assignment_id);

        $students = [];

        foreach ($userIds as $userId) {
            $items = [];
            $percents = [];

            foreach ($quizzes as $quiz) {
                $mine = $attempts->get($userId.':'.$quiz->id, collect());
                $best = $mine->where('status', QuizAttempt::STATUS_GRADED)->sortByDesc('score_percent')->first();

                if ($best) {
                    $percents[] = (float) $best->score_percent;
                    $tone = $quiz->pass_mark_percent === null ? 'plain' : ($best->passed ? 'good' : 'bad');
                    $value = round((float) $best->score_percent, 1).'%';
                } elseif ($mine->contains('status', QuizAttempt::STATUS_SUBMITTED)) {
                    [$value, $tone] = [__('Awaiting grading'), 'wait'];
                } elseif ($mine->isNotEmpty()) {
                    [$value, $tone] = [__('In progress'), 'wait'];
                } else {
                    [$value, $tone] = ['—', 'plain'];
                }

                $items[] = ['title' => $quiz->title, 'value' => $value, 'tone' => $tone];
            }

            foreach ($assignments as $assignment) {
                $submission = $submissions->get($userId.':'.$assignment->id);
                [$value, $tone] = ['—', 'plain'];

                if ($submission && $submission->status === AssignmentSubmission::STATUS_GRADED) {
                    $value = (float) $submission->score.' / '.(float) $assignment->max_points;

                    if ((float) $assignment->max_points > 0) {
                        $percents[] = (float) $submission->score / (float) $assignment->max_points * 100;
                    }
                } elseif ($submission) {
                    [$value, $tone] = [__('Awaiting grading'), 'wait'];
                }

                $items[] = ['title' => $assignment->title, 'value' => $value, 'tone' => $tone];
            }

            $students[$userId] = [
                'items' => $items,
                // Average of what has been graded so far; work not yet done is not counted as zero.
                'average' => $percents === [] ? null : round(array_sum($percents) / count($percents), 1),
            ];
        }

        return [
            'columns' => $quizzes->pluck('title')->concat($assignments->pluck('title'))->all(),
            'students' => $students,
        ];
    }
}
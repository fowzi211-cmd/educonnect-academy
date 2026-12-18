<?php

namespace App\Http\Controllers;

use App\Models\Center;
use App\Models\Course;
use App\Models\LecturerProfile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PublicCourseController extends Controller
{
    public function show(string $slug): View|RedirectResponse
    {
        $course = Course::publicListing()
            ->with('category', 'lecturers.lecturerProfile', 'center')
            ->where('slug', $slug)
            ->firstOrFail();

        // A course of a training center is opened inside that center.
        if ($course->center_id !== Center::MOTHER_ID) {
            return redirect()->route('centers.courses.show', [$course->center, $course->slug]);
        }

        return $this->page($course);
    }

    public function centerCourse(Center $center, string $slug): View
    {
        $course = Course::publicListing()
            ->with('category', 'lecturers.lecturerProfile', 'center')
            ->where('slug', $slug)
            ->where('center_id', $center->id)
            ->firstOrFail();

        return $this->page($course);
    }

    private function page(Course $course): View
    {
        return view('public.course-details', [
            'course' => $course,
            'title' => $course->title,
            'description' => $course->short_description,
        ]);
    }

    public function lecturerProfile(User $user): View
    {
        $profile = LecturerProfile::query()
            ->where('user_id', $user->id)
            ->where('status', LecturerProfile::STATUS_APPROVED)
            ->with('user')
            ->firstOrFail();

        $courses = $user->coursesTeaching()->publicListing()->get();

        return view('public.lecturer-profile', [
            'profile' => $profile,
            'courses' => $courses,
            'title' => $user->name,
        ]);
    }
}

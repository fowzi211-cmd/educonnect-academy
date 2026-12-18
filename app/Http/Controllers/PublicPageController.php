<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\Faq;
use App\Models\NewsItem;
use App\Models\Page;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PublicPageController extends Controller
{
    public function home(): View
    {
        return view('public.home', [
            'featuredCourses' => Course::publicListing()
                ->with(['category', 'lecturers', 'center'])
                ->latest('published_at')
                ->take(6)
                ->get(),
            'stats' => $this->stats(),
            'centers' => \App\Models\Center::where('is_active', true)->where('is_mother', false)->orderBy('name')->get(),
            'centerCourseCounts' => Course::publicListing()->selectRaw('center_id, count(*) as total')->groupBy('center_id')->pluck('total', 'center_id'),
            'newsItems' => NewsItem::published()->orderBy('position')->get(),
        ]);
    }

    /**
     * The numbers under the hero. Small numbers advertise an empty site, so a figure appears only
     * once it reaches a threshold, and the whole strip only when at least two real counts qualify.
     * Counted from what visitors can see: courses that are published, the people teaching them and
     * the students enrolled in them (not every account that ever registered).
     *
     * @return array<string, int>
     */
    private function stats(): array
    {
        $minimum = 10;
        $courseIds = Course::publicListing()->pluck('id');

        $counts = [
            'courses' => $courseIds->count(),
            'lecturers' => (int) DB::table('course_lecturers')->whereIn('course_id', $courseIds)->distinct()->count('user_id'),
            'students' => (int) Enrolment::withoutGlobalScopes()->whereIn('course_id', $courseIds)->distinct()->count('user_id'),
            'categories' => Category::where('is_active', true)->count(),
        ];

        $qualifying = array_filter($counts, fn (int $value) => $value >= $minimum);

        $mainFigures = count(array_intersect_key($qualifying, array_flip(['courses', 'lecturers', 'students'])));

        return $mainFigures >= 2 ? $qualifying : [];
    }

    public function about(): View
    {
        return view('public.about', ['page' => $this->pageOrAbort('about')]);
    }

    public function howItWorks(): View
    {
        return view('public.how-it-works', ['page' => $this->pageOrAbort('how-it-works')]);
    }

    public function assessments(): View
    {
        return view('public.assessments', ['title' => __('Assessments')]);
    }

    public function faq(): View
    {
        return view('public.faq', [
            'title' => __('FAQ'),
            'faqs' => Faq::where('is_published', true)->orderBy('position')->get(),
        ]);
    }

    public function contact(): View
    {
        return view('public.contact', ['title' => __('Contact')]);
    }

    public function terms(): View
    {
        return view('public.terms', ['page' => $this->pageOrAbort('terms')]);
    }

    public function privacy(): View
    {
        return view('public.privacy', ['page' => $this->pageOrAbort('privacy')]);
    }

    public function refundPolicy(): View
    {
        return view('public.refund-policy', ['page' => $this->pageOrAbort('refund-policy')]);
    }

    public function cookiePolicy(): View
    {
        return view('public.cookie-policy', ['page' => $this->pageOrAbort('cookie-policy')]);
    }

    protected function pageOrAbort(string $slug): Page
    {
        return Page::where('slug', $slug)->firstOrFail();
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Center;
use App\Models\Course;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CenterPageController extends Controller
{
    public function show(Center $center): View
    {
        abort_unless($center->is_active && ! $center->is_mother, 404);

        $courses = Course::publicListing()
            ->where('center_id', $center->id)
            ->with('category', 'lecturers')
            ->latest('published_at')
            ->get();

        return view('public.center', [
            'center' => $center,
            'courses' => $courses,
            'title' => $center->name,
            'description' => Str::limit((string) $center->description, 150),
        ]);
    }
}
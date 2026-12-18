<?php

namespace App\Http\Controllers;

use App\Models\Center;
use App\Models\Course;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CenterPageController extends Controller
{
    public function lecturer(Center $center, User $user): View
    {
        abort_unless($center->is_active && ! $center->is_mother, 404);

        $lecturer = $center->lecturers()->where('users.id', $user->id)->first();
        abort_unless($lecturer, 404);

        $courses = Course::publicListing()
            ->where('center_id', $center->id)
            ->whereHas('lecturers', fn ($query) => $query->where('users.id', $user->id))
            ->with('category')
            ->latest('published_at')
            ->get();

        return view('public.center-lecturer', [
            'center' => $center,
            'lecturer' => $lecturer,
            'courses' => $courses,
            'title' => $lecturer->name.' - '.$center->name,
            'description' => Str::limit((string) $lecturer->pivot->bio, 150),
            'image' => $center->logoUrl(),
        ]);
    }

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
            'lecturers' => $center->lecturers()->get(),
            'image' => $center->logoUrl(),
            'title' => $center->name,
            'description' => Str::limit((string) $center->description, 150),
        ]);
    }
}
<?php

namespace App\Http\Controllers;

use App\Models\Center;
use App\Models\Course;
use App\Models\LecturerProfile;
use Illuminate\Http\Response;

/** robots.txt and sitemap.xml, built from what visitors can actually see. */
class SeoController extends Controller
{
    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            '# Account and staff areas need a login; there is nothing for search engines to index.',
            'Disallow: /admin',
            'Disallow: /center/',
            'Disallow: /lecturer/',
            'Disallow: /lecturer-application',
            'Disallow: /dashboard',
            'Disallow: /profile',
            'Disallow: /my-',
            'Disallow: /checkout',
            'Disallow: /support-tickets',
            'Disallow: /quizzes/',
            'Disallow: /assignments/',
            'Disallow: /videos/',
            'Disallow: /lesson-resources/',
            '',
            'Sitemap: '.route('sitemap'),
        ];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(): Response
    {
        $urls = [];
        $add = function (string $loc, $modified = null) use (&$urls) {
            $urls[] = ['loc' => $loc, 'lastmod' => $modified?->toDateString()];
        };

        foreach (['home', 'courses.index', 'lecturers.index', 'for-lecturers'] as $name) {
            $add(route($name));
        }

        $centers = Center::where('is_active', true)->where('is_mother', false)->get();
        foreach ($centers as $center) {
            $add(route('centers.show', $center), $center->updated_at);

            foreach ($center->lecturers()->get() as $lecturer) {
                $add(route('centers.lecturers.show', [$center, $lecturer]));
            }
        }

        foreach (Course::publicListing()->with('center')->get() as $course) {
            $add($course->center && ! $course->center->is_mother
                ? route('centers.courses.show', [$course->center, $course->slug])
                : route('courses.show', $course->slug), $course->updated_at);
        }

        foreach (LecturerProfile::where('status', LecturerProfile::STATUS_APPROVED)->get() as $profile) {
            $add(route('lecturers.show', $profile->user_id));
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($urls as $url) {
            $xml .= '  <url><loc>'.e($url['loc']).'</loc>'.($url['lastmod'] ? '<lastmod>'.$url['lastmod'].'</lastmod>' : '').'</url>'."\n";
        }

        return response($xml.'</urlset>'."\n", 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
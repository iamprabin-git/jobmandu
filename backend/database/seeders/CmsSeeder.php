<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Models\SiteSetting;
use Illuminate\Database\Seeder;

class CmsSeeder extends Seeder
{
    public function run(): void
    {
        SiteSetting::query()->firstOrCreate([], [
            'business_name' => 'JobMandu',
            'tagline' => 'Jobs in the UK',
            'country' => 'United Kingdom',
            'email' => 'hello@jobmandu.test',
            'footer_about' => 'JobMandu connects job seekers with verified UK employers. Browse roles across England, Scotland, Wales, and Northern Ireland.',
        ]);

        Page::query()->updateOrCreate(
            ['slug' => 'privacy'],
            [
                'title' => 'Privacy Policy',
                'content' => '<p>We respect your privacy. This policy explains how JobMandu collects and uses personal data when you browse vacancies or submit applications.</p>',
                'is_published' => true,
                'sort_order' => 1,
            ]
        );

        Page::query()->updateOrCreate(
            ['slug' => 'terms'],
            [
                'title' => 'Terms of Use',
                'content' => '<p>By using JobMandu you agree to our terms for browsing listings, creating an account, and applying to roles posted by verified employers.</p>',
                'is_published' => true,
                'sort_order' => 2,
            ]
        );
    }
}

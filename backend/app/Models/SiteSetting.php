<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

#[Fillable([
    'business_name',
    'tagline',
    'logo_path',
    'favicon_path',
    'address',
    'city',
    'postcode',
    'country',
    'phone',
    'email',
    'website',
    'footer_about',
    'social_links',
])]
class SiteSetting extends Model
{
    protected function casts(): array
    {
        return [
            'social_links' => 'array',
        ];
    }

    public static function current(): self
    {
        $defaults = [
            'business_name' => 'JobMandu',
            'tagline' => 'Jobs in the UK',
            'country' => 'United Kingdom',
        ];

        $cachedId = Cache::get('site_settings_id');

        if ($cachedId !== null) {
            $setting = static::query()->find($cachedId);

            if ($setting instanceof self) {
                return $setting;
            }

            static::clearCache();
        }

        $setting = static::query()->firstOrCreate([], $defaults);

        Cache::put('site_settings_id', $setting->getKey(), 3600);

        return $setting;
    }

    public static function clearCache(): void
    {
        Cache::forget('site_settings');
        Cache::forget('site_settings_id');
    }

    protected static function booted(): void
    {
        static::saved(fn () => static::clearCache());
    }

    public function toPublicArray(): array
    {
        return [
            'business_name' => $this->business_name,
            'tagline' => $this->tagline,
            'logo_url' => $this->logo_path ? asset('storage/'.$this->logo_path) : null,
            'favicon_url' => $this->favicon_path ? asset('storage/'.$this->favicon_path) : null,
            'address' => $this->address,
            'city' => $this->city,
            'postcode' => $this->postcode,
            'country' => $this->country,
            'phone' => $this->phone,
            'email' => $this->email,
            'website' => $this->website,
            'footer_about' => $this->footer_about,
            'social_links' => $this->social_links ?? [],
        ];
    }
}

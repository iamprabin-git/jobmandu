<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Http\JsonResponse;

class PageController extends Controller
{
    public function index(): JsonResponse
    {
        $pages = Page::query()
            ->published()
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get()
            ->map(fn (Page $page) => [
                'title' => $page->title,
                'slug' => $page->slug,
            ]);

        return response()->json(['data' => $pages]);
    }

    public function show(string $slug): JsonResponse
    {
        $page = Page::query()
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        return response()->json(['data' => $page->toPublicArray()]);
    }
}

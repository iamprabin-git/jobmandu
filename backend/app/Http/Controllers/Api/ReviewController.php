<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\JsonResponse;

class ReviewController extends Controller
{
    public function index(): JsonResponse
    {
        $reviews = Review::query()
            ->published()
            ->get()
            ->map(fn (Review $review) => $review->toPublicArray());

        return response()->json(['data' => $reviews]);
    }
}

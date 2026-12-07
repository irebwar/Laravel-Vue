<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\PostResource;
use App\Models\Category;
use App\Models\Post;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    /**
     * Return overview metrics and recent posts for the admin dashboard.
     */
    public function __invoke(): JsonResponse
    {
        $recentPosts = Post::query()
            ->with(['category', 'author:id,name'])
            ->latest('updated_at')
            ->limit(5)
            ->get();

        return response()->json([
            'stats' => [
                'total_posts' => Post::query()->count(),
                'published_posts' => Post::query()->where('status', 'published')->count(),
                'draft_posts' => Post::query()->where('status', 'draft')->count(),
                'total_categories' => Category::query()->count(),
                'total_views' => (int) Post::query()->sum('views'),
            ],
            'recent_posts' => PostResource::collection($recentPosts),
        ]);
    }
}

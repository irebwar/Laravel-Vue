<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PublicPostIndexRequest;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\PostResource;
use App\Models\Category;
use App\Models\Post;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Cache;

class PublicPostController extends Controller
{
    /**
     * List published posts with optional validated search and category filtering.
     */
    public function index(PublicPostIndexRequest $request): AnonymousResourceCollection
    {
        $validated = $request->validated();

        $posts = Post::query()
            ->published()
            ->with(['category', 'author:id,name'])
            ->filter([
                'search' => isset($validated['search']) ? trim((string) $validated['search']) : null,
                'category' => $validated['category'] ?? null,
            ])
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(9);

        return PostResource::collection($posts);
    }

    /**
     * Show a single published post and increment its view counter with cooldown protection.
     */
    public function show(Request $request, Post $post): PostResource
    {
        if ($post->status !== 'published') {
            abort(404);
        }

        $fingerprint = hash('sha256', ($request->ip() ?? 'unknown').'|'.substr((string) $request->userAgent(), 0, 200));
        $cooldownKey = "post_view:{$post->id}:{$fingerprint}";

        if (Cache::add($cooldownKey, true, now()->addMinutes(30))) {
            $post->increment('views');
            $post->refresh();
        }

        $post->load(['category', 'author:id,name']);

        return new PostResource($post);
    }

    /**
     * List categories along with published post counts.
     */
    public function categories(): AnonymousResourceCollection
    {
        $categories = Category::query()
            ->withCount(['posts as published_posts_count' => function (Builder $query): void {
                $query->where('status', 'published');
            }])
            ->orderBy('name')
            ->get();

        return CategoryResource::collection($categories);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\PostResource;
use App\Models\Category;
use App\Models\Post;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PublicPostController extends Controller
{
    /**
     * List published posts with optional search and category filtering.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $posts = Post::query()
            ->published()
            ->with(['category', 'author:id,name'])
            ->filter([
                'search' => $request->string('search')->toString() ?: null,
                'category' => $request->string('category')->toString() ?: null,
            ])
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(9);

        return PostResource::collection($posts);
    }

    /**
     * Show a single published post and increment its view counter.
     */
    public function show(Post $post): PostResource
    {
        if ($post->status !== 'published') {
            abort(404);
        }

        $post->increment('views');
        $post->refresh()->load(['category', 'author:id,name']);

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

<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePostRequest;
use App\Http\Requests\UpdatePostRequest;
use App\Http\Resources\PostResource;
use App\Models\Post;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class PostController extends Controller
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * List all posts for administration with filtering.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Post::class);

        $posts = Post::query()
            ->with(['category', 'author:id,name'])
            ->filter([
                'search' => $request->string('search')->toString() ?: null,
                'category' => $request->string('category')->toString() ?: null,
                'status' => $request->string('status')->toString() ?: null,
            ])
            ->latest('updated_at')
            ->paginate(10);

        return PostResource::collection($posts);
    }

    /**
     * Store a newly created post.
     */
    public function store(StorePostRequest $request): JsonResponse
    {
        Gate::authorize('create', Post::class);

        $validated = $request->validated();

        $post = Post::query()->create([
            'user_id' => $request->user()->id,
            'category_id' => $validated['category_id'] ?? null,
            'title' => $validated['title'],
            'slug' => Post::generateUniqueSlug($validated['title']),
            'excerpt' => $this->resolveExcerpt($validated['excerpt'] ?? null, $validated['content']),
            'content' => $validated['content'],
            'status' => $validated['status'],
            'published_at' => $validated['status'] === 'published' ? now() : null,
        ]);

        $this->auditLogger->log(
            action: 'post.created',
            auditable: $post,
            oldValues: null,
            newValues: $this->snapshot($post),
            actor: $request->user(),
            request: $request,
        );

        $post->load(['category', 'author:id,name']);

        return (new PostResource($post))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Update an existing post.
     */
    public function update(UpdatePostRequest $request, Post $post): PostResource
    {
        Gate::authorize('update', $post);

        $validated = $request->validated();
        $oldSnapshot = $this->snapshot($post);
        $oldStatus = $post->status;

        $slug = $post->title !== $validated['title']
            ? Post::generateUniqueSlug($validated['title'], $post->id)
            : $post->slug;

        $publishedAt = $validated['status'] === 'published'
            ? ($post->published_at ?? now())
            : null;

        $post->update([
            'category_id' => $validated['category_id'] ?? null,
            'title' => $validated['title'],
            'slug' => $slug,
            'excerpt' => $this->resolveExcerpt($validated['excerpt'] ?? null, $validated['content']),
            'content' => $validated['content'],
            'status' => $validated['status'],
            'published_at' => $publishedAt,
        ]);

        $action = $oldStatus !== $post->status ? 'post.status_changed' : 'post.updated';

        $this->auditLogger->log(
            action: $action,
            auditable: $post,
            oldValues: $oldSnapshot,
            newValues: $this->snapshot($post),
            actor: $request->user(),
            request: $request,
        );

        $post->load(['category', 'author:id,name']);

        return new PostResource($post);
    }

    /**
     * Delete a post.
     */
    public function destroy(Request $request, Post $post): JsonResponse
    {
        Gate::authorize('delete', $post);

        $oldSnapshot = $this->snapshot($post);
        $this->auditLogger->log(
            action: 'post.deleted',
            auditable: $post,
            oldValues: $oldSnapshot,
            newValues: null,
            actor: $request->user(),
            request: $request,
        );

        $post->delete();

        return response()->json([
            'message' => 'Post deleted successfully.',
        ]);
    }

    /**
     * Derive a clean excerpt when the user leaves it blank.
     */
    private function resolveExcerpt(?string $excerpt, string $content): string
    {
        $trimmed = trim((string) $excerpt);

        if ($trimmed !== '') {
            return $trimmed;
        }

        return Str::limit(strip_tags($content), 160);
    }

    /**
     * Build a compact state snapshot for audit logs.
     *
     * @return array<string, mixed>
     */
    private function snapshot(Post $post): array
    {
        return [
            'title' => $post->title,
            'slug' => $post->slug,
            'status' => $post->status,
            'category_id' => $post->category_id,
        ];
    }
}

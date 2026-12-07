<?php

namespace App\Http\Resources;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Category
 */
class CategoryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'color' => $this->color,
            'posts_count' => $this->whenCounted('posts'),
            'published_posts_count' => $this->when(
                isset($this->published_posts_count),
                fn () => (int) $this->published_posts_count,
            ),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}

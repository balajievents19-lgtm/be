<?php

namespace App\Http\Resources\Api;

use App\Models\GalleryCategory;
use App\Support\Brand;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin GalleryCategory */
class GalleryCategoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $cover = $this->relationLoaded('items')
            ? $this->items->first()
            : null;

        return [
            'id' => $this->id,
            'name' => Brand::rewrite($this->name),
            'slug' => $this->slug,
            'description' => self::readableDescription(Brand::rewrite($this->description)),
            'sort_order' => $this->sort_order,
            'image_count' => $this->when(isset($this->items_count), (int) $this->items_count),
            'cover_image' => $cover
                ? $cover->imageUrl($cover->publicCoverPath())
                : null,
        ];
    }

    public static function readableDescription(?string $description): ?string
    {
        if ($description === null) {
            return null;
        }

        $normalized = preg_replace('/\s*,\s*/', ', ', $description) ?? $description;
        $normalized = preg_replace('/\.(\p{L})/u', '. $1', $normalized) ?? $normalized;

        return preg_replace('/\s{2,}/', ' ', $normalized) ?? $normalized;
    }
}

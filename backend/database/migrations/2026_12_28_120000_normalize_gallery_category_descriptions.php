<?php

use App\Http\Resources\Api\GalleryCategoryResource;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('gallery_categories')) {
            return;
        }

        DB::table('gallery_categories')
            ->orderBy('id')
            ->each(function (object $category): void {
                $description = GalleryCategoryResource::readableDescription(
                    is_string($category->description) ? $category->description : null
                );

                if ($description !== $category->description) {
                    DB::table('gallery_categories')->where('id', $category->id)->update([
                        'description' => $description,
                    ]);
                }
            });

        ContentCache::flushAll();
    }

    public function down(): void
    {
        // Description spacing is a public-copy correction and is not reversed automatically.
    }
};

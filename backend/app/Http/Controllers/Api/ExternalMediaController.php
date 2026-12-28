<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\ExternalMediaResource;
use App\Models\ExternalMedia;
use App\Services\Media\ExternalMediaUrl;
use App\Support\ContentCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExternalMediaController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $homepageOnly = $request->boolean('homepage');

        $payload = ContentCache::remember(
            $homepageOnly ? ContentCache::EXTERNAL_MEDIA.'.homepage' : ContentCache::EXTERNAL_MEDIA,
            function () use ($homepageOnly) {
                $query = ExternalMedia::query()->active()->ordered();

                if ($homepageOnly) {
                    $query->homepage();
                }

                return ExternalMediaResource::collection($query->get())->resolve();
            }
        );

        return response()->json(['data' => $payload]);
    }

    public function show(ExternalMedia $externalMedia): JsonResponse
    {
        $item = ExternalMedia::query()->active()->whereKey($externalMedia->id)->first();
        abort_unless($item instanceof ExternalMedia, 404);

        $resolved = ExternalMediaUrl::resolve((string) $item->url, $item->provider);
        abort_unless(
            ($resolved['mode'] ?? null) === 'embed' && filled($resolved['embed_url'] ?? null),
            404
        );

        $payload = ContentCache::rememberShow('external-media', (string) $externalMedia->id, function () use ($item) {
            return (new ExternalMediaResource($item))->resolve();
        });

        return response()->json(['data' => $payload]);
    }
}

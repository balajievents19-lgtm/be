<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Redirect;
use App\Support\ContentCache;
use Illuminate\Http\JsonResponse;

class RedirectController extends Controller
{
    public function index(): JsonResponse
    {
        $payload = ContentCache::remember(ContentCache::REDIRECTS, function () {
            return Redirect::query()
                ->active()
                ->ordered()
                ->get(['from_path', 'to_url', 'status_code'])
                ->map(fn (Redirect $redirect) => [
                    'from_path' => $redirect->from_path,
                    'to_url' => $redirect->to_url,
                    'status_code' => $redirect->status_code?->value ?? 301,
                ])
                ->values()
                ->all();
        });

        return response()->json(['data' => $payload]);
    }
}

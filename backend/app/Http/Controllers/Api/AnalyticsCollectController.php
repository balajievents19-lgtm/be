<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CollectAnalyticsRequest;
use App\Models\User;
use App\Support\Analytics\AnalyticsCollector;
use Filament\Facades\Filament;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class AnalyticsCollectController extends Controller
{
    public function store(CollectAnalyticsRequest $request, AnalyticsCollector $collector): JsonResponse
    {
        $admin = Auth::guard('web')->user();

        if ($admin instanceof User && $admin->canAccessPanel(Filament::getPanel('admin'))) {
            return response()->json(['status' => 'ignored']);
        }

        $path = (string) $request->validated('path');

        if ($collector->isAdminPath($path)) {
            return response()->json(['status' => 'ignored']);
        }

        $collector->collect($request->validated(), $request);

        return response()->json(['status' => 'ok']);
    }
}

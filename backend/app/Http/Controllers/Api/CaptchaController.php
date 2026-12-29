<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Captcha;
use Illuminate\Http\JsonResponse;

class CaptchaController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json([
            'data' => Captcha::inquiryChallenge(),
        ]);
    }
}

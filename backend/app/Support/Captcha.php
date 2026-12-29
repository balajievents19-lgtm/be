<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class Captcha
{
    public static function inquiryRequired(): bool
    {
        return (bool) config('captcha.inquiry_enabled');
    }

    public static function turnstileReady(): bool
    {
        return (bool) config('captcha.enabled')
            && trim((string) config('captcha.secret')) !== ''
            && trim((string) config('captcha.site_key')) !== '';
    }

    /**
     * @return array{enabled: bool, provider: string, site_key: string|null, challenge_id: string|null, question: string|null}
     */
    public static function inquiryChallenge(): array
    {
        if (! self::inquiryRequired()) {
            return [
                'enabled' => false,
                'provider' => 'none',
                'site_key' => null,
                'challenge_id' => null,
                'question' => null,
            ];
        }

        if (self::turnstileReady()) {
            return [
                'enabled' => true,
                'provider' => 'turnstile',
                'site_key' => (string) config('captcha.site_key'),
                'challenge_id' => null,
                'question' => null,
            ];
        }

        $left = random_int(2, 9);
        $right = random_int(1, 8);
        $id = Str::lower(Str::random(32));
        Cache::put(self::cacheKey($id), $left + $right, now()->addMinutes(10));

        return [
            'enabled' => true,
            'provider' => 'challenge',
            'site_key' => null,
            'challenge_id' => $id,
            'question' => $left.' + '.$right.' = ?',
        ];
    }

    public static function assertValid(Request $request): void
    {
        if (! config('captcha.enabled')) {
            return;
        }

        $secret = trim((string) config('captcha.secret'));
        if ($secret === '') {
            return;
        }

        self::assertTurnstile($request, $secret);
    }

    public static function assertInquiry(Request $request): void
    {
        if (! self::inquiryRequired()) {
            return;
        }

        if (self::turnstileReady()) {
            self::assertTurnstile($request, trim((string) config('captcha.secret')));

            return;
        }

        $id = strtolower(trim((string) $request->input('captcha_id', '')));
        $answer = trim((string) $request->input('captcha_answer', ''));

        if ($id === '' || $answer === '' || ! preg_match('/^[a-z0-9]{32}$/', $id) || ! preg_match('/^[0-9]{1,2}$/', $answer)) {
            throw ValidationException::withMessages([
                'captcha_answer' => ['Please complete the security check.'],
            ]);
        }

        $expected = Cache::pull(self::cacheKey($id));
        if (! is_numeric($expected) || (int) $expected !== (int) $answer) {
            throw ValidationException::withMessages([
                'captcha_answer' => ['Security check failed. Please try again.'],
            ]);
        }
    }

    private static function assertTurnstile(Request $request, string $secret): void
    {
        $token = (string) $request->input('captcha_token', '');
        if ($token === '') {
            throw ValidationException::withMessages([
                'captcha_token' => ['Please complete the security check.'],
            ]);
        }

        $ok = Http::asForm()->timeout(8)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
            'secret' => $secret,
            'response' => $token,
            'remoteip' => $request->ip(),
        ])->json('success');

        if ($ok !== true) {
            throw ValidationException::withMessages([
                'captcha_token' => ['Security check failed. Please try again.'],
            ]);
        }
    }

    private static function cacheKey(string $id): string
    {
        return 'inquiry-captcha:'.$id;
    }
}

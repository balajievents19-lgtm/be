<?php

namespace App\Support;

use App\Support\Seo\SiteCrawler;
use Illuminate\Support\Facades\File;

final class SystemHealth
{
    /**
     * @return array{checked_at: string, php: string, laravel_log: list<string>, crawl_ran_at: string|null, inquiry_captcha: bool, disk_free_mb: int|null}
     */
    public function snapshot(): array
    {
        $logPath = storage_path('logs/laravel.log');
        $free = @disk_free_space(base_path());

        return [
            'checked_at' => now()->timezone(config('app.timezone'))->toDateTimeString(),
            'php' => PHP_VERSION,
            'laravel_log' => $this->recentLogLines($logPath),
            'crawl_ran_at' => app(SiteCrawler::class)->latest()['ran_at'] ?? null,
            'inquiry_captcha' => Captcha::inquiryRequired(),
            'disk_free_mb' => is_numeric($free) ? (int) floor(((float) $free) / 1048576) : null,
        ];
    }

    /**
     * @return list<string>
     */
    private function recentLogLines(string $path): array
    {
        if (! File::exists($path)) {
            return ['No Laravel log file is present yet.'];
        }

        $lines = preg_split("/\r\n|\n|\r/", (string) File::get($path)) ?: [];
        $recent = array_slice(array_values(array_filter($lines, fn (string $line): bool => trim($line) !== '')), -60);

        return array_map(fn (string $line): string => $this->redact($line), $recent);
    }

    private function redact(string $line): string
    {
        $redacted = preg_replace('/(password|secret|token|authorization|api[_-]?key)\s*[:=]\s*\S+/i', '$1=REDACTED', $line);

        return is_string($redacted) ? $redacted : $line;
    }
}

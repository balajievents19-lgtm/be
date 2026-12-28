<?php

namespace App\Support\Seo;

use Illuminate\Support\Str;

final class SeoAnalyzer
{
    /**
     * @return array{
     *     score: int,
     *     status: string,
     *     checks: list<array{label: string, ok: bool, detail: string}>
     * }
     */
    public function analyze(
        ?string $title,
        ?string $description,
        ?string $focusKeyword = null,
        ?string $content = null,
        ?string $slug = null,
        bool $requireKeyword = true,
        bool $requireLongContent = false,
    ): array {
        $title = trim((string) $title);
        $description = trim((string) $description);
        $focusKeyword = trim((string) $focusKeyword);
        $plain = trim(html_entity_decode(strip_tags((string) $content), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $slug = trim((string) $slug);

        $checks = [];
        $checks[] = $this->check(
            'SEO title length',
            $title !== '' && mb_strlen($title) >= 30 && mb_strlen($title) <= 70,
            $title === '' ? 'Add an SEO title.' : mb_strlen($title).' characters. Aim for 30 to 70.'
        );
        $checks[] = $this->check(
            'Meta description length',
            $description !== '' && mb_strlen($description) >= 70 && mb_strlen($description) <= 160,
            $description === '' ? 'Add a meta description.' : mb_strlen($description).' characters. Aim for 70 to 160.'
        );

        if ($focusKeyword !== '') {
            $checks[] = $this->check(
                'Focus keyword in title',
                Str::contains(Str::lower($title), Str::lower($focusKeyword)),
                'Use the focus keyword in the SEO title.'
            );
            $checks[] = $this->check(
                'Focus keyword in description',
                Str::contains(Str::lower($description), Str::lower($focusKeyword)),
                'Use the focus keyword in the meta description.'
            );
            if ($slug !== '') {
                $checks[] = $this->check(
                    'Focus keyword in URL slug',
                    Str::contains(Str::lower($slug), Str::slug($focusKeyword)),
                    'Use the focus keyword in the page slug when it reads naturally.'
                );
            }
            if ($plain !== '') {
                $checks[] = $this->check(
                    'Focus keyword in content',
                    Str::contains(Str::lower($plain), Str::lower($focusKeyword)),
                    'Use the focus keyword in the page content.'
                );
            }
        } elseif ($requireKeyword) {
            $checks[] = $this->check(
                'Focus keyword',
                false,
                'Add one focus keyword so this page can be checked like Yoast.'
            );
        }

        if ($requireLongContent && $plain !== '') {
            $words = str_word_count($plain);
            $checks[] = $this->check(
                'Content length',
                $words >= 300,
                $words.' words. Aim for at least 300 words on articles.'
            );
        }

        $passed = count(array_filter($checks, fn (array $check): bool => $check['ok']));
        $score = (int) round(($passed / max(count($checks), 1)) * 100);

        return [
            'score' => $score,
            'status' => $score >= 80 ? 'good' : ($score >= 50 ? 'ok' : 'needs_work'),
            'checks' => $checks,
        ];
    }

    /**
     * @return array{label: string, ok: bool, detail: string}
     */
    private function check(string $label, bool $ok, string $detail): array
    {
        return [
            'label' => $label,
            'ok' => $ok,
            'detail' => $ok ? 'Looks good.' : $detail,
        ];
    }
}

<?php

namespace App\Support\Seo;

final class ShareLinks
{
    /**
     * @return array<string, string>
     */
    public static function for(string $url, string $title): array
    {
        $encodedUrl = rawurlencode($url);
        $encodedText = rawurlencode(trim($title.' '.$url));

        return [
            'Website' => $url,
            'WhatsApp' => 'https://wa.me/?text='.$encodedText,
            'Facebook' => 'https://www.facebook.com/sharer/sharer.php?u='.$encodedUrl,
            'LinkedIn' => 'https://www.linkedin.com/sharing/share-offsite/?url='.$encodedUrl,
            'X' => 'https://twitter.com/intent/tweet?url='.$encodedUrl.'&text='.rawurlencode($title),
        ];
    }
}

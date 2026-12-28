<?php

namespace App\Services\Seo;

use App\Models\BlogPost;
use App\Models\ExternalMedia;
use App\Models\Faq;
use App\Models\GalleryItem;
use App\Models\Service;
use App\Models\Setting;
use App\Services\Media\ExternalMediaUrl;
use App\Support\Brand;
use App\Support\Media\GalleryVideoEmbed;
use App\Support\PublicNap;
use App\Support\PublicSocialUrl;
use Illuminate\Support\Collection;

class SchemaBuilder
{
    public function __construct(
        protected Setting $settings,
        protected string $siteUrl,
        protected MetaBuilder $meta,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function organization(): array
    {
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            '@id' => $this->siteUrl.'/#organization',
            'name' => Brand::name($this->settings->company_name),
            'url' => $this->siteUrl,
            'description' => Brand::rewrite($this->settings->company_description)
                ?: Brand::rewrite($this->settings->meta_description),
        ];

        if ($logo = $this->meta->absoluteMedia($this->settings->imageUrl($this->settings->logo))) {
            $schema['logo'] = $logo;
            $schema['image'] = $logo;
        }

        if ($email = $this->settings->email) {
            $schema['email'] = $email;
        }

        if ($phone = $this->settings->phone) {
            $schema['telephone'] = $phone;
        }

        $sameAs = $this->socialLinks();
        if ($sameAs !== []) {
            $schema['sameAs'] = $sameAs;
        }

        return $this->filterNull($schema);
    }

    /**
     * @return array<string, mixed>
     */
    public function localBusiness(): array
    {
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'LocalBusiness',
            'additionalType' => 'https://schema.org/ProfessionalService',
            '@id' => $this->siteUrl.'/#localbusiness',
            'name' => Brand::name($this->settings->company_name),
            'url' => $this->siteUrl,
            'description' => Brand::rewrite($this->settings->company_description)
                ?: Brand::rewrite($this->settings->meta_description),
        ];

        if ($logo = $this->meta->absoluteMedia($this->settings->imageUrl($this->settings->logo))) {
            $schema['image'] = $logo;
            $schema['logo'] = $logo;
        }

        if ($phone = $this->settings->phone) {
            $schema['telephone'] = $phone;
        }

        if ($email = $this->settings->email) {
            $schema['email'] = $email;
        }

        // Only a consistent CMS street address is published. Conflicting streets fall back to city.
        $address = PublicNap::publicAddress($this->settings->address);
        $streetAddress = PublicNap::streetAddressForSchema($this->settings->address);
        if ($address !== '') {
            $postal = [
                '@type' => 'PostalAddress',
                'addressCountry' => 'IN',
            ];
            if (is_string($streetAddress) && $streetAddress !== '') {
                $postal['streetAddress'] = $streetAddress;
            }

            $haystack = $address;
            if (stripos($haystack, 'Jhunjhunu') !== false) {
                $postal['addressLocality'] = 'Jhunjhunu';
            }
            if (stripos($haystack, 'Rajasthan') !== false) {
                $postal['addressRegion'] = 'Rajasthan';
            }

            $schema['address'] = $postal;
        }

        $areaServed = $this->areaServed();
        if ($areaServed !== []) {
            $schema['areaServed'] = $areaServed;
        }

        if ($hours = $this->settings->working_hours) {
            $schema['openingHours'] = preg_split("/\r\n|\n|\r/", trim($hours)) ?: [];
        }

        $sameAs = $this->socialLinks();
        if ($sameAs !== []) {
            $schema['sameAs'] = $sameAs;
        }

        if ($map = $this->googleMapsUrl()) {
            $schema['hasMap'] = $map;
        }

        return $this->filterNull($schema);
    }

    /**
     * @return array<string, mixed>
     */
    public function webSite(): array
    {
        return $this->filterNull([
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            '@id' => $this->siteUrl.'/#website',
            'name' => Brand::name($this->settings->company_name),
            'url' => $this->siteUrl,
            'description' => Brand::rewrite($this->settings->meta_description)
                ?: Brand::rewrite($this->settings->company_description),
            'publisher' => [
                '@id' => $this->siteUrl.'/#organization',
            ],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => $this->siteUrl.'/services?search={search_term_string}',
                'query-input' => 'required name=search_term_string',
            ],
        ]);
    }

    /**
     * @param  list<array{name: string, url?: string|null}>  $items
     * @return array<string, mixed>
     */
    public function breadcrumb(array $items): array
    {
        $list = [];

        foreach (array_values($items) as $index => $item) {
            $entry = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item['name'],
            ];

            if (! empty($item['url'])) {
                $entry['item'] = $this->meta->absolute($item['url']);
            }

            $list[] = $entry;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $list,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function article(BlogPost $post): array
    {
        $url = $this->meta->absolute('/blog/'.$post->slug);
        $image = $post->imageUrl($post->featured_image)
            ?: $post->imageUrl($post->opengraph_image);

        return $this->filterNull([
            '@context' => 'https://schema.org',
            '@type' => $post->schema_type ?: 'BlogPosting',
            'headline' => $post->seo_title ?: $post->title,
            'description' => $post->seo_description ?: $post->excerpt,
            'datePublished' => $post->published_at?->toIso8601String(),
            'dateModified' => $post->updated_at?->toIso8601String(),
            'author' => [
                '@type' => 'Person',
                'name' => $post->author ?: (Brand::name($this->settings->company_name)),
            ],
            'publisher' => [
                '@id' => $this->siteUrl.'/#organization',
            ],
            'mainEntityOfPage' => $url,
            'url' => $url,
            'image' => $image ? $this->imageObject((string) $this->meta->absoluteMedia($image), $post->title) : null,
            'keywords' => is_array($post->tags) ? implode(', ', $post->tags) : $post->seo_keywords,
            'wordCount' => str_word_count(strip_tags((string) $post->content)),
            'articleSection' => $post->category?->name,
        ]);
    }

    /**
     * @param  Collection<int, Faq>|iterable<Faq>  $faqs
     * @return array<string, mixed>
     */
    public function faqPage(iterable $faqs): array
    {
        $entities = [];

        foreach ($faqs as $faq) {
            $answer = method_exists($faq, 'plainAnswer')
                ? $faq->plainAnswer()
                : trim(html_entity_decode(strip_tags((string) $faq->answer)));

            if (blank($faq->question) || blank($answer)) {
                continue;
            }

            $entities[] = [
                '@type' => 'Question',
                'name' => Brand::rewrite($faq->question),
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => Brand::rewrite($answer),
                ],
            ];
        }

        if ($entities === []) {
            return [];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $entities,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function imageObject(string $url, ?string $name = null, ?string $caption = null): array
    {
        return $this->filterNull([
            '@context' => 'https://schema.org',
            '@type' => 'ImageObject',
            'contentUrl' => $url,
            'url' => $url,
            'name' => Brand::rewrite($name),
            'caption' => Brand::rewrite($caption),
            'creditText' => Brand::name($this->settings->company_name),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function service(Service $service): array
    {
        $url = $this->meta->absolute('/services/'.$service->slug);
        $image = $this->meta->absoluteMedia($service->imageUrl($service->featured_image));

        return $this->filterNull([
            '@context' => 'https://schema.org',
            '@type' => 'Service',
            'name' => $service->name,
            'description' => $service->seo_description ?: $service->short_description,
            'url' => $url,
            'provider' => [
                '@id' => $this->siteUrl.'/#localbusiness',
            ],
            'image' => $image,
            'areaServed' => [
                ['@type' => 'City', 'name' => 'Jhunjhunu'],
                ['@type' => 'City', 'name' => 'Mandawa'],
                ['@type' => 'City', 'name' => 'Alsisar'],
                ['@type' => 'City', 'name' => 'Khetri'],
                ['@type' => 'AdministrativeArea', 'name' => 'Rajasthan'],
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function galleryImage(GalleryItem $item): array
    {
        $coverPath = $item->publicCoverPath();
        $url = $coverPath ? $this->meta->absoluteMedia($item->imageUrl($coverPath)) : null;
        $pageUrl = $this->meta->absolute('/gallery/'.$item->slug);

        return $this->filterNull([
            ...$this->imageObject(
                (string) $url,
                $item->title,
                $item->caption ?: $item->alt_text
            ),
            'url' => $pageUrl,
            'datePublished' => $item->created_at?->toIso8601String(),
            'dateModified' => $item->updated_at?->toIso8601String(),
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function galleryVideo(GalleryItem $item): ?array
    {
        if (! $item->isVideo()) {
            return null;
        }

        $embed = GalleryVideoEmbed::resolve($item->video_source?->value, $item->video_url ?: $item->youtube_url);
        $contentUrl = $embed['open_url'] ?? $embed['embed_url'] ?? null;
        if (! filled($contentUrl)) {
            return null;
        }

        $coverPath = $item->publicCoverPath();
        $thumb = $coverPath ? $this->meta->absoluteMedia($item->imageUrl($coverPath)) : ($embed['poster_url'] ?? null);
        $pageUrl = $this->meta->absolute('/gallery/'.$item->slug);

        return $this->filterNull([
            '@context' => 'https://schema.org',
            '@type' => 'VideoObject',
            'name' => $item->title,
            'description' => $item->seo_description ?: ($item->caption ?: $item->description),
            'thumbnailUrl' => $thumb,
            'contentUrl' => $contentUrl,
            'embedUrl' => $embed['embed_url'] ?? null,
            'url' => $pageUrl,
            'uploadDate' => $item->created_at?->toIso8601String(),
            'dateModified' => $item->updated_at?->toIso8601String(),
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function externalMediaVideo(ExternalMedia $item): ?array
    {
        $resolved = ExternalMediaUrl::resolve((string) $item->url, $item->provider);
        $embedUrl = $resolved['embed_url'] ?? null;
        if (($resolved['mode'] ?? null) !== 'embed' || ! filled($embedUrl)) {
            return null;
        }

        $thumb = $item->thumbnail_url
            ? $this->meta->absoluteMedia($item->thumbnail_url)
            : null;
        $pageUrl = $this->meta->absolute('/media/'.$item->id);
        $description = Brand::rewrite($item->description) ?: Brand::rewrite($item->title);

        return $this->filterNull([
            '@context' => 'https://schema.org',
            '@type' => 'VideoObject',
            'name' => Brand::rewrite($item->title),
            'description' => $description,
            'thumbnailUrl' => $thumb,
            'embedUrl' => $embedUrl,
            'url' => $pageUrl,
            'uploadDate' => $item->created_at?->toIso8601String(),
            'dateModified' => $item->updated_at?->toIso8601String(),
        ]);
    }

    /**
     * Generic Event schema for promotions / bookings.
     *
     * @param  array{
     *     name: string,
     *     description?: string|null,
     *     startDate: string,
     *     endDate?: string|null,
     *     url?: string|null,
     *     image?: string|null,
     *     locationName?: string|null,
     *     locationAddress?: string|null
     * }  $event
     * @return array<string, mixed>
     */
    public function event(array $event): array
    {
        $location = null;
        if (! empty($event['locationName']) || ! empty($event['locationAddress'])) {
            $location = $this->filterNull([
                '@type' => 'Place',
                'name' => $event['locationName'] ?? (Brand::name($this->settings->company_name)),
                'address' => $event['locationAddress'] ?? $this->settings->address,
            ]);
        }

        return $this->filterNull([
            '@context' => 'https://schema.org',
            '@type' => 'Event',
            'name' => $event['name'],
            'description' => $event['description'] ?? null,
            'startDate' => $event['startDate'],
            'endDate' => $event['endDate'] ?? null,
            'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
            'eventStatus' => 'https://schema.org/EventScheduled',
            'url' => isset($event['url']) ? $this->meta->absolute($event['url']) : $this->siteUrl,
            'image' => $this->meta->absoluteMedia(
                $event['image'] ?? $this->settings->imageUrl($this->settings->opengraph_image)
            ),
            'location' => $location,
            'organizer' => [
                '@id' => $this->siteUrl.'/#organization',
            ],
        ]);
    }

    /**
     * @return list<string>
     */
    private function socialLinks(): array
    {
        return collect([
            $this->settings->facebook,
            $this->settings->instagram,
            $this->settings->youtube,
            $this->settings->linkedin,
            $this->settings->twitter,
            $this->googleMapsUrl(),
        ])->map(fn (?string $url) => PublicSocialUrl::sanitize($url) ?: $this->publicHttpsUrl($url))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function googleMapsUrl(): ?string
    {
        return $this->publicHttpsUrl($this->settings->google_reviews_url);
    }

    private function publicHttpsUrl(?string $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '' || ! preg_match('#^https://#i', $url)) {
            return null;
        }

        return $url;
    }

    /**
     * Cities/state already named in CMS copy — never invent locations.
     *
     * @return list<array{ '@type': string, name: string }>
     */
    private function areaServed(): array
    {
        $haystack = strtolower(implode(' ', array_filter([
            (string) $this->settings->company_description,
            (string) $this->settings->meta_description,
            (string) $this->settings->meta_keywords,
            (string) $this->settings->homepage_seo_keywords,
            (string) $this->settings->address,
        ])));

        $places = [
            'Jhunjhunu' => 'City',
            'Mandawa' => 'City',
            'Alsisar' => 'City',
            'Khetri' => 'City',
            'Rajasthan' => 'State',
        ];

        $served = [];
        foreach ($places as $name => $type) {
            if (str_contains($haystack, strtolower($name))) {
                $served[] = [
                    '@type' => $type,
                    'name' => $name,
                ];
            }
        }

        return $served;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function filterNull(array $data): array
    {
        return array_filter(
            $data,
            static fn (mixed $value) => $value !== null && $value !== '' && $value !== []
        );
    }
}

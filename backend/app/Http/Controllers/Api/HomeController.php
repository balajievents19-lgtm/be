<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\HomeResource;
use App\Models\BlogPost;
use App\Models\CtaSection;
use App\Models\EventOverview;
use App\Models\EventType;
use App\Models\ExternalMedia;
use App\Models\Faq;
use App\Models\GalleryCategory;
use App\Models\GalleryItem;
use App\Models\HeroSlide;
use App\Models\HomepageSection;
use App\Models\OfficeLocation;
use App\Models\Service;
use App\Models\Statistic;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Services\Google\GoogleReviewsService;
use App\Services\WebsiteCmsService;
use App\Support\ContentCache;
use Illuminate\Http\JsonResponse;

class HomeController extends Controller
{
    public function __construct(
        private readonly WebsiteCmsService $websiteCmsService,
        private readonly GoogleReviewsService $googleReviews,
    ) {}

    public function show(): JsonResponse
    {
        $payload = ContentCache::remember(ContentCache::HOME, function () {
            $settings = $this->websiteCmsService->settings();

            $hero = HeroSlide::query()
                ->active()
                ->ordered()
                ->get();

            $featuredServices = Service::query()
                ->active()
                ->homepage()
                ->ordered()
                ->select([
                    'id',
                    'name',
                    'slug',
                    'short_description',
                    'featured_image',
                    'icon',
                    'featured',
                    'show_on_homepage',
                    'sort_order',
                    'status',
                ])
                ->get();

            $eventsOverview = EventOverview::query()
                ->active()
                ->homepage()
                ->ordered()
                ->select([
                    'id',
                    'title',
                    'caption',
                    'description',
                    'image',
                    'link_url',
                    'featured',
                    'homepage_featured',
                    'sort_order',
                    'status',
                ])
                ->take(6)
                ->get();

            $galleryCategories = GalleryCategory::query()
                ->active()
                ->ordered()
                ->withCount(['items' => fn ($query) => $query->active()->withPublicPreview()])
                ->with(['items' => function ($query): void {
                    $query->active()
                        ->withPublicPreview()
                        ->ordered()
                        ->select([
                            'id',
                            'gallery_category_id',
                            'image',
                            'thumbnail',
                            'sort_order',
                            'status',
                        ])
                        ->limit(1);
                }])
                ->get()
                ->filter(fn (GalleryCategory $category) => (int) $category->items_count > 0)
                ->take(4)
                ->values();

            $homepageExternalMedia = ExternalMedia::query()
                ->active()
                ->homepage()
                ->ordered()
                ->select([
                    'id',
                    'title',
                    'media_type',
                    'provider',
                    'url',
                    'thumbnail',
                    'description',
                    'sort_order',
                    'homepage_featured',
                    'status',
                ])
                ->get();

            if ($homepageExternalMedia->isEmpty()) {
                $homepageExternalMedia = ExternalMedia::query()
                    ->active()
                    ->ordered()
                    ->select([
                        'id',
                        'title',
                        'media_type',
                        'provider',
                        'url',
                        'thumbnail',
                        'description',
                        'sort_order',
                        'homepage_featured',
                        'status',
                    ])
                    ->take(12)
                    ->get();
            }

            $eventTypes = EventType::query()
                ->active()
                ->ordered()
                ->get();

            $featuredCustomerReviews = Testimonial::query()
                ->active()
                ->googleReviewsFeatured()
                ->ordered()
                ->select([
                    'id',
                    'type',
                    'name',
                    'quote',
                    'body',
                    'avatar',
                    'image',
                    'rating',
                    'video_url',
                    'featured',
                    'homepage_featured',
                    'google_reviews_featured',
                    'sort_order',
                    'status',
                ])
                ->take(4)
                ->get();

            $testimonials = Testimonial::query()
                ->active()
                ->homepage()
                ->clientSays()
                ->ordered()
                ->select([
                    'id',
                    'type',
                    'name',
                    'quote',
                    'body',
                    'avatar',
                    'image',
                    'rating',
                    'video_url',
                    'featured',
                    'homepage_featured',
                    'google_reviews_featured',
                    'sort_order',
                    'status',
                ])
                ->get();

            $successStories = Testimonial::query()
                ->active()
                ->homepage()
                ->successStories()
                ->ordered()
                ->select([
                    'id',
                    'type',
                    'name',
                    'quote',
                    'body',
                    'avatar',
                    'image',
                    'rating',
                    'video_url',
                    'featured',
                    'homepage_featured',
                    'google_reviews_featured',
                    'sort_order',
                    'status',
                ])
                ->get();

            $featuredBlog = BlogPost::query()
                ->with('category:id,name,slug')
                ->published()
                ->ordered()
                ->select([
                    'id',
                    'blog_category_id',
                    'title',
                    'slug',
                    'excerpt',
                    'featured_image',
                    'thumbnail',
                    'alt_text',
                    'featured',
                    'homepage_featured',
                    'published_at',
                    'reading_time',
                    'author',
                    'tags',
                    'status',
                ])
                ->take(4)
                ->get();

            $featuredFaqs = Faq::query()
                ->with('category:id,name,slug')
                ->active()
                ->homepage()
                ->ordered()
                ->select([
                    'id',
                    'faq_category_id',
                    'question',
                    'slug',
                    'answer',
                    'featured',
                    'homepage_featured',
                    'sort_order',
                    'status',
                ])
                ->get();

            $statistics = config('seo.public_statistics_verified')
                ? Statistic::query()
                    ->active()
                    ->homepage()
                    ->ordered()
                    ->get(['id', 'label', 'value', 'icon', 'suffix', 'sort_order', 'show_on_homepage', 'status'])
                : collect();

            $ctaSections = CtaSection::query()
                ->active()
                ->homepage()
                ->ordered()
                ->get();

            $officeLocations = OfficeLocation::query()
                ->active()
                ->ordered()
                ->get();

            $featuredGallery = GalleryItem::query()
                ->active()
                ->homepage()
                ->withPublicPreview()
                ->ordered()
                ->with('category:id,name,slug')
                ->take(8)
                ->get();

            $teamMembers = TeamMember::query()
                ->active()
                ->ordered()
                ->get();

            return (new HomeResource([
                'settings' => $settings,
                'header_navigation' => $this->websiteCmsService->headerNavigation(),
                'footer_navigation' => $this->websiteCmsService->footerNavigation(),
                'hero' => $hero,
                'featured_services' => $featuredServices,
                'events_overview' => $eventsOverview,
                'featured_gallery' => $featuredGallery,
                'gallery_categories' => $galleryCategories,
                'external_media' => $homepageExternalMedia,
                'event_types' => $eventTypes,
                'testimonials' => $testimonials,
                'featured_customer_reviews' => $featuredCustomerReviews,
                'success_stories' => $successStories,
                'featured_blog' => $featuredBlog,
                'featured_faqs' => $featuredFaqs,
                'statistics' => $statistics,
                'cta_sections' => $ctaSections,
                'team_members' => $teamMembers,
                'office_locations' => $officeLocations,
                'google_reviews' => $this->googleReviews->publicPayload(),
                'sections' => HomepageSection::visibilityMap(),
            ]))->response()->getData(true);
        });

        return response()->json($payload);
    }
}

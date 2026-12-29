<?php

use App\Http\Controllers\Api\AdminAnalyticsController;
use App\Http\Controllers\Api\AnalyticsCollectController;
use App\Http\Controllers\Api\BlogController;
use App\Http\Controllers\Api\CaptchaController;
use App\Http\Controllers\Api\ContactController;
use App\Http\Controllers\Api\Customer\AccountSecurityController;
use App\Http\Controllers\Api\Customer\AuthController as CustomerAuthController;
use App\Http\Controllers\Api\Customer\OAuthController;
use App\Http\Controllers\Api\Customer\EmailVerificationController;
use App\Http\Controllers\Api\Customer\SessionController;
use App\Http\Controllers\Api\Customer\SocialAccountController;
use App\Http\Controllers\Api\EventOverviewController;
use App\Http\Controllers\Api\EventTypeController;
use App\Http\Controllers\Api\ExternalMediaController;
use App\Http\Controllers\Api\GeoController;
use App\Http\Controllers\Api\GoogleReviewsController;
use App\Http\Controllers\Api\FaqController;
use App\Http\Controllers\Api\GalleryController;
use App\Http\Controllers\Api\GalleryDownloadController;
use App\Http\Controllers\Api\HeroSlideController;
use App\Http\Controllers\Api\HomeController;
use App\Http\Controllers\Api\NavigationController;
use App\Http\Controllers\Api\NewsletterController;
use App\Http\Controllers\Api\SeoController;
use App\Http\Controllers\Api\ServiceCatalogController;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\TestimonialController;
use Illuminate\Support\Facades\Route;

Route::get('/home', [HomeController::class, 'show'])->name('api.home');
Route::get('/navigation', [NavigationController::class, 'index'])->name('api.navigation.index');
Route::get('/hero-slides', [HeroSlideController::class, 'index']);
Route::get('/settings', [SettingController::class, 'show']);
Route::get('/seo', [SeoController::class, 'show'])->name('api.seo.show');
Route::get('/seo/resolve', [SeoController::class, 'resolve'])->name('api.seo.resolve');
Route::get('/services', [ServiceController::class, 'index'])->name('api.services.index');
Route::get('/services/{slug}', [ServiceController::class, 'show'])->name('api.services.show');
Route::get('/service-categories', [ServiceCatalogController::class, 'categories'])->name('api.service-categories.index');
Route::get('/service-packages', [ServiceCatalogController::class, 'packages'])->name('api.service-packages.index');
Route::get('/gallery', [GalleryController::class, 'index'])->name('api.gallery.index');
Route::get('/gallery/categories', [GalleryController::class, 'categories'])->name('api.gallery.categories');
Route::get('/gallery/categories/{slug}', [GalleryController::class, 'category'])->name('api.gallery.categories.show');
Route::get('/gallery/{slug}', [GalleryController::class, 'show'])->name('api.gallery.show');
Route::get('/blog', [BlogController::class, 'index'])->name('api.blog.index');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('api.blog.show');
Route::get('/faqs', [FaqController::class, 'index'])->name('api.faqs.index');
Route::get('/faqs/{slug}', [FaqController::class, 'show'])->name('api.faqs.show');
Route::get('/event-overviews', [EventOverviewController::class, 'index'])->name('api.event-overviews.index');
Route::get('/event-types', [EventTypeController::class, 'index'])->name('api.event-types.index');
Route::get('/external-media', [ExternalMediaController::class, 'index'])->name('api.external-media.index');
Route::get('/external-media/{externalMedia}', [ExternalMediaController::class, 'show'])
    ->whereNumber('externalMedia')
    ->name('api.external-media.show');
Route::get('/redirects', [\App\Http\Controllers\Api\RedirectController::class, 'index'])->name('api.redirects.index');
Route::get('/testimonials', [TestimonialController::class, 'index'])->name('api.testimonials.index');
Route::get('/google-reviews', [GoogleReviewsController::class, 'show'])->name('api.google-reviews.show');
Route::get('/geo/reverse', [GeoController::class, 'reverse'])
    ->middleware('throttle:geo')
    ->name('api.geo.reverse');
Route::get('/geo/search', [GeoController::class, 'search'])
    ->middleware('throttle:geo')
    ->name('api.geo.search');
Route::get('/captcha', [CaptchaController::class, 'show'])
    ->middleware('throttle:api')
    ->name('api.captcha.show');
Route::post('/contact', [ContactController::class, 'store'])
    ->middleware('throttle:contact')
    ->name('api.contact.store');
Route::post('/newsletter', [NewsletterController::class, 'store'])
    ->middleware('throttle:newsletter')
    ->name('api.newsletter.store');
Route::post('/analytics/collect', [AnalyticsCollectController::class, 'store'])
    ->middleware('throttle:analytics')
    ->name('api.analytics.collect');

Route::middleware('auth')->prefix('admin/analytics')->group(function (): void {
    Route::get('/live', [AdminAnalyticsController::class, 'live'])->name('api.admin.analytics.live');
    Route::get('/overview', [AdminAnalyticsController::class, 'overview'])->name('api.admin.analytics.overview');
    Route::get('/reports', [AdminAnalyticsController::class, 'reports'])->name('api.admin.analytics.reports');
    Route::get('/sessions/{analyticsSession}', [AdminAnalyticsController::class, 'session'])->name('api.admin.analytics.session');
});

Route::middleware('auth')->prefix('room-events')->group(function (): void {
    Route::get('/', [\App\Http\Controllers\Api\RoomEventController::class, 'index'])->name('api.room-events.index');
    Route::post('/', [\App\Http\Controllers\Api\RoomEventController::class, 'store'])->name('api.room-events.store');
    Route::get('/hotels', [\App\Http\Controllers\Api\RoomEventController::class, 'hotels'])->name('api.room-events.hotels.index');
    Route::post('/hotels', [\App\Http\Controllers\Api\RoomEventController::class, 'storeHotel'])->name('api.room-events.hotels.store');
    Route::get('/hotels/{roomHotel}/rooms', [\App\Http\Controllers\Api\RoomEventController::class, 'rooms'])->name('api.room-events.hotels.rooms.index');
    Route::post('/hotels/{roomHotel}/rooms', [\App\Http\Controllers\Api\RoomEventController::class, 'storeRoom'])->name('api.room-events.hotels.rooms.store');
    Route::put('/guests/{roomEventGuest}', [\App\Http\Controllers\Api\RoomEventController::class, 'updateGuest'])->name('api.room-events.guests.update');
    Route::post('/guests/{roomEventGuest}/allocate', [\App\Http\Controllers\Api\RoomEventController::class, 'allocate'])->name('api.room-events.guests.allocate');
    Route::post('/guests/{roomEventGuest}/check-in', [\App\Http\Controllers\Api\RoomEventController::class, 'checkIn'])->name('api.room-events.guests.check-in');
    Route::post('/guests/{roomEventGuest}/check-out', [\App\Http\Controllers\Api\RoomEventController::class, 'checkOut'])->name('api.room-events.guests.check-out');
    Route::post('/guests/{roomEventGuest}/id-proof', [\App\Http\Controllers\Api\RoomEventController::class, 'uploadIdProof'])->name('api.room-events.guests.id-proof.store');
    Route::get('/guests/{roomEventGuest}/id-proof', [\App\Http\Controllers\Api\RoomEventController::class, 'downloadIdProof'])->name('api.room-events.guests.id-proof.show');
    Route::get('/guests/{roomEventGuest}/whatsapp-id-reminder', [\App\Http\Controllers\Api\RoomEventController::class, 'whatsappIdReminder'])->name('api.room-events.guests.whatsapp-id-reminder');
    Route::get('/guests/{roomEventGuest}/whatsapp-check-in', [\App\Http\Controllers\Api\RoomEventController::class, 'whatsappCheckIn'])->name('api.room-events.guests.whatsapp-check-in');
    Route::get('/allocations/{roomAllocation}/whatsapp', [\App\Http\Controllers\Api\RoomEventController::class, 'whatsapp'])->name('api.room-events.allocations.whatsapp');
    Route::get('/{roomEvent}', [\App\Http\Controllers\Api\RoomEventController::class, 'show'])->whereNumber('roomEvent')->name('api.room-events.show');
    Route::get('/{roomEvent}/guests', [\App\Http\Controllers\Api\RoomEventController::class, 'guests'])->whereNumber('roomEvent')->name('api.room-events.guests.index');
    Route::post('/{roomEvent}/guests', [\App\Http\Controllers\Api\RoomEventController::class, 'storeGuest'])->whereNumber('roomEvent')->name('api.room-events.guests.store');
    Route::post('/{roomEvent}/guests/import', [\App\Http\Controllers\Api\RoomEventController::class, 'importGuests'])->whereNumber('roomEvent')->name('api.room-events.guests.import');
    Route::get('/{roomEvent}/guests/export', [\App\Http\Controllers\Api\RoomEventController::class, 'exportGuests'])->whereNumber('roomEvent')->name('api.room-events.guests.export');
    Route::get('/{roomEvent}/allocations/export', [\App\Http\Controllers\Api\RoomEventController::class, 'exportAllocations'])->whereNumber('roomEvent')->name('api.room-events.allocations.export');
    Route::post('/{roomEvent}/auto-allocate', [\App\Http\Controllers\Api\RoomEventController::class, 'autoAllocate'])->whereNumber('roomEvent')->name('api.room-events.auto-allocate');
});

Route::middleware('auth')->prefix('staff-content')->group(function (): void {
    Route::post('/gallery-items', [\App\Http\Controllers\StaffContentController::class, 'storeGalleryItem']);
    Route::put('/gallery-items/{galleryItem}', [\App\Http\Controllers\StaffContentController::class, 'updateGalleryItem']);
    Route::delete('/gallery-items/{galleryItem}', [\App\Http\Controllers\StaffContentController::class, 'destroyGalleryItem']);
    Route::post('/gallery-items/{galleryItem}/approve', [\App\Http\Controllers\StaffContentController::class, 'approveGalleryItem']);
    Route::post('/gallery-items/{galleryItem}/reject', [\App\Http\Controllers\StaffContentController::class, 'rejectGalleryItem']);
    Route::post('/gallery-items/{galleryItem}/unpublish', [\App\Http\Controllers\StaffContentController::class, 'unpublishGalleryItem']);
    Route::post('/external-media', [\App\Http\Controllers\StaffContentController::class, 'storeExternalMedia']);
    Route::delete('/external-media/{externalMedia}', [\App\Http\Controllers\StaffContentController::class, 'destroyExternalMedia']);
    Route::post('/{type}/{id}/approve', [\App\Http\Controllers\StaffContentController::class, 'approve'])->whereNumber('id');
    Route::post('/{type}/{id}/reject', [\App\Http\Controllers\StaffContentController::class, 'reject'])->whereNumber('id');
});

/*
|--------------------------------------------------------------------------
| Customer SPA authentication (Sanctum stateful cookies)
| Isolated from Filament Admin / Spatie RBAC.
|--------------------------------------------------------------------------
*/
Route::prefix('customer')->group(function (): void {
    Route::get('/oauth/providers', [CustomerAuthController::class, 'oauthProviders'])
        ->name('api.customer.oauth.providers');

    Route::post('/register', [CustomerAuthController::class, 'register'])
        ->middleware('throttle:customer-register')
        ->name('api.customer.register');
    Route::post('/login', [CustomerAuthController::class, 'login'])
        ->middleware('throttle:customer-login')
        ->name('api.customer.login');
    Route::post('/forgot-password', [CustomerAuthController::class, 'forgotPassword'])
        ->middleware('throttle:customer-forgot-password')
        ->name('api.customer.forgot-password');
    Route::post('/reset-password', [CustomerAuthController::class, 'resetPassword'])
        ->middleware('throttle:customer-forgot-password')
        ->name('api.customer.reset-password');
    Route::post('/email/verify', [EmailVerificationController::class, 'verify'])
        ->middleware('throttle:customer-email-verify')
        ->name('api.customer.email.verify');
    Route::post('/email/resend', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:customer-email-verify')
        ->name('api.customer.email.resend');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verifyLink'])
        ->middleware(['signed', 'throttle:customer-email-verify'])
        ->whereNumber('id')
        ->name('api.customer.email.verify-link');

    Route::get('/oauth/{provider}/redirect', [OAuthController::class, 'redirect'])
        ->middleware(['web', 'throttle:customer-oauth'])
        ->name('api.customer.oauth.redirect');
    Route::get('/oauth/{provider}/callback', [OAuthController::class, 'callback'])
        ->middleware(['web', 'throttle:customer-oauth'])
        ->name('api.customer.oauth.callback');

    Route::middleware('auth:customer')->group(function (): void {
        Route::post('/logout', [CustomerAuthController::class, 'logout'])
            ->name('api.customer.logout');
        Route::get('/me', [CustomerAuthController::class, 'me'])
            ->name('api.customer.me');
        Route::post('/reauthenticate', [AccountSecurityController::class, 'confirmPassword'])
            ->middleware('throttle:customer-login')
            ->name('api.customer.reauthenticate');
        Route::post('/change-password', [AccountSecurityController::class, 'changePassword'])
            ->middleware('throttle:customer-login')
            ->name('api.customer.change-password');
        Route::post('/change-mobile', [AccountSecurityController::class, 'changeMobile'])
            ->middleware('throttle:customer-login')
            ->name('api.customer.change-mobile');
        Route::post('/change-email', [AccountSecurityController::class, 'changeEmail'])
            ->middleware('throttle:customer-login')
            ->name('api.customer.change-email');
        Route::post('/verify-email', [AccountSecurityController::class, 'verifyEmail'])
            ->name('api.customer.verify-email');

        Route::get('/social-accounts', [SocialAccountController::class, 'index'])
            ->name('api.customer.social-accounts.index');
        Route::delete('/social-accounts/{provider}', [SocialAccountController::class, 'destroy'])
            ->name('api.customer.social-accounts.destroy');

        Route::get('/sessions', [SessionController::class, 'index'])
            ->name('api.customer.sessions.index');
        Route::delete('/sessions/others', [SessionController::class, 'destroyOthers'])
            ->name('api.customer.sessions.destroy-others');
        Route::delete('/sessions/{id}', [SessionController::class, 'destroy'])
            ->name('api.customer.sessions.destroy');
    });
});

Route::get('/gallery/items/{id}/download', GalleryDownloadController::class)
    ->middleware(['auth:customer', 'customer.verified', 'throttle:api'])
    ->whereNumber('id')
    ->name('api.gallery.download');

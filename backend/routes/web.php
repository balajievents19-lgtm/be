<?php

use App\Http\Controllers\Admin\DownloadEstimateCustomerPdfController;
use App\Http\Controllers\Admin\DownloadInvoicePdfController;
use App\Http\Controllers\Admin\DownloadPaymentAttachmentController;
use App\Http\Controllers\Admin\DownloadReceiptPdfController;
use App\Http\Controllers\AdminMediaPreviewController;
use App\Http\Controllers\MediaDisplayController;
use App\Http\Controllers\RobotsController;
use App\Http\Controllers\RssController;
use App\Http\Controllers\ServePublicStorageController;
use App\Http\Controllers\SitemapController;
use App\Http\Middleware\DenyCustomerAdminAccess;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/robots.txt', RobotsController::class)->name('robots');
Route::get('/rss.xml', RssController::class)->name('rss');

Route::get('/protected-media/{token}', MediaDisplayController::class)
    ->where('token', '[A-Za-z0-9\-_]+')
    ->name('protected-media.display');

Route::get('/admin/preview/{token}', AdminMediaPreviewController::class)
    ->where('token', '[A-Za-z0-9\-_]+')
    ->name('admin.media-preview');

Route::get('/storage/{path}', ServePublicStorageController::class)
    ->where('path', '.*')
    ->name('storage.gated');

Route::middleware(['web', 'auth', DenyCustomerAdminAccess::class])
    ->get('/admin/estimates/{estimate}/pdf', DownloadEstimateCustomerPdfController::class)
    ->name('admin.estimates.pdf');

Route::middleware(['web', 'auth', DenyCustomerAdminAccess::class])
    ->get('/admin/invoices/{invoice}/pdf', DownloadInvoicePdfController::class)
    ->name('admin.invoices.pdf');

Route::middleware(['web', 'auth', DenyCustomerAdminAccess::class])
    ->get('/admin/receipts/{receipt}/pdf', DownloadReceiptPdfController::class)
    ->name('admin.receipts.pdf');

Route::middleware(['web', 'auth', DenyCustomerAdminAccess::class])
    ->get('/admin/payments/{payment}/attachment', DownloadPaymentAttachmentController::class)
    ->name('admin.payments.attachment');

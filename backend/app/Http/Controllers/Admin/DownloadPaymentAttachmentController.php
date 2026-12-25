<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InvoicePayment;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DownloadPaymentAttachmentController extends Controller
{
    public function __invoke(InvoicePayment $payment): StreamedResponse
    {
        Gate::authorize('view', $payment->invoice);

        abort_unless(filled($payment->attachment_path), 404);
        $path = str_replace('\\', '/', (string) $payment->attachment_path);
        abort_unless(str_starts_with($path, 'billing-attachments/') && ! str_contains($path, '..'), 404);
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path);
    }
}

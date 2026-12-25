<?php

namespace App\Support\Billing;

use App\Enums\PaymentMethod;
use App\Enums\PaymentRecordStatus;
use App\Models\InvoiceReceipt;
use App\Support\Brand;
use App\Support\Estimates\EstimateCompanySnapshot;
use App\Support\Estimates\EstimateMoney;

final class CustomerReceiptDocument
{
    /**
     * @return array<string, mixed>
     */
    public function viewData(InvoiceReceipt $receipt): array
    {
        $receipt->loadMissing(['invoice', 'payment', 'issuer']);
        $invoice = $receipt->invoice;
        $logoPath = EstimateCompanySnapshot::logoAbsolutePath($invoice?->issued_logo_path);
        $pendingCheque = $receipt->payment_method === PaymentMethod::Cheque
            && $receipt->payment_status === PaymentRecordStatus::PendingClearance;

        return [
            'receipt' => $receipt,
            'invoice' => $invoice,
            'payment' => $receipt->payment,
            'company_name' => Brand::name($invoice?->issued_company_name),
            'tagline' => Brand::rewrite($invoice?->issued_company_tagline),
            'phone' => $invoice?->issued_phone,
            'email' => $invoice?->issued_email,
            'address' => $invoice?->issued_address,
            'website' => $invoice?->issued_website,
            'logo_data_uri' => $this->dataUri($logoPath),
            'pending_cheque' => $pendingCheque,
            'amount' => number_format((float) EstimateMoney::of((string) $receipt->amount), 2, '.', ','),
        ];
    }

    public function html(InvoiceReceipt $receipt): string
    {
        return view('invoices.receipt-pdf', $this->viewData($receipt))->render();
    }

    private function dataUri(?string $path): ?string
    {
        if ($path === null || ! is_file($path)) {
            return null;
        }

        $mime = mime_content_type($path) ?: 'image/png';
        $contents = file_get_contents($path);
        if ($contents === false) {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode($contents);
    }
}

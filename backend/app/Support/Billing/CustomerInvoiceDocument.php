<?php

namespace App\Support\Billing;

use App\Enums\EstimateRateBasis;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Support\Brand;
use App\Support\Estimates\EstimateCompanySnapshot;
use App\Support\Estimates\EstimateMoney;
use RuntimeException;

final class CustomerInvoiceDocument
{
    /**
     * @return array<string, mixed>
     */
    public function viewData(Invoice $invoice): array
    {
        $invoice->loadMissing(['lines', 'payments.receipt', 'sourceEstimate']);
        $logoPath = EstimateCompanySnapshot::logoAbsolutePath($invoice->issued_logo_path);

        return [
            'invoice' => $invoice,
            'company_name' => Brand::name($invoice->issued_company_name),
            'tagline' => Brand::rewrite($invoice->issued_company_tagline),
            'phone' => $invoice->issued_phone,
            'email' => $invoice->issued_email,
            'address' => $invoice->issued_address,
            'website' => $invoice->issued_website,
            'logo_data_uri' => $this->dataUri($logoPath),
            'lines' => $invoice->lines->values()->map(function (InvoiceLine $line, int $index): array {
                $oneTime = $line->rate_basis === EstimateRateBasis::OneTime;

                return [
                    'sn' => $index + 1,
                    'name' => $line->name,
                    'description' => $line->description,
                    'qty' => $this->formatNumber((string) $line->qty),
                    'rate' => $this->formatNumber((string) $line->rate),
                    'days' => $oneTime ? '—' : $this->formatNumber((string) ($line->days ?? '0')),
                    'basis' => $line->rate_basis?->label() ?? '',
                    'amount' => $this->formatNumber((string) $line->amount),
                ];
            })->all(),
        ];
    }

    public function html(Invoice $invoice): string
    {
        return view('invoices.customer-pdf', $this->viewData($invoice))->render();
    }

    public function assertCustomerPrivacy(string $html): void
    {
        $lower = mb_strtolower($html);
        foreach (['actual cost', 'actual_cost', 'profit margin', 'basic cost', 'internal costing'] as $forbidden) {
            if (str_contains($lower, $forbidden)) {
                throw new RuntimeException("Customer invoice HTML leaked internal field: {$forbidden}");
            }
        }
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

    private function formatNumber(string $value): string
    {
        return number_format((float) EstimateMoney::of($value), 2, '.', ',');
    }
}

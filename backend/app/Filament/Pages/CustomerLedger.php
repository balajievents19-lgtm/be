<?php

namespace App\Filament\Pages;

use App\Enums\InvoiceDocumentStatus;
use App\Filament\Clusters\BillingCluster;
use App\Filament\Resources\Estimates\EstimateResource;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Models\Estimate;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\InvoiceReceipt;
use App\Support\Estimates\EstimateMoney;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class CustomerLedger extends Page
{
    protected static ?string $cluster = BillingCluster::class;

    protected static ?string $navigationLabel = 'Customer Ledger';

    protected static ?int $navigationSort = 6;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?string $slug = 'customer-ledger';

    protected string $view = 'filament.pages.customer-ledger';

    public string $search = '';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->can('billing.view');
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getCustomers(): array
    {
        $invoices = Invoice::query()
            ->where('document_status', InvoiceDocumentStatus::Issued)
            ->when($this->search !== '', function ($query): void {
                $query->where(function ($inner): void {
                    $inner->where('customer_name', 'like', '%'.$this->search.'%')
                        ->orWhere('customer_mobile', 'like', '%'.$this->search.'%');
                });
            })
            ->orderBy('customer_name')
            ->get()
            ->groupBy(fn (Invoice $invoice): string => strtolower($invoice->customer_mobile.'|'.$invoice->customer_name));

        $rows = [];
        foreach ($invoices as $group) {
            /** @var Invoice $first */
            $first = $group->first();
            $invoiced = '0.00';
            $settled = '0.00';
            $pending = '0.00';
            $outstanding = '0.00';
            foreach ($group as $invoice) {
                $invoiced = EstimateMoney::add($invoiced, (string) $invoice->grand_total);
                $settled = EstimateMoney::add($settled, (string) $invoice->settled_amount);
                $pending = EstimateMoney::add($pending, (string) $invoice->pending_cheque_amount);
                $outstanding = EstimateMoney::add($outstanding, (string) $invoice->remaining_balance);
            }

            $mobile = $first->customer_mobile;
            $name = $first->customer_name;
            $rows[] = [
                'name' => $name,
                'mobile' => $mobile,
                'estimates' => Estimate::query()->where('customer_mobile', $mobile)->where('customer_name', $name)->get(),
                'invoices' => $group,
                'payments' => InvoicePayment::query()->with(['invoice', 'receipt'])->whereIn('invoice_id', $group->pluck('id'))->orderBy('recorded_at')->get(),
                'receipts' => InvoiceReceipt::query()->whereIn('invoice_id', $group->pluck('id'))->orderBy('id')->get(),
                'invoiced' => $invoiced,
                'settled' => $settled,
                'pending' => $pending,
                'outstanding' => $outstanding,
            ];
        }

        return $rows;
    }

    public function estimateUrl(Estimate $estimate): string
    {
        return EstimateResource::getUrl('edit', ['record' => $estimate]);
    }

    public function invoiceUrl(Invoice $invoice): string
    {
        return InvoiceResource::getUrl('view', ['record' => $invoice]);
    }
}

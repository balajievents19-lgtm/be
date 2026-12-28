<?php

namespace App\Filament\Pages;

use App\Enums\InvoiceDocumentStatus;
use App\Enums\InvoicePaymentStatus;
use App\Enums\PaymentMethod;
use App\Filament\Clusters\BillingCluster;
use App\Filament\Resources\EstimateCatalogueItems\EstimateCatalogueItemResource;
use App\Filament\Resources\Estimates\EstimateResource;
use App\Filament\Resources\InvoiceReceipts\InvoiceReceiptResource;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\PayableBills\PayableBillResource;
use App\Filament\Resources\PayablePayments\PayablePaymentResource;
use App\Filament\Resources\Vendors\VendorResource;
use App\Models\Invoice;
use App\Models\PayableBill;
use App\Support\Estimates\EstimateMoney;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class BillingDashboard extends Page
{
    protected static ?string $cluster = BillingCluster::class;

    protected static ?string $navigationLabel = 'Dashboard';

    protected static ?int $navigationSort = 0;

    protected static ?string $title = 'Accounts Dashboard';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $slug = 'dashboard';

    protected string $view = 'filament.pages.billing-dashboard';

    public string $from = '';

    public string $to = '';

    public string $customer = '';

    public string $event = '';

    public string $invoice_number = '';

    public string $payment_status = '';

    public string $payment_method = '';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->can('billing.view');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('newEstimate')
                ->label('New Estimate')
                ->url(EstimateResource::getUrl('create'))
                ->visible(fn (): bool => Auth::user()?->can('estimates.create') ?? false),
            Action::make('generateBill')
                ->label('Generate Bill')
                ->url(InvoiceResource::getUrl('create'))
                ->visible(fn (): bool => Auth::user()?->can('billing.create') ?? false),
            Action::make('payableBill')
                ->label('Add Payable Bill')
                ->url(PayableBillResource::getUrl('create'))
                ->visible(fn (): bool => Auth::user()?->can('billing.create') ?? false),
        ];
    }

    /**
     * @return list<array{label: string, url: string}>
     */
    public function getShortcuts(): array
    {
        return [
            ['label' => 'Estimates', 'url' => EstimateResource::getUrl()],
            ['label' => 'Item Catalogue', 'url' => EstimateCatalogueItemResource::getUrl()],
            ['label' => 'All Bills', 'url' => InvoiceResource::getUrl()],
            ['label' => 'Vendors', 'url' => VendorResource::getUrl()],
            ['label' => 'Bills Payable', 'url' => PayableBillResource::getUrl()],
            ['label' => 'Receipts (प्राप्ति)', 'url' => InvoiceReceiptResource::getUrl()],
            ['label' => 'Payments (भुगतान)', 'url' => PayablePaymentResource::getUrl()],
            ['label' => 'Customer Ledger', 'url' => CustomerLedger::getUrl()],
            ['label' => 'Balance Sheet', 'url' => BalanceSheet::getUrl()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function getStats(): array
    {
        $invoices = $this->filteredInvoices()->get();
        $billed = '0.00';
        $received = '0.00';
        $outstanding = '0.00';
        $pending = '0.00';
        $unpaid = 0;
        $partial = 0;
        $paid = 0;

        foreach ($invoices as $invoice) {
            $billed = EstimateMoney::add($billed, (string) $invoice->grand_total);
            $received = EstimateMoney::add($received, (string) $invoice->settled_amount);
            $outstanding = EstimateMoney::add($outstanding, (string) $invoice->remaining_balance);
            $pending = EstimateMoney::add($pending, (string) $invoice->pending_cheque_amount);
            match ($invoice->payment_status) {
                InvoicePaymentStatus::Unpaid => $unpaid++,
                InvoicePaymentStatus::PartiallyPaid => $partial++,
                InvoicePaymentStatus::Paid => $paid++,
                default => null,
            };
        }

        return [
            'Total Bills' => (string) $invoices->count(),
            'Total Billed Amount' => $billed,
            'Total Received Amount' => $received,
            'Total Outstanding Amount' => $outstanding,
            'Pending Cheque Amount' => $pending,
            'Unpaid Bills' => (string) $unpaid,
            'Partially Paid Bills' => (string) $partial,
            'Fully Paid Bills' => (string) $paid,
            'Vendor Payable Balance' => $this->payableBalance(),
        ];
    }

    private function payableBalance(): string
    {
        $total = '0.00';
        foreach (PayableBill::query()->get() as $bill) {
            $total = EstimateMoney::add($total, (string) $bill->balance);
        }

        return $total;
    }

    /**
     * @return list<Invoice>
     */
    public function getInvoices(): array
    {
        return $this->filteredInvoices()->latest('id')->limit(50)->get()->all();
    }

    /**
     * @return array<string, string>
     */
    public function statusOptions(): array
    {
        return InvoicePaymentStatus::options();
    }

    /**
     * @return array<string, string>
     */
    public function methodOptions(): array
    {
        return PaymentMethod::options();
    }

    private function filteredInvoices(): Builder
    {
        $query = Invoice::query()->where('document_status', InvoiceDocumentStatus::Issued);

        if ($this->from !== '') {
            $query->whereDate('invoice_date', '>=', $this->from);
        }
        if ($this->to !== '') {
            $query->whereDate('invoice_date', '<=', $this->to);
        }
        if ($this->customer !== '') {
            $query->where(function (Builder $inner): void {
                $inner->where('customer_name', 'like', '%'.$this->customer.'%')
                    ->orWhere('customer_mobile', 'like', '%'.$this->customer.'%');
            });
        }
        if ($this->event !== '') {
            $query->where('event_name', 'like', '%'.$this->event.'%');
        }
        if ($this->invoice_number !== '') {
            $query->where('number', 'like', '%'.$this->invoice_number.'%');
        }
        if ($this->payment_status !== '') {
            $query->where('payment_status', $this->payment_status);
        }
        if ($this->payment_method !== '') {
            $query->whereHas('payments', fn (Builder $payments) => $payments->where('method', $this->payment_method));
        }

        return $query;
    }
}

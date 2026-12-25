<?php

namespace App\Filament\Pages;

use App\Enums\InvoiceDocumentStatus;
use App\Enums\InvoicePaymentStatus;
use App\Enums\PaymentMethod;
use App\Filament\Clusters\BillingCluster;
use App\Models\Invoice;
use App\Support\Estimates\EstimateMoney;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class BillingDashboard extends Page
{
    protected static ?string $cluster = BillingCluster::class;

    protected static ?string $navigationLabel = 'Dashboard';

    protected static ?int $navigationSort = 0;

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
        ];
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

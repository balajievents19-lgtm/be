<?php

namespace App\Filament\Pages;

use App\Enums\InvoiceDocumentStatus;
use App\Filament\Clusters\BillingCluster;
use App\Models\Invoice;
use App\Models\PayableBill;
use App\Models\PayablePayment;
use App\Models\StaffMember;
use App\Models\StaffSalaryPayment;
use App\Support\Estimates\EstimateMoney;
use App\Support\Staff\StaffSalaryCalculator;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class BalanceSheet extends Page
{
    protected static ?string $cluster = BillingCluster::class;

    protected static ?string $navigationLabel = 'Balance Sheet';

    protected static ?int $navigationSort = 9;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static ?string $slug = 'balance-sheet';

    protected string $view = 'filament.pages.balance-sheet';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->can('billing.view');
    }

    /**
     * @return array<string, string>
     */
    public function getSheet(): array
    {
        $receivable = '0.00';
        $received = '0.00';
        foreach (Invoice::query()->where('document_status', InvoiceDocumentStatus::Issued)->get() as $invoice) {
            $receivable = EstimateMoney::add($receivable, (string) $invoice->remaining_balance);
            $received = EstimateMoney::add($received, (string) $invoice->settled_amount);
        }

        $payable = '0.00';
        foreach (PayableBill::query()->get() as $bill) {
            $payable = EstimateMoney::add($payable, (string) $bill->balance);
        }

        $vendorPaid = '0.00';
        foreach (PayablePayment::query()->get() as $payment) {
            $vendorPaid = EstimateMoney::add($vendorPaid, (string) $payment->amount);
        }

        $wagesPaid = '0.00';
        foreach (StaffSalaryPayment::query()->get() as $payment) {
            $wagesPaid = EstimateMoney::add($wagesPaid, (string) $payment->amount);
        }

        $calculator = app(StaffSalaryCalculator::class);
        [$from, $to] = $calculator->monthBounds();
        $wagesDue = '0.00';
        foreach (StaffMember::query()->where('is_active', true)->get() as $staff) {
            $row = $calculator->forPeriod($staff, $from, $to);
            $wagesDue = EstimateMoney::add($wagesDue, $row['balance']);
        }

        $cashOut = EstimateMoney::add($vendorPaid, $wagesPaid);
        $cashPosition = EstimateMoney::sub($received, $cashOut);
        $net = EstimateMoney::sub(
            EstimateMoney::add($cashPosition, $receivable),
            EstimateMoney::add($payable, $wagesDue)
        );

        return [
            'Customer receipts (cash in)' => $received,
            'Vendor payments (cash out)' => $vendorPaid,
            'Staff salary paid (cash out)' => $wagesPaid,
            'Cash position' => $cashPosition,
            'Customer receivables' => $receivable,
            'Vendor payables' => $payable,
            'Unpaid wages this month' => $wagesDue,
            'Net position' => $net,
        ];
    }
}

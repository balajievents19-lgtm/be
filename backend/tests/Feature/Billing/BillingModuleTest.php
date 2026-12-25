<?php

namespace Tests\Feature\Billing;

use App\Enums\ChequeStatus;
use App\Enums\EstimateRateBasis;
use App\Enums\EstimateStatus;
use App\Enums\InvoicePaymentStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentRecordStatus;
use App\Models\Estimate;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\InvoiceReceipt;
use App\Models\User;
use App\Support\Analytics\AnalyticsClock;
use App\Support\Billing\AmountInWords;
use App\Support\Billing\CustomerInvoiceDocument;
use App\Support\Billing\CustomerReceiptDocument;
use App\Support\Billing\EstimateToInvoiceConverter;
use App\Support\Billing\InvoicePaymentService;
use App\Support\Estimates\EstimatePersister;
use App\Support\Rbac\AdminModules;
use Database\Seeders\RBACSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Support\CreatesWebsiteContent;
use Tests\TestCase;

class BillingModuleTest extends TestCase
{
    use CreatesWebsiteContent;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RBACSeeder::class);
        $this->seedSettings([
            'company_tagline' => 'Trusted wedding & event management in Rajasthan',
            'phone' => '+91-9672155556',
            'whatsapp' => '+91-9672155556',
            'email' => 'balajievents19@gmail.com',
            'address' => 'Jhunjhunu, Rajasthan, India',
        ]);
    }

    public function test_accepted_estimate_converts_to_invoice_and_copies_source_data(): void
    {
        $admin = $this->superAdmin();
        $estimate = $this->acceptedEstimate($admin);
        $invoice = app(EstimateToInvoiceConverter::class)->convert($estimate, $admin);

        $this->assertSame('BRE-INV-'.AnalyticsClock::year().'-0001', $invoice->number);
        $this->assertSame($estimate->id, $invoice->source_estimate_id);
        $this->assertSame($estimate->number, $invoice->source_estimate_number);
        $this->assertSame($estimate->customer_name, $invoice->customer_name);
        $this->assertSame($estimate->customer_mobile, $invoice->customer_mobile);
        $this->assertSame($estimate->event_name, $invoice->event_name);
        $this->assertSame((string) $estimate->grand_total, (string) $invoice->grand_total);
        $this->assertSame('0.00', (string) $invoice->settled_amount);
        $this->assertSame((string) $estimate->grand_total, (string) $invoice->remaining_balance);
        $this->assertCount(1, $invoice->lines);
        $this->assertSame('Stage décor', $invoice->lines->first()->name);
        $this->assertSame(EstimateStatus::Accepted, $estimate->fresh()->status);
        $this->assertSame((string) $estimate->grand_total, (string) $estimate->fresh()->grand_total);
    }

    public function test_draft_estimate_cannot_convert(): void
    {
        $admin = $this->superAdmin();
        $estimate = $this->makeEstimate($admin, ['status' => EstimateStatus::Draft->value]);

        $this->expectException(ValidationException::class);
        app(EstimateToInvoiceConverter::class)->convert($estimate, $admin);
    }

    public function test_duplicate_conversion_is_blocked(): void
    {
        $admin = $this->superAdmin();
        $estimate = $this->acceptedEstimate($admin);
        app(EstimateToInvoiceConverter::class)->convert($estimate, $admin);

        $this->expectException(ValidationException::class);
        app(EstimateToInvoiceConverter::class)->convert($estimate->fresh(), $admin);
        $this->assertSame(1, Invoice::query()->count());
    }

    public function test_later_estimate_edits_do_not_change_issued_invoice(): void
    {
        $admin = $this->superAdmin();
        $estimate = $this->acceptedEstimate($admin);
        $invoice = app(EstimateToInvoiceConverter::class)->convert($estimate, $admin);

        app(EstimatePersister::class)->update($estimate->fresh(['lines']), [
            'customer_name' => 'Changed Customer',
            'customer_mobile' => $estimate->customer_mobile,
            'event_name' => 'Changed Event',
            'estimate_date' => $estimate->estimate_date?->toDateString(),
            'status' => EstimateStatus::Accepted->value,
            'discount_amount' => 0,
            'additional_charges' => 0,
            'tax_rate' => 0,
            'advance_amount' => 0,
        ], [[
            'name' => 'Changed item',
            'qty' => 1,
            'rate' => 99999,
            'days' => 1,
            'rate_basis' => EstimateRateBasis::OneTime->value,
        ]], $admin);

        $invoice->refresh();
        $this->assertSame('Test Customer', $invoice->customer_name);
        $this->assertSame('Wedding', $invoice->event_name);
        $this->assertSame('Stage décor', $invoice->lines()->first()->name);
    }

    public function test_six_payments_reduce_remaining_balance_and_issue_receipts(): void
    {
        $admin = $this->superAdmin();
        $invoice = $this->invoiceFor($admin, '500000.00');
        $service = app(InvoicePaymentService::class);
        $amounts = ['50000', '75000', '100000', '50000', '100000', '125000'];
        $remaining = ['450000.00', '375000.00', '275000.00', '225000.00', '125000.00', '0.00'];

        foreach ($amounts as $index => $amount) {
            $payment = $service->record($invoice->fresh(), [
                'amount' => $amount,
                'method' => PaymentMethod::Cash->value,
                'payment_date' => '2026-12-25',
            ], $admin);
            $invoice->refresh();
            $this->assertSame($remaining[$index], (string) $invoice->remaining_balance);
            $this->assertNotNull($payment->receipt);
            $this->assertSame(1, InvoiceReceipt::query()->where('payment_id', $payment->id)->count());
        }

        $this->assertSame(InvoicePaymentStatus::Paid, $invoice->fresh()->payment_status);
        $this->assertSame(6, InvoicePayment::query()->where('invoice_id', $invoice->id)->count());
        $this->assertSame(6, InvoiceReceipt::query()->where('invoice_id', $invoice->id)->count());
    }

    public function test_phonepe_cash_cheque_and_bank_save_without_optional_fields(): void
    {
        $admin = $this->superAdmin();
        $invoice = $this->invoiceFor($admin, '10000.00');
        $service = app(InvoicePaymentService::class);

        $phonepe = $service->record($invoice, [
            'amount' => '1000',
            'method' => PaymentMethod::PhonePe->value,
            'payment_date' => '2026-12-25',
        ], $admin);
        $this->assertNull($phonepe->utr);

        $phonepeWithUtr = $service->record($invoice->fresh(), [
            'amount' => '1000',
            'method' => PaymentMethod::PhonePe->value,
            'payment_date' => '2026-12-25',
            'utr' => 'UTR123',
        ], $admin);
        $this->assertSame('UTR123', $phonepeWithUtr->utr);

        $cash = $service->record($invoice->fresh(), [
            'amount' => '1000',
            'method' => PaymentMethod::Cash->value,
            'payment_date' => '2026-12-25',
        ], $admin);
        $this->assertNull($cash->remarks);

        $cheque = $service->record($invoice->fresh(), [
            'amount' => '1000',
            'method' => PaymentMethod::Cheque->value,
            'payment_date' => '2026-12-25',
        ], $admin);
        $this->assertNull($cheque->cheque_number);
        $this->assertNull($cheque->bank_name);
        $this->assertSame(PaymentRecordStatus::PendingClearance, $cheque->status);

        $bank = $service->record($invoice->fresh(), [
            'amount' => '1000',
            'method' => PaymentMethod::BankTransfer->value,
            'payment_date' => '2026-12-25',
        ], $admin);
        $this->assertNull($bank->transaction_reference);
        $this->assertNull($bank->attachment_path);
    }

    public function test_invalid_negative_and_overpayment_are_rejected_without_receipt(): void
    {
        $admin = $this->superAdmin();
        $invoice = $this->invoiceFor($admin, '1000.00');
        $service = app(InvoicePaymentService::class);

        try {
            $service->record($invoice, [
                'amount' => '-10',
                'method' => PaymentMethod::Cash->value,
                'payment_date' => '2026-12-25',
            ], $admin);
            $this->fail('Negative payment should fail.');
        } catch (ValidationException) {
            $this->assertSame(0, InvoiceReceipt::query()->count());
        }

        $this->expectException(ValidationException::class);
        $service->record($invoice, [
            'amount' => '1000.01',
            'method' => PaymentMethod::Cash->value,
            'payment_date' => '2026-12-25',
        ], $admin);
    }

    public function test_pending_cheque_is_not_settled_until_cleared_and_bounce_restores_balance(): void
    {
        $admin = $this->superAdmin();
        $invoice = $this->invoiceFor($admin, '5000.00');
        $service = app(InvoicePaymentService::class);

        $cheque = $service->record($invoice, [
            'amount' => '5000',
            'method' => PaymentMethod::Cheque->value,
            'payment_date' => '2026-12-25',
        ], $admin);

        $invoice->refresh();
        $this->assertSame('0.00', (string) $invoice->settled_amount);
        $this->assertSame('5000.00', (string) $invoice->pending_cheque_amount);
        $this->assertSame('5000.00', (string) $invoice->remaining_balance);
        $this->assertSame(InvoicePaymentStatus::Unpaid, $invoice->payment_status);
        $this->assertStringContainsString('Cheque Received', app(CustomerReceiptDocument::class)->html($cheque->receipt));

        $service->markChequeCleared($cheque, $admin);
        $invoice->refresh();
        $this->assertSame('5000.00', (string) $invoice->settled_amount);
        $this->assertSame('0.00', (string) $invoice->remaining_balance);
        $this->assertSame(InvoicePaymentStatus::Paid, $invoice->payment_status);

        $service->markChequeBounced($cheque->fresh(), $admin, 'Cheque bounced');
        $invoice->refresh();
        $this->assertSame('0.00', (string) $invoice->settled_amount);
        $this->assertSame('5000.00', (string) $invoice->remaining_balance);
        $this->assertSame(InvoicePaymentStatus::Unpaid, $invoice->payment_status);
        $this->assertSame(PaymentRecordStatus::Bounced, $cheque->fresh()->status);
        $this->assertTrue(InvoicePayment::query()->whereKey($cheque->id)->exists());
    }

    public function test_receipt_contains_payment_and_balance_and_is_idempotent(): void
    {
        $admin = $this->superAdmin();
        $invoice = $this->invoiceFor($admin, '2000.00');
        $payment = app(InvoicePaymentService::class)->record($invoice, [
            'amount' => '500',
            'method' => PaymentMethod::Upi->value,
            'payment_date' => '2026-12-25',
            'client_token' => 'same-token',
        ], $admin);

        $again = app(InvoicePaymentService::class)->record($invoice->fresh(), [
            'amount' => '500',
            'method' => PaymentMethod::Upi->value,
            'payment_date' => '2026-12-25',
            'client_token' => 'same-token',
        ], $admin);

        $this->assertSame($payment->id, $again->id);
        $this->assertSame(1, InvoiceReceipt::query()->count());
        $html = app(CustomerReceiptDocument::class)->html($payment->receipt);
        $this->assertStringContainsString('Received with thanks', $html);
        $this->assertStringContainsString('1,500.00', $html);
        $this->assertSame('Rupees Five Hundred Only', AmountInWords::rupees('500'));
    }

    public function test_customer_ledger_totals_match_invoice_records(): void
    {
        $admin = $this->superAdmin();
        $invoice = $this->invoiceFor($admin, '3000.00');
        app(InvoicePaymentService::class)->record($invoice, [
            'amount' => '1000',
            'method' => PaymentMethod::Cash->value,
            'payment_date' => '2026-12-25',
        ], $admin);

        $invoice->refresh();
        $this->assertSame('3000.00', (string) $invoice->grand_total);
        $this->assertSame('1000.00', (string) $invoice->settled_amount);
        $this->assertSame('2000.00', (string) $invoice->remaining_balance);
    }

    public function test_unauthorized_users_cannot_access_financial_actions_or_pdfs(): void
    {
        $admin = $this->superAdmin();
        $invoice = $this->invoiceFor($admin, '1000.00');
        $payment = app(InvoicePaymentService::class)->record($invoice, [
            'amount' => '100',
            'method' => PaymentMethod::Cash->value,
            'payment_date' => '2026-12-25',
        ], $admin);

        $lead = User::factory()->create(['email' => 'lead.billing@balaji.test']);
        $lead->assignRole(AdminModules::ROLE_LEAD_MANAGER);

        $this->assertFalse($lead->can('view', $invoice));
        $this->assertFalse($lead->can('convertToBill', $invoice->sourceEstimate));
        $this->actingAs($lead);
        $this->get(route('admin.invoices.pdf', $invoice))->assertForbidden();
        $this->get(route('admin.receipts.pdf', $payment->receipt))->assertForbidden();
    }

    public function test_reversal_keeps_original_payment_and_audit_history(): void
    {
        $admin = $this->superAdmin();
        $invoice = $this->invoiceFor($admin, '2000.00');
        $payment = app(InvoicePaymentService::class)->record($invoice, [
            'amount' => '500',
            'method' => PaymentMethod::Cash->value,
            'payment_date' => '2026-12-25',
        ], $admin);

        app(InvoicePaymentService::class)->reverse($payment, $admin, 'Entered twice');
        $invoice->refresh();
        $this->assertSame('0.00', (string) $invoice->settled_amount);
        $this->assertTrue(InvoicePayment::query()->whereKey($payment->id)->exists());
        $this->assertSame(PaymentRecordStatus::Reversed, $payment->fresh()->status);
        $this->assertTrue($invoice->audits()->where('action', 'payment_reversed')->exists());
    }

    public function test_invoice_pdf_hides_internal_costing_and_authorized_admin_can_download(): void
    {
        $admin = $this->superAdmin();
        $invoice = $this->invoiceFor($admin, '1000.00');
        $html = app(CustomerInvoiceDocument::class)->html($invoice);
        app(CustomerInvoiceDocument::class)->assertCustomerPrivacy($html);
        $this->assertStringContainsString($invoice->number, $html);

        $this->actingAs($admin);
        $response = $this->get(route('admin.invoices.pdf', $invoice));
        $response->assertOk();
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_ist_invoice_date_uses_indian_calendar_day(): void
    {
        $admin = $this->superAdmin();
        $estimate = $this->acceptedEstimate($admin);
        $invoice = app(EstimateToInvoiceConverter::class)->convert($estimate, $admin);
        $this->assertSame(AnalyticsClock::today(), $invoice->invoice_date?->toDateString());
    }

    public function test_invoice_and_receipt_numbers_use_ist_calendar_year(): void
    {
        \Illuminate\Support\Carbon::setTestNow(\Illuminate\Support\Carbon::parse('2026-12-31 20:00:00', 'UTC'));

        try {
            $this->assertSame(2027, AnalyticsClock::year());
            $admin = $this->superAdmin();
            $invoice = $this->invoiceFor($admin, '1000.00');
            $this->assertSame('BRE-INV-2027-0001', $invoice->number);

            $payment = app(InvoicePaymentService::class)->record($invoice, [
                'amount' => '100',
                'method' => PaymentMethod::Cash->value,
                'payment_date' => '2027-01-01',
            ], $admin);
            $this->assertSame('BRE-RCP-2027-00001', $payment->receipt?->number);
        } finally {
            \Illuminate\Support\Carbon::setTestNow();
        }
    }

    public function test_cancelled_invoice_is_excluded_from_issued_billing_lists(): void
    {
        $admin = $this->superAdmin();
        $invoice = $this->invoiceFor($admin, '2500.00');
        app(InvoicePaymentService::class)->cancelInvoice($invoice, $admin, 'Test cancellation');

        $this->assertTrue($invoice->fresh()->isCancelled());
        $this->assertSame(0, Invoice::query()->where('document_status', \App\Enums\InvoiceDocumentStatus::Issued)->count());
        $this->assertSame(1, Invoice::query()->where('document_status', \App\Enums\InvoiceDocumentStatus::Cancelled)->count());
    }

    public function test_invoice_pdf_is_labelled_invoice_bill_without_gstin(): void
    {
        $admin = $this->superAdmin();
        $invoice = $this->invoiceFor($admin, '1000.00');
        $html = app(CustomerInvoiceDocument::class)->html($invoice);
        $this->assertStringContainsString('INVOICE / BILL', $html);
        $this->assertStringNotContainsString('TAX INVOICE', $html);
    }

    public function test_payment_attachment_path_must_stay_inside_billing_attachments(): void
    {
        $admin = $this->superAdmin();
        $invoice = $this->invoiceFor($admin, '1000.00');

        $this->expectException(ValidationException::class);
        app(InvoicePaymentService::class)->record($invoice, [
            'amount' => '100',
            'method' => PaymentMethod::PhonePe->value,
            'payment_date' => '2026-12-25',
            'attachment' => '../.env',
        ], $admin);
    }

    public function test_deposited_cheque_stays_pending_until_cleared(): void
    {
        $admin = $this->superAdmin();
        $invoice = $this->invoiceFor($admin, '2000.00');
        $service = app(InvoicePaymentService::class);
        $cheque = $service->record($invoice, [
            'amount' => '2000',
            'method' => PaymentMethod::Cheque->value,
            'payment_date' => '2026-12-25',
        ], $admin);

        $service->markChequeDeposited($cheque, $admin);
        $invoice->refresh();
        $this->assertSame(\App\Enums\ChequeStatus::Deposited, $cheque->fresh()->cheque_status);
        $this->assertSame(PaymentRecordStatus::PendingClearance, $cheque->fresh()->status);
        $this->assertSame('0.00', (string) $invoice->settled_amount);
        $this->assertSame('2000.00', (string) $invoice->pending_cheque_amount);
        $this->assertSame('2000.00', (string) $invoice->remaining_balance);
    }

    public function test_existing_estimate_pdf_still_works_after_billing_tables_exist(): void
    {
        $admin = $this->superAdmin();
        $estimate = $this->acceptedEstimate($admin);
        $this->actingAs($admin);
        $this->get(route('admin.estimates.pdf', $estimate))->assertOk();
    }

    public function test_converted_estimate_cannot_be_deleted(): void
    {
        $admin = $this->superAdmin();
        $estimate = $this->acceptedEstimate($admin);
        app(EstimateToInvoiceConverter::class)->convert($estimate, $admin);
        $this->assertFalse($admin->can('delete', $estimate->fresh()));
    }

    private function superAdmin(): User
    {
        $user = User::factory()->create(['email' => 'billing.admin@balaji.test']);
        $user->assignRole(AdminModules::ROLE_SUPER_ADMIN);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $header
     */
    private function makeEstimate(User $user, array $header = [], string $rate = '15000'): Estimate
    {
        return app(EstimatePersister::class)->create(array_merge([
            'customer_name' => 'Test Customer',
            'customer_mobile' => '9672155556',
            'event_name' => 'Wedding',
            'event_dates' => '25 Dec 2026',
            'venue' => 'Town Hall',
            'city' => 'Jhunjhunu',
            'estimate_date' => '2026-12-20',
            'status' => EstimateStatus::Draft->value,
            'payment_terms' => '50% advance',
        ], $header), [[
            'name' => 'Stage décor',
            'qty' => 1,
            'rate' => $rate,
            'days' => 1,
            'rate_basis' => EstimateRateBasis::OneTime->value,
            'actual_cost_rate' => 8000,
        ]], $user);
    }

    private function acceptedEstimate(User $user, string $rate = '15000'): Estimate
    {
        return $this->makeEstimate($user, ['status' => EstimateStatus::Accepted->value], $rate);
    }

    private function invoiceFor(User $user, string $total): Invoice
    {
        $estimate = $this->acceptedEstimate($user, $total);

        return app(EstimateToInvoiceConverter::class)->convert($estimate, $user);
    }
}

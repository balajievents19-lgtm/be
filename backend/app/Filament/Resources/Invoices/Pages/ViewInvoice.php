<?php

namespace App\Filament\Resources\Invoices\Pages;

use App\Enums\ChequeStatus;
use App\Enums\PaymentApp;
use App\Enums\PaymentKind;
use App\Enums\PaymentMethod;
use App\Filament\Resources\Estimates\EstimateResource;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Support\Billing\InvoicePaymentService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ViewInvoice extends ViewRecord
{
    protected static string $resource = InvoiceResource::class;

    protected string $view = 'filament.resources.invoices.pages.view-invoice';

    protected function getHeaderActions(): array
    {
        /** @var Invoice $record */
        $record = $this->getRecord();

        return [
            Action::make('pdf')
                ->label('Invoice PDF')
                ->url(route('admin.invoices.pdf', $record))
                ->openUrlInNewTab(),
            Action::make('downloadPdf')
                ->label('Download PDF')
                ->url(route('admin.invoices.pdf', ['invoice' => $record, 'download' => 1]))
                ->openUrlInNewTab(),
            Action::make('sourceEstimate')
                ->label('Source Estimate')
                ->url(fn (): string => EstimateResource::getUrl('edit', ['record' => $record->source_estimate_id]))
                ->visible(fn (): bool => $record->source_estimate_id !== null),
            Action::make('addPayment')
                ->label('Add New Payment')
                ->visible(fn (): bool => Auth::user()?->can('recordPayment', $record) ?? false)
                ->form($this->paymentForm())
                ->requiresConfirmation()
                ->modalHeading('Confirm payment')
                ->modalDescription('Save this payment and generate its receipt?')
                ->action(function (array $data) use ($record): void {
                    try {
                        $data['client_token'] = (string) Str::uuid();
                        app(InvoicePaymentService::class)->record($record, $data, Auth::user());
                        Notification::make()->title('Payment saved and receipt generated')->success()->send();
                        $this->redirect(InvoiceResource::getUrl('view', ['record' => $record]));
                    } catch (ValidationException $exception) {
                        Notification::make()->title($exception->getMessage())->danger()->send();
                        throw $exception;
                    }
                }),
            Action::make('cancelInvoice')
                ->label('Cancel invoice')
                ->color('danger')
                ->visible(fn (): bool => Auth::user()?->can('cancel', $record) ?? false)
                ->form([
                    Textarea::make('reason')->required()->label('Reason'),
                ])
                ->requiresConfirmation()
                ->action(function (array $data) use ($record): void {
                    app(InvoicePaymentService::class)->cancelInvoice($record, Auth::user(), (string) $data['reason']);
                    Notification::make()->title('Invoice cancelled')->success()->send();
                    $this->redirect(InvoiceResource::getUrl('view', ['record' => $record]));
                }),
        ];
    }

    /**
     * @return list<\Filament\Forms\Components\Component|\Filament\Schemas\Components\Component>
     */
    private function paymentForm(): array
    {
        $upi = fn (Get $get): bool => in_array($get('method'), [PaymentMethod::PhonePe->value, PaymentMethod::Upi->value], true);

        return [
            TextInput::make('amount')->numeric()->required()->label('Payment Amount'),
            DatePicker::make('payment_date')->required()->default(now('Asia/Kolkata')->toDateString())->label('Payment Date'),
            TimePicker::make('payment_time')->label('Payment Time')->helperText('Optional'),
            Select::make('method')->options(PaymentMethod::options())->required()->live()->label('Payment Method'),
            Select::make('payment_app')->options(PaymentApp::options())->label('Payment App')->visible($upi)->helperText('Optional'),
            TextInput::make('utr')->label('UTR / UPI Transaction ID')->visible($upi)->helperText('Optional'),
            TextInput::make('payer_name')->label('Payer Name')->visible($upi)->helperText('Optional'),
            TextInput::make('payer_upi_id')->label('Payer UPI ID')->visible($upi)->helperText('Optional'),
            TextInput::make('transaction_reference')->label('Transaction Reference')->visible(fn (Get $get): bool => $upi($get) || $get('method') === PaymentMethod::BankTransfer->value || $get('method') === PaymentMethod::Other->value)->helperText('Optional'),
            TextInput::make('received_from')->label('Received From')->visible(fn (Get $get): bool => $get('method') === PaymentMethod::Cash->value)->helperText('Optional'),
            Textarea::make('cash_denominations')->label('Cash Denomination Details')->visible(fn (Get $get): bool => $get('method') === PaymentMethod::Cash->value)->helperText('Optional'),
            Select::make('cheque_status')->options([
                ChequeStatus::Received->value => ChequeStatus::Received->label(),
                ChequeStatus::Deposited->value => ChequeStatus::Deposited->label(),
            ])->default(ChequeStatus::Received->value)->visible(fn (Get $get): bool => $get('method') === PaymentMethod::Cheque->value),
            TextInput::make('cheque_number')->label('Cheque Number')->visible(fn (Get $get): bool => $get('method') === PaymentMethod::Cheque->value)->helperText('Optional'),
            TextInput::make('bank_name')->label('Bank Name')->visible(fn (Get $get): bool => in_array($get('method'), [PaymentMethod::Cheque->value, PaymentMethod::BankTransfer->value], true))->helperText('Optional'),
            TextInput::make('branch')->label('Branch')->visible(fn (Get $get): bool => $get('method') === PaymentMethod::Cheque->value)->helperText('Optional'),
            DatePicker::make('cheque_date')->label('Cheque Date')->visible(fn (Get $get): bool => $get('method') === PaymentMethod::Cheque->value)->helperText('Optional'),
            TextInput::make('account_holder')->label('Account Holder')->visible(fn (Get $get): bool => in_array($get('method'), [PaymentMethod::Cheque->value, PaymentMethod::BankTransfer->value], true))->helperText('Optional'),
            TextInput::make('description')->label('Description')->visible(fn (Get $get): bool => $get('method') === PaymentMethod::Other->value)->helperText('Optional'),
            FileUpload::make('attachment')->label('Screenshot / Proof')->disk('local')->directory('billing-attachments')->visibility('private')->visible(fn (Get $get): bool => $get('method') !== PaymentMethod::Cash->value)->helperText('Optional'),
            Textarea::make('remarks')->label('Remarks')->helperText('Optional'),
        ];
    }

    public function markChequeDeposited(int $paymentId): void
    {
        $payment = InvoicePayment::query()->findOrFail($paymentId);
        abort_unless(Auth::user()?->can('clearCheque', $payment->invoice) ?? false, 403);
        app(InvoicePaymentService::class)->markChequeDeposited($payment, Auth::user());
        Notification::make()->title('Cheque marked deposited')->success()->send();
        $this->redirect(InvoiceResource::getUrl('view', ['record' => $this->getRecord()]));
    }

    public function markChequeCleared(int $paymentId): void
    {
        $payment = InvoicePayment::query()->findOrFail($paymentId);
        abort_unless(Auth::user()?->can('clearCheque', $payment->invoice) ?? false, 403);
        app(InvoicePaymentService::class)->markChequeCleared($payment, Auth::user());
        Notification::make()->title('Cheque marked cleared')->success()->send();
        $this->redirect(InvoiceResource::getUrl('view', ['record' => $this->getRecord()]));
    }

    public function markChequeBounced(int $paymentId): void
    {
        $payment = InvoicePayment::query()->findOrFail($paymentId);
        abort_unless(Auth::user()?->can('clearCheque', $payment->invoice) ?? false, 403);
        app(InvoicePaymentService::class)->markChequeBounced($payment, Auth::user(), 'Cheque bounced');
        Notification::make()->title('Cheque marked bounced')->success()->send();
        $this->redirect(InvoiceResource::getUrl('view', ['record' => $this->getRecord()]));
    }

    public function reversePayment(int $paymentId): void
    {
        $payment = InvoicePayment::query()->findOrFail($paymentId);
        abort_unless(Auth::user()?->can('reversePayment', $payment->invoice) ?? false, 403);
        app(InvoicePaymentService::class)->reverse($payment, Auth::user(), 'Authorized reversal');
        Notification::make()->title('Payment reversed')->success()->send();
        $this->redirect(InvoiceResource::getUrl('view', ['record' => $this->getRecord()]));
    }

    public function paymentKind(): string
    {
        return PaymentKind::Payment->value;
    }
}

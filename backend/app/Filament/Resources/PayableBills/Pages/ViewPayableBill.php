<?php

namespace App\Filament\Resources\PayableBills\Pages;

use App\Enums\PaymentMethod;
use App\Filament\Resources\PayableBills\PayableBillResource;
use App\Models\PayableBill;
use App\Support\Billing\PayableBillService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ViewPayableBill extends ViewRecord
{
    protected static string $resource = PayableBillResource::class;

    protected string $view = 'filament.resources.payable-bills.pages.view-payable-bill';

    protected function getHeaderActions(): array
    {
        /** @var PayableBill $record */
        $record = $this->getRecord();

        return [
            Action::make('pay')
                ->label('Record Payment (भुगतान)')
                ->visible(fn (): bool => Auth::user()?->can('recordPayment', $record) ?? false)
                ->form([
                    TextInput::make('amount')->numeric()->required()->default((string) $record->balance),
                    DatePicker::make('payment_date')->required()->default(now('Asia/Kolkata')->toDateString()),
                    Select::make('method')->options(PaymentMethod::options())->required(),
                    TextInput::make('reference')->maxLength(255),
                    Textarea::make('notes'),
                ])
                ->action(function (array $data) use ($record): void {
                    try {
                        app(PayableBillService::class)->recordPayment($record, $data, Auth::user());
                        Notification::make()->title('Payment recorded')->success()->send();
                        $this->redirect(PayableBillResource::getUrl('view', ['record' => $record]));
                    } catch (ValidationException $exception) {
                        Notification::make()->title($exception->getMessage())->danger()->send();
                        throw $exception;
                    }
                }),
        ];
    }
}

<?php

namespace App\Filament\Resources\Estimates\Pages;

use App\Enums\EstimateStatus;
use App\Filament\Resources\Estimates\EstimateResource;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Models\Estimate;
use App\Support\Billing\EstimateToInvoiceConverter;
use App\Support\Estimates\EstimatePersister;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class EditEstimate extends EditRecord
{
    protected static string $resource = EstimateResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Estimate $record */
        $record = $this->getRecord();
        $data['lines'] = $record->lines->map(fn ($line): array => [
            'catalogue_item_id' => $line->catalogue_item_id,
            'name' => $line->name,
            'description' => $line->description,
            'qty' => $line->qty,
            'rate' => $line->rate,
            'days' => $line->days,
            'rate_basis' => $line->rate_basis?->value,
            'amount' => $line->amount,
            'actual_cost_rate' => $line->actual_cost_rate,
        ])->all();

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $lines = $data['lines'] ?? [];
        unset($data['lines']);

        /** @var Estimate $record */
        return app(EstimatePersister::class)->update($record, $data, $lines, Auth::user());
    }

    protected function getHeaderActions(): array
    {
        /** @var Estimate $record */
        $record = $this->getRecord();

        return [
            Action::make('pdf')
                ->label('Customer PDF')
                ->url(route('admin.estimates.pdf', $record))
                ->openUrlInNewTab(),
            Action::make('costing')
                ->label('Internal costing')
                ->url(EstimateResource::getUrl('costing', ['record' => $record]))
                ->visible(fn (): bool => Auth::user()?->can('viewCosting', $record) ?? false),
            Action::make('duplicate')
                ->requiresConfirmation()
                ->action(function (): void {
                    $copy = app(EstimatePersister::class)->duplicate($this->getRecord(), Auth::user());
                    $this->redirect(EstimateResource::getUrl('edit', ['record' => $copy]));
                }),
            Action::make('convertToBill')
                ->label('Convert to Bill')
                ->visible(fn (): bool => (Auth::user()?->can('convertToBill', $record) ?? false)
                    && $record->displayStatus() === EstimateStatus::Accepted
                    && $record->invoice === null)
                ->requiresConfirmation()
                ->modalHeading('Convert to Bill')
                ->modalDescription('Create a final invoice from this accepted estimate? The estimate will be kept as the source document.')
                ->action(function () use ($record): void {
                    try {
                        $invoice = app(EstimateToInvoiceConverter::class)->convert($record, Auth::user());
                        Notification::make()->title('Invoice '.$invoice->number.' created')->success()->send();
                        $this->redirect(InvoiceResource::getUrl('view', ['record' => $invoice]));
                    } catch (ValidationException $exception) {
                        Notification::make()->title($exception->getMessage())->danger()->send();
                    }
                }),
            Action::make('viewInvoice')
                ->label('View Invoice')
                ->visible(fn (): bool => $record->invoice !== null)
                ->url(fn (): string => InvoiceResource::getUrl('view', ['record' => $record->invoice])),
            DeleteAction::make(),
        ];
    }
}

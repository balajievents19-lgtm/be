<?php

namespace App\Filament\Resources\BlogPosts\Pages;

use App\Filament\Resources\BlogPosts\BlogPostResource;
use App\Filament\Concerns\AppliesStaffContentRules;
use App\Filament\Support\WebsitePublishFields;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditBlogPost extends EditRecord
{
    use AppliesStaffContentRules;

    protected static string $resource = BlogPostResource::class;

    protected function getHeaderActions(): array
    {
        $slug = (string) ($this->getRecord()->slug ?? '');

        return [
            Action::make('viewPost')
                ->label('View post')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->url(WebsitePublishFields::previewUrl($slug !== '' ? '/blog/'.$slug : '/blog'), shouldOpenInNewTab: true)
                ->visible(fn (): bool => $slug !== '')
                ->color('gray'),
            DeleteAction::make()->visible(fn (): bool => $this->staffCanDelete()),
            ForceDeleteAction::make()->visible(fn (): bool => $this->staffCanDelete()),
            RestoreAction::make()->visible(fn (): bool => $this->staffCanDelete()),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->applyStaffUpdateData($data, $this->getRecord());
    }
}

<?php

namespace App\Filament\Resources\BlogPosts\Schemas;

use App\Filament\Support\WebsitePublishFields;
use App\Support\Brand;
use App\Support\Seo\SeoAnalyzer;
use App\Support\Seo\ShareLinks;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class BlogPostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Blog Post')
                    ->columnSpanFull()
                    ->persistTabInQueryString()
                    ->tabs([
                        Tab::make('General')
                            ->schema([
                                Section::make()
                                    ->columns(2)
                                    ->schema([
                                        Select::make('blog_category_id')
                                            ->label('Category')
                                            ->relationship(
                                                name: 'category',
                                                titleAttribute: 'name',
                                                modifyQueryUsing: fn ($query) => $query->ordered(),
                                            )
                                            ->searchable()
                                            ->preload()
                                            ->required(),
                                        TextInput::make('title')
                                            ->required()
                                            ->maxLength(255)
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(function (?string $state, callable $set, callable $get): void {
                                                if (filled($get('slug'))) {
                                                    return;
                                                }

                                                $set('slug', Str::slug((string) $state));
                                            }),
                                        TextInput::make('slug')
                                            ->required()
                                            ->maxLength(255)
                                            ->unique(ignoreRecord: true)
                                            ->alphaDash()
                                            ->helperText('Auto-generated from title; editable.'),
                                        WebsitePublishFields::previewPlaceholder('/blog'),
                                        TextInput::make('author')
                                            ->maxLength(255)
                                            ->default(Brand::NAME),
                                        Textarea::make('excerpt')
                                            ->rows(3)
                                            ->columnSpanFull()
                                            ->helperText('Short summary used in listings and meta fallbacks.'),
                                        RichEditor::make('content')
                                            ->columnSpanFull()
                                            ->toolbarButtons([
                                                'bold',
                                                'italic',
                                                'bulletList',
                                                'orderedList',
                                                'link',
                                                'h2',
                                                'h3',
                                                'blockquote',
                                                'undo',
                                                'redo',
                                            ]),
                                        TagsInput::make('tags')
                                            ->placeholder('Add tag')
                                            ->columnSpanFull(),
                                        TextInput::make('reading_time')
                                            ->label('Reading Time (minutes)')
                                            ->numeric()
                                            ->minValue(1)
                                            ->helperText('Leave blank to auto-calculate from content.'),
                                    ]),
                            ]),

                        Tab::make('Media')
                            ->schema([
                                Section::make()
                                    ->columns(2)
                                    ->schema([
                                        FileUpload::make('featured_image')
                                            ->label('Featured Image')
                                            ->image()
                                            ->disk('public')
                                            ->directory('blog/featured')
                                            ->visibility('public')
                                            ->imageEditor()
                                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif'])
                                            ->maxSize(5120),
                                        FileUpload::make('banner_image')
                                            ->label('Banner Image')
                                            ->image()
                                            ->disk('public')
                                            ->directory('blog/banners')
                                            ->visibility('public')
                                            ->imageEditor()
                                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif'])
                                            ->maxSize(5120),
                                        FileUpload::make('thumbnail')
                                            ->label('Thumbnail')
                                            ->image()
                                            ->disk('public')
                                            ->directory('blog/thumbnails')
                                            ->visibility('public')
                                            ->imageEditor()
                                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif'])
                                            ->maxSize(2048),
                                        TextInput::make('alt_text')
                                            ->label('Alt Text')
                                            ->maxLength(255),
                                    ]),
                            ]),

                        Tab::make('SEO')
                            ->schema([
                                Section::make('Search preview')
                                    ->schema([
                                        Placeholder::make('serp_preview')
                                            ->label('Google preview')
                                            ->content(function (Get $get): HtmlString {
                                                $title = e((string) ($get('seo_title') ?: $get('title') ?: 'Post title'));
                                                $url = e(WebsitePublishFields::previewUrl(
                                                    filled($get('slug')) ? '/blog/'.$get('slug') : '/blog'
                                                ));
                                                $description = e(Str::limit((string) ($get('seo_description') ?: $get('excerpt') ?: 'Add a meta description.'), 160));

                                                return new HtmlString(
                                                    '<div class="space-y-1 text-sm">'
                                                    .'<div class="text-[#1a0dab] text-base">'.$title.'</div>'
                                                    .'<div class="text-[#006621]">'.$url.'</div>'
                                                    .'<div class="text-gray-600">'.$description.'</div>'
                                                    .'</div>'
                                                );
                                            })
                                            ->columnSpanFull(),
                                        Placeholder::make('seo_score')
                                            ->label('SEO score')
                                            ->content(function (Get $get): string {
                                                $result = app(SeoAnalyzer::class)->analyze(
                                                    (string) ($get('seo_title') ?: $get('title')),
                                                    (string) ($get('seo_description') ?: $get('excerpt')),
                                                    (string) $get('focus_keyword'),
                                                    (string) $get('content'),
                                                    (string) $get('slug'),
                                                    true,
                                                    true,
                                                );
                                                $issues = collect($result['checks'])->where('ok', false)->pluck('detail')->all();

                                                return $result['score'].'/100. '.($issues === [] ? 'Looks good.' : implode(' ', $issues));
                                            })
                                            ->columnSpanFull(),
                                        Placeholder::make('share_kit')
                                            ->label('Share this post')
                                            ->content(function (Get $get): HtmlString {
                                                if (! filled($get('slug'))) {
                                                    return new HtmlString('Save the post first, then share the website URL.');
                                                }

                                                $url = WebsitePublishFields::previewUrl('/blog/'.$get('slug'));
                                                $links = ShareLinks::for($url, (string) ($get('title') ?: 'Blog post'));
                                                $html = collect($links)->map(
                                                    fn (string $href, string $label): string => '<a class="mr-3 text-primary-600 underline" href="'.e($href).'" target="_blank" rel="noopener noreferrer">'.e($label).'</a>'
                                                )->implode('');

                                                return new HtmlString($html);
                                            })
                                            ->columnSpanFull(),
                                    ]),
                                Section::make()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('focus_keyword')
                                            ->label('Focus keyword')
                                            ->maxLength(120)
                                            ->live(onBlur: true)
                                            ->helperText('One main phrase for this post, for example wedding planner Jhunjhunu.')
                                            ->columnSpanFull(),
                                        TextInput::make('seo_title')
                                            ->label('SEO Title')
                                            ->maxLength(255)
                                            ->live(onBlur: true)
                                            ->columnSpanFull(),
                                        Textarea::make('seo_description')
                                            ->label('SEO Description')
                                            ->rows(3)
                                            ->live(onBlur: true)
                                            ->columnSpanFull(),
                                        Textarea::make('seo_keywords')
                                            ->label('SEO Keywords')
                                            ->rows(2)
                                            ->columnSpanFull(),
                                        TextInput::make('canonical_url')
                                            ->label('Canonical URL')
                                            ->url()
                                            ->maxLength(255)
                                            ->helperText('Leave blank to use the official website URL. Do not enter another website.')
                                            ->columnSpanFull(),
                                        Select::make('schema_type')
                                            ->label('Schema Type')
                                            ->options([
                                                'BlogPosting' => 'BlogPosting',
                                                'Article' => 'Article',
                                                'NewsArticle' => 'NewsArticle',
                                                'WebPage' => 'WebPage',
                                            ])
                                            ->default('BlogPosting')
                                            ->required(),
                                        FileUpload::make('opengraph_image')
                                            ->label('OpenGraph Image')
                                            ->image()
                                            ->disk('public')
                                            ->directory('blog/seo')
                                            ->visibility('public')
                                            ->imageEditor()
                                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif'])
                                            ->maxSize(2048),
                                    ]),
                            ]),

                        Tab::make('Publish')
                            ->schema([
                                Section::make()
                                    ->columns(2)
                                    ->schema([
                                        Toggle::make('status')
                                            ->label('Published')
                                            ->helperText('Turn off to hide this from the website.')
                                            ->default(true)
                                            ->inline(false),
                                        Toggle::make('featured')
                                            ->label('Featured')
                                            ->default(false)
                                            ->inline(false),
                                        Toggle::make('homepage_featured')
                                            ->label('Show on Homepage')
                                            ->default(false)
                                            ->inline(false),
                                        ...WebsitePublishFields::blogSchedule(),
                                    ]),
                                Section::make('History')
                                    ->columns(2)
                                    ->schema(WebsitePublishFields::audit())
                                    ->collapsed(),
                            ]),
                    ]),
            ]);
    }
}

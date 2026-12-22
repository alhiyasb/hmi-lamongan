<?php

namespace App\Filament\Resources\Posts;

use App\Enums\PostCategory;
use App\Enums\PostStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Filament\Resources\Posts\Pages\ViewPost;
use App\Models\Post;
use App\Models\Unit;
use App\Models\User;
use App\Support\SafeUpload;
use BackedEnum;
use Carbon\CarbonInterface;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use UnitEnum;

class PostResource extends Resource
{
    protected static ?string $model = Post::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static string|UnitEnum|null $navigationGroup = 'Konten Publik';

    protected static ?string $navigationLabel = 'Berita & Artikel';

    protected static ?string $modelLabel = 'Berita';

    protected static ?string $pluralModelLabel = 'Berita & Artikel';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'title';

    /**
     * @return Builder<Post>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<Post> $query */
        $query = parent::getEloquentQuery()
            ->with(['unit', 'author']);
        $user = auth()->user();

        if (! $user instanceof User) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->hasCabangScope()) {
            return $query;
        }

        if ($user->isAdminKomisariat() && $user->unit_id !== null) {
            return $query->where('unit_id', $user->unit_id);
        }

        return $query->whereRaw('1 = 0');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Artikel')
                    ->columns(2)
                    ->schema([
                        Select::make('unit_id')
                            ->label('Unit')
                            ->options(fn (): array => Unit::query()->orderBy('name')->pluck('name', 'id')->all())
                            ->searchable()
                            ->default(fn (): ?int => auth()->user()?->unit_id)
                            ->required(fn (): bool => auth()->user()?->hasRole(UserRole::SuperAdmin, UserRole::AdminCabang) ?? false)
                            ->disabled(fn (): bool => ! (auth()->user()?->hasRole(UserRole::SuperAdmin, UserRole::AdminCabang) ?? false))
                            ->dehydrated(fn (): bool => auth()->user()?->hasRole(UserRole::SuperAdmin, UserRole::AdminCabang) ?? false),

                        Select::make('category')
                            ->label('Kategori')
                            ->options(
                                collect(PostCategory::cases())
                                    ->mapWithKeys(fn (PostCategory $category): array => [$category->value => $category->label()])
                                    ->all(),
                            )
                            ->default(PostCategory::Berita->value)
                            ->required(),

                        TextInput::make('title')
                            ->label('Judul')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (string $operation, ?string $state, Set $set, Get $get): void {
                                if ($operation !== 'create') {
                                    return;
                                }

                                if (! is_string($state)) {
                                    return;
                                }

                                if (blank($get('slug'))) {
                                    $set('slug', Str::slug($state));
                                }
                            })
                            ->columnSpanFull(),

                        TextInput::make('slug')
                            ->label('Slug')
                            ->required()
                            ->maxLength(255)
                            ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                            ->unique(ignoreRecord: true)
                            ->mutateStateForValidationUsing(fn (mixed $state): mixed => is_string($state) ? Str::slug($state) : $state)
                            ->dehydrateStateUsing(fn (?string $state): string => Str::slug($state ?? ''))
                            ->columnSpanFull(),

                        Textarea::make('excerpt')
                            ->label('Ringkasan')
                            ->rows(2)
                            ->columnSpanFull(),

                        MarkdownEditor::make('body')
                            ->label('Isi Berita / Artikel')
                            ->required()
                            ->columnSpanFull(),
                    ]),

                Section::make('Gambar Sampul')
                    ->schema([
                        FileUpload::make('uploaded_cover')
                            ->label('Unggah Sampul (Maks. 5 MB)')
                            ->image()
                            ->disk('local')
                            ->directory('posts')
                            ->visibility('private')
                            ->storeFiles(false)
                            ->acceptedFileTypes(array_keys(SafeUpload::IMAGE_MIME_EXTENSIONS))
                            ->maxSize(5120)
                            ->helperText('Format diizinkan: JPG, PNG, WEBP. Unggah baru untuk mengganti sampul lama.'),

                        Toggle::make('remove_cover')
                            ->label('Hapus gambar sampul saat ini')
                            ->default(false)
                            ->visibleOn('edit')
                            ->visible(fn (?Post $record): bool => $record?->cover_image_path !== null),
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Berita')
                    ->columns(3)
                    ->schema([
                        ImageEntry::make('cover_url')
                            ->label('Sampul')
                            ->state(fn (Post $record): ?string => $record->cover_image_path !== null
                                ? route('media.show', ['type' => 'post', 'id' => $record->id])
                                : null)
                            ->imageHeight(260)
                            ->visible(fn (Post $record): bool => $record->cover_image_path !== null)
                            ->columnSpanFull(),

                        TextEntry::make('title')
                            ->label('Judul')
                            ->columnSpan(2),

                        TextEntry::make('status')
                            ->label('Status')
                            ->badge()
                            ->formatStateUsing(fn (PostStatus $state): string => $state->label())
                            ->color(fn (PostStatus $state): string => match ($state) {
                                PostStatus::Draft => 'gray',
                                PostStatus::Published => 'success',
                                PostStatus::Archived => 'warning',
                            }),

                        TextEntry::make('category')
                            ->label('Kategori')
                            ->badge()
                            ->formatStateUsing(fn (PostCategory $state): string => $state->label()),

                        TextEntry::make('unit.name')
                            ->label('Unit'),

                        TextEntry::make('author.name')
                            ->label('Penulis')
                            ->placeholder('-'),

                        TextEntry::make('slug')
                            ->label('Slug'),

                        TextEntry::make('published_at')
                            ->label('Tanggal Terbit')
                            ->dateTime('d M Y H:i')
                            ->placeholder('-')
                            ->columnSpan(2),

                        TextEntry::make('excerpt')
                            ->label('Ringkasan')
                            ->placeholder('-')
                            ->columnSpanFull(),

                        TextEntry::make('body')
                            ->label('Isi Artikel')
                            ->markdown()
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label('Judul')
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('category')
                    ->label('Kategori')
                    ->badge()
                    ->formatStateUsing(fn (PostCategory $state): string => $state->label())
                    ->sortable(),

                TextColumn::make('unit.name')
                    ->label('Unit')
                    ->sortable(),

                TextColumn::make('author.name')
                    ->label('Penulis')
                    ->placeholder('-'),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (PostStatus $state): string => $state->label())
                    ->color(fn (PostStatus $state): string => match ($state) {
                        PostStatus::Draft => 'gray',
                        PostStatus::Published => 'success',
                        PostStatus::Archived => 'warning',
                    })
                    ->sortable(),

                TextColumn::make('published_at')
                    ->label('Terbit')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('unit_id')
                    ->label('Unit')
                    ->relationship('unit', 'name')
                    ->visible(fn (): bool => auth()->user()?->hasCabangScope() ?? false),

                SelectFilter::make('category')
                    ->label('Kategori')
                    ->options(
                        collect(PostCategory::cases())
                            ->mapWithKeys(fn (PostCategory $category): array => [$category->value => $category->label()])
                            ->all(),
                    ),

                SelectFilter::make('status')
                    ->label('Status')
                    ->options(
                        collect(PostStatus::cases())
                            ->mapWithKeys(fn (PostStatus $status): array => [$status->value => $status->label()])
                            ->all(),
                    ),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                ...self::workflowActions(),
                self::deleteAction(),
            ])
            ->toolbarActions([]);
    }

    /**
     * @return array<int, Action>
     */
    public static function workflowActions(): array
    {
        return [
            Action::make('publish')
                ->label('Terbitkan')
                ->icon(Heroicon::OutlinedGlobeAlt)
                ->color('success')
                ->schema([
                    DateTimePicker::make('published_at')
                        ->label('Tanggal & Waktu Terbit')
                        ->seconds(false)
                        ->default(fn (): CarbonInterface => now())
                        ->required(),
                ])
                ->visible(fn (Post $record): bool => $record->status !== PostStatus::Published
                    && (auth()->user()?->can('publish', $record) ?? false))
                ->authorize(fn (Post $record): bool => auth()->user()?->can('publish', $record) ?? false)
                ->action(function (Post $record, array $data): void {
                    $actor = auth()->user();
                    abort_unless($actor instanceof User && $actor->can('publish', $record), 403);

                    $publishedAt = isset($data['published_at']) && is_string($data['published_at'])
                        ? Carbon::parse($data['published_at'])
                        : now();

                    $record->forceFill([
                        'status' => PostStatus::Published,
                        'published_at' => $publishedAt,
                    ])->save();

                    Notification::make()
                        ->title('Berita diterbitkan')
                        ->success()
                        ->send();
                }),

            Action::make('unpublish')
                ->label('Tarik ke Draf')
                ->icon(Heroicon::OutlinedEyeSlash)
                ->color('gray')
                ->requiresConfirmation()
                ->visible(fn (Post $record): bool => $record->status === PostStatus::Published
                    && (auth()->user()?->can('publish', $record) ?? false))
                ->authorize(fn (Post $record): bool => auth()->user()?->can('publish', $record) ?? false)
                ->action(function (Post $record): void {
                    $actor = auth()->user();
                    abort_unless($actor instanceof User && $actor->can('publish', $record), 403);

                    $record->forceFill([
                        'status' => PostStatus::Draft,
                        'published_at' => null,
                    ])->save();

                    Notification::make()
                        ->title('Berita dikembalikan ke Draf')
                        ->success()
                        ->send();
                }),

            Action::make('archive')
                ->label('Arsipkan')
                ->icon(Heroicon::OutlinedArchiveBox)
                ->color('warning')
                ->requiresConfirmation()
                ->visible(fn (Post $record): bool => $record->status !== PostStatus::Archived
                    && (auth()->user()?->can('publish', $record) ?? false))
                ->authorize(fn (Post $record): bool => auth()->user()?->can('publish', $record) ?? false)
                ->action(function (Post $record): void {
                    $actor = auth()->user();
                    abort_unless($actor instanceof User && $actor->can('publish', $record), 403);

                    $record->forceFill([
                        'status' => PostStatus::Archived,
                    ])->save();

                    Notification::make()
                        ->title('Berita diarsipkan')
                        ->success()
                        ->send();
                }),
        ];
    }

    public static function deleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->visible(fn (Post $record): bool => auth()->user()?->can('delete', $record) ?? false)
            ->authorize(fn (Post $record): bool => auth()->user()?->can('delete', $record) ?? false)
            ->after(function (Post $record): void {
                SafeUpload::deleteIfExists($record->cover_image_path, 'posts');
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPosts::route('/'),
            'create' => CreatePost::route('/create'),
            'view' => ViewPost::route('/{record}'),
            'edit' => EditPost::route('/{record}/edit'),
        ];
    }
}

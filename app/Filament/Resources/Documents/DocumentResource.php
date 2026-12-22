<?php

namespace App\Filament\Resources\Documents;

use App\Enums\DocumentCategory;
use App\Enums\UserRole;
use App\Filament\Resources\Documents\Pages\CreateDocument;
use App\Filament\Resources\Documents\Pages\EditDocument;
use App\Filament\Resources\Documents\Pages\ListDocuments;
use App\Filament\Resources\Documents\Pages\ViewDocument;
use App\Models\Document;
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
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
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
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use UnitEnum;

class DocumentResource extends Resource
{
    protected static ?string $model = Document::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Konten Publik';

    protected static ?string $navigationLabel = 'Dokumen Publik';

    protected static ?string $modelLabel = 'Dokumen Publik';

    protected static ?string $pluralModelLabel = 'Dokumen Publik';

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'title';

    /**
     * @return Builder<Document>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<Document> $query */
        $query = parent::getEloquentQuery()
            ->with(['unit', 'uploader']);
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
                Section::make('Informasi Dokumen')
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
                                collect(DocumentCategory::cases())
                                    ->mapWithKeys(fn (DocumentCategory $category): array => [$category->value => $category->label()])
                                    ->all(),
                            )
                            ->default(DocumentCategory::Panduan->value)
                            ->required(),

                        TextInput::make('title')
                            ->label('Judul Dokumen')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (string $operation, ?string $state, Set $set, Get $get): void {
                                if ($operation !== 'create' || ! is_string($state)) {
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
                            ->dehydrateStateUsing(fn (?string $state): string => Str::slug($state ?? '')),

                        TextInput::make('original_name')
                            ->label('Nama Tampilan Berkas (Opsional saat unggah)')
                            ->maxLength(255)
                            ->required(fn (string $operation): bool => $operation === 'edit'),

                        Textarea::make('description')
                            ->label('Deskripsi (Opsional)')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),

                Section::make('Berkas Dokumen')
                    ->schema([
                        FileUpload::make('uploaded_file')
                            ->label('Unggah Dokumen (Maks. 10 MB)')
                            ->disk('local')
                            ->directory('documents')
                            ->visibility('private')
                            ->storeFiles(false)
                            ->acceptedFileTypes(array_keys(SafeUpload::DOCUMENT_MIME_EXTENSIONS))
                            ->maxSize(10240)
                            ->helperText('Format diizinkan: PDF, DOC/DOCX, XLS/XLSX, PPT/PPTX, TXT. Unggah baru untuk mengganti berkas lama.')
                            ->required(fn (string $operation): bool => $operation === 'create'),
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Dokumen Publik')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('title')
                            ->label('Judul')
                            ->columnSpan(2),

                        TextEntry::make('is_published')
                            ->label('Status')
                            ->badge()
                            ->formatStateUsing(fn (bool $state): string => $state ? 'Terbit' : 'Draf')
                            ->color(fn (bool $state): string => $state ? 'success' : 'gray'),

                        TextEntry::make('category')
                            ->label('Kategori')
                            ->badge()
                            ->formatStateUsing(fn (DocumentCategory $state): string => $state->label()),

                        TextEntry::make('unit.name')
                            ->label('Unit'),

                        TextEntry::make('uploader.name')
                            ->label('Diunggah Oleh')
                            ->placeholder('-'),

                        TextEntry::make('slug')
                            ->label('Slug'),

                        TextEntry::make('original_name')
                            ->label('Nama Berkas'),

                        TextEntry::make('size_bytes')
                            ->label('Ukuran')
                            ->formatStateUsing(fn (mixed $state): string => SafeUpload::formatSize($state)),

                        TextEntry::make('mime_type')
                            ->label('Tipe Berkas'),

                        TextEntry::make('published_at')
                            ->label('Tanggal Terbit')
                            ->dateTime('d M Y H:i')
                            ->placeholder('-')
                            ->columnSpan(2),

                        TextEntry::make('checksum_sha256')
                            ->label('SHA-256 Checksum')
                            ->placeholder('-')
                            ->columnSpanFull(),

                        TextEntry::make('description')
                            ->label('Deskripsi')
                            ->placeholder('-')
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
                    ->formatStateUsing(fn (DocumentCategory $state): string => $state->label())
                    ->sortable(),

                TextColumn::make('unit.name')
                    ->label('Unit')
                    ->sortable(),

                TextColumn::make('original_name')
                    ->label('Nama Berkas')
                    ->searchable()
                    ->wrap(),

                TextColumn::make('size_bytes')
                    ->label('Ukuran')
                    ->formatStateUsing(fn (mixed $state): string => SafeUpload::formatSize($state))
                    ->sortable(),

                TextColumn::make('is_published')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Terbit' : 'Draf')
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray')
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
                        collect(DocumentCategory::cases())
                            ->mapWithKeys(fn (DocumentCategory $category): array => [$category->value => $category->label()])
                            ->all(),
                    ),

                TernaryFilter::make('is_published')
                    ->label('Status Publikasi')
                    ->trueLabel('Terbit')
                    ->falseLabel('Draf'),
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
            Action::make('download')
                ->label('Unduh')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('primary')
                ->url(fn (Document $record): string => route('documents.download', $record))
                ->openUrlInNewTab()
                ->visible(fn (Document $record): bool => auth()->user()?->can('view', $record) ?? false)
                ->authorize(fn (Document $record): bool => auth()->user()?->can('view', $record) ?? false),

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
                ->visible(fn (Document $record): bool => ! $record->is_published
                    && (auth()->user()?->can('publish', $record) ?? false))
                ->authorize(fn (Document $record): bool => auth()->user()?->can('publish', $record) ?? false)
                ->action(function (Document $record, array $data): void {
                    $actor = auth()->user();
                    abort_unless($actor instanceof User && $actor->can('publish', $record), 403);

                    $publishedAt = isset($data['published_at']) && is_string($data['published_at'])
                        ? Carbon::parse($data['published_at'])
                        : now();

                    $record->forceFill([
                        'is_published' => true,
                        'published_at' => $publishedAt,
                    ])->save();

                    Notification::make()
                        ->title('Dokumen diterbitkan')
                        ->success()
                        ->send();
                }),

            Action::make('unpublish')
                ->label('Tarik ke Draf')
                ->icon(Heroicon::OutlinedEyeSlash)
                ->color('gray')
                ->requiresConfirmation()
                ->visible(fn (Document $record): bool => $record->is_published
                    && (auth()->user()?->can('publish', $record) ?? false))
                ->authorize(fn (Document $record): bool => auth()->user()?->can('publish', $record) ?? false)
                ->action(function (Document $record): void {
                    $actor = auth()->user();
                    abort_unless($actor instanceof User && $actor->can('publish', $record), 403);

                    $record->forceFill([
                        'is_published' => false,
                        'published_at' => null,
                    ])->save();

                    Notification::make()
                        ->title('Dokumen dikembalikan ke Draf')
                        ->success()
                        ->send();
                }),
        ];
    }

    public static function deleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->visible(fn (Document $record): bool => auth()->user()?->can('delete', $record) ?? false)
            ->authorize(fn (Document $record): bool => auth()->user()?->can('delete', $record) ?? false)
            ->after(function (Document $record): void {
                SafeUpload::deleteIfExists($record->file_path, 'documents');
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDocuments::route('/'),
            'create' => CreateDocument::route('/create'),
            'view' => ViewDocument::route('/{record}'),
            'edit' => EditDocument::route('/{record}/edit'),
        ];
    }
}

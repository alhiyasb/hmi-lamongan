<?php

namespace App\Filament\Resources\Galleries;

use App\Enums\UserRole;
use App\Filament\Resources\Galleries\Pages\CreateGallery;
use App\Filament\Resources\Galleries\Pages\EditGallery;
use App\Filament\Resources\Galleries\Pages\ListGalleries;
use App\Filament\Resources\Galleries\Pages\ViewGallery;
use App\Models\Gallery;
use App\Models\Program;
use App\Models\Unit;
use App\Models\User;
use App\Support\SafeUpload;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class GalleryResource extends Resource
{
    protected static ?string $model = Gallery::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Konten Publik';

    protected static ?string $navigationLabel = 'Galeri';

    protected static ?string $modelLabel = 'Foto Galeri';

    protected static ?string $pluralModelLabel = 'Galeri';

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'title';

    /**
     * @return Builder<Gallery>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<Gallery> $query */
        $query = parent::getEloquentQuery()
            ->with(['unit', 'program', 'uploader']);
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
                Section::make('Informasi Foto')
                    ->columns(2)
                    ->schema([
                        Select::make('unit_id')
                            ->label('Unit')
                            ->options(fn (): array => Unit::query()->orderBy('name')->pluck('name', 'id')->all())
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(fn (Set $set): mixed => $set('program_id', null))
                            ->default(fn (): ?int => auth()->user()?->unit_id)
                            ->required(fn (): bool => auth()->user()?->hasRole(UserRole::SuperAdmin, UserRole::AdminCabang) ?? false)
                            ->disabled(fn (): bool => ! (auth()->user()?->hasRole(UserRole::SuperAdmin, UserRole::AdminCabang) ?? false))
                            ->dehydrated(fn (): bool => auth()->user()?->hasRole(UserRole::SuperAdmin, UserRole::AdminCabang) ?? false),

                        Select::make('program_id')
                            ->label('Program Kerja Terkait (Opsional)')
                            ->options(function (Get $get, ?Gallery $record): array {
                                $user = auth()->user();

                                if (! $user instanceof User) {
                                    return [];
                                }

                                $unitRaw = $user->hasRole(UserRole::SuperAdmin, UserRole::AdminCabang)
                                    ? ($get('unit_id') ?? $record?->unit_id)
                                    : $user->unit_id;

                                if (! is_numeric($unitRaw)) {
                                    return [];
                                }

                                return Program::query()
                                    ->where('unit_id', (int) $unitRaw)
                                    ->orderByDesc('created_at')
                                    ->pluck('title', 'id')
                                    ->all();
                            })
                            ->searchable()
                            ->nullable(),

                        TextInput::make('title')
                            ->label('Judul Foto')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),

                        DatePicker::make('taken_at')
                            ->label('Tanggal Pengambilan (Opsional)')
                            ->displayFormat('d M Y'),

                        TextInput::make('sort_order')
                            ->label('Urutan Tampil')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->maxValue(65535)
                            ->default(0)
                            ->required(),

                        Textarea::make('caption')
                            ->label('Keterangan (Opsional)')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),

                Section::make('Berkas Gambar')
                    ->schema([
                        FileUpload::make('uploaded_image')
                            ->label('Unggah Foto (Maks. 5 MB)')
                            ->image()
                            ->disk('local')
                            ->directory('galleries')
                            ->visibility('private')
                            ->storeFiles(false)
                            ->acceptedFileTypes(array_keys(SafeUpload::IMAGE_MIME_EXTENSIONS))
                            ->maxSize(5120)
                            ->helperText('Format diizinkan: JPG, PNG, WEBP. Unggah berkas baru untuk mengganti foto lama.')
                            ->required(fn (string $operation): bool => $operation === 'create'),
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Foto Galeri')
                    ->columns(3)
                    ->schema([
                        ImageEntry::make('image_url')
                            ->label('Foto')
                            ->state(fn (Gallery $record): string => route('media.show', ['type' => 'gallery', 'id' => $record->id]))
                            ->imageHeight(320)
                            ->columnSpanFull(),

                        TextEntry::make('title')
                            ->label('Judul')
                            ->columnSpan(2),

                        TextEntry::make('is_published')
                            ->label('Status')
                            ->badge()
                            ->formatStateUsing(fn (bool $state): string => $state ? 'Terbit' : 'Draf')
                            ->color(fn (bool $state): string => $state ? 'success' : 'gray'),

                        TextEntry::make('unit.name')
                            ->label('Unit'),

                        TextEntry::make('program.title')
                            ->label('Program Kerja')
                            ->placeholder('-'),

                        TextEntry::make('uploader.name')
                            ->label('Diunggah Oleh')
                            ->placeholder('-'),

                        TextEntry::make('taken_at')
                            ->label('Tanggal Foto')
                            ->date('d M Y')
                            ->placeholder('-'),

                        TextEntry::make('sort_order')
                            ->label('Urutan Tampil'),

                        TextEntry::make('caption')
                            ->label('Keterangan')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('image_url')
                    ->label('Foto')
                    ->state(fn (Gallery $record): string => route('media.show', ['type' => 'gallery', 'id' => $record->id]))
                    ->imageHeight(48),

                TextColumn::make('title')
                    ->label('Judul')
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('unit.name')
                    ->label('Unit')
                    ->sortable(),

                TextColumn::make('program.title')
                    ->label('Program')
                    ->placeholder('-')
                    ->wrap(),

                TextColumn::make('taken_at')
                    ->label('Tanggal Foto')
                    ->date('d M Y')
                    ->placeholder('-')
                    ->sortable(),

                TextColumn::make('sort_order')
                    ->label('Urutan')
                    ->sortable(),

                TextColumn::make('is_published')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Terbit' : 'Draf')
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('unit_id')
                    ->label('Unit')
                    ->relationship('unit', 'name')
                    ->visible(fn (): bool => auth()->user()?->hasCabangScope() ?? false),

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
            Action::make('publish')
                ->label('Terbitkan')
                ->icon(Heroicon::OutlinedGlobeAlt)
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn (Gallery $record): bool => ! $record->is_published
                    && (auth()->user()?->can('publish', $record) ?? false))
                ->authorize(fn (Gallery $record): bool => auth()->user()?->can('publish', $record) ?? false)
                ->action(function (Gallery $record): void {
                    $actor = auth()->user();
                    abort_unless($actor instanceof User && $actor->can('publish', $record), 403);

                    $record->forceFill(['is_published' => true])->save();

                    Notification::make()
                        ->title('Foto galeri diterbitkan')
                        ->success()
                        ->send();
                }),

            Action::make('unpublish')
                ->label('Tarik ke Draf')
                ->icon(Heroicon::OutlinedEyeSlash)
                ->color('gray')
                ->requiresConfirmation()
                ->visible(fn (Gallery $record): bool => $record->is_published
                    && (auth()->user()?->can('publish', $record) ?? false))
                ->authorize(fn (Gallery $record): bool => auth()->user()?->can('publish', $record) ?? false)
                ->action(function (Gallery $record): void {
                    $actor = auth()->user();
                    abort_unless($actor instanceof User && $actor->can('publish', $record), 403);

                    $record->forceFill(['is_published' => false])->save();

                    Notification::make()
                        ->title('Foto galeri dikembalikan ke Draf')
                        ->success()
                        ->send();
                }),
        ];
    }

    public static function deleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->visible(fn (Gallery $record): bool => auth()->user()?->can('delete', $record) ?? false)
            ->authorize(fn (Gallery $record): bool => auth()->user()?->can('delete', $record) ?? false)
            ->after(function (Gallery $record): void {
                SafeUpload::deleteIfExists($record->image_path, 'galleries');
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGalleries::route('/'),
            'create' => CreateGallery::route('/create'),
            'view' => ViewGallery::route('/{record}'),
            'edit' => EditGallery::route('/{record}/edit'),
        ];
    }
}

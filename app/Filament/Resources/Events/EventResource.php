<?php

namespace App\Filament\Resources\Events;

use App\Enums\UserRole;
use App\Filament\Resources\Events\Pages\CreateEvent;
use App\Filament\Resources\Events\Pages\EditEvent;
use App\Filament\Resources\Events\Pages\ListEvents;
use App\Filament\Resources\Events\Pages\ViewEvent;
use App\Models\Event;
use App\Models\Program;
use App\Models\Unit;
use App\Models\User;
use App\Support\SafeUpload;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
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
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use UnitEnum;

class EventResource extends Resource
{
    protected static ?string $model = Event::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Konten Publik';

    protected static ?string $navigationLabel = 'Agenda';

    protected static ?string $modelLabel = 'Agenda';

    protected static ?string $pluralModelLabel = 'Agenda';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'title';

    /**
     * @return Builder<Event>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<Event> $query */
        $query = parent::getEloquentQuery()
            ->with(['unit', 'program', 'creator']);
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
                Section::make('Informasi Agenda')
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
                            ->options(function (Get $get, ?Event $record): array {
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
                            ->label('Judul Agenda')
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
                            ->dehydrateStateUsing(fn (?string $state): string => Str::slug($state ?? '')),

                        TextInput::make('location')
                            ->label('Lokasi')
                            ->maxLength(255),

                        DateTimePicker::make('starts_at')
                            ->label('Waktu Mulai')
                            ->seconds(false)
                            ->required(),

                        DateTimePicker::make('ends_at')
                            ->label('Waktu Selesai (Opsional)')
                            ->seconds(false)
                            ->afterOrEqual('starts_at'),

                        TextInput::make('registration_url')
                            ->label('Tautan Pendaftaran (Opsional)')
                            ->maxLength(255)
                            ->rule('url:http,https')
                            ->helperText('Harus diawali http:// atau https://')
                            ->columnSpanFull(),

                        Textarea::make('description')
                            ->label('Deskripsi')
                            ->rows(4)
                            ->columnSpanFull(),
                    ]),

                Section::make('Poster / Sampul')
                    ->schema([
                        FileUpload::make('uploaded_cover')
                            ->label('Unggah Poster (Maks. 5 MB)')
                            ->image()
                            ->disk('local')
                            ->directory('events')
                            ->visibility('private')
                            ->storeFiles(false)
                            ->acceptedFileTypes(array_keys(SafeUpload::IMAGE_MIME_EXTENSIONS))
                            ->maxSize(5120)
                            ->helperText('Format diizinkan: JPG, PNG, WEBP. Unggah baru untuk mengganti poster lama.'),

                        Toggle::make('remove_cover')
                            ->label('Hapus poster saat ini')
                            ->default(false)
                            ->visibleOn('edit')
                            ->visible(fn (?Event $record): bool => $record?->cover_image_path !== null),
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Agenda')
                    ->columns(3)
                    ->schema([
                        ImageEntry::make('cover_url')
                            ->label('Poster')
                            ->state(fn (Event $record): ?string => $record->cover_image_path !== null
                                ? route('media.show', ['type' => 'event', 'id' => $record->id])
                                : null)
                            ->imageHeight(260)
                            ->visible(fn (Event $record): bool => $record->cover_image_path !== null)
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

                        TextEntry::make('creator.name')
                            ->label('Dibuat Oleh')
                            ->placeholder('-'),

                        TextEntry::make('slug')
                            ->label('Slug'),

                        TextEntry::make('location')
                            ->label('Lokasi')
                            ->placeholder('-')
                            ->columnSpan(2),

                        TextEntry::make('starts_at')
                            ->label('Waktu Mulai')
                            ->dateTime('d M Y H:i'),

                        TextEntry::make('ends_at')
                            ->label('Waktu Selesai')
                            ->dateTime('d M Y H:i')
                            ->placeholder('-'),

                        TextEntry::make('registration_url')
                            ->label('Tautan Pendaftaran')
                            ->placeholder('-')
                            ->url(fn (mixed $state): ?string => is_string($state) && preg_match('/^https?:\/\//i', $state) === 1 ? $state : null)
                            ->openUrlInNewTab(),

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
            ->defaultSort('starts_at', 'desc')
            ->columns([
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

                TextColumn::make('location')
                    ->label('Lokasi')
                    ->placeholder('-'),

                TextColumn::make('starts_at')
                    ->label('Mulai')
                    ->dateTime('d M Y H:i')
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
                ->visible(fn (Event $record): bool => ! $record->is_published
                    && (auth()->user()?->can('publish', $record) ?? false))
                ->authorize(fn (Event $record): bool => auth()->user()?->can('publish', $record) ?? false)
                ->action(function (Event $record): void {
                    $actor = auth()->user();
                    abort_unless($actor instanceof User && $actor->can('publish', $record), 403);

                    $record->forceFill(['is_published' => true])->save();

                    Notification::make()
                        ->title('Agenda diterbitkan')
                        ->success()
                        ->send();
                }),

            Action::make('unpublish')
                ->label('Tarik ke Draf')
                ->icon(Heroicon::OutlinedEyeSlash)
                ->color('gray')
                ->requiresConfirmation()
                ->visible(fn (Event $record): bool => $record->is_published
                    && (auth()->user()?->can('publish', $record) ?? false))
                ->authorize(fn (Event $record): bool => auth()->user()?->can('publish', $record) ?? false)
                ->action(function (Event $record): void {
                    $actor = auth()->user();
                    abort_unless($actor instanceof User && $actor->can('publish', $record), 403);

                    $record->forceFill(['is_published' => false])->save();

                    Notification::make()
                        ->title('Agenda dikembalikan ke Draf')
                        ->success()
                        ->send();
                }),
        ];
    }

    public static function deleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->visible(fn (Event $record): bool => auth()->user()?->can('delete', $record) ?? false)
            ->authorize(fn (Event $record): bool => auth()->user()?->can('delete', $record) ?? false)
            ->after(function (Event $record): void {
                SafeUpload::deleteIfExists($record->cover_image_path, 'events');
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEvents::route('/'),
            'create' => CreateEvent::route('/create'),
            'view' => ViewEvent::route('/{record}'),
            'edit' => EditEvent::route('/{record}/edit'),
        ];
    }
}

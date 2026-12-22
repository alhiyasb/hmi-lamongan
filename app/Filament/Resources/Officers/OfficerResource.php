<?php

namespace App\Filament\Resources\Officers;

use App\Enums\UserRole;
use App\Filament\Resources\Officers\Pages\CreateOfficer;
use App\Filament\Resources\Officers\Pages\EditOfficer;
use App\Filament\Resources\Officers\Pages\ListOfficers;
use App\Filament\Resources\Officers\Pages\ViewOfficer;
use App\Models\Officer;
use App\Models\Unit;
use App\Models\User;
use App\Support\SafeUpload;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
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
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class OfficerResource extends Resource
{
    protected static ?string $model = Officer::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Konten Publik';

    protected static ?string $navigationLabel = 'Pengurus';

    protected static ?string $modelLabel = 'Pengurus';

    protected static ?string $pluralModelLabel = 'Pengurus';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    /**
     * @return Builder<Officer>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<Officer> $query */
        $query = parent::getEloquentQuery()
            ->with(['unit', 'period', 'division']);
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
                Section::make('Identitas Pengurus')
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

                        Select::make('period_id')
                            ->label('Periode')
                            ->relationship('period', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),

                        Select::make('division_id')
                            ->label('Bidang (Opsional)')
                            ->relationship('division', 'name')
                            ->searchable()
                            ->preload()
                            ->nullable(),

                        TextInput::make('sort_order')
                            ->label('Urutan Tampil')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->maxValue(65535)
                            ->default(0)
                            ->required(),

                        TextInput::make('name')
                            ->label('Nama Lengkap')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('position')
                            ->label('Jabatan')
                            ->required()
                            ->maxLength(255),

                        Textarea::make('bio')
                            ->label('Profil Singkat')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),

                Section::make('Foto Profil')
                    ->schema([
                        FileUpload::make('uploaded_photo')
                            ->label('Unggah Foto (Maks. 5 MB)')
                            ->image()
                            ->disk('local')
                            ->directory('officers')
                            ->visibility('private')
                            ->storeFiles(false)
                            ->acceptedFileTypes(array_keys(SafeUpload::IMAGE_MIME_EXTENSIONS))
                            ->maxSize(5120)
                            ->helperText('Format diizinkan: JPG, PNG, WEBP. Unggah baru untuk mengganti foto lama.'),

                        Toggle::make('remove_photo')
                            ->label('Hapus foto saat ini')
                            ->default(false)
                            ->visibleOn('edit')
                            ->visible(fn (?Officer $record): bool => $record?->photo_path !== null),
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Pengurus')
                    ->columns(3)
                    ->schema([
                        ImageEntry::make('photo_url')
                            ->label('Foto')
                            ->state(fn (Officer $record): ?string => $record->photo_path !== null
                                ? route('media.show', ['type' => 'officer', 'id' => $record->id])
                                : null)
                            ->imageHeight(180)
                            ->circular()
                            ->visible(fn (Officer $record): bool => $record->photo_path !== null)
                            ->columnSpanFull(),

                        TextEntry::make('name')
                            ->label('Nama'),

                        TextEntry::make('position')
                            ->label('Jabatan'),

                        TextEntry::make('is_active')
                            ->label('Status')
                            ->badge()
                            ->formatStateUsing(fn (bool $state): string => $state ? 'Aktif' : 'Nonaktif')
                            ->color(fn (bool $state): string => $state ? 'success' : 'gray'),

                        TextEntry::make('unit.name')
                            ->label('Unit'),

                        TextEntry::make('period.name')
                            ->label('Periode'),

                        TextEntry::make('division.name')
                            ->label('Bidang')
                            ->placeholder('-'),

                        TextEntry::make('sort_order')
                            ->label('Urutan Tampil'),

                        TextEntry::make('bio')
                            ->label('Profil Singkat')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('photo_url')
                    ->label('Foto')
                    ->state(fn (Officer $record): ?string => $record->photo_path !== null
                        ? route('media.show', ['type' => 'officer', 'id' => $record->id])
                        : null)
                    ->circular()
                    ->imageSize(40),

                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('position')
                    ->label('Jabatan')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('unit.name')
                    ->label('Unit')
                    ->sortable(),

                TextColumn::make('period.name')
                    ->label('Periode')
                    ->sortable(),

                TextColumn::make('division.name')
                    ->label('Bidang')
                    ->placeholder('-'),

                TextColumn::make('sort_order')
                    ->label('Urutan')
                    ->sortable(),

                TextColumn::make('is_active')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Aktif' : 'Nonaktif')
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('unit_id')
                    ->label('Unit')
                    ->relationship('unit', 'name')
                    ->visible(fn (): bool => auth()->user()?->hasCabangScope() ?? false),

                SelectFilter::make('period_id')
                    ->label('Periode')
                    ->relationship('period', 'name'),

                TernaryFilter::make('is_active')
                    ->label('Status Aktif')
                    ->trueLabel('Aktif')
                    ->falseLabel('Nonaktif'),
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
            Action::make('toggle_active')
                ->label(fn (Officer $record): string => $record->is_active ? 'Nonaktifkan' : 'Aktifkan')
                ->icon(fn (Officer $record): BackedEnum => $record->is_active ? Heroicon::OutlinedEyeSlash : Heroicon::OutlinedCheckCircle)
                ->color(fn (Officer $record): string => $record->is_active ? 'gray' : 'success')
                ->requiresConfirmation()
                ->visible(fn (Officer $record): bool => auth()->user()?->can('update', $record) ?? false)
                ->authorize(fn (Officer $record): bool => auth()->user()?->can('update', $record) ?? false)
                ->action(function (Officer $record): void {
                    $actor = auth()->user();
                    abort_unless($actor instanceof User && $actor->can('update', $record), 403);

                    $next = ! $record->is_active;
                    $record->forceFill(['is_active' => $next])->save();

                    Notification::make()
                        ->title($next ? 'Pengurus diaktifkan' : 'Pengurus dinonaktifkan')
                        ->success()
                        ->send();
                }),
        ];
    }

    public static function deleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->visible(fn (Officer $record): bool => auth()->user()?->can('delete', $record) ?? false)
            ->authorize(fn (Officer $record): bool => auth()->user()?->can('delete', $record) ?? false)
            ->after(function (Officer $record): void {
                SafeUpload::deleteIfExists($record->photo_path, 'officers');
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOfficers::route('/'),
            'create' => CreateOfficer::route('/create'),
            'view' => ViewOfficer::route('/{record}'),
            'edit' => EditOfficer::route('/{record}/edit'),
        ];
    }
}

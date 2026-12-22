<?php

namespace App\Filament\Resources\Units;

use App\Enums\UnitType;
use App\Filament\Resources\Units\Pages\CreateUnit;
use App\Filament\Resources\Units\Pages\EditUnit;
use App\Filament\Resources\Units\Pages\ListUnits;
use App\Models\Unit;
use App\Models\User;
use BackedEnum;
use Closure;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use UnitEnum;

class UnitResource extends Resource
{
    protected static ?string $model = Unit::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|UnitEnum|null $navigationGroup = 'Data Master';

    protected static ?string $navigationLabel = 'Unit Organisasi';

    protected static ?string $modelLabel = 'Unit Organisasi';

    protected static ?string $pluralModelLabel = 'Unit Organisasi';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    /**
     * @return Builder<Unit>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<Unit> $query */
        $query = parent::getEloquentQuery()
            ->with('parent')
            ->withCount('users');
        $user = auth()->user();

        if (! $user instanceof User) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->hasCabangScope()) {
            return $query;
        }

        if ($user->isAdminKomisariat() && $user->unit_id !== null) {
            return $query->whereKey($user->unit_id);
        }

        return $query->whereRaw('1 = 0');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas Unit')
                    ->columns(2)
                    ->schema([
                        Select::make('type')
                            ->label('Tipe Unit')
                            ->options(
                                collect(UnitType::cases())
                                    ->mapWithKeys(fn (UnitType $type): array => [$type->value => $type->label()])
                                    ->all(),
                            )
                            ->required()
                            ->live()
                            ->disabled(fn (?Unit $record): bool => $record instanceof Unit
                                && ($record->children()->exists() || $record->users()->exists()))
                            ->dehydrated(fn (?Unit $record): bool => ! ($record instanceof Unit
                                && ($record->children()->exists() || $record->users()->exists())))
                            ->afterStateUpdated(function (mixed $state, Set $set): void {
                                $typeValue = $state instanceof UnitType ? $state->value : $state;

                                if ($typeValue === UnitType::Cabang->value) {
                                    $set('parent_id', null);
                                }
                            }),

                        Select::make('parent_id')
                            ->label('Unit Induk (Cabang)')
                            ->options(fn (?Unit $record): array => Unit::query()
                                ->where('type', UnitType::Cabang)
                                ->when($record instanceof Unit, fn (Builder $query): Builder => $query->whereKeyNot($record->id))
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->visible(function (Get $get, ?Unit $record): bool {
                                $type = $get('type') ?? $record?->type;
                                $typeValue = $type instanceof UnitType ? $type->value : $type;

                                return $typeValue === UnitType::Komisariat->value;
                            })
                            ->required(function (Get $get, ?Unit $record): bool {
                                $type = $get('type') ?? $record?->type;
                                $typeValue = $type instanceof UnitType ? $type->value : $type;

                                return $typeValue === UnitType::Komisariat->value;
                            })
                            ->dehydrateStateUsing(function (mixed $state, Get $get, ?Unit $record): ?int {
                                $type = $get('type') ?? $record?->type;
                                $typeValue = $type instanceof UnitType ? $type->value : $type;

                                if ($typeValue !== UnitType::Komisariat->value) {
                                    return null;
                                }

                                return is_numeric($state) ? (int) $state : null;
                            })
                            ->rule(fn (?Unit $record): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                                if ($value === null || $value === '') {
                                    return;
                                }

                                if (! is_numeric($value)) {
                                    $fail('Unit induk tidak valid.');

                                    return;
                                }

                                $parentId = (int) $value;

                                if ($record instanceof Unit && $parentId === $record->id) {
                                    $fail('Unit tidak boleh menjadi induk bagi dirinya sendiri.');

                                    return;
                                }

                                $isCabang = Unit::query()
                                    ->whereKey($parentId)
                                    ->where('type', UnitType::Cabang)
                                    ->exists();

                                if (! $isCabang) {
                                    $fail('Unit induk harus bertipe Cabang.');
                                }
                            }),

                        TextInput::make('name')
                            ->label('Nama Unit')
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
                            }),

                        TextInput::make('slug')
                            ->label('Slug')
                            ->required()
                            ->maxLength(255)
                            ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                            ->unique(ignoreRecord: true)
                            ->dehydrateStateUsing(fn (?string $state): string => Str::slug($state ?? '')),

                        TextInput::make('code')
                            ->label('Kode Unit')
                            ->maxLength(32)
                            ->unique(ignoreRecord: true),

                        Toggle::make('is_active')
                            ->label('Aktif')
                            ->default(true),

                        Textarea::make('description')
                            ->label('Deskripsi')
                            ->rows(3)
                            ->maxLength(2000)
                            ->columnSpanFull(),
                    ]),

                Section::make('Kontak & Sekretariat')
                    ->columns(2)
                    ->schema([
                        Textarea::make('address')
                            ->label('Alamat Sekretariat')
                            ->rows(2)
                            ->maxLength(1000)
                            ->columnSpanFull(),

                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->maxLength(255),

                        TextInput::make('phone')
                            ->label('Nomor Telepon / WhatsApp')
                            ->tel()
                            ->maxLength(32),

                        TextInput::make('instagram')
                            ->label('Instagram')
                            ->maxLength(100)
                            ->helperText('Isi username tanpa @ atau tautan lengkap.'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->defaultSort('type')
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Unit')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('type')
                    ->label('Tipe')
                    ->badge()
                    ->formatStateUsing(fn (UnitType $state): string => $state->label())
                    ->color(fn (UnitType $state): string => $state === UnitType::Cabang ? 'primary' : 'info')
                    ->sortable(),

                TextColumn::make('parent.name')
                    ->label('Induk')
                    ->placeholder('-'),

                TextColumn::make('code')
                    ->label('Kode')
                    ->searchable()
                    ->placeholder('-'),

                TextColumn::make('users_count')
                    ->label('Akun')
                    ->numeric()
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Tipe Unit')
                    ->options(
                        collect(UnitType::cases())
                            ->mapWithKeys(fn (UnitType $type): array => [$type->value => $type->label()])
                            ->all(),
                    ),

                TernaryFilter::make('is_active')
                    ->label('Status Aktif'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUnits::route('/'),
            'create' => CreateUnit::route('/create'),
            'edit' => EditUnit::route('/{record}/edit'),
        ];
    }
}

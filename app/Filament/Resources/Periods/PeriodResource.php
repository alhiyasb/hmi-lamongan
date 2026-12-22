<?php

namespace App\Filament\Resources\Periods;

use App\Filament\Resources\Periods\Pages\CreatePeriod;
use App\Filament\Resources\Periods\Pages\EditPeriod;
use App\Filament\Resources\Periods\Pages\ListPeriods;
use App\Models\Period;
use App\Models\User;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class PeriodResource extends Resource
{
    protected static ?string $model = Period::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Data Master';

    protected static ?string $navigationLabel = 'Periode';

    protected static ?string $modelLabel = 'Periode';

    protected static ?string $pluralModelLabel = 'Periode';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    /**
     * @return Builder<Period>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<Period> $query */
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if (! $user instanceof User || (! $user->hasCabangScope() && ! $user->isAdminKomisariat())) {
            return $query->whereRaw('1 = 0');
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Periode Kepengurusan')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Periode')
                            ->placeholder('Contoh: 2026-2027')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->columnSpanFull(),

                        DatePicker::make('starts_at')
                            ->label('Tanggal Mulai')
                            ->required(),

                        DatePicker::make('ends_at')
                            ->label('Tanggal Selesai')
                            ->required()
                            ->afterOrEqual('starts_at'),

                        Toggle::make('is_active')
                            ->label('Periode Aktif')
                            ->helperText('Jika diaktifkan, periode aktif lainnya otomatis dinonaktifkan.')
                            ->default(false)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->defaultSort('starts_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label('Periode')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('starts_at')
                    ->label('Mulai')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('ends_at')
                    ->label('Selesai')
                    ->date('d M Y')
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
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
            'index' => ListPeriods::route('/'),
            'create' => CreatePeriod::route('/create'),
            'edit' => EditPeriod::route('/{record}/edit'),
        ];
    }
}

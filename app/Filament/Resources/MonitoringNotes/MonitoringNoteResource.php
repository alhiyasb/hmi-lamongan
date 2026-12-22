<?php

namespace App\Filament\Resources\MonitoringNotes;

use App\Enums\MonitoringSeverity;
use App\Filament\Resources\MonitoringNotes\Pages\CreateMonitoringNote;
use App\Filament\Resources\MonitoringNotes\Pages\EditMonitoringNote;
use App\Filament\Resources\MonitoringNotes\Pages\ListMonitoringNotes;
use App\Filament\Resources\MonitoringNotes\Pages\ViewMonitoringNote;
use App\Models\ActivityReport;
use App\Models\MonitoringNote;
use App\Models\Program;
use App\Models\Unit;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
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
use UnitEnum;

class MonitoringNoteResource extends Resource
{
    protected static ?string $model = MonitoringNote::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEye;

    protected static string|UnitEnum|null $navigationGroup = 'Program & Kegiatan';

    protected static ?string $navigationLabel = 'Catatan Pemantauan';

    protected static ?string $modelLabel = 'Catatan Pemantauan';

    protected static ?string $pluralModelLabel = 'Catatan Pemantauan';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'id';

    /**
     * @return Builder<MonitoringNote>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<MonitoringNote> $query */
        $query = parent::getEloquentQuery()
            ->with(['program', 'activityReport', 'unit', 'author', 'resolver']);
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
                Section::make('Sasaran Pemantauan')
                    ->columns(2)
                    ->schema([
                        Select::make('program_id')
                            ->label('Program Kerja')
                            ->options(fn (): array => Program::query()
                                ->with('unit')
                                ->orderByDesc('created_at')
                                ->get()
                                ->mapWithKeys(function (Program $program): array {
                                    $unit = $program->unit;
                                    $unitName = $unit instanceof Unit ? $unit->name : '-';

                                    return [$program->id => "{$program->title} ({$unitName})"];
                                })
                                ->all())
                            ->searchable()
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (Set $set): mixed => $set('activity_report_id', null))
                            ->rule('exists:programs,id')
                            ->columnSpanFull(),

                        Select::make('activity_report_id')
                            ->label('Laporan Kegiatan (Opsional)')
                            ->options(function (Get $get): array {
                                $programId = $get('program_id');

                                if (! is_numeric($programId)) {
                                    return [];
                                }

                                return ActivityReport::query()
                                    ->where('program_id', (int) $programId)
                                    ->orderByDesc('activity_date')
                                    ->pluck('title', 'id')
                                    ->all();
                            })
                            ->searchable()
                            ->nullable()
                            ->rule('nullable')
                            ->rule('exists:activity_reports,id')
                            ->columnSpanFull(),
                    ]),

                Section::make('Isi Catatan & Tindak Lanjut')
                    ->columns(2)
                    ->schema([
                        Select::make('severity')
                            ->label('Tingkat Kepentingan')
                            ->options(
                                collect(MonitoringSeverity::cases())
                                    ->mapWithKeys(fn (MonitoringSeverity $severity): array => [$severity->value => $severity->label()])
                                    ->all(),
                            )
                            ->default(MonitoringSeverity::Info->value)
                            ->required(),

                        DatePicker::make('due_date')
                            ->label('Tenggat Tindak Lanjut (Opsional)'),

                        Toggle::make('follow_up_required')
                            ->label('Perlu Tindak Lanjut')
                            ->default(false)
                            ->columnSpanFull(),

                        Textarea::make('note')
                            ->label('Catatan Pemantauan')
                            ->required()
                            ->rows(4)
                            ->maxLength(5000)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Catatan Pemantauan')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('program.title')
                            ->label('Program Kerja')
                            ->columnSpan(2),

                        TextEntry::make('severity')
                            ->label('Tingkat Kepentingan')
                            ->badge()
                            ->formatStateUsing(fn (MonitoringSeverity $state): string => $state->label())
                            ->color(fn (MonitoringSeverity $state): string => self::severityColor($state)),

                        TextEntry::make('unit.name')
                            ->label('Unit'),

                        TextEntry::make('activityReport.title')
                            ->label('Laporan Kegiatan')
                            ->placeholder('-')
                            ->columnSpan(2),

                        IconEntry::make('follow_up_required')
                            ->label('Perlu Tindak Lanjut')
                            ->boolean(),

                        TextEntry::make('due_date')
                            ->label('Tenggat Tindak Lanjut')
                            ->date('d M Y')
                            ->placeholder('-'),

                        TextEntry::make('author.name')
                            ->label('Ditulis Oleh')
                            ->placeholder('-'),

                        TextEntry::make('note')
                            ->label('Catatan')
                            ->columnSpanFull(),

                        TextEntry::make('resolver.name')
                            ->label('Diselesaikan Oleh')
                            ->placeholder('-'),

                        TextEntry::make('resolved_at')
                            ->label('Diselesaikan Pada')
                            ->dateTime('d M Y H:i')
                            ->placeholder('Belum selesai'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('program.title')
                    ->label('Program Kerja')
                    ->searchable()
                    ->wrap(),

                TextColumn::make('unit.name')
                    ->label('Unit')
                    ->sortable(),

                TextColumn::make('severity')
                    ->label('Tingkat')
                    ->badge()
                    ->formatStateUsing(fn (MonitoringSeverity $state): string => $state->label())
                    ->color(fn (MonitoringSeverity $state): string => self::severityColor($state))
                    ->sortable(),

                TextColumn::make('note')
                    ->label('Catatan')
                    ->limit(60)
                    ->searchable()
                    ->wrap(),

                IconColumn::make('follow_up_required')
                    ->label('Tindak Lanjut')
                    ->boolean()
                    ->sortable(),

                TextColumn::make('due_date')
                    ->label('Tenggat')
                    ->date('d M Y')
                    ->placeholder('-')
                    ->sortable(),

                TextColumn::make('resolved_at')
                    ->label('Selesai')
                    ->dateTime('d M Y H:i')
                    ->placeholder('Terbuka')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('unit_id')
                    ->label('Unit')
                    ->relationship('unit', 'name')
                    ->visible(fn (): bool => auth()->user()?->hasCabangScope() ?? false),

                SelectFilter::make('severity')
                    ->label('Tingkat')
                    ->options(
                        collect(MonitoringSeverity::cases())
                            ->mapWithKeys(fn (MonitoringSeverity $severity): array => [$severity->value => $severity->label()])
                            ->all(),
                    ),

                TernaryFilter::make('follow_up_required')
                    ->label('Perlu Tindak Lanjut'),

                TernaryFilter::make('resolved')
                    ->label('Status Penyelesaian')
                    ->trueLabel('Sudah Selesai')
                    ->falseLabel('Belum Selesai')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereNotNull('resolved_at'),
                        false: fn (Builder $query): Builder => $query->whereNull('resolved_at'),
                    ),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                ...self::workflowActions(),
            ])
            ->toolbarActions([]);
    }

    /**
     * @return array<int, Action>
     */
    public static function workflowActions(): array
    {
        return [
            Action::make('resolve')
                ->label('Tandai Selesai')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Tandai Catatan Pemantauan Selesai')
                ->visible(function (MonitoringNote $record): bool {
                    $actor = auth()->user();

                    return $actor instanceof User
                        && $actor->can('update', $record)
                        && $record->resolved_at === null;
                })
                ->authorize(fn (MonitoringNote $record): bool => (auth()->user()?->can('update', $record) ?? false)
                    && $record->resolved_at === null)
                ->action(function (MonitoringNote $record): void {
                    $actor = auth()->user();
                    abort_unless(
                        $actor instanceof User
                        && $actor->can('update', $record)
                        && $record->resolved_at === null,
                        403,
                    );

                    $record->forceFill([
                        'resolved_at' => now(),
                        'resolved_by' => $actor->id,
                    ])->save();

                    Notification::make()
                        ->title('Catatan pemantauan ditandai selesai')
                        ->success()
                        ->send();
                }),

            Action::make('reopen')
                ->label('Buka Kembali')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('Buka Kembali Catatan Pemantauan')
                ->visible(function (MonitoringNote $record): bool {
                    $actor = auth()->user();

                    return $actor instanceof User
                        && $actor->can('update', $record)
                        && $record->resolved_at !== null;
                })
                ->authorize(fn (MonitoringNote $record): bool => (auth()->user()?->can('update', $record) ?? false)
                    && $record->resolved_at !== null)
                ->action(function (MonitoringNote $record): void {
                    $actor = auth()->user();
                    abort_unless(
                        $actor instanceof User
                        && $actor->can('update', $record)
                        && $record->resolved_at !== null,
                        403,
                    );

                    $record->forceFill([
                        'resolved_at' => null,
                        'resolved_by' => null,
                    ])->save();

                    Notification::make()
                        ->title('Catatan pemantauan dibuka kembali')
                        ->warning()
                        ->send();
                }),
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMonitoringNotes::route('/'),
            'create' => CreateMonitoringNote::route('/create'),
            'view' => ViewMonitoringNote::route('/{record}'),
            'edit' => EditMonitoringNote::route('/{record}/edit'),
        ];
    }

    public static function severityColor(MonitoringSeverity $severity): string
    {
        return match ($severity) {
            MonitoringSeverity::Info => 'info',
            MonitoringSeverity::Warning => 'warning',
            MonitoringSeverity::Critical => 'danger',
        };
    }
}

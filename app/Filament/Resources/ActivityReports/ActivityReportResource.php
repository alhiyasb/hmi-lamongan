<?php

namespace App\Filament\Resources\ActivityReports;

use App\Enums\ActivityReportStatus;
use App\Enums\UserRole;
use App\Filament\Resources\ActivityReports\Pages\CreateActivityReport;
use App\Filament\Resources\ActivityReports\Pages\EditActivityReport;
use App\Filament\Resources\ActivityReports\Pages\ListActivityReports;
use App\Filament\Resources\ActivityReports\Pages\ViewActivityReport;
use App\Models\ActivityReport;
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
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ActivityReportResource extends Resource
{
    protected static ?string $model = ActivityReport::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Program & Kegiatan';

    protected static ?string $navigationLabel = 'Laporan Kegiatan';

    protected static ?string $modelLabel = 'Laporan Kegiatan';

    protected static ?string $pluralModelLabel = 'Laporan Kegiatan';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'title';

    /**
     * @return Builder<ActivityReport>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<ActivityReport> $query */ $query = parent::getEloquentQuery()
            ->with(['program', 'unit', 'submitter', 'reviewer']);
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
                Section::make('Identitas Laporan Kegiatan')
                    ->columns(2)
                    ->schema([
                        Select::make('program_id')
                            ->label('Program Kerja')
                            ->options(function (?ActivityReport $record): array {
                                $user = auth()->user();

                                if (! $user instanceof User) {
                                    return [];
                                }

                                return Program::query()
                                    ->with('unit')
                                    ->where(function (Builder $query) use ($user, $record): void {
                                        if ($user->isAdminKomisariat() && $user->unit_id !== null) {
                                            $query->where('unit_id', $user->unit_id);
                                        } elseif (! $user->hasRole(UserRole::SuperAdmin, UserRole::AdminCabang)) {
                                            $query->whereRaw('1 = 0');
                                        }

                                        if ($record instanceof ActivityReport) {
                                            $query->orWhere('id', $record->program_id);
                                        }
                                    })
                                    ->orderByDesc('created_at')
                                    ->get()
                                    ->mapWithKeys(function (Program $program): array {
                                        $unit = $program->unit;
                                        $unitName = $unit instanceof Unit ? $unit->name : '-';

                                        return [$program->id => "{$program->title} ({$unitName})"];
                                    })
                                    ->all();
                            })
                            ->searchable()
                            ->required()
                            ->disabled(fn (?ActivityReport $record): bool => $record instanceof ActivityReport && ($record->monitoringNotes()->exists()
                                || $record->attachments()->exists()
                            ))
                            ->dehydrated(fn (?ActivityReport $record): bool => ! ($record instanceof ActivityReport && ($record->monitoringNotes()->exists()
                                || $record->attachments()->exists()
                            )))
                            ->rule('exists:programs,id')
                            ->columnSpanFull(),

                        TextInput::make('title')
                            ->label('Judul Laporan')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),

                        DatePicker::make('activity_date')
                            ->label('Tanggal Kegiatan')
                            ->default(now()->toDateString())
                            ->required(),

                        TextInput::make('location')
                            ->label('Lokasi Pelaksanaan')
                            ->maxLength(255),

                        TextInput::make('participants_count')
                            ->label('Jumlah Peserta')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->default(0)
                            ->required(),

                        TextInput::make('budget_spent')
                            ->label('Biaya Terpakai (Rp)')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->default(0)
                            ->required(),
                    ]),

                Section::make('Ringkasan & Evaluasi')
                    ->schema([
                        Textarea::make('summary')
                            ->label('Ringkasan Pelaksanaan')
                            ->required()
                            ->rows(4)
                            ->maxLength(5000),

                        Textarea::make('outcomes')
                            ->label('Capaian / Output')
                            ->rows(3)
                            ->maxLength(3000),

                        Textarea::make('obstacles')
                            ->label('Kendala & Catatan')
                            ->rows(3)
                            ->maxLength(3000),
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Ringkasan Laporan')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('title')
                            ->label('Judul Laporan')
                            ->columnSpan(2),

                        TextEntry::make('status')
                            ->label('Status')
                            ->badge()
                            ->formatStateUsing(fn (ActivityReportStatus $state): string => $state->label())
                            ->color(fn (ActivityReportStatus $state): string => self::statusColor($state)),

                        TextEntry::make('program.title')
                            ->label('Program Kerja')
                            ->columnSpan(2),

                        TextEntry::make('unit.name')
                            ->label('Unit Pelaksana'),

                        TextEntry::make('activity_date')
                            ->label('Tanggal Kegiatan')
                            ->date('d M Y'),

                        TextEntry::make('location')
                            ->label('Lokasi')
                            ->placeholder('-'),

                        TextEntry::make('participants_count')
                            ->label('Jumlah Peserta')
                            ->numeric(),

                        TextEntry::make('budget_spent')
                            ->label('Biaya Terpakai')
                            ->formatStateUsing(fn (mixed $state): string => self::formatRupiah($state)),

                        TextEntry::make('submitter.name')
                            ->label('Disusun / Diajukan Oleh')
                            ->placeholder('-'),

                        TextEntry::make('submitted_at')
                            ->label('Diajukan Pada')
                            ->dateTime('d M Y H:i')
                            ->placeholder('-'),

                        TextEntry::make('summary')
                            ->label('Ringkasan Pelaksanaan')
                            ->columnSpanFull(),

                        TextEntry::make('outcomes')
                            ->label('Capaian / Output')
                            ->placeholder('-')
                            ->columnSpanFull(),

                        TextEntry::make('obstacles')
                            ->label('Kendala & Catatan')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ]),

                Section::make('Hasil Peninjauan Cabang')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('reviewer.name')
                            ->label('Ditinjau Oleh')
                            ->placeholder('-'),

                        TextEntry::make('reviewed_at')
                            ->label('Ditinjau Pada')
                            ->dateTime('d M Y H:i')
                            ->placeholder('-'),

                        TextEntry::make('review_note')
                            ->label('Catatan Peninjauan')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->defaultSort('activity_date', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label('Judul Laporan')
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('program.title')
                    ->label('Program Kerja')
                    ->searchable()
                    ->wrap(),

                TextColumn::make('unit.name')
                    ->label('Unit')
                    ->sortable(),

                TextColumn::make('activity_date')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('participants_count')
                    ->label('Peserta')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('budget_spent')
                    ->label('Biaya')
                    ->formatStateUsing(fn (mixed $state): string => self::formatRupiah($state))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (ActivityReportStatus $state): string => $state->label())
                    ->color(fn (ActivityReportStatus $state): string => self::statusColor($state))
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('unit_id')
                    ->label('Unit')
                    ->relationship('unit', 'name')
                    ->visible(fn (): bool => auth()->user()?->hasCabangScope() ?? false),

                SelectFilter::make('program_id')
                    ->label('Program Kerja')
                    ->options(function (): array {
                        $user = auth()->user();

                        if (! $user instanceof User) {
                            return [];
                        }

                        return Program::query()
                            ->when(
                                ! $user->hasCabangScope(),
                                fn (Builder $query): Builder => $user->isAdminKomisariat() && $user->unit_id !== null
                                    ? $query->where('unit_id', $user->unit_id)
                                    : $query->whereRaw('1 = 0'),
                            )
                            ->orderBy('title')
                            ->pluck('title', 'id')
                            ->all();
                    }),

                SelectFilter::make('status')
                    ->label('Status')
                    ->options(
                        collect(ActivityReportStatus::cases())
                            ->mapWithKeys(fn (ActivityReportStatus $status): array => [$status->value => $status->label()])
                            ->all(),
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
            Action::make('submit')
                ->label('Ajukan')
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('Ajukan Laporan Kegiatan')
                ->modalDescription('Laporan ini akan dikirim ke pengurus cabang untuk ditinjau.')
                ->visible(function (ActivityReport $record): bool {
                    $actor = auth()->user();

                    return $actor instanceof User
                        && $actor->can('submit', $record)
                        && in_array($record->status, [ActivityReportStatus::Draft, ActivityReportStatus::RevisionRequested], true);
                })
                ->authorize(fn (ActivityReport $record): bool => (auth()->user()?->can('submit', $record) ?? false)
                    && in_array($record->status, [ActivityReportStatus::Draft, ActivityReportStatus::RevisionRequested], true))
                ->action(function (ActivityReport $record): void {
                    $actor = auth()->user();
                    abort_unless(
                        $actor instanceof User
                        && $actor->can('submit', $record)
                        && in_array($record->status, [ActivityReportStatus::Draft, ActivityReportStatus::RevisionRequested], true),
                        403,
                    );

                    $record->forceFill([
                        'status' => ActivityReportStatus::Submitted,
                        'submitted_by' => $actor->id,
                        'submitted_at' => now(),
                    ])->save();

                    Notification::make()
                        ->title('Laporan berhasil diajukan')
                        ->success()
                        ->send();
                }),

            Action::make('approve')
                ->label('Setujui')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->color('success')
                ->schema([
                    Textarea::make('review_note')
                        ->label('Catatan Persetujuan (Opsional)')
                        ->rows(3)
                        ->maxLength(2000),
                ])
                ->visible(function (ActivityReport $record): bool {
                    $actor = auth()->user();

                    return $actor instanceof User
                        && $actor->can('review', $record)
                        && in_array($record->status, [ActivityReportStatus::Submitted, ActivityReportStatus::RevisionRequested], true);
                })
                ->authorize(fn (ActivityReport $record): bool => (auth()->user()?->can('review', $record) ?? false)
                    && in_array($record->status, [ActivityReportStatus::Submitted, ActivityReportStatus::RevisionRequested], true))
                ->action(function (ActivityReport $record, array $data): void {
                    $actor = auth()->user();
                    abort_unless(
                        $actor instanceof User
                        && $actor->can('review', $record)
                        && in_array($record->status, [ActivityReportStatus::Submitted, ActivityReportStatus::RevisionRequested], true),
                        403,
                    );

                    $note = $data['review_note'] ?? null;

                    $record->forceFill([
                        'status' => ActivityReportStatus::Approved,
                        'reviewed_by' => $actor->id,
                        'reviewed_at' => now(),
                        'review_note' => is_string($note) && trim($note) !== '' ? trim($note) : null,
                    ])->save();

                    Notification::make()
                        ->title('Laporan berhasil disetujui')
                        ->success()
                        ->send();
                }),

            Action::make('request_revision')
                ->label('Minta Revisi')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('danger')
                ->schema([
                    Textarea::make('review_note')
                        ->label('Catatan Revisi')
                        ->required()
                        ->rows(3)
                        ->maxLength(2000),
                ])
                ->visible(function (ActivityReport $record): bool {
                    $actor = auth()->user();

                    return $actor instanceof User
                        && $actor->can('review', $record)
                        && in_array($record->status, [ActivityReportStatus::Submitted, ActivityReportStatus::Approved], true);
                })
                ->authorize(fn (ActivityReport $record): bool => (auth()->user()?->can('review', $record) ?? false)
                    && in_array($record->status, [ActivityReportStatus::Submitted, ActivityReportStatus::Approved], true))
                ->action(function (ActivityReport $record, array $data): void {
                    $actor = auth()->user();
                    abort_unless(
                        $actor instanceof User
                        && $actor->can('review', $record)
                        && in_array($record->status, [ActivityReportStatus::Submitted, ActivityReportStatus::Approved], true),
                        403,
                    );

                    $note = $data['review_note'] ?? '';

                    $record->forceFill([
                        'status' => ActivityReportStatus::RevisionRequested,
                        'reviewed_by' => $actor->id,
                        'reviewed_at' => now(),
                        'review_note' => is_string($note) ? trim($note) : null,
                    ])->save();

                    Notification::make()
                        ->title('Permintaan revisi laporan dikirim')
                        ->warning()
                        ->send();
                }),
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListActivityReports::route('/'),
            'create' => CreateActivityReport::route('/create'),
            'view' => ViewActivityReport::route('/{record}'),
            'edit' => EditActivityReport::route('/{record}/edit'),
        ];
    }

    public static function statusColor(ActivityReportStatus $status): string
    {
        return match ($status) {
            ActivityReportStatus::Draft => 'gray',
            ActivityReportStatus::Submitted => 'warning',
            ActivityReportStatus::Approved => 'success',
            ActivityReportStatus::RevisionRequested => 'danger',
        };
    }

    public static function formatRupiah(mixed $amount): string
    {
        return 'Rp '.number_format(is_numeric($amount) ? (int) $amount : 0, 0, ',', '.');
    }
}

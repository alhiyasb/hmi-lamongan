<?php

namespace App\Filament\Resources\Programs;

use App\Enums\ProgramStatus;
use App\Filament\Resources\Programs\Pages\CreateProgram;
use App\Filament\Resources\Programs\Pages\EditProgram;
use App\Filament\Resources\Programs\Pages\ListPrograms;
use App\Filament\Resources\Programs\Pages\ViewProgram;
use App\Filament\Resources\Programs\RelationManagers\StagesRelationManager;
use App\Models\Division;
use App\Models\Period;
use App\Models\Program;
use App\Models\Unit;
use App\Models\User;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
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
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use UnitEnum;

class ProgramResource extends Resource
{
    protected static ?string $model = Program::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Program & Kegiatan';

    protected static ?string $navigationLabel = 'Program Kerja';

    protected static ?string $modelLabel = 'Program Kerja';

    protected static ?string $pluralModelLabel = 'Program Kerja';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'title';

    /**
     * @return Builder<Program>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<Program> $query */
        $query = parent::getEloquentQuery()
            ->with(['unit', 'period', 'division', 'creator', 'approver'])
            ->withCount('stages');
        $user = auth()->user();

        if (! $user instanceof User) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->hasCabangScope()) {
            return $query;
        }

        if (($user->isAdminKomisariat() || $user->isPengurus()) && $user->unit_id !== null) {
            return $query->where('unit_id', $user->unit_id);
        }

        return $query->whereRaw('1 = 0');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas Program Kerja')
                    ->columns(2)
                    ->schema([
                        Select::make('unit_id')
                            ->label('Unit Pelaksana')
                            ->options(function (?Program $record): array {
                                $user = auth()->user();

                                if (! $user instanceof User) {
                                    return [];
                                }

                                if (($user->isAdminKomisariat() || $user->isPengurus()) && $user->unit_id !== null) {
                                    return Unit::query()
                                        ->whereKey($user->unit_id)
                                        ->pluck('name', 'id')
                                        ->all();
                                }

                                return Unit::query()
                                    ->where(function (Builder $query) use ($record): void {
                                        $query->where('is_active', true);

                                        if ($record instanceof Program) {
                                            $query->orWhere('id', $record->unit_id);
                                        }
                                    })
                                    ->orderBy('type')
                                    ->orderBy('name')
                                    ->pluck('name', 'id')
                                    ->all();
                            })
                            ->default(function (): ?int {
                                $user = auth()->user();

                                return $user instanceof User ? $user->unit_id : null;
                            })
                            ->searchable()
                            ->required()
                            ->disabled(function (?Program $record): bool {
                                $user = auth()->user();

                                if (! $user instanceof User || $user->isAdminKomisariat() || $user->isPengurus()) {
                                    return true;
                                }

                                return $record instanceof Program && (
                                    $record->activityReports()->exists()
                                    || $record->monitoringNotes()->exists()
                                    || $record->attachments()->exists()
                                );
                            })
                            ->dehydrated(true)
                            ->rule('exists:units,id'),

                        Select::make('period_id')
                            ->label('Periode')
                            ->options(fn (?Program $record): array => Period::query()
                                ->where(function (Builder $query) use ($record): void {
                                    $query->where('is_active', true);

                                    if ($record instanceof Program) {
                                        $query->orWhere('id', $record->period_id);
                                    }
                                })
                                ->orderByDesc('is_active')
                                ->orderByDesc('starts_at')
                                ->pluck('name', 'id')
                                ->all())
                            ->default(fn (): ?int => Period::query()->where('is_active', true)->value('id'))
                            ->searchable()
                            ->required()
                            ->rule('exists:periods,id'),

                        Select::make('division_id')
                            ->label('Bidang')
                            ->options(fn (?Program $record): array => Division::query()
                                ->where(function (Builder $query) use ($record): void {
                                    $query->where('is_active', true);

                                    if ($record instanceof Program && $record->division_id !== null) {
                                        $query->orWhere('id', $record->division_id);
                                    }
                                })
                                ->orderBy('sort_order')
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->nullable()
                            ->rule('nullable')
                            ->rule('exists:divisions,id'),

                        TextInput::make('code')
                            ->label('Kode Program')
                            ->maxLength(40)
                            ->unique(ignoreRecord: true)
                            ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? trim($state) : null),

                        TextInput::make('title')
                            ->label('Judul Program Kerja')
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

                        TextInput::make('location')
                            ->label('Lokasi')
                            ->maxLength(255),

                        Textarea::make('target_participants')
                            ->label('Sasaran Peserta')
                            ->rows(2)
                            ->maxLength(1000)
                            ->columnSpanFull(),

                        Textarea::make('description')
                            ->label('Deskripsi Program')
                            ->rows(6)
                            ->maxLength(5000)
                            ->helperText('Tips: Isi Judul Program Kerja dulu, lalu klik "Buat Draf dengan AI" di pojok kanan atas kolom ini.')
                            ->hintAction(
                                Action::make('generate_description_ai')
                                    ->label('Buat Draf dengan AI')
                                    ->icon(Heroicon::OutlinedSparkles)
                                    ->color('success')
                                    ->action(function (Get $get, Set $set): void {
                                        $title = trim((string) ($get('title') ?? ''));

                                        if ($title === '') {
                                            Notification::make()
                                                ->title('Isi Judul Program Kerja terlebih dahulu')
                                                ->warning()
                                                ->send();

                                            return;
                                        }

                                        $apiKey = env('GEMINI_API_KEY');

                                        if (blank($apiKey)) {
                                            Notification::make()
                                                ->title('GEMINI_API_KEY belum diatur di file .env')
                                                ->danger()
                                                ->send();

                                            return;
                                        }

                                        $target = trim((string) ($get('target_participants') ?? ''));
                                        $location = trim((string) ($get('location') ?? ''));

                                        $prompt = "Buatkan draf deskripsi program kerja untuk organisasi mahasiswa HMI (Himpunan Mahasiswa Islam) dengan bahasa Indonesia formal, rapi, dan ringkas (maksimal 3 bagian singkat: Gambaran Umum, Tujuan, dan Indikator Keberhasilan tanpa menggunakan tanda bintang markdown ** atau #).\n"
                                            . "Judul Program: {$title}\n"
                                            . ($target !== '' ? "Sasaran Peserta: {$target}\n" : '')
                                            . ($location !== '' ? "Lokasi: {$location}\n" : '');

                                        try {
                                            $response = Http::timeout(25)
                                                ->retry(2, 1000, throw: false)
                                                ->post(
                                                    "https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent?key={$apiKey}",
                                                    [
                                                        'contents' => [
                                                            [
                                                                'parts' => [
                                                                    ['text' => $prompt],
                                                                ],
                                                            ],
                                                        ],
                                                        'generationConfig' => [
                                                            'maxOutputTokens' => 1024,
                                                            'temperature' => 0.7,
                                                        ],
                                                    ]
                                                );

                                            if (! $response->successful()) {
                                                $errorMessage = data_get($response->json(), 'error.message', $response->body());

                                                Notification::make()
                                                    ->title('Gagal menghubungi layanan AI (' . $response->status() . ')')
                                                    ->body($errorMessage)
                                                    ->danger()
                                                    ->persistent()
                                                    ->send();

                                                return;
                                            }

                                            $generated = data_get($response->json(), 'candidates.0.content.parts.0.text');

                                            if (! is_string($generated) || trim($generated) === '') {
                                                Notification::make()
                                                    ->title('AI tidak mengembalikan teks')
                                                    ->warning()
                                                    ->send();

                                                return;
                                            }

                                            $set('description', trim($generated));

                                            Notification::make()
                                                ->title('Draf deskripsi berhasil dibuat dengan AI')
                                                ->body('Silakan periksa dan sesuaikan bila perlu sebelum menyimpan.')
                                                ->success()
                                                ->send();
                                        } catch (\Throwable $e) {
                                            Notification::make()
                                                ->title('Terjadi kesalahan saat memanggil AI')
                                                ->body($e->getMessage())
                                                ->danger()
                                                ->send();
                                        }
                                    })
                            )
                            ->columnSpanFull(),
                    ]),

                Section::make('Jadwal, Progres, & Anggaran')
                    ->columns(2)
                    ->schema([
                        DatePicker::make('planned_start_at')
                            ->label('Rencana Mulai'),

                        DatePicker::make('planned_end_at')
                            ->label('Rencana Selesai')
                            ->rule(fn (Get $get): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                                $start = $get('planned_start_at');

                                if (! is_string($start) || $start === '' || ! is_string($value) || $value === '') {
                                    return;
                                }

                                if (Carbon::parse($value)->lt(Carbon::parse($start))) {
                                    $fail('Tanggal rencana selesai tidak boleh sebelum tanggal mulai.');
                                }
                            }),

                        TextInput::make('progress_percent')
                            ->label('Progres (%)')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->maxValue(100)
                            ->default(0)
                            ->required(),

                        TextInput::make('budget_amount')
                            ->label('Anggaran Rencana (Rp)')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->default(0)
                            ->required(),

                        TextInput::make('realized_budget_amount')
                            ->label('Realisasi Anggaran (Rp)')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->default(0)
                            ->required(),
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Ringkasan Program Kerja')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('title')
                            ->label('Judul')
                            ->columnSpan(2),

                        TextEntry::make('status')
                            ->label('Status')
                            ->badge()
                            ->formatStateUsing(fn (ProgramStatus $state): string => $state->label())
                            ->color(fn (ProgramStatus $state): string => self::statusColor($state)),

                        TextEntry::make('unit.name')
                            ->label('Unit Pelaksana'),

                        TextEntry::make('period.name')
                            ->label('Periode'),

                        TextEntry::make('division.name')
                            ->label('Bidang')
                            ->placeholder('-'),

                        TextEntry::make('code')
                            ->label('Kode Program')
                            ->placeholder('-'),

                        TextEntry::make('progress_percent')
                            ->label('Progres')
                            ->formatStateUsing(fn (mixed $state): string => (is_numeric($state) ? (int) $state : 0).'%'),

                        IconEntry::make('is_public')
                            ->label('Tampil di Publik')
                            ->boolean(),

                        TextEntry::make('location')
                            ->label('Lokasi')
                            ->placeholder('-'),

                        TextEntry::make('planned_start_at')
                            ->label('Rencana Mulai')
                            ->date('d M Y')
                            ->placeholder('-'),

                        TextEntry::make('planned_end_at')
                            ->label('Rencana Selesai')
                            ->date('d M Y')
                            ->placeholder('-'),

                        TextEntry::make('target_participants')
                            ->label('Sasaran Peserta')
                            ->placeholder('-')
                            ->columnSpanFull(),

                        TextEntry::make('description')
                            ->label('Deskripsi')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ]),

                Section::make('Anggaran & Persetujuan')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('budget_amount')
                            ->label('Anggaran Rencana')
                            ->formatStateUsing(fn (mixed $state): string => self::formatRupiah($state)),

                        TextEntry::make('realized_budget_amount')
                            ->label('Realisasi Anggaran')
                            ->formatStateUsing(fn (mixed $state): string => self::formatRupiah($state)),

                        TextEntry::make('creator.name')
                            ->label('Dibuat Oleh')
                            ->placeholder('-'),

                        TextEntry::make('submitted_at')
                            ->label('Diajukan Pada')
                            ->dateTime('d M Y H:i')
                            ->placeholder('-'),

                        TextEntry::make('approver.name')
                            ->label('Ditinjau Oleh')
                            ->placeholder('-'),

                        TextEntry::make('approved_at')
                            ->label('Disetujui Pada')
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
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label('Program Kerja')
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('unit.name')
                    ->label('Unit')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('period.name')
                    ->label('Periode')
                    ->sortable(),

                TextColumn::make('division.name')
                    ->label('Bidang')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (ProgramStatus $state): string => $state->label())
                    ->color(fn (ProgramStatus $state): string => self::statusColor($state))
                    ->sortable(),

                TextColumn::make('progress_percent')
                    ->label('Progres')
                    ->formatStateUsing(fn (mixed $state): string => (is_numeric($state) ? (int) $state : 0).'%')
                    ->sortable(),

                TextColumn::make('planned_end_at')
                    ->label('Deadline')
                    ->date('d M Y')
                    ->placeholder('-')
                    ->badge()
                    ->color(fn (Program $record): string => $record->isOverdue() ? 'danger' : 'gray')
                    ->formatStateUsing(fn (Program $record, $state): string => $state && $record->planned_end_at
                        ? $record->planned_end_at->format('d M Y').($record->isOverdue() ? ' (Terlambat)' : '')
                        : '-')
                    ->sortable(),

                TextColumn::make('stages_count')
                    ->label('Tahapan')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('budget_amount')
                    ->label('Anggaran')
                    ->formatStateUsing(fn (mixed $state): string => self::formatRupiah($state))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                IconColumn::make('is_public')
                    ->label('Publik')
                    ->boolean()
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

                SelectFilter::make('division_id')
                    ->label('Bidang')
                    ->relationship('division', 'name'),

                SelectFilter::make('status')
                    ->label('Status')
                    ->options(
                        collect(ProgramStatus::cases())
                            ->mapWithKeys(fn (ProgramStatus $status): array => [$status->value => $status->label()])
                            ->all(),
                    ),

                TernaryFilter::make('is_public')
                    ->label('Tampil di Publik'),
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
                ->modalHeading('Ajukan Program Kerja')
                ->modalDescription('Program ini akan diajukan untuk ditinjau.')
                ->visible(function (Program $record): bool {
                    $actor = auth()->user();

                    return $actor instanceof User
                        && $actor->can('submit', $record)
                        && in_array($record->status, [ProgramStatus::Draft, ProgramStatus::RevisionRequested], true);
                })
                ->authorize(fn (Program $record): bool => (auth()->user()?->can('submit', $record) ?? false)
                    && in_array($record->status, [ProgramStatus::Draft, ProgramStatus::RevisionRequested], true))
                ->action(function (Program $record): void {
                    $actor = auth()->user();
                    abort_unless(
                        $actor instanceof User
                        && $actor->can('submit', $record)
                        && in_array($record->status, [ProgramStatus::Draft, ProgramStatus::RevisionRequested], true),
                        403,
                    );

                    $record->forceFill([
                        'status' => ProgramStatus::Submitted,
                        'submitted_at' => now(),
                    ])->save();

                    Notification::make()
                        ->title('Program berhasil diajukan')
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
                ->visible(function (Program $record): bool {
                    $actor = auth()->user();

                    return $actor instanceof User
                        && $actor->can('review', $record)
                        && in_array($record->status, [ProgramStatus::Submitted, ProgramStatus::RevisionRequested], true);
                })
                ->authorize(fn (Program $record): bool => (auth()->user()?->can('review', $record) ?? false)
                    && in_array($record->status, [ProgramStatus::Submitted, ProgramStatus::RevisionRequested], true))
                ->action(function (Program $record, array $data): void {
                    $actor = auth()->user();
                    abort_unless(
                        $actor instanceof User
                        && $actor->can('review', $record)
                        && in_array($record->status, [ProgramStatus::Submitted, ProgramStatus::RevisionRequested], true),
                        403,
                    );

                    $note = $data['review_note'] ?? null;

                    $record->forceFill([
                        'status' => ProgramStatus::Approved,
                        'approved_by' => $actor->id,
                        'approved_at' => now(),
                        'review_note' => is_string($note) && trim($note) !== '' ? trim($note) : null,
                    ])->save();

                    Notification::make()
                        ->title('Program berhasil disetujui')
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
                ->visible(function (Program $record): bool {
                    $actor = auth()->user();

                    return $actor instanceof User
                        && $actor->can('review', $record)
                        && in_array($record->status, [ProgramStatus::Submitted, ProgramStatus::Approved], true);
                })
                ->authorize(fn (Program $record): bool => (auth()->user()?->can('review', $record) ?? false)
                    && in_array($record->status, [ProgramStatus::Submitted, ProgramStatus::Approved], true))
                ->action(function (Program $record, array $data): void {
                    $actor = auth()->user();
                    abort_unless(
                        $actor instanceof User
                        && $actor->can('review', $record)
                        && in_array($record->status, [ProgramStatus::Submitted, ProgramStatus::Approved], true),
                        403,
                    );

                    $note = $data['review_note'] ?? '';

                    $record->forceFill([
                        'status' => ProgramStatus::RevisionRequested,
                        'approved_by' => $actor->id,
                        'approved_at' => null,
                        'is_public' => false,
                        'review_note' => is_string($note) ? trim($note) : null,
                    ])->save();

                    Notification::make()
                        ->title('Permintaan revisi dikirim')
                        ->warning()
                        ->send();
                }),

            Action::make('start')
                ->label('Mulai')
                ->icon(Heroicon::OutlinedPlay)
                ->color('info')
                ->requiresConfirmation()
                ->modalHeading('Mulai Pelaksanaan Program')
                ->visible(function (Program $record): bool {
                    $actor = auth()->user();

                    return $actor instanceof User
                        && $actor->can('update', $record)
                        && $record->status === ProgramStatus::Approved;
                })
                ->authorize(fn (Program $record): bool => (auth()->user()?->can('update', $record) ?? false)
                    && $record->status === ProgramStatus::Approved)
                ->action(function (Program $record): void {
                    $actor = auth()->user();
                    abort_unless(
                        $actor instanceof User
                        && $actor->can('update', $record)
                        && $record->status === ProgramStatus::Approved,
                        403,
                    );

                    $record->forceFill([
                        'status' => ProgramStatus::InProgress,
                    ])->save();

                    Notification::make()
                        ->title('Program ditandai berjalan')
                        ->success()
                        ->send();
                }),

            Action::make('complete')
                ->label('Selesai')
                ->icon(Heroicon::OutlinedFlag)
                ->color('primary')
                ->requiresConfirmation()
                ->modalHeading('Tandai Program Selesai')
                ->modalDescription('Status berubah menjadi Selesai dan progres otomatis diatur ke 100%.')
                ->visible(function (Program $record): bool {
                    $actor = auth()->user();

                    return $actor instanceof User
                        && $actor->can('update', $record)
                        && in_array($record->status, [ProgramStatus::Approved, ProgramStatus::InProgress], true);
                })
                ->authorize(fn (Program $record): bool => (auth()->user()?->can('update', $record) ?? false)
                    && in_array($record->status, [ProgramStatus::Approved, ProgramStatus::InProgress], true))
                ->action(function (Program $record): void {
                    $actor = auth()->user();
                    abort_unless(
                        $actor instanceof User
                        && $actor->can('update', $record)
                        && in_array($record->status, [ProgramStatus::Approved, ProgramStatus::InProgress], true),
                        403,
                    );

                    $record->forceFill([
                        'status' => ProgramStatus::Completed,
                        'progress_percent' => 100,
                    ])->save();

                    Notification::make()
                        ->title('Program ditandai selesai')
                        ->success()
                        ->send();
                }),

            Action::make('cancel')
                ->label('Batalkan')
                ->icon(Heroicon::OutlinedXCircle)
                ->color('gray')
                ->schema([
                    Textarea::make('review_note')
                        ->label('Alasan Pembatalan')
                        ->required()
                        ->rows(3)
                        ->maxLength(2000),
                ])
                ->visible(function (Program $record): bool {
                    $actor = auth()->user();

                    return $actor instanceof User
                        && $actor->can('review', $record)
                        && ! in_array($record->status, [ProgramStatus::Completed, ProgramStatus::Cancelled], true);
                })
                ->authorize(fn (Program $record): bool => (auth()->user()?->can('review', $record) ?? false)
                    && ! in_array($record->status, [ProgramStatus::Completed, ProgramStatus::Cancelled], true))
                ->action(function (Program $record, array $data): void {
                    $actor = auth()->user();
                    abort_unless(
                        $actor instanceof User
                        && $actor->can('review', $record)
                        && ! in_array($record->status, [ProgramStatus::Completed, ProgramStatus::Cancelled], true),
                        403,
                    );

                    $note = $data['review_note'] ?? '';

                    $record->forceFill([
                        'status' => ProgramStatus::Cancelled,
                        'is_public' => false,
                        'review_note' => is_string($note) ? trim($note) : null,
                    ])->save();

                    Notification::make()
                        ->title('Program dibatalkan')
                        ->warning()
                        ->send();
                }),

            Action::make('toggle_public')
                ->label(fn (Program $record): string => $record->is_public ? 'Sembunyikan dari Publik' : 'Tampilkan ke Publik')
                ->icon(fn (Program $record): BackedEnum => $record->is_public ? Heroicon::OutlinedEyeSlash : Heroicon::OutlinedGlobeAlt)
                ->color(fn (Program $record): string => $record->is_public ? 'gray' : 'success')
                ->requiresConfirmation()
                ->visible(function (Program $record): bool {
                    $actor = auth()->user();

                    if (! $actor instanceof User || ! $actor->can('review', $record)) {
                        return false;
                    }

                    return $record->is_public || in_array($record->status, [
                        ProgramStatus::Approved,
                        ProgramStatus::InProgress,
                        ProgramStatus::Completed,
                    ], true);
                })
                ->authorize(function (Program $record): bool {
                    $actor = auth()->user();

                    if (! $actor instanceof User || ! $actor->can('review', $record)) {
                        return false;
                    }

                    return $record->is_public || in_array($record->status, [
                        ProgramStatus::Approved,
                        ProgramStatus::InProgress,
                        ProgramStatus::Completed,
                    ], true);
                })
                ->action(function (Program $record): void {
                    $actor = auth()->user();
                    abort_unless($actor instanceof User && $actor->can('review', $record), 403);

                    $nextPublic = ! $record->is_public;

                    if ($nextPublic && ! in_array($record->status, [
                        ProgramStatus::Approved,
                        ProgramStatus::InProgress,
                        ProgramStatus::Completed,
                    ], true)) {
                        abort(403);
                    }

                    $record->forceFill([
                        'is_public' => $nextPublic,
                    ])->save();

                    Notification::make()
                        ->title($nextPublic ? 'Program kini tampil di publik' : 'Program disembunyikan dari publik')
                        ->success()
                        ->send();
                }),
        ];
    }

    public static function getRelations(): array
    {
        return [
            StagesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPrograms::route('/'),
            'create' => CreateProgram::route('/create'),
            'view' => ViewProgram::route('/{record}'),
            'edit' => EditProgram::route('/{record}/edit'),
        ];
    }

    public static function statusColor(ProgramStatus $status): string
    {
        return match ($status) {
            ProgramStatus::Draft => 'gray',
            ProgramStatus::Submitted => 'warning',
            ProgramStatus::Approved => 'success',
            ProgramStatus::RevisionRequested => 'danger',
            ProgramStatus::InProgress => 'info',
            ProgramStatus::Completed => 'primary',
            ProgramStatus::Cancelled => 'gray',
        };
    }

    public static function formatRupiah(mixed $amount): string
    {
        return 'Rp '.number_format(is_numeric($amount) ? (int) $amount : 0, 0, ',', '.');
    }
}
<?php

namespace App\Filament\Resources\Attachments;

use App\Enums\AttachmentCategory;
use App\Enums\AttachmentVisibility;
use App\Enums\UserRole;
use App\Filament\Resources\Attachments\Pages\CreateAttachment;
use App\Filament\Resources\Attachments\Pages\EditAttachment;
use App\Filament\Resources\Attachments\Pages\ListAttachments;
use App\Filament\Resources\Attachments\Pages\ViewAttachment;
use App\Models\ActivityReport;
use App\Models\Attachment;
use App\Models\Program;
use App\Models\Unit;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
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
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class AttachmentResource extends Resource
{
    protected static ?string $model = Attachment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaperClip;

    protected static string|UnitEnum|null $navigationGroup = 'Program & Kegiatan';

    protected static ?string $navigationLabel = 'Lampiran';

    protected static ?string $modelLabel = 'Lampiran';

    protected static ?string $pluralModelLabel = 'Lampiran';

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'original_name';

    /**
     * Allowlist MIME type -> ekstensi aman (tanpa SVG/HTML/PHP/skrip).
     *
     * @var array<string, string>
     */
    public const ALLOWED_MIME_EXTENSIONS = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.ms-excel' => 'xls',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        'text/plain' => 'txt',
    ];

    /**
     * @return Builder<Attachment>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<Attachment> $query */
        $query = parent::getEloquentQuery()
            ->with(['unit', 'uploader', 'attachable']);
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
                Section::make('Tujuan Lampiran')
                    ->columns(2)
                    ->schema([
                        Select::make('attachable_type')
                            ->label('Jenis Dokumen Terkait')
                            ->options([
                                Program::class => 'Program Kerja',
                                ActivityReport::class => 'Laporan Kegiatan',
                            ])
                            ->default(Program::class)
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (Set $set): mixed => $set('attachable_id', null))
                            ->disabledOn('edit')
                            ->dehydrated(fn (string $operation): bool => $operation === 'create'),

                        Select::make('attachable_id')
                            ->label('Program / Laporan Terkait')
                            ->options(function (Get $get, ?Attachment $record): array {
                                $user = auth()->user();

                                if (! $user instanceof User) {
                                    return [];
                                }

                                $type = $record instanceof Attachment ? $record->attachable_type : $get('attachable_type');

                                if ($type === Program::class) {
                                    return Program::query()
                                        ->with('unit')
                                        ->where(function (Builder $query) use ($user, $record): void {
                                            if ($user->isAdminKomisariat() && $user->unit_id !== null) {
                                                $query->where('unit_id', $user->unit_id);
                                            } elseif (! $user->hasRole(UserRole::SuperAdmin, UserRole::AdminCabang)) {
                                                $query->whereRaw('1 = 0');
                                            }

                                            if ($record instanceof Attachment && $record->attachable_type === Program::class) {
                                                $query->orWhere('id', $record->attachable_id);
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
                                }

                                if ($type === ActivityReport::class) {
                                    return ActivityReport::query()
                                        ->with('unit')
                                        ->where(function (Builder $query) use ($user, $record): void {
                                            if ($user->isAdminKomisariat() && $user->unit_id !== null) {
                                                $query->where('unit_id', $user->unit_id);
                                            } elseif (! $user->hasRole(UserRole::SuperAdmin, UserRole::AdminCabang)) {
                                                $query->whereRaw('1 = 0');
                                            }

                                            if ($record instanceof Attachment && $record->attachable_type === ActivityReport::class) {
                                                $query->orWhere('id', $record->attachable_id);
                                            }
                                        })
                                        ->orderByDesc('activity_date')
                                        ->get()
                                        ->mapWithKeys(function (ActivityReport $report): array {
                                            $unit = $report->unit;
                                            $unitName = $unit instanceof Unit ? $unit->name : '-';

                                            return [$report->id => "{$report->title} ({$unitName})"];
                                        })
                                        ->all();
                                }

                                return [];
                            })
                            ->searchable()
                            ->required()
                            ->disabledOn('edit')
                            ->dehydrated(fn (string $operation): bool => $operation === 'create'),
                    ]),

                Section::make('Detail & Berkas')
                    ->columns(2)
                    ->schema([
                        Select::make('category')
                            ->label('Kategori')
                            ->options(
                                collect(AttachmentCategory::cases())
                                    ->mapWithKeys(fn (AttachmentCategory $category): array => [$category->value => $category->label()])
                                    ->all(),
                            )
                            ->default(AttachmentCategory::Document->value)
                            ->required(),

                        TextInput::make('original_name')
                            ->label('Nama Tampilan Berkas (Opsional saat unggah)')
                            ->maxLength(255)
                            ->required(fn (string $operation): bool => $operation === 'edit'),

                        FileUpload::make('uploaded_file')
                            ->label('Berkas Lampiran (Maks. 10 MB)')
                            ->disk('local')
                            ->directory('attachments')
                            ->visibility('private')
                            ->storeFiles(false)
                            ->acceptedFileTypes(array_keys(self::ALLOWED_MIME_EXTENSIONS))
                            ->maxSize(10240)
                            ->helperText('Format diizinkan: PDF, JPG, PNG, WEBP, DOC/DOCX, XLS/XLSX, TXT. Disimpan privat di server.')
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->visibleOn('create')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Lampiran')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('original_name')
                            ->label('Nama Berkas')
                            ->columnSpan(2),

                        TextEntry::make('visibility')
                            ->label('Visibilitas')
                            ->badge()
                            ->formatStateUsing(fn (AttachmentVisibility $state): string => $state->label())
                            ->color(fn (AttachmentVisibility $state): string => $state === AttachmentVisibility::Public ? 'success' : 'gray'),

                        TextEntry::make('attachable_label')
                            ->label('Terkait Dengan')
                            ->state(fn (Attachment $record): string => self::formatAttachable($record))
                            ->columnSpan(2),

                        TextEntry::make('unit.name')
                            ->label('Unit'),

                        TextEntry::make('category')
                            ->label('Kategori')
                            ->badge()
                            ->formatStateUsing(fn (AttachmentCategory $state): string => $state->label()),

                        TextEntry::make('mime_type')
                            ->label('Tipe Berkas'),

                        TextEntry::make('size_bytes')
                            ->label('Ukuran')
                            ->formatStateUsing(fn (mixed $state): string => self::formatSize($state)),

                        TextEntry::make('uploader.name')
                            ->label('Diunggah Oleh')
                            ->placeholder('-'),

                        TextEntry::make('created_at')
                            ->label('Diunggah Pada')
                            ->dateTime('d M Y H:i')
                            ->placeholder('-'),

                        TextEntry::make('checksum_sha256')
                            ->label('SHA-256 Checksum')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('original_name')
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('original_name')
                    ->label('Nama Berkas')
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('attachable_label')
                    ->label('Terkait Dengan')
                    ->state(fn (Attachment $record): string => self::formatAttachable($record))
                    ->wrap(),

                TextColumn::make('unit.name')
                    ->label('Unit')
                    ->sortable(),

                TextColumn::make('category')
                    ->label('Kategori')
                    ->badge()
                    ->formatStateUsing(fn (AttachmentCategory $state): string => $state->label())
                    ->sortable(),

                TextColumn::make('visibility')
                    ->label('Visibilitas')
                    ->badge()
                    ->formatStateUsing(fn (AttachmentVisibility $state): string => $state->label())
                    ->color(fn (AttachmentVisibility $state): string => $state === AttachmentVisibility::Public ? 'success' : 'gray')
                    ->sortable(),

                TextColumn::make('size_bytes')
                    ->label('Ukuran')
                    ->formatStateUsing(fn (mixed $state): string => self::formatSize($state))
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
                        collect(AttachmentCategory::cases())
                            ->mapWithKeys(fn (AttachmentCategory $category): array => [$category->value => $category->label()])
                            ->all(),
                    ),

                SelectFilter::make('visibility')
                    ->label('Visibilitas')
                    ->options(
                        collect(AttachmentVisibility::cases())
                            ->mapWithKeys(fn (AttachmentVisibility $visibility): array => [$visibility->value => $visibility->label()])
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
            Action::make('download')
                ->label('Unduh')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('primary')
                ->url(fn (Attachment $record): string => route('attachments.download', $record))
                ->openUrlInNewTab()
                ->visible(fn (Attachment $record): bool => auth()->user()?->can('download', $record) ?? false)
                ->authorize(fn (Attachment $record): bool => auth()->user()?->can('download', $record) ?? false),

            Action::make('toggle_visibility')
                ->label(fn (Attachment $record): string => $record->visibility === AttachmentVisibility::Public ? 'Jadikan Privat' : 'Tandai Publik')
                ->icon(fn (Attachment $record): BackedEnum => $record->visibility === AttachmentVisibility::Public ? Heroicon::OutlinedLockClosed : Heroicon::OutlinedGlobeAlt)
                ->color(fn (Attachment $record): string => $record->visibility === AttachmentVisibility::Public ? 'gray' : 'success')
                ->requiresConfirmation()
                ->visible(function (): bool {
                    $actor = auth()->user();

                    return $actor instanceof User && $actor->hasRole(UserRole::SuperAdmin, UserRole::AdminCabang);
                })
                ->authorize(function (): bool {
                    $actor = auth()->user();

                    return $actor instanceof User && $actor->hasRole(UserRole::SuperAdmin, UserRole::AdminCabang);
                })
                ->action(function (Attachment $record): void {
                    $actor = auth()->user();
                    abort_unless($actor instanceof User && $actor->hasRole(UserRole::SuperAdmin, UserRole::AdminCabang), 403);

                    $next = $record->visibility === AttachmentVisibility::Public
                        ? AttachmentVisibility::Private
                        : AttachmentVisibility::Public;

                    $record->forceFill([
                        'visibility' => $next,
                    ])->save();

                    Notification::make()
                        ->title($next === AttachmentVisibility::Public ? 'Visibilitas diubah ke Publik' : 'Visibilitas diubah ke Privat')
                        ->success()
                        ->send();
                }),
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAttachments::route('/'),
            'create' => CreateAttachment::route('/create'),
            'view' => ViewAttachment::route('/{record}'),
            'edit' => EditAttachment::route('/{record}/edit'),
        ];
    }

    public static function formatAttachable(Attachment $record): string
    {
        $attachable = $record->attachable;

        if ($attachable instanceof Program) {
            return 'Program: '.$attachable->title;
        }

        if ($attachable instanceof ActivityReport) {
            return 'Laporan: '.$attachable->title;
        }

        return '-';
    }

    public static function formatSize(mixed $bytes): string
    {
        $size = is_numeric($bytes) ? (int) $bytes : 0;

        if ($size >= 1_048_576) {
            return number_format($size / 1_048_576, 2, ',', '.').' MB';
        }

        return number_format(max(1, (int) round($size / 1024)), 0, ',', '.').' KB';
    }

    public static function sanitizeFilename(string $name, string $fallbackExtension = 'bin'): string
    {
        $base = basename(str_replace('\\', '/', $name));
        $cleaned = preg_replace('/[\x00-\x1F\x7F"\r\n]+/u', '', $base);
        $trimmed = trim(is_string($cleaned) ? $cleaned : '');

        if ($trimmed === '' || $trimmed === '.' || $trimmed === '..') {
            return 'lampiran.'.$fallbackExtension;
        }

        return mb_substr($trimmed, 0, 255);
    }
}

<?php

namespace App\Filament\Resources\Users;

use App\Enums\UnitType;
use App\Enums\UserRole;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Unit;
use App\Models\User;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use UnitEnum;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Data Master';

    protected static ?string $navigationLabel = 'Akun Pengurus';

    protected static ?string $modelLabel = 'Akun Pengurus';

    protected static ?string $pluralModelLabel = 'Akun Pengurus';

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'name';

    /**
     * @return Builder<User>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<User> $query */
        $query = parent::getEloquentQuery()->with('unit');
        $user = auth()->user();

        if (! $user instanceof User || ! $user->hasRole(UserRole::SuperAdmin, UserRole::AdminCabang)) {
            return $query->whereRaw('1 = 0');
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas Akun')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Lengkap')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->mutateStateForValidationUsing(fn (mixed $state): mixed => is_string($state) ? Str::lower(trim($state)) : $state)
                            ->dehydrateStateUsing(fn (?string $state): string => Str::lower(trim($state ?? '')))
                            ->rule(fn (?User $record): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                                if (! is_string($value)) {
                                    $fail('Email tidak valid.');

                                    return;
                                }

                                $normalized = Str::lower(trim($value));
                                $exists = User::query()
                                    ->where('email', $normalized)
                                    ->when($record instanceof User, fn (Builder $query): Builder => $query->whereKeyNot($record->id))
                                    ->exists();

                                if ($exists) {
                                    $fail('Email tersebut sudah terdaftar.');
                                }
                            }),
                    ]),

                Section::make('Peran & Cakupan Unit')
                    ->columns(2)
                    ->schema([
                        Select::make('role')
                            ->label('Peran')
                            ->options(
                                collect(UserRole::cases())
                                    ->mapWithKeys(fn (UserRole $role): array => [$role->value => $role->label()])
                                    ->all(),
                            )
                            ->required()
                            ->live()
                            ->disabled(fn (?User $record): bool => $record instanceof User && $record->is(auth()->user()))
                            ->dehydrated(fn (?User $record): bool => ! ($record instanceof User && $record->is(auth()->user())))
                            ->helperText('Peran akun sendiri tidak dapat diubah agar akses admin tidak terkunci.'),

                        Select::make('unit_id')
                            ->label('Unit Organisasi')
                            ->options(function (Get $get, ?User $record): array {
                                $role = $get('role') ?? $record?->role;
                                $roleValue = $role instanceof UserRole ? $role->value : $role;

                                return Unit::query()
                                    ->when(
                                        $roleValue === UserRole::AdminKomisariat->value,
                                        fn (Builder $query): Builder => $query->where('type', UnitType::Komisariat),
                                    )
                                    ->orderBy('type')
                                    ->orderBy('name')
                                    ->pluck('name', 'id')
                                    ->all();
                            })
                            ->searchable()
                            ->required(function (Get $get, ?User $record): bool {
                                $role = $get('role') ?? $record?->role;
                                $roleValue = $role instanceof UserRole ? $role->value : $role;

                                return $roleValue === UserRole::AdminKomisariat->value;
                            })
                            ->rule(fn (Get $get, ?User $record): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
                                $role = $get('role') ?? $record?->role;
                                $roleValue = $role instanceof UserRole ? $role->value : $role;

                                if ($value === null || $value === '') {
                                    if ($roleValue === UserRole::AdminKomisariat->value) {
                                        $fail('Admin Komisariat wajib ditautkan ke unit komisariat.');
                                    }

                                    return;
                                }

                                if (! is_numeric($value)) {
                                    $fail('Unit organisasi tidak valid.');

                                    return;
                                }

                                $unitQuery = Unit::query()->whereKey((int) $value);

                                if ($roleValue === UserRole::AdminKomisariat->value) {
                                    $unitQuery->where('type', UnitType::Komisariat);
                                }

                                if (! $unitQuery->exists()) {
                                    $fail($roleValue === UserRole::AdminKomisariat->value
                                        ? 'Unit untuk Admin Komisariat harus bertipe Komisariat.'
                                        : 'Unit organisasi tidak ditemukan.');
                                }
                            }),

                        Toggle::make('is_active')
                            ->label('Akun Aktif')
                            ->default(true)
                            ->disabled(fn (?User $record): bool => $record instanceof User && $record->is(auth()->user()))
                            ->dehydrated(fn (?User $record): bool => ! ($record instanceof User && $record->is(auth()->user())))
                            ->helperText('Menonaktifkan akun langsung memblokir login dan memutus sesi aktif pengguna.'),
                    ]),

                Section::make('Password')
                    ->columns(2)
                    ->description('Wajib diisi saat membuat akun baru. Kosongkan saat mengedit jika tidak ingin mengubah password.')
                    ->schema([
                        TextInput::make('password')
                            ->label('Password')
                            ->password()
                            ->revealable()
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->same('password_confirmation')
                            ->rule(static function (): Password {
                                $rule = Password::min(12)
                                    ->mixedCase()
                                    ->letters()
                                    ->numbers()
                                    ->symbols();

                                if (app()->isProduction()) {
                                    $rule->uncompromised();
                                }

                                return $rule;
                            }),

                        TextInput::make('password_confirmation')
                            ->label('Konfirmasi Password')
                            ->password()
                            ->revealable()
                            ->requiredWith('password')
                            ->dehydrated(false),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('role')
                    ->label('Peran')
                    ->badge()
                    ->formatStateUsing(fn (?UserRole $state): string => $state instanceof UserRole ? $state->label() : 'Belum ditetapkan')
                    ->color(fn (?UserRole $state): string => match ($state) {
                        UserRole::SuperAdmin => 'danger',
                        UserRole::AdminCabang => 'primary',
                        UserRole::Pemantau => 'warning',
                        UserRole::AdminKomisariat => 'info',
                        null => 'gray',
                    })
                    ->sortable(),

                TextColumn::make('unit.name')
                    ->label('Unit')
                    ->searchable()
                    ->placeholder('-'),

                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean()
                    ->sortable(),

                TextColumn::make('deactivated_at')
                    ->label('Dinonaktifkan')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('role')
                    ->label('Peran')
                    ->options(
                        collect(UserRole::cases())
                            ->mapWithKeys(fn (UserRole $role): array => [$role->value => $role->label()])
                            ->all(),
                    ),

                SelectFilter::make('unit_id')
                    ->label('Unit')
                    ->relationship('unit', 'name'),

                TernaryFilter::make('is_active')
                    ->label('Status Aktif'),
            ])
            ->recordActions([
                EditAction::make(),

                Action::make('deactivate')
                    ->label('Nonaktifkan')
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Nonaktifkan Akun Pengurus')
                    ->modalDescription('Pengguna ini tidak dapat login lagi dan sesi aktifnya akan segera diputus.')
                    ->visible(function (User $record): bool {
                        $actor = auth()->user();

                        return $actor instanceof User
                            && $record->isActive()
                            && $actor->can('deactivate', $record);
                    })
                    ->authorize(fn (User $record): bool => auth()->user()?->can('deactivate', $record) ?? false)
                    ->action(function (User $record): void {
                        $actor = auth()->user();
                        abort_unless($actor instanceof User && $actor->can('deactivate', $record), 403);

                        $record->forceFill([
                            'is_active' => false,
                            'deactivated_at' => now(),
                        ])->save();

                        Notification::make()
                            ->title('Akun berhasil dinonaktifkan')
                            ->success()
                            ->send();
                    }),

                Action::make('reactivate')
                    ->label('Aktifkan')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Aktifkan Kembali Akun')
                    ->modalDescription('Pengguna ini akan kembali dapat login sesuai peran dan unitnya.')
                    ->visible(function (User $record): bool {
                        $actor = auth()->user();

                        return $actor instanceof User
                            && ! $record->isActive()
                            && $actor->can('update', $record)
                            && ! $actor->is($record);
                    })
                    ->authorize(fn (User $record): bool => auth()->user()?->can('update', $record) ?? false)
                    ->action(function (User $record): void {
                        $actor = auth()->user();
                        abort_unless($actor instanceof User && $actor->can('update', $record) && ! $actor->is($record), 403);

                        $record->forceFill([
                            'is_active' => true,
                            'deactivated_at' => null,
                        ])->save();

                        Notification::make()
                            ->title('Akun berhasil diaktifkan')
                            ->success()
                            ->send();
                    }),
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
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}

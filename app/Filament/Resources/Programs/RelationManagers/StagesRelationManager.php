<?php

namespace App\Filament\Resources\Programs\RelationManagers;

use App\Enums\ProgramStageStatus;
use App\Models\Program;
use App\Models\ProgramStage;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class StagesRelationManager extends RelationManager
{
    protected static string $relationship = 'stages';

    protected static ?string $title = 'Tahapan Program';

    protected static ?string $modelLabel = 'Tahapan';

    protected static ?string $pluralModelLabel = 'Tahapan';

    public function isReadOnly(): bool
    {
        $owner = $this->getOwnerRecord();
        $actor = auth()->user();

        return ! ($owner instanceof Program && $actor instanceof User && $actor->canManageUnit($owner->unit_id));
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label('Nama Tahapan')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),

                Select::make('status')
                    ->label('Status')
                    ->options(
                        collect(ProgramStageStatus::cases())
                            ->mapWithKeys(fn (ProgramStageStatus $status): array => [$status->value => $status->label()])
                            ->all(),
                    )
                    ->default(ProgramStageStatus::Pending->value)
                    ->required(),

                TextInput::make('sort_order')
                    ->label('Urutan')
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->maxValue(65535)
                    ->default(0)
                    ->required(),

                DatePicker::make('due_date')
                    ->label('Tenggat Waktu'),

                Textarea::make('description')
                    ->label('Deskripsi')
                    ->rows(3)
                    ->maxLength(2000)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('sort_order')
                    ->label('No.')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('title')
                    ->label('Tahapan')
                    ->searchable()
                    ->wrap(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (ProgramStageStatus $state): string => $state->label())
                    ->color(fn (ProgramStageStatus $state): string => match ($state) {
                        ProgramStageStatus::Pending => 'gray',
                        ProgramStageStatus::InProgress => 'info',
                        ProgramStageStatus::Completed => 'success',
                        ProgramStageStatus::Skipped => 'warning',
                    })
                    ->sortable(),

                TextColumn::make('due_date')
                    ->label('Tenggat')
                    ->date('d M Y')
                    ->placeholder('-')
                    ->sortable(),

                TextColumn::make('completed_at')
                    ->label('Selesai Pada')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([])
            ->headerActions([
                CreateAction::make()
                    ->visible(function (): bool {
                        $owner = $this->getOwnerRecord();
                        $actor = auth()->user();

                        return $owner instanceof Program
                            && $actor instanceof User
                            && $actor->canManageUnit($owner->unit_id);
                    })
                    ->authorize(function (): bool {
                        $owner = $this->getOwnerRecord();
                        $actor = auth()->user();

                        return $owner instanceof Program
                            && $actor instanceof User
                            && $actor->canManageUnit($owner->unit_id);
                    })
                    ->using(function (array $data): Model {
                        $owner = $this->getOwnerRecord();
                        $actor = auth()->user();
                        abort_unless(
                            $owner instanceof Program
                            && $actor instanceof User
                            && $actor->canManageUnit($owner->unit_id),
                            403,
                        );

                        $rawStatus = $data['status'] ?? ProgramStageStatus::Pending->value;
                        $status = $rawStatus instanceof ProgramStageStatus
                            ? $rawStatus
                            : (is_string($rawStatus) ? (ProgramStageStatus::tryFrom($rawStatus) ?? ProgramStageStatus::Pending) : ProgramStageStatus::Pending);
                        $isCompleted = $status === ProgramStageStatus::Completed;

                        $stage = new ProgramStage;
                        $stage->forceFill([
                            'program_id' => $owner->id,
                            'title' => isset($data['title']) && is_string($data['title']) ? trim($data['title']) : '',
                            'description' => isset($data['description']) && is_string($data['description']) && trim($data['description']) !== '' ? trim($data['description']) : null,
                            'status' => $status,
                            'sort_order' => isset($data['sort_order']) && is_numeric($data['sort_order']) ? (int) $data['sort_order'] : 0,
                            'due_date' => $data['due_date'] ?? null,
                            'completed_at' => $isCompleted ? now() : null,
                            'completed_by' => $isCompleted ? $actor->id : null,
                        ])->save();

                        return $stage;
                    }),
            ])
            ->recordActions([
                EditAction::make()
                    ->using(function (Model $record, array $data): Model {
                        $owner = $this->getOwnerRecord();
                        $actor = auth()->user();
                        abort_unless(
                            $record instanceof ProgramStage
                            && $owner instanceof Program
                            && $actor instanceof User
                            && $record->program_id === $owner->id
                            && $actor->canManageUnit($owner->unit_id),
                            403,
                        );

                        $rawStatus = $data['status'] ?? $record->status;
                        $status = $rawStatus instanceof ProgramStageStatus
                            ? $rawStatus
                            : (is_string($rawStatus) ? (ProgramStageStatus::tryFrom($rawStatus) ?? $record->status) : $record->status);
                        $isCompleted = $status === ProgramStageStatus::Completed;

                        $record->forceFill([
                            'title' => isset($data['title']) && is_string($data['title']) ? trim($data['title']) : $record->title,
                            'description' => array_key_exists('description', $data)
                                ? (is_string($data['description']) && trim($data['description']) !== '' ? trim($data['description']) : null)
                                : $record->description,
                            'status' => $status,
                            'sort_order' => isset($data['sort_order']) && is_numeric($data['sort_order']) ? (int) $data['sort_order'] : $record->sort_order,
                            'due_date' => array_key_exists('due_date', $data) ? $data['due_date'] : $record->due_date,
                            'completed_at' => $isCompleted ? ($record->completed_at ?? now()) : null,
                            'completed_by' => $isCompleted ? ($record->completed_by ?? $actor->id) : null,
                        ])->save();

                        return $record;
                    }),

                DeleteAction::make(),
            ])
            ->toolbarActions([]);
    }
}

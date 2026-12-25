<?php

namespace App\Models;

use App\Enums\ProgramStatus;
use Database\Factories\ProgramFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $unit_id
 * @property int $period_id
 * @property int|null $division_id
 * @property int $created_by
 * @property int|null $approved_by
 * @property string $title
 * @property string $slug
 * @property string|null $code
 * @property string|null $description
 * @property string|null $target_participants
 * @property string|null $location
 * @property ProgramStatus $status
 * @property int $progress_percent
 * @property Carbon|null $planned_start_at
 * @property Carbon|null $planned_end_at
 * @property int $budget_amount
 * @property int $realized_budget_amount
 * @property Carbon|null $submitted_at
 * @property Carbon|null $approved_at
 * @property string|null $review_note
 * @property bool $is_public
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'unit_id',
    'period_id',
    'division_id',
    'created_by',
    'approved_by',
    'title',
    'slug',
    'code',
    'description',
    'target_participants',
    'location',
    'status',
    'progress_percent',
    'planned_start_at',
    'planned_end_at',
    'budget_amount',
    'realized_budget_amount',
    'submitted_at',
    'approved_at',
    'review_note',
    'is_public',
])]
class Program extends Model
{
    /** @use HasFactory<ProgramFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ProgramStatus::class,
            'progress_percent' => 'integer',
            'planned_start_at' => 'date',
            'planned_end_at' => 'date',
            'budget_amount' => 'integer',
            'realized_budget_amount' => 'integer',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'is_public' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * @return BelongsTo<Period, $this>
     */
    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    /**
     * @return BelongsTo<Division, $this>
     */
    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * @return HasMany<ProgramStage, $this>
     */
    public function stages(): HasMany
    {
        return $this->hasMany(ProgramStage::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<ActivityReport, $this>
     */
    public function activityReports(): HasMany
    {
        return $this->hasMany(ActivityReport::class);
    }

    /**
     * @return HasMany<MonitoringNote, $this>
     */
    public function monitoringNotes(): HasMany
    {
        return $this->hasMany(MonitoringNote::class);
    }

    /**
     * @return MorphMany<Attachment, $this>
     */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    /**
     * @param  Builder<Program>  $query
     */
    public function scopePublic(Builder $query): void
    {
        $query->where('is_public', true);
    }

    /**
     * Cek apakah program kerja sudah melewati deadline tetapi belum selesai (100%).
     */
    public function isOverdue(): bool
    {
        return $this->planned_end_at !== null
            && $this->planned_end_at->isPast()
            && $this->progress_percent < 100;
    }
}
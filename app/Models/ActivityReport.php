<?php

namespace App\Models;

use App\Enums\ActivityReportStatus;
use Database\Factories\ActivityReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $program_id
 * @property int $unit_id
 * @property int $submitted_by
 * @property int|null $reviewed_by
 * @property string $title
 * @property Carbon $activity_date
 * @property string|null $location
 * @property int $participants_count
 * @property string $summary
 * @property string|null $outcomes
 * @property string|null $obstacles
 * @property int $budget_spent
 * @property ActivityReportStatus $status
 * @property string|null $review_note
 * @property Carbon|null $submitted_at
 * @property Carbon|null $reviewed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'title',
    'activity_date',
    'location',
    'participants_count',
    'summary',
    'outcomes',
    'obstacles',
    'budget_spent',
])]
class ActivityReport extends Model
{
    /** @use HasFactory<ActivityReportFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activity_date' => 'date',
            'participants_count' => 'integer',
            'budget_spent' => 'integer',
            'status' => ActivityReportStatus::class,
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Program, $this>
     */
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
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
}

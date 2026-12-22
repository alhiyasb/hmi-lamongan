<?php

namespace App\Models;

use App\Enums\MonitoringSeverity;
use Database\Factories\MonitoringNoteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $program_id
 * @property int|null $activity_report_id
 * @property int $unit_id
 * @property int $author_id
 * @property MonitoringSeverity $severity
 * @property string $note
 * @property bool $follow_up_required
 * @property Carbon|null $due_date
 * @property Carbon|null $resolved_at
 * @property int|null $resolved_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'severity',
    'note',
    'follow_up_required',
    'due_date',
])]
class MonitoringNote extends Model
{
    /** @use HasFactory<MonitoringNoteFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'severity' => MonitoringSeverity::class,
            'follow_up_required' => 'boolean',
            'due_date' => 'date',
            'resolved_at' => 'datetime',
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
     * @return BelongsTo<ActivityReport, $this>
     */
    public function activityReport(): BelongsTo
    {
        return $this->belongsTo(ActivityReport::class);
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
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}

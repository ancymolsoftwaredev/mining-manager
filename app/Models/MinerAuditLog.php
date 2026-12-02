<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Append-only record of a change to a miner's pool settings.
 */
class MinerAuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'field',
        'old_value',
        'new_value',
        'ip_address',
        'user_agent',
    ];

    protected static function booted(): void
    {
        // The app itself should never rewrite history. This doesn't stop
        // someone with DB access, but it stops accidental edits in code.
        static::updating(fn () => throw new LogicException('Audit log entries are immutable.'));
        static::deleting(fn () => throw new LogicException('Audit log entries are immutable.'));
    }

    /**
     * Entries for the user's own miners, plus anything they did themselves
     * (keeps history visible after a miner is deleted and miner_id is null).
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->where(fn (Builder $q) => $q
            ->whereIn('miner_id', $user->miners()->select('id'))
            ->orWhere('user_id', $user->id));
    }

    public const FIELD_LABELS = [
        'pool_url' => 'Pool URL',
        'worker_name' => 'Worker',
        'name' => 'Name',
        'ip_address' => 'IP address',
    ];

    public function label(): string
    {
        return self::FIELD_LABELS[$this->field] ?? $this->field;
    }

    public function miner(): BelongsTo
    {
        return $this->belongsTo(Miner::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

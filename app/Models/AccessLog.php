<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'resource', 'action', 'outcome', 'ip_address', 'user_agent'])]
class AccessLog extends Model
{
    /**
     * The user associated with the access event.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Record an access log entry.
     */
    public static function record(
        string $resource,
        string $action,
        string $outcome,
        ?User $user = null,
    ): self {
        $actor = $user ?? auth()->user();

        return self::create([
            'user_id' => $actor?->id,
            'resource' => $resource,
            'action' => $action,
            'outcome' => $outcome,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent() ? mb_substr((string) request()->userAgent(), 0, 250) : null,
        ]);
    }
}

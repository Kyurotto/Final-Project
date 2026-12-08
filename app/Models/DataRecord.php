<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['title', 'data_category', 'classification', 'legal_basis', 'purpose', 'responsible_department', 'retention_period', 'owner_id', 'status'])]
class DataRecord extends Model
{
    /**
     * The user responsible for this data record.
     *
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['title', 'asset_type', 'creator_name', 'owner_department', 'license_type', 'copyright_status', 'permitted_usage', 'attribution_requirement', 'recorded_by'])]
class IntellectualProperty extends Model
{
    /**
     * The user who recorded this intellectual property asset.
     *
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}

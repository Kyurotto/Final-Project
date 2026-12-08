<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['ai_decision_record_id', 'reviewer_id', 'assessment_status', 'bias_category', 'findings', 'mitigation_plan', 'reviewed_at'])]
class FairnessReview extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * The AI decision record being reviewed.
     *
     * @return BelongsTo<AiDecisionRecord, $this>
     */
    public function aiDecisionRecord(): BelongsTo
    {
        return $this->belongsTo(AiDecisionRecord::class);
    }

    /**
     * The DPO or Admin who conducted the fairness review.
     *
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['model_name', 'decision_context', 'applicant_group', 'decision_outcome', 'fairness_score', 'bias_flag', 'status', 'explanation'])]
class AiDecisionRecord extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fairness_score' => 'integer',
            'bias_flag' => 'boolean',
        ];
    }

    /**
     * Fairness reviews submitted for this AI decision.
     *
     * @return HasMany<FairnessReview, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(FairnessReview::class)->latest('reviewed_at');
    }
}

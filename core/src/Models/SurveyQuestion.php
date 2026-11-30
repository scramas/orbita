<?php

namespace App\Models;

use App\Models\Traits\RankedModel;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $title
 * @property ?string $description
 * @property string $type
 * @property bool $required
 * @property bool $active
 * @property int $rank
 * @property Carbon $created_at
 * @property Carbon $updated_at
 *
 * @property-read SurveyAnswer[] $answers
 */
class SurveyQuestion extends Model
{
    use RankedModel;

    protected $guarded = ['id', 'created_at', 'updated_at'];
    protected $casts = [
        'required' => 'bool',
        'active' => 'bool',
    ];

    public function answers(): HasMany
    {
        return $this->hasMany(SurveyAnswer::class, 'question_id');
    }
}

<?php

namespace App\Models;

use App\Models\Traits\RankedModel;
use App\Services\Utils;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $title
 * @property ?string $description
 * @property ?int $cover_id
 * @property ?int $level_id
 * @property ?float $price
 * @property bool $active
 * @property bool $show_on_main
 * @property int $rank
 * @property Carbon $created_at
 * @property Carbon $updated_at
 *
 * @property-read File $cover
 * @property-read Level $level
 * @property-read Topic[] $topics
 */
class Cycle extends Model
{
    use RankedModel;

    protected $guarded = ['id', 'created_at', 'updated_at'];
    protected $casts = [
        'price' => 'float',
        'active' => 'bool',
        'show_on_main' => 'bool',
    ];

    public function cover(): BelongsTo
    {
        return $this->belongsTo(File::class);
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class);
    }

    public function topics(): HasMany
    {
        return $this->hasMany(Topic::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function isFree(): bool
    {
        return !$this->level_id && !$this->price;
    }

    public function hasAccess(?User $user = null): bool
    {
        $isAdmin = $user?->hasScope('topics/patch');
        if (!$this->active && !$isAdmin) {
            return false;
        }

        $allow = false;
        if ($this->isFree()) {
            $allow = true;
        } elseif ($user) {
            if ($isAdmin || $user->hasScope('vip')) {
                $allow = true;
            } elseif ($user->payments()->where(['cycle_id' => $this->id, 'paid' => true])->count()) {
                $allow = true;
            } elseif ($this->level && $user->currentSubscription) {
                $allow = $user->currentSubscription->level->price >= $this->level->price;
            }
        }

        return $allow;
    }

    public function createPayment(User $user, string $serviceName): ?Payment
    {
        if ($this->hasAccess($user) || !$this->price) {
            return null;
        }

        $payment = new Payment();
        $payment->user_id = $user->id;
        $payment->cycle_id = $this->id;
        $payment->service = $serviceName;
        $payment->amount = $this->price;
        $payment->metadata = [
            'cycle' => $this->id,
            'title' => $this->title,
        ];

        return $payment;
    }

    public function prepareOutput(?User $user): array
    {
        $array = $this->only(
            'id',
            'title',
            'description',
            'level_id',
            'price',
            'rank',
            'active',
            'show_on_main'
        );
        $array['cover'] = $this->cover?->only('id', 'uuid', 'updated_at');
        $array['level'] = $this->level?->only('id', 'title', 'price');
        if (isset($this->topics_count)) {
            $array['topics_count'] = (int)$this->topics_count;
        }
        $array['access'] = $this->hasAccess($user);
        $array['paid'] = !$this->isFree();

        return $array;
    }

    public function getLink(): string
    {
        return Utils::getSiteUrl() . 'training/' . $this->id;
    }
}

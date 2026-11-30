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
 * @property ?int $parent_id
 * @property-read File $cover
 * @property-read Level $level
 * @property-read Topic[] $topics
 * @property-read ?Cycle $parent
 * @property-read Cycle[] $children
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

    // Запланированные тренировки: ещё неактивные, с датой открытия в будущем
    public function scheduledTopics(): HasMany
    {
        return $this->hasMany(Topic::class)
            ->where('active', false)
            ->whereNotNull('publish_at')
            ->where('publish_at', '>', Carbon::now())
            ->orderBy('publish_at');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Cycle::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Cycle::class, 'parent_id');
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

        // Подцикл наследует доступ родительского цикла
        if ($this->parent_id && ($parent = $this->parent)) {
            return $parent->hasAccess($user);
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
            'parent_id',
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
        if ($this->relationLoaded('scheduledTopics')) {
            $array['scheduled'] = $this->scheduledTopics->map(static function (Topic $t) {
                return [
                    'id' => $t->id,
                    'uuid' => $t->uuid,
                    'title' => $t->title,
                    'publish_at' => $t->publish_at?->toDateTimeString(),
                    'cover' => $t->cover?->only('id', 'uuid', 'updated_at'),
                ];
            })->toArray();
        }

        return $array;
    }

    public function getLink(): string
    {
        return Utils::getSiteUrl() . 'training/' . $this->id;
    }
}

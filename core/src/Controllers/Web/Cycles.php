<?php

namespace App\Controllers\Web;

use App\Models\Cycle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Vesp\Controllers\ModelGetController;

class Cycles extends ModelGetController
{
    protected string $model = Cycle::class;
    protected string|array $primaryKey = ['id'];

    protected function commonConditions(Builder $c): Builder
    {
        if (!$this->user || !$this->user->hasScope('topics/patch')) {
            $c->where('active', true);
        }

        return $c;
    }

    protected function beforeGet(Builder $c): Builder
    {
        $c = $this->commonConditions($c);
        // Для страницы цикла подгружаем запланированные тренировки (дата открытия)
        $c->with('scheduledTopics.cover:id,uuid,updated_at');

        return $c;
    }

    protected function beforeCount(Builder $c): Builder
    {
        $c = $this->commonConditions($c);
        if ($this->getProperty('main')) {
            $c->where('show_on_main', true);
        }
        // Подциклы: ?parent_id=N — дети цикла N, без параметра — только циклы верхнего уровня
        if ($parent = $this->getProperty('parent_id')) {
            $c->where('parent_id', (int)$parent);
        } else {
            $c->whereNull('parent_id');
        }

        return $c;
    }

    protected function afterCount(Builder $c): Builder
    {
        $c->with('cover:id,uuid,updated_at');
        $c->with('level:id,title,price');
        $c->withCount(['topics' => static function (Builder $q) {
            $q->where('active', true);
        }]);

        return $c;
    }

    protected function addSorting(Builder $c): Builder
    {
        return $c->orderBy('rank');
    }

    public function prepareRow(Model $object): array
    {
        /** @var Cycle $object */
        return $object->prepareOutput($this->user);
    }
}

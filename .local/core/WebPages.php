<?php

namespace App\Controllers\Web;

use App\Models\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Vesp\Controllers\ModelGetController;

class Pages extends ModelGetController
{
    protected string $model = Page::class;
    protected string|array $primaryKey = ['alias'];

    protected function beforeGet(Builder $c): Builder
    {
        return $c->where('active', true);
    }

    protected function beforeCount(Builder $c): Builder
    {
        $c->where('active', true);
        if ($position = $this->getProperty('position')) {
            $c->where('position', $position);
        }

        return $c;
    }

    protected function addSorting(Builder $c): Builder
    {
        return $c->orderBy('rank');
    }

    public function prepareRow(Model $object): array
    {
        /** @var Page $object */
        // ?content=1 — отдавать контент блоков и в списке (для секций на главной)
        $listView = !$this->getPrimaryKey() && !$this->getProperty('content');

        return $object->prepareOutput($listView);
    }
}
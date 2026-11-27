<?php

namespace App\Controllers\Admin;

use App\Controllers\Traits\RankedModelController;
use App\Models\Cycle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Psr\Http\Message\ResponseInterface;
use Vesp\Controllers\ModelController;

class Cycles extends ModelController
{
    use RankedModelController;

    protected string|array $scope = 'topics';
    protected string $model = Cycle::class;

    protected function beforeCount(Builder $c): Builder
    {
        if ($query = $this->getProperty('query')) {
            $c->where('title', 'like', "%$query%");
        }

        return $c;
    }

    protected function afterCount(Builder $c): Builder
    {
        if ($this->getProperty('combo')) {
            $c->select('id', 'title');
        } else {
            $c->withCount('topics');
            $c->with('cover:id,uuid,updated_at');
            $c->with('level:id,title,price');
        }

        return $c;
    }

    protected function addSorting(Builder $c): Builder
    {
        $sort = $this->getProperty('sort', 'rank');
        $dir = $this->getProperty('dir', 'asc');
        $c->orderBy($sort, $dir);

        return $c;
    }

    protected function beforeSave(Model $record): ?ResponseInterface
    {
        /** @var Cycle $record */
        if (!$record->title) {
            return $this->failure('errors.cycle.no_title');
        }

        return null;
    }

    public function prepareRow(Model $object): array
    {
        /** @var Cycle $object */
        return $object->prepareOutput(null);
    }
}

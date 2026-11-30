<?php

namespace App\Controllers\Admin;

use App\Controllers\Traits\FileModelController;
use App\Controllers\Traits\RankedModelController;
use App\Models\Cycle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Psr\Http\Message\ResponseInterface;
use Vesp\Controllers\ModelController;

class Cycles extends ModelController
{
    use FileModelController;
    use RankedModelController;

    protected string|array $scope = 'topics';
    protected string $model = Cycle::class;
    public array $attachments = ['cover'];
    public array $allowedTypes = ['cover' => 'image/'];

    protected function beforeGet(Builder $c): Builder
    {
        $c->with('cover:id,uuid,updated_at');
        $c->with('level:id,title,price');

        return $c;
    }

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
            $c->select('id', 'title', 'parent_id');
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

        // Пустые значения доступа превращаем в null, чтобы не ломать внешние ключи
        if (!$record->level_id) {
            $record->level_id = null;
        }
        if (!$record->price) {
            $record->price = null;
        }

        // Подцикл: пустое значение или ссылка на самого себя превращаем в null
        if (!$record->parent_id || (int)$record->parent_id === (int)$record->id) {
            $record->parent_id = null;
        }

        if ($error = $this->processFiles($record)) {
            return $error;
        }

        return null;
    }

    public function prepareRow(Model $object): array
    {
        /** @var Cycle $object */
        return $object->prepareOutput(null);
    }
}

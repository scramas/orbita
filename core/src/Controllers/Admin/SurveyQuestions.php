<?php

namespace App\Controllers\Admin;

use App\Controllers\Traits\RankedModelController;
use App\Models\SurveyQuestion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Psr\Http\Message\ResponseInterface;
use Vesp\Controllers\ModelController;

class SurveyQuestions extends ModelController
{
    use RankedModelController;

    protected string|array $scope = 'topics';
    protected string $model = SurveyQuestion::class;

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
            $c->withCount('answers');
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
        /** @var SurveyQuestion $record */
        if (!$record->title) {
            return $this->failure('Укажите текст вопроса');
        }
        if (!in_array($record->type, ['text', 'textarea', 'date'], true)) {
            $record->type = 'text';
        }

        return null;
    }
}

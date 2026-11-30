<?php

namespace App\Controllers\Admin;

use App\Models\SurveyAnswer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Vesp\Controllers\ModelGetController;

class SurveyAnswers extends ModelGetController
{
    protected string|array $scope = 'topics';
    protected string $model = SurveyAnswer::class;
    protected string|array $primaryKey = ['id'];

    protected function beforeCount(Builder $c): Builder
    {
        if ($userId = (int)$this->getProperty('user_id')) {
            $c->where('user_id', $userId);
        }
        if ($query = $this->getProperty('query')) {
            $c->whereHas('user', static function (Builder $q) use ($query) {
                $q->where('username', 'like', "%$query%")
                    ->orWhere('fullname', 'like', "%$query%")
                    ->orWhere('email', 'like', "%$query%");
            });
        }

        return $c;
    }

    protected function afterCount(Builder $c): Builder
    {
        $c->with(['user:id,username,fullname,email', 'question:id,title,rank']);

        return $c;
    }

    protected function addSorting(Builder $c): Builder
    {
        return $c->orderByDesc('updated_at');
    }

    public function prepareRow(Model $object): array
    {
        /** @var SurveyAnswer $object */
        return [
            'id' => $object->id,
            'value' => $object->value,
            'created_at' => $object->created_at?->toISOString(),
            'updated_at' => $object->updated_at?->toISOString(),
            'user' => $object->user?->only('id', 'username', 'fullname', 'email'),
            'question' => $object->question?->only('id', 'title', 'rank'),
        ];
    }
}

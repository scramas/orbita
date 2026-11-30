<?php

namespace App\Controllers\User;

use App\Models\SurveyAnswer;
use App\Models\SurveyQuestion;
use App\Services\Mail;
use Psr\Http\Message\ResponseInterface;
use Vesp\Controllers\Controller;

class Survey extends Controller
{
    public function get(): ResponseInterface
    {
        if (!$this->user) {
            return $this->failure('Authentication required', 401);
        }

        $questions = SurveyQuestion::query()
            ->where('active', true)
            ->orderBy('rank')
            ->get(['id', 'title', 'description', 'type', 'required']);

        $answers = SurveyAnswer::query()
            ->where('user_id', $this->user->id)
            ->pluck('value', 'question_id');

        return $this->success([
            'questions' => $questions,
            'answers' => $answers,
        ]);
    }

    public function post(): ResponseInterface
    {
        if (!$this->user) {
            return $this->failure('Authentication required', 401);
        }

        $answers = (array)$this->getProperty('answers', []);
        $questions = SurveyQuestion::query()->where('active', true)->orderBy('rank')->get();

        // Проверяем обязательные вопросы
        foreach ($questions as $question) {
            $value = trim((string)($answers[$question->id] ?? ''));
            if ($question->required && $value === '') {
                return $this->failure('Заполните обязательное поле: «' . $question->title . '»');
            }
        }

        // Сохраняем: повторная отправка обновляет прежние ответы
        foreach ($questions as $question) {
            $value = trim((string)($answers[$question->id] ?? ''));
            SurveyAnswer::updateOrCreate(
                ['user_id' => $this->user->id, 'question_id' => $question->id],
                ['value' => $value]
            );
        }

        $this->notifyAdmin($questions);

        return $this->success();
    }

    protected function notifyAdmin($questions): void
    {
        // Куда слать уведомление: SURVEY_EMAIL из .env, иначе на адрес отправителя SMTP
        $to = getenv('SURVEY_EMAIL') ?: getenv('SMTP_USER');
        if (!$to) {
            return;
        }

        $values = SurveyAnswer::query()->where('user_id', $this->user->id)->pluck('value', 'question_id');
        $rows = [];
        foreach ($questions as $question) {
            $value = trim((string)($values[$question->id] ?? ''));
            $rows[] = [
                'title' => $question->title,
                'value' => $value !== '' ? nl2br(htmlspecialchars($value, ENT_QUOTES)) : '<em>—</em>',
            ];
        }

        $name = $this->user->fullname ?: $this->user->username;
        (new Mail())->send($to, 'Новая анкета: ' . $name, 'survey-new', [
            'user' => $this->user,
            'rows' => $rows,
        ]);
    }
}

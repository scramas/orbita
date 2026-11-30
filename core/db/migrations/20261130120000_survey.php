<?php

use Illuminate\Database\Schema\Blueprint;
use Vesp\Services\Migration;

final class Survey extends Migration
{
    public function up(): void
    {
        $this->schema->create('survey_questions', static function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('description')->nullable();
            $table->string('type', 20)->default('text');
            $table->boolean('required')->default(true);
            $table->boolean('active')->default(true);
            $table->unsignedInteger('rank')->default(0);
            $table->timestamps();
        });

        $this->schema->create('survey_answers', static function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('survey_questions')->cascadeOnDelete();
            $table->text('value')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'question_id']);
        });
    }

    public function down(): void
    {
        $this->schema->drop('survey_answers');
        $this->schema->drop('survey_questions');
    }
}

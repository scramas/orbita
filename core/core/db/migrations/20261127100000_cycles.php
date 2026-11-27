<?php

declare(strict_types=1);

use Illuminate\Database\Schema\Blueprint;
use Vesp\Services\Migration;

final class Cycles extends Migration
{
    public function up(): void
    {
        $this->schema->create(
            'cycles',
            static function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->text('description')->nullable();
                $table->foreignId('cover_id')->nullable()
                    ->constrained('files')
                    ->nullOnDelete();
                $table->foreignId('level_id')->nullable()
                    ->constrained('levels')
                    ->nullOnDelete();
                $table->decimal('price', 10)->nullable();
                $table->boolean('active')->default(true);
                $table->boolean('show_on_main')->default(false);
                $table->unsignedInteger('rank')->default(0);
                $table->timestamps();

                $table->index(['active', 'rank']);
            }
        );

        $this->schema->table(
            'topics',
            static function (Blueprint $table) {
                $table->foreignId('cycle_id')->after('category_id')
                    ->nullable()
                    ->constrained('cycles')
                    ->nullOnDelete();
            }
        );

        $this->schema->table(
            'payments',
            static function (Blueprint $table) {
                $table->foreignId('cycle_id')->after('topic_id')
                    ->nullable()
                    ->constrained('cycles')
                    ->nullOnDelete();
            }
        );
    }

    public function down(): void
    {
        $this->schema->table(
            'topics',
            static function (Blueprint $table) {
                $table->dropConstrainedForeignId('cycle_id');
            }
        );
        $this->schema->table(
            'payments',
            static function (Blueprint $table) {
                $table->dropConstrainedForeignId('cycle_id');
            }
        );
        $this->schema->drop('cycles');
    }
}

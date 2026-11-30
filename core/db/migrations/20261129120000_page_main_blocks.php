<?php

declare(strict_types=1);

use Illuminate\Database\Schema\Blueprint;
use Vesp\Services\Migration;

final class PageMainBlocks extends Migration
{
    public function up(): void
    {
        $this->schema->table(
            'pages',
            static function (Blueprint $table) {
                $table->string('description')->nullable()->after('title');
                $table->string('icon', 50)->nullable()->after('description');
            }
        );
    }

    public function down(): void
    {
        $this->schema->table(
            'pages',
            static function (Blueprint $table) {
                $table->dropColumn(['description', 'icon']);
            }
        );
    }
}

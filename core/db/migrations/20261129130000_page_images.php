<?php

declare(strict_types=1);

use Illuminate\Database\Schema\Blueprint;
use Vesp\Services\Migration;

final class PageImages extends Migration
{
    public function up(): void
    {
        $this->schema->table(
            'pages',
            static function (Blueprint $table) {
                $table->foreignId('image_id')->nullable()->after('icon')
                    ->constrained('files')->nullOnDelete();
            }
        );
    }

    public function down(): void
    {
        $this->schema->table(
            'pages',
            static function (Blueprint $table) {
                $table->dropConstrainedForeignId('image_id');
            }
        );
    }
}

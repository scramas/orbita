<?php

declare(strict_types=1);

use Illuminate\Database\Schema\Blueprint;
use Vesp\Services\Migration;

final class CycleParents extends Migration
{
    public function up(): void
    {
        $this->schema->table(
            'cycles',
            static function (Blueprint $table) {
                $table->foreignId('parent_id')->nullable()->after('id')
                    ->constrained('cycles')->nullOnDelete();
            }
        );
    }

    public function down(): void
    {
        $this->schema->table(
            'cycles',
            static function (Blueprint $table) {
                $table->dropConstrainedForeignId('parent_id');
            }
        );
    }
}

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->foreignId('organiser_id')
                ->nullable()
                ->constrained('users')
                ->cascadeOnDelete();
            $table->string('venue')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropColumns('events', ['organiser_id', 'venue']);
    }
};

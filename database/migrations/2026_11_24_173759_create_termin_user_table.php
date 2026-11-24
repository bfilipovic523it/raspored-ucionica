<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('termin_user', function (Blueprint $table) {
            $table->foreignId('termin_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained();
            $table->primary(['termin_id', 'user_id']);
        });

        DB::statement('INSERT INTO termin_user (termin_id, user_id) SELECT id, user_id FROM termins');
    }

    public function down(): void
    {
        Schema::dropIfExists('termin_user');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('termins', function (Blueprint $table) {
            $table->unsignedInteger('serija')->nullable()->after('raspored_id');
            $table->index(['raspored_id', 'serija']);
        });
    }

    public function down(): void
    {
        Schema::table('termins', function (Blueprint $table) {
            $table->dropIndex(['raspored_id', 'serija']);
            $table->dropColumn('serija');
        });
    }
};

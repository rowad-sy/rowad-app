<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certificate_designs', function (Blueprint $table) {
            $table->string('engine', 20)->default('legacy')->after('language')->index();
        });
    }

    public function down(): void
    {
        Schema::table('certificate_designs', function (Blueprint $table) {
            $table->dropIndex(['engine']);
            $table->dropColumn('engine');
        });
    }
};

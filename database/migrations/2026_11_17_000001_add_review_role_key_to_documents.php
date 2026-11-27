<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('annex_documents', function (Blueprint $table) {
            $table->string('review_role_key', 80)->nullable()->after('assigned_to');
        });

        Schema::table('monthly_reports', function (Blueprint $table) {
            $table->string('review_role_key', 80)->nullable()->after('assigned_to');
        });
    }

    public function down(): void
    {
        Schema::table('monthly_reports', function (Blueprint $table) {
            $table->dropColumn('review_role_key');
        });

        Schema::table('annex_documents', function (Blueprint $table) {
            $table->dropColumn('review_role_key');
        });
    }
};

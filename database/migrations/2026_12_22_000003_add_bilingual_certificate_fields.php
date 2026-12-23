<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('father_name_en', 100)->nullable()->after('father_name');
        });
        Schema::table('courses', function (Blueprint $table) {
            $table->unsignedInteger('training_hours')->nullable()->after('duration');
        });
        Schema::table('certificate_signers', function (Blueprint $table) {
            $table->string('name_en')->nullable()->after('name_ar');
        });
        Schema::table('certificate_designs', function (Blueprint $table) {
            $table->string('language', 2)->default('ar')->after('name');
        });
        Schema::table('certificates', function (Blueprint $table) {
            $table->string('language', 2)->default('ar')->after('certificate_number');
            $table->index(['enrollment_id', 'language']);
        });
        DB::table('certificates')->whereNull('language')->update(['language' => 'ar']);
    }

    public function down(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->dropIndex(['enrollment_id', 'language']);
            $table->dropColumn('language');
        });
        Schema::table('certificate_signers', fn (Blueprint $table) => $table->dropColumn('name_en'));
        Schema::table('certificate_designs', fn (Blueprint $table) => $table->dropColumn('language'));
        Schema::table('courses', fn (Blueprint $table) => $table->dropColumn('training_hours'));
        Schema::table('students', fn (Blueprint $table) => $table->dropColumn('father_name_en'));
    }
};

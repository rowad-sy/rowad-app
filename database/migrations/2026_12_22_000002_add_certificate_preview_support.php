<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_enrollments', function (Blueprint $table) {
            $table->foreignId('instructor_signer_id')->nullable()->after('signatory_set_id')
                ->constrained('certificate_signers')->nullOnDelete();
        });

        Schema::create('certificate_settings', function (Blueprint $table) {
            $table->id();
            $table->string('default_template_image')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificate_settings');
        Schema::table('student_enrollments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('instructor_signer_id');
        });
    }
};

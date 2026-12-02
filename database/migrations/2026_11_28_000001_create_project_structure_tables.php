<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_structures', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique('project_id');
        });

        Schema::create('project_structure_versions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('structure_id')->constrained('project_structures')->cascadeOnDelete();
            $table->unsignedInteger('version_number');
            $table->string('status')->default('draft');
            $table->date('effective_from')->nullable();
            $table->text('change_notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique(['structure_id', 'version_number'], 'project_structure_version_unique');
            $table->index(['structure_id', 'status']);
        });

        Schema::create('project_structure_nodes', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('version_id')->constrained('project_structure_versions')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('project_structure_nodes')->cascadeOnDelete();
            $table->foreignId('job_position_id')->nullable()->constrained('hr_job_positions')->nullOnDelete();
            $table->string('node_key');
            $table->string('type')->default('position');
            $table->string('title');
            $table->unsignedInteger('required_count')->nullable();
            $table->unsignedInteger('sort_order')->default(1);
            $table->text('notes')->nullable();
            $table->string('external_entity')->nullable();
            $table->timestamps();

            $table->unique(['version_id', 'node_key'], 'project_structure_node_key_unique');
            $table->index(['version_id', 'parent_id', 'sort_order'], 'project_structure_node_tree_index');
        });

        Schema::create('project_structure_version_center', function (Blueprint $table) {
            $table->foreignId('version_id')->constrained('project_structure_versions')->cascadeOnDelete();
            $table->foreignId('center_id')->constrained('centers')->cascadeOnDelete();
            $table->primary(['version_id', 'center_id'], 'project_structure_version_center_pk');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_structure_version_center');
        Schema::dropIfExists('project_structure_nodes');
        Schema::dropIfExists('project_structure_versions');
        Schema::dropIfExists('project_structures');
    }
};

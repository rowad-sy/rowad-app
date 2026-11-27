<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('media_plan_centers')) {
            Schema::create('media_plan_centers', function (Blueprint $table) {
                $table->foreignId('media_plan_id')->constrained('media_plans')->cascadeOnDelete();
                $table->foreignId('center_id')->constrained('centers')->cascadeOnDelete();
                $table->timestamps();
                $table->primary(['media_plan_id', 'center_id']);
            });
        }

        if (! Schema::hasColumn('media_plan_events', 'center_id')) {
            Schema::table('media_plan_events', function (Blueprint $table) {
                $table->foreignId('center_id')->nullable()->after('media_plan_id')->constrained('centers')->nullOnDelete();
            });
        }

        if (! Schema::hasIndex('media_plan_events', 'media_events_center_date_time_idx')) {
            Schema::table('media_plan_events', function (Blueprint $table) {
                $table->index(['center_id', 'event_date', 'event_time'], 'media_events_center_date_time_idx');
            });
        }

        // The old unique index is also used by InnoDB to satisfy the media_plan_id FK.
        // Add a replacement index before dropping the unique constraint.
        if (! Schema::hasIndex('media_plan_events', 'media_plan_events_media_plan_id_index')) {
            Schema::table('media_plan_events', function (Blueprint $table) {
                $table->index('media_plan_id', 'media_plan_events_media_plan_id_index');
            });
        }

        if (Schema::hasIndex('media_plan_events', 'media_plan_events_no_conflict')) {
            Schema::table('media_plan_events', function (Blueprint $table) {
                $table->dropUnique('media_plan_events_no_conflict');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasIndex('media_plan_events', 'media_plan_events_no_conflict')) {
            Schema::table('media_plan_events', function (Blueprint $table) {
                $table->unique(['media_plan_id', 'event_date', 'event_time'], 'media_plan_events_no_conflict');
            });
        }

        if (Schema::hasIndex('media_plan_events', 'media_plan_events_media_plan_id_index')) {
            Schema::table('media_plan_events', fn (Blueprint $table) => $table->dropIndex('media_plan_events_media_plan_id_index'));
        }

        if (Schema::hasIndex('media_plan_events', 'media_events_center_date_time_idx')) {
            Schema::table('media_plan_events', fn (Blueprint $table) => $table->dropIndex('media_events_center_date_time_idx'));
        }

        if (Schema::hasColumn('media_plan_events', 'center_id')) {
            Schema::table('media_plan_events', fn (Blueprint $table) => $table->dropConstrainedForeignId('center_id'));
        }

        Schema::dropIfExists('media_plan_centers');
    }
};

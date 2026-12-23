<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('counselling_requests', function (Blueprint $table) {
            if (! Schema::hasColumn('counselling_requests', 'severity_level')) {
                $table->string('severity_level')->default('normal')->after('priority');
            }
            if (! Schema::hasColumn('counselling_requests', 'urgency_flag')) {
                $table->boolean('urgency_flag')->default(false)->after('severity_level');
            }
            if (! Schema::hasColumn('counselling_requests', 'flag_reason')) {
                $table->text('flag_reason')->nullable()->after('urgency_flag');
            }
            if (! Schema::hasColumn('counselling_requests', 'student_urgency')) {
                $table->string('student_urgency')->default('auto')->after('flag_reason');
            }
        });

        // Backfill existing high-priority records so they show urgency flags immediately.
        DB::table('counselling_requests')
            ->where('priority', 'High priority')
            ->update([
                'severity_level' => 'high',
                'urgency_flag' => true,
                'flag_reason' => 'Existing high-priority request flagged for immediate counsellor review.',
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('counselling_requests', function (Blueprint $table) {
            $columns = array_values(array_filter([
                Schema::hasColumn('counselling_requests', 'severity_level') ? 'severity_level' : null,
                Schema::hasColumn('counselling_requests', 'urgency_flag') ? 'urgency_flag' : null,
                Schema::hasColumn('counselling_requests', 'flag_reason') ? 'flag_reason' : null,
                Schema::hasColumn('counselling_requests', 'student_urgency') ? 'student_urgency' : null,
            ]));

            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};

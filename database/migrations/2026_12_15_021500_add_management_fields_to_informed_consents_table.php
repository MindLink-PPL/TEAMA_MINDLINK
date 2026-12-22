<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('informed_consents', function (Blueprint $table) {
            if (! Schema::hasColumn('informed_consents', 'status')) {
                $table->string('status')->default('active')->after('policy_version');
            }
            $table->timestamp('agreed_at')->nullable()->change();
            if (! Schema::hasColumn('informed_consents', 'withdrawn_at')) {
                $table->timestamp('withdrawn_at')->nullable()->after('agreed_at');
            }
            if (! Schema::hasColumn('informed_consents', 'revoked_at')) {
                $table->timestamp('revoked_at')->nullable()->after('withdrawn_at');
            }
            if (! Schema::hasColumn('informed_consents', 'admin_notes')) {
                $table->text('admin_notes')->nullable()->after('revoked_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('informed_consents', function (Blueprint $table) {
            $cols = array_filter(['status', 'withdrawn_at', 'revoked_at', 'admin_notes'], fn ($c) => Schema::hasColumn('informed_consents', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
    }
};
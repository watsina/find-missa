<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Two teams may invite the same person, and only super admins manage the
     * list of teams, so there is no permission for it.
     */
    public function up(): void
    {
        Schema::table('team_invitations', function (Blueprint $table) {
            $table->dropUnique(['email']);
        });

        DB::table('role_permissions')->whereIn('permission', ['teams.read', 'teams.write'])->delete();
    }

    public function down(): void
    {
        Schema::table('team_invitations', function (Blueprint $table) {
            $table->unique('email');
        });
    }
};

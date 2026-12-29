<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const array INDEXES = ['role_id' => 'admin_users_role_id_index', 'last_login_at' => 'admin_users_last_login_at_index'];

    public function up(): void
    {
        foreach (self::INDEXES as $column => $index) {
            if (! Schema::hasIndex('admin_users', [$column])) {
                Schema::table('admin_users', fn (Blueprint $table) => $table->index($column, $index));
            }
        }
    }

    public function down(): void
    {
        foreach (self::INDEXES as $index) {
            if (Schema::hasIndex('admin_users', $index)) {
                Schema::table('admin_users', fn (Blueprint $table) => $table->dropIndex($index));
            }
        }
    }
};

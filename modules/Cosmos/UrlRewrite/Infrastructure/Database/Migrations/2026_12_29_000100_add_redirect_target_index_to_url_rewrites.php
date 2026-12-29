<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const string INDEX = 'url_rewrites_redirect_to_index';

    public function up(): void
    {
        if (Schema::hasIndex('url_rewrites', ['redirect_to'])) {
            return;
        }

        // Up to 2048 characters: too long for a whole B-tree entry on PostgreSQL and MySQL.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement(sprintf('create index %s on %surl_rewrites (redirect_to(191))', self::INDEX, DB::getTablePrefix()));

            return;
        }

        Schema::table('url_rewrites', function (Blueprint $table): void {
            $table->index('redirect_to', self::INDEX, DB::getDriverName() === 'pgsql' ? 'hash' : null);
        });
    }

    public function down(): void
    {
        Schema::table('url_rewrites', fn (Blueprint $table) => $table->dropIndex(self::INDEX));
    }
};

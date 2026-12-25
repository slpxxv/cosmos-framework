<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('config_values', function (Blueprint $table): void {
            $table->id();
            $table->string('scope', 32)->default('default');
            $table->string('scope_id', 64)->default('0');
            $table->string('path', 255);
            $table->text('value')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unique(['scope', 'scope_id', 'path']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('config_values');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('url_rewrites', function (Blueprint $table): void {
            $table->id();
            $table->string('path', 191)->unique();
            $table->string('entity_type', 64)->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->string('redirect_to', 2048)->nullable();
            $table->unsignedSmallInteger('status')->default(301);
            $table->timestamps();
            $table->unique(['entity_type', 'entity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('url_rewrites');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('translations', function (Blueprint $table): void {
            $table->id();
            $table->string('locale', 8);
            // A phrase can be longer than an index allows.
            $table->char('phrase_hash', 64);
            $table->text('phrase');
            $table->text('value');
            $table->timestamps();
            $table->unique(['locale', 'phrase_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('translations');
    }
};

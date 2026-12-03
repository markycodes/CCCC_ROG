<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessments', function (Blueprint $table): void {
            $table->id();
            $table->string('term', 20);
            $table->string('category', 30);
            $table->string('title', 120);
            $table->decimal('max_score', 8, 2);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
            $table->unique(['term', 'title']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessments');
    }
};

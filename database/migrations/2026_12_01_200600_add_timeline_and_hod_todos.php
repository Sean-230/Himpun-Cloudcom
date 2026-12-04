<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('timeline_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proker_id')->constrained()->cascadeOnDelete();
            $table->string('title', 150);
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->text('detail')->nullable();
            $table->timestamps();

            $table->index(['proker_id', 'starts_on']);
        });

        Schema::table('tasks', function (Blueprint $table) {
            // Marks a to-do the HOD added on top of the Koordinator's list.
            $table->boolean('from_hod')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn('from_hod');
        });
        Schema::dropIfExists('timeline_items');
    }
};

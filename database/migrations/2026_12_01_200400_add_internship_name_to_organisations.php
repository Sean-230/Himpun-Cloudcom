<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Empty means the plain label "Internship"; a cabinet may brand it (for example "Pulse").
        Schema::table('organisations', fn (Blueprint $table) => $table->string('internship_name', 40)->nullable());
    }

    public function down(): void
    {
        Schema::table('organisations', fn (Blueprint $table) => $table->dropColumn('internship_name'));
    }
};

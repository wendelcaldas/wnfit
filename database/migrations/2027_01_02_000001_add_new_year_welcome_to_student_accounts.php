<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_accounts', fn (Blueprint $table) => $table->timestamp('welcome_2027_seen_at')->nullable());
    }

    public function down(): void
    {
        Schema::table('student_accounts', fn (Blueprint $table) => $table->dropColumn('welcome_2027_seen_at'));
    }
};

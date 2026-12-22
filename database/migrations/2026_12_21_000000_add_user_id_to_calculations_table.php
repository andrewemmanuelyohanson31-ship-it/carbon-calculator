<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('calculations', function (Blueprint $table) {
            // optional owner: null = anonymous calculation (owned by the visitor_id cookie)
            $table->foreignId('user_id')->nullable()->after('visitor_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('calculations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
    }
};

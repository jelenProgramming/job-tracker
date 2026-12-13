<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('application_events', function (Blueprint $table) {
            $table->text('note')->change(); // notes validate up to 500 chars, varchar(255) rejected them on postgres
        });
    }

    public function down(): void
    {
        Schema::table('application_events', function (Blueprint $table) {
            $table->string('note')->change();
        });
    }
};

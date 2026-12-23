<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('admin', function (Blueprint $table) {
            $table->integer('IDA')->autoIncrement()->primary();
            $table->string('Username', 25);
            $table->string('Password', 255);
            $table->string('Telp', 25);
            $table->string('Email', 100);
            $table->enum('Hak', ['Admin', 'Petugas']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admin');
    }
};

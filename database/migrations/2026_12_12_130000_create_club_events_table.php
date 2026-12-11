<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('club_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('club_id')->constrained()->onDelete('cascade');
            $table->foreignId('creator_id')->constrained('users')->onDelete('cascade');
            $table->string('title');
            $table->text('description')->nullable();
            $table->dateTime('starts_at');
            $table->string('location_name');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('distance_km', 6, 2)->nullable();
            $table->string('pace_note')->nullable();
            $table->string('status')->default('scheduled'); // scheduled, cancelled
            $table->timestamps();

            $table->index(['club_id', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('club_events');
    }
};

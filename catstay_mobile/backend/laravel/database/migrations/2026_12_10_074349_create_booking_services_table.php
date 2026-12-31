<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_services', function (Blueprint $table) {
            $table->id();

            $table->foreignId('booking_id')
                ->constrained('bookings')
                ->cascadeOnDelete();

            $table->foreignId('additional_service_id')
                ->constrained('additional_services')
                ->restrictOnDelete();

            $table->unsignedInteger('price');
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedBigInteger('subtotal');

            $table->unique([
                'booking_id',
                'additional_service_id'
            ]);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_services');
    }
};

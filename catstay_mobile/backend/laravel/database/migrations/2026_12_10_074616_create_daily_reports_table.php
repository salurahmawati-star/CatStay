<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_reports', function (Blueprint $table) {
            $table->id();

            $table->foreignId('booking_id')
                ->constrained('bookings')
                ->restrictOnDelete();

            $table->date('report_date');

            $table->string('health');
            $table->string('food');
            $table->string('drink');
            $table->string('activity');
            $table->string('cleanliness');

            $table->text('notes')->nullable();
            $table->string('photo')->nullable();

            $table->unique([
                'booking_id',
                'report_date'
            ]);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_reports');
    }
};

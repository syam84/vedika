<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('halls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('venue_id');
            $table->string('name');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->unsignedInteger('max_capacity');
            $table->unsignedInteger('min_guests')->default(0);
            $table->string('space_type', 20)->default('indoor'); // indoor | outdoor | semi_outdoor
            $table->decimal('base_price', 12, 2)->default(0);
            $table->string('pricing_type', 20)->default('session'); // session | hourly
            $table->decimal('hourly_rate', 12, 2)->nullable();
            $table->json('facilities')->nullable();
            $table->unsignedSmallInteger('setup_minutes')->default(60);
            $table->unsignedSmallInteger('cleanup_minutes')->default(60);
            $table->json('operating_hours')->nullable();
            $table->json('booking_rules')->nullable(); // sessions, notice days, multipliers
            $table->string('status', 20)->default('active');
            $table->timestamps();

            // A hall must belong to a venue of the SAME organization.
            $table->foreign(['venue_id', 'organization_id'])
                ->references(['id', 'organization_id'])->on('venues')->cascadeOnDelete();

            $table->unique(['venue_id', 'slug']);
            $table->unique(['id', 'venue_id']); // target for bookings composite FK
            $table->index(['venue_id', 'status']);
            $table->index(['organization_id', 'status', 'space_type', 'max_capacity']);
        });

        Schema::create('hall_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hall_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('caption')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['hall_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hall_images');
        Schema::dropIfExists('halls');
    }
};

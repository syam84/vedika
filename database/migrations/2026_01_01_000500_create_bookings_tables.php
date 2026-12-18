<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 30)->unique();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('venue_id');
            $table->unsignedBigInteger('hall_id');
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('event_type_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('package_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('source', 20)->default('admin'); // website | admin | phone | walk_in
            $table->string('status', 20)->default('requested');
            $table->date('event_date');
            $table->string('session', 30)->nullable();
            $table->dateTime('start_at');
            $table->dateTime('end_at');
            // start/end widened by the hall's setup & cleanup buffers — used for conflict checks.
            $table->dateTime('block_start_at');
            $table->dateTime('block_end_at');
            $table->unsignedInteger('guests');
            $table->dateTime('hold_expires_at')->nullable();
            $table->decimal('hall_amount', 12, 2)->default(0);
            $table->decimal('package_amount', 12, 2)->default(0);
            $table->decimal('discount', 12, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->text('customer_notes')->nullable();
            $table->text('internal_notes')->nullable();
            $table->dateTime('confirmed_at')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('cancelled_at')->nullable();
            $table->string('cancellation_reason')->nullable();
            $table->timestamps();

            // Integrity: booking.venue belongs to booking.organization; booking.hall belongs to booking.venue.
            $table->foreign(['venue_id', 'organization_id'])->references(['id', 'organization_id'])->on('venues');
            $table->foreign(['hall_id', 'venue_id'])->references(['id', 'venue_id'])->on('halls');

            $table->index(['hall_id', 'status', 'block_start_at', 'block_end_at'], 'bookings_hall_availability_idx');
            $table->index(['organization_id', 'venue_id', 'event_date']);
            $table->index(['organization_id', 'status']);
        });

        // Run-sheet items inside a booking (muhurtham, sadya, reception …).
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('venue_id');
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->dateTime('start_at');
            $table->dateTime('end_at')->nullable();
            $table->string('coordinator')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('planned'); // planned | done
            $table->timestamps();

            $table->foreign(['venue_id', 'organization_id'])->references(['id', 'organization_id'])->on('venues');
            $table->index(['booking_id', 'start_at']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('venue_id');
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('type', 20)->default('advance'); // advance | installment | final | refund
            $table->string('method', 20)->default('upi');   // cash | upi | card | bank_transfer | cheque
            $table->string('reference')->nullable();
            $table->dateTime('paid_at');
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign(['venue_id', 'organization_id'])->references(['id', 'organization_id'])->on('venues');
            $table->index(['organization_id', 'venue_id', 'paid_at']);
            $table->index('booking_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('events');
        Schema::dropIfExists('bookings');
    }
};

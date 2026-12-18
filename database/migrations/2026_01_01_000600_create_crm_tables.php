<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enquiries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('venue_id');
            $table->foreignId('hall_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('event_type_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone', 30);
            $table->date('event_date')->nullable();
            $table->unsignedInteger('guests')->nullable();
            $table->text('message')->nullable();
            $table->string('source', 20)->default('website'); // website | phone | walk_in | referral
            $table->string('status', 20)->default('new');     // new | contacted | converted | lost
            $table->dateTime('follow_up_at')->nullable();
            $table->timestamps();

            $table->foreign(['venue_id', 'organization_id'])->references(['id', 'organization_id'])->on('venues');
            $table->index(['organization_id', 'venue_id', 'status']);
        });

        // Client communication log (calls, WhatsApp, emails, notes).
        Schema::create('communications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('venue_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('enquiry_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('channel', 20)->default('note');      // call | email | whatsapp | sms | meeting | note | system
            $table->string('direction', 20)->default('internal'); // inbound | outbound | internal
            $table->string('subject')->nullable();
            $table->text('body');
            $table->timestamps();

            $table->index('booking_id');
            $table->index('enquiry_id');
            $table->index(['organization_id', 'customer_id']);
        });

        Schema::create('blocked_dates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('venue_id');
            $table->foreignId('hall_id')->nullable()->constrained()->cascadeOnDelete(); // null = whole venue
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->foreign(['venue_id', 'organization_id'])->references(['id', 'organization_id'])->on('venues')->cascadeOnDelete();
            $table->index(['venue_id', 'hall_id', 'starts_at', 'ends_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blocked_dates');
        Schema::dropIfExists('communications');
        Schema::dropIfExists('enquiries');
    }
};

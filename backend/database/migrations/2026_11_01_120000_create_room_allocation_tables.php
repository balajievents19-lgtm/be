<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_allocation_number_sequences', function (Blueprint $table): void {
            $table->unsignedSmallInteger('year')->primary();
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
        });

        Schema::create('room_hotels', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('address')->nullable();
            $table->string('contact_person')->nullable();
            $table->string('contact_number', 30)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('name');
        });

        Schema::create('room_hotel_rooms', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('hotel_id')->constrained('room_hotels')->restrictOnDelete();
            $table->string('room_number', 50);
            $table->string('floor', 50)->nullable();
            $table->string('room_type', 50)->default('standard');
            $table->unsignedSmallInteger('bed_capacity')->default(2);
            $table->unsignedSmallInteger('extra_bed_capacity')->default(0);
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['hotel_id', 'room_number']);
            $table->index(['hotel_id', 'is_active']);
        });

        Schema::create('room_events', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('reference_number', 80)->nullable();
            $table->date('arrival_date')->nullable();
            $table->date('departure_date')->nullable();
            $table->string('status', 20)->default('draft');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('name');
            $table->index('status');
            $table->index('reference_number');
        });

        Schema::create('room_event_hotels', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('event_id')->constrained('room_events')->restrictOnDelete();
            $table->foreignId('hotel_id')->constrained('room_hotels')->restrictOnDelete();
            $table->unsignedInteger('rooms_reserved')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['event_id', 'hotel_id']);
        });

        Schema::create('room_event_staff', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('event_id')->constrained('room_events')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->boolean('can_manage')->default(false);
            $table->timestamps();

            $table->unique(['event_id', 'user_id']);
            $table->index('user_id');
        });

        Schema::create('room_event_guests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('event_id')->constrained('room_events')->restrictOnDelete();
            $table->string('name');
            $table->string('mobile', 30)->nullable();
            $table->string('family_group_name')->nullable();
            $table->string('guest_reference_id', 80)->nullable();
            $table->string('guest_type', 20)->default('family');
            $table->unsignedSmallInteger('male_count')->default(0);
            $table->unsignedSmallInteger('female_count')->default(0);
            $table->unsignedSmallInteger('adult_count')->nullable();
            $table->unsignedSmallInteger('child_count')->nullable();
            $table->unsignedSmallInteger('total_persons')->default(1);
            $table->string('sharing_preference', 30)->default('own_family');
            $table->date('arrival_date')->nullable();
            $table->date('departure_date')->nullable();
            $table->text('special_instructions')->nullable();
            $table->text('notes')->nullable();
            $table->string('allocation_status', 30)->default('not_allocated');
            $table->boolean('key_handed_over')->default(false);
            $table->boolean('id_checked')->default(false);
            $table->string('import_fingerprint', 64)->nullable();
            $table->boolean('missing_mobile_warning')->default(false);
            $table->boolean('count_inconsistency')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['event_id', 'name']);
            $table->index(['event_id', 'mobile']);
            $table->index(['event_id', 'family_group_name']);
            $table->index(['event_id', 'guest_reference_id']);
            $table->index(['event_id', 'allocation_status']);
            $table->index('import_fingerprint');
        });

        Schema::create('room_allocations', function (Blueprint $table): void {
            $table->id();
            $table->string('allocation_reference', 30)->unique();
            $table->foreignId('event_id')->constrained('room_events')->restrictOnDelete();
            $table->foreignId('guest_id')->constrained('room_event_guests')->restrictOnDelete();
            $table->date('stay_from')->nullable();
            $table->date('stay_to')->nullable();
            $table->unsignedSmallInteger('total_persons')->default(0);
            $table->string('status', 20)->default('active');
            $table->boolean('sharing_confirmed')->default(false);
            $table->boolean('manager_approval_required')->default(false);
            $table->timestamp('manager_approved_at')->nullable();
            $table->foreignId('manager_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('approval_reason')->nullable();
            $table->text('change_reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['event_id', 'guest_id', 'status']);
            $table->index(['guest_id', 'status']);
        });

        Schema::create('room_allocation_rooms', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('allocation_id')->constrained('room_allocations')->cascadeOnDelete();
            $table->foreignId('hotel_id')->constrained('room_hotels')->restrictOnDelete();
            $table->foreignId('room_id')->constrained('room_hotel_rooms')->restrictOnDelete();
            $table->unsignedSmallInteger('persons_assigned')->default(1);
            $table->unsignedSmallInteger('extra_beds')->default(0);
            $table->unsignedSmallInteger('male_count')->default(0);
            $table->unsignedSmallInteger('female_count')->default(0);
            $table->timestamps();

            $table->unique(['allocation_id', 'room_id']);
            $table->index(['room_id', 'hotel_id']);
        });

        Schema::create('room_allocation_audits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('event_id')->constrained('room_events')->cascadeOnDelete();
            $table->foreignId('guest_id')->nullable()->constrained('room_event_guests')->nullOnDelete();
            $table->foreignId('allocation_id')->nullable()->constrained('room_allocations')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 50);
            $table->json('payload')->nullable();
            $table->text('reason')->nullable();
            $table->timestamps();

            $table->index(['event_id', 'created_at']);
            $table->index('allocation_id');
        });

        Schema::create('room_allocation_receipts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('allocation_id')->constrained('room_allocations')->restrictOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->string('status', 20)->default('current');
            $table->text('message_text');
            $table->string('whatsapp_status', 30)->default('not_prepared');
            $table->timestamp('whatsapp_opened_at')->nullable();
            $table->timestamp('marked_sent_at')->nullable();
            $table->foreignId('marked_sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('superseded_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['allocation_id', 'version']);
            $table->index(['allocation_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_allocation_receipts');
        Schema::dropIfExists('room_allocation_audits');
        Schema::dropIfExists('room_allocation_rooms');
        Schema::dropIfExists('room_allocations');
        Schema::dropIfExists('room_event_guests');
        Schema::dropIfExists('room_event_staff');
        Schema::dropIfExists('room_event_hotels');
        Schema::dropIfExists('room_events');
        Schema::dropIfExists('room_hotel_rooms');
        Schema::dropIfExists('room_hotels');
        Schema::dropIfExists('room_allocation_number_sequences');
    }
};

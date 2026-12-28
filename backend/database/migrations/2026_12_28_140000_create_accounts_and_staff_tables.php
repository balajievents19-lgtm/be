<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table): void {
            $table->dropForeign(['source_estimate_id']);
            $table->dropUnique(['source_estimate_id']);
        });

        Schema::table('invoices', function (Blueprint $table): void {
            $table->unsignedBigInteger('source_estimate_id')->nullable()->change();
            $table->string('source_estimate_number', 20)->nullable()->change();
            $table->foreign('source_estimate_id')->references('id')->on('estimates')->restrictOnDelete();
            $table->unique('source_estimate_id');
        });

        Schema::create('vendors', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('payable_bills', function (Blueprint $table): void {
            $table->id();
            $table->string('number', 30)->unique();
            $table->foreignId('vendor_id')->constrained('vendors')->restrictOnDelete();
            $table->date('bill_date');
            $table->string('vendor_bill_number')->nullable();
            $table->string('description')->nullable();
            $table->decimal('amount', 12, 2);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->decimal('balance', 12, 2);
            $table->string('status', 20)->default('unpaid');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'bill_date']);
        });

        Schema::create('payable_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payable_bill_id')->constrained('payable_bills')->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('method', 30);
            $table->date('payment_date');
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('staff_members', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('phone', 30)->nullable();
            $table->string('role_title')->nullable();
            $table->string('wage_type', 20);
            $table->decimal('wage_amount', 12, 2);
            $table->date('joined_on')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('staff_attendances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('staff_member_id')->constrained('staff_members')->cascadeOnDelete();
            $table->date('work_date');
            $table->string('status', 20);
            $table->time('in_time')->nullable();
            $table->time('out_time')->nullable();
            $table->string('notes')->nullable();
            $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['staff_member_id', 'work_date']);
        });

        Schema::create('staff_salary_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('staff_member_id')->constrained('staff_members')->restrictOnDelete();
            $table->string('period_type', 20);
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('days_worked', 8, 2)->default(0);
            $table->decimal('amount', 12, 2);
            $table->string('method', 30)->nullable();
            $table->date('paid_on');
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['staff_member_id', 'period_start', 'period_end'], 'staff_salary_period_idx');
        });

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach (['view', 'create', 'update', 'delete'] as $action) {
            Permission::query()->firstOrCreate([
                'name' => "staff.{$action}",
                'guard_name' => 'web',
            ]);
        }

        $superAdmin = Role::query()->where('name', 'Super Admin')->where('guard_name', 'web')->first();
        if ($superAdmin !== null) {
            $superAdmin->givePermissionTo([
                'staff.view',
                'staff.create',
                'staff.update',
                'staff.delete',
            ]);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_salary_payments');
        Schema::dropIfExists('staff_attendances');
        Schema::dropIfExists('staff_members');
        Schema::dropIfExists('payable_payments');
        Schema::dropIfExists('payable_bills');
        Schema::dropIfExists('vendors');

        Schema::table('invoices', function (Blueprint $table): void {
            $table->dropForeign(['source_estimate_id']);
            $table->dropUnique(['source_estimate_id']);
        });

        DB::table('invoices')->whereNull('source_estimate_id')->delete();

        Schema::table('invoices', function (Blueprint $table): void {
            $table->unsignedBigInteger('source_estimate_id')->nullable(false)->change();
            $table->string('source_estimate_number', 20)->nullable(false)->change();
            $table->foreign('source_estimate_id')->references('id')->on('estimates')->restrictOnDelete();
            $table->unique('source_estimate_id');
        });
    }
};

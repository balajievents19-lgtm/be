<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing_number_sequences', function (Blueprint $table): void {
            $table->id();
            $table->string('kind', 20);
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
            $table->unique(['kind', 'year']);
        });

        Schema::create('invoices', function (Blueprint $table): void {
            $table->id();
            $table->string('number', 30)->unique();
            $table->foreignId('source_estimate_id')->unique()->constrained('estimates')->restrictOnDelete();
            $table->string('source_estimate_number', 20);
            $table->string('document_status', 20)->default('issued');
            $table->string('payment_status', 20)->default('unpaid');
            $table->date('invoice_date');
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('customer_name');
            $table->string('customer_mobile', 30);
            $table->string('customer_address')->nullable();
            $table->foreignId('event_type_id')->nullable()->constrained('event_types')->nullOnDelete();
            $table->string('event_name')->nullable();
            $table->string('event_dates')->nullable();
            $table->string('venue')->nullable();
            $table->string('city')->nullable();
            $table->text('payment_terms')->nullable();
            $table->text('payment_schedule')->nullable();
            $table->text('notes')->nullable();
            $table->text('remarks')->nullable();
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('additional_charges', 12, 2)->default(0);
            $table->decimal('tax_rate', 8, 2)->default(0);
            $table->string('tax_label')->nullable();
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('grand_total', 12, 2)->default(0);
            $table->decimal('settled_amount', 12, 2)->default(0);
            $table->decimal('pending_cheque_amount', 12, 2)->default(0);
            $table->decimal('remaining_balance', 12, 2)->default(0);
            $table->string('currency', 10)->default('INR');
            $table->string('issued_company_name')->nullable();
            $table->string('issued_company_tagline')->nullable();
            $table->string('issued_phone')->nullable();
            $table->string('issued_email')->nullable();
            $table->text('issued_address')->nullable();
            $table->string('issued_website')->nullable();
            $table->string('issued_logo_path')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancellation_reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['payment_status', 'invoice_date']);
            $table->index('customer_name');
            $table->index('customer_mobile');
            $table->index('invoice_date');
        });

        Schema::create('invoice_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('qty', 12, 2);
            $table->decimal('rate', 12, 2);
            $table->decimal('days', 8, 2)->nullable();
            $table->string('rate_basis', 20);
            $table->decimal('amount', 12, 2);
            $table->timestamps();
            $table->index(['invoice_id', 'sort_order']);
        });

        Schema::create('invoice_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->restrictOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('kind', 20)->default('payment');
            $table->foreignId('related_payment_id')->nullable()->constrained('invoice_payments')->restrictOnDelete();
            $table->string('client_token', 64)->nullable();
            $table->decimal('amount', 12, 2);
            $table->string('method', 30);
            $table->string('status', 30);
            $table->string('cheque_status', 20)->nullable();
            $table->date('payment_date');
            $table->time('payment_time')->nullable();
            $table->timestamp('recorded_at');
            $table->string('payment_app', 30)->nullable();
            $table->string('utr', 80)->nullable();
            $table->string('payer_name')->nullable();
            $table->string('payer_upi_id')->nullable();
            $table->string('transaction_reference')->nullable();
            $table->string('received_from')->nullable();
            $table->text('cash_denominations')->nullable();
            $table->string('cheque_number', 40)->nullable();
            $table->string('bank_name')->nullable();
            $table->string('branch')->nullable();
            $table->date('cheque_date')->nullable();
            $table->string('account_holder')->nullable();
            $table->string('description')->nullable();
            $table->text('remarks')->nullable();
            $table->string('attachment_path')->nullable();
            $table->decimal('previous_settled_amount', 12, 2)->default(0);
            $table->decimal('new_remaining_balance', 12, 2)->default(0);
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['invoice_id', 'client_token']);
            $table->index(['invoice_id', 'recorded_at']);
            $table->index(['method', 'status']);
        });

        Schema::create('invoice_receipts', function (Blueprint $table): void {
            $table->id();
            $table->string('number', 30)->unique();
            $table->foreignId('invoice_id')->constrained('invoices')->restrictOnDelete();
            $table->foreignId('payment_id')->unique()->constrained('invoice_payments')->restrictOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->date('receipt_date');
            $table->decimal('amount', 12, 2);
            $table->string('amount_in_words');
            $table->string('payment_method', 30);
            $table->string('payment_status', 30);
            $table->decimal('previous_settled_amount', 12, 2)->default(0);
            $table->decimal('new_remaining_balance', 12, 2)->default(0);
            $table->decimal('pending_cheque_amount', 12, 2)->default(0);
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('billing_audits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->foreignId('estimate_id')->nullable()->constrained('estimates')->nullOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained('invoice_payments')->nullOnDelete();
            $table->foreignId('receipt_id')->nullable()->constrained('invoice_receipts')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 40);
            $table->string('reason')->nullable();
            $table->json('changes')->nullable();
            $table->timestamps();
            $table->index(['invoice_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_audits');
        Schema::dropIfExists('invoice_receipts');
        Schema::dropIfExists('invoice_payments');
        Schema::dropIfExists('invoice_lines');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('billing_number_sequences');
    }
};

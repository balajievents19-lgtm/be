<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('room_event_guests', function (Blueprint $table): void {
            $table->string('address', 500)->nullable()->after('mobile');
            $table->string('id_proof_type', 50)->nullable()->after('id_checked');
            $table->string('id_proof_last4', 8)->nullable()->after('id_proof_type');
            $table->string('id_proof_path', 255)->nullable()->after('id_proof_last4');
            $table->timestamp('checked_in_at')->nullable()->after('id_proof_path');
            $table->timestamp('checked_out_at')->nullable()->after('checked_in_at');
        });
    }

    public function down(): void
    {
        Schema::table('room_event_guests', function (Blueprint $table): void {
            $table->dropColumn([
                'address',
                'id_proof_type',
                'id_proof_last4',
                'id_proof_path',
                'checked_in_at',
                'checked_out_at',
            ]);
        });
    }
};

<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(table: $this->table(), callback: function (Blueprint $table): void {
            $table->id();
            $table->string(column: 'owner_type');
            $table->string(column: 'owner_id');
            // A keyed hash, so a code is found without being stored; unique per owner.
            $table->string(column: 'code_hash', length: 64);
            // Only the reversible strategy fills it, encrypted, so the owner can see unused codes again.
            $table->text(column: 'code')->nullable();
            $table->timestamp(column: 'used_at')->nullable();
            $table->timestamps();

            $table->unique(columns: ['owner_type', 'owner_id', 'code_hash'], name: 'otp_recovery_codes_owner_hash_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(table: $this->table());
    }

    private function table(): string
    {
        return config()->string(key: 'laranail.otp.recovery.table', default: 'otp_recovery_codes');
    }
};

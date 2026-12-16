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
            // Strings, not morphs(): the owner's key may be an integer, a UUID or a ULID.
            $table->string(column: 'owner_type');
            $table->string(column: 'owner_id');
            $table->string(column: 'label')->nullable();
            $table->string(column: 'type', length: 8);
            $table->text(column: 'secret');
            $table->string(column: 'algorithm', length: 8);
            $table->unsignedTinyInteger(column: 'digits');
            $table->unsignedSmallInteger(column: 'period');
            $table->unsignedBigInteger(column: 'counter')->default(0);
            $table->timestamp(column: 'confirmed_at')->nullable();
            $table->timestamps();

            $table->index(columns: ['owner_type', 'owner_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(table: $this->table());
    }

    private function table(): string
    {
        return config()->string(key: 'laranail.otp.secrets.table', default: 'otp_secrets');
    }
};

<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $connection = config(key: 'laranail.otp.connection');
        $name = config()->string(key: 'laranail.otp.table', default: 'otps');

        if (Schema::connection($connection)->hasTable(table: $name)) {
            return;
        }

        Schema::connection($connection)->create(table: $name, callback: function (Blueprint $table): void {
            $table->id();
            $table->string(column: 'identifier')->index();
            $table->string(column: 'token');
            $table->timestamp(column: 'expires_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::connection(config(key: 'laranail.otp.connection'))->dropIfExists(table: config()->string(key: 'laranail.otp.table', default: 'otps'));
    }
};

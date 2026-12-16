<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

/*
 * Named to sort after create_otps_table: Laravel runs a package's loaded migrations in
 * filename order, and published copies are timestamped in registration order.
 */
return new class extends Migration
{
    public function up(): void
    {
        $connection = config(key: 'laranail.otp.connection');
        $name = config()->string(key: 'laranail.otp.table', default: 'otps');

        if (Schema::connection($connection)->hasColumn(table: $name, column: 'attempts')) {
            return;
        }

        Schema::connection($connection)->table(table: $name, callback: function (Blueprint $table): void {
            $table->unsignedSmallInteger(column: 'attempts')->default(value: 0)->after(column: 'token');
        });
    }

    public function down(): void
    {
        $connection = config(key: 'laranail.otp.connection');
        $name = config()->string(key: 'laranail.otp.table', default: 'otps');

        if (! Schema::connection($connection)->hasColumn(table: $name, column: 'attempts')) {
            return;
        }

        Schema::connection($connection)->table(table: $name, callback: function (Blueprint $table): void {
            $table->dropColumn(columns: 'attempts');
        });
    }
};

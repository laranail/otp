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
        if (Schema::hasColumn(table: 'otps', column: 'attempts')) {
            return;
        }

        Schema::table(table: 'otps', callback: function (Blueprint $table): void {
            $table->unsignedSmallInteger(column: 'attempts')->default(value: 0)->after(column: 'token');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn(table: 'otps', column: 'attempts')) {
            return;
        }

        Schema::table(table: 'otps', callback: function (Blueprint $table): void {
            $table->dropColumn(columns: 'attempts');
        });
    }
};

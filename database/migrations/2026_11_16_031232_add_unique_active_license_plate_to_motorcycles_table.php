<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A license plate may only be used by one motorcycle that is not
     * soft deleted.
     *
     * The check lived in the form request alone, so two concurrent requests
     * could both pass it. MySQL has no partial index, so the active rows are
     * keyed by a generated column: deleted motorcycles produce NULL, which a
     * unique index allows more than once.
     */
    public function up(): void
    {
        Schema::table('motorcycles', function (Blueprint $table) {
            $table->string('active_license_plate', 20)
                ->nullable()
                ->storedAs('if(`deleted_at` is null, `license_plate`, null)');

            $table->unique('active_license_plate');
        });
    }

    public function down(): void
    {
        Schema::table('motorcycles', function (Blueprint $table) {
            $table->dropUnique(['active_license_plate']);
            $table->dropColumn('active_license_plate');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A mechanic may only hold one active assignment per work order.
     *
     * The check lived in the action alone, so two concurrent assignments
     * could both pass it. MySQL has no partial index, so the active rows are
     * keyed by a generated column: released assignments produce NULL, which
     * a unique index allows more than once.
     */
    public function up(): void
    {
        Schema::table('service_order_mechanics', function (Blueprint $table) {
            $table->string('active_assignment_key', 40)
                ->nullable()
                ->storedAs("if(`unassigned_at` is null, concat(`service_order_id`, ':', `mechanic_id`), null)");

            $table->unique('active_assignment_key');
        });
    }

    public function down(): void
    {
        Schema::table('service_order_mechanics', function (Blueprint $table) {
            $table->dropUnique(['active_assignment_key']);
            $table->dropColumn('active_assignment_key');
        });
    }
};

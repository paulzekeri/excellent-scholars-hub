<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The school chooses which classes appear under "Some of our classes" on the
 * landing page.
 *
 * This is deliberately separate from `is_active`: `is_active` says whether the
 * class is running (it also feeds the admissions/class pickers), while
 * `show_on_landing` only controls the public website. That way a class can be
 * switched off the landing page without being closed.
 *
 * Default off: no class is advertised until an administrator/CEO switches it on
 * from Admin → Classes.
 */
class AddShowOnLandingToClassesTable extends Migration
{
    public function up()
    {
        Schema::table('classes', function (Blueprint $table) {
            $table->boolean('show_on_landing')->default(false)->after('is_active')
                ->comment('Show this class in the landing page class list (off until switched on)');
            $table->index('show_on_landing');
        });
    }

    public function down()
    {
        Schema::table('classes', function (Blueprint $table) {
            $table->dropIndex(['show_on_landing']);
            $table->dropColumn('show_on_landing');
        });
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Class times are stored on the school clock (config('app.timezone')). Each
 * member may keep their own timezone so those times are shown on the clock they
 * actually live by: a 1:00 pm lesson in Lagos reads 7:00 am in Toronto.
 *
 * A blank value means "automatic" — the browser-detected timezone, falling back
 * to the school clock.
 */
class AddTimezoneToUsersTable extends Migration
{
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('timezone', 64)->nullable()->after('email');
        });
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('timezone');
        });
    }
}

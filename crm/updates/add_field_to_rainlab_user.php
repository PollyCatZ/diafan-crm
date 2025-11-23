<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Schema\Blueprint;
use October\Rain\Database\Updates\Migration;

class AddFieldToRainlabUser extends Migration
{
    public function up()
    {
        Schema::table('users', function(Blueprint $table) {
            $table->tinyInteger('type')->default(0);
            $table->string('phone')->nullable(false);
            $table->unsignedInteger('company_id')->nullable();
            $table->integer('percent')->default(0);
        });
    }

    public function down()
    {
        Schema::dropIfExists('users');
    }
}
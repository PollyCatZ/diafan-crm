<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateWmsCrmTest extends Migration
{
    public function up()
    {
        Schema::table('users', function($table)
        {
            $table->string('phone')->nullable()->change();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('users');
    }
}
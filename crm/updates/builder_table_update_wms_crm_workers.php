<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateWmsCrmWorkers extends Migration
{
    public function up()
    {
        Schema::table('wms_crm_workers', function($table)
        {
            $table->integer('company_id')->nullable()->unsigned();
            $table->boolean('gender')->unsigned(false)->change();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('wms_crm_workers');
    }
}

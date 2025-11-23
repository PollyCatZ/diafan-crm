<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateWmsCrmPayments3 extends Migration
{
    public function up()
    {
        Schema::table('wms_crm_payments', function($table)
        {
            $table->smallInteger('bonus')->unsigned()->default(0);
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('wms_crm_payments');
    }
}

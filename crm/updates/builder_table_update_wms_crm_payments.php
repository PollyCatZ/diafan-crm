<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateWmsCrmPayments extends Migration
{
    public function up()
    {
        Schema::table('wms_crm_payments', function($table)
        {
            $table->smallInteger('status')->default(0);
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('wms_crm_payments');
    }
}

<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateWmsCrmPayments4 extends Migration
{
    public function up()
    {
        Schema::table('wms_crm_payments', function($table)
        {
            $table->smallInteger('bonus')->nullable()->unsigned(false)->default(null)->change();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('wms_crm_payments');
    }
}

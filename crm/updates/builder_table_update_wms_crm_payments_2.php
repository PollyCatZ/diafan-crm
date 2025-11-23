<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateWmsCrmPayments2 extends Migration
{
    public function up()
    {
        Schema::table('wms_crm_payments', function($table)
        {
            $table->text('note')->nullable()->change();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('wms_crm_payments');
    }
}

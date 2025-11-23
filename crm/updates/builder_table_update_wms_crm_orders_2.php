<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateWmsCrmOrders2 extends Migration
{
    public function up()
    {
        Schema::table('wms_crm_orders', function($table)
        {
            $table->string('email', 191)->change();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('wms_crm_orders');
    }
}

<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateWmsCrmOrders3 extends Migration
{
    public function up()
    {
        Schema::table('wms_crm_orders', function($table)
        {
            $table->dropColumn('is_active');
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('wms_crm_orders');
    }
}

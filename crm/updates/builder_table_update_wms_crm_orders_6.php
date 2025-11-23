<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateWmsCrmOrders6 extends Migration
{
    public function up()
    {
        Schema::table('wms_crm_orders', function($table)
        {
            $table->string('phone')->change();
            $table->renameColumn('type_id', 'payment_type');
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('wms_crm_orders');
    }
}

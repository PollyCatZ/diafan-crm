<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateWmsCrmOrderDetails3 extends Migration
{
    public function up()
    {
        Schema::table('wms_crm_order_details', function($table)
        {
            $table->integer('order_id')->nullable()->unsigned();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('wms_crm_order_details');
    }
}

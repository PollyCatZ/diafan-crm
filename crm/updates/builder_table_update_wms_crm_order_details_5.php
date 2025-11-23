<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateWmsCrmOrderDetails5 extends Migration
{
    public function up()
    {
        Schema::table('wms_crm_order_details', function($table)
        {
            $table->boolean('send_client')->default(0);
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('wms_crm_order_details');
    }
}

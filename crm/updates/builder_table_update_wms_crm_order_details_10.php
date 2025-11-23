<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateWmsCrmOrderDetails10 extends Migration
{
    public function up()
    {
        Schema::table('wms_crm_order_details', function($table)
        {
            $table->integer('for_worker')->nullable(false)->unsigned(false)->default(0)->change();
            $table->integer('for_client')->nullable(false)->unsigned(false)->default(0)->change();
            $table->integer('min_amount')->nullable(false)->unsigned(false)->default(0)->change();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('wms_crm_order_details');
    }
}

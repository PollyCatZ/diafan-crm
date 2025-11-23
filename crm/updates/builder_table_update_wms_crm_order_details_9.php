<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateWmsCrmOrderDetails9 extends Migration
{
    public function up()
    {
        Schema::table('wms_crm_order_details', function($table)
        {
            $table->decimal('min_amount', 10, 0)->nullable(false)->default(0)->change();
            $table->integer('min_hours')->nullable(false)->default(0)->change();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('wms_crm_order_details');
    }
}

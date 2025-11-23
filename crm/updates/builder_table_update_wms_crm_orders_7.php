<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateWmsCrmOrders7 extends Migration
{
    public function up()
    {
        Schema::table('wms_crm_orders', function($table)
        {
            $table->integer('company_id')->nullable()->unsigned();
        });
    }
    
    public function down()
    {
        Schema::table('wms_crm_orders', function($table)
        {
            $table->dropColumn('company_id');
        });
    }
}

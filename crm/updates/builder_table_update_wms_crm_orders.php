<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateWmsCrmOrders extends Migration
{
    public function up()
    {
        Schema::table('wms_crm_orders', function($table)
        {
            $table->string('name');
            $table->dateTime('required_at');
            $table->boolean('status')->unsigned(false)->change();
            $table->renameColumn('brigadier_id', 'type_id');
            $table->dropColumn('comment');
            $table->dropColumn('payment_comment');
            $table->dropColumn('service_id');
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('wms_crm_orders');
    }
}

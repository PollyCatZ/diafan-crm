<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateWmsCrmOrderReviews2 extends Migration
{
    public function up()
    {
        Schema::table('wms_crm_order_reviews', function($table)
        {
            $table->integer('order_id')->nullable()->change();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('wms_crm_order_reviews');
    }
}

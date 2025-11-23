<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateWmsCrmOrderReviews extends Migration
{
    public function up()
    {
        Schema::rename('wms_crm_order_review', 'wms_crm_order_reviews');
    }
    
    public function down()
    {
        Schema::dropIfExists('wms_crm_order_reviews');
    }
}

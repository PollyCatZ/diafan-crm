<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateWmsCrmOrderReview extends Migration
{
    public function up()
    {
        Schema::create('wms_crm_order_review', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->text('text')->nullable();
            $table->boolean('status');
            $table->integer('order_id')->unsigned();
            
            $table->timestamps();
            $table->softDeletes();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('wms_crm_order_review');
    }
}
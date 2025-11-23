<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateWmsCrmOrderWorkers extends Migration
{
    public function up()
    {
        Schema::create('wms_crm_order_workers', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->integer('order_id')->nullable()->unsigned();
            $table->integer('worker_id')->nullable()->unsigned();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('wms_crm_order_workers');
    }
}

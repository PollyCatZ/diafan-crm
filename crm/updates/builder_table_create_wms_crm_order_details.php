<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateWmsCrmOrderDetails extends Migration
{
    public function up()
    {
        Schema::create('wms_crm_order_details', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->string('note');
            $table->string('payment_note');
            $table->integer('service_id')->nullable()->unsigned();
            $table->string('email');
            $table->text('addition_ids');
            $table->double('for_worker', 10, 0);
            $table->double('for_client', 10, 0);
            $table->double('min_amount', 10, 0);
            $table->double('min_hours', 10, 0);
            $table->integer('brigadier_id')->nullable()->unsigned();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('wms_crm_order_details');
    }
}

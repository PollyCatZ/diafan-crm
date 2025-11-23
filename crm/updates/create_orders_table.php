<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Schema\Blueprint;
use October\Rain\Database\Updates\Migration;

class CreateOrdersTable extends Migration
{
    public function up()
    {
        Schema::create('wms_crm_orders', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->increments('id');
            $table->boolean('is_active')->default(1);
            $table->unsignedTinyInteger('status')->default(0);
            $table->unsignedInteger('phone')->nullable();
            $table->text('comment');
            $table->text('payment_comment');
            $table->string('email');
            $table->unsignedInteger('brigadier_id')->nullable();
            $table->unsignedInteger('service_id');
            $table->softDeletes();
            $table->timestamps();
        });
    }


    public function down()
    {
        Schema::dropIfExists('wms_crm_orders');
    }
}
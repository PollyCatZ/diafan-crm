<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Schema\Blueprint;
use October\Rain\Database\Updates\Migration;

class CreatePaymentsTable extends Migration
{
    public function up()
    {
        Schema::create('wms_crm_payments', function(Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->increments('id');
            $table->integer('amount')->nullable();
            $table->integer('order_id')->unsigned()->nullable();
            $table->tinyInteger('type')->nullable(false);
            $table->tinyInteger('transaction_type')->nullable();
            $table->text('note');
            $table->integer('worker_id')->unsigned()->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down()
    {
        Schema::dropIfExists('wms_crm_payments');
    }
}
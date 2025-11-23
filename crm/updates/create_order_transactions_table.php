<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Schema\Blueprint;
use October\Rain\Database\Updates\Migration;

class CreateOrderTransactionsTable extends Migration
{
    public function up()
    {
        Schema::create('wms_crm_order_transactions', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->increments('id');
            $table->timestamps();
            $table->string('partner_id')->nullable();
            $table->string('company_id')->nullable();
            $table->string('hex')->nullable();
        });
    }

    public function down()
    {
        Schema::dropIfExists('wms_crm_order_transactions');
    }
}

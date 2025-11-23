<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateWmsCrmOrderDetails4 extends Migration
{
    public function up()
    {
        Schema::table('wms_crm_order_details', function($table)
        {
            $table->string('note', 191)->nullable()->change();
            $table->string('payment_note', 191)->nullable()->change();
            $table->string('email', 191)->nullable()->change();
            $table->text('requires')->nullable()->change();
            $table->decimal('for_worker', 10, 0)->nullable(false)->unsigned(false)->default(0)->change();
            $table->decimal('for_client', 10, 0)->nullable(false)->unsigned(false)->default(0)->change();
            $table->decimal('min_amount', 10, 0)->nullable(false)->unsigned(false)->default(0)->change();
            $table->integer('min_hours')->nullable()->unsigned(false)->default(null)->change();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('wms_crm_order_details');
    }
}

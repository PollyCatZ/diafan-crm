<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateWmsCrmPartnerServices extends Migration
{
    public function up()
    {
        Schema::create('wms_crm_partner_services', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->integer('partner_id')->nullable();
            $table->string('service')->nullable();
            $table->integer('price')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('wms_crm_partner_services');
    }
}

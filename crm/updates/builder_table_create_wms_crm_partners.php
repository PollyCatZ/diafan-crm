<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateWmsCrmPartners extends Migration
{
    public function up()
    {
        Schema::create('wms_crm_partners', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->string('title')->nullable();
            $table->string('inn')->nullable();
            $table->string('kpp')->nullable();
            $table->string('legal_address')->nullable();
            $table->string('rs_ks')->nullable();
            $table->string('bik')->nullable();
            $table->string('actual_address')->nullable();
            $table->integer('company_id')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('wms_crm_partners');
    }
}

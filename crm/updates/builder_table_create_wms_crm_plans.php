<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateWmsCrmPlans extends Migration
{
    public function up()
    {
        Schema::create('wms_crm_plans', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->integer('worker_id')->nullable()->unsigned();
            $table->dateTime('required_at');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->smallInteger('status')->unsigned();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('wms_crm_plans');
    }
}

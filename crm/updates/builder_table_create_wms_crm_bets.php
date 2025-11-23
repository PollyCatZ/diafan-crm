<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateWmsCrmBets extends Migration
{
    public function up()
    {
        Schema::create('wms_crm_bets', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->double('client', 10, 0);
            $table->double('worker', 10, 0);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->integer('company_id')->nullable()->unsigned();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('wms_crm_bets');
    }
}

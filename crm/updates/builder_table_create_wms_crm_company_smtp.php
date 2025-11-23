<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateWmsCrmCompanySmtp extends Migration
{
    public function up()
    {
        Schema::create('wms_crm_company_smtp', function($table)
        {
            $table->engine = 'InnoDB';
            $table->bigIncrements('id')->unsigned();
            $table->string('host')->nullable();
            $table->string('login')->nullable();
            $table->string('password')->nullable();
            $table->integer('port')->nullable();
            $table->string('secure')->nullable();
            $table->bigInteger('company_id')->nullable()->unsigned();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('wms_crm_company_smtp');
    }
}

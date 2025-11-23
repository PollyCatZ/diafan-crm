<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateWmsCrmCompanies extends Migration
{
    public function up()
    {
        Schema::table('wms_crm_companies', function($table)
        {
            $table->string('inn')->nullable();
            $table->string('kpp')->nullable();
            $table->string('legal_address')->nullable();
            $table->string('rs_ks')->nullable();
            $table->string('bik')->nullable();
            $table->string('actual_address')->nullable();
            $table->boolean('with_nds')->default(0);
            $table->text('sh_contract')->nullable();
            $table->text('sh_doc')->nullable();
            $table->text('sh_bill')->nullable();
            $table->text('sh_debt')->nullable();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('wms_crm_companies');
    }
}

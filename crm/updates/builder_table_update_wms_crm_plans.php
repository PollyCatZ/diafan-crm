<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateWmsCrmPlans extends Migration
{
    public function up()
    {
        Schema::table('wms_crm_plans', function($table)
        {
            $table->date('required_at')->nullable(false)->unsigned(false)->default(null)->change();
        });
    }
    
    public function down()
    {
        Schema::table('wms_crm_plans', function($table)
        {
            Schema::dropIfExists('wms_crm_plans');
        });
    }
}

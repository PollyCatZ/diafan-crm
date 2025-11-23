<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class Migration1050 extends Migration
{
    public function up()
    {
        Schema::table('wms_crm_worker_profiles', function($table)
        {
            $table->string('bank_card')->nullable();
        });
    }

    public function down()
    {
        Schema::dropIfExists('wms_crm_worker_profiles');
    }
}
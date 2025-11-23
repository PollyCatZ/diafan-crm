<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateWmsCrmPartners extends Migration
{
    public function up()
    {
        Schema::table('wms_crm_partners', function($table)
        {
            $table->text('bank_title')->nullable();
            $table->text('bank_address')->nullable();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('wms_crm_partners');
    }
}

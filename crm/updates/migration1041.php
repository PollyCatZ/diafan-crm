<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;
use Illuminate\Support\Facades\DB;

class Migration1041 extends Migration
{
    public function up()
    {
        Schema::table('wms_crm_orders', function($table){
            DB::statement('ALTER TABLE wms_crm_orders ADD FULLTEXT fulltext_index (phone, name)');
        });
    }

    public function down()
    {
        Schema::dropIfExists('wms_crm_orders');
    }
}
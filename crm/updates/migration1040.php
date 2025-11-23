<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;
use Illuminate\Support\Facades\DB;

class Migration1040 extends Migration
{
    public function up()
    {
        Schema::table('wms_crm_worker_profiles', function($table){
            DB::statement('ALTER TABLE wms_crm_worker_profiles ADD FULLTEXT fulltext_index (note, nearest_underground_station)');
        });
    }

    public function down()
    {
        Schema::dropIfExists('wms_crm_worker_profiles');
    }
}
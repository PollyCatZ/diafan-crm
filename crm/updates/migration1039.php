<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;
use Illuminate\Support\Facades\DB;

class Migration1039 extends Migration
{
    public function up()
    {
        Schema::table('wms_crm_workers', function($table){
            DB::statement('ALTER TABLE wms_crm_workers ADD FULLTEXT fulltext_index (name, surname, patronymic, phone)');
        });
    }

    public function down()
    {
        Schema::dropIfExists('wms_crm_workers');
    }
}
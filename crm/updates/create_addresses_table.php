<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Schema\Blueprint;
use October\Rain\Database\Updates\Migration;

class CreateAddressesTable extends Migration
{
    public function up()
    {
        Schema::create('wms_crm_addresses', function(Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->increments('id');
            $table->timestamps();
            
            $table->string('locality')->nullable();
            $table->string('street')->nullable();
            $table->string('house')->nullable();
            $table->string('korpus')->nullable();
            $table->string('room')->nullable();
            $table->string('note')->nullable();
            
            $table->double('longitude')->nullable();
            $table->double('latitude')->nullable();
        });
    }

    public function down()
    {
        Schema::dropIfExists('wms_crm_addresses');
    }
}
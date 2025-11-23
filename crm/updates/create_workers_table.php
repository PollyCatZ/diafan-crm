<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Schema\Blueprint;
use October\Rain\Database\Updates\Migration;

class CreateWorkersTable extends Migration
{
    public function up()
    {
        Schema::create('wms_crm_workers', function(Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->timestamps();
            
            $table->string('name')->nullable(false);
            $table->string('surname')->nullable(false);
            $table->string('patronymic')->nullable(false);
            $table->unsignedTinyInteger('gender')->default(0);
            $table->string('phone')->nullable(false);
            $table->integer('address_id')->unsigned()->nullable();
            
            $table->softDeletes();
            
            $table->foreign('address_id')->references('id')->on('wms_crm_addresses')->onDelete('cascade');
        });
    
        Schema::create('wms_crm_worker_profiles', function(Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->timestamps();
        
            /** Base data */
            $table->date('birthday')->nullable();
            $table->string('registration_address')->nullable();
            $table->string('nearest_underground_station')->nullable();
            $table->string('passport_data')->nullable();
            $table->string('note')->nullable();
            $table->unsignedTinyInteger('status')->default(0);
            $table->integer('worker_id')->unsigned()->nullable();
            
            $table->softDeletes();
        
            /** Create relation index */
            $table->foreign('worker_id')->references('id')->on('wms_crm_workers')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('wms_crm_worker_profiles');
        Schema::dropIfExists('wms_crm_workers');
    }
}
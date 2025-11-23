<?php namespace Wms\Crm\Updates;

use Seeder;
use Wms\Crm\Models\Rate;

class Seeder1014 extends Seeder
{
    public function run()
    {
        Rate::insert([
            [
                'amount' => 3000,
                'months' => 1,
                'text' => '1 месяц',
                'promotion' => '',
            ], 
            [
                'amount' => 15000,
                'months' => 6,
                'text' => '6 месяцев',
                'promotion' => 'Месяц в подарок'
            ], 
            [
                'amount' => 30000,
                'months' => 12,
                'text' => '12 месяцев',
                'promotion' => 'Два месяца в подарок'
            ],   
        ]);
    }
}
<?php namespace Wms\Crm\Updates;

use Seeder;
use Wms\Crm\Models\SmsPack;

class Seeder1015 extends Seeder
{
    public function run()
    {
        SmsPack::insert([
            [
                'count' => 800,
                'amount' => 2800
            ], [
                'count' => 500,
                'amount' => 1750
            ], [
                'count' => 200,
                'amount' => 700
            ], [
                'count' => 120,
                'amount' => 420
            ]
        ]);
    }
}
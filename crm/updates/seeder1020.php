<?php namespace Wms\Crm\Updates;

use Seeder;
use Wms\Crm\Models\Service;

class Seeder1020 extends Seeder
{
    public function run()
    {
        Service::insert([
            [
                'title' => 'Рабочих (кол-во)',
            ],
            [
                'title' => 'Транспорт',
            ],
            [
                'title' => 'Сдельная оплата',
            ],
        ]);
    }
}
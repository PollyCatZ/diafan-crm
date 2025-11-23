<?php namespace Wms\Crm\Components;

use Cms\Classes\ComponentBase;
use Wms\Crm\Models\Order as Unit;
use Log;

class OrderSearch extends ComponentBase
{
    public function componentDetails()
    {
        return [
            'name' => 'Order Search Component',
            'description' => 'Handles searching for the last order by address'
        ];
    }

    public function onGetLastOrderByAddress()
    {
        $companyId = post('company_id');
        $addressData = [
            'locality' => trim(post('locality')),
            'street' => trim(post('street')),
            'house' => trim(post('house')),
            'korpus' => trim(post('korpus')),
            'building' => trim(post('building')),
            'room' => trim(post('room'))
        ];

        $lastOrder = Unit::findLastOrderByAddress($companyId, $addressData);

        if (!$lastOrder) {
            Log::info('No order found for company_id: ' . $companyId . ', Address: ' . json_encode($addressData));
            return response()->json(['error' => 'No matching order found'], 404);
        }

        Log::info('Last order retrieved: ' . json_encode($lastOrder));
        return response()->json($lastOrder);
    }
}
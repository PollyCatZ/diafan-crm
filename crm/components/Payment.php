<?php namespace Wms\Crm\Components;

use Cms\Classes\ComponentBase;
use Illuminate\Support\Facades\Redirect;
use October\Rain\Support\Facades\Flash;
use RainLab\User\Facades\Auth;
use Wms\Crm\Models\Rate;
use Wms\Crm\Models\SmsPack;
use Wms\Yandexkassa\Models\Transaction;

class Payment extends ComponentBase
{
    public function componentDetails()
    {
        return [
            'name'        => 'Payment Component',
            'description' => 'No description provided yet...'
        ];
    }

    public function defineProperties()
    {
        return [];
    }
    
    public function onPay()
    {
    	$company = Auth::getUser()->company;
    	
    	$rate = post('rate');
    	$send_sms = post('send_sms');
    	$sms = post('sms');
    	
    	$payload = [
    		'amount' => 0,
		    'company_id' => $company->id,
		    'rate_id' => $rate,
		    'sms_id' => $sms
	    ];
    	
    	// Want to buy on SMS pack
    	if (!$rate && $sms) {
    	    $pack = SmsPack::findOrFail($sms);
    	    
    	    $payload['amount'] = $pack->amount;
	    }
	    
	    if ($rate) {
	    	$tariff = Rate::findOrFail($rate);
		
		    $payload['amount'] = $tariff->amount;
	    	
	    	if ($send_sms && $sms) {
			    $pack = SmsPack::findOrFail($sms);
			    $payload['amount'] += $pack->amount;
		    }
	    }
	    
	    if ($payload['amount'] > 0) {
		    $response = Transaction::createRequest($payload);
		
		    return Redirect::to($response->confirmation->confirmation_url);
	    } else {
	    	Flash::error('Выберите пакет услуг');
	    }
    }
}

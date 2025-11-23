<?php


namespace Wms\Crm\Classes;


use RainLab\User\Models\User;
use Wms\Crm\Models\Company;

class RainlabUserExtender extends User
{
    public static function extend()
    {
        (new static())->extendUser();
    }


    public function extendUser()
    {
        User::extend(function (User $user) {
            $user->addFillable([
                'about',
                'status',
                'phone',
                'card',
	            'company_id',
	            'percent'
            ]);

            $user->belongsTo['company'] = [Company::class];
        });
    }
}

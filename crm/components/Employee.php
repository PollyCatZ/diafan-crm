<?php namespace Wms\Crm\Components;

use Cms\Classes\ComponentBase;
use October\Rain\Support\Facades\Flash;
use RainLab\User\Facades\Auth;

class Employee extends ComponentBase
{
    public function componentDetails()
    {
        return [
            'name'        => 'Employee Component',
            'description' => 'No description provided yet...'
        ];
    }

    public function defineProperties()
    {
        return [];
    }

    public function onRun()
    {
    	$user = Auth::getUser();

    	$this->page['model'] = $user;
    }

    public function onSave()
    {
    	$data = post();
    	$user = Auth::getUser();
    	$user->fill($data);
    	$user->save();

    	Flash::success('Данные успешно обновлены');
    }
}

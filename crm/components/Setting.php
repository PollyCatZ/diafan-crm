<?php namespace Wms\Crm\Components;

use Cms\Classes\ComponentBase;
use Illuminate\Database\Eloquent\Builder;
use RainLab\User\Facades\Auth;
use Wms\Crm\Models\OrderDetails;
use Wms\Crm\Models\Partner;
use Wms\Crm\Models\Represent;

class Setting extends ComponentBase
{
    public function componentDetails()
    {
        return [
            'name' => 'Setting Component',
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
        $bets = $user->company->bets;

        /*echo '<pre>';
        print_r($bets);
        echo '</pre>';*/

        $this->page['bets'] = $bets->map(function ($bet) {
            return [
                'forWorker' => $bet->worker,
                'forClient' => $bet->client,
                'movers' => $bet->movers,
                'floor' => $bet->floor,
                'auto' => $bet->auto,
            ];
        });
    }

    public function onSave()
    {
        $user = Auth::getUser();

        $company = $user->company;
        $company->bets->each(function ($bet) {
            $bet->delete();
        });

        $worker = input('forWorker');
        $client = input('forClient');
        $movers = input('movers');
        $floor = input('floor');
        $auto = input('auto');


        foreach ($worker as $i => $cell) {
            $bet = [
                'worker' => $cell,
                'client' => $client[$i] ? $client[$i] : 0,
                'movers' => $movers[$i] ? $movers[$i] : 0,
                'floor' => $floor[$i] ? $floor[$i] : 0,
                'auto' => $auto[$i] ? $auto[$i] : 0,
            ];

            $company->bets()->create($bet);
        }
    }
}

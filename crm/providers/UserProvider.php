<?php

namespace Wms\Crm\Providers;

use Illuminate\Support\ServiceProvider;
use RainLab\User\Facades\Auth;
use RainLab\User\Models\User;

class UserProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(User::class, function (){
            return Auth::getUser();
        });
    }
}

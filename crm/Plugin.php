<?php namespace Wms\Crm;

use Carbon\Carbon;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use RainLab\User\Models\User;
use System\Classes\PluginBase;
use Wms\Crm\Components\Chart;
use Wms\Crm\Components\CloseDocuments;
use Wms\Crm\Components\Documents;
use Wms\Crm\Components\DocumentsPrint;
use Wms\Crm\Components\Employee;
use Wms\Crm\Components\Help;
use Wms\Crm\Components\Order;
use Wms\Crm\Components\OrderList;
use Wms\Crm\Components\OrderSearch;
use Wms\Crm\Components\PartnerPaymentOrders;
use Wms\Crm\Components\Payment;
use Wms\Crm\Components\Setting;
use Wms\Crm\Components\BackSets;
use Wms\Crm\Components\Worker;
use Wms\Crm\Middleware\RedirectIfNoSubscription;
use Wms\Crm\Models\CloseDocument;
use Wms\Crm\Models\Company;
use Wms\Crm\Models\Rate;
use Wms\Crm\Models\SmsPack;
use Wms\Crm\Providers\UserProvider;
use Wms\Crm\Providers\DocumentPrintProvider;
use Wms\Yandexkassa\Models\Transaction;
use Yab\MySQLScout\Providers\MySQLScoutServiceProvider;

class Plugin extends PluginBase
{
	public $require = ['RainLab.User'];

    public function registerComponents()
    {
    	return [
    		Worker::class => 'worker',
    		Order::class => 'order',
    		Employee::class => 'employee',
    		Setting::class => 'setting',
    		Payment::class => 'payment',
    		Chart::class => 'chart',
		    Help::class => 'help',
		    BackSets::class => 'settings',
            Documents::class => 'Docs',
            CloseDocuments::class => 'CloseDocs',
            DocumentsPrint::class => 'DocumentsPrint',
            PartnerPaymentOrders::class => 'PartnerPaymentOrders',
			OrderSearch::class => 'OrderSearch',
	    ];
    }

    public function registerMarkupTags()
    {
        return [
            'functions' => [
                'get_config' => ['October\Rain\Support\Facades\Config', 'get'],
            ]
        ];
    }

    public function registerSettings()
    {
	    return [
		    'sms' => [
			    'label'       => 'SMS',
			    'description' => 'Управление состоянием интеграции с СМС сервисом',
			    'category'    => 'WMS',
			    'icon'        => 'icon-globe',
			    'class'       => 'Wms\Crm\Models\Settings',
			    'order'       => 500,
		    ]
	    ];
    }

	public function registerMailTemplates()
	{
		return [
			'wms.crm::mail.message',
			'wms.crm::mail.welcome',
			'wms.crm::mail.reminddebt',
		];
	}

    public function boot()
    {
        App::register(DocumentPrintProvider::class);
        App::register(UserProvider::class);

	    User::extend(function (User $user) {

	    	if (!$user instanceof User)
	    		return;

		    $user->addFillable([
			    'type',
			    'phone',
			    'company_id',
			    'percent'
		    ]);

		    $user->belongsTo['company'] = [Company::class];
	    });

	    Event::listen('rainlab.user.register', function(User $user) {
		    if ($user->company_id)
		    	return;

		    Mail::sendTo($user->email, 'wms.crm::mail.welcome', []);

		    $user->type = 0;
		    $company = Company::create(['title' => '']);
		    $user->company()->associate($company);
		    $user->save();

		    $company->subscription()->create([
		    	'expires_at' => Carbon::now()->addDays(10),
		    ]);
		    $company->sms()->create([
				'limit' => 0
		    ]);
	    });

	    Event::listen('yandex.transaction.paid', function (Transaction $transaction) {
	    	$payload = $transaction->payload;
	    	$company = Company::findOrFail($payload['company_id']);

	    	$pack = SmsPack::find($payload['sms_id']);
	    	$tariff = Rate::find($payload['rate_id']);

	    	if ($tariff) {

	    		/** Check, that user has subscription limit */
	    		if (Carbon::now()->diffInDays(Carbon::parse($company->subscription->expires_at)) > 0) {
				    $company->subscription()->update([
					    'expires_at' => Carbon::parse($company->subscription->expires_at)->addMonths($tariff->months),
				    ]);
			    } else {
				    $company->subscription()->update([
					    'expires_at' => Carbon::now()->addMonths($tariff->months),
				    ]);
			    }
		    }

	    	$transaction->update([
	    		'status' => 1,
		    ]);

	    	if ($pack) {
			    $company->sms()->increment('limit', $pack->count);
		    }
	    });
    }
}

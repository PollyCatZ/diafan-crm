<?php namespace Wms\Crm\Components;

use ApplicationException;
use Auth;
use Carbon\Carbon;
use Cms\Classes\ComponentBase;
use Flash;
use October\Rain\Database\Builder;
use Redirect;
use Request;
use ValidationException;
use Validator;
use Wms\Crm\Models\Address;
use Wms\Crm\Models\Company;
use Wms\Crm\Models\Payment;
use Wms\Crm\Models\Plan;
use Wms\Crm\Models\Worker as Unit;
use Wms\Crm\Models\WorkerProfile;

class Worker extends ComponentBase
{
    const WORKER_LIST = '/workers';

    public function componentDetails()
    {
        return [
            'name' => 'Worker Component',
            'description' => 'No description provided yet...'
        ];
    }

    public function defineProperties()
    {
        return [];
    }

    public function onRun()
    {
        $segments = Request::segments();
        if ($segments[0] !== null && $segments[0] === 'payments-workers') {
            $company = Auth::getUser()->company;
            $this->page['workers'] = Unit::with(['payments', 'profile'])->where('company_id', $company->id)->paginate(20);

            $this->page['workers']->map(function ($worker) use (&$plans) {
                $worker->rank = $worker->getRank();
                $worker->image = 'assets/img/' . $worker->getRankImage();
            });

            $start = Carbon::now()->subDays(14);
            $end = Carbon::now()->addDays(14);

            $all_dates = array();
            while ($start->lte($end)) {
                $all_dates[] = $start->toDateString();
                $start->addDay();
            }

            $this->page['period'] = $all_dates;

            $this->page['query'] = [
                'type' => -1,
                'search' => '',
                'days' => 14,
            ];
        }
    }

    public function getGenders()
    {
        return Unit::getGenders();
    }

    public function getRanks()
    {
        return Unit::getRanks();
    }

    public function onSearch()
    {
        /** @var Company $company */
        $company = Auth::getUser()->company;

        $search = input('q', '');

        $model = Unit::query();

        if ($search != '') {
            $relation = WorkerProfile::search($search);

            $profiles_ids = $relation->get()->pluck('worker_id');
            if (count($profiles_ids) > 0) {
                $model = $model->search($search)->orWhere('id', $profiles_ids->toArray());
            } else {
                $model = $model->search($search);
            }
        }

        $this->page['query'] = [
            'type' => post('type', -1),
            'search' => $search
        ];

        $workers = $model->with(['profile', 'address', 'orders', 'details'])->where('company_id', $company->id)->paginate(20);

        $workers->map(function ($worker, $k) use (&$workers) {
            $rank = $worker->getRank();
            if (post('type') && $rank != post('type')) {
                $workers->forget($k);
            }

            $worker->rank = $rank;
            $worker->image = 'assets/img/' . $worker->getRankImage();
        });

        $this->page['workers'] = $workers;
    }

    public function onSave()
    {
        if (post('deleted') == null) {
            $worker = Unit::where('phone', post('phone'))->with('profile')->whereHas('profile', function (Builder $query) {
                $query->whereNotNull('deleted_at');
            })->first();
            if ($worker !== null) {
                $profile = $worker->profile;
                $profile->deleted_at = null;
                $profile->save();
            }

        }

        $rules = [
            'surname' => 'required',
            'name' => 'required',
            'phone' => 'required',
            'gender' => 'required',
            'patronymic' => 'required',
            'company_id' => 'required'
        ];

        $messages = [
            'surname.required' => 'Фамилия обязательная для заполнения',
            'name.required' => 'Имя обязательно для заполнения',
            'gender.required' => 'Пол обязателен для заполнения',
            'patronymic.required' => 'Отчество обязательно для заполнения',
            'phone.required' => 'Телефон обязателен для заполнения',
        ];

        $data = collect(post());
        $validator = Validator::make(post(), $rules, $messages);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $worker_data = $data->only(Unit::$form_fields)->toArray();
        $profile_data = $data->only(WorkerProfile::$form_fields)->toArray();

        if (isset($profile_data['birthday'])) {
            $profile_data['birthday'] = Carbon::parse($profile_data['birthday'])->addDay();
        }

        if (isset($profile_data['profile_note'])) {
            $profile_data['note'] = $profile_data['profile_note'];
            unset($profile_data['profile_note']);
        }

        $profile_data['status'] = isset($data['status']) ? true : false;
        $profile_data['deleted_at'] = isset($data['deleted']) ? Carbon::now() : null;

        $address_data = $data->only(Address::$form_fields)->toArray();

        if ($data->has('id')) {
            $worker = Unit::with(['address', 'profile'])->findOrFail($data->get('id'));
            $worker->update($worker_data);

            $worker->profile->update($profile_data);

            if ($address_data['longitude'] && $address_data['latitude']) {
                if ($data->has('address_id')) {
                    $worker->address->update($address_data);
                } else {
                    $address = new Address($address_data);
                    $address->save();

                    $worker->address()->associate($address);
                    $worker->save();
                }
            }

            Flash::success('Информация о работнике успешно обновлена');

            return Redirect::to(self::WORKER_LIST);
        } else {
            $worker = Unit::create($worker_data);

            $worker->profile()->create($profile_data);

            if ($address_data['longitude'] && $address_data['latitude']) {
                $address = new Address($address_data);
                $address->save();

                $worker->address()->associate($address);
            }

            $worker->save();

            return Redirect::to(self::WORKER_LIST);
        }
    }

    public function onWorkerPlaning()
    {
        $data = collect(post());

        $flag = $data->get('delete');
        $worker = $data->get('worker_id');
        $date = Carbon::parse($data->get('date'));

        $plan = Plan::where([
            'worker_id' => $worker,
            'required_at' => $date,
        ])->first();

        if ($plan) {
            if ($flag) {
                $plan->delete();
            } else {
                Plan::create([
                    'worker_id' => $worker,
                    'required_at' => $date,
                    'status' => 0,
                ]);
            }
        } else {
            Plan::create([
                'worker_id' => $worker,
                'required_at' => $date,
                'status' => 0,
            ]);
        }
    }

    public function componentT($t, $payment_id)
    {
        $company = Auth::getUser()->company;
        $this->page['workers'] = Unit::with(['payments', 'profile'])->where('company_id', $company->id)->paginate(20);

        $this->page['workers']->map(function ($worker) use (&$plans) {
            $worker->rank = $worker->getRank();
            $worker->image = 'assets/img/' . $worker->getRankImage();
        });

        $start = Carbon::now()->addDays(-1 * $t);
        $end = Carbon::now()->addDays($t);

        $all_dates = array();
        while ($start->lte($end)) {
            $all_dates[] = $start->toDateString();
            $start->addDay();
        }

        $this->page['period'] = $all_dates;
        $this->page['payment_id'] = $payment_id;

        $this->page['query'] = [
            'type' => -1,
            'search' => '',
            'days' => 14,
        ];
    }

    public function onMoneyApprove()
    {
        $data = collect(post());
        $payment = Payment::findOrFail($data->get('payment_id'));
        $payment->status = 1;
        $payment->updated_at = Carbon::parse($data->get('date'));
        $payment->save();
        $this->componentT(post('days'), post('payment_id'));
    }

    public function onAddBonus()
    {
        $data = collect(post());
        $payment = [
            'worker_id' => $data->get('worker'),
            'order_id' => $data->get('order'),
            'amount' => $data->get('action') ? -1 * $data->get('amount') : $data->get('amount'),
            'type' => 0,
            'transaction_type' => 0,
            'bonus' => $data->get('action'),
            'created_at' => Carbon::parse($data->get('date')),
            'updated_at' => Carbon::parse($data->get('date'))
        ];
        Payment::create($payment);
        $this->componentT(post('days'), post('payment_id'));
    }

    public function onFilterPayments()
    {
        $company = Auth::getUser()->company;

        $model = Unit::query();

        if (post('q')) {
            $model->search(post('q'));
        }

        $this->page['workers'] = $model
            ->with(['payments', 'payments.order', 'payments.order.address', 'profile'])
            ->where('company_id', $company->id)
            ->paginate(20);
        $this->page['workers']->map(function ($worker, $k) use (&$payments) {
            $worker->rank = $worker->getRank();
            if (post('type') && $worker->rank != post('type')) {
                $this->page['workers']->forget($k);
            }
            $worker->image = 'assets/img/' . $worker->getRankImage();
        });

        $this->page['query'] = [
            'type' => post('type', -1),
            'search' => post('q'),
            'days' => post('days')
        ];

        $start = Carbon::now()->addDays(-1 * post('days', 0));
        $end = Carbon::now()->addDays(post('days', 14));

        $all_dates = array();
        while ($start->lte($end)) {
            $all_dates[] = $start->toDateString();
            $start->addDay();
        }
        $this->page['period'] = $all_dates;

    }

    public function onPlaningSearch()
    {
        $company = Auth::getUser()->company;

        $model = Unit::query()->where('company_id', $company->id);

        if (post('q')) {
            $model = $model->search(post('q'));
        }

        if (post('gender')) {
            $model = $model->where('gender', post('gender') - 1);
        }

        $this->page['workers'] = $model->with(['plans', 'profile'])->where('company_id', $company->id)->paginate(20);

        $plans = [];
        $this->page['workers']->map(function ($worker, $k) use (&$plans) {
            $worker->rank = $worker->getRank();

            if (post('type') && $worker->rank !== post('type')) {
                $this->page['workers']->forget($k);
            }

            $worker->image = 'assets/img/' . $worker->getRankImage();

            $plans[$worker->id] = $worker->plans->pluck('required_at');
        });
        $this->page['plans'] = $plans;

        $start = Carbon::now();
        $end = Carbon::now()->addDays(post('days', 14));

        $all_dates = array();
        while ($start->lte($end)) {
            $all_dates[] = $start->toDateString();
            $start->addDay();
        }

        $this->page['period'] = $all_dates;
        $days = [14 => '2 недели', 31 => 'месяц', 365 => 'год'];
        $this->page['query'] = [
            'search' => post('q'),
            'gender' => post('gender'),
            'type' => post('type', -1),
            'days' => post('days'),
        ];
    }

    public function onDeleteWorker()
    {
        $workerId = post('id');
        $user = Auth::getUser();
        $worker = Unit::find($workerId);
        if ($worker->company_id == $user->company_id) {
            $worker->delete();
        } else {
            throw new ApplicationException('Ошибка, попробуйте ещё раз');
        }
    }
}

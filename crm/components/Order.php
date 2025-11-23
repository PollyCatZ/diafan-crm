<?php

namespace Wms\Crm\Components;

use App;
use ApplicationException;
//use Auth;
use Carbon\Carbon;
use Cms\Classes\CodeBase;
use Cms\Classes\ComponentBase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Validator;
use October\Rain\Exception\ValidationException;
use October\Rain\Support\Facades\File;
use October\Rain\Support\Facades\Flash;
use RainLab\User\Facades\Auth;
use System\Models\File as SystemFile;
use Throwable;
use Wms\Crm\Classes;
use Wms\Crm\Classes\DocumentPrint\DTO\DocumentInput;
use Wms\Crm\Classes\DocumentPrint\PrintService;
use Wms\Crm\Models\Address;
use Wms\Crm\Models\Company;
use Wms\Crm\Models\Document;
use Wms\Crm\Models\Order as Unit;
use Wms\Crm\Models\OrderDetails;
use Wms\Crm\Models\OrderReview;
use Wms\Crm\Models\OrderWorkers;
use Wms\Crm\Models\Partner;
use Wms\Crm\Models\Partnerservice;
use Wms\Crm\Models\Payment;
use Wms\Crm\Models\Plan;
use Wms\Crm\Models\Represent;
use Wms\Crm\Models\Settings;
use Wms\Crm\Models\Worker;
use Zelenin\SmsRu\Api;
use Zelenin\SmsRu\Auth\ApiIdAuth;
use Zelenin\SmsRu\Entity\Sms;

class Order extends ComponentBase
{

    const ORDERS_LIST = '/orders';
    const ORDER_PAYMENT_CASH = 0;
    const ORDER_PAYMENT_CARD = 1;
    const ORDER_PAYMENT_CASHLESS = 2;
    /**
     * @var PrintService
     */
    private $printService;

    public function __construct(CodeBase $cmsObject = null, $properties = [])
    {
        parent::__construct($cmsObject, $properties);
        $this->printService = App::make(PrintService::class);
    }

    public function componentDetails()
    {
        return [
            'name' => 'Order Component',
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

        $company = $user->company;
        $bets = $company->bets;

        $this->page['bets'] = $bets->map(
            function ($bet) {
                return [$bet->worker, $bet->client];
            }
        );

        $this->page['workers'] = $company->workers;

        $partners = $user->company->partners;
        $partners->load('services');
        $ordered = $partners->map(
            function ($partner) {
                $partner->setRelation(
                    'services',
                    $partner->services->map(
                        function ($service) {
                            return [$service->price, 0];
                        }
                    )
                );

                return $partner;
            }
        );
        $this->page['myCompany'] = $user;
        $this->page['partners'] = $ordered;
        $order = Unit::where('id', $this->param('id'))->with('detail')->first();
        $this->page['record'] = $order;
        $this->page['services'] = Partnerservice::where('partner_id', get('partner_id'))->get();
    }

    public function onUpdateWorkers()
    {
        $data = collect(post());

        $order_id = $data->get('order_id');
        $worker_id = $data->get('worker_id');
        $second = $data->get('second');

        if ($data->get('delete')) {
            $cell = OrderWorkers::where(
                [
                    ['order_id', $order_id],
                    ['worker_id', $worker_id]
                ]
            )->first();

            if ($cell) {
                $cell->delete();
            } else {
                $order = Unit::with('detail')->find($order_id);

                $order->detail->brigadier_id = null;

                $order->detail->save();
            }
        } else {
            OrderWorkers::create(
                [
                    'order_id' => $order_id,
                    'worker_id' => $worker_id
                ]
            );
        }

        if ($second == 'true') {
            $this->onRecalcTime();
        }
    }

    public function onRecalcTime()
    {
        $page_diff = [];
        $page_from = [];
        $page_to = [];
        $page_for_worker_additionals = [];
        $page_for_workers = [];
        foreach (post('for_worker') as $k => $v) {
            foreach (post('from') as $kfrom => $vfrom) {
                if ($kfrom == $k) {
                    try {
                        $from = Carbon::parse($vfrom);
                    } catch (Throwable $e) {
                        Flash::error('Неправильный диапазон времени from');
                        return;
                    }
                }
            }
            foreach (post('to') as $kto => $vto) {
                if ($kto == $k) {
                    try {
                        $to = Carbon::parse($vto);
                    } catch (Throwable $e) {
                        Flash::error('Неправильный диапазон времени to');
                        return;
                    }
                }
            }

            $diff = $from->diffInHours($to, false);

            /*if ($from->diffInMinutes($to) % Carbon::SECONDS_PER_MINUTE != 0) {
                $diff++;
            }*/
            //вычисляем дробную часть для корректного вычисления
            $diff_float = $this->getFromToDiffFloat($from, $to);
            $differents = $this->getFromToDiff($from, $to);
            if ($differents[1] != 0) {
                $miniutes = ($differents[1] < 10)? '0'.$differents[1]: $differents[1];
                $diff = $diff.":".$miniutes;
            }
    
            if ($diff <= 0) {
                Flash::error('Неправильный диапазон времени diff');
                return;
            } else {
                $page_diff[$k] = $diff;
                $page_diff_float[$k] = $diff_float;
                $page_from[$k] = $from;
                $page_to[$k] = $to;
            }
        }
        $for_worker_summ = 0;

        foreach ($page_diff_float as $dv) {
            $this->page['diff_sum'] += $dv;
        }
        $miniutes = round($this->page['diff_sum']*60);
        $hours = floor($miniutes/60);
        $t = $hours;
        if($miniutes%60 > 0)
        {
            $t .= ':'.($miniutes%60);
        }
        $this->page['diff_sum_time'] = $t;

        $unit = Unit::find(post('order_id'));

        $all_summ = $this->page['diff_sum'] * $unit->detail->for_client;
        $p_diff_floats = array();
        foreach (post('for_worker') as $kw => $vw) {
            $for_worker_summ += (int)$vw;
            $page_for_workers[$kw] = $vw;
            $p_diff_floats[$kw] = $page_diff_float[$kw];
        }
        foreach (post('for_worker_additional') as $kwa => $vwa) {
            $for_worker_summ += (int)$vwa;
            $page_for_worker_additionals[$kwa] = $vwa;
        }
        $this->page['diff_floats'] = $p_diff_floats;

        $this->page['for_worker_summ'] = $for_worker_summ;
        $this->page['all_summ'] = $all_summ;
        $this->page['fr'] = 'frr';
        $this->page['last'] = true;

        $this->page['diffs'] = $page_diff;
        $this->page['froms'] = $page_from;
        $this->page['tos'] = $page_to;
        $this->page['for_worker_additionals'] = $page_for_worker_additionals;
        $this->page['for_workers'] = $page_for_workers;
        return [
            '#order' => 'test',
        ];
    }

    public function onBrigadierSelect()
    {
        $data = collect(post());

        $order_id = $data->get('order_id');
        $worker_id = $data->get('worker_id');
        $second = $data->get('second');

        $cell = OrderWorkers::where(
            [
                ['order_id', $order_id],
                ['worker_id', $worker_id]
            ]
        )->first();

        if ($cell) {
            $cell->delete();
        }

        $order = Unit::with('detail')->find($order_id);

        $current = $order->detail->brigadier_id;
        if ($current) {
            OrderWorkers::create(
                [
                    'order_id' => $order_id,
                    'worker_id' => $current
                ]
            );
        }

        $order->detail->brigadier_id = $worker_id;
        $order->detail->save();

        if ($second === 'true') {
            $this->onRecalcTime();
        }
    }

    public function onSave()
    {
        $rules = [
            'name' => 'required',
            'phone' => 'required',
        ];

        $messages = [
            'name.required' => 'Имя обязательно для заполнения',
            'phone.required' => 'Телефон обязателен для заполнения',
        ];

        $validator = Validator::make(post(), $rules, $messages);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $data = collect(post());

        if (isset($data['sendSms'])) {
            $smsData = [
                'text' => "Ваш заказ принят, {$data['phone']}",
                'phone' => $data['phone']
            ];
            $this->sendSmsNewOrder($smsData);
        }
        $data['is_transport'] = post('is_transport') ? true : false;

        $address_data = $data->only(Address::$form_fields)->toArray();
        $order_data = $data->only(Unit::$form_fields)->toArray();
        $detail_data = $data->only(OrderDetails::$form_fields)->toArray();

        if (isset($detail_data['order_note'])) {
            $detail_data['note'] = $detail_data['order_note'];
            unset($detail_data['order_note']);
        }

        $order_data['required_at'] = Carbon::parse($data->get('date', '') . ' ' . $data->get('time', ''));
        if ($data->has('id')) {
            $order = Unit::with(['address', 'detail'])->findOrFail($data->get('id'));
            $order->update($order_data);
            $detail_data['requires'] = $detail_data['requires'] ?? [];
            $order->detail->update($detail_data);

            if ($address_data['longitude'] && $address_data['latitude']) {
                if ($data->has('address_id')) {
                    $order->address->update($address_data);
                } else {
                    $address = new Address($address_data);
                    $address->save();

                    $order->address()->associate($address);
                    $order->company_id = $order_data['company_id'];
                    $order->save();
                }
            }

            Flash::success('Информация о заказе успешно обновлена');

            return Redirect::to(self::ORDERS_LIST);
        } else {
            $order = Unit::create($order_data);

            $order->detail()->create($detail_data);

            if ($address_data['longitude'] && $address_data['latitude']) {
                $address = new Address($address_data);
                $address->save();

                $order->address()->associate($address);
            }
            $order->company_id = $order_data['company_id'];
            $order->save();

            //send to telegram
            $is_telegram = post('is_telegram');
            if($is_telegram*1 == 1)
            {
                $company = Auth::getUser()->company;
                if(!empty($company->telegram_id))
                {
                    $addr = array();
                    if(!empty($address_data['locality']))
                    {
                        $addr[] = $address_data['locality'];
                    }
                    if(!empty($address_data['street']))
                    {
                        $addr[] = $address_data['street'];
                    }
                    if(!empty($address_data['house']))
                    {
                        $addr[] = 'Дом '.$address_data['house'];
                    }
                    if(!empty($address_data['korpus']))
                    {
                        $addr[] = 'Корпус '.$address_data['korpus'];
                    }
                    if(!empty($address_data['room']))
                    {
                        $addr[] = 'Квартира '.$address_data['room'];
                    }
                    $arTelegramText = array('Новый заказ');
                    $arTelegramText[] = 'Дата и время заказа: '.post('date').' '.post('time');
                    $arTelegramText[] = 'Адрес: '.implode(', ', $addr);
                    if(!empty($address_data['note']))
                    {
                        $arTelegramText[] = 'Примечание: '.$address_data['note'];
                    }
                    if(!empty(post('workers')))
                    {
                        $arTelegramText[] = 'Количество рабочих: '.post('workers');
                    }					
                    if($data['is_transport'])
                    {
                        $arTelegramText[] = 'Нужен транспорт: да';
                    }
					
					/*
                    $req = post('requires');
                    if(in_array('0', $req))
                    {
                        $arTelegramText[] = 'Паспорта: да';
                    }
                    if(in_array('1', $req))
                    {
                        $arTelegramText[] = 'Ремни: да';
                    }
                    if(in_array('2', $req))
                    {
                        $arTelegramText[] = 'Инструменты: да';
                    }
					*/
					
                    if(!empty(post('for_worker')))
                    {
                        $arTelegramText[] = 'Оплата: '.post('for_worker');
                    }
                    if(!empty(post('order_note')))
                    {
                        $arTelegramText[] = 'Примечание к заказу: '.post('order_note');
                    }
                    $t_text = implode("\n\r", $arTelegramText);
                    $clTelegram = new \Wms\Crm\Classes\TelegramApi($company->telegram_id);
                    $clTelegram->send($t_text);
                }
            }

            return Redirect::to(self::ORDERS_LIST);
        }
    }

    protected function sendSmsNewOrder($smsData) //func in action when order is created
    {
        $smsClient = Auth::getUser()->company->sms;
        if ($smsClient->limit > 1) {
            $client = new Api(new ApiIdAuth(Settings::get('token')));
            $sms = new Sms($smsData['phone'], $smsData['text']);
            $client->smsSend($sms);
            $smsClient->decrement('limit');
            Flash::success('Cмс успешно отправлена');
        } else {
            Flash::error('Лимит СМС исчерпан, невозможно отправить смс');
        }
    }

    public function onSearch()
    {
        /** @var Company $company */
        $company = Auth::getUser()->company;

        $search = input('q', '');

        $days = post('days', 'day');

        $start = Carbon::now()->addDays(-3);
        $end = Carbon::now()->addDays(3);

        if ($days) {
            if (is_array($days)) {
                $start = Carbon::parse($days[0]);
                $end = Carbon::parse($days[1]);
            } else {
                if ($days === 'month') {
                    $start = Carbon::now()->startOfMonth();
                    $end = Carbon::now()->endOfMonth();
                } elseif ($days === 'week') {
                    $start = Carbon::now()->startOfWeek();
                    $end = Carbon::now()->endOfWeek();
                }
            }
        }

        $model = Unit::query();

        if ($search) {
            $model = $model->search($search);
        }

        $this->page['query'] = ['days' => $days, 'search' => $search];
        $this->page['orders'] = $model->where('company_id', $company->id)
            ->whereBetween('required_at', [$start->toDateTimeString(), $end->toDateTimeString()])
            ->where('company_id', $company->id)
            ->orderBy('required_at', 'DESC')
            ->get();
    }

    public function onConfirm()
    {
        $id = post('id');

        $order = Unit::findOrFail($id);

        $order->status = 1;
        $order->save();

        if ($order->detail->send_client && $order->detail->email) {
            Mail::sendTo(
                $order->detail->email,
                'wms.crm::mail.workers',
                [
                    'workers' => $order->workers,
                    'brigadier' => $order->detail->brigadier,
                ]
            );
        }

        if (is_null($order->detail->brigadier_id)) {
            return [
                '#errors' => '<div class="bg-red text-white p-2 m-4 sm:rounded">Назначьте бригадира!!!</div>',
            ];
        }

        return Redirect::to(self::ORDERS_LIST);
    }

    public function onSendSMSToAll()
    {
        $sms = Auth::getUser()->company->sms;
        if ($sms->limit > 1) {
            $order = Unit::with(['address', 'detail', 'detail.brigadier', 'workers'])->findOrFail(post('order'));

            $workers = $order->workers->push($order->detail->brigadier);

            $workers->map(
                function ($worker) use ($order) {
                    $this->sendSms($worker, $order);
                }
            );
            Flash::success('Группа смс успешно отправлена');
        } else {
            Flash::error('Лимит СМС исчерпан, невозможно отправить смс всем');
        }
    }

    protected function sendSms($worker, $order)
    {
        $client = new Api(new ApiIdAuth(Settings::get('token')));

        $text = $order->address->getString();

        if ($order->detail->brigadier_id) {
            if ($worker->id == $order->detail->brigadier_id) {
                $text .= 'Informacia o zakaze: ' . $order->name . ', ' . $order->phone;
            } else {
                $text .= '. ' . $order->detail->brigadier->name . ', ' . $order->detail->brigadier->phone;
            }
        }

        $sms = new Sms($worker->phone, $text);
        $sendedSms = $client->smsSend($sms);
        if ($sendedSms->code == 100) {
            $userSms = Auth::getUser()->company->sms;
            $userSms->decrement('limit');
        } else {
            throw new ApplicationException('Ошибка');
        }
    }

    public function onSendSMSNewOrder()
    {
        $sms = Auth::getUser()->company->sms;

        if ($sms->limit > 0) {
            $order = Unit::with(['address', 'detail', 'detail.brigadier'])->findOrFail(post('order'));
            $worker = Worker::findOrFail(post('worker'));
            $this->sendSms($worker, $order);
            Flash::success('Смс сообщение успешно отправлено');
        } else {
            Flash::error('Пакет СМС исчерпан');
        }
    }

    public function onSendSMS()
    {
        $sms = Auth::getUser()->company->sms;

        if ($sms->limit > 0) {
            $order = Unit::with(['address', 'detail', 'detail.brigadier'])->findOrFail(post('order'));
            $worker = Worker::findOrFail(post('worker'));
            $this->sendSms($worker, $order);
            Flash::success('Смс сообщение успешно отправлено');
        } else {
            Flash::error('Пакет СМС исчерпан');
        }
    }

    public function onFilterInOrder()
    {
        /** @var Company $company */
        $company = Auth::getUser()->company;

        $order = Unit::with(['workers', 'detail'])->findOrFail(post('order'));

        $model = Worker::query()->where('company_id', $company->id);

        if (post('q')) {
            $model = $model->search(post('q'));
        }

        if (post('gender', 0)) {
            $model = $model->where('gender', post('gender') - 1);
        }

        if (post('planed')) {
            $plan_ids = Plan::where(
                [
                    ['required_at', Carbon::parse($order->required_at)->format('Y-m-d')]
                ]
            )->get()->pluck('worker_id');

            $model = $model->whereIn('id', $plan_ids);
        }

        $this->page['units'] = $model->with(['address', 'profile'])->whereHas(
            'profile',
            function ($q) {
                $q->whereNull('deleted_at');
            }
        )->paginate(100);

        $this->page['model'] = $order;

        $ids = $order->workers->pluck('id');
        $ids->push($order->detail->brigadier_id);
        $this->page['units']->map(
            function ($worker) use ($ids) {
                $worker->rank = $worker->getRank();
                $worker->image = 'assets/img/' . $worker->getRankImage();

                if (in_array($worker->id, $ids->toArray())) {
                    $worker->selected = true;
                }
            }
        );
    }

    public function onFinish()
    {
        try {
            $from = Carbon::parse(post('from'));
            $to = Carbon::parse(post('to'));
        } catch (Throwable $e) {
            Flash::error('Неправильный диапазон времени1');
            return;
        }

        $diff = $from->diffInHours($to, false);

        /*if ($from->diffInMinutes($to) % Carbon::SECONDS_PER_MINUTE != 0) {
            $diff++;
        }*/
        //вычисляем diff с минутами
        $differents = $this->getFromToDiff($from, $to);

        if ($differents[1] != 0) {
            $miniutes = ($differents[1] < 10)? '0'.$differents[1]: $differents[1];
            $diff = $diff.":".$miniutes;
        }
        $diff_float = $this->getFromToDiffFloat($from, $to);
        $diff_float_time = $differents[0]*60+$differents[1];

        if ($differents[0] <= 0 || $differents[1] < 0) {
            Flash::error('Неправильный диапазон времени2');
        } else {
            $this->page['last'] = true;
            $this->page['diff'] = $diff;
            $this->page['diff_float'] = $diff_float;
            $this->page['diff_float_time'] = $diff_float_time;
            $this->page['from'] = $from;
            $this->page['to'] = $to;
        }
    }

    //функция вычисления разницы времени и минут
    public function getFromToDiff($from, $to)
    {
        $hours = $from->diffInHours($to, false);
        $miniutes = $from->diffInMinutes($to) % Carbon::SECONDS_PER_MINUTE;
        return array((int)$hours, (int)$miniutes);
    }

    //вычисляем разницу времени в формате дробного числа
    public function getFromToDiffFloat($from, $to)
    {
        $differents = $this->getFromToDiff($from, $to);
        $res = round(($differents[0]*1+($differents[1]/60))*100)/100;
        return $res;
    }

    public function onFinishNew()
    {
        try {
            $from = Carbon::parse(post('from'));
            $to = Carbon::parse(post('to'));
        } catch (Throwable $e) {
            Flash::error('Неправильный диапазон времени4');
            return;
        }

        $diff = $from->diffInHours($to, false);

        /*if ($from->diffInMinutes($to) % Carbon::SECONDS_PER_MINUTE != 0) {
            $diff++;
        }*/
        //вычисляем дробную часть часа
        $differents = $this->getFromToDiff($from, $to);

        if ($differents[1] != 0) {
            $miniutes = ($differents[1] < 10)? '0'.$differents[1]: $differents[1];
            $diff = $diff.":".$miniutes;
        }
        $diff_float = $this->getFromToDiffFloat($from, $to);
        $diff_float_time = $differents[0]*60+$differents[1];

        if ($differents[0] <= 0 || $differents[1] < 0) {
            Flash::error('Неправильный диапазон времени');
        } else {
            $this->page['last'] = true;
            $this->page['diff'] = $diff;
            $this->page['diff_float'] = $diff_float;
            $this->page['diff_float_time'] = $diff_float_time;
            $this->page['from'] = $from;
            $this->page['to'] = $to;
        }

        return [
            '#order' => 'test',
        ];
    }

    public function onOrderComplete()
    {
        $data = collect(post());

        $order = Unit::with('workers', 'payments')->findOrFail($data->get('order_id'));

        $workers = $order->workers;
        if ($order->detail->brigadier) {
            $workers = $workers->push($order->detail->brigadier);
        }

        $from_date = null;
        if (count($order->payments) > 0) {
            $from_date = $order->payments[0]->created_at;
            $order->payments()->delete();
        }

        if ($order->payment_type == self::ORDER_PAYMENT_CASH) {
            $paid = 0;
            $workers->map(
                function ($worker) use (&$paid, $data, $order) {
                    $paid += intval($data->get('for_worker')[$worker->id]);
                    if ($data->get('for_worker_additional')[$worker->id]) {
                        $paid += intval($data->get('for_worker_additional')[$worker->id]);
                    }
                }
            );

            Payment::create(
                [
                    'worker_id' => $order->detail->brigadier->id,
                    'order_id' => $order->id,
                    'type' => $data->get('type'),
                    'transaction_type' => $order->payment_type,
                    'amount' => $data->get('min_amount') - $paid,
                    'created_at' => $from_date ?? Carbon::now(),
                    'updated_at' => $from_date ?? Carbon::now(),
                ]
            );
        } else {
            $workers->map(
                function ($worker) use (&$trs, $data, $order, $from_date) {
                    Payment::create(
                        [
                            'worker_id' => $worker->id,
                            'order_id' => $order->id,
                            'type' => $data->get('type'),
                            'transaction_type' => 2,
                            'amount' => $data->get('for_worker')[$worker->id],
                            'created_at' => $from_date ?? Carbon::now(),
                            'updated_at' => $from_date ?? Carbon::now(),
                        ]
                    );

                    if ($data->get('for_worker_additional')[$worker->id]) {
                        Payment::create(
                            [
                                'worker_id' => $worker->id,
                                'order_id' => $order->id,
                                'type' => $data->get('type'),
                                'transaction_type' => 2,
                                'amount' => $data->get('for_worker_additional')[$worker->id],
                                'bonus' => $data->get('for_worker_additional')[$worker->id] > 0 ? 0 : 1,
                                'created_at' => $from_date ?? Carbon::now(),
                                'updated_at' => $from_date ?? Carbon::now(),
                            ]
                        );
                    }
                }
            );
        }

        $order->status = 2;
        $order->detail->min_amount = $data->get('min_amount');
        $order->detail->save();
        $order->save();

        return Redirect::to(self::ORDERS_LIST);
    }

    public function onReview()
    {
        $review = OrderReview::create(
            [
                'status' => post('status'),
                'order_id' => post('order'),
                'text' => post('text')
            ]
        );

        $review->order->save();

        Flash::success('Отзыв успешно добавлен');
    }

    public function onDelete()
    {
        $order = Unit::findOrFail(post('id'));
        $order->delete();
    }

    public function getFrom($id)
    {
        return $this->page['from'][$id];
    }

    public function onTickPaymentType()
    {
        if (post('payment_type') == 2) {
            $user = Auth::getUser();

            $partners = $user->company->partners;
            $partners->load('services');

            $ordered = $partners->map(
                function ($partner) {
                    $partner->setRelation(
                        'services',
                        $partner->services->map(
                            function ($service) {
                                return [$service->price, 0];
                            }
                        )
                    );

                    return $partner;
                }
            );

            if ($partners) {
                return [
                    '#realCompany' => $this->renderPartial($this . '::make_select_partners', ['partners' => $ordered]),
                ];
            } else {
                return [
                    '#realCompany' => 'Внимание, в вашей компании отсутствуют контрагенты. <a href="/settings-partners">Заведите их</a>.',
                ];
            }
        } else {
            return [
                '#realCompany' => '',
            ];
        }
    }

    public function onScore()
    {
        $pr_id = OrderDetails::where('order_id', post('id_record'))->pluck('partner_id');
        $r = Partnerservice::where('partner_id', $pr_id)->get()->toArray();
        array_unshift($r, Partner::where('id', $pr_id)->pluck('title')[0]);
        array_unshift($r, count($r) + 1);

        return $r;
    }

    public function onSchetSave()
    {
        $id_Partner = OrderDetails::where('order_id', post('orderId'))->pluck('partner_id')->toArray();
        $r = [
            'k' => 1,
            'order_id' => post('orderId'),
            'company_id' => Auth::getUser()->company_id,
            'id_Partner' => $id_Partner[0],
            'company_title' => post('company_name'),
            'service' => post('serviceService')
        ];
        return redirect()->route('im', $r);
    }

    public function onMakeBill()
    {
        $user = Auth::getUser();
        $post = post();
        $documentInput = new DocumentInput();
        $documentInput->setDocumentName('Выставленный_счёт');
        $documentInput->setDocumentType('docx');
        $documentInput->setInputData($post);
        $documentInput->setTemplateName('Generate_Bill');
        $filepathDocx = $this->printService->print($documentInput);
        $docx = new SystemFile();
        $docx->fromFile($filepathDocx);

        $documentModel = new Document();
        $documentModel->order_id = $post['record_id'];
        $documentModel->link = $docx->getLocalPath();
        $documentModel->user_id = $user->id;
        $documentModel->partner_id = $post['partner_id'];
        $documentModel->type = 'docx';
        $documentModel->title = 'Счёт';
        if (empty($documentModel->number)) {
            $documentModel->number = 1;
        }
        $documentModel->increment('number');
        $documentModel->save();
        @File::delete($filepathDocx);
        $documentsData = [
            [
                'type' => 'docx',
                'link' => url($docx->getPathAttribute())
            ],
        ];
        $order = Unit::where('id', $this->param('id'))->with('detail')->first();
        $represents = Represent::whereHas(
            'partner',
            function ($q) use ($order) {
                $q->whereHas(
                    'orderDetails',
                    function ($q) {
                        $q->where('order_id', $this->param('id'));
                    }
                );
                $q->where('company_id', $order->company_id);
            }
        )->get();
        return [
            '#formWithGeneratedLinks' => $this->renderPartial(
                'formGeneretardFiles',
                [
                    'represents' => $represents,
                    'documentsData' => $documentsData,
                    'order_id' => $this->param('id')
                ]
            ),
        ];
    }

    public function onDelService()
    {
        $post = post();
        $partnerId = $post['partner_id'];
        $partner = Partner::find($partnerId);
        if ($partner->services->contains(post('service_id'))) {
            Partnerservice::destroy(post('service_id'));
        }
        $this->page['services'] = $partner->load('services');
        return [
            '#services' => $this->renderPartial('services', ['services' => $partner->services])
        ];
    }

    public function onUpdateServices()
    {
        $postData = post();
        $service = Partnerservice::where('partner_id', $postData['partner_id'])->where(
            'id',
            $postData['service_id']
        )->first();
        if (!empty($postData['service_price'])) {
            $service->price = $postData['service_price'];
        } else {
            $service->service = @$postData['service_name'];
        }
        $service->save();
        return Flash::success('Данные обновленны');
    }

    public function onAddNewService()
    {
        $post = post();
        $rules = [
            'service_service' => 'required',
            'service_price' => 'required|numeric',
        ];

        $messages = [
            'service_service.required' => 'Название услуги обязательно для заполнения',
            'service_price.required' => 'Стоимость услуги обязательна для заполнения',
            'service_price.numeric' => 'Введите числовое значение',
        ];

        $validator = Validator::make(post(), $rules, $messages);

        if ($validator->fails()) {
            throw new \ValidationException($validator);
        }

        $partner = Partner::find($post['partner_id']);
        $service = new Partnerservice;
        $service->service = post('service_service');
        $service->price = post('service_price');
        $service->partner_id = $partner->id;
        $service->save();

        $partner->load('services');

        return [
            '#services' => $this->renderPartial('services', ['services' => $partner->services])
        ];
    }

    public function onSendEmail()
    {
        $post = post();
        if (empty($post['represent_email'])) {
            throw new ApplicationException('Вы не выбрали представителя');
        }
        $order = Unit::where('id', post('order_id'))->with('detail')->first();
        $representsEmail = $post['represent_email'];
        $documentModel = Document::where('order_id', $post['order_id'])->latest()->first();
        Mail::send(
            'wms.crm::mail.documents',
            [],
            function ($message) use ($representsEmail, $documentModel, $order) {
                $message->attach(
                    $documentModel->link,
                    [
                        'as' => "Закрытый документ №{$order->id} от " . Carbon::now()->format(
                                'd-m-y'
                            ) . '.docx',
                        'mime' => 'application/docx'
                    ]
                );
                foreach ($representsEmail as $key => $email) {
                    if ($key == 0) {
                        $message->to($email);
                        continue;
                    }
                    $message->bcc($email);
                }
            }
        );
        return Flash::success('Письма с документами отправлены');
    }


}


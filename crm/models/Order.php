<?php namespace Wms\Crm\Models;

use Carbon\Carbon;
use Model;
use October\Rain\Database\Traits\Validation;
use Wms\Crm\Classes\FullTextSearch;

/**
 * Model
 */
class Order extends Model
{
    use Validation, FullTextSearch;

    /**
     * The columns of the full text index
     */
    protected $searchable = [
        'phone',
        'name',
    ];

    public static $form_fields = [
        'phone',
        'payment_type',
        'name',
        'company_id',
        'status',
        'email',
        'required_at'
    ];

    protected $fillable = [
        'phone',
        'payment_type',
        'name',
        'company_id',
        'status',
        'email',
        'required_at'
    ];

    public static function getStatuses()
    {
        return ['Ожидает назначения рабочих', 'Ожидает завершения работ', 'Успешно завершен', 'Заказ не состоялся'];
    }

    /**
     * @var string The database table used by the model.
     */
    public $table = 'wms_crm_orders';

    /**
     * @var array Validation rules
     */
    public $rules = [];

    public $guarded = [];

    public $hasOne = [
        'detail' => OrderDetails::class,
        'review' => OrderReview::class,
        'company' => Company::class,
    ];

    public $hasMany = [
        'payments' => Payment::class,
        'documents' => Document::class
    ];

    public $belongsToMany = [
        'workers' => [
            Worker::class,
            'table' => 'wms_crm_order_workers',
            'otherKey' => 'worker_id',
            'key' => 'order_id'
        ],
    ];

    public $belongsTo = [
        'address' => [
            'Wms\Crm\Models\Address',
            'key' => 'address_id',
            'otherKey' => 'id'
        ],
        'company' => Company::class,
    ];

    /**
     * Scope для поиска по полям заказа, адреса, компании и партнёров
     */
    public function scopeSearch($query, $search)
    {
        if (!$search) {
            return $query;
        }

        // Поиск через DaData, если строка содержит "ООО"
        $dadataInns = [];
        if (stripos($search, 'ООО') !== false) {
            $dadataInns = $this->searchDaData($search);
        }

        return $query->where(function ($q) use ($search, $dadataInns) {
            // Полнотекстовый поиск по phone и name
            try {
                $q->orWhereRaw(
                    "MATCH (phone, name) AGAINST (? IN BOOLEAN MODE)",
                    [$this->fullTextWildcards($search)]
                );
            } catch (\Exception $e) {
                $q->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            }

            // Поиск по полям Address
            $q->orWhereHas('address', function ($q) use ($search) {
                $q->where('locality', 'like', "%{$search}%")
                  ->orWhere('street', 'like', "%{$search}%")
                  ->orWhere('house', 'like', "%{$search}%")
                  ->orWhere('korpus', 'like', "%{$search}%")
                  ->orWhere('building', 'like', "%{$search}%")
                  ->orWhere('room', 'like', "%{$search}%")
                  ->orWhere('note', 'like', "%{$search}%");
            });

            // Поиск по полю note в OrderDetails
            $q->orWhereHas('detail', function ($q) use ($search) {
                $q->where('note', 'like', "%{$search}%");
            });

            // Поиск по текстовым полям Company
            $q->orWhereHas('company', function ($q) use ($search, $dadataInns) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('site', 'like', "%{$search}%")
                  ->orWhere('inn', 'like', "%{$search}%")
                  ->orWhere('kpp', 'like', "%{$search}%")
                  ->orWhere('legal_address', 'like', "%{$search}%")
                  ->orWhere('rs_ks', 'like', "%{$search}%")
                  ->orWhere('bik', 'like', "%{$search}%")
                  ->orWhere('actual_address', 'like', "%{$search}%")
                  ->orWhere('ks', 'like', "%{$search}%")
                  ->orWhere('rs', 'like', "%{$search}%")
                  ->orWhere('full_name', 'like', "%{$search}%")
                  ->orWhere('ogrn', 'like', "%{$search}%")
                  ->orWhere('bank_title', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%")
                  ->orWhere('bookkeeperName', 'like', "%{$search}%")
                  ->orWhere('telegram_id', 'like', "%{$search}%")
                  ->orWhere('sh_contract', 'like', "%{$search}%")
                  ->orWhere('sh_doc', 'like', "%{$search}%")
                  ->orWhere('sh_bill', 'like', "%{$search}%")
                  ->orWhere('sh_debt', 'like', "%{$search}%");
                if (!empty($dadataInns)) {
                    $q->orWhereIn('inn', $dadataInns);
                }
            });

            // Поиск по текстовым полям Partners через связь company.partners
            $q->orWhereHas('company.partners', function ($q) use ($search, $dadataInns) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('inn', 'like', "%{$search}%")
                  ->orWhere('kpp', 'like', "%{$search}%")
                  ->orWhere('legal_address', 'like', "%{$search}%")
                  ->orWhere('rs_ks', 'like', "%{$search}%")
                  ->orWhere('bik', 'like', "%{$search}%")
                  ->orWhere('actual_address', 'like', "%{$search}%")
                  ->orWhere('bank_title', 'like', "%{$search}%")
                  ->orWhere('bank_address', 'like', "%{$search}%")
                  ->orWhere('ks', 'like', "%{$search}%")
                  ->orWhere('rs', 'like', "%{$search}%")
                  ->orWhere('full_name', 'like', "%{$search}%")
                  ->orWhere('ogrn', 'like', "%{$search}%")
                  ->orWhere('debt', 'like', "%{$search}%")
                  ->orWhere('down_payments', 'like', "%{$search}%");
                if (!empty($dadataInns)) {
                    $q->orWhereIn('inn', $dadataInns);
                }
            });
        });
    }

    /**
     * Поиск через DaData API
     */
    protected function searchDaData($query)
    {
        $apiKey = 'ВАШ_API_КЛЮЧ_DADATA'; // Замените на ваш API-ключ
        $url = 'https://suggestions.dadata.ru/suggestions/api/4_1/rs/suggest/party';

        $options = [
            'http' => [
                'method' => 'POST',
                'header' => [
                    'Content-Type: application/json',
                    'Accept: application/json',
                    'Authorization: Token ' . $apiKey,
                ],
                'content' => json_encode(['query' => $query, 'type' => 'LEGAL']),
            ],
        ];

        $context = stream_context_create($options);
        $result = @file_get_contents($url, false, $context);

        if ($result === false) {
            \Log::error('DaData API request failed');
            return [];
        }

        $response = json_decode($result, true);
        $inns = [];

        if (isset($response['suggestions']) && is_array($response['suggestions'])) {
            foreach ($response['suggestions'] as $suggestion) {
                if (isset($suggestion['data']['inn'])) {
                    $inns[] = $suggestion['data']['inn'];
                }
            }
        }

        \Log::info('DaData search for query: ' . $query . ', Found INNs: ' . json_encode($inns));
        return $inns;
    }

    public function todayOrTomorrow()
    {
        $now = Carbon::now();
        $date = Carbon::parse($this->required_at);
        if ($now->format('dmy') === $date->format('dmy'))
            return 'Сегодня, ';
        if ($now->addDay()->format('dmy') == $date->format('dmy')) {
            return 'Завтра, ';
        }
        return '';
    }

    /**
     * Обработчик поиска
     */
    public function onSearch()
    {
        $search = trim(post('q'));
        $days = post('days', 'day');
        $fromDate = post('from_date');
        $tillDate = post('till_date');

        $query = self::with(['detail', 'detail.brigadier', 'detail.partner', 'address', 'workers'])
            ->where('company_id', Auth::getUser()->company->id);

        if ($search) {
            $query->search($search);
        }

        if ($fromDate && $tillDate) {
            $query->whereBetween('required_at', [
                Carbon::parse($fromDate)->startOfDay(),
                Carbon::parse($tillDate)->endOfDay()
            ]);
        } else {
            $fromDate = Carbon::now();
            $tillDate = Carbon::now();

            if ($days === 'week') {
                $fromDate = $fromDate->addDays(-7);
                $tillDate = $tillDate->addDays(7);
            } elseif ($days === 'month') {
                $fromDate = $fromDate->addDays(-30);
                $tillDate = $tillDate->addDays(30);
            } else {
                $fromDate = $fromDate->addDays(-3);
                $tillDate = $tillDate->addDays(3);
            }

            $query->whereBetween('required_at', [
                $fromDate->startOfDay(),
                $tillDate->endOfDay()
            ]);
        }

        $orders = $query->orderBy('required_at', 'DESC')->get();

        \Log::info('Search query: ' . $search . ', Days: ' . $days . ', From: ' . $fromDate . ', Till: ' . $tillDate . ', Results: ' . $orders->count());

        $this->page['orders'] = $orders;
        $this->page['query'] = [
            'search' => $search,
            'days' => $days,
            'from_date' => $fromDate,
            'till_date' => $tillDate
        ];
    }

    public static function findLastOrderByAddress($companyId, $addressData)
    {
        $query = self::select(
                'wms_crm_orders.id',
                'wms_crm_orders.company_id',
                'wms_crm_orders.address_id',
                'wms_crm_orders.phone',
                'wms_crm_orders.name',
                'wms_crm_orders.email',
                'wms_crm_orders.payment_type',
                'wms_crm_orders.required_at',
                'wms_crm_addresses.locality',
                'wms_crm_addresses.street',
                'wms_crm_addresses.house',
                'wms_crm_addresses.korpus',
                'wms_crm_addresses.building',
                'wms_crm_addresses.room',
                'wms_crm_addresses.note'
            )
            ->join('wms_crm_addresses', 'wms_crm_orders.address_id', '=', 'wms_crm_addresses.id')
            ->where('wms_crm_orders.company_id', $companyId);

        if (!empty($addressData['fias_id'])) {
            $query->where('wms_crm_addresses.fias_id', $addressData['fias_id']);
        } else {
            if (!empty($addressData['locality'])) {
                $query->where('wms_crm_addresses.locality', 'like', '%' . $addressData['locality'] . '%');
            }
            if (!empty($addressData['street'])) {
                $query->where('wms_crm_addresses.street', 'like', '%' . $addressData['street'] . '%');
            }
            if (!empty($addressData['house'])) {
                $query->where('wms_crm_addresses.house', 'like', '%' . $addressData['house'] . '%');
            }
            if (isset($addressData['korpus']) && $addressData['korpus'] !== '') {
                $query->where('wms_crm_addresses.korpus', 'like', '%' . $addressData['korpus'] . '%');
            }
            if (isset($addressData['building']) && $addressData['building'] !== '') {
                $query->where('wms_crm_addresses.building', 'like', '%' . $addressData['building'] . '%');
            }
            if (isset($addressData['room']) && $addressData['room'] !== '') {
                $query->where('wms_crm_addresses.room', 'like', '%' . $addressData['room'] . '%');
            }
        }

        $query = $query->orderBy('wms_crm_orders.required_at', 'DESC')
                       ->first();

        if ($query) {
            \Log::info('Last order found for company_id: ' . $companyId . ', Address: ' . json_encode($addressData));
            return [
                'order_id' => $query->id,
                'phone' => $query->phone,
                'name' => $query->name,
                'email' => $query->email,
                'payment_type' => $query->payment_type,
                'required_at' => $query->required_at,
                'address' => [
                    'locality' => $query->locality,
                    'street' => $query->street,
                    'house' => $query->house,
                    'korpus' => $query->korpus,
                    'building' => $query->building,
                    'room' => $query->room,
                    'note' => $query->note
                ],
                'detail' => [
                    'note' => $query->detail ? $query->detail->note : null,
                    'payment_note' => $query->detail ? $query->detail->payment_note : null,
                    'email' => $query->detail ? $query->detail->email : null,
                    'partner_id' => $query->detail ? $query->detail->partner_id : null,
                    'partner_title' => $query->detail && $query->detail->partner ? $query->detail->partner->title : null,
                    'is_transport' => $query->detail ? $query->detail->is_transport : 0,
                    'is_telegram' => $query->detail ? $query->detail->is_telegram : 0,
                    'send_client' => $query->detail ? $query->detail->send_client : 0,
                    'send_sms' => $query->detail ? $query->detail->send_sms : 0,
                    'requires' => $query->detail && $query->detail->requires ? json_decode($query->detail->requires, true) : [],
                    'for_client' => $query->detail ? $query->detail->for_client : 0,
                    'for_worker' => $query->detail ? $query->detail->for_worker : 0,
                    'service_id' => $query->detail ? $query->detail->service_id : 0,
                    'workers' => $query->detail ? $query->detail->workers : 1,
                    'min_amount' => $query->detail ? $query->detail->min_amount : 0,
                    'min_hours' => $query->detail ? $query->detail->min_hours : 0,
                    'brigadier_id' => $query->detail ? $query->detail->brigadier_id : null,
                    'is_paid' => $query->detail ? $query->detail->is_paid : 0,
                ],
            ];
        }

        \Log::info('No order found for company_id: ' . $companyId . ', Address: ' . json_encode($addressData));
        return null;
    }
}
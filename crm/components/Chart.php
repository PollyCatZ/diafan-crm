<?php namespace Wms\Crm\Components;

use Carbon\Carbon;
use Cms\Classes\ComponentBase;
use Illuminate\Database\Eloquent\Builder;
use RainLab\User\Facades\Auth;
use Wms\Crm\Models\Order;
use Wms\Crm\Models\OrderDetails;
use Wms\Crm\Models\Partner;

class Chart extends ComponentBase
{
    public function componentDetails()
    {
        return [
            'name' => 'Chart Component',
            'description' => 'No description provided yet...'
        ];
    }

    public function defineProperties()
    {
        return [];
    }

    public function onRun()
    {
        $this->onSearch();
    }

    public function onSearch()
    {
        $company = Auth::getUser()->company;
        $days = 3;

        $start = Carbon::now()->addDays(-1 * $days);
        $end = Carbon::now()->addDays($days);

        if (post('days')) {
            $type = post('days');

            if (is_array($type)) {
                $start = Carbon::parse($type[0]);
                $end = Carbon::parse($type[1]);
            } else {
                if ($type == 'month') {
                    $start = Carbon::now()->startOfMonth();
                    $end = Carbon::now()->endOfMonth();
                } elseif ($type == 'week') {
                    $start = Carbon::now()->startOfWeek();
                    $end = Carbon::now()->endOfWeek();
                }
            }
        }

        $this->page['query'] = [
            'days' => post('days', 'day'),
        ];

        $orders = Order::with(['payments', 'review', 'detail'])->where([
            ['company_id', $company->id],
            ['status', '>=', '2']
        ])->whereBetween('required_at', [$start->toDateTimeString(), $end->toDateTimeString()])
            ->orderBy('required_at', 'ASC')
            ->get();

        $positive = 0;
        $reviews = [
            'positive' => 0,
            'no_review' => 0,
            'negative' => 0,
        ];
        $amounts = [
            'deal' => 0,
            'deb' => 0,
            'credit' => 0
        ];

        $amounts_by_dates = [];

        $last = null;
        $orders->map(function ($order) use (&$positive, &$amounts, &$reviews, &$amounts_by_dates, &$last) {
            $amounts['deal'] += $order->detail->min_amount;

            $date = Carbon::parse($order->required_at)->format('Y-m-d');

            if (!isset($amounts_by_dates[$date])) {
                $amounts_by_dates[$date] = [
                    'deal' => 0,
                    'deb' => 0,
                ];
            }

            $amounts_by_dates[$date]['deal'] += $order->detail->min_amount;
            $amounts_by_dates[$date]['deb'] += $order->detail->min_amount;

            $last_id = null;
            $order->payments->map(function ($payment) use ($order, &$date, &$amounts, &$amounts_by_dates) {

                if ($payment->bonus != null) {
                    // If fine
                    if ($payment->bonus) {
                        // If paid
                        if ($payment->status) {
                            $amounts['deb'] += abs($payment->amount);
                            $amounts_by_dates[$date]['deb'] += abs($payment->amount);
                        } else {
                            $amounts['credit'] += abs($payment->amount);
                        }
                    } else {
                        // If paid
                        if ($payment->status) {
                            $amounts['deb'] -= abs($payment->amount);
                            $amounts_by_dates[$date]['deb'] -= abs($payment->amount);
                        }
                    }
                } else {
                    // If worker must return money
                    if (!$payment->status && in_array($payment->transaction_type, [0, 1])) {
                        $amounts['deb'] += abs($payment->amount);
                        $amounts['credit'] += abs($payment->amount);
                    }
                    if ($payment->status) {
                        $amounts['deb'] += abs($payment->amount);
                    }

                    $amounts_by_dates[$date]['deb'] -= abs($payment->amount);
                }
            });


            if (!$order->review) {
                $reviews['no_review']++;
            } else {
                if ($order->review->status == 1) {
                    $positive++;
                    $reviews['positive']++;
                } else {
                    $reviews['negative']++;
                }
            }
        });

        $count = count($orders);

        $this->page['positive'] = $this->calcPercent($positive, $count);
        $this->page['amounts'] = $amounts;

        $this->page['revenue'] = collect($amounts_by_dates)->map(function ($day) {
            return $day['deal'];
        })->values();
        $this->page['balance'] = collect($amounts_by_dates)->map(function ($day) {
            return $day['deb'];
        })->values();

        $this->page['reviews'] = [
            'positive' => $this->calcPercent($reviews['positive'], $count),
            'no_review' => $this->calcPercent($reviews['no_review'], $count),
            'negative' => $this->calcPercent($reviews['negative'], $count)
        ];
        $this->page['orders'] = $orders;
        $this->page['days'] = $days;
        $this->page['dates'] = array_keys($amounts_by_dates);
    }

    protected function calcPercent($val, $count)
    {
        if ($count > 0) {
            return (int)($val / $count * 100);
        }
    }
}

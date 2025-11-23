<?php

namespace Wms\Crm\Classes\DocumentPrint\Templates;

use ApplicationException;
use Carbon\Carbon;
use October\Rain\Argon\Argon;
use PhpOffice\PhpWord\TemplateProcessor;
use RainLab\User\Facades\Auth;
use Wms\Crm\Classes\DocumentPrint\Interfaces\DocumentInputInterface;
use Wms\Crm\Classes\DocumentPrint\Interfaces\DocumentTemplateInterface;
use Wms\Crm\Classes\SumToString;
use Wms\Crm\Models\Company;
use Wms\Crm\Models\Document;
use Wms\Crm\Models\Order;
use Wms\Crm\Models\Partner;
use Wms\Crm\Models\Partnerservice;

class GenerateBill implements DocumentTemplateInterface
{
    public const HARD_MONTH = ['', 'Января', 'Февраля', 'Марта', 'Апреля', 'Мая', 'Июня',
        'Июля', 'Августа', 'Сентября', 'Октября', 'Ноября', 'Декабря'];

    public function supports(string $templateName): bool
    {
        return $templateName === $this->getName();
    }

    public function getName(): string
    {
        return 'Generate_Bill';
    }

    public function generate(DocumentInputInterface $documentInput): string
    {
        $post = post();

        // Загружаем необходимые сущности с проверками
        $company = Company::find(input('company_id'));
        $partner = Partner::find(input('partner_id'));
        $orderId = input('record_id');

        if (!$company) {
            throw new ApplicationException('Компания не найдена');
        }

        if (!$partner) {
            throw new ApplicationException('Партнёр не найден');
        }

        // Правильная загрузка заказа с деталями
        $order = Order::with('detail')->find($orderId);

        if (!$order) {
            throw new ApplicationException("Заказ #{$orderId} не найден");
        }

        if (!$order->detail) {
            throw new ApplicationException("У заказа #{$orderId} отсутствуют детали (order_detail)");
        }

        $orderDetail = $order->detail;
        $user        = Auth::getUser();
        $timeStampNow = Argon::now();

        $templateFilepath = plugins_path('wms/crm/classes/documentprint/templates/views/bill.docx');
        $template = new TemplateProcessor($templateFilepath);

        // Текущая дата
        $template->setValue('CurrentDate', Carbon::now()->day);
        $template->setValue('CurrentMonth', self::HARD_MONTH[Carbon::now()->month]);
        $template->setValue('CurrentM', Carbon::now()->month);
        $template->setValue('CurrentYear', Carbon::now()->year);
        $template->setValue('DocumentNumber', $order->id);

        // Услуги партнёра
        $partnerServices = Partnerservice::where('partner_id', $partner->id)->get();
        $servicesTotal   = $partnerServices->sum('price');

        // Основная сумма (только заказ + услуги партнёра)
        $baseAmount = $orderDetail->min_amount + $servicesTotal;

        if (isset($post['with_nds'])) {
            $taxPercent = $user->percent ?? 20;
            $taxAmount  = $baseAmount / 100 * $taxPercent;
            $totalWithTax = $baseAmount + $taxAmount;

            $template->setValue('TotalTax', $taxAmount);
            $template->setValue('TotalTaxPrice', $totalWithTax);
            $template->setValue('PartnerOrderPriceTotal', SumToString::convert($totalWithTax));
        } else {
            $template->setValue('TotalTax', '-');
            $template->setValue('TotalTaxPrice', $baseAmount);
            $template->setValue('PartnerOrderPriceTotal', SumToString::convert($baseAmount));
        }

        // Основная позиция — сам заказ
        $partnerOrderData = [];
        $countItems = 1;

        if (isset($post['with_nds'])) {
            $partnerOrderData[] = [
                'Count'                  => $countItems++,
                'PartnerCompanyTax'      => ($user->percent ?? 20) . '%',
                'PartnerOrderTitle'      => "Заказ #{$order->id} " . ($orderDetail->note ?? ''),
                'PartnerOrderPrice'      => $orderDetail->min_amount,
                'PartnerOrderPriceTax'   => $orderDetail->min_amount / 100 * ($user->percent ?? 20),
                'PriceTaxTotalOfAllOrder'=> $orderDetail->min_amount + ($orderDetail->min_amount / 100 * ($user->percent ?? 20)),
            ];
        } else {
            $partnerOrderData[] = [
                'Count'                  => $countItems++,
                'PartnerCompanyTax'      => 'Без НДС',
                'PartnerOrderTitle'      => "Заказ #{$order->id}",
                'PartnerOrderPrice'      => $orderDetail->min_amount,
                'PartnerOrderPriceTax'   => 'Без НДС',
                'PriceTaxTotalOfAllOrder'=> $orderDetail->min_amount,
            ];
        }

        // Дополнительные услуги партнёра
        $partnerServicesData = [];
        foreach ($partner->services as $service) {
            $quantity = 1;
            if (isset($post['with_nds'])) {
                $partnerServicesData[] = [
                    'Count'                           => $countItems++,
                    'PartnerCompanyTax'               => ($user->percent ?? 20) . '%',
                    'PartnerServiceTitle'             => $service->service ?? 'Услуга',
                    'PartnerServicePrice'             => $service->price,
                    'PartnerServicePriceTax'          => $service->price / 100 * ($user->percent ?? 20),
                    'PriceTaxTotalOfAllService'       => $service->price + ($service->price / 100 * ($user->percent ?? 20)),
                    'TotalPriceOfAllServiceWithTax'   => $servicesTotal / 100 * ($user->percent ?? 20),
                    'TotalPartnerServicePrice'        => $servicesTotal,
                    'TotalServicePriceWithTax'        => $servicesTotal + ($servicesTotal / 100 * ($user->percent ?? 20)),
                    'PartnerServicePriceAndQuntity'   => $quantity * $service->price,
                    'TotalPartnerServicePriceAndQuntity' => $quantity * $servicesTotal,
                ];
            } else {
                $partnerServicesData[] = [
                    'Count'                           => $countItems++,
                    'PartnerCompanyTax'               => 'Без НДС',
                    'PartnerServiceTitle'             => $service->service ?? 'Услуга',
                    'PartnerServicePrice'             => $service->price,
                    'PartnerServicePriceTax'          => 'Без НДС',
                    'PriceTaxTotalOfAllService'       => $service->price,
                    'TotalPriceOfAllServiceWithTax'   => $servicesTotal,
                    'TotalPartnerServicePrice'        => $servicesTotal,
                    'PartnerServicePriceAndQuntity'   => $quantity * $service->price,
                    'TotalPartnerServicePriceAndQuntity' => $quantity * $servicesTotal,
                ];
            }
        }

        // Заполняем таблицы и поля
        $template->cloneRowAndSetValues('PartnerServiceTitle', $partnerServicesData);
        $template->cloneRowAndSetValues('Count', $partnerOrderData);

        $template->setValue('PartnerTotalSumNoTax', $servicesTotal);
        $template->setValue('PartnerTotalSumTextNoTax', SumToString::convert($servicesTotal));

        $template->setValue('PartnerCompanyTitle', $partner->title ?? '—');
        $template->setValue('PartnerCompanyAddress', $partner->legal_address ?? '');
        $template->setValue('PartnerCompanyINN', $partner->inn ?? '');
        $template->setValue('PartnerCompanyKPP', $partner->kpp ?: '');
        $template->setValue('PartnerCompanyBankTitle', $partner->bank_title ?? '');
        $template->setValue('PartnerCompanyBik', $partner->bik ?? '');
        $template->setValue('PartnerCompanyRS', $partner->rs ?? '');
        $template->setValue('PartnerCompanyKS', $partner->ks ?? '');
        $template->setValue('PartnerCompanyOGRN', $partner->ogrn ?? '');

        $template->setValue('MyCompanyTitle', $company->title ?? '—');
        $template->setValue('MyOGRN', $company->ogrn ?? '');
        $template->setValue('MyKPP', $company->kpp ?? '');
        $template->setValue('MyCompanyAddress', $company->legal_address ?? '');
        $template->setValue('MyCompanyPhone', $user->phone ?? '');
        $template->setValue('MyCompanyINN', $company->inn ?? '');
        $template->setValue('MyCompanyFullName', $company->full_name ?? '');
        $template->setValue('MyCompanyBankTitle', $company->bank_title ?? '');
        $template->setValue('MyCompanyBik', $company->bik ?? '');
        $template->setValue('MyCompanyRS', $company->rs ?? '');
        $template->setValue('MyCompanyKS', $company->ks ?? '');
        $template->setValue('MyCompanyTax', $company->tax ?? '');

        // Сохраняем файл
        $filepath = temp_path("public/{$documentInput->getDocumentName()}-{$timeStampNow->getTimestamp()}.{$documentInput->getDocumentType()}");
        $template->saveAs($filepath);

        return $filepath;
    }
}
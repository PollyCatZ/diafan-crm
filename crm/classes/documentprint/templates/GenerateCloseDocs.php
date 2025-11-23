<?php

namespace Wms\Crm\Classes\DocumentPrint\Templates;

use October\Rain\Argon\Argon;
use October\Rain\Exception\ApplicationException;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\SimpleType\JcTable;
use PhpOffice\PhpWord\TemplateProcessor;
use RainLab\User\Facades\Auth;
use Validator;
use Wms\Crm\Classes\DocumentPrint\DocxToPdfGenerator;
use Wms\Crm\Classes\DocumentPrint\Interfaces\DocumentInputInterface;
use Wms\Crm\Classes\DocumentPrint\Interfaces\DocumentTemplateInterface;
use Wms\Crm\Models\Order;
use Wms\Crm\Models\Partner;
use Wms\Crm\Models\Partnerservice;
use Wms\Crm\Models\Represent;

class GenerateCloseDocs implements DocumentTemplateInterface
{

    public function supports(string $templateName): bool
    {
        return $templateName === $this->getName();
    }

    public function getName(): string
    {
        return 'CloseDocument';
    }

    public function generate(DocumentInputInterface $documentInput): string
    {
        $post = post();
        $template = new TemplateProcessor(__DIR__ . '/views/blankCloseDoc.docx');
        $myCompany = Auth::getUser()->company;
        $validator = Validator::make(
            $myCompany->toArray(),
            [
                'title' => 'required',
                'inn' => 'required',
                'legal_address' => 'required',
                'full_name' => 'required'
            ]
        );
        if ($validator->fails()) {
            throw new \ApplicationException('Заполните данные в настройках организации');
        }
        $partnerList = Represent::whereHas(
            'partner',
            function ($q) use ($myCompany) {
                $q->where('company_id', $myCompany->id);
            }
        )->get();
        $partnerServices = Partnerservice::where('partner_id', input('partner_id'))->get();
        $timeStampNow = Argon::now();
        $template->setValue('OrderId', $post['record_id']);
        $fullNameMyCompany = explode(' ', $myCompany->full_name);
        $template->setValue('MyCompanyLastName', $fullNameMyCompany[0]);
        $template->setValue('MyCompanyFirstName', mb_substr($fullNameMyCompany[1], 0, 1));
        $template->setValue('MyCompanyMiddleName', mb_substr($fullNameMyCompany[2], 0, 1));
        if ($post['date']) {
            $template->setValue('CurrentDate', $timeStampNow->day);
            $template->setValue('CurrentMonth', $timeStampNow->month);
            $template->setValue('CurrentYear', $timeStampNow->year);
            $template->setValue('CurrentShortYear', $timeStampNow->format('y'));
            $template->setValue('CurrentTextMonth', $timeStampNow->format('F'));
        } else {
            $dateCustom = explode('-', $post['date']);
            $template->setValue('CurrentTextMonth', $timeStampNow->format('F'));
            $template->setValue('CurrentDate', $dateCustom[0]);
            $template->setValue('CurrentMonth', $dateCustom[1]);
            $template->setValue('CurrentYear', $dateCustom[2]);
            $template->setValue('CurrentShortYear', $dateCustom[2]);
            $template->setValue('CurrentTextMonth', $dateCustom[1]);
        }

        if (!$partnerList->count()) {
            throw new ApplicationException('У контр-агента отсутствует представитель, Добавьте его в формате ФИО');
        }
        $inputData = $documentInput->getInputData();
        $partner = Partner::where('id', $inputData['partner_id'])->with(['services', 'represents'])->first();
        $getPartnerName = $partner->represents->first();
        $partnerFullName = explode(' ', $getPartnerName['name']);
        if (empty($partnerFullName[1])) {
            throw new ApplicationException('У контрагента не указана ФИО представителя , укажите в формате ФИО');
        }
        if (empty($partnerFullName[2])) {
            throw new ApplicationException(
                'У контрагента не указано отчество представителя , укажите в формате ФИО'
            );
        }
        $template->setValue('PartnerCompanyLastName', $partnerFullName[0]);
        $template->setValue('PartnerCompanyFirstName', mb_substr($partnerFullName[1], 0, 1));
        $template->setValue('PartnerCompanyMiddleName', mb_substr($partnerFullName[2], 0, 1));

        $bookkeeperName = explode(' ', $myCompany->bookkeeperName);
        if (!$bookkeeperName[0] || !$bookkeeperName[1] || !$bookkeeperName[2]) {
            throw new \ApplicationException('Добавтье бухгалтера в формате ФИО в настройках организации');
        }
        if ($bookkeeperName) {
            $template->setValue('BookkeeperLastName', $bookkeeperName[0]);
            $template->setValue('BookkeeperFirstName', mb_substr($bookkeeperName[1], 0, 1));
            $template->setValue('BookkeeperMiddleName', mb_substr($bookkeeperName[2], 0, 1));
        } else {
            $template->setValue('BookkeeperLastName', $fullNameMyCompany[0]);
            $template->setValue('BookkeeperFirstName', mb_substr($fullNameMyCompany[1], 0, 1));
            $template->setValue('BookkeeperMiddleName', mb_substr($fullNameMyCompany[2], 0, 1));
        }

        $template->setValue('PartnerINN', $partner->inn);
        $template->setValue('PartnerKPP', $partner->kpp);
        $template->setValue('PartnerTitle', $partner->title);
        $template->setValue('PartnerLegalAddress', $partner->legal_address);
        $template->setValue('MyCompanyTitle', $myCompany->title);
        $template->setValue('MyCompanyLegalAddress', $myCompany->legal_address);
        $template->setValue('MyCompanyINN', $myCompany->inn);
        $template->setValue('MyCompanyKPP', $myCompany->kpp ?: '');
        $template->setValue('DocumentId', $post['record_id']);

        $measure = [
            'hour' => 'час',
            'unit' => 'Ед',
            'piece' => 'Шт'
        ];
        $template->setValue('Measure', $measure[$post['measure']]);
        $partnerOrderData = [];
        $order = Order::find(input('record_id'))->with('detail')->first();
        $orderDetail = $order->detail;
        $partnerServicesData = [];
        $countItems = 1;
        $user = Auth::getUser();

        $percent = $user->percent / 100;

        //general calculate
        if (isset($post['with_nds'])) {
            //with tax
            if (!$post['quantity']) {
                $quantity = 1;
                $template->setValue('Quantity', 1);
                if (count($partnerServices)) {
                    $template->setValue(
                        'TotalPriceWithQuantity',
                        ($orderDetail->min_amount + $partner->services->sum('price')) * $quantity
                    );
                    $template->setValue(
                        'TotalServicePriceWithTax',
                        ($orderDetail->min_amount + $partner->services->sum(
                                'price'
                            )) + (($orderDetail->min_amount + $partner->services->sum(
                                    'price'
                                )) / 100 * $user->percent)
                    );
                    $template->setValue(
                        'TotalPriceTax',
                        ($orderDetail->min_amount + $partner->services->sum('price')) * $percent
                    );
                } else {
                    $template->setValue('TotalPriceWithQuantity', $partner->services->sum('price') * $quantity);
                    $template->setValue(
                        'TotalServicePriceWithTax',
                        $partner->services->sum('price') + ($partner->services->sum(
                                'price'
                            ) / 100 * $user->percent)
                    );
                    $template->setValue('TotalPriceTax', $partner->services->sum('price') * $percent);
                }
            } else {
                $quantity = $post['quantity'];
                $template->setValue('Quantity', $post['quantity']);
                if (count($partnerServices)) {
                    $template->setValue(
                        'TotalPriceWithQuantity',
                        ($orderDetail->min_amount + $partner->services->sum('price')) * $quantity
                    );
                    $template->setValue(
                        'TotalServicePriceWithTax',
                        ($orderDetail->min_amount + $partner->services->sum(
                                'price'
                            )) + (($orderDetail->min_amount + $partner->services->sum(
                                    'price'
                                )) / 100 * $user->percent)
                    );
                    $template->setValue(
                        'TotalPriceTax',
                        ($orderDetail->min_amount + $partner->services->sum('price')) * $percent
                    );
                } else {
                    $template->setValue('TotalPriceWithQuantity', $partner->services->sum('price'));
                    $template->setValue(
                        'TotalPriceWithQuantityTax',
                        ($partner->services->sum('price') + ($partner->services->sum(
                                    'price'
                                ) / 100 * $user->percent)) * $quantity
                    );
                    $template->setValue(
                        'TotalServicePriceWithTax',
                        $partner->services->sum('price') + ($partner->services->sum(
                                'price'
                            ) / 100 * $user->percent)
                    );
                    $template->setValue('TotalPriceTax', $partner->services->sum('price') * $percent);
                }
            }
        } else {
            //without tax
            if (!$post['quantity']) {
                $quantity = 1;
                $template->setValue('Quantity', 1);
                if (count($partnerServices)) {
                    $template->setValue(
                        'TotalPriceWithQuantity',
                        ($orderDetail->min_amount + $partner->services->sum('price'))
                    );
                    $template->setValue(
                        'TotalPriceWithQuantityTax',
                        ($orderDetail->min_amount + $partner->services->sum('price'))
                    );
                    $template->setValue(
                        'TotalServicePriceWithTax',
                        ($orderDetail->min_amount + $partner->services->sum('price'))
                    );
                    $template->setValue(
                        'TotalPriceTax',
                        ($orderDetail->min_amount + $partner->services->sum('price')) * $percent
                    );
                } else {
                    $template->setValue('TotalPriceWithQuantity', $partner->services->sum('price'));
                    $template->setValue('TotalPriceWithQuantityTax', $partner->services->sum('price'));
                    $template->setValue('TotalServicePriceWithTax', $partner->services->sum('price'));
                    $template->setValue('TotalPriceTax', $partner->services->sum('price') * $percent);
                }
            } else {
                $quantity = $post['quantity'];
                $template->setValue('Quantity', $quantity);
                if (count($partnerServices)) {
                    $template->setValue(
                        'TotalPriceWithQuantity',
                        ($orderDetail->min_amount + $partner->services->sum('price')) * $quantity
                    );
                    $template->setValue(
                        'TotalPriceWithQuantityTax',
                        ($orderDetail->min_amount + $partner->services->sum('price')) * $quantity
                    );
                    $template->setValue(
                        'TotalServicePriceWithTax',
                        ($orderDetail->min_amount + $partner->services->sum('price'))
                    );
                    $template->setValue('TotalPriceTax', 'Без НДС');
                } else {
                    $template->setValue('TotalPriceWithQuantity', $partner->services->sum('price') * $quantity);
                    $template->setValue('TotalPriceWithQuantityTax', $partner->services->sum('price') * $quantity);
                    $template->setValue('TotalServicePriceWithTax', $partner->services->sum('price'));
                    $template->setValue('TotalPriceTax', 'Без НДС');
                }
            }
        }

        if (isset($post['with_nds'])) {
            $partnerOrderData[] = [
                'Count' => $countItems++,
                'PartnerCompanyTax' => $user->percent . '%',
                'PartnerOrderTitle' => "Заказ #{$order->id} {$orderDetail->note} ",
                'PartnerOrderPrice' => $orderDetail->min_amount,
                'PartnerOrderPriceTax' => $orderDetail->min_amount / 100 * $user->percent,
                'PriceTaxTotalOfAllOrder' => $orderDetail->min_amount + ($orderDetail->min_amount / 100 * $user->percent),
            ];
        } else {
            $partnerOrderData[] = [
                'Count' => $countItems++,
                'PartnerCompanyTax' => 'Без НДС',
                'PartnerOrderTitle' => "Заказ #{$order->id}",
                'PartnerOrderPrice' => $orderDetail->min_amount,
                'PartnerOrderPriceTax' => 'Без НДС',
                'PriceTaxTotalOfAllOrder' => $orderDetail->min_amount,
            ];
        }


        $template->cloneRowAndSetValues('Count', $partnerOrderData);
        foreach ($partner->services as $service) {
            if (isset($post['with_nds'])) {
                if (!$post['quantity']) {
                    $quantity = 1;
                    $template->setValue('Quantity', 1);
                } else {
                    $quantity = $post['quantity'];
                    $template->setValue('Quantity', $post['quantity']);
                }
                $partnerServicesData[] = [
                    'Count' => $countItems++,
                    'PartnerCompanyTax' => $user->percent . '%',
                    'PartnerServiceTitle' => $service->service,
                    'PartnerServicePrice' => $service->price,
                    'PartnerServicePriceTax' => $service->price / 100 * $user->percent,
                    'PriceTaxTotalOfAllService' => $service->price + ($service->price / 100 * $user->percent),
                    'TotalPriceOfAllServiceWithTax' => $service->sum('price') / 100 * $user->percent,
                    'TotalPartnerServicePrice' => $service->sum('price'),
                    'TotalServicePriceWithTax' => $service->sum('price') + ($service->sum(
                                'price'
                            ) / 100 * $user->percent),
                    'PartnerServicePriceAndQuntity' => $quantity * $service->price,
                    'TotalPartnerServicePriceAndQuntity' => $quantity * $service->sum('price'),
                ];
            } else {
                if (!$post['quantity']) {
                    $quantity = 1;
                    $template->setValue('Quantity', 1);
                } else {
                    $quantity = $post['quantity'];
                    $template->setValue('Quantity', $post['quantity']);
                }
                $partnerServicesData[] = [
                    'Count' => $countItems++,
                    'PartnerCompanyTax' => 'Без НДС',
                    'PartnerServiceTitle' => $service->service,
                    'PartnerServicePrice' => $service->price,
                    'PartnerServicePriceTax' => 'Без НДС',
                    'PriceTaxTotalOfAllService' => $service->price,
                    'TotalPriceOfAllServiceWithTax' => $service->sum('price'),
                    'TotalPartnerServicePrice' => $service->sum('price'),
                    'PartnerServicePriceAndQuntity' => $quantity * $service->price,
                    'TotalPartnerServicePriceAndQuntity' => $quantity * $service->sum('price'),
                ];
            }
        }

        $template->cloneRowAndSetValues('Count', $partnerServicesData);
        $filepath = temp_path(
            "public/{$documentInput->getDocumentName()}-{$timeStampNow->getTimestamp()}.{$documentInput->getDocumentType()}"
        );
        $template->saveAs($filepath);
        return $filepath;
    }
}

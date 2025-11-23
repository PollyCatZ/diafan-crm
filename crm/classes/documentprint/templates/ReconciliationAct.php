<?php

namespace Wms\Crm\Classes\DocumentPrint\Templates;

use Carbon\Carbon;
use October\Rain\Argon\Argon;
use PhpOffice\PhpWord\TemplateProcessor;
use Wms\Crm\Classes\BankExchangeService;
use Wms\Crm\Classes\DocumentPrint\Interfaces\DocumentInputInterface;
use Wms\Crm\Classes\DocumentPrint\Interfaces\DocumentTemplateInterface;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Wms\Crm\Models\Partner;
use Wms\Crm\Models\PartnerPaymentOrder;


class ReconciliationAct implements DocumentTemplateInterface
{
    public function supports(string $templateName): bool
    {
        return $templateName === $this->getName();
    }

    public function getName(): string
    {
        return 'reconciliationAct';
    }

    public function getDateFormat()
    {
        return 'Y-m-d';
    }

    public function generate(DocumentInputInterface $documentInput): string
    {
        $post = post();
        $user = \Auth::getUser();
        $partner = $partner = Partner::where('id', $post['partner_id'])->where('company_id', $user->company->id)->first();
        if ($post['dateRange'] !== "null") {
            if ($post['dateRange'] === 'day') {
                $dateFrom = Argon::now()->subDay(1);
            }
            if ($post['dateRange'] === 'week') {
                $dateFrom = Argon::now()->subWeek(1);
            }
            if ($post['dateRange'] === 'month') {
                $dateFrom = Argon::now()->subMonth(1);
            }
            if ($post['dateRange'] === 'year') {
                $dateFrom = Argon::now()->subYears(1);
            }
            if ($post['dateRange'] === "null") {
                $dateFrom = Argon::createFromFormat('Y-m-d\TH:i:s.u\Z', post('date-from'), 0)->format('Y-m-d');
            }
            $dateTo = Argon::now()->format('Y-m-d');
        } else {
            $dateFrom = Argon::createFromFormat('Y-m-d\TH:i:s.u\Z', post('date-from'), 0)->format('Y-m-d');
            $dateTo = Argon::createFromFormat('Y-m-d\TH:i:s.u\Z', post('date-to'), 0)->format('Y-m-d');
        }
        $partnerPayment = PartnerPaymentOrder::where(function ($q) use ($dateFrom, $dateTo) {
            $q->where('document_created_at', '>=', $dateFrom);
            $q->where('document_created_at', '<=', $dateTo);
        })->get();
        if (!count($partnerPayment)) {
            throw new \ApplicationException('За выбранный период не найдено платежей.');
        }

        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load(__DIR__ . '/views/akt.xls');
        $timeStampNow = Argon::now();
        $worksheet = $spreadsheet->getActiveSheet();
        $documentData = [
            'CurrentYear' => $timeStampNow->format('Y'),
            'CurrentMonth' => $timeStampNow->format('F'),
            'CurrentDate' => $timeStampNow->format('d'),
            'CurrentFullDateNow' => $timeStampNow->format('d.m.y'),
            'MyCompanyName' => $user->company->title,
            'PartnerCompanyName' => $partner->title,
        ];
        //b3 CELL
        $b3 = $worksheet->getCell('b3')->getFormattedValue();
        $search = ['${CurrentYear}', '${MyCompanyName}', '${PartnerCompanyName}'];
        $replace = [$documentData['CurrentYear'], $documentData['MyCompanyName'], $documentData['PartnerCompanyName']];
        $worksheet->getCell('b3')->setValue(str_replace($search, $replace, $b3));

        //B5
        $b5 = $worksheet->getCell('b5')->getFormattedValue();
        $search = ['${MyCompanyName}', '${PartnerCompanyName}'];
        $replace = [$documentData['MyCompanyName'], $documentData['PartnerCompanyName']];
        $worksheet->getCell('b5')->setValue(str_replace($search, $replace, $b5));

        $worksheet->getCell('b7')->setValue('По данным' . ' ' . $documentData['MyCompanyName']);
        $worksheet->getCell('f7')->setValue('По данным' . ' ' . $documentData['PartnerCompanyName']);

        $b14 = $worksheet->getCell('b14')->getFormattedValue();
        $search = ['${MyCompanyName}'];
        $replace = [$documentData['MyCompanyName']];
        $worksheet->getCell('b14')->setValue(str_replace($search, $replace, $b14));
        $b15 = $worksheet->getCell('b15')->getFormattedValue();
        $search = ['${CurrentFullDateNow}'];
        $replace = [$documentData['CurrentFullDateNow']];
        $worksheet->getCell('b15')->setValue(str_replace($search, $replace, $b15));

        $f14 = $worksheet->getCell('f14')->getFormattedValue();
        $search = ['${PartnerCompanyName}'];
        $replace = [$documentData['PartnerCompanyName']];
        $worksheet->getCell('f14')->setValue(str_replace($search, $replace, $f14));
        $f15 = $worksheet->getCell('f15')->getFormattedValue();
        $search = ['${CurrentFullDateNow}'];
        $replace = [$documentData['CurrentFullDateNow']];
        $worksheet->getCell('f15')->setValue(str_replace($search, $replace, $f15));

        ////
        $worksheet->getCell('b17')->setValue('От' . ' ' . $documentData['MyCompanyName']);
        $worksheet->getCell('f17')->setValue('От' . ' ' . $documentData['PartnerCompanyName']);

        //Making initials from our company owner name
        $myCompanyOwnerName = explode(' ', $user->company->full_name);
        $myCompanySign = $myCompanyOwnerName[0] . '.' . mb_substr($myCompanyOwnerName[1], 0, 1) . '.' . mb_substr($myCompanyOwnerName[2], 0, 1);
        $worksheet->getCell('d19')->setValue($myCompanySign);
        $worksheet->getCell('b19')->setValue($myCompanyOwnerName[0]);

        $partnerCompanyOwnerName = explode(' ', $partner->represents->first()->name);
        if (!isset($partnerCompanyOwnerName[2])) {
            throw new \ApplicationException('В настройках контрагента у представителя отсутствует Отчество');
        }
        if (!isset($partnerCompanyOwnerName[0])) {
            throw new \ApplicationException('В настройках контрагента у представителя отсутствует Фамилия');
        }
        if (!isset($partnerCompanyOwnerName[1])) {
            throw new \ApplicationException('В настройках контрагента у представителя отсутствует Имя');
        }
        $partnerCompanySign = $partnerCompanyOwnerName[0] . '.' . mb_substr($partnerCompanyOwnerName[1], 0, 1) . '.' . mb_substr($partnerCompanyOwnerName[2], 0, 1);
        $worksheet->getCell('h19')->setValue($partnerCompanySign);
        $worksheet->getCell('f19')->setValue($partnerCompanyOwnerName[0]);
        //total summ
        $totalAmount = $partnerPayment->sum('amount');
        $worksheet->getCell('d11')->setValue($totalAmount);
        $worksheet->getCell('d12')->setValue($totalAmount);
        $worksheet->getCell('i11')->setValue($totalAmount);
        $worksheet->getCell('i12')->setValue($totalAmount);
        $worksheet->getCell('b15')->setValue("На {$documentData['CurrentFullDateNow']} задолженность в пользу {$documentData['MyCompanyName']} $totalAmount");
        $worksheet->getCell('f15')->setValue("На {$documentData['CurrentFullDateNow']} задолженность в пользу {$documentData['PartnerCompanyName']} $totalAmount");

        $rowInformation = [];
        foreach ($partnerPayment as $item) {
            $worksheet->insertNewRowBefore('10', count($partnerPayment))->setCellValue('b10', '');
            $row = [];
            $row[] = $item->document_created_at;
            $row[] = "Документ #$item->document_number";
            $row[] = $item->amount;
            $row[] = null;
            $row[] = $item->document_created_at;
            $row[] = "Документ #$item->document_number";
            $row[] = null;
            $row[] = $item->amount;
            $rowInformation[] = $row;
        }

        $spreadsheet->getActiveSheet()->fromArray($rowInformation, NULL, 'B10');

        $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xls');
        $filepath = temp_path("{$documentInput->getDocumentName()}-{$timeStampNow->getTimestamp()}.xls");
        $writer->save($filepath);
        return $filepath;
    }
}

<?php


namespace Wms\Crm\Classes\DocumentPrint\Templates;


use ApplicationException;
use Auth;
use Carbon\Carbon;
use October\Rain\Argon\Argon;
use PhpOffice\PhpWord\TemplateProcessor;
use System\Models\File;
use Wms\Crm\Classes\DocumentPrint\DocxToPdfGenerator;
use Wms\Crm\Classes\DocumentPrint\Interfaces\DocumentInputInterface;
use Wms\Crm\Classes\DocumentPrint\Interfaces\DocumentTemplateInterface;
use Wms\Crm\Models\Partner;
use Wms\Crm\Models\Partnerservice;

class GenerateAgreement implements DocumentTemplateInterface
{

    public const HARD_MONTH = [
        '',
        'Января',
        'Февраля',
        'Марта',
        'Апреля',
        'Мая',
        'Июня',
        'Июля',
        'Августа',
        'Сентября',
        'Октября',
        'Ноября',
        'Декабря'
    ];

    public function supports(string $templateName): bool
    {
        return $templateName === $this->getName();
    }

    public function getName(): string
    {
        return 'Generate_Agreement';
    }

    public function generate(DocumentInputInterface $documentInput): string
    {
        $hardCodeMonth = [
            '',
            'Января',
            'Февраля',
            'Марта',
            'Апреля',
            'Мая',
            'Июня',
            'Июля',
            'Августа',
            'Сентября',
            'Октября',
            'Ноября',
            'Декабря'
        ];
        $templateFilepath = plugins_path('wms/crm/classes/documentprint/templates/views/agreement.docx');
        $template = new TemplateProcessor($templateFilepath);
        $company = Auth::getUser()->company;
        $partner = Partner::find($documentInput->data['partner_id']);
        $template->setValue('CurrentDate', Carbon::now()->day);
        $template->setValue('CurrentMonth', $hardCodeMonth[Carbon::now()->month]);
        $template->setValue('CurrentYear', Carbon::now()->year);
        $template->setValue('PartnerCompanyTitle', $partner->title);
        $template->setValue('PartnerCompanyId', $partner->id);
        $template->setValue('PartnerCompanyAddress', $partner->legal_address);
        $template->setValue('PartnerCompanyINN', $partner->inn);
        $template->setValue('PartnerCompanyBankTitle', $partner->bank_title);
        $template->setValue('PartnerCompanyBik', $partner->bik);
        $template->setValue('PartnerCompanyRSCS', $partner->rs_ks);
        $template->setValue('PartnerCompanyRS', $partner->rs);
        $template->setValue('PartnerService', $partner->service);
        $template->setValue('PartnerCompanyKS', $partner->ks);
        $template->setValue('PartnerCompanyOGRN', $partner->ogrn);
        $partnerServices = Partnerservice::where('partner_id', $partner->id)->first();
        if (is_null($partnerServices)) {
            throw new ApplicationException('Вы не добавили услуги (Пункт 4)');
        }
        $template->setValue('PartnerServiceName', $partnerServices->service);
        $template->setValue('PartnerServicePrice', $partnerServices->price);
        $template->setValue('PartnerCompanyOGRN', $partner->ogrn);
        if ($partner->represents->first()) {
            $template->setValue('PartnerCompanyName', $partner->represents->first()->name);
        } else {
            throw new ApplicationException('Вы не добавили представителя (Пункт 3)');
        }
        $template->setValue('MyCompanyBik', $company->bik);
        $template->setValue('MyCompanyRS', $company->rs);
        $template->setValue('MyCompanyOGRN', $company->ogrn);
        $template->setValue('MyCompanyKS', $company->ks);
        $template->setValue('MyCompanyTitle', $company->title);
        $template->setValue('MyCompanyAddress', $company->legal_address);
        $template->setValue('MyCompanyINN', $company->inn);
        $template->setValue('MyCompanyBankTitle', $company->bank_title);
        $template->setValue('MyCompanyFull_Name', $company->full_name);
        if (!$company->city) {
            throw new ApplicationException('Вы не указали город в настройках организации');
        }
        $template->setValue('MyCompanyCity', $company->city);

        $temp_path = tempnam(sys_get_temp_dir(), 'PHPWord');
        $template->saveAs($temp_path);
        $file = (new File)->fromData(file_get_contents($temp_path), 'temp.docx');
        $partner->doc()->add($file);
        $docxToPdf = new DocxToPdfGenerator();
        $returnedPdf = $docxToPdf->initCurl($file->getPathAttribute());
        $linkToFile = new File();
        $linkToFile->fromFile($returnedPdf);
        $linkToFile->save();
        $partner->pdf()->add($linkToFile);

        if ($company->stamp && $company->signature) {
            $templateFile = plugins_path('wms/crm/classes/documentprint/templates/views/agreement_with_signature.docx');
            $template = new TemplateProcessor($templateFile);
            $timeStampNow = Argon::now();
            $template->setValue('CurrentDate', $timeStampNow->day);
            $template->setValue('CurrentMonth', $hardCodeMonth[$timeStampNow->month]);
            $template->setValue('CurrentYear', $timeStampNow->year);
            $template->setValue('PartnerCompanyTitle', $partner->title);
            $template->setValue('PartnerCompanyAddress', $partner->legal_address);
            $template->setValue('PartnerCompanyId', $partner->id);
            $template->setValue('PartnerCompanyINN', $partner->inn);
            $template->setValue('PartnerCompanyBankTitle', $partner->bank_title);
            $template->setValue('PartnerCompanyBik', $partner->bik);
            $template->setValue('PartnerCompanyRSCS', $partner->rs_ks);
            $template->setValue('PartnerCompanyRS', $partner->rs);
            $template->setValue('PartnerCompanyKS', $partner->ks);
            $template->setValue('PartnerCompanyOGRN', $partner->ogrn);
            $partnerServices = Partnerservice::where('partner_id', $partner->id)->first();
            $template->setValue('PartnerServiceName', $partnerServices->service);
            $template->setValue('PartnerServicePrice', $partnerServices->price);
            if ($partner->represents->first()) {
                $template->setValue('PartnerCompanyName', $partner->represents->first()->name);
            } else {
                throw new ApplicationException('Вы не добавили представителя (Пункт 3)');
            }
            $template->setValue('MyCompanyTitle', $company->title);
            $template->setValue('MyCompanyAddress', $company->legal_address);
            $template->setValue('MyCompanyINN', $company->inn);
            $template->setValue('MyCompanyBankTitle', $company->bank_title);
            $template->setValue('MyCompanyBik', $company->bik);
            $template->setValue('MyCompanyRS', $company->rs);
            $template->setValue('MyCompanyOGRN', $company->ogrn);
            $template->setValue('MyCompanyKS', $company->ks);
            $template->setValue('MyCompanyCity', $company->city);
            $template->setValue('MyCompanyFull_Name', $company->full_name);
            $template->setImageValue('MySig', $company->signature->getLocalPath());
            $template->setImageValue('MyLogo', $company->stamp->getLocalPath());
            $temp_path = temp_path() . '/PHPWord.docx';
            $template->saveAs($temp_path);
            $file = (new File)->fromData(file_get_contents($temp_path), 'temp_with_signature.docx');
            $partner->doc_with_signature()->add($file);
            $pdfSignLink = $docxToPdf->initCurl($file->getPathAttribute());
            $linkSignToFile = new File();
            $linkSignToFile->fromFile($pdfSignLink);
            $linkSignToFile->save();
            $partner->pdf_with_signature()->add($linkSignToFile);
            return $temp_path;
        }
        return $temp_path;
    }
}

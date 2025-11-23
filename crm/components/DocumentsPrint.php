<?php namespace Wms\Crm\Components;

use Cms\Classes\CodeBase;
use Cms\Classes\ComponentBase;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Redirect;
use Symfony\Component\HttpFoundation\Response;
use Wms\Crm\Classes\DocumentPrint\DTO\DocumentInput;
use Wms\Crm\Classes\DocumentPrint\PrintService;

class DocumentsPrint extends ComponentBase
{
    private $printService;

    public function __construct(CodeBase $cmsObject = null, $properties = [])
    {
        parent::__construct($cmsObject, $properties);

        $this->printService = App::make(PrintService::class);
    }

    public function componentDetails(): array
    {
        return [
            'name' => 'DocumentsPrint Component',
            'description' => 'No description provided yet...'
        ];
    }

    public function onPrintReconciliationAct(): Response
    {
        $input = new DocumentInput();
        $input->setTemplateName('reconciliationAct');
        $input->setDocumentName('test');
        $input->setInputData([]);
        $input->setDocumentType('docx');
        $filepath = $this->printService->print($input);

        return Redirect::to('/download-file/' . basename($filepath));
    }
}

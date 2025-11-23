<?php namespace Wms\Crm\Components;

use App;
use Auth;
use Carbon\Carbon;
use Cms\Classes\CodeBase;
use Cms\Classes\ComponentBase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use October\Rain\Exception\ApplicationException;
use October\Rain\Support\Facades\File;
use October\Rain\Support\Facades\Flash;
use System\Models\File as SystemFile;
use PhpOffice\PhpWord\TemplateProcessor;
use ValidationException;
use Wms\Crm\Classes\DocumentPrint\DocxToPdfGenerator;
use Wms\Crm\Classes\DocumentPrint\DTO\DocumentInput;
use Wms\Crm\Classes\DocumentPrint\PrintService;
use Wms\Crm\Classes\GenerateCloseDocs;
use Wms\Crm\Models\Document;
use Wms\Crm\Models\Order;
use Wms\Crm\Models\Partner;
use Wms\Crm\Models\Partnerservice;
use Wms\Crm\Models\Represent;


class CloseDocuments extends ComponentBase
{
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
            'name' => 'CloseDocuments Component',
            'description' => 'No description provided yet...'
        ];
    }

    public function defineProperties()
    {
        return [];
    }

    public function onRun()
    {
        $order = Order::where('id', $this->param('id'))->with('detail')->first();
        $this->page['record'] = $order;
        $partnerId = $order->detail->partner_id;
        $this->page['services'] = Partnerservice::where('partner_id', $partnerId)->get();
    }

    public function onMakeCloseDocs()
    {
        $user = Auth::getUser();
        $post = post();
        $documentInput = new DocumentInput();
        $documentInput->setDocumentName('CloseDocs');
        $documentInput->setDocumentType('docx');
        $documentInput->setInputData($post);
        $documentInput->setTemplateName('CloseDocument');
        $filepathDocx = $this->printService->print($documentInput);
        $docx = new SystemFile();
        $docx->fromFile($filepathDocx);
        $pdf = new DocxToPdfGenerator();
        $red = $pdf->initCurl($docx->getPathAttribute());
        $documentModel = new Document();
        $documentModel->order_id = $post['record_id'];
        $documentModel->docx()->add($docx);
        $documentModel->link = $docx->getLocalPath();
        $documentModel->user_id = $user->id;
        $documentModel->partner_id = $post['partner_id'];
        $documentModel->order_id = $this->param('id');
        $documentModel->type = 'docx';
        $documentModel->title = 'Закрывающий документ';
        $lastDocument = $documentModel->where('partner_id', $post['partner_id'])->latest('id')->first();
        $documentModel->number = $lastDocument->number + 1;
        $documentModel->save();
        @File::delete($filepathDocx);
        $documentsData = [
            [
                'type' => 'docx',
                'link' => url($docx->getPathAttribute())
            ],
            [
                'type' => 'pdf',
                'link' => url($red)
            ]
        ];
        $order = Order::where('id', $this->param('id'))->with('detail')->first();
        $represents = Represent::whereHas('partner', function ($q) use ($order) {
            $q->whereHas('orderDetails', function ($q) {
                $q->where('order_id', $this->param('id'));
            });
            $q->where('company_id', $order->company_id);
        })->get();
        return [
            '#formWithGeneratedLinks' => $this->renderPartial('formGeneretardFiles', ['represents' => $represents, 'documentsData' => $documentsData, 'order_id' => $this->param('id')]),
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
        $service = Partnerservice::where('partner_id', $postData['partner_id'])->where('id', $postData['service_id'])->first();
        if (!empty($postData['service_price'])) {
            $service->price = $postData['service_price'];
        } else {
            $service->service = @$postData['service_name'];
        }
        $service->save();
        return Flash::success('Данные обновленны');
    }

    public function onSendEmail()
    {
        $post = post();
        if (empty($post['represent_email'])) {
            throw new \ApplicationException('Вы не выбрали представителя');
        }
        $order = Order::where('id', post('order_id'))->with('detail')->first();
        $representsEmail = $post['represent_email'];
        $documentModel = Document::where('order_id', $post['order_id'])->latest()->first();
        Mail::send('wms.crm::mail.documents', [], function ($message) use ($representsEmail, $documentModel, $order) {
            $message->attach($documentModel->link, ['as' => "Закрытый документ №{$order->id} от " . Carbon::now()->format('d-m-y') . '.docx', 'mime' => 'application/docx']);
            foreach ($representsEmail as $key => $email) {
                if ($key == 0) {
                    $message->to($email);
                    continue;
                }
                $message->bcc($email);
            }
        });
        return Flash::success('Письма с документами отправлены');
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
            throw new ValidationException($validator);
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
}

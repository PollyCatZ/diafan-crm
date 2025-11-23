<?php namespace Wms\Crm\Components;

use Carbon\Carbon;
use Cms\Classes\ComponentBase;
use Cms\Classes\CodeBase;
use Flash;
use Illuminate\Support\Facades\Mail;
use October\Rain\Exception\ApplicationException;
use System\Models\File as SystemFile;
use Wms\Crm\Classes\DocumentPrint\DTO\DocumentInput;
use Wms\Crm\Classes\DocumentPrint\PrintService;
use October\Rain\Support\Facades\File;
use Wms\Crm\Models\Document;
use Wms\Crm\Models\Order;
use Wms\Crm\Models\Partner;


class PartnerPaymentOrders extends ComponentBase
{

    /**
     * @var PrintService
     */
    private $printService;

    public function componentDetails()
    {
        return [
            'name'        => 'PartnerPaymentOrders Component',
            'description' => 'No description provided yet...'
        ];
    }

    public function defineProperties()
    {
        return [];
    }

    public function __construct(CodeBase $cmsObject = null, $properties = [])
    {
        parent::__construct($cmsObject, $properties);
        $this->printService = \App::make(PrintService::class);
    }


    public function onRun() {
        $user = \Auth::getUser();
        $partner = Partner::where('id', $this->param('id'))->where('company_id', $user->company->id)->first();
        $this->page['partner'] = $partner;
    }

    public function onGenerateAct()
    {
        $user = \Auth::getUser();
        $post = post();
        $documentInput = new DocumentInput();
        $documentInput->setDocumentName('Акт_Сверки');
        $documentInput->setDocumentType('xlsx');
        $documentInput->setInputData($post);
        $documentInput->setTemplateName('reconciliationAct');
        $filepathxlsx = $this->printService->print($documentInput);
        $xlsx = new SystemFile();
        $xlsx->fromFile($filepathxlsx);
        $documentModel = new Document();
        $documentModel->order_id = $post['partner_id'];
        $documentModel->xlsx()->add($xlsx);
        $documentModel->link = $xlsx->getLocalPath();
        $documentModel->user_id = $user->id;
        $documentModel->partner_id = $post['partner_id'];
        $documentModel->order_id = get('order_id');
        $documentModel->type = 'xlsx';
        $documentModel->save();
        $lastDocument = $documentModel->where('type', 'xlsx')->where('order_id', get('order_id'))->latest('id')->first();
        if ($lastDocument) {
            $documentModel->number = $lastDocument->number + 1;
        } else {
            $documentModel->number = 1;
        }
        $documentModel->save();
        @File::delete($filepathxlsx);
        $documentsData = [
            [
                'type' => 'xlsx',
                'link' => url($xlsx->getPathAttribute())
            ],
        ];
        return [
            '#partialLinkGenerated' => $this->renderPartial('actDownloadLink', ['documentsData' => $documentsData]),
        ];
    }

    public function onSendEmail()
    {
        //todo send email
        $post = post();
        $get = get();
        $representsEmail = Partner::where('id', $this->param('id'))->with('represents');
        $documentModel = Document::where('order_id', $get['order_id'])->latest()->first();
        if (!$documentModel) {
            throw new \ApplicationException('Документ не найден, пожалуйста сгенерируйте документ прежде чем отправить письма.');
        }
        Mail::send('wms.crm::mail.documents', [], function ($message) use ($representsEmail, $documentModel, $get) {
            $message->attach($documentModel->link, ['as' => "Акт сверки №{$get['order_id']} от " . Carbon::now()->format('d-m-y') . '.xls', 'mime' => 'application/xls']);
            foreach ($representsEmail as $key => $email) {
                if ($key == 0) {
                    $message->to($email);
                    continue;
                }
                $message->bcc($email);
            }
        });
        if (count(Mail::failures()) > 0) {
            throw new \ApplicationException('Ошибка, письмо не отправлено, попробуйте ещё раз.');
        }
        return Flash::success('Письма с документами отправлены');
    }
}

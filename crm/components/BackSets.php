<?php

namespace Wms\Crm\Components;

use ApplicationException;
use Auth;
use Cms\Classes\CodeBase;
use Cms\Classes\ComponentBase;
use Flash;
use Fomvasss\Dadata\Facades\DadataSuggest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Mail\Mailer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Input;
use Redirect;
use Response;
use Swift_Mailer;
use Swift_SmtpTransport;
use System\Models\File;
use System\Models\File as SystemFile;
use Throwable;
use ValidationException;
use Validator;
use Wms\Crm\Classes\DocumentPrint\DocxToPdfGenerator;
use Wms\Crm\Classes\DocumentPrint\DTO\DocumentInput;
use Wms\Crm\Classes\DocumentPrint\PrintService;
use Wms\Crm\Models\Document;
use Wms\Crm\Models\Order;
use Wms\Crm\Models\OrderDetails;
use Wms\Crm\Models\Partner;
use Wms\Crm\Models\Partnerservice;
use Wms\Crm\Models\Represent;

class BackSets extends ComponentBase
{
    public $company;

    /**
     * @var PrintService
     */
    private $printService;

    public function __construct(CodeBase $cmsObject = null, $properties = [])
    {
        parent::__construct($cmsObject, $properties);
        $this->printService = \App::make(PrintService::class);
    }

    public function componentDetails()
    {
        return [
            'name' => 'Настройка профиля',
            'description' => 'Хранит в себе все настройки профиля'
        ];
    }

    public function defineProperties()
    {
        return [];
    }

    public function onRun()
    {
        if ($this->page->id === 'set-edit_partner') {
            $this->company = Partner::find($this->param('partner_id'));

            $user = Auth::getUser();

            if (!$this->company or !$user or !$user->company->hasPartner($this->param('partner_id'))) {
                return Response::make($this->controller->run('404')->getContent(), 404);
            }
        }
    }

    public function onSaveMySmtp()
    {
        $rules = [
            'host' => 'required',
            'port' => 'required',
            'secure' => 'required',
            'login' => 'required',
            'password' => 'required'
        ];

        $messages = [
            'host.required' => 'Хост обязателен для заполнения',
            'port.required' => 'Порт обязателен для заполнения',
            'secure.required' => 'SSL / TLS обязателен для заполнения',
            'login.required' => 'Логин обязателен для заполнения',
            'password.required' => 'Пароль обязателен для заполнения',
        ];

        $validator = Validator::make(post(), $rules, $messages);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $company = Auth::getUser()->company;
        $smtp = $company->smtp;

        if ($smtp) {
            $smtp->host = post('host');
            $smtp->login = post('login');

            if (post('password')) {
                $smtp->password = post('password');
            }

            $smtp->port = post('port');
            $smtp->secure = post('secure');

            $smtp->save();
        }

        $company->smtp()->create(
            [
                'host' => post('host'),
                'password' => post('password'),
                'login' => post('login'),
                'port' => post('port'),
                'secure' => post('secure'),
            ]
        );
    }

    public function onSendPartnerMail()
    {
        $rules = [
            'represent' => 'required'
        ];

        $messages = [
            'represent.required' => 'Обязательно нужно выбрать хотя бы 1-ого получателя'
        ];

        $validator = Validator::make(post(), $rules, $messages);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $company = Auth::getUser()->company;

        if (post('edit')) {
            $partner = Partner::find($this->param('partner_id'));
            $represent = Represent::find(post('represent'));
        } else {
            abort(400);
        }

        if (!$company->smtp) {
            \October\Rain\Support\Facades\Flash::error('Необходимо заполнить данные SMTP');
        }

        try {
            $transport = new Swift_SmtpTransport($company->smtp->host, $company->smtp->port);
            $transport->setUsername($company->smtp->login);
            $transport->setPassword($company->smtp->password);
            $transport->setEncryption(mb_strtoupper($company->smtp->secure));

            $mailer = new Swift_Mailer($transport);

            $mailer = new Mailer(app()->get('view'), $mailer, app()->get('events'));
            $mailer->alwaysFrom($company->smtp->login, Auth::getUser()->name);
            $mailer->alwaysFrom($company->smtp->login, Auth::getUser()->name);

            $status = post('status');

            $mailer->send(
                'wms.crm::mail.agreement',
                ['company' => $company, 'partner' => $partner, 'represent' => $represent],
                function ($message) use ($partner, $represent, $status) {
                    $message->to($represent->email);
                    $message->subject('Отправка договора');
                    if ($status) {
                        $message->attach($partner->doc_with_signature->getLocalPath());
                    } else {
                        $message->attach($partner->doc->getLocalPath());
                    }
                }
            );
        } catch (Throwable $e) {
            \October\Rain\Support\Facades\Flash::error('Произошла ошибка. Проверьте данные SMTP');
        }
    }

    public function onSaveMyCompany()
    {
        $rules = [
            'title' => 'required',
            'inn' => 'required',
            'legal_address' => 'required',
            'rs' => 'required',
            'ks' => 'required',
            'bik' => 'required',
            'actual_address' => 'required',
            'bank_title' => 'required',
            'city' => 'required',
        ];

        $messages = [
            'title.required' => 'Название компании обязательно для заполнения',
            'inn.required' => 'ИНН обязательно для заполнения',
            'legal_address.required' => 'Юридический адрес обязателен для заполнения',
            'rs.required' => 'Расчётный счёт обязателен для заполнения',
            'ks.required' => 'Кореспондентский счёт обязателен для заполнения',
            'bik.required' => 'БИК обязателен для заполнения',
            'actual_address.required' => 'Адрес для корреспонденции обязателен для заполнения',
            'bank_title.required' => 'Адрес для наименования банка обязателен для заполнения'
        ];

        $data = post();
        $validator = Validator::make(post(), $rules, $messages);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $company = Auth::getUser()->company;
        $company->title = post('title');
        $company->inn = post('inn');
        $company->kpp = post('kpp');
        $company->legal_address = post('legal_address');
        $company->rs = post('rs');
        $company->ks = post('ks');
        $company->bank_title = post('bank_title');
        $company->ogrn = post('ogrn');
        $company->bik = post('bik');
        $company->full_name = post('full_name');
        $company->actual_address = post('actual_address');
        $company->city = post('city');
        $company->telegram_id = post('telegram_id');
        $company->bookkeeperName = post('bookkeeperName');
        if (is_null(post('with_nds'))) {
            $company->with_nds = 0;
        } else {
            $company->with_nds = post('with_nds');
        }
        $company->stamp = Input::file('stamp');
        $company->signature = Input::file('signature');
        $company->sh_contract = post('sh_contract');
        $company->sh_doc = post('sh_doc');
        $company->sh_bill = post('sh_bill');
        $company->sh_debt = post('sh_debt');
        $company->save();

        Flash::success('Данные успешно сохранены');

        return Redirect::refresh();
    }

    public function onUploadStamp()
    {
        $image = Input::all();

        $file = (new File())->fromPost($image['stamp']);

        return [
            '#uploadStamp' => '<img src="' . $file->getThumb(
                    120,
                    128,
                    ['mode' => 'crop']
                ) . '" class="preview-img" alt="">',
            '#removeStamp' => '<a href="#" class="btn__red h-auto no-underline reset-img-preview" data-request="onDeleteStamp">Удалить</a>',
        ];
    }

    public function onDeleteStamp()
    {
        $stamp = Auth::getUser()->company->stamp;

        if ($stamp) {
            $stamp->delete();
        }

        return [
            '#uploadStamp' => '<img src="/themes/default/assets/img/stamp.png" class="preview-img" alt="">',
            '#removeStamp' => '',
        ];
    }

    public function onUploadSignature()
    {
        $image = Input::all();

        $file = (new File())->fromPost($image['signature']);

        return [
            '#uploadSignature' => '<img src="' . $file->getThumb(
                    120,
                    128,
                    ['mode' => 'crop']
                ) . '" class="preview-img" alt="">',
            '#removeSignature' => '<a href="#" class="btn__red h-auto no-underline reset-img-preview" data-request="onDeleteSignature">Удалить</a>',
        ];
    }

    public function onDeleteSignature()
    {
        $signature = Auth::getUser()->company->signature;

        if ($signature) {
            $signature->delete();
        }

        return [
            '#uploadSignature' => '<img src="/themes/default/assets/img/pen.png" class="preview-img" alt="">',
            '#removeSignature' => '',
        ];
    }

    public function onSavePartner()
    {
        $rules = [
            'title' => 'required',
            'inn' => 'required',
            'legal_address' => 'required',
            'rs' => 'required',
            'ks' => 'required',
            'bik' => 'required',
            'actual_address' => 'required',
            'bank_title' => 'required'
        ];

        $messages = [
            'title.required' => 'Название компании обязательно для заполнения',
            'inn.required' => 'ИНН обязательно для заполнения',
            'legal_address.required' => 'Юридический адрес обязателен для заполнения',
            'ks.required' => 'Кореспондентский счёт обязателен для заполнения',
            'rs_ks.required' => 'РС/КС обязателен для заполнения',
            'rs.required' => 'Расчётный счёт обязателен для заполнения',
            'bik.required' => 'БИК обязателен для заполнения',
            'actual_address.required' => 'Адрес для корреспонденции обязателен для заполнения',
            'bank_title.required' => 'Адрес для наименования банка обязателен для заполнения',
        ];

        $data = post();
        $validator = Validator::make(post(), $rules, $messages);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $company = Auth::getUser()->company;

        if (post('edit')) {
            $partner = Partner::find($this->param('partner_id'));
        } else {
            $partner = new Partner;
        }

        $partner->title = post('title');
        $partner->inn = post('inn');
        $partner->kpp = post('kpp');
        $partner->legal_address = post('legal_address');
        $partner->rs_ks = post('rs_ks');
        $partner->rs = post('rs');
        $partner->ks = post('ks');
        $partner->ogrn = post('ogrn');
        $partner->bik = post('bik');
        $partner->actual_address = post('actual_address');
        $partner->company_id = $company->id;
        $partner->bank_title = post('bank_title');
        $partner->bank_address = post('bank_address');
        $partner->full_name = post('full_name');
        $partner->save();

        return Redirect::to('settings-partners');
    }

    public function onAddRepresent()
    {
        $rules = [
            'rep_name' => 'required',
            'rep_phone' => 'required',
            'rep_email' => 'required|email',
        ];

        $messages = [
            'rep_name.required' => 'ФИО представителя обязательно для заполнения',
            'rep_phone.required' => 'Телефон представителя обязателен для заполнения',
            'rep_email.required' => 'Email представителя обязателен для заполнения',
            'rep_email.email' => 'Необходимо ввести правильный email',
        ];

        $data = post();

        $validator = Validator::make(post(), $rules, $messages);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $partner = Partner::find($this->param('partner_id'));

        $rep = new Represent;
        $rep->name = post('rep_name');
        $rep->phone = post('rep_phone');
        $rep->email = post('rep_email');
        $rep->partner_id = $partner->id;
        $rep->save();

        $partner->load('represents');

        return [
            '#represents' => $this->renderPartial($this . '::make_represents', ['represents' => $partner->represents]),
            '#sendRepresents' => $this->renderPartial(
                $this . '::make_represents_chbk',
                ['represents' => $partner->represents]
            )
        ];
    }

    public function onDelRepresent()
    {
        $partner = Partner::find($this->param('partner_id'));

        if ($partner->represents->contains(post('represent_id'))) {
            Represent::destroy(post('represent_id'));
        }
        $partner->load('represents');

        return [
            '#represents' => $this->renderPartial($this . '::make_represents', ['represents' => $partner->represents]),
            '#sendRepresents' => $this->renderPartial(
                $this . '::make_represents_chbk',
                ['represents' => $partner->represents]
            )
        ];
    }

    public function onAddService()
    {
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

        $partner = Partner::find($this->param('partner_id'));
        $service = new Partnerservice;
        $service->service = post('service_service');
        $service->price = post('service_price');
        $service->partner_id = $partner->id;
        $service->save();

        $partner->load('services');

        return [
            '#services' => $this->renderPartial($this . '::make_services', ['services' => $partner->services]),
        ];
    }

    public function onDelService()
    {
        $partner = Partner::find($this->param('partner_id'));

        if ($partner->services->contains(post('service_id'))) {
            Partnerservice::destroy(post('service_id'));
        }

        $partner->load('services');

        return [
            '#services' => $this->renderPartial($this . '::make_services', ['services' => $partner->services]),
        ];
    }

    public function onSearch()
    {
        $company = Auth::getUser()->company;

        if (strlen(post('q')) > 2) {
            $partners = Partner::where('company_id', $company->id)->where('title', 'like', '%' . post('q') . '%')->get(
            );

            return [
                '#partnerList' => $this->renderPartial($this . '::make_partnerlist', ['partners' => $partners]),
            ];
        } else {
            $partners = Partner::where('company_id', $company->id)->get();

            return [
                '#partnerList' => $this->renderPartial($this . '::make_partnerlist', ['partners' => $partners]),
            ];
        }
    }

    /**
     * @return JsonResponse
     */
    public function onRequestByINN()
    {
        $suggest = Cache::remember(
            'party.' . post('q'),
            10,
            function () {
                return DadataSuggest::suggest("party", ["query" => post('q'), 'count' => 1]);
            }
        );
        if ($suggest) {
            return response()->json($suggest);
        }

        abort(400);
    }

    /**
     * @return JsonResponse
     */
    public function onRequestByBIK()
    {
        $suggest = Cache::remember(
            'bank.' . post('q'),
            10,
            function () {
                return DadataSuggest::suggest("bank", ["query" => post('q'), 'count' => 1]);
            }
        );
        if ($suggest) {
            return response()->json($suggest);
        }
        abort(400);
    }

    public function onMakeAgreement()
    {
        $user = Auth::getUser();
        $post = [
            'post' => post(),
            'partner_id' => $this->param('partner_id')
        ];
        $documentInput = new DocumentInput();
        $documentInput->setDocumentName('MakeAgreement');
        $documentInput->setDocumentType('docx');
        $documentInput->setInputData($post);
        $documentInput->setTemplateName('Generate_Agreement');
        $filepathDocx = $this->printService->print($documentInput);
        $docx = new SystemFile();
        $docx->fromFile($filepathDocx);
        $documentModel = new Document();
        $documentModel->order_id = null;
        $documentModel->docx()->add($docx);
        $documentModel->link = $docx->getLocalPath();
        $documentModel->user_id = $user->id;
        $documentModel->partner_id = $post['partner_id'];
        $documentModel->order_id = $this->param('id');
        $documentModel->type = 'docx';
        $documentModel->title = 'Договор';
        $lastDocument = $documentModel->where('partner_id', $post['partner_id'])->latest('id')->first();
        $documentModel->number = $lastDocument->number + 1;
        $documentModel->save();
        return Redirect::refresh();
    }

    public function onRemindDebt()
    {
        $user = Auth::getUser();
        $partner = Partner::where('id', post('partner_id'))->first();
        $partnerDoNotHaveDebt = OrderDetails::where('is_paid', 0)
            ->where('partner_id', $partner->id)
            ->whereHas(
                'order',
                function (Builder $q) use ($user) {
                    $q->where('company_id', $user->company_id);
                }
            )->get();
        if (!count($partnerDoNotHaveDebt)) {
            throw new ApplicationException('У данного партнёра, отсутствует задолжность');
        }
        $represents = Represent::where('partner_id', post('partner_id'))->whereHas(
            'partner',
            function ($query) use ($user) {
                $query->where('company_id', $user->company_id);
            }
        )->get();
        $vars = [
            'services' => $partner->services()->get(),
        ];
        if (!count($vars['services'])) {
            throw new ApplicationException('У данного партнёра, отсутствует задолжность');
        }
        Mail::send(
            'wms.crm::mail.reminddebt',
            $vars,
            function ($message) use ($represents) {
                foreach ($represents as $email) {
                    $message->bcc($email->email);
                }
            }
        );
        Flash::success('Письмо отправлено');
    }
}

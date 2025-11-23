<?php namespace Wms\Crm\Components;

use Backend\Models\User;
use Cms\Classes\ComponentBase;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Input;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use October\Rain\Exception\ApplicationException;
use October\Rain\Exception\ValidationException;
use October\Rain\Support\Facades\Flash;
use Wms\Crm\Classes\BankExchangeService;

class Help extends ComponentBase
{
    private $bankExchangeService;

    public function componentDetails()
    {
        return [
            'name' => 'Help Component',
            'description' => 'No description provided yet...'
        ];
    }

    public function onGetBankBill()
    {
        if (!Input::hasFile('bankBill')) {
            throw new ApplicationException('Файл выписки не загружен');
        }

        $file = Input::file('bankBill');
        $this->getBankExchangeService()->parseExchangeDocument($file->getRealPath());
    }


    public function onSend()
    {
        $v = Validator::make(post(), [
            'name' => 'required',
            'phone' => 'required',
            'email' => 'required|email',
            'text' => 'required'
        ]);

        if ($v->fails()) {
            throw new ValidationException($v);
        }

        Mail::sendTo(User::first()->email, 'wms.crm::mail.message', [
            'subject' => 'Поступило обращения с формы поддержки',
            'name' => post('name'),
            'phone' => post('phone'),
            'email' => post('email'),
            'text' => post('text'),
        ]);

        Flash::success('Спасибо. Ваше обращение успешно отправлено. Скоро мы с вами свяжемся');
    }

    public function getBankExchangeService(): BankExchangeService
    {
        if ($this->bankExchangeService) {
            return $this->bankExchangeService;
        }
        $this->bankExchangeService = App::make(BankExchangeService::class);
        return $this->bankExchangeService;
    }
}

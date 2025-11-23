<?php

namespace Wms\Crm\Classes;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Kily\Tools1C\ClientBankExchange\Parser;
use October\Rain\Exception\ApplicationException;
use RainLab\User\Models\User;
use Wms\Crm\Models\OrderDetails;
use Wms\Crm\Models\Partner;
use Wms\Crm\Models\PartnerPaymentOrder;

class BankExchangeService
{
    private $user;

    public function __construct(User $user)
    {
        $this->user = $user;
    }

    public function parseExchangeDocument(string $filepath): void
    {
        $billFile = new Parser($filepath);

        foreach ($billFile->documents as $document) {
            $this->parseDocument($document);
        }
    }

    private function parseDocument($document): void
    {
        if ($document->type !== 'Платежное поручение') {
            return;
        }

        $partner = Partner::where('inn', $document['ПлательщикИНН'])->first();

        if (!$partner) {
            throw new ApplicationException('Контр агент с данными из документа, не найден !');
        }

        $partnerOrderDetailsQuery = OrderDetails::where('is_paid', 0)
            ->where('partner_id', $partner->id)
            ->whereHas('order', function (Builder $q) {
                $q->where('status', 2);
                $q->where('company_id', $this->user->company_id);
            });

        $partnerOrderDetails = $partnerOrderDetailsQuery->get();
        if (count($partnerOrderDetails) === 0) {
            return;
        }

        $this->createPartnerPaymentOrderRecord($document, $partner);

        $totalOrdersCredit = $partnerOrderDetails->sum('min_amount');
        $documentTotal = $document['Сумма'];

        if ($partner->debt > 0) {
            $documentTotal -= $partner->debt;
            $partner->debt = 0;
        }

        if ($partner->down_payments > 0) {
            $documentTotal += $partner->down_payments;
            $partner->down_payments = 0;
        }

        $balance = $documentTotal - $totalOrdersCredit;
        if ($balance < 0) {
            $partner->debt = abs($balance);
        } else {
            $partner->down_payments = $balance;
        }

        $partner->save();
        $partnerOrderDetailsQuery->update(['is_paid' => 1]);
    }

    private function createPartnerPaymentOrderRecord($document, Partner $partner): PartnerPaymentOrder
    {
        $partnerPaymentOrder = new PartnerPaymentOrder();
        $partnerPaymentOrder->document_number = $document['Номер'];
        $partnerPaymentOrder->partner_id = $partner->id;
        $partnerPaymentOrder->company_id = $this->user->company_id;
        $partnerPaymentOrder->amount = $document['Сумма'];
        $partnerPaymentOrder->partner_inn = $document['ПлательщикИНН'];
        $partnerPaymentOrder->company_inn = $document['ПолучательИНН'];
        $partnerPaymentOrder->document_created_at = Carbon::createFromFormat('Y-m-d', $document['Дата']);
        $partnerPaymentOrder->save();

        return $partnerPaymentOrder;
    }
}

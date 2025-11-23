<?php


namespace Wms\Crm\Classes;


class TelegramApi
{
    private $token = '1444454073:AAFVG9gTYXzMjrxDrVxDjEfYD4Pt2KWGdVw'; //JobStarterBot - user name; job-starter - bot name.
    private $chatID = '';

    public function __construct($chatID)
    {
        $this->chatID = $chatID;
    }

    public function toLog($txt)
    {
        $f = $_SERVER['DOCUMENT_ROOT'].'/lslog.html';
        $fi = file_get_contents($f);
        $txt = (is_array($txt))? print_r($txt, true): $txt;
        $fi .= '<br>'.date('Y-m-d H:i:s').': '.$txt;
        file_put_contents($f, $fi);
    }

    public function send($text)
    {
        //$this->toLog('CHATID: '.$this->chatID);
        if(empty($this->chatID))
        {
            return false;
        }
        //$this->toLog('TEXT: '.$text);
        $ch = curl_init();
        curl_setopt_array(
            $ch,
            array(
                CURLOPT_URL => 'https://api.telegram.org/bot'.$this->token.'/sendMessage',
                CURLOPT_POST => TRUE,
                CURLOPT_RETURNTRANSFER => TRUE,
                CURLOPT_TIMEOUT => 10,
                CURLOPT_POSTFIELDS => array(
                    'chat_id' => $this->chatID,
                    //'text' => '"'.$text.'"',
                    'text' => $text,
                ),
                //CURLOPT_PROXY => '46.5.217.247:30485',
                //CURLOPT_PROXYUSERPWD => 'login:password',
                //CURLOPT_PROXYTYPE => CURLPROXY_HTTP,
                //CURLOPT_PROXYAUTH => CURLAUTH_BASIC,
            )
        );
        $result = curl_exec($ch);
        //$this->toLog($result);
    }
}

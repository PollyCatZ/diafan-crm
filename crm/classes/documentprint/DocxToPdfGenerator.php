<?php

namespace Wms\Crm\Classes\DocumentPrint;

use Illuminate\Support\Facades\Auth;
use System\Models\File;

class DocxToPdfGenerator
{

    public const DOCKER_API_URL = "http://pdf.wmstudio.su:3002/?url=";

    public function initCurl($docxPath)
    {
        $ch = curl_init();
        curl_setopt(
            $ch,
            CURLOPT_URL,
            self::DOCKER_API_URL.$docxPath
        );
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_HEADER, 0);

        $output = curl_exec($ch);

        $file = new File();
        $file->fromData($output, 'preparedDocument.pdf');
        $file->save();
        curl_close($ch);
        return $file->getPathAttribute();
    }
}

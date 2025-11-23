<?php

namespace Wms\Crm\Classes;

use Illuminate\Support\Facades\Response;
use October\Rain\Support\Facades\File;
use Symfony\Component\HttpKernel\Exception\HttpException;

class DownloadController
{

    public function download($name): \Symfony\Component\HttpFoundation\Response
    {
        $filepath = temp_path('public/' . $name);

        if (!file_exists($filepath)) {
            throw new HttpException(404, 'File not found');
        }

        $headers = Response::download($filepath, $name)->headers->all();
        $response = Response::make(File::get($filepath), 200, $headers);

        @File::delete($filepath);
        return $response;
    }
}

<?php

namespace Wms\Crm\Providers;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Wms\Crm\Classes\DocumentPrint\Interfaces\DocumentTemplateInterface;
use Wms\Crm\Classes\DocumentPrint\PrintService;

class DocumentPrintProvider extends ServiceProvider
{
    private const TEMPLATES_PATH = 'wms/crm/classes/documentprint/templates';
    private const TEMPLATES_NAMESPACE = '\Wms\Crm\Classes\DocumentPrint\Templates\\';

    public function register(): void
    {
        $templateFiles = array_filter(scandir(plugins_path(self::TEMPLATES_PATH)), function ($file) {
            return mb_strpos($file, '.php') !== false;
        });

        $classes = [];
        foreach ($templateFiles as $file) {
            $className = str_limit($file, -4, null);
            $classes[] = self::TEMPLATES_NAMESPACE . $className;
        }

        $this->app->tag($classes, ['document-templates']);

        $this->app->bind(PrintService::class, function (Application $app) {
            return new PrintService($app->tagged('document-templates'));
        });
    }
}

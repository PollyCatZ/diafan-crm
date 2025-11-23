<?php

namespace Wms\Crm\Classes\DocumentPrint;

use Wms\Crm\Classes\DocumentPrint\Exceptions\DocumentTemplateNotFound;
use Wms\Crm\Classes\DocumentPrint\Interfaces\DocumentInputInterface;
use Wms\Crm\Classes\DocumentPrint\Interfaces\DocumentTemplateInterface;

class PrintService
{
    /**
     * @var iterable|DocumentTemplateInterface[]
     */
    private $templates;

    public function __construct(iterable $templates)
    {
        $this->templates = $templates;
    }

    public function print(DocumentInputInterface $documentInput): string
    {
        $template = $this->getTemplateByName($documentInput->getTemplateName());

        return $template->generate($documentInput);
    }

    private function getTemplateByName($name): DocumentTemplateInterface
    {
        foreach ($this->templates as $template) {
            if ($template->supports($name)) {
                return $template;
            }
        }

        throw new DocumentTemplateNotFound('Template class not found, check service container bindings');
    }
}

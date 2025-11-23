<?php

namespace Wms\Crm\Classes\DocumentPrint\DTO;

use Wms\Crm\Classes\DocumentPrint\Interfaces\DocumentInputInterface;

class DocumentInput implements DocumentInputInterface
{
    public $data;
    private $documentName;
    private $templateName;
    private $documentType;

    public function setInputData(array $data): void
    {
        $this->data = $data;
    }

    public function getInputData(): array
    {
        return $this->data;
    }

    public function getDocumentName(): string
    {
        return $this->documentName;
    }

    public function setDocumentName(string $documentName): void
    {
        $this->documentName = $documentName;
    }

    public function getTemplateName(): string
    {
        return $this->templateName;
    }

    public function setTemplateName(string $templateName): void
    {
        $this->templateName = $templateName;
    }

    public function getDocumentType(): string
    {
        return $this->documentType;
    }

    public function setDocumentType(string $documentType): void
    {
        $this->documentType = $documentType;
    }
}

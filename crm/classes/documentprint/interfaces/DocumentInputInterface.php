<?php

namespace Wms\Crm\Classes\DocumentPrint\Interfaces;

interface DocumentInputInterface
{
    public function getInputData(): array;

    public function getDocumentName(): string;

    public function getTemplateName(): string;

    public function getDocumentType(): string;
}

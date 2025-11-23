<?php

namespace Wms\Crm\Classes\DocumentPrint\Interfaces;

interface DocumentTemplateInterface
{
    public function supports(string $templateName): bool;

    public function getName(): string;

    public function generate(DocumentInputInterface $documentInput): string;
}

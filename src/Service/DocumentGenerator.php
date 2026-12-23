<?php

namespace App\Service;

use App\Entity\Contract;
use App\Entity\Document;
use App\Entity\DocumentTemplate;
use App\Entity\Unit;
use App\Repository\DocumentTemplateRepository;
use Doctrine\ORM\EntityManagerInterface;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\TemplateProcessor;
use Symfony\Component\Clock\ClockInterface;

final class DocumentGenerator
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly DocumentTemplateRepository $templates,
        private readonly ContextBuilder $context,
        private readonly ClockInterface $clock,
        private readonly string $uploadsDir,
        private readonly string $templatesDir,
    ) {
    }

    public function generate(Unit $unit, ?Contract $contract, string $type, ?DocumentTemplate $template = null): Document
    {
        $type = strtoupper($type);
        if ($type === 'ANEKS' && !$contract) {
            throw new \RuntimeException('An active contract is required to generate an amendment.');
        }

        $template ??= $this->templates->findBest($type, $unit);
        if (!$template) {
            throw new \RuntimeException(sprintf('No DOCX template is available for type %s.', $type));
        }

        $absTemplate = $this->absoluteTemplatePath($template);
        if (!is_file($absTemplate)) {
            throw new \RuntimeException('The template file is missing.');
        }

        $values = $this->context->forDocument($unit, $contract, $type);
        $tmp = tempnam(sys_get_temp_dir(), 'rmdocx');
        copy($absTemplate, $tmp);

        $processor = new TemplateProcessor($tmp);
        foreach ($values as $key => $value) {
            $processor->setValue($key, $value !== '' ? $value : '—');
        }

        $rel = sprintf('u%d/gen-%s-%s.docx', $unit->getId(), strtolower($type), $this->clock->now()->format('Ymd-His'));
        $absOut = rtrim($this->uploadsDir, '/\\').DIRECTORY_SEPARATOR.$rel;
        $this->ensureWritableDirectory(dirname($absOut));
        $processor->saveAs($absOut);
        @unlink($tmp);

        $doc = new Document();
        $doc->setUnit($unit);
        $doc->setContract($contract);
        $doc->setType($type);
        $title = sprintf('%s — %s', Document::TYPES[$type] ?? $type, $unit->getName());
        if ($contract?->tenantLabel()) {
            $title .= ' ('.$contract->tenantLabel().')';
        }
        $doc->setTitle($title);
        $doc->setStoragePath($rel);
        $doc->setIssuedOn($this->clock->now()->setTime(0, 0));
        $doc->setStatus(Document::STATUS_GENERATED);
        $doc->setTemplate($template);
        $doc->setUploadedAt($this->clock->now());
        $doc->setOriginalName(basename($rel));
        $doc->setMimeType('application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $doc->setSize(is_file($absOut) ? (int) filesize($absOut) : null);
        $this->em->persist($doc);
        $this->em->flush();

        return $doc;
    }

    public function seedDefaultTemplates(): void
    {
        $this->ensureWritableDirectory($this->templatesDir.'/global');

        foreach (['UMOWA' => 'Global lease template', 'ANEKS' => 'Global amendment template'] as $type => $name) {
            $existing = $this->templates->findBest($type, null);
            $rel = 'global/'.$type.'.docx';
            $abs = rtrim($this->templatesDir, '/\\').DIRECTORY_SEPARATOR.$rel;
            $this->writeDefaultDocx($type, $abs);

            if (!$existing) {
                $tpl = new DocumentTemplate();
                $tpl->setType($type);
                $tpl->setName($name);
                $tpl->setStoragePath($rel);
                $this->em->persist($tpl);
            } else {
                $existing->setStoragePath($rel);
            }
        }
        $this->em->flush();
    }

    public function storeUploadedTemplate(DocumentTemplate $template, string $sourcePath, string $originalName): void
    {
        $dir = $template->getUnit() ? 'unit-'.$template->getUnit()->getId() : 'global';
        $rel = $dir.'/'.bin2hex(random_bytes(8)).'-'.preg_replace('/[^A-Za-z0-9._-]/', '_', $originalName);
        $abs = rtrim($this->templatesDir, '/\\').DIRECTORY_SEPARATOR.$rel;
        $this->ensureWritableDirectory(dirname($abs));
        copy($sourcePath, $abs);
        $template->setStoragePath($rel);
    }

    public function absoluteTemplatePath(DocumentTemplate $template): string
    {
        return rtrim($this->templatesDir, '/\\').DIRECTORY_SEPARATOR.ltrim($template->getStoragePath(), '/\\');
    }

    public function absoluteDocumentPath(Document $document): ?string
    {
        if (!$document->hasFile()) {
            return null;
        }

        return rtrim($this->uploadsDir, '/\\').DIRECTORY_SEPARATOR.ltrim((string) $document->getStoragePath(), '/\\');
    }

    public function uploadsDir(): string
    {
        return $this->uploadsDir;
    }

    public function templatesDir(): string
    {
        return $this->templatesDir;
    }

    private function writeDefaultDocx(string $type, string $abs): void
    {
        $phpWord = new PhpWord();
        $section = $phpWord->addSection();
        $section->addText($type === 'ANEKS' ? 'LEASE AMENDMENT' : 'LEASE AGREEMENT', ['bold' => true, 'size' => 16]);
        $section->addTextBreak();
        $section->addText('Date: ${today}');
        $section->addText('Unit: ${unit_name} (${unit_code}), ${unit_address}, ${unit_city}');
        $section->addText('Type: ${unit_type}');
        $section->addTextBreak();
        $section->addText('Owner: ${owner_name}');
        $section->addText('Proxy: ${proxy_name}');
        $section->addText('Tenant: ${tenant_name}');
        $section->addText('Second tenant: ${tenant2_name}');
        $section->addTextBreak();
        $section->addText('Period: ${contract_start} – ${contract_end}');
        $section->addText('Rent: ${contract_rent} PLN, media advance: ${contract_media} PLN');
        $section->addText('Monthly total: ${contract_monthly} PLN, due on day ${contract_due_day}');
        $section->addText('Deposit: ${contract_deposit} PLN');
        $section->addTextBreak(2);
        $section->addText('_________________          _________________');
        $section->addText('Owner                      Tenant');

        $this->ensureWritableDirectory(dirname($abs));
        IOFactory::createWriter($phpWord, 'Word2007')->save($abs);
    }

    public function ensureWritableDirectory(string $directory): void
    {
        if (!is_dir($directory) && !@mkdir($directory, 0777, true) && !is_dir($directory)) {
            throw new \RuntimeException('Unable to create directory: '.$directory);
        }
        @chmod($directory, 0777);
    }
}

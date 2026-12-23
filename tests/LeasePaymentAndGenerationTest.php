<?php

namespace App\Tests;

use App\Entity\Contract;
use App\Entity\Document;
use App\Repository\ContractRepository;
use App\Repository\DocumentRepository;
use App\Repository\PaymentMonthRepository;

final class LeasePaymentAndGenerationTest extends DemoWebTestCase
{
    public function testDueDay28IsAcceptedAnd29IsRejected(): void
    {
        $this->loginAdmin();
        $maple = $this->maple();
        $contract = static::getContainer()->get(ContractRepository::class)->findCurrentForUnit($maple);
        self::assertNotNull($contract);

        $crawler = $this->client->request('GET', '/units/'.$maple->getId().'/contracts/'.$contract->getId().'/edit');
        $form = $crawler->selectButton('Save')->form();
        $form['contract[dueDay]'] = 28;
        $this->client->submit($form);
        self::assertResponseRedirects('/units/'.$maple->getId());
        static::getContainer()->get('doctrine')->getManager()->clear();
        $updated = static::getContainer()->get(ContractRepository::class)->find($contract->getId());
        self::assertSame(28, $updated?->getDueDay());

        $crawler = $this->client->request('GET', '/units/'.$maple->getId().'/contracts/'.$contract->getId().'/edit');
        $form = $crawler->selectButton('Save')->form();
        $form['contract[dueDay]'] = 29;
        $this->client->submit($form);
        self::assertContains($this->client->getResponse()->getStatusCode(), [200, 422]);
        self::assertSelectorTextContains('body', 'between 1 and 28');
        static::getContainer()->get('doctrine')->getManager()->clear();
        $unchanged = static::getContainer()->get(ContractRepository::class)->find($contract->getId());
        self::assertSame(28, $unchanged?->getDueDay());
    }

    public function testGenerateLeaseForMapleAndRejectAmendmentOnOak(): void
    {
        $this->loginAdmin();
        $maple = $this->maple();
        $rentBefore = static::getContainer()->get(ContractRepository::class)->findCurrentForUnit($maple)?->getRentAmount();

        $crawler = $this->client->request('GET', '/generate?unit='.$maple->getId().'&type=UMOWA');
        $form = $crawler->selectButton('Generate')->form();
        $form['generate_document[type]'] = 'UMOWA';
        $this->client->submit($form);
        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertSelectorTextContains('body', 'Piotr Zielinski');

        $documents = static::getContainer()->get(DocumentRepository::class)->findForUnit($maple);
        self::assertNotEmpty($documents);
        $lease = $documents[0];
        self::assertSame('UMOWA', $lease->getType());
        $this->client->request('GET', '/documents/'.$lease->getId().'/download');
        self::assertResponseIsSuccessful();
        $content = $this->client->getInternalResponse()->getContent();
        self::assertNotFalse($content);
        self::assertStringContainsString('Piotr', $this->docxText($content));

        $rentAfter = static::getContainer()->get(ContractRepository::class)->findCurrentForUnit($maple)?->getRentAmount();
        self::assertSame($rentBefore, $rentAfter);

        $oak = $this->oak();
        $before = count(static::getContainer()->get(DocumentRepository::class)->findForUnit($oak));
        $crawler = $this->client->request('GET', '/generate?unit='.$oak->getId().'&type=ANEKS');
        $form = $crawler->selectButton('Generate')->form();
        $form['generate_document[type]'] = 'ANEKS';
        $this->client->submit($form);
        self::assertSelectorTextContains('body', 'active contract');
        self::assertCount($before, static::getContainer()->get(DocumentRepository::class)->findForUnit($oak));
    }

    public function testPaymentToggleUpdatesCardAndDashboard(): void
    {
        $this->loginAdmin();
        $crawler = $this->client->request('GET', '/units');
        self::assertSelectorTextContains('body', 'Unpaid current month');
        $unpaidBefore = (int) $crawler->filter('.kpis .card strong')->eq(2)->text();

        $maple = $this->maple();
        $crawler = $this->client->request('GET', '/units/'.$maple->getId());
        $form = $crawler->selectButton('Mark current month paid')->form();
        $this->client->submit($form);
        $this->client->followRedirect();
        self::assertSelectorTextContains('body', 'Unmark current month');

        $crawler = $this->client->request('GET', '/units');
        $unpaidAfter = (int) $crawler->filter('.kpis .card strong')->eq(2)->text();
        self::assertSame($unpaidBefore - 1, $unpaidAfter);

        $contract = static::getContainer()->get(ContractRepository::class)->findCurrentForUnit($maple);
        self::assertNotNull($contract);
        self::assertNotNull(static::getContainer()->get(PaymentMonthRepository::class)->findOneFor($contract, 2026, 6));
    }

    public function testPaymentToggleWithoutCsrfKeepsMonthUnpaid(): void
    {
        $this->loginAdmin();
        $maple = $this->maple();
        $this->client->request('POST', '/units/'.$maple->getId().'/payments/toggle');
        $this->client->followRedirect();
        self::assertSelectorTextContains('body', 'Invalid CSRF token');
        $contract = static::getContainer()->get(ContractRepository::class)->findCurrentForUnit($maple);
        self::assertNull(static::getContainer()->get(PaymentMonthRepository::class)->findOneFor($contract, 2026, 6));
    }

    public function testArchiveMapleIsRejectedWhileContractIsActive(): void
    {
        $this->loginAdmin();
        $maple = $this->maple();
        $crawler = $this->client->request('GET', '/units/'.$maple->getId());
        $token = $crawler->filter('form[action="/units/'.$maple->getId().'/archive"] input[name="_token"]')->attr('value');
        $this->client->request('POST', '/units/'.$maple->getId().'/archive', [
            '_token' => $token,
        ]);
        $this->client->followRedirect();
        self::assertSelectorTextContains('body', 'End the active contract');
        static::getContainer()->get('doctrine')->getManager()->clear();
        self::assertFalse($this->maple()->isArchived());
    }

    public function testEndingContractKeepsHistoryAndAllowsASecondContract(): void
    {
        $this->loginAdmin();
        $maple = $this->maple();
        $current = static::getContainer()->get(ContractRepository::class)->findCurrentForUnit($maple);
        self::assertNotNull($current);
        $crawler = $this->client->request('GET', '/units/'.$maple->getId());
        $token = $crawler->filter('form[action="/units/'.$maple->getId().'/contracts/'.$current->getId().'/end"] input[name="_token"]')->attr('value');
        $this->client->request('POST', '/units/'.$maple->getId().'/contracts/'.$current->getId().'/end', [
            '_token' => $token,
        ]);
        $this->client->followRedirect();
        self::assertSelectorTextContains('body', 'vacant');

        $crawler = $this->client->request('GET', '/units/'.$maple->getId().'/contracts/new');
        $form = $crawler->selectButton('Save')->form([
            'contract[dueDay]' => 10,
            'contract[rentAmount]' => '3000.00',
        ]);
        $this->client->submit($form);
        $this->client->followRedirect();
        $history = static::getContainer()->get(ContractRepository::class)->findBy(['unit' => $maple->getId()]);
        self::assertGreaterThanOrEqual(2, count($history));
        $ended = static::getContainer()->get(ContractRepository::class)->find($current->getId());
        self::assertSame(Contract::STATUS_ENDED, $ended?->getStatus());
    }

    public function testDocumentWithoutFileCanBeStored(): void
    {
        $this->loginAdmin();
        $maple = $this->maple();
        $rent = static::getContainer()->get(ContractRepository::class)->findCurrentForUnit($maple)?->getRentAmount();
        $crawler = $this->client->request('GET', '/units/'.$maple->getId().'/documents/new');
        $form = $crawler->selectButton('Save')->form([
            'document[type]' => 'PROTOKOL',
            'document[title]' => 'Handover protocol',
        ]);
        $this->client->submit($form);
        $this->client->followRedirect();
        self::assertSelectorTextContains('body', 'Handover protocol');
        self::assertSame($rent, static::getContainer()->get(ContractRepository::class)->findCurrentForUnit($maple)?->getRentAmount());
    }

    public function testNoteStoresBodyAuthorAndTimestamp(): void
    {
        $this->loginAdmin();
        $maple = $this->maple();
        $crawler = $this->client->request('GET', '/units/'.$maple->getId());
        $token = $crawler->filter('form[action="/units/'.$maple->getId().'/notes"] input[name="_token"]')->attr('value');
        $this->client->request('POST', '/units/'.$maple->getId().'/notes', [
            'body' => 'Keys handed over.',
            '_token' => $token,
        ]);
        $this->client->followRedirect();
        self::assertSelectorTextContains('body', 'Keys handed over.');
        self::assertSelectorTextContains('body', 'admin@example.test');
    }

    public function testEmptyNoteIsRejected(): void
    {
        $this->loginAdmin();
        $maple = $this->maple();
        $crawler = $this->client->request('GET', '/units/'.$maple->getId());
        $token = $crawler->filter('form[action="/units/'.$maple->getId().'/notes"] input[name="_token"]')->attr('value');
        $this->client->request('POST', '/units/'.$maple->getId().'/notes', [
            'body' => '   ',
            '_token' => $token,
        ]);
        $this->client->followRedirect();
        self::assertSelectorTextContains('body', 'Note body cannot be empty');
    }

    public function testGeneratedLeaseUsesUploadedUnitTemplate(): void
    {
        $this->loginAdmin();
        $maple = $this->maple();
        $tmp = tempnam(sys_get_temp_dir(), 'tpl').'.docx';
        $phpWord = new \PhpOffice\PhpWord\PhpWord();
        $section = $phpWord->addSection();
        $section->addText('CUSTOM-MAPLE-TEMPLATE ${tenant_name}');
        \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007')->save($tmp);

        $generator = static::getContainer()->get(\App\Service\DocumentGenerator::class);
        $template = new \App\Entity\DocumentTemplate();
        $template->setName('Maple custom lease');
        $template->setType('UMOWA');
        $template->setUnit($maple);
        $generator->storeUploadedTemplate($template, $tmp, 'maple-custom.docx');
        $em = static::getContainer()->get('doctrine')->getManager();
        $em->persist($template);
        $em->flush();

        $contract = static::getContainer()->get(ContractRepository::class)->findCurrentForUnit($maple);
        $document = $generator->generate($maple, $contract, 'UMOWA');
        $path = $generator->absoluteDocumentPath($document);
        self::assertNotNull($path);
        self::assertStringContainsString('CUSTOM-MAPLE-TEMPLATE', $this->docxText((string) file_get_contents($path)));
        self::assertSame($template->getId(), $document->getTemplate()?->getId());
        @unlink($tmp);
    }

    private function docxText(string $binary): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'docx');
        file_put_contents($tmp, $binary);
        $zip = new \ZipArchive();
        self::assertTrue($zip->open($tmp));
        $xml = (string) $zip->getFromName('word/document.xml');
        $zip->close();
        @unlink($tmp);

        return strip_tags($xml);
    }
}

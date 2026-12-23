<?php

namespace App\Tests;

use App\Entity\User;
use App\Repository\UserRepository;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class ApiAndAdminTest extends DemoWebTestCase
{
    public function testMissingTokenReturns401(): void
    {
        $this->client->request('GET', '/api/v1/units');
        self::assertResponseStatusCodeSame(401);
        self::assertJson($this->client->getResponse()->getContent() ?: '');
    }

    public function testValidTokenListsUnits(): void
    {
        $this->client->request('GET', '/api/v1/units', server: ['HTTP_AUTHORIZATION' => 'Bearer demo-api-token']);
        self::assertResponseIsSuccessful();
        $payload = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('Maple 12/4', $payload['items'][0]['name']);
    }

    public function testApiPaymentMonthAndAmendmentRejection(): void
    {
        $maple = $this->maple();
        $contractId = static::getContainer()->get(\App\Repository\ContractRepository::class)->findCurrentForUnit($maple)?->getId();
        self::assertNotNull($contractId);
        $this->client->request(
            'POST',
            '/api/v1/contracts/'.$contractId.'/payment-months',
            server: ['HTTP_AUTHORIZATION' => 'Bearer demo-api-token', 'CONTENT_TYPE' => 'application/json'],
            content: json_encode(['year' => 2026, 'month' => 6], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(201);

        $oak = $this->oak();
        $this->client->request(
            'POST',
            '/api/v1/intents',
            server: ['HTTP_AUTHORIZATION' => 'Bearer demo-api-token', 'CONTENT_TYPE' => 'application/json'],
            content: json_encode(['action' => 'create_amendment', 'payload' => ['unit_id' => $oak->getId()]], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(201);
        $intent = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertNotEmpty($intent['draft']['error']);

        $this->client->request(
            'POST',
            '/api/v1/intents/'.$intent['id'].'/confirm',
            server: ['HTTP_AUTHORIZATION' => 'Bearer demo-api-token'],
        );
        self::assertResponseStatusCodeSame(409);
    }

    public function testAmendmentDraftDoesNotChangeContract(): void
    {
        $maple = $this->maple();
        $endBefore = static::getContainer()->get(\App\Repository\ContractRepository::class)->findCurrentForUnit($maple)?->getEndDate()?->format('Y-m-d');
        $this->client->request(
            'POST',
            '/api/v1/intents',
            server: ['HTTP_AUTHORIZATION' => 'Bearer demo-api-token', 'CONTENT_TYPE' => 'application/json'],
            content: json_encode([
                'action' => 'amend_contract',
                'payload' => ['unit_id' => $maple->getId(), 'end_date' => '2027-06-30'],
            ], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(201);
        $payload = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertArrayHasKey('draft', $payload);
        static::getContainer()->get('doctrine')->getManager()->clear();
        self::assertSame($endBefore, static::getContainer()->get(\App\Repository\ContractRepository::class)->findCurrentForUnit($this->maple())?->getEndDate()?->format('Y-m-d'));
    }

    public function testDisabledSecondAdminCannotSignIn(): void
    {
        $this->loginAdmin();
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $second = new User();
        $second->setEmail('second.admin@example.test');
        $second->setRoles(['ROLE_ADMIN']);
        $second->setEnabled(true);
        $second->setPassword($hasher->hashPassword($second, 'secret1'));
        $em = static::getContainer()->get('doctrine')->getManager();
        $em->persist($second);
        $em->flush();

        $crawler = $this->client->request('GET', '/admin/users');
        $token = $crawler->filter('form[action="/admin/users/'.$second->getId().'/disable"] input[name="_token"]')->attr('value');
        $this->client->request('POST', '/admin/users/'.$second->getId().'/disable', [
            '_token' => $token,
        ]);
        $this->client->request('GET', '/logout');

        $disabled = static::getContainer()->get(UserRepository::class)->find($second->getId());
        self::assertFalse($disabled?->isEnabled());

        $this->loginAdmin('second.admin@example.test', 'secret1');
        $this->client->request('GET', '/units');
        self::assertResponseRedirects('/login');
    }

    public function testPublicTemplatesContainNoPrivateAssistantStrings(): void
    {
        $root = dirname(__DIR__);
        $hits = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root.'/templates'));
        foreach ($iterator as $file) {
            if (!$file->isFile()) {
                continue;
            }
            $contents = (string) file_get_contents($file->getPathname());
            if (str_contains($contents, 'LUMEN') || str_contains($contents, '8091')) {
                $hits[] = $file->getPathname();
            }
        }
        self::assertSame([], $hits);
    }
}

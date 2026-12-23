<?php

namespace App\Tests;

use App\Entity\Unit;
use App\Entity\User;
use App\Repository\UnitRepository;
use App\Repository\UserRepository;
use App\Service\DemoDataLoader;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

abstract class DemoWebTestCase extends WebTestCase
{
    protected KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        static::getContainer()->get(DemoDataLoader::class)->reset();
    }

    protected function csrfToken(string $cssSelector): string
    {
        $token = $this->client->getCrawler()->filter($cssSelector)->attr('value');
        self::assertNotEmpty($token);

        return $token;
    }

    protected function loginAdmin(?string $email = null, ?string $password = null): void
    {
        $crawler = $this->client->request('GET', '/login');
        $form = $crawler->selectButton('Sign in')->form([
            'email' => $email ?? DemoDataLoader::ADMIN_EMAIL,
            'password' => $password ?? DemoDataLoader::ADMIN_PASSWORD,
        ]);
        $this->client->submit($form);
    }

    protected function maple(): Unit
    {
        $unit = static::getContainer()->get(UnitRepository::class)->findOneByName('Maple 12/4');
        self::assertNotNull($unit);

        return $unit;
    }

    protected function oak(): Unit
    {
        $unit = static::getContainer()->get(UnitRepository::class)->findOneByName('Oak 7');
        self::assertNotNull($unit);

        return $unit;
    }

    protected function admin(): User
    {
        $user = static::getContainer()->get(UserRepository::class)->findOneBy(['email' => DemoDataLoader::ADMIN_EMAIL]);
        self::assertNotNull($user);

        return $user;
    }
}

<?php

namespace App\Tests;

use App\Entity\User;
use App\Service\DemoDataLoader;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AccessAndPortfolioTest extends DemoWebTestCase
{
    public function testAnonymousDashboardRedirectsToLogin(): void
    {
        $this->client->request('GET', '/units');
        self::assertResponseRedirects('/login');
    }

    public function testAdminLoginOpensUnitList(): void
    {
        $this->loginAdmin();
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Maple 12/4');
        self::assertSelectorTextContains('body', 'Oak 7');
        self::assertSelectorTextContains('body', 'Vacant units');
    }

    public function testWrongPasswordCreatesNoSession(): void
    {
        $this->loginAdmin(password: 'wrong-password');
        $this->client->request('GET', '/units');
        self::assertResponseRedirects('/login');
    }

    public function testDisabledAdminCannotSignInOrOpenUnitCard(): void
    {
        $admin = $this->admin();
        $admin->setEnabled(false);
        static::getContainer()->get('doctrine')->getManager()->flush();

        $this->loginAdmin();
        $this->client->request('GET', '/units/'.$this->maple()->getId());
        self::assertResponseRedirects('/login');
    }

    public function testNonAdminAccountCannotSignIn(): void
    {
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $user = new User();
        $user->setEmail('owner@example.test');
        $user->setRoles(['ROLE_USER']);
        $user->setEnabled(true);
        $user->setPassword($hasher->hashPassword($user, 'secret1'));
        $em = static::getContainer()->get('doctrine')->getManager();
        $em->persist($user);
        $em->flush();

        $this->loginAdmin('owner@example.test', 'secret1');
        $this->client->request('GET', '/units/'.$this->maple()->getId());
        self::assertResponseRedirects('/login');
    }

    public function testMapleCardShowsOwnerAndContract(): void
    {
        $this->loginAdmin();
        $this->client->request('GET', '/units/'.$this->maple()->getId());
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Anna Nowak');
        self::assertSelectorTextContains('body', 'Piotr Zielinski');
        self::assertSelectorTextContains('body', '2026-01-01');
    }

    public function testPersonPageShowsMaple(): void
    {
        $this->loginAdmin();
        $this->client->request('GET', '/people');
        $this->client->clickLink('Piotr Zielinski');
        self::assertSelectorTextContains('body', 'Maple 12/4');
    }

    public function testResetRestoresMaple(): void
    {
        $unit = $this->maple();
        $unit->setName('Changed');
        static::getContainer()->get('doctrine')->getManager()->flush();
        static::getContainer()->get(DemoDataLoader::class)->reset();
        self::assertNotNull(static::getContainer()->get(\App\Repository\UnitRepository::class)->findOneByName('Maple 12/4'));
    }
}

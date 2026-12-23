<?php

namespace App\Service;

use App\Entity\Contract;
use App\Entity\Person;
use App\Entity\Unit;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class DemoDataLoader
{
    public const ADMIN_EMAIL = 'admin@example.test';
    public const ADMIN_PASSWORD = 'DemoAdmin!2026';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly DocumentGenerator $generator,
        private readonly Filesystem $filesystem,
    ) {
    }

    public function reset(): void
    {
        $this->dropSchema();
        $this->createSchema();
        $this->resetStorage();
        $this->load();
    }

    public function createSchema(): void
    {
        $this->em->getConfiguration()->setUseSchemaEditorApi(true);
        $schemaTool = new SchemaTool($this->em);
        $schemaTool->createSchema($this->em->getMetadataFactory()->getAllMetadata());
        $this->recordCurrentMigrations();
        $this->em->clear();
    }

    public function resetStorage(): void
    {
        $this->filesystem->remove([$this->generator->uploadsDir(), $this->generator->templatesDir()]);
        $this->filesystem->mkdir([$this->generator->uploadsDir(), $this->generator->templatesDir()], 0777);
        $this->generator->ensureWritableDirectory($this->generator->uploadsDir());
        $this->generator->ensureWritableDirectory($this->generator->templatesDir());
    }

    public function load(): void
    {
        $admin = new User();
        $admin->setEmail(self::ADMIN_EMAIL);
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setPassword($this->hasher->hashPassword($admin, self::ADMIN_PASSWORD));
        $admin->setEnabled(true);
        $this->em->persist($admin);

        $anna = (new Person())
            ->setFirstName('Anna')
            ->setLastName('Nowak')
            ->setEmail('anna.nowak@example.test')
            ->setPhone('500100100')
            ->setAddress('Maple Street 12, Warsaw')
            ->setIdDocument('DEMO123')
            ->setPesel('90010112345');
        $piotr = (new Person())
            ->setFirstName('Piotr')
            ->setLastName('Zielinski')
            ->setEmail('piotr.zielinski@example.test')
            ->setPhone('500200200')
            ->setAddress('Oak Street 7, Poznan')
            ->setIdDocument('DEMO456')
            ->setPesel('91020212345');
        $this->em->persist($anna);
        $this->em->persist($piotr);

        $maple = (new Unit())
            ->setCode('MAP12')
            ->setName('Maple 12/4')
            ->setType('apartment')
            ->setAddress('Maple Street 12/4')
            ->setCity('Warsaw')
            ->setOwner($anna);
        $oak = (new Unit())
            ->setCode('OAK7')
            ->setName('Oak 7')
            ->setType('apartment')
            ->setAddress('Oak Street 7')
            ->setCity('Poznan')
            ->setOwner($anna);
        $this->em->persist($maple);
        $this->em->persist($oak);

        $contract = (new Contract())
            ->setUnit($maple)
            ->setTenant($piotr)
            ->setStartDate(new \DateTimeImmutable('2026-01-01'))
            ->setEndDate(new \DateTimeImmutable('2026-12-31'))
            ->setRentAmount('3200.00')
            ->setMediaAdvance('450.00')
            ->setDueDay(5)
            ->setDepositAmount('3200.00')
            ->setStatus(Contract::STATUS_ACTIVE);
        $this->em->persist($contract);
        $this->em->flush();

        $this->generator->seedDefaultTemplates();
    }

    public function dropSchema(): void
    {
        $connection = $this->em->getConnection();
        $schemaManager = $connection->createSchemaManager();
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS=0');
        foreach ($schemaManager->listTableNames() as $table) {
            $schemaManager->dropTable($table);
        }
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS=1');
        $this->em->clear();
    }

    public function recordCurrentMigrations(): void
    {
        $connection = $this->em->getConnection();
        $connection->executeStatement(
            'CREATE TABLE IF NOT EXISTS doctrine_migration_versions (
                version VARCHAR(191) NOT NULL,
                executed_at DATETIME DEFAULT NULL,
                execution_time INT DEFAULT NULL,
                PRIMARY KEY(version)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB'
        );

        $directory = dirname(__DIR__, 2).'/migrations';
        foreach (glob($directory.'/Version*.php') ?: [] as $file) {
            $version = 'DoctrineMigrations\\'.basename($file, '.php');
            $exists = $connection->fetchOne(
                'SELECT version FROM doctrine_migration_versions WHERE version = ?',
                [$version]
            );
            if ($exists) {
                continue;
            }
            $connection->insert('doctrine_migration_versions', [
                'version' => $version,
                'executed_at' => (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
                'execution_time' => 0,
            ]);
        }
    }
}

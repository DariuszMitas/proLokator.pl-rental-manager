<?php

namespace App\Command;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Service\DemoDataLoader;
use App\Service\DocumentGenerator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'app:install', description: 'Create the schema, optional demo data, and the first administrator.')]
final class InstallCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserRepository $users,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly DemoDataLoader $demoData,
        private readonly DocumentGenerator $generator,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('demo', null, InputOption::VALUE_NONE, 'Load the synthetic demo dataset.')
            ->addOption('email', null, InputOption::VALUE_REQUIRED, 'Administrator email for an empty install.')
            ->addOption('password', null, InputOption::VALUE_REQUIRED, 'Administrator password for an empty install.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if ($input->getOption('demo')) {
            $this->demoData->reset();
            $io->success('Installed with demo data. Sign in as '.DemoDataLoader::ADMIN_EMAIL.'.');

            return Command::SUCCESS;
        }

        $this->demoData->dropSchema();
        $this->demoData->createSchema();
        $this->demoData->resetStorage();
        $this->generator->seedDefaultTemplates();

        $email = (string) ($input->getOption('email') ?: getenv('ADMIN_EMAIL') ?: '');
        $password = (string) ($input->getOption('password') ?: getenv('ADMIN_PASSWORD') ?: '');
        if ($email === '' || $password === '') {
            $io->error('Empty install needs --email and --password, or ADMIN_EMAIL and ADMIN_PASSWORD.');

            return Command::FAILURE;
        }

        $admin = $this->users->findOneBy(['email' => $email]) ?? new User();
        $admin->setEmail($email);
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setEnabled(true);
        $admin->setPassword($this->hasher->hashPassword($admin, $password));
        $this->em->persist($admin);
        $this->em->flush();

        $io->success('Installed without demo records. Sign in as '.$email.'.');

        return Command::SUCCESS;
    }
}

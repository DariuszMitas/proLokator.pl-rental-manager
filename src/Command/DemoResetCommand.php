<?php

namespace App\Command;

use App\Service\DemoDataLoader;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:demo:reset', description: 'Reload only the synthetic demo dataset.')]
final class DemoResetCommand extends Command
{
    public function __construct(private readonly DemoDataLoader $loader)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $this->loader->reset();
        $io->success('Demo data reloaded. Sign in as '.DemoDataLoader::ADMIN_EMAIL.'.');

        return Command::SUCCESS;
    }
}

<?php

namespace App\Command;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'app:user:create', description: 'Create an administrator or commercial account')]
final class CreateUserCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserRepository $users,
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('email', InputArgument::REQUIRED, 'Account email')
            ->addArgument('name', InputArgument::REQUIRED, 'Full name')
            ->addOption('role', null, InputOption::VALUE_REQUIRED, 'ROLE_ADMIN or ROLE_COMMERCIAL', 'ROLE_ADMIN');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = strtolower(trim((string) $input->getArgument('email')));
        $name = trim((string) $input->getArgument('name'));
        $role = strtoupper((string) $input->getOption('role'));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $name === '' || !in_array($role, ['ROLE_ADMIN', 'ROLE_COMMERCIAL'], true)) {
            $io->error('Provide a valid email, name and role (ROLE_ADMIN or ROLE_COMMERCIAL).');
            return Command::INVALID;
        }
        if ($this->users->findOneBy(['email' => $email])) {
            $io->error('An account with this email already exists.');
            return Command::FAILURE;
        }

        $password = $io->askHidden('Choose a password');
        if (!is_string($password) || strlen($password) < 12) {
            $io->error('Use a password with at least 12 characters.');
            return Command::INVALID;
        }

        $user = (new User())->setName($name)->setEmail($email)->setRoles([$role]);
        $user->setPassword($this->passwordHasher->hashPassword($user, $password));
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $io->success(sprintf('Created %s account for %s.', $role, $email));
        return Command::SUCCESS;
    }
}
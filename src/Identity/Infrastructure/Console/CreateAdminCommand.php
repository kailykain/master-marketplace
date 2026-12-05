<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Console;

use App\Identity\Application\Service\CreateAdminUser;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\QuestionHelper;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;

#[AsCommand(
    name: 'app:identity:create-admin',
    description: 'Создаёт пользователя с ролью ROLE_ADMIN',
)]
final class CreateAdminCommand extends Command
{
    public function __construct(private readonly CreateAdminUser $createAdminUser)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('email', InputArgument::REQUIRED, 'Email администратора')
            ->addArgument('password', InputArgument::OPTIONAL, 'Пароль администратора (не менее 8 символов)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $email = $input->getArgument('email');

        if (!\is_string($email) || '' === trim($email)) {
            $output->writeln('<error>Email обязателен.</error>');

            return Command::FAILURE;
        }

        $password = $input->getArgument('password');

        if (!\is_string($password)) {
            if (!$input->isInteractive()) {
                $output->writeln('<error>В неинтерактивном режиме пароль нужно передать аргументом.</error>');

                return Command::FAILURE;
            }

            $password = $this->askPassword($input, $output);
        }

        try {
            $user = ($this->createAdminUser)($email, $password);
        } catch (\InvalidArgumentException|\DomainException|\RuntimeException $exception) {
            $output->writeln(\sprintf('<error>%s</error>', $exception->getMessage()));

            return Command::FAILURE;
        }

        $output->writeln(\sprintf('<info>Администратор %s создан.</info>', $user->getEmail()));

        return Command::SUCCESS;
    }

    private function askPassword(InputInterface $input, OutputInterface $output): string
    {
        $question = new Question('Пароль администратора: ');
        $question->setHidden(true);
        $question->setHiddenFallback(false);
        $question->setValidator(static function (?string $value): string {
            if (null === $value || mb_strlen($value) < 8) {
                throw new \RuntimeException('Пароль должен содержать не менее 8 символов.');
            }

            return $value;
        });

        $helper = $this->getHelper('question');

        if (!$helper instanceof QuestionHelper) {
            throw new \LogicException('QuestionHelper недоступен.');
        }

        $password = $helper->ask($input, $output, $question);

        if (!\is_string($password)) {
            throw new \RuntimeException('Не удалось получить пароль.');
        }

        return $password;
    }
}

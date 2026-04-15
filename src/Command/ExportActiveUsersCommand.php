<?php

namespace App\Command;

use App\Repository\UserRepository;
use App\Service\UserExportService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:export:active-users',
    description: 'Экспорт активных пользователей с оплаченными заказами в Excel',
)]
class ExportActiveUsersCommand extends Command
{
    public function __construct(
        private UserRepository $userRepository,
        private UserExportService $exportService,
        string $name = null
    ) {
        parent::__construct($name);
    }

    protected function configure(): void
    {
        $this
            ->addOption('from', null, InputOption::VALUE_REQUIRED, 'Дата начала (Y-m-d)', date('Y-01-01'))
            ->addOption('to', null, InputOption::VALUE_REQUIRED, 'Дата конца (Y-m-d)', date('Y-12-31'))
            ->addOption('filename', null, InputOption::VALUE_REQUIRED, 'Имя файла (необязательно)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        
        $fromStr = $input->getOption('from');
        $toStr = $input->getOption('to');

        $from = \DateTimeImmutable::createFromFormat('Y-m-d', $fromStr);
        $to = \DateTimeImmutable::createFromFormat('Y-m-d', $toStr);

        if (!$from || !$to) {
            $io->error('Неверный формат даты. Используйте Y-m-d.');
            return Command::FAILURE;
        }
        
        $to = $to->setTime(23, 59, 59);

        $io->title('Генерация отчета');
        $io->text(sprintf('Период: %s — %s', $from->format('Y-m-d'), $to->format('Y-m-d')));

        $rawData = $this->userRepository->findActiveUsersWithPaidOrders($from, $to);

        if (empty($rawData)) {
            $io->warning('Нет данных за указанный период.');
            return Command::SUCCESS;
        }

        $io->text(sprintf('Найдено записей: %d. Создание файла...', count($rawData)));

        try {
            $filename = $input->getOption('filename');
            $filePath = $this->exportService->exportToExcel($rawData, $filename);
            $io->success(sprintf('Файл сохранен: %s', $filePath));
        } catch (\Exception $e) {
            $io->error('Ошибка экспорта: ' . $e->getMessage());
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
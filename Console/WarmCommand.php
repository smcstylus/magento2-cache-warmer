<?php
/**
 * SMCstylus_CacheWarmer – CLI command.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cache-warmer
 */
declare(strict_types=1);

namespace SMCstylus\CacheWarmer\Console;

use Magento\Framework\App\Area;
use Magento\Framework\App\State;
use SMCstylus\CacheWarmer\Model\Collector;
use SMCstylus\CacheWarmer\Model\Warmer;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class WarmCommand extends Command
{
    public function __construct(
        private readonly Collector $collector,
        private readonly Warmer $warmer,
        private readonly State $state
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName('smcstylus:cache:warm')
            ->setDescription('Warm the page cache: --collect rebuilds the page list first, --seconds sets the time budget')
            ->addOption('collect', null, InputOption::VALUE_NONE, 'Rebuild the page list and queue every page')
            ->addOption('seconds', null, InputOption::VALUE_REQUIRED, 'Time budget in seconds');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if ($input->getOption('collect')) {
            $n = $this->state->emulateAreaCode(Area::AREA_FRONTEND, fn (): int => $this->collector->collect());
            $output->writeln("Queued $n pages.");
        }
        $seconds = $input->getOption('seconds');
        $s = $this->warmer->run('cli', $seconds === null ? null : (int) $seconds);
        if ($s === null) {
            $output->writeln('Cache Warmer is switched off.');
            return Command::SUCCESS;
        }
        $output->writeln(sprintf('Warmed %d, failed %d, stopped by %s after %.1f s.', $s->processed, $s->failed, $s->stoppedBy, $s->seconds));
        return Command::SUCCESS;
    }
}

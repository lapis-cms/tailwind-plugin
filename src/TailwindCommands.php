<?php

declare(strict_types=1);

namespace Lapis\Tailwind;

use RuntimeException;
use Tempest\Console\Console;
use Tempest\Console\ConsoleCommand;
use Tempest\Console\ExitCode;

final readonly class TailwindCommands
{
    /** The console, and the Tailwind CLI. */
    public function __construct(
        private Console $console,
        private Tailwind $tailwind,
    ) {}

    /**
     * ./lapis tailwind:build            once
     * ./lapis tailwind:build --watch    while you work
     */
    // @mago-expect lint:no-boolean-flag-parameter --watch and --minify are console flags: Tempest hands them over as bool parameters.
    #[ConsoleCommand(name: 'tailwind:build', description: 'Builds assets/css/tailwind.css into assets/build/app.css (writes the input the first time)')]
    public function build(bool $watch = false, bool $minify = false): ExitCode
    {
        $used = $this->tailwind->used();

        if (! $used) {
            $this->tailwind->init();
            $this->console->info('assets/' . Tailwind::INPUT . ' written. In importmap.php: \'app.css\' => [\'path\' => \'' . Tailwind::OUTPUT . '\'],');
        }

        try {
            $flags = [...($minify ? [Tailwind::MINIFY] : []), ...($watch ? [Tailwind::WATCH] : [])];
            $code = $this->tailwind->build(...$flags);
        } catch (RuntimeException $exception) {
            $this->console->error($exception->getMessage());

            return ExitCode::ERROR;
        }

        if (0 !== $code) {
            $this->console->error("Tailwind exited with {$code}.");

            return ExitCode::ERROR;
        }

        $this->console->success('assets/' . Tailwind::OUTPUT . ' written.');

        return ExitCode::SUCCESS;
    }
}

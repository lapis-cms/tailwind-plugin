<?php

declare(strict_types=1);

namespace Lapis\Tailwind;

use Lapis\Events\AssetsCompiling;
use Lapis\Events\DoctorChecking;
use RuntimeException;
use Tempest\EventBus\EventHandler;

/** A site with assets/css/tailwind.css gets a minified build on every assets:compile (so deploy). */
final readonly class BuildTailwind
{
    /** The Tailwind CLI. */
    public function __construct(
        private Tailwind $tailwind,
    ) {}

    /** A minified build before public/assets is written; a failed one stops the compile. */
    #[EventHandler]
    public function build(AssetsCompiling $event): void
    {
        $used = $this->tailwind->used();

        if (! $used) {
            return;
        }

        try {
            $code = $this->tailwind->build(Tailwind::MINIFY);
        } catch (RuntimeException $exception) {
            $event->fail("Tailwind: {$exception->getMessage()}");

            return;
        }

        if (0 !== $code) {
            $event->fail("Tailwind: the build failed (exit code {$code})");
        }
    }

    /** A line in ./lapis doctor: built, not built, or not used. */
    #[EventHandler]
    public function check(DoctorChecking $event): void
    {
        $used = $this->tailwind->used();
        $built = $this->tailwind->built();

        match (true) {
            ! $used => $event->check('info', 'Tailwind', 'not used (no assets/' . Tailwind::INPUT . ')'),
            $built => $event->check('ok', 'Tailwind', 'built: assets/' . Tailwind::OUTPUT),
            default => $event->check('warn', 'Tailwind', 'not built – ./lapis tailwind:build'),
        };
    }
}

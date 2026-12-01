<?php

declare(strict_types=1);

namespace Lapis\Tailwind;

use Lapis\Plugins\Extend;
use Lapis\Plugins\Plugin;
use Override;

/**
 * Tailwind CSS: assets/css/tailwind.css → assets/build/app.css. It adds
 * nothing to the editor; its work is the console command (TailwindCommands)
 * and the build on assets:compile (BuildTailwind). The class is here so
 * `./lapis plugins` lists it.
 */
final class TailwindPlugin implements Plugin
{
    /** The plugin's name: the key of `plugins:` in lapis.config.php. */
    #[Override]
    public function name(): string
    {
        return 'tailwind';
    }

    /** Its name in `./lapis plugins`. */
    #[Override]
    public function title(): string
    {
        return 'Tailwind CSS';
    }

    /** Nothing to add to the editor: the command and the build on assets:compile are discovered. */
    #[Override]
    public function register(Extend $lapis): void {}
}

<?php

declare(strict_types=1);

namespace Lapis\Tailwind;

use Lapis\Assets\HttpFetcher;
use Lapis\Paths;
use RuntimeException;

use function array_key_exists;
use function chmod;
use function dirname;
use function file_put_contents;
use function glob;
use function hash;
use function hash_equals;
use function is_file;
use function php_uname;
use function proc_close;
use function proc_open;
use function rename;
use function strtolower;
use function Tempest\Support\Filesystem\create_directory;

use const PHP_OS_FAMILY;
use const STDERR;
use const STDIN;
use const STDOUT;

/**
 * The Tailwind standalone CLI: downloaded once per version into
 * storage/tailwind, checked against its release checksum, then run in the
 * site's root.
 */
final readonly class Tailwind
{
    /** The Tailwind release this package downloads; a new one is a new release of the package. */
    public const string VERSION = 'v4.3.5';

    /** Under assets/. */
    public const string INPUT = 'css/tailwind.css';

    /** Under assets/; the site lists it in importmap.php as its CSS. */
    public const string OUTPUT = 'build/app.css';

    /** What tailwind:build writes when the site has no input yet. */
    public const string STARTER = <<<'CSS'
    @import "tailwindcss" source(none);

    /* The files whose classes end up in app.css. */
    @source "../../pages";
    @source "../../components";

    CSS;

    /** The SHA-256 of each binary of VERSION, from its GitHub release. */
    private const array SHA256 = [
        'tailwindcss-linux-arm64' => 'ffcd0d21dbd7c605dc12743ff0c0b47debc963c86b399674084c1c8f2c96ecad',
        'tailwindcss-linux-arm64-musl' => '564dad3028c029b0c69042c66a7a79873ed7289b73fcb7b37973fbf79cb9a32f',
        'tailwindcss-linux-x64' => 'e47695cee3f0d90623a91f3939b08bdee610eb5ad99340adff9d4145b284d6cc',
        'tailwindcss-linux-x64-musl' => 'bb050edd13f15006d872a9bb1772b908618a8df6806d30bf095cba26a09e640b',
        'tailwindcss-macos-arm64' => 'f3f4f5d1727e2b693b8f1c9a1492b5dd87008c86ea286bee1589cb458e6235fc',
        'tailwindcss-macos-x64' => 'a63702686a3ed048b3135d84a73be49ea9d47f880c9b20e54b3ef60934ad8cdf',
        'tailwindcss-windows-x64.exe' => '2803583268c53f4713e89943e211081fddb186c0a4a7d07b5c342c6ae853ec95',
    ];

    /** The CLI's flag for a minified build. */
    public const string MINIFY = '--minify';

    /** The CLI's flag to keep building on every change. */
    public const string WATCH = '--watch';

    /** The site's folders, and the fetcher the binary is downloaded with. */
    public function __construct(
        private Paths $paths,
        private HttpFetcher $http,
    ) {}

    /** Whether the site uses Tailwind: it has assets/css/tailwind.css. */
    public function used(): bool
    {
        return is_file($this->paths->assets(self::INPUT));
    }

    /** Whether assets/build/app.css is there. */
    public function built(): bool
    {
        return is_file($this->paths->assets(self::OUTPUT));
    }

    /** Writes the starter input. */
    public function init(): void
    {
        $file = $this->paths->assets(self::INPUT);
        create_directory(dirname($file));
        file_put_contents($file, self::STARTER);
    }

    /**
     * Runs the CLI with its output on the console; the exit code is the CLI's.
     *
     * @param self::MINIFY|self::WATCH ...$flags
     *
     * @throws RuntimeException no binary for this machine, or a download that failed or did not match
     */
    public function build(string ...$flags): int
    {
        $command = [$this->binary(), '-i', $this->paths->assets(self::INPUT), '-o', $this->paths->assets(self::OUTPUT), ...$flags];
        $root = $this->paths->root();
        $_pipes = null; // no pipes: the CLI writes to the console itself
        $process = proc_open($command, [STDIN, STDOUT, STDERR], $_pipes, '' === $root ? null : $root);

        if (false === $process) {
            throw new RuntimeException("Tailwind could not be started: {$command[0]}");
        }

        return proc_close($process);
    }

    /**
     * The binary's path, downloaded first if needed.
     *
     * @throws RuntimeException
     */
    public function binary(): string
    {
        $musl = glob('/lib/ld-musl-*');
        $asset = self::asset(PHP_OS_FAMILY, php_uname('m'), false !== $musl && [] !== $musl ? 'musl' : 'glibc');
        $file = $this->paths->storage('tailwind', self::VERSION . '-' . $asset);

        $downloaded = is_file($file);

        if ($downloaded) {
            return $file;
        }

        // shortcut: the whole binary (~100 MB) is held in memory and must arrive within the fetcher's 30 s; stream it to disk if slow hosts fail.
        $body = $this->http->get('https://github.com/tailwindlabs/tailwindcss/releases/download/' . self::VERSION . '/' . $asset);

        if (! hash_equals(self::SHA256[$asset] ?? '', hash('sha256', $body))) {
            throw new RuntimeException("The downloaded {$asset} " . self::VERSION . ' does not match its checksum; nothing was saved.');
        }

        create_directory(dirname($file));
        file_put_contents("{$file}.part", $body);
        chmod("{$file}.part", permissions: 0o755);
        rename("{$file}.part", $file);

        return $file;
    }

    /**
     * The release file for an OS (PHP_OS_FAMILY), a machine (php_uname('m')) and,
     * on Linux, its C library.
     *
     * @param 'glibc'|'musl' $libc
     *
     * @throws RuntimeException a platform Tailwind has no binary for
     */
    public static function asset(string $os, string $machine, string $libc = 'glibc'): string
    {
        $arch = match (strtolower($machine)) {
            'x86_64', 'amd64' => 'x64',
            'aarch64', 'arm64' => 'arm64',
            default => null,
        };

        $asset = match ($os) {
            'Linux' => "tailwindcss-linux-{$arch}" . ('musl' === $libc ? '-musl' : ''),
            'Darwin' => "tailwindcss-macos-{$arch}",
            'Windows' => "tailwindcss-windows-{$arch}.exe",
            default => '',
        };

        if (null === $arch || ! array_key_exists($asset, self::SHA256)) {
            throw new RuntimeException("Tailwind has no standalone CLI for {$os} on {$machine}.");
        }

        return $asset;
    }
}

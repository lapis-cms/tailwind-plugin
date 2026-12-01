<?php

declare(strict_types=1);

use Lapis\Events\AssetsCompiling;
use Lapis\Events\DoctorChecking;
use Lapis\Tailwind\Tailwind;

use function Tempest\EventBus\event;

it('is discovered by Lapis', function () {
    $this->assertPluginLoaded('tailwind');
});

it('picks the binary of the machine', function (string $os, string $machine, string $libc, string $asset) {
    expect(Tailwind::asset($os, $machine, $libc))->toBe($asset);
})->with([
    ['Linux',   'x86_64',  'glibc', 'tailwindcss-linux-x64'],
    ['Linux',   'aarch64', 'musl',  'tailwindcss-linux-arm64-musl'],
    ['Darwin',  'arm64',   'glibc', 'tailwindcss-macos-arm64'],
    ['Windows', 'AMD64',   'glibc', 'tailwindcss-windows-x64.exe'],
]);

it('refuses a machine without a binary', function () {
    Tailwind::asset('Windows', 'arm64');
})->throws(RuntimeException::class, 'no standalone CLI');

it('writes the input on the first build and refuses a download that does not match', function () {
    $this->fakeHttp(['github.com/tailwindlabs/tailwindcss/releases/download/*' => 'not tailwind']);

    $this->console->call('tailwind:build')->assertError()->assertContains('checksum');

    expect(file_get_contents($this->paths->assets(Tailwind::INPUT)))
        ->toBe(Tailwind::STARTER)
        ->and(glob($this->paths->storage('tailwind/*')))
        ->toBeEmpty();
});

it('stops assets:compile when it cannot build', function () {
    $this->fakeHttp();
    $compiling = new AssetsCompiling();
    event($compiling);
    expect($compiling->failures)->toBeEmpty(); // not used: nothing to build

    $this->container->get(Tailwind::class)->init();
    $compiling = new AssetsCompiling();
    event($compiling);
    expect($compiling->failures)->toHaveCount(1)->and($compiling->failures[0])->toStartWith('Tailwind: Download failed');
});

it('tells doctor whether it is built', function () {
    $check = function (): array {
        $event = new DoctorChecking(production: false);
        event($event);

        return array_values(array_filter($event->checks, static fn (array $c): bool => 'Tailwind' === $c[1]))[0];
    };

    expect($check()[0])->toBe('info');

    $this->container->get(Tailwind::class)->init();
    expect($check()[0])->toBe('warn');

    mkdir(dirname($this->paths->assets(Tailwind::OUTPUT)));
    file_put_contents($this->paths->assets(Tailwind::OUTPUT), data: '');
    expect($check()[0])->toBe('ok');
});

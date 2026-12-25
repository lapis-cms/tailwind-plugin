# Lapis Tailwind

Build [Tailwind CSS](https://tailwindcss.com) for [Lapis CMS](https://lapis-cms.dev) without installing Node.js. The plugin downloads the standalone Tailwind command-line tool to `storage/tailwind/` once and verifies its SHA-256 checksum against the release.

```bash
composer require --dev lapis/tailwind    # or without --dev, if the server builds on deploy
./lapis tailwind:build                   # the first run writes assets/css/tailwind.css
./lapis tailwind:build --watch           # while you work
```

Then use the result as the site's CSS in `importmap.php`:

```php
'app.css' => ['path' => 'build/app.css'],
```

## What it does

| What | Where |
|---|---|
| `tailwind:build [--watch] [--minify]`: `assets/css/tailwind.css` → `assets/build/app.css`. The command writes the input with `@source "../../pages"` and `"../../components"` the first time | `src/TailwindCommands.php`, `src/Tailwind.php` |
| a minified build on `./lapis assets:compile` (so on `./lapis deploy`). A failed build stops compilation | `src/BuildTailwind.php` |
| a line in `./lapis doctor`: built, not built or not used | `src/BuildTailwind.php` |

Classes in other folders (a plugin's pages, `app/`) need an `@source` line of their own in `assets/css/tailwind.css`. Add `assets/build/` to `.gitignore` when the server builds on deploy, or commit it when it does not.

Supported: Linux (x64, arm64, glibc or musl), macOS (x64, arm64), Windows (x64). The Tailwind version is pinned in `Tailwind::VERSION`. Update this package to get a newer Tailwind version.

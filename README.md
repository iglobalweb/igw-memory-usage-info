# IGW Memory & Under Construction

WordPress plugin by [iGlobalWeb](https://www.iglobalweb.com) that shows memory limits and usage, server IP, PHP / WordPress / database versions, database size, active theme and plugins, and provides an **Under Construction** mode with a shareable bypass URL.

The WordPress.org-style plugin readme is [`readme.txt`](readme.txt).

## Repository layout

| Path | Purpose |
| --- | --- |
| `igw-memory.php` | Main plugin file (header, `IGW_Memory_Plugin` class, admin footer) |
| `igw-memory.css` | Admin dashboard styles |
| `readme.txt` | WordPress plugin readme and changelog |
| `license.txt` | GPLv3 license |
| `.github/workflows/` | CI (lint, coding standards, version check) and release automation |
| `bin/build-zip.sh` | Builds the installable zip into `dist/` |

## Local development

Requirements: PHP 7.4+, [Composer](https://getcomposer.org), and optionally Node.js + Docker for `wp-env`.

```bash
composer install
```

```bash
composer lint     # PHP syntax check
```

```bash
composer phpcs    # WordPress Coding Standards report
```

```bash
composer phpcbf   # auto-fix what PHPCS can fix
```

Run a disposable WordPress site with the plugin active (http://localhost:8888, admin / password):

```bash
npx @wordpress/env start
```

## Releasing

1. Bump `Version:` in `igw-memory.php` and `Stable tag:` in `readme.txt` (CI fails if they differ).
2. Add a changelog entry to `readme.txt`.
3. Merge to `main`, then tag and push:

```bash
git tag v2.5 && git push origin v2.5
```

The **Release** workflow builds `igw-memory-usage-info-<version>.zip` and attaches it to a GitHub Release. To build the zip locally run `composer build`.

## License

GPLv3 or later. See [`license.txt`](license.txt).

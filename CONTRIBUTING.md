# Contributing

1. Create a branch from `main` (`feature/...` or `fix/...`).
2. Keep code compatible with PHP 7.4 and WordPress 6.2 (the minimums in `readme.txt`).
3. Run `composer lint` and `composer phpcs` before pushing.
4. Open a pull request; CI must pass before merging.
5. For user-facing changes, add a line to the changelog in `readme.txt`.
6. If you add a development-only file or folder (configs, tests, build tools), mark it `export-ignore` in `.gitattributes` so it stays out of the plugin zip.

Follow the [WordPress coding standards](https://developer.wordpress.org/coding-standards/): escape output (`esc_html`, `esc_attr`, `esc_url`), check capabilities and nonces on every form handler, and sanitize input.

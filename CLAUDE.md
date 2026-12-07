# Product Gallery Video

A WooCommerce plugin that shows a video (uploaded MP4, or a YouTube or Vimeo link) as the
first slide of the product gallery. Public, GPL-2.0-or-later, installed on client sites from
this repository's GitHub releases. The build plan is in the first issue of this repository.

## Source

Version 1.0 is a port of an existing gallery video in one of our site plugins. Where that
code lives on this machine is in `CLAUDE.local.md` (gitignored: it names a client). Read it
there; never copy client names, client paths or client brand colours into this repository,
its issues or its pull requests.

## Conventions

- Plugin folder, slug and text domain: `product-gallery-video`.
- Prefixes: functions and globals `pgv_`, classes `PGV_`, constants `PGV_`, CSS classes
  `.pgv-`, custom properties `--pgv-*`, post meta `_pgv_*`, transients `pgv_`.
- WordPress Coding Standards for PHP; two spaces in JS, JSON and YAML; LF line endings.
- Requires WordPress 6.5, PHP 7.4 and WooCommerce (`Requires Plugins: woocommerce`).
- The release setup follows `Rubberplants-Digital-Agency/Admin-Menu-Swap`
  (`.github/workflows/release.yml`, `includes/class-amswap-updater.php`), without its
  "newest bundled copy wins" loader: this plugin is installed on its own only.

## Releases

A tag `v<version>` on a commit on `main` publishes a release with
`product-gallery-video.zip` and `info.json`; sites update through the `Update URI`. The
version in the plugin header, `PGV_VERSION` and `Stable tag` in `readme.txt` must match the
tag. Tag only on the user's go.

## Deployment rules

- No AI attribution: no `Co-Authored-By` or "Generated with" lines in commits or pull
  requests, no AI credits in files.
- When work is done, push the branch and open a pull request. If something is blocked or needs
  a decision from the user, open an issue instead.
- Testing on a real site is done by the user; Claude does not install the plugin anywhere.

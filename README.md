# Good WP

A better WordPress experience. Good WP turns the dated, grey wp-admin into a calm, modern
workspace, and gives the people who run a website an admin that only shows what they need.
It's a regular plugin: install it, and the whole admin and login page change with it.

## What it does

**A modern admin**
- A warm, light canvas with content on white cards and soft depth, instead of flat grey boxes.
- A wider, cleaner sidebar with rounded items and clear highlighting of where you are.
- Calmer list tables, settings laid out as cards, readable notices with a tinted background.
- Consistent buttons, fields and focus states across WordPress screens, with matching colours
  in the block editor.
- [Manrope](https://fonts.google.com/specimen/Manrope) throughout, served from the site itself
  (no external font requests).
- A complete admin colour scheme, so nothing falls back to WordPress blue.

**A focused admin for site owners**
- Two kinds of users: *agency* users get the full admin; everyone else gets a simplified one.
  Agency users are administrators whose email is on a configured domain.
- For site owners, menus and admin bar items they don't need are hidden (comments, users,
  tools, developer plugins...).
- Essential plugins are protected: Good WP itself and the plugins listed in
  `client_hidden_plugins` (by default MainWP Child and Safe SVG) are hidden from site owners'
  Plugins screen and can't be deactivated or deleted by them. They stay normal plugins, so they
  keep receiving updates. (Don't put plugins in `mu-plugins` for this: WordPress never updates those.)
- A clean dashboard: a welcome box with contact details and a short news feed, instead of
  WordPress and plugin widgets.

**A proper login page and footer**
- Login page in the same design, with a logo and a "need help?" contact line.
- Footer credit instead of the WordPress version.

**Safe updates**
- Updates arrive through the normal WordPress updates screen, straight from this repository's
  releases. Every release is signed, and sites refuse anything that isn't.

Good WP ships configured for [Good Going](https://goodgoing.dk)'s client sites: its logo,
contact details, news feed and colours are the defaults. The white-label settings (agency
email domain, hidden menus, dashboard title, news feed) can be changed per site, see
[Per-site settings](#per-site-settings).

It replaces the White Label CMS plugin.

## Install on a site

1. Download `good-wp.zip` from the [latest release](https://github.com/bombadilloo/good-wp/releases/latest).
2. Plugins → Add New → Upload Plugin → activate.
3. If the site uses White Label CMS, deactivate/remove it (otherwise there are two news widgets).

That's it: updates arrive through the normal WordPress updates, nothing to configure.

## How updates work

- WordPress checks the latest GitHub release twice a day (the plugin caches GitHub's answer for
  6 hours; Dashboard → Updates → "Check again" refreshes it). New versions appear in the normal
  WordPress updates, so they can be installed by hand or by WordPress auto-updates.
- Each release has `good-wp.zip` and `good-wp.zip.sig`. Before installing, the
  plugin checks the zip's Ed25519 signature against the public key in `includes/updater.php`.
  An unsigned or tampered zip is refused, so only the holder of the signing key can ship
  updates, even though this repository is public.
- GitHub allows 60 unauthenticated API requests per hour per server IP. Each site asks at most
  every 6 hours, so this only matters on a server hosting hundreds of these sites; then add
  `define( 'GOOD_WP_GITHUB_TOKEN', '...' );` (any read-only token) to raise the limit.

## Releasing a new version

```bash
# 1. Make changes, test locally:
bin/sync-local.sh /path/to/wordpress
# 2. Bump "Version:" in good-wp.php and add a "## X.Y.Z" section to CHANGELOG.md.
# 3. Commit, then:
bin/release.sh X.Y.Z
```

`release.sh` builds the zip (leaving out `bin/` and dev files), signs it, tags, pushes and
creates the GitHub release with the changelog section as notes.

### The signing key

The secret key is `~/.config/good-wp/release-signing.key` on the release maintainer's
machine. It is **not** in this repository. **Back it up** (e.g. a password manager): without it no new release
can be installed on the sites. If it's lost or leaks, generate a new pair, put the new public key
in `includes/updater.php`, and install that version on each site by hand (upload the zip).

## Per-site settings

Defaults live in `includes/config.php`. To change something for one site only, create
`wp-content/good-wp-config.php` returning just the keys to change, e.g.:

```php
<?php
return array(
	'client_hidden_menus' => array( 'edit-comments.php', 'users.php', 'tools.php' ),
);
```

That file is outside the plugin folder, so updates never overwrite it.

## Colour scheme

`scheme/colors.css` is generated from WordPress core's admin colour scheme. After a WordPress
update or a palette change, rebuild it against any WordPress install:

```bash
python3 scheme/build.py /path/to/wordpress
```

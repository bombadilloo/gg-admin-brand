# Good Plugin

WordPress plugin that brands and white-labels wp-admin and the login page for Good Going's
client sites: colour scheme, Manrope typography, dashboard ("Velkommen" + "Nyt fra Good Going"),
footer, and a simplified admin for clients. Replaces the White Label CMS plugin.

- **Agency users** (administrators with a `@goodgoing.dk` email) get the full admin.
- **Everyone else** gets the client view: selected menus and admin bar items hidden, and this
  plugin is hidden from their Plugins screen so it can't be deactivated.

## Install on a site

1. Download `gg-admin-brand.zip` from the [latest release](https://github.com/bombadilloo/gg-admin-brand/releases/latest).
2. Plugins → Add New → Upload Plugin → activate.
3. If the site used White Label CMS, deactivate/remove it (otherwise there are two news widgets).

That's it: updates arrive through the normal WordPress updates, nothing to configure.

## How updates work

- WordPress checks the latest GitHub release twice a day (the plugin caches GitHub's answer for
  6 hours; Dashboard → Updates → "Check again" refreshes it). New versions appear in the normal
  WordPress updates, so they can be installed by hand or by WordPress auto-updates.
- Each release has `gg-admin-brand.zip` and `gg-admin-brand.zip.sig`. Before installing, the
  plugin checks the zip's Ed25519 signature against the public key in `includes/updater.php`.
  An unsigned or tampered zip is refused, so only the holder of the signing key can ship
  updates, even though this repository is public.
- GitHub allows 60 unauthenticated API requests per hour per server IP. Each site asks at most
  every 6 hours, so this only matters on a server hosting hundreds of these sites; then add
  `define( 'GG_ADMIN_BRAND_GITHUB_TOKEN', '...' );` (any read-only token) to raise the limit.

## Releasing a new version

```bash
# 1. Make changes, test locally:
bin/sync-local.sh /path/to/wordpress
# 2. Bump "Version:" in gg-admin-brand.php and add a "## X.Y.Z" section to CHANGELOG.md.
# 3. Commit, then:
bin/release.sh X.Y.Z
```

`release.sh` builds the zip (leaving out `bin/` and dev files), signs it, tags, pushes and
creates the GitHub release with the changelog section as notes.

### The signing key

The secret key is `~/.config/gg-admin-brand/release-signing.key` on the release maintainer's
machine. It is **not** in this repository. **Back it up** (e.g. a password manager): without it no new release
can be installed on the sites. If it's lost or leaks, generate a new pair, put the new public key
in `includes/updater.php`, and install that version on each site by hand (upload the zip).

## Per-site settings

Defaults live in `includes/config.php`. To change something for one site only, create
`wp-content/gg-admin-brand-config.php` returning just the keys to change, e.g.:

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

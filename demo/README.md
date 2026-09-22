# ISO Blog demo content

`demo-import.php` fills an **empty** WordPress site with the Cubefold demo, an isometric design and CSS blog that uses every feature the ISO Blog theme displays. It adds:

- 100 posts across six content kinds: article, tutorial, gallery, video, quick tip and reference.
- 5 pages, including one on the Contact template and a child page.
- 6 authors.
- 12 categories with icons and 50 tags.
- About 600 threaded comments.
- View counts for the Trending widget.
- Primary and Footer menus.
- Site title, tagline and site icon.

It is a development tool. It is not part of the theme package (`.distignore` excludes `demo/`).

## Requirements

- WP-CLI, and the ISO Blog theme active.
- A single site. Multisite is refused.
- Outbound HTTPS to `picsum.photos` for photos. About 70 are downloaded once and cached.
- PHP GD for the site icon and ZipArchive for the download files and gallery ZIPs.

## Usage

Run from the WordPress root:

```bash
wp eval-file wp-content/themes/iso-blog/demo/demo-import.php               # import (seed=1, 100 posts)
wp eval-file wp-content/themes/iso-blog/demo/demo-import.php reset         # delete the demo, then import again
wp eval-file wp-content/themes/iso-blog/demo/demo-import.php purge         # delete the demo and restore settings
wp eval-file wp-content/themes/iso-blog/demo/demo-import.php verify        # check the demo against the theme's data model
```

| Argument | Effect |
|---|---|
| `reset` | Remove the existing demo content, restore settings, then import. |
| `purge` | Remove the demo content, restore every backed-up setting, stop. |
| `count=N` | Import the first N posts (`count=6` gives one of each kind). Pages, menus and settings are always created. |
| `seed=N` | Repeatable randomness: the same seed gives the same content, with dates counted back from today 00:00 UTC. Default `1`. |
| `no-comments` | Skip comments. |
| `verify` | Change nothing. List every demo field that is missing or invalid, and exit with an error if any are. |

`wp eval-file` accepts positional arguments only, so write `reset`, not `--reset`.

If demo content already exists, a plain import refuses to run. Use `reset` or `purge`.

## What it touches

- Every created post, page, attachment, menu item, term, user and comment is flagged with `_iso_blog_demo`. `reset` and `purge` delete only flagged items, uploaded files included. They also remove the gallery ZIPs and view counts the demo caused.
- Before changing anything, the importer backs up these options to `_iso_blog_demo_settings_backup`, and `purge` restores them exactly:
  - the theme mods, including menu locations;
  - `site_logo`, `sidebars_widgets`, `sticky_posts`;
  - `blogname`, `blogdescription`, `site_icon`;
  - the homepage settings.
- Core's untouched "Hello world!" post, "Sample Page" and sample comment are deleted permanently and are not recreated.
- The logo is left unset on purpose: without one, the header shows the theme's designed colour-square mark next to the site name.
- The sidebar is left empty on purpose: the theme then shows its own five widgets with live data.
- No pings, trackbacks or emails are sent.

Downloads are cached in `$TMPDIR/iso-blog-demo-cache`. Set `ISO_BLOG_DEMO_CACHE=/some/dir` to keep the cache somewhere else.

# Fines Finest Spotlight

A WordPress plugin that puts products, offers or anything else in the spotlight for a while. Mark an entry as current, set an optional date range and show it with a block or shortcode. What is no longer current moves to the review section by itself.

- Requires WordPress 6.8 and PHP 7.4
- License: GPLv2 or later
- Details, FAQ and changelog: [`fines-finest-spotlight/readme.txt`](fines-finest-spotlight/readme.txt)

## What is in this repository

| Folder | Content |
|---|---|
| `fines-finest-spotlight/` | The plugin itself |
| `.wordpress-org/` | Icon, banner and screenshots for the WordPress.org plugin directory |
| `bin/` | Scripts to build the ZIP files, the translations and a local test site |
| `tests/` | Logic tests (`php tests/test-status.php`) and browser checks (Playwright) |
| `.github/` | Workflows: tests on every push, release and directory deploy on a version tag |

## Build

```bash
bash bin/build-zip.sh --wporg
```

This writes two ZIP files to `dist/`: one with the bundled German translation, one for the WordPress.org directory.

## Author

[Fines Finest](https://fines-finest.com/)

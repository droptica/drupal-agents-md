---
name: drupal-config
description: Export, review, import and deploy Drupal configuration without losing someone's work. Use for config export or import, config drift, config_split or config_ignore, import errors, and any change made in the admin UI.
license: MIT
---

# Drupal configuration

Two copies exist: the active config in the database and the exported files in Git. Export overwrites the files. Import overwrites the database and deletes what the files do not have. Before either command, know which side is right.

`<cli>` is the site CLI from `AGENTS.md`: `ddev drush` with Drush 13, `ddev dr` with Drush 15.

On a multisite it includes the site, as `AGENTS.md` shows: `ddev drush --uri=SITE`. Each site has its own active config and usually its own directory, so repeat the steps per site. Before an export or import, print the site and the directory: `<cli> php:eval 'echo \Drupal::getContainer()->getParameter("site.path"), " ", \Drupal\Core\Site\Settings::get("config_sync_directory");'`. A wrong site name gives no error and writes over the files of another site.

## Before anything

```bash
git status --short
<cli> config:status
```

| State | What to do |
|---|---|
| No differences | Continue |
| Files are newer, for example after a pull | Import first, then make your change |
| The database has your change only | Export |
| Both have changes | Stop. Export to a new branch or read each difference. Ask who owns the change in the database |

"Only in DB" in `config:status` means that an import deletes it. "Only in sync dir" means that an import creates it.

## Export a change

1. Make the change in the UI or with `<cli> config:set`. Use the UI or the API for fields, because a field also needs a database table.
2. `<cli> config:export -y`
3. Read the whole diff: `git diff -- CONFIG_DIR` and `git status --short CONFIG_DIR`.
4. Keep what belongs to the goal. Restore the rest with `git checkout -- FILE`, then find out why it changed.

Look for these in the diff:

- **A deleted file you did not expect.** Often a module is off locally or a split is active.
- **`core.extension.yml`.** Development modules such as `devel` must not get there.
- **`uuid` changes.** Something was deleted and created again. On production an import then deletes the old one with its data.
- **Secrets.** API keys go in environment variables and `settings.php` overrides. When a key is already in Git, tell the user that it needs a replacement.
- **A field storage file that disappears.** The import drops that field and its content.

## Edit a YAML file by hand

This is fine for a label or a setting. Import it, export again and compare. When the export changes the file again, your version was not valid. Never invent a `uuid`.

## Import

Take a snapshot first: `ddev snapshot`. Then `<cli> config:import`, and read the list of changes before you confirm. On a disposable local site you can add `-y`.

| Error | Usual cause |
|---|---|
| Site UUID does not match | The database comes from another installation. Get a copy of the right one. Do not overwrite the UUID to silence it |
| Unmet dependencies | A module is missing in `composer.json` or in `core.extension.yml` |
| Entities exist of type ... | The import removes a bundle or module that still has content |
| The change comes back after each import | An override in `settings.php`, a split or `config_ignore` |

## Environments

- One value differs per environment: `$config['name']['key']` in `settings.php`. `config:status` does not show the override.
- A module or whole config objects differ: `config_split`. Check which split is active before you export. Otherwise its config moves into the main directory.
- Editors own it on production, for example webforms: `config_ignore`. Look at its list before you wonder why an import skips something.

## Deploy order

The order is database updates, config import, cache rebuild, deploy hooks. `<cli> deploy` runs it. With Drush 15 run `<cli> cache:rebuild` after it as a separate command.

- Code that needs the new config belongs in `hook_deploy_NAME`, because update hooks run before the import.
- Removing a module takes two releases when code and config go together: uninstall it through config first, remove it from Composer in the next one.

## Done when

`<cli> config:status` shows no differences, or only the ones you can name. The diff holds only your change. An import of that diff into a site without it works.

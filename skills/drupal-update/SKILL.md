---
name: drupal-update
description: Update Drupal core, contrib modules or themes with Composer, including security releases, patches that no longer apply, and the step from Drupal 11 to 12. Use when the user asks to update, upgrade or patch packages of a Drupal project.
license: MIT
---

# Update a Drupal project

One group of packages per commit, and a check after each. Then a failure has one suspect.

`<cli>` is the site CLI from `AGENTS.md`: `ddev drush` with Drush 13, `ddev dr` with Drush 15.

On a multisite it includes the site, as `AGENTS.md` shows: `ddev drush --uri=SITE`. The code is shared, the databases are not: run the baseline, `updatedb`, `cache:rebuild`, `config:export` and the check on every site before you commit.

## 1. Start clean

```bash
git status --short                       # must be empty
<cli> config:status                      # must be explained
<cli> updatedb:status                    # must be empty
ddev snapshot --name before-update
ddev composer audit
ddev composer outdated 'drupal/*' --direct
```

Record a baseline now: open the key pages from `docs/agents/site.md`, run the tests, note the log warnings. Without it you cannot tell a new failure from an old one.

## 2. Order the work

1. Security releases.
2. Patch releases of core, then of contrib.
3. Minor releases, one module or one family at a time.
4. Major releases, each as its own task. Read the release notes and the upgrade path first, and ask before you start.

For each package with a patch in `composer.json`, look at the issue. When the release includes the fix, remove the patch. When the patch does not apply any more, look for a newer version in the issue. Do not drop it silently: something on this site depends on it.

## 3. Update one group

```bash
ddev composer update drupal/NAME --with-dependencies
ddev composer update 'drupal/core-*' --with-all-dependencies      # core
```

- Read what Composer changed before you go on. An unexpected major version or a `dev` version needs a reason.
- When Composer refuses, ask it: `ddev composer why-not drupal/NAME VERSION`. Do not add `--ignore-platform-reqs`.
- Core scaffolding can overwrite `.htaccess`, `robots.txt` and similar files. Restore the project's own changes from the diff.

Then update the database and export what the update hooks changed in config:

```bash
<cli> updatedb --no-interaction
<cli> cache:rebuild
<cli> config:export -y
git diff --stat
```

That export is part of the update. Without it, the next deploy imports the old config over the new.

## 4. Check, then commit

Compare with the baseline: key pages, tests, log. For a contrib module, use the feature it gives this site, not only the front page. Use the `drupal-verify` skill when it is installed.

Commit `composer.json`, `composer.lock`, scaffold files, patches and config together. Name the old and the new version in the message.

When it fails: `ddev snapshot restore before-update`, `git checkout -- .`, `ddev composer install`. This throws away uncommitted work, so commit each good group first.

## From Drupal 11 to 12

1. Update to the latest 11.5 first. Sites on Drupal 10 go to 11 first.
2. While still on 11, deal with what core 12 no longer has: `ban`, `contact`, `field_layout`, `history`, `search`, `settings_tray`, `shortcut`, `telephone`, `text_with_summary`, `toolbar`, `claro`, `olivero`, `stable9`. Add the contrib version with Composer to keep the feature and its config, or uninstall it. Uninstall `migrate_drupal` and `migrate_drupal_ui`.
3. Check every contrib project for a release that allows `^12`. One without it stops the upgrade, so do this before any other work.
4. Run Upgrade Status on custom code while the site still has Drush 13. Fix with Drupal Rector first, then by hand.
5. Search for what fails silently, because Drupal 12 skips it without an error:

   ```bash
   grep -rnE "_module_implements_alter|_hook_info\b" web/modules/custom web/themes/custom
   find web/modules/custom -name "*.inc"
   ```

6. Move to PHP 8.5, and check the database version against the requirements page on drupal.org.
7. Change core to `^12` and Drush to `^15` together. Drush 13 does not install on 12. Replace `drush` with `dr` in scripts, CI, deploy hooks, cron and `AGENTS.md`.
8. Rewrite the project's own Drush commands as `#[AsCommand]` classes in `src/Command/`.
9. Repeat the full check, including cron, mail and search.

## Report

List each package with the old and new version, patches removed or replaced, config that changed, what you checked, and what needs action on production.

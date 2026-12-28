# Where memory is wrong: Drupal 11 and 12

Checked against the source of Drupal 11.5.1 and 12.0.1 and Drush 13.8.1 and 15.0.1 on 2026-12-28. Read the installed version in `composer.lock` first. When this file and the installed code disagree, the code is right.

## Versions

| | Drupal 11.5 | Drupal 12.0 |
|---|---|---|
| PHP | 8.3+ | 8.5+ |
| Drush | 13 or 15 | 15 |
| PHPUnit | 11 | 12 |
| Symfony | 7.4 | 8 |

Drupal 10 has had no support since December 2026. New custom code declares the majors it was tested on, for example `core_version_requirement: ^11.5 || ^12`.

## Command line

- Drush 15 has no working `drush` command. Its commands run through core's `vendor/bin/dr`, on DDEV `ddev dr`.
- `updatedb`, `deploy` and `config:set` have no `-y` there. `--no-interaction` works in Drush 13 and 15.
- Multisite: Drush 13 selects the site with `--uri`, `dr` with `--url`. Both fall back to another site without an error. In core up to 11.5.1 and 12.0.1 `dr --url` always uses `sites/default` ([issue 3638000](https://www.drupal.org/project/drupal/issues/3638000)); `DRUPAL_DEV_SITE_PATH=sites/SITE dr ...` works there, except for `cache:rebuild`.
- `ddev dr user:login` prints a link to `localhost`. Add `--url=SITE_URL`.
- These names work in both: `cache:rebuild`, `updatedb`, `updatedb:status`, `config:status`, `config:export`, `config:import`, `pm:install`, `pm:uninstall`, `user:login`, `watchdog:show`, `sql:query`, `php:eval`, `php:script`, `state:get`.
- Gone in 15: `generate`, `pm:list`, `pm:security`, `site:install`, `core:requirements`, `field:*`, `locale:*`, `language:*`, `migrate:*`, `sql:sync` and site aliases. For security advisories use `composer audit`.
- A module's own command is an `#[AsCommand]` class in `src/Command/`. Drush 15 does not find `src/Drush/Commands/`.

## Hooks

- Write hooks as `#[Hook('hook_name_without_hook_')]` methods in `src/Hook/`. Drupal registers these classes as autowired services. Modules have this since 11.1, themes since 11.3.
- `hook_install`, `hook_uninstall`, `hook_schema` and `hook_update_N` stay functions in `.install`. `hook_post_update_NAME` stays in `.post_update.php`.
- `.module` and `.theme` files are deprecated since 11.5 and still load in 12.
- Drupal 12 ignores `hook_module_implements_alter()` and hooks in `*.inc` files without an error. Use `#[Hook(..., order: ...)]` and `#[ReorderHook]`.
- `hook_requirements()` is deprecated. Use `#[Hook('runtime_requirements')]`, `#[Hook('update_requirements')]` and a class with `InstallRequirementsInterface`.

## Code

- Plugins use attributes, such as `#[Block]` and `#[QueueWorker]`. Annotations are the old form.
- An entity query needs an explicit `->accessCheck(TRUE)` or `->accessCheck(FALSE)`. It throws an exception otherwise.
- Deprecated since 11.5: `user_role_grant_permissions()`, `drupal_static()`. Deprecated since 11.4: `check_markup()`.
- Removed in 12: `invalidateAll()` on cache backends (use `deleteAll()` or a tag), `renderPlain()` (use `renderInIsolation()`), Symfony's `$request->get()` (use `query`, `request` or `attributes`).
- A method that overrides a core method with a native return type needs the same type.

## Cache

- The page cache for anonymous visitors ignores `max-age`. Only tags keep those pages fresh.
- A block with a list needs the list tag, such as `node_list:article`. Without it a new article does not show up.
- `CacheableMetadata::applyTo($build)` replaces the cache data in `$build`. Start from `CacheableMetadata::createFromRenderArray($build)` when `$build` has some already.

## No longer in Drupal 12 core

Modules: `ban`, `contact`, `field_layout`, `history`, `search`, `settings_tray`, `shortcut`, `telephone`, `text_with_summary`, `toolbar`. Themes: `claro`, `olivero`, `stable9`. Each is a contrib project now. `migrate_drupal` has no successor. SDC is part of core, there is no `sdc` module to install.

## Longer references

For more depth on one API, install a reference library next to these skills: [hussainweb/drupal-skills](https://github.com/hussainweb/drupal-skills) or [drupal/ai_best_practices](https://www.drupal.org/project/ai_best_practices).

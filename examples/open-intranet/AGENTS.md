# AGENTS.md

Open Intranet: an open source intranet that companies install as a starting point and then own as their code.

<!-- drupal-facts:start. Written by discover.php --write. Do not edit by hand. -->

## Stack

- Drupal ~11.5.0 (composer.lock is not in Git), PHP 8.5, Drush ^13
- Local environment: DDEV. Run every PHP, Composer and site command through `ddev`
- Web root: `web/`. Exported config: not in the code
- Site CLI: `ddev drush`

## Commands

```bash
ddev start                # start the site
ddev composer install     # composer.lock is not in Git, so versions differ per machine
ddev drush user:login     # one-time login link
ddev drush cache:rebuild  # after PHP, YAML, Twig or service changes
ddev drush updatedb       # run the update hooks
ddev phpcs                # Run Drupal phpcs on custom code (optional path args)
ddev phpstan              # Run Drupal phpstan (level 2) on custom code (optional path args)
ddev phpunit              # Run PHPUnit for custom code against a dedicated MariaDB database
ddev theme                # project command without a description, read it in .ddev/commands/ first
```

## Where things are

- `web/modules/openintranet_custom_modules/` (not in Git, a copy that Drupal runs. Edit the source in `starter-modules/`): `openintranet_core`
- `web/modules/openintranet_custom_modules/openintranet_core/modules/` (not in Git, a copy that Drupal runs. Edit the source in `starter-modules/openintranet_core/modules/`): `openintranet_access`, `openintranet_ai_assistant`, `openintranet_documents`, `openintranet_engagement`, `openintranet_forum`, `openintranet_messenger`, `openintranet_notifications`
- `web/modules/openintranet_custom_modules/openintranet_core/modules/openintranet_forum/modules/` (not in Git, a copy that Drupal runs. Edit the source in `starter-modules/openintranet_core/modules/openintranet_forum/modules/`): `openintranet_forum_demo_content`
- `web/modules/openintranet_custom_modules/openintranet_core/modules/openintranet_notifications/modules/` (not in Git, a copy that Drupal runs. Edit the source in `starter-modules/openintranet_core/modules/openintranet_notifications/modules/`): `openintranet_notifications_easy_email`, `openintranet_notifications_push_framework`, `openintranet_notifications_smsapi`
- `web/profiles/`: `openintranet`
- `web/themes/custom/` (not in Git, a copy that Drupal runs. Edit the source in `starter-theme/`): `openintranet_theme`
- Content types: article, book, event, knowledge_base_page, page, webform
- Languages: en
- Everything else the setup found, such as fields, hooks, routes, preprocess functions and components: `docs/agents/project-facts.md`

<!-- drupal-facts:end -->

## First installation

```bash
./launch-intranet.sh -y   # once per clone: creates .ddev/, copies the starter code, runs Composer
ddev drush site-install openintranet install_configure_form.enable_demo_content=1 -y   # once: replaces the database
```

- `.ddev/` is not in Git, so `ddev start` fails on a fresh clone. The launcher without `-y` asks whether to delete `.git` and the starter code. Answer no.
- `ddev theme` installs the npm packages of the theme. After it, `ddev exec 'cd web/themes/custom/openintranet_theme && npx gulp styles'` builds the CSS once. `ddev theme compile` builds and then keeps watching for changes, so it does not end by itself.

## Project rules

- `recipes/` and the modules' `config/install` ship the config. There is no config directory.
- After an edit in `starter-modules/`, copy it to the running site and rebuild the cache:
  `cp -R starter-modules/openintranet_core web/modules/openintranet_custom_modules/`
- There is no upgrade path for the starter code on installed sites. A change reaches new installations only, so check it on a fresh install.
- `composer.json` patches core and six contrib modules. After an update of one of them, check that its patch still applies.
- The base branch is `1.x`. Commit subjects are English sentences in the imperative, for example "Require Drupal core 11.5".

## Drupal rules

- Check an API in `web/core` or in the installed module before you use it. Training data is older than this codebase.
- Choose the first option that works: configuration, a contrib module already installed, a new contrib module, custom code.
- A change made in the admin UI is not finished until a recipe or `config/install` file contains it.
- Change contrib and core only through Composer and patches. Composer overwrites direct edits.

## Done means

1. The changed behaviour was exercised on the running site, as the role that uses it.
2. The checks above pass for the files you changed. Report the old failures separately.
3. The change is in `starter-modules/`, `starter-theme/` or `recipes/`, and `git status` shows it.
4. The report says what you ran, what it showed and what you did not check.

## Ask first

- Any command that replaces or drops a database.
- Uninstalling a module, deleting a field or a bundle. These delete data.
- Adding a Composer package or a major version update.

## More context

- `docs/agents/project-facts.md`: bundles, fields, hooks, routes, entity types, preprocess functions, templates and components. Read the part you need before you change one of them. After such a change run the script named at its top.
- `docs/agents/site.md`: roles, key pages and known traps. Read it before you verify a change in the browser.
- `docs/Migrating_Existing_Sites_To_Starter_Modules.md`: read it before you move or rename a module.

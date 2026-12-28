# AGENTS.md

Open Intranet: an open source intranet that companies install as a starting point and then own as their code.

## Stack

- Drupal 11.5, PHP 8.5, Drush 13
- Local environment: DDEV. Run every PHP, Composer and site command through `ddev`
- Site CLI: `ddev drush`
- Web root: `web/`. No exported config in Git: `recipes/` and the modules' `config/install` ship it

## Commands

```bash
./launch-intranet.sh -y                  # once per clone: creates .ddev/, copies the starter code, runs Composer
ddev drush site-install openintranet install_configure_form.enable_demo_content=1 -y   # once: replaces the database
ddev start                               # every other time
ddev drush user:login --name=admin       # one-time login link
ddev drush cache:rebuild                 # after PHP, YAML, Twig or service changes
ddev phpcs PATH                          # project command, uses phpcs.xml
ddev phpstan PATH                        # project command, level 2
ddev phpunit PATH                        # project command, uses its own database
ddev theme                               # npm packages of the theme, run it once before the next command
ddev exec 'cd web/themes/custom/openintranet_theme && npx gulp styles'   # one CSS build
```

- `.ddev/` is not in Git, so `ddev start` fails on a fresh clone. The launcher without `-y` asks whether to delete `.git` and the starter code. Answer no.
- `ddev theme compile` builds and then keeps watching for changes. It does not end by itself.

## Where things are

- `starter-modules/openintranet_core/`: the source of all project modules. Edit here
- `web/modules/openintranet_custom_modules/`: the copy that Drupal runs. Git ignores it
- `starter-theme/openintranet_theme/`: the source of the theme, SCSS built with gulp. Its running copy is `web/themes/custom/openintranet_theme/`
- `web/profiles/openintranet/`: the install profile
- Submodules of `openintranet_core`: `openintranet_access` (group-based access to content), `openintranet_documents` (folders and files), `openintranet_notifications` (channels, policies, deliveries), `openintranet_messenger` (email and SMS to people without an account), `openintranet_engagement` (usage scores), `openintranet_forum`, `openintranet_ai_assistant`
- Content model: `article` is news, `event`, `knowledge_base_page`, `page`, `book`, `webform`

## Project rules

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

- `docs/agents/site.md`: roles, key pages and known traps. Read it before you verify a change in the browser.
- `docs/Migrating_Existing_Sites_To_Starter_Modules.md`: read it before you move or rename a module.

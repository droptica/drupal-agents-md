# AGENTS.md

[PROJECT_NAME]: [what the site does and who uses it, in one sentence].

<!-- SETUP: Fill every [PLACEHOLDER], delete every line that does not apply, delete all SETUP comments. Keep the result under 120 lines. Run each command once before you keep it. -->

<!-- drupal-facts:start. The setup script replaces everything up to the end marker. -->

## Stack

- Drupal [CORE_VERSION], PHP [PHP_VERSION], Drush [DRUSH_VERSION]
- Local environment: DDEV. Run every PHP, Composer and site command through `ddev`
- Site CLI: `[ddev drush | ddev dr]`
<!-- SETUP: Drush 15 and Drupal 12 have no `drush` command. Use `ddev dr` there, `ddev drush` with Drush 13 and older. -->
- Web root: `[web]/`. Exported config: `[config/sync]/`
<!-- SETUP: On a multisite add the "Sites" section from references/multisite.md of the setup skill, and put the site option in every command below. -->

## Commands

```bash
ddev start                                             # start the site
[ddev drush] user:login --name=[admin]                 # one-time login link. With `ddev dr` add --url=[SITE_URL]
[ddev drush] cache:rebuild                             # after PHP, YAML, Twig or service changes
[ddev drush] config:status                             # drift between the database and the code
[ddev exec vendor/bin/phpcs web/modules/custom/NAME]
[ddev exec vendor/bin/phpstan analyse web/modules/custom/NAME]
[ddev exec vendor/bin/phpunit web/modules/custom/NAME]
[cd web/themes/custom/THEME && npm run build]          # theme assets
```

## Where things are

<!-- SETUP: One line per custom module or theme that a newcomer would look for. Say what it is responsible for in the business, not that it is a module. With more than about 12 modules, group them. -->
- `[web/modules/custom/NAME]`: [responsibility]
- `[web/themes/custom/NAME]`: [base theme, how CSS and JS are built, SDC or templates]
- Content model: [the bundles that matter and how they relate, one or two lines]
- Integrations: [external systems and the module that talks to each]

<!-- drupal-facts:end -->

## Project rules

<!-- SETUP: Only the proposals that the user accepted. Only rules that the code and config do not show. Ask the user for them. Good: "Prices come from the ERP at night, never edit field_price by hand." Bad: "Follow Drupal coding standards." -->
- [rule, and the reason for it]
- Branches and commits: [base branch, branch name, commit format with one real example]

## Drupal rules

- Check an API in `[web]/core` or in the installed module before you use it. Training data is older than this codebase.
- Choose the first option that works: configuration, a contrib module already installed, a new contrib module, custom code.
- A change made in the admin UI is not finished until its config is exported and in the diff.
<!-- SETUP: When the project keeps no exported config in Git, replace the line above and step 3 of "Done means" with the way it ships config: recipes, config/install, update hooks. -->
- Change contrib and core only through Composer and patches. Composer overwrites direct edits.
- Data that existing sites need goes in an update or deploy hook, not in a manual step.

## Done means

1. The changed behaviour was exercised on the running site, as the role that uses it.
2. The checks above pass for the files you changed. Report the old failures separately.
3. `config:status` shows only differences you can explain.
4. The report says what you ran, what it showed and what you did not check.

## Ask first

- Anything on a remote environment, and any command that replaces or drops a database.
- Uninstalling a module, deleting a field or a bundle. These delete data.
- Adding a Composer package or a major version update.

## More context

- `docs/agents/project-facts.md`: bundles, fields, hooks, routes, entity types, preprocess functions, templates and components. Read the part you need before you change one of them. After such a change run the script named at its top.
- `docs/agents/site.md`: roles, key pages, test data and known traps. Read it before you verify a change in the browser.
<!-- SETUP: Add a line for each document that already exists and is worth reading, with the condition for reading it. -->

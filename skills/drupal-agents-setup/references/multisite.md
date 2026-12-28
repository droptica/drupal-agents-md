# Multisite

One codebase, several sites, each with its own database and config. The usual accident is a command that runs on the wrong site: Drupal falls back to another site and shows no error.

Checked with two sites on Drupal 11.5.1 with Drush 13.8.1 and Drupal 12.0.1 with Drush 15.0.1.

## 1. Find a command that selects each site

| Drush | Command |
|---|---|
| 13 | `ddev drush --uri=SITE`. `-l` is the short form |
| 15 | `ddev dr --url=SITE`. There is no `--uri` |

SITE is the directory in `sites/` or a local host from `sites.php`. For `user:login` use the full local URL, because the link is built from it.

Prove it for every site, and once with a name that does not exist:

```bash
ddev drush --uri=SITE php:eval 'echo \Drupal::getContainer()->getParameter("site.path"), PHP_EOL;'
```

The unknown name prints a site too. That is why `AGENTS.md` needs the exact names. Then run it without the option:

- `ddev drush` uses the main DDEV host, because DDEV sets `DRUSH_OPTIONS_URI`. That is often a real site, not `sites/default`.
- `ddev dr` and a Drush outside DDEV use the fallback, `sites/default`.

When the site does not run, write only "a command without the site runs on the wrong one".

**When `dr --url` always prints `sites/default`**, core has the bug from [issue 3638000](https://www.drupal.org/project/drupal/issues/3638000). It is in 11.5.1, 12.0.1 and older. The fix is in the 11.5.x and 12.0.x branches since 2026-12-22. Until the project has it, use the variable below. Core marks it as internal and later removes it, so go back to `--url` after the update:

```bash
ddev exec 'DRUPAL_DEV_SITE_PATH=sites/SITE dr config:status'
# With this bug cache:rebuild ignores the variable too. Use this instead:
ddev exec "DRUPAL_DEV_SITE_PATH=sites/SITE dr php:eval 'drupal_flush_all_caches();'"
```

For `user:login` add `--url=SITE_URL` as well.

## 2. Check what the script cannot see

- `sites.php` can build its list in code, for example per environment. Read it when the script says "host not found" or "check it".
- Drupal also matches the end of a host. An unknown subdomain of a known host opens that site.
- Read how deploy and cron treat the sites: one line per site, a loop, or some sites missing.
- An old `AGENTS.md` can name Drush aliases or config directories that no longer exist. Check them before you copy them.
- For "no exported config" or an unknown content model, ask the running site.

## 3. What goes in AGENTS.md

Add this section after "Stack", with one row per site:

```markdown
## Sites

This is a multisite. Every site command needs the site: `[ddev drush --uri=SITE]`. Without it the command runs on `[site that you saw]`. A wrong name gives no error.

| SITE | What it is | Local URL | Config |
|---|---|---|---|
| `[directory]` | [purpose, languages] | [host] | `[config/directory]/` |

- Modules differ per site. [Which custom modules run only on some sites.]
- A config change is exported for each site that needs it.
```

- Write the site commands under "Commands" with `--uri=SITE` in them.
- Local URLs are fine in this table when they come from `.ddev/config.yaml`, because everybody has the same ones.
- "Done means" gets one more step: the change was checked on each site that uses it.
- `ddev snapshot` holds the databases of all sites, and a restore brings all of them back. `ddev import-db` and `ddev export-db` need `--database=NAME` for a site other than the default database. Add this under "Ask first" when people here use them.

In `docs/agents/site.md` keep one list of key pages per site. Test roles on each site, because users and roles are separate.

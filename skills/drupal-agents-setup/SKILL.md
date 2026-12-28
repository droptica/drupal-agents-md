---
name: drupal-agents-setup
description: Set up a Drupal project for AI coding agents. Writes a short AGENTS.md from the real project, plus docs/agents/site.md, and proves the commands in both. Run once per project, and again after a major upgrade.
disable-model-invocation: true
license: MIT
---

# Set up a Drupal project for agents

The result is two files that a new agent can trust:

- `AGENTS.md`, under 120 lines. An agent loads it in every session, so each line must earn its place.
- `docs/agents/site.md`. An agent reads it when it verifies a change on the running site.

Keep a line only when an agent would act differently without it. Leave out what one look at the code or config shows, and general Drupal knowledge. In a study of context files, generated files that repeat the repository raised the cost by about 20% and did not solve more tasks.

## 1. Collect the facts

Run the script from the project root. It only reads files:

```bash
ddev exec php .agents/skills/drupal-agents-setup/scripts/discover.php
```

Without DDEV, or when the site is stopped, use `php` on the host. When the agent installed the skill elsewhere, use that path.

When the config is not in the code, read the content model from the running site:

```bash
<cli> php:eval "foreach (['node_type', 'media_type', 'taxonomy_vocabulary', 'user_role'] as \$t) { if (\Drupal::entityTypeManager()->hasDefinition(\$t)) { echo \$t, ': ', implode(', ', array_keys(\Drupal::entityTypeManager()->getStorage(\$t)->loadMultiple())), PHP_EOL; } }"
```

`<cli>` is `ddev drush` with Drush 13 and `ddev dr` with Drush 15.

On a multisite the script prints a "Sites" section. Then also follow [references/multisite.md](references/multisite.md).

Then read what the script lists under "Agent files already here", the README, and the CI file. An existing `AGENTS.md` or `CLAUDE.md` holds decisions people made. Collect its project rules, and change nothing yet.

Done when you can name the core version, the site CLI, the config directory and each custom module, or say which of them does not exist. When a module has two copies, find out which one people edit and write that down.

## 2. Learn what the code does not say

Read the custom modules enough to write one line of responsibility for each. Look for what would surprise a newcomer: an update hook that moves data, a hook that changes contrib behaviour, a patch, a cron or queue job, an API client.

Then ask the user, in one message, only what you could not find. Number the questions and give your best guess for each, so that "yes" is a full answer. Usual gaps:

1. What does the site do, and for whom?
2. Which roles matter for testing?
3. How does code reach production, and what runs on deploy?
4. Which mistakes do new developers make here?
5. What must an agent never do here?

When nobody can answer now, for example in `claude -p` or `codex exec`, continue with your best guess and list it as "unconfirmed" in your report. The files get only what the code or the running site shows. A guess written as a fact misleads every later session.

## 3. Write AGENTS.md

Start from [assets/AGENTS-TEMPLATE.md](assets/AGENTS-TEMPLATE.md) and follow its SETUP comments. Remove whole sections that do not apply.

When the project has an `AGENTS.md` already, edit it: keep its project rules, correct what is wrong, cut what the code shows. Show the user the list of removed lines. Move a log or documentation that is still worth reading to a file in `docs/` with its full text. A note that it is in the Git history is not enough, because nobody will find it there.

Write for everyone who clones the repository:

- Leave out what belongs to one machine or one day: the local site URL, versions to the patch level, counts of config objects or old findings. Say how to get the value instead.
- Leave out what comes from your user's personal instruction files. Other people do not have them.
- Check each "all", "every", "none" and "ignored by Git" with a command, such as `grep -rL` or `git check-ignore`, before you write it. When there is an exception, name it.
- Before you write that a test or command cannot run here, find the code that stops it and confirm that something calls that code.

For Claude Code, add a `CLAUDE.md` with the single line `@AGENTS.md` when the project has no `CLAUDE.md`. Newer versions read `AGENTS.md` directly, older ones do not. When there is a `CLAUDE.md`, move its shared rules to `AGENTS.md` and import that file.

## 4. Write docs/agents/site.md

Use the running site. Record only what you opened yourself:

- **Roles**: machine name, what the role does, how to log in as a test user of that role. Never write a password or a login link.
- **Key pages**: 5 to 10 paths, each with what a healthy page shows.
- **Test data**: which content is safe to edit, and how to get a fresh database.
- **Traps**: what misled you, for example an external service that does not answer locally, or a page that is slow on first load.

When the site does not run, say so, and leave this file out. An unchecked map is worse than none.

## 5. Prove it

1. Run every command in `AGENTS.md` once, also `ddev start` and the cache rebuild, and note the exit code. A command that you did not run does not stay in the file. When the site cannot run here, check instead that each command exists in `composer.json`, `vendor/bin` or `.ddev/commands`, and say in the report that none of them was run. Correct or delete each one that fails. For a test or lint command, old failures are fine; a missing tool or config is not.
2. Check for leftovers. This must print nothing:

   ```bash
   grep -nE 'SETUP|\[[A-Z_]{3,}\]|\| ddev dr\]' AGENTS.md
   ```

3. Check the size: `wc -l AGENTS.md` shows 120 or less.
4. Put back what the checks changed. Rebuild theme assets with the production command, and delete files you made in `/tmp` or the project. `git status --short` shows only your files and what was there before.
5. Read each line again and ask what an agent would do wrong without it. Delete the line when you have no answer.

## 6. Report

List each command from `AGENTS.md` with its exit code, which facts are unconfirmed, and what you removed. Then name the other Drupal skills that are installed and when to use them. Commit only when the user asks.

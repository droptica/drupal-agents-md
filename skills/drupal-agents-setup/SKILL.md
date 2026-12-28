---
name: drupal-agents-setup
description: Set up a Drupal project for AI coding agents. Goes through a fixed checklist, writes AGENTS.md and docs/agents/ from the real project, and proves the commands. Run once per project, and again after a major upgrade.
disable-model-invocation: true
license: MIT
---

# Set up a Drupal project for agents

A script finds and writes the facts, so they are the same on every run. You add what a script cannot know, and only after the user agrees.

| File | Written by | Holds |
|---|---|---|
| `docs/agents/project-facts.md` | the script | The checklist and every detail: bundles, fields, hooks, routes, templates |
| `AGENTS.md`, between the `drupal-facts` markers | the script | Stack, commands, where things are |
| `AGENTS.md`, the rest, under 120 lines in total | you | Project rules that the user accepted, and the Drupal rules of the template |
| `docs/agents/site.md` | you | Roles, key pages and traps of the running site |

Never edit what the script writes. When it is wrong, tell the user, and write the correct fact under "Project rules".

## 1. Run the checklist

From the project root. This only reads files:

```bash
ddev exec php .agents/skills/drupal-agents-setup/scripts/discover.php
```

Without DDEV use `php` on the host. When the skill is installed elsewhere, use that path.

When row 6 says "not in the code" and the site runs, export its config to a temporary directory and run the script again with it. This changes neither the site nor the project:

```bash
<cli> php:eval '$from = \Drupal::service("config.storage.export"); $to = new \Drupal\Core\Config\FileStorage("/tmp/agents-config"); $to->deleteAll(); foreach ($from->listAll() as $name) { $to->write($name, $from->read($name)); }'
ddev exec php .agents/skills/drupal-agents-setup/scripts/discover.php --config=/tmp/agents-config
```

`<cli>` is `ddev drush` with Drush 13 and `ddev dr` with Drush 15, which has no `--destination` option for `config:export`. Use the same `--config` in step 3. On a multisite follow [references/multisite.md](references/multisite.md) instead.

## 2. STOP: show the checklist, ask

Show the user the whole checklist table as the script printed it, every row, also "none" and "not known". Then ask in the same message, numbered, with your best guess for each, so that "yes" is a full answer:

1. Is a row wrong or missing?
2. What does the site do, and for whom?
3. Which roles matter for testing?
4. How does code reach production, and what runs on deploy?
5. Which mistakes do new developers make here?
6. What must an agent never do here?

Wait for the answer.

When nobody can answer, for example in `claude -p` or `codex exec`, go on without the answers. Put the questions in your report.

## 3. Write the facts

Run the same command with `--write` at the end. It creates `AGENTS.md` from [assets/AGENTS-TEMPLATE.md](assets/AGENTS-TEMPLATE.md), or puts its block into the `AGENTS.md` that is already there.

Then edit the text outside the markers. In a new file follow the SETUP comments. In an old file delete the lines that the block repeats, correct what is wrong and keep the project rules of the people. Move documentation worth reading to a file in `docs/` with its full text.

For Claude Code, add a `CLAUDE.md` with the single line `@AGENTS.md` when there is none. When there is one, move its shared rules to `AGENTS.md` and import that file.

## 4. STOP: propose additions, let the user choose

Go through the "Review list" that the script printed, in its order, and read each item. Also read the README and the agent files that the script lists. For each item write one of two things:

- a proposal: one line for "Project rules", with the file that proves it. It must name a mistake that an agent would make without it
- "nothing"

Show the result as one numbered list, then the items with "nothing", so that the user sees that none was skipped. Example: `3. Prices come from the ERP at night, never edit field_price by hand (shop_prices/src/Importer.php)`. The user answers with numbers. Add only those.

When nobody can answer, add none. Put the numbered list in your report, so that the user can choose later.

A line in `AGENTS.md` is for everyone who clones the project. Leave out what belongs to one machine or one day, and rules from your user's personal instruction files. Check each "all", "every" and "none" with a command.

## 5. Write docs/agents/site.md

Use the running site. Record only what you opened yourself: roles and how to log in as each, 5 to 10 key pages with what a healthy page shows, test data that is safe to edit, and what misled you. Never write a password or a login link. When the site does not run, say so and leave this file out.

## 6. Prove it

1. Run the commands in `AGENTS.md` once and note the exit codes. Do not run a command that replaces a database or files, writes config or updates packages, such as `config:export`, `updatedb`, `composer install` or a project command that imports data. Read those or run them with `--help`, and say so in the report. When a command fails here, write the reason under "Project rules". When no site runs, check that each command exists.
2. `grep -nE 'SETUP|\[[A-Z_]{3,}\]|\| ddev dr\]' AGENTS.md` prints nothing.
3. `wc -l AGENTS.md` shows 120 or less.
4. The script with `--check` instead of `--write` says "The facts match the project".
5. Put back what the checks changed. `git status --short` shows only your files and what was there before.

## 7. Report

List the files, each command with its exit code or "not run", the open questions, the proposals that were not added, and the lines you removed. Tell the user that `--check` finds outdated facts later, also in CI. Commit only when the user asks.

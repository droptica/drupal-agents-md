# AGENTS.md

This repository ships agent skills and an `AGENTS.md` template for Drupal projects. Users copy `skills/` into their own project, so every line there costs tokens for people we do not know.

## Rules

- Add a line only when it changes what an agent does. Good reason: an agent made this mistake on a real project. Bad reason: it is good practice.
- `AGENTS.md` content is for every session. A procedure is a skill. Detail that only some tasks need is a file in `references/`.
- Run each Drupal command on a real site before you add it, on Drupal 11 with Drush 13 and on Drupal 12 with Drush 15. Take API facts from the core source, not from memory. Update the date and versions at the top of `drupal-facts.md`.
- A skill works when it is the only one installed. When it names another skill, it also says what to do without it.
- Write `<cli>` for the site CLI. Short sentences, simple English, no em dashes.
- `skills/drupal-agents-setup/assets/AGENTS-TEMPLATE.md` is the source. Copy it to the root after an edit, because people download the root file by its URL.

## Check

```bash
python3 tests/check.py      # structure, sizes, links, and discover.php on two fixture projects
```

It needs Python 3 and PHP.

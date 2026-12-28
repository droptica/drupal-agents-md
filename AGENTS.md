# AGENTS.md

This repository does one thing: it creates an `AGENTS.md` for a Drupal project. It ships one setup skill and the template that the skill fills in. Skills for daily Drupal work are out of scope.

## Rules

- Add a line only when it changes what an agent does. Good reason: an agent made this mistake on a real project. Bad reason: it is good practice.
- The template holds what an agent needs in every session. A step of the setup goes in `SKILL.md`. Detail that only some projects need, such as multisite, is a file in `references/`.
- Run each Drupal command on a real site before you add it, on Drupal 11 with Drush 13 and on Drupal 12 with Drush 15. Take API facts from the core source, not from memory. Update the versions in `references/multisite.md`.
- Write `<cli>` for the site CLI. Short sentences, simple English, no em dashes.
- `skills/drupal-agents-setup/assets/AGENTS-TEMPLATE.md` is the source. Copy it to the root after an edit, because people download the root file by its URL.

## Check

```bash
python3 tests/check.py      # structure, sizes, links, and discover.php on two fixture projects
```

It needs Python 3 and PHP.

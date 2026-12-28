---
name: drupal-change
description: Build a feature or make a change on a Drupal site, in config, a custom module or a theme, from the request to a verified diff. Use when the user asks to add, change or build something on a Drupal project. For something broken use drupal-debug.
license: MIT
---

# Change a Drupal site

Work in thin slices. Each slice goes from the data to the page and ends in a check on the running site.

`<cli>` is the site CLI from `AGENTS.md`: `ddev drush` with Drush 13, `ddev dr` with Drush 15.

On a multisite it includes the site, as `AGENTS.md` shows: `ddev drush --uri=SITE`. Ask or say which sites the change is for. Shared code runs on every site that has the module on.

## 1. Pin the goal

Write one sentence: who can do what after this change. Add how you will see it on the site. When the request allows two readings that lead to different work, ask. Otherwise state your reading and continue.

Run `<cli> config:status` and `git status`. Note what was already different, so that it does not end up in your diff.

## 2. Find the right layer

Look at how the project already solves something similar. Follow that pattern unless it is the problem.

Take the first layer that fully covers the goal:

1. **Configuration**: fields, view modes, Views, workflows, permissions.
2. **A contrib module already in `composer.json`**. Read its code or `*.api.php` for an option or a hook.
3. **A new contrib module**. Check on drupal.org for a stable release for this core version, security coverage and recent commits. Ask before you add it.
4. **Custom code**, in the custom module that owns this responsibility. A new module needs a responsibility of its own.

Say which layer you chose and why the earlier ones do not cover the goal.

## 3. Build one slice at a time

Before PHP, Twig or YAML that uses a core API, read [references/drupal-facts.md](references/drupal-facts.md). It lists where model memory is usually wrong for Drupal 11 and 12. Confirm each API you call in the installed code:

```bash
grep -rn "function methodName" web/core/lib web/core/modules web/modules/contrib/NAME
```

For behaviour with logic, permissions or data changes, write a failing test first. [references/testing.md](references/testing.md) says which type and how to run it. Skip the test for pure config, CSS or copy, and say so.

Then write the smallest code that passes. Rebuild the cache, and look at the result on the site before the next slice.

Settle these in every slice they touch:

- **Access**: who must not see or do this? Check as that user too.
- **Cache**: which data change must refresh this output? Each needs a tag. Which visitors see a different version? Each needs a context.
- **Existing data**: what happens to content and config that is already on production? That needs an update or deploy hook.
- **Language**: on a multilingual site, load the translation and pass text through `t()`.

## 4. Export the config

When config changed, follow the `drupal-config` skill. Without it: `<cli> config:export -y`, then read `git diff` on the config directory and keep only your changes.

## 5. Verify and report

Follow the `drupal-verify` skill. Without it: use the feature on the running site as the role it is for, then as a role that must not have it, and read the log.

Read your own diff once as a reviewer. Remove debug code, unused code and changes outside the goal.

Report the goal, the layer, what you ran and what it showed, the steps a deploy needs, and what you did not check.

---
name: drupal-debug
description: Find the cause of a bug on a Drupal site and prove the fix. Use when something is broken, slow, stale, throws an error, shows a white page, or behaves differently between environments, users or requests.
license: MIT
---

# Debug a Drupal site

The skill is one thing: get a command that goes red on this bug. With it the cause is easy to find. Without it you are guessing.

`<cli>` is the site CLI from `AGENTS.md`: `ddev drush` with Drush 13, `ddev dr` with Drush 15.

On a multisite it includes the site, as `AGENTS.md` shows: `ddev drush --uri=SITE`. Find out first which site has the bug, and whether the same request works on another one.

## 1. Read the evidence that exists

```bash
<cli> watchdog:show --count=30 --severity-min=Warning --full
ddev logs -s web --tail=50
<cli> config:status
<cli> updatedb:status
git log --oneline -15
```

- `watchdog:show` needs the `dblog` module.
- Drift in `config:status` or a pending update is often the whole answer after a pull or a deploy.
- Never paste keys, passwords or personal data from logs into your report.

## 2. Build the red command

Choose the cheapest one that shows the exact symptom the user described:

| Symptom | Red command |
|---|---|
| Wrong result from a service, hook, query or access check | Kernel test, or `<cli> php:script file.php` with an assertion |
| Wrong or missing output on a page | `curl -s URL \| grep -c "text"` for anonymous, a browser script for a logged-in role |
| Fails only for one role | The same request as that role and as an administrator |
| Stale content | Load the page twice, change the data, load it again |
| Import, cron or queue | `<cli> queue:run NAME`, or a call to the hook on one item |
| Slow page | `curl -s -o /dev/null -w '%{time_total}\n' URL`, several runs, cold and warm |

Run it and see it fail. It must fail for the reported reason, not for a setup error. A command that prints "no errors" while the bug is visible is not red.

When you cannot get one, stop and say what you tried. Ask for the missing piece: a database copy without personal data, exact steps, the role, or the URL. Do not ship a fix for a bug you never saw.

## 3. Make it small

Remove one thing at a time while the command stays red: other modules, fields, parameters, items. What is left names the area.

## 4. Rank the causes

Write three to five causes, each with a prediction: "if this is the cause, then X makes it disappear". Test the one that rules out the most. Change one thing per run.

Questions that split Drupal bugs quickly:

- **Cache or logic?** Rebuild the cache, then trigger the bug again. When the bug goes away and comes back later, look for a missing cache tag or context. The rebuild is a test, not a fix.
- **Config or code?** Compare the active config with the exported file: `<cli> config:get NAME`.
- **Which code runs?** Hook order, a contrib patch or a second implementation can win. Search for every implementation, in contrib too.
- **Which user?** Page cache only serves anonymous visitors. Access bugs hide behind user 1 and administrators.
- **Which environment?** Compare `settings*.php` overrides, config splits, PHP version and enabled modules.
- **Which template?** Turn on Twig debug and read the suggestions in the HTML comments.
- **When did it start?** `git bisect` with the red command, or compare `composer.lock` between the good and the bad state.

For state you cannot see, use Xdebug (`ddev xdebug on`, and `off` after) or a log line with a unique prefix such as `[DBG-41]`. Then one `grep` finds every line to remove.

## 5. Fix the cause

Fix the first place where the state goes wrong, not the place where it shows. An `if (!empty())` around the symptom is a fix only when the empty state is legitimate.

- Turn the red command into a regression test when a test can reach the bug. See `drupal-change/references/testing.md` when that skill is installed.
- When data is already damaged on production, the fix also needs an update or deploy hook that repairs it.
- When two fixes with the same assumption failed, test the assumption itself.
- For a bug in contrib or core, search its issue queue first. Apply an existing fix as a Composer patch with the issue number.

## 6. Prove it and clean up

1. The red command is green, with caches on and after `<cli> cache:rebuild`.
2. The original steps from the report work, not only the small version.
3. No debug lines, temporary modules or changed settings are left. Xdebug is off.

Report the cause in one sentence, the evidence for it, the fix, and the red and green output. Add the trap to `docs/agents/site.md` when it can catch the next person.

---
name: drupal-verify
description: Prove that a change works on the running Drupal site, in the browser and as the right role, with evidence. Use before you call Drupal work done, and when the user asks to check, test or show something on the site.
license: MIT
---

# Verify on the running site

Passing tests and clean code are not proof that the site works. Use the feature the way its user does.

`<cli>` is the site CLI from `AGENTS.md`: `ddev drush` with Drush 13, `ddev dr` with Drush 15.

On a multisite it includes the site, as `AGENTS.md` shows: `ddev drush --uri=SITE`. Verify on each site that the change touches, or name the sites you did not check.

Read `docs/agents/site.md` when it exists. It lists roles, key pages and traps.

## 1. Check that the site can be judged

```bash
ddev describe
<cli> updatedb:status
<cli> config:status
<cli> cache:rebuild
```

Fix or explain a pending update and unexpected config drift first. A test on a half-updated site proves nothing. Work on a local or test copy, never on production.

Note the time, so that you can find new log entries later.

## 2. Use it as the person it is for

Name the role and the path before you start. Then do the real steps: open the form, fill it in, save, look at the page.

- Log in as that role: `<cli> user:login --name=USERNAME`. With `ddev dr` add `--url=SITE_URL`, or the link points to `localhost`. The link is a secret, so keep it out of the report.
- Use the browser tool you have, or the project's Playwright or Cypress setup.
- Without a browser, `curl` covers anonymous pages, status codes and headers. Say that you did not see the page.
- A direct call to a service, or an entity you saved with `php:eval`, does not prove the form works.

## 3. Try the cases where Drupal breaks

Take the ones this change touches:

- **A role without access**, and an anonymous visitor. Open the URL directly; a hidden link is not access control. Do not use user 1 for this.
- **Warm cache**: load the page twice, edit the content, load it again. Do this as anonymous too, because that page comes from another cache.
- **Existing content**: a node made before the change, with the new field empty.
- **Empty, long and special input**: no results, a very long title, `<b>` and quotes in a title.
- **Second language**, when the site has one.
- **Narrow screen and keyboard**, for anything visible.
- **The next deploy**: import the exported config into the site again. `<cli> config:import -y` must end without changes or errors.

## 4. Read what the site says about it

```bash
<cli> watchdog:show --count=20
```

A page that looks right and logs a PHP warning is not finished. Look at the browser console too.

## 5. Report the evidence

For each thing you checked: role, path, what you did, what you saw. Add a screenshot for a visible change, before and after when you have both.

Say plainly what failed and what you did not check. "Probably works" is not a result. Undo test content and test users that you created.

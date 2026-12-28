---
name: drupal-review
description: Review a Drupal diff, branch or pull request for bugs, security, cache and deploy problems, and for a match with the request. Reports findings and changes nothing. Use when the user asks for a review, or before you open or merge a pull request.
license: MIT
---

# Review a Drupal change

Answer two questions separately. Good code can solve the wrong problem, and the right solution can break the site.

- **Request**: does the change do what was asked, all of it, and nothing else?
- **Quality**: is it safe and correct on this site?

## 1. Fix the scope

```bash
git fetch
git diff --merge-base origin/BASE --stat
```

Use the base branch from `AGENTS.md`. For a pull request, use its base. Find the request: the issue in the branch name or commits, the pull request text, or the user's message. When there is none, say so and review quality only.

Read the changed files in full, not only the hunks. Then read who calls them.

## 2. Run the tools

Run the PHPCS, PHPStan and PHPUnit commands from `AGENTS.md` on the changed files. Do not spend words on what a tool already reports. A tool that did not run goes in the report as not checked.

## 3. Look for what tools miss

**Security**
- Each route has a requirement that fits its data. `_access: 'TRUE'` needs a reason.
- `accessCheck(FALSE)` needs a reason. Results shown to a user need the check.
- User text reaches HTML through Twig or a render array. `|raw`, `Markup::create()` and `#markup` with user data are suspects.
- SQL uses placeholders. A link that changes data has a CSRF token or a confirm form.
- No secret in code or in exported config.

**Correctness**
- Render arrays have the cache tags and contexts of their data. Ask: which edit must change this output, and does it?
- Loads are inside no loop that can grow. Use `loadMultiple()`.
- Code handles an empty field, a deleted reference, a missing translation.
- The code runs on each core version in `core_version_requirement`.

**Deploy**
- Config in the diff belongs to the change. Look at `core.extension.yml`, deleted files and changed `uuid` values.
- New config has a schema. A changed schema or default has an update hook for existing sites.
- An update hook works on large tables and can run again after it stopped halfway.
- On a multisite: shared code does not depend on a module that some site has off, and config that several sites need is in the directory of each one.
- The change works in the time between the code deploy and the config import.

**Fit**
- Core, an installed contrib module or existing project code does not already do this.
- A test fails when the new behaviour breaks.

## 4. Prove each finding

Try to show it: a failing request, a test, a query, or the exact input that breaks it. When you cannot, mark it "not proven" and say what would settle it. Drop findings that rest only on taste.

## 5. Report

Start with the verdict: ready, or not ready and why. Then one list per question, the worst finding first:

`path:line`, what goes wrong and for whom, the proof, the smallest fix.

End with what you did not check. An empty list is a valid result; do not fill it with praise or guesses.

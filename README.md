# Drupal AGENTS.md

**Make AI coding agents useful on your Drupal project.**

This repository sets up a Drupal project for agents in two parts:

1. **A short `AGENTS.md`, written from your project.** A setup skill reads your code and config, asks you only what it cannot find, and runs every command before it keeps it.
2. **Six workflow skills.** They tell the agent how to change, debug, verify, configure, update and review a Drupal site. An agent loads a skill only when the task needs it.

Works with Claude Code, Codex, Cursor and other tools that read [AGENTS.md](https://agents.md) and [Agent Skills](https://agentskills.io). Written for Drupal 11 and 12 on DDEV with Drush, for one site or a multisite.

## Quick start

**1.** Install the skills in your project root. This needs Node.js:

```bash
npx skills add droptica/drupal-agents-md
```

Without Node.js, copy them:

```bash
git clone --depth 1 https://github.com/droptica/drupal-agents-md /tmp/drupal-agents-md
mkdir -p .agents/skills && cp -R /tmp/drupal-agents-md/skills/* .agents/skills/
# Claude Code reads .claude/skills:
mkdir -p .claude && ln -s ../.agents/skills .claude/skills
```

**2.** Start your agent in the project and run the setup:

| Tool | Type |
|---|---|
| Claude Code, Cursor | `/drupal-agents-setup` |
| Codex | `$drupal-agents-setup` |
| Any other | `Read .agents/skills/drupal-agents-setup/SKILL.md and follow it.` |

Codex runs commands in a sandbox that blocks Docker, so `ddev` needs your approval. In the interactive mode, approve the commands when it asks. `codex exec` cannot ask you, so allow them first in `~/.codex/rules/default.rules`, and only if you accept that they run outside the sandbox:

```python
prefix_rule(pattern = ["ddev", ["drush", "dr", "exec"]], decision = "allow")
```

A command with a redirect such as `> file` does not match a rule. See [Codex rules](https://learn.chatgpt.com/docs/agent-configuration/rules).

**3.** Answer its questions, read the two files it wrote, and commit them with the skills. Your whole team then works with the same setup.

See the result for a real project: [Open Intranet](examples/open-intranet/AGENTS.md).

## The skills

| Skill | Use it for | What it prevents |
|---|---|---|
| [drupal-agents-setup](skills/drupal-agents-setup/SKILL.md) | Writing `AGENTS.md`. You start it by name | Commands that do not exist, long generic files |
| [drupal-change](skills/drupal-change/SKILL.md) | A new feature or a change | Custom code where config or contrib is enough, outdated APIs |
| [drupal-debug](skills/drupal-debug/SKILL.md) | Something broken, stale or slow | Fixes by guess, `cache:rebuild` as a solution |
| [drupal-verify](skills/drupal-verify/SKILL.md) | Proof on the running site | "Done" without a look at the page, tests only as user 1 |
| [drupal-config](skills/drupal-config/SKILL.md) | Config export, import, split, drift | Lost config and deleted fields |
| [drupal-update](skills/drupal-update/SKILL.md) | Core and contrib updates, Drupal 11 to 12 | Dropped patches, config changes that nobody exported |
| [drupal-review](skills/drupal-review/SKILL.md) | Review of a diff or pull request | Missing access checks, cache tags and update hooks |

Install only some of them with `npx skills add droptica/drupal-agents-md --skill drupal-debug`.

## Why a short file and skills

The first version of this project was one template of 1,058 lines. An agent read all of it in every session, also to fix a typo.

- Current guidance asks for less. Claude Code recommends [under 200 lines](https://code.claude.com/docs/en/memory) per file and says to move procedures to skills.
- Research points the same way. [A study of context files](https://arxiv.org/abs/2602.11988) found about 20% higher cost and no significant gain from generated files. Its authors recommend only what the repository does not already say.
- Models know general Drupal. They do not know your project, and they are often wrong about Drupal 12 and Drush 15. So the content is about those two things.

You can still use the template by hand: [AGENTS-TEMPLATE.md](AGENTS-TEMPLATE.md). The old template stays in the history at [`99a997b`](https://github.com/droptica/drupal-agents-md/blob/99a997b/AGENTS-TEMPLATE.md).

## Upgrade from the old template

Install the skills and run the setup. It keeps the project rules in your `AGENTS.md`, corrects the commands and shows you the lines it removes.

Update the skills later with `npx skills update`. Your `AGENTS.md` and `docs/agents/` are yours; an update does not touch them.

## Works well with

This project covers your site and the way of working. These cover other needs:

- [hussainweb/drupal-skills](https://github.com/hussainweb/drupal-skills): a reference library for Drupal 11 and 12 APIs
- [drupal/ai_best_practices](https://www.drupal.org/project/ai_best_practices): shared guidance of the Drupal community, installed with Composer
- [mglaman/mstack](https://github.com/mglaman/mstack): contribution to drupal.org, issue forks and releases
- [mattpocock/skills](https://github.com/mattpocock/skills): planning, specifications and tickets for any stack

Install few skills. Each description takes space in every session, and two skills for one task compete.

## Contributing

Issues and pull requests are welcome. The most useful report is a real mistake: what you asked, what the agent did, and what it should have done.

[AGENTS.md](AGENTS.md) holds the rules for changes. Run the checks before a pull request:

```bash
python3 tests/check.py
```

## Credits

The debugging loop, the project setup step and the rules for short agent documents build on ideas from [mattpocock/skills](https://github.com/mattpocock/skills). The proof on the real product and the project map build on [pstack](https://github.com/cursor/plugins/tree/main/pstack) by Lauren Tan. Both are MIT licensed. The text here is written for Drupal.

## License

MIT, see [LICENSE](LICENSE).

---

Built by [Droptica](https://www.droptica.com), the team behind [Open Intranet](https://www.drupal.org/project/openintranet) and [DRUSCAN](https://github.com/droptica/druscan).

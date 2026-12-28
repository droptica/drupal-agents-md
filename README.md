# Drupal AGENTS.md

**Create an `AGENTS.md` for your Drupal project.**

[AGENTS.md](https://agents.md) is the file an AI coding agent reads before it works on your code. This repository does one thing: it writes that file for a Drupal project, from the project itself.

You run one setup skill. It reads your code and config, asks you only what it cannot find, and runs every command before it keeps it. You get:

- `AGENTS.md`, under 120 lines: stack, commands, where things are, project rules, and what an agent must ask about first.
- `docs/agents/site.md`: roles, key pages, test data and known traps of the running site.

Works with Claude Code, Codex, Cursor and other tools that read `AGENTS.md` and [Agent Skills](https://agentskills.io). Written for Drupal 11 and 12 on DDEV with Drush, for one site or a multisite.

## Quick start

**1.** Install the setup skill in your project root. This needs Node.js:

```bash
npx skills add droptica/drupal-agents-md
```

Without Node.js, copy it:

```bash
git clone --depth 1 https://github.com/droptica/drupal-agents-md /tmp/drupal-agents-md
mkdir -p .agents/skills .claude/skills
cp -R /tmp/drupal-agents-md/skills/drupal-agents-setup .agents/skills/
# Claude Code reads .claude/skills:
ln -s ../../.agents/skills/drupal-agents-setup .claude/skills/drupal-agents-setup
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

**3.** Answer its questions, read the two files it wrote, and commit them. Your whole team then works with the same rules. You can delete the skill after that, or keep it to run the setup again after a major upgrade.

See both files for a real project, Open Intranet: [AGENTS.md](examples/open-intranet/AGENTS.md) and [docs/agents/site.md](examples/open-intranet/docs/agents/site.md).

## Why a short file

The first version of this project was one template of 1,058 lines. An agent read all of it in every session, also to fix a typo.

Claude Code recommends [under 200 lines](https://code.claude.com/docs/en/memory) per file. Research is critical of such files in general: [a study of context files](https://arxiv.org/abs/2602.11988) found that they raise the cost by more than 20% and in general do not help the agent solve more tasks. Overviews of the repository did not help. The authors see a use for them where a project works in its own, non-standard way.

This tool writes a file too, so it follows that result:

- **Rules from people.** The setup asks you for what the code does not show: how you deploy, what breaks often, what an agent must never do.
- **Commands that ran.** Each command was run in your project first. Agents often get them wrong for Drupal 12 and Drush 15. When the site cannot run, the report says so.
- **No overview.** What an agent sees with one look at the code or config stays out.

We have not measured yet how much such a file helps on Drupal tasks. Read it before you commit it, and delete each line you would not miss.

You can still use the template by hand: [AGENTS-TEMPLATE.md](AGENTS-TEMPLATE.md). The old template stays in the history at [`99a997b`](https://github.com/droptica/drupal-agents-md/blob/99a997b/AGENTS-TEMPLATE.md).

## Upgrade from the old template

Install the skill and run the setup. It keeps the project rules in your `AGENTS.md`, corrects the commands and shows you the lines it removes.

## Works well with

This project only describes your site to the agent. For skills that teach an agent Drupal or a way of working, see:

- [hussainweb/drupal-skills](https://github.com/hussainweb/drupal-skills): a reference library for Drupal 11 and 12 APIs
- [drupal/ai_best_practices](https://www.drupal.org/project/ai_best_practices): shared guidance of the Drupal community, installed with Composer
- [mglaman/mstack](https://github.com/mglaman/mstack): contribution to drupal.org, issue forks and releases
- [mattpocock/skills](https://github.com/mattpocock/skills): planning, specifications and tickets for any stack

## Contributing

Issues and pull requests are welcome. The most useful report is a real mistake: what you asked, what the agent did, and what it should have done.

[AGENTS.md](AGENTS.md) holds the rules for changes. Run the checks before a pull request:

```bash
python3 tests/check.py
```

## Credits

The project setup step and the rules for short agent documents build on ideas from [mattpocock/skills](https://github.com/mattpocock/skills). The map of the running site builds on [pstack](https://github.com/cursor/plugins/tree/main/pstack) by Lauren Tan. Both are MIT licensed. The text here is written for Drupal.

## License

MIT, see [LICENSE](LICENSE).

---

Built by [Droptica](https://www.droptica.com), the team behind [Open Intranet](https://www.drupal.org/project/openintranet) and [DRUSCAN](https://github.com/droptica/druscan).

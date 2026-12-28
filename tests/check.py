#!/usr/bin/env python3
"""Checks the setup skill, the template and discover.php. Exit code 1 on a problem."""

import pathlib
import re
import shutil
import subprocess
import sys
import tempfile

ROOT = pathlib.Path(__file__).resolve().parent.parent
SETUP = ROOT / "skills/drupal-agents-setup"
problems = []


def check(ok, message):
    if not ok:
        problems.append(message)


def lines(path):
    return len(path.read_text(encoding="utf-8").splitlines())


skills = sorted((ROOT / "skills").iterdir())
check([skill.name for skill in skills] == ["drupal-agents-setup"],
      "skills/ holds more than the setup skill. Other skills are out of scope, see AGENTS.md")
readme = (ROOT / "README.md").read_text(encoding="utf-8")
for skill in skills:
    file = skill / "SKILL.md"
    if not file.is_file():
        problems.append(f"{skill.name}: no SKILL.md")
        continue
    text = file.read_text(encoding="utf-8")
    match = re.match(r"---\n(.*?)\n---\n", text, re.S)
    check(match, f"{skill.name}: no frontmatter")
    if not match:
        continue
    fields = dict(re.findall(r"^([a-z-]+): (.+)$", match.group(1), re.M))
    description = fields.get("description", "")
    check(fields.get("name") == skill.name, f"{skill.name}: name differs from the directory")
    check(0 < len(description) <= 400, f"{skill.name}: description has {len(description)} characters, limit 400")
    check(": " not in description, f"{skill.name}: ': ' in the description breaks YAML")
    check(lines(file) <= 120, f"{skill.name}: SKILL.md has {lines(file)} lines, limit 120")
    check(f"skills/{skill.name}/SKILL.md" in readme, f"{skill.name}: missing in README.md")
    if "<cli>" in text:
        check("`ddev dr`" in text, f"{skill.name}: uses <cli> and does not explain it")

template = SETUP / "assets/AGENTS-TEMPLATE.md"
check(template.read_bytes() == (ROOT / "AGENTS-TEMPLATE.md").read_bytes(),
      "AGENTS-TEMPLATE.md in the root differs from the one in drupal-agents-setup/assets")
check(lines(template) <= 120, "AGENTS-TEMPLATE.md is longer than 120 lines")

for file in ROOT.rglob("*.md"):
    if ".git" in file.parts:
        continue
    text = file.read_text(encoding="utf-8")
    name = file.relative_to(ROOT)
    # The generated facts quote descriptions from the project.
    check("\u2014" not in text or name.name == "project-facts.md", f"{name}: em dash")
    check(text.count("```") % 2 == 0, f"{name}: a code block is not closed")
    for target in re.findall(r"\]\((?!https?:|#)([^)#]+)", text):
        check((file.parent / target).exists(), f"{name}: broken link {target}")

result = subprocess.run(
    ["php", str(SETUP / "scripts/discover.php"), str(ROOT / "tests/fixture")],
    capture_output=True, text=True)
check(result.returncode == 0, f"discover.php failed: {result.stderr}")
check("Warning" not in result.stdout + result.stderr, "discover.php prints PHP warnings")
for fact in (ROOT / "tests/fixture-expected.txt").read_text(encoding="utf-8").splitlines():
    check(fact in result.stdout.splitlines(), f"discover.php does not print: {fact}")
check("s3cret" not in result.stdout, "discover.php prints a secret from settings.php")

with tempfile.TemporaryDirectory() as copy:
    shutil.copytree(ROOT / "tests/fixture", copy, dirs_exist_ok=True)
    subprocess.run(["git", "init", "-q", copy], check=True)
    (pathlib.Path(copy) / ".gitignore").write_text("/docroot/themes/\n", encoding="utf-8")
    output = subprocess.run(
        ["php", str(SETUP / "scripts/discover.php"), copy], capture_output=True, text=True).stdout
    for path, note in (("docroot/modules/custom/shop_prices", "NOT TRACKED BY GIT"),
                       ("docroot/themes/custom/shop", "IGNORED BY GIT")):
        check(any(line.startswith(f"- {path}:") and note in line for line in output.splitlines()),
              f"discover.php does not say that {path} is {note}")
with tempfile.TemporaryDirectory() as copy:
    # Drupal runs a copy of the theme that is not in Git. The source is elsewhere.
    shutil.copytree(ROOT / "tests/fixture", copy, dirs_exist_ok=True)
    shutil.copytree(ROOT / "tests/fixture/docroot/themes/custom/shop", pathlib.Path(copy) / "starter-theme/shop")
    subprocess.run(["git", "init", "-q", copy], check=True)
    subprocess.run(["git", "-C", copy, "add", "starter-theme"], check=True)
    subprocess.run(["php", str(SETUP / "scripts/discover.php"), "--write", copy], capture_output=True)
    text = (pathlib.Path(copy) / "AGENTS.md").read_text(encoding="utf-8")
    check("`docroot/themes/custom/shop/` (not in Git, a copy that Drupal runs. Edit the source in `starter-theme/shop/`)" in text,
          "AGENTS.md does not point to the source of a copy that is not in Git")
    check("composer.lock is not in Git" in text and "12.0.1" not in text,
          "AGENTS.md holds a version from a composer.lock that is not in Git")
check("base_field_override" not in result.stdout and "- config/sync:" not in result.stdout,
      "discover.php lists a config file as custom code")

multisite = subprocess.run(
    ["php", str(SETUP / "scripts/discover.php"), str(ROOT / "tests/fixture-multisite")],
    capture_output=True, text=True)
check(multisite.returncode == 0 and "Warning" not in multisite.stdout + multisite.stderr,
      f"discover.php failed on the multisite: {multisite.stderr}")
for fact in (ROOT / "tests/fixture-multisite-expected.txt").read_text(encoding="utf-8").splitlines():
    check(fact in multisite.stdout.splitlines(), f"discover.php does not print for the multisite: {fact}")

rows = re.findall(r"^\| (\d+) \| ([^|]+) \|", result.stdout, re.M)
listed = re.findall(r"^(\d+)\. (.+)$", readme, re.M)
check(len(rows) > 30 and rows == [(number, label) for number, label in listed],
      "the checklist in README.md differs from the one that discover.php prints")
check(re.findall(r"^\| (\d+) \| ([^|]+) \|", multisite.stdout, re.M) == rows,
      "the checklist has other rows on the multisite")


def discover(project, *options):
    return subprocess.run(["php", str(SETUP / "scripts/discover.php"), *options, str(project)],
                          capture_output=True, text=True)


# The same project must give the same files, also when the files were created in
# another order, which changes the order in which PHP lists a directory.
for name in ("fixture", "fixture-multisite"):
    written = []
    for reverse in (False, True):
        with tempfile.TemporaryDirectory() as copy:
            source = ROOT / "tests" / name
            for file in sorted(source.rglob("*"), reverse=reverse):
                if file.is_file():
                    target = pathlib.Path(copy) / file.relative_to(source)
                    target.parent.mkdir(parents=True, exist_ok=True)
                    shutil.copy(file, target)
            agents = pathlib.Path(copy) / "AGENTS.md"
            facts = pathlib.Path(copy) / "docs/agents/project-facts.md"
            check(discover(copy, "--check").returncode == 1, f"{name}: --check passes without the files")
            check(discover(copy, "--write").returncode == 0, f"{name}: --write failed")
            written.append((agents.read_text(encoding="utf-8"), facts.read_text(encoding="utf-8")))
            check(discover(copy, "--check").returncode == 0, f"{name}: --check fails after --write")
            check("s3cret" not in "".join(written[-1]), f"{name}: --write writes a secret")

            agents.write_text(agents.read_text(encoding="utf-8") + "\n- A rule of the team\n", encoding="utf-8")
            next(pathlib.Path(copy).rglob("node.type.page.yml")).with_name("node.type.news.yml").touch()
            check(discover(copy, "--check").returncode == 1, f"{name}: --check misses a new content type")
            discover(copy, "--write")
            text = agents.read_text(encoding="utf-8")
            check("- A rule of the team" in text and "news" in text and text.count("drupal-facts:start") == 1,
                  f"{name}: --write loses a rule, or does not update the block")
            agents.write_text("# AGENTS.md\n\n## Rules\n\n- An old rule\n", encoding="utf-8")
            discover(copy, "--write")
            check(agents.read_text(encoding="utf-8").endswith("<!-- drupal-facts:end -->\n\n## Rules\n\n- An old rule\n"),
                  f"{name}: --write changes an AGENTS.md that has no block yet")
            agents.write_text("<!-- drupal-facts:start -->\n- A rule\n", encoding="utf-8")
            check(discover(copy, "--write").returncode == 2 and "- A rule" in agents.read_text(encoding="utf-8"),
                  f"{name}: --write accepts a block without an end")
    check(written[0] == written[1], f"{name}: two runs on the same project give different files")

for problem in problems:
    print(f"FAIL  {problem}")
print(f"{len(problems)} problems")
sys.exit(1 if problems else 0)

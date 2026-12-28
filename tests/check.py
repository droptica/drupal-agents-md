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
    check("\u2014" not in text, f"{name}: em dash")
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
check("base_field_override" not in result.stdout and "- config/sync:" not in result.stdout,
      "discover.php lists a config file as custom code")

multisite = subprocess.run(
    ["php", str(SETUP / "scripts/discover.php"), str(ROOT / "tests/fixture-multisite")],
    capture_output=True, text=True)
check(multisite.returncode == 0 and "Warning" not in multisite.stdout + multisite.stderr,
      f"discover.php failed on the multisite: {multisite.stderr}")
for fact in (ROOT / "tests/fixture-multisite-expected.txt").read_text(encoding="utf-8").splitlines():
    check(fact in multisite.stdout.splitlines(), f"discover.php does not print for the multisite: {fact}")

for problem in problems:
    print(f"FAIL  {problem}")
print(f"{len(problems)} problems")
sys.exit(1 if problems else 0)

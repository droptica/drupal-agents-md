<?php

/**
 * @file
 * Prints the facts about a Drupal project that an AGENTS.md needs.
 *
 * Read-only. Needs no database and no running site.
 *
 *   ddev exec php .agents/skills/drupal-agents-setup/scripts/discover.php
 *   php .agents/skills/drupal-agents-setup/scripts/discover.php [project-root]
 *
 * From settings*.php it reads only the config sync path. It prints no other
 * value from those files, so the output holds no credentials.
 */

$root = isset($argv[1]) ? realpath($argv[1]) : getcwd();
while ($root && !is_file("$root/composer.json") && dirname($root) !== $root) {
  $root = dirname($root);
}
if (!$root || !is_file("$root/composer.json")) {
  fwrite(STDERR, "No composer.json here or in a parent directory. Run this from the project.\n");
  exit(1);
}
chdir($root);

function read_json(string $file): array {
  $data = is_file($file) ? json_decode((string) file_get_contents($file), TRUE) : NULL;
  return is_array($data) ? $data : [];
}

/**
 * Reads one top-level scalar from a YAML file without a YAML parser.
 */
function yaml_value(string $file, string $key): string {
  if (!is_file($file)) {
    return '';
  }
  $pattern = '/^' . preg_quote($key, '/') . ':[ \t]*(.*?)[ \t]*$/m';
  if (!preg_match($pattern, (string) file_get_contents($file), $match)) {
    return '';
  }
  $value = $match[1];
  if (preg_match('/^([\'"])(.*?)\1/', $value, $quoted)) {
    return $quoted[2];
  }
  return trim((string) preg_replace('/\s+#.*$/', '', $value));
}

function section(string $title): void {
  echo "\n## $title\n";
}

function fact(string $label, $value): void {
  if (is_array($value)) {
    $value = implode(', ', $value);
  }
  echo "- $label: " . ($value === '' ? 'none' : $value) . "\n";
}

/**
 * Lists the variable part of config names, such as bundles.
 */
function config_ids(string $dir, string $prefix): array {
  $ids = [];
  foreach (glob("$dir/$prefix*.yml") ?: [] as $file) {
    $ids[] = substr(basename($file, '.yml'), strlen($prefix));
  }
  return $ids;
}

function git(string $arguments): string {
  return trim((string) shell_exec("git -c safe.directory='*' $arguments 2>/dev/null"));
}

$composer = read_json('composer.json');
$locked = [];
$lock = read_json('composer.lock');
foreach (array_merge($lock['packages'] ?? [], $lock['packages-dev'] ?? []) as $package) {
  $locked[$package['name']] = ltrim($package['version'], 'v');
}
$required = ($composer['require'] ?? []) + ($composer['require-dev'] ?? []);

$web = rtrim($composer['extra']['drupal-scaffold']['locations']['web-root'] ?? '', '/');
$web = preg_replace('#^\./#', '', $web);
if ($web === '' || $web === '.') {
  $web = '.';
  foreach (['web', 'docroot', 'html', 'public'] as $candidate) {
    if (is_dir("$candidate/core") || is_dir("$candidate/sites")) {
      $web = $candidate;
      break;
    }
  }
}

echo "# Project facts\n";

section('Versions');
fact('Project', $composer['name'] ?? 'no name in composer.json');
fact('Drupal core', $locked['drupal/core'] ?? 'not locked, composer.json asks for ' . ($required['drupal/core-recommended'] ?? $required['drupal/core'] ?? 'nothing'));
$drush = $locked['drush/drush'] ?? '';
fact('Drush', $drush);
if ($drush === '') {
  $cli = 'vendor/bin/dr (core CLI only: no updatedb, no config commands)';
}
else {
  $cli = (int) $drush >= 14 ? 'vendor/bin/dr' : 'vendor/bin/drush';
}
if ($drush !== '' && is_file('.ddev/config.yaml')) {
  $cli = str_replace('vendor/bin/', 'ddev ', $cli);
}
fact('Site CLI', $cli);
fact('PHP in composer.json', $required['php'] ?? ($composer['config']['platform']['php'] ?? ''));
fact('Web root', $web);

section('Local environment');
if (is_file('.ddev/config.yaml')) {
  fact('DDEV project', yaml_value('.ddev/config.yaml', 'name') ?: basename($root));
  fact('DDEV type and PHP', yaml_value('.ddev/config.yaml', 'type') . ', PHP ' . (yaml_value('.ddev/config.yaml', 'php_version') ?: 'default'));
  $commands = [];
  foreach (glob('.ddev/commands/*/*') ?: [] as $file) {
    if (is_file($file) && !preg_match('/\.example$|README|^\./', basename($file)) && strpos((string) file_get_contents($file), '#ddev-generated') === FALSE) {
      preg_match('/^## Description:\s*(.+)$/m', (string) file_get_contents($file), $match);
      $commands[] = 'ddev ' . basename($file) . (isset($match[1]) ? ' (' . trim($match[1]) . ')' : '');
    }
  }
  fact('Project DDEV commands', $commands);
  $services = array_map(static function ($file) {
    return substr(basename($file, '.yaml'), strlen('docker-compose.'));
  }, glob('.ddev/docker-compose.*.yaml') ?: []);
  fact('Extra DDEV services', $services);
}
else {
  fact('DDEV', 'not used');
  fact('Other', array_values(array_filter(['.lando.yml', 'docker-compose.yml', 'compose.yaml', 'docker-compose.yaml'], 'is_file')));
}

section('Quality tools');
$tools = [
  'PHPCS' => ['squizlabs/php_codesniffer', ['phpcs.xml', 'phpcs.xml.dist', '.phpcs.xml', '.phpcs.xml.dist']],
  'PHPStan' => ['phpstan/phpstan', ['phpstan.neon', 'phpstan.neon.dist', 'phpstan.dist.neon']],
  'PHPUnit' => ['phpunit/phpunit', ['phpunit.xml', 'phpunit.xml.dist']],
  'Rector' => ['rector/rector', ['rector.php']],
  'GrumPHP' => ['phpro/grumphp', ['grumphp.yml', 'grumphp.yml.dist']],
  'Codeception' => ['codeception/codeception', ['codeception.yml', 'codeception.dist.yml']],
  'Behat' => ['behat/behat', ['behat.yml', 'behat.yml.dist']],
];
foreach ($tools as $name => [$package, $files]) {
  $found = array_values(array_filter($files, 'is_file'));
  if (isset($locked[$package]) || $found) {
    fact($name, ($locked[$package] ?? 'NOT INSTALLED') . ', config: ' . ($found ? implode(', ', $found) : 'none'));
  }
}
fact('Playwright or Cypress config', array_map('basename', array_merge(glob('playwright.config.*') ?: [], glob('cypress.config.*') ?: [])));
fact('Composer scripts', array_keys($composer['scripts'] ?? []));
fact('CI', array_merge(array_values(array_filter(['.gitlab-ci.yml', 'bitbucket-pipelines.yml', 'Jenkinsfile', 'azure-pipelines.yml', '.circleci/config.yml'], 'is_file')), glob('.github/workflows/*.y*ml') ?: []));

section('Config');
$sync = [];
foreach (glob("$web/sites/*/settings*.php") ?: [] as $file) {
  if (preg_match_all('/^\s*\$settings\[.config_sync_directory.\]\s*=\s*(.+?);/m', (string) file_get_contents($file), $matches)) {
    foreach ($matches[1] as $expression) {
      $sync[$expression] = basename(dirname($file)) . '/' . basename($file);
    }
  }
}
foreach ($sync as $expression => $file) {
  fact("Sync path in $file", $expression);
}
$candidates = [];
foreach (array_keys($sync) as $expression) {
  if (preg_match('/[\'"]([^\'"]+)[\'"]\s*$/', $expression, $match)) {
    $candidates[] = $match[1][0] === '/' ? ltrim($match[1], '/') : "$web/$match[1]";
  }
}
$candidates = array_merge($candidates, ['config/sync', 'config/default', 'config', "$web/sites/default/config/sync"]);
$config = '';
foreach ($candidates as $candidate) {
  if (is_file("$candidate/core.extension.yml")) {
    $config = str_replace("$root/", '', (string) realpath($candidate));
    break;
  }
}
if ($config === '') {
  fact('Exported config', 'not found in the code. Read the bundles from the running site');
}
else {
  fact('Exported config', "$config (" . count(glob("$config/*.yml") ?: []) . ' files)');
  fact('Default theme', yaml_value("$config/system.theme.yml", 'default'));
  fact('Admin theme', yaml_value("$config/system.theme.yml", 'admin'));
  $prefixes = [
    'Content types' => 'node.type.',
    'Paragraph types' => 'paragraphs.paragraphs_type.',
    'Media types' => 'media.type.',
    'Vocabularies' => 'taxonomy.vocabulary.',
    'Languages' => 'language.entity.',
    'Roles' => 'user.role.',
    'Workflows' => 'workflows.workflow.',
    'Config splits' => 'config_split.config_split.',
    'Search indexes' => 'search_api.index.',
  ];
  foreach ($prefixes as $label => $prefix) {
    $ids = config_ids($config, $prefix);
    if ($ids) {
      fact($label . ' (' . count($ids) . ')', $ids);
    }
  }
}
$sites = [];
foreach (glob("$web/sites/*/settings.php") ?: [] as $file) {
  $sites[] = basename(dirname($file));
}
fact('Site directories', $sites);

section('Custom code');
// Projects keep custom code in other places than modules/custom too, so this
// looks at the whole project and skips what Composer and npm install.
$skip = ['vendor', 'node_modules', 'contrib', 'core', 'tests', 'files', 'bower_components'];
$tree = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(
  new RecursiveDirectoryIterator('.', FilesystemIterator::SKIP_DOTS),
  static function ($file) use ($skip) {
    $name = $file->getFilename();
    return $file->isDir() ? $name[0] !== '.' && !in_array($name, $skip, TRUE) : substr($name, -9) === '.info.yml';
  }
), RecursiveIteratorIterator::LEAVES_ONLY, RecursiveIteratorIterator::CATCH_GET_CHILD);
$extensions = [];
foreach ($tree as $file) {
  // Every extension declares a type. A config file such as
  // core.base_field_override.block_content.BUNDLE.info.yml does not.
  if (yaml_value($file->getPathname(), 'type') === '') {
    continue;
  }
  $dir = substr($file->getPath(), 2);
  $extensions[$file->getBasename('.info.yml')][] = $dir;
}
ksort($extensions);
$in_git = git('rev-parse --is-inside-work-tree') === 'true';
foreach ($extensions as $name => $dirs) {
  // The copy that Drupal runs comes first.
  usort($dirs, static function ($a, $b) use ($web) {
    return [strpos($a, "$web/") !== 0, $a] <=> [strpos($b, "$web/") !== 0, $b];
  });
  $dir = $dirs[0];
  $info = "$dir/$name.info.yml";
  $notes = [];
  if ($description = yaml_value($info, 'description')) {
    $notes[] = $description;
  }
  $notes[] = 'core ' . (yaml_value($info, 'core_version_requirement') ?: 'not declared');
  $suites = array_map('basename', glob("$dir/tests/src/*", GLOB_ONLYDIR) ?: []);
  $notes[] = $suites ? 'tests: ' . implode('+', $suites) : 'no PHPUnit tests';
  if (is_dir("$dir/components")) {
    $notes[] = count(array_merge(glob("$dir/components/*/*.component.yml") ?: [], glob("$dir/components/*/*/*.component.yml") ?: [])) . ' SDC';
  }
  if (is_file("$dir/package.json")) {
    $notes[] = 'npm scripts: ' . implode(', ', array_keys(read_json("$dir/package.json")['scripts'] ?? []));
  }
  if (git('check-ignore ' . escapeshellarg($info)) !== '') {
    $notes[] = 'THIS COPY IS IGNORED BY GIT';
  }
  elseif ($in_git && git('ls-files -- ' . escapeshellarg($info)) === '') {
    $notes[] = 'THIS COPY IS NOT TRACKED BY GIT, and `git add -A` would add it';
  }
  foreach (array_slice($dirs, 1) as $copy) {
    $notes[] = "second copy in $copy";
  }
  fact($dir, implode(' | ', $notes));
}
if (!$extensions) {
  fact('Custom modules and themes', '');
}

section('Contrib');
$contrib = [];
foreach (array_keys($composer['require'] ?? []) as $name) {
  if (strpos($name, 'drupal/') === 0 && strpos($name, 'drupal/core') !== 0) {
    $contrib[] = substr($name, 7);
  }
}
fact('Direct requirements (' . count($contrib) . ')', $contrib);
$patches = $composer['extra']['patches'] ?? [];
$patches_file = $composer['extra']['patches-file'] ?? ($composer['extra']['composer-patches']['patches-file'] ?? 'patches.json');
if (!$patches && is_file($patches_file)) {
  $patches = read_json($patches_file)['patches'] ?? [];
}
fact('Patched packages', array_keys($patches));

section('Git');
fact('Remote', preg_replace('#//[^/@]+@#', '//', git('remote get-url origin')));
fact('Default branch', str_replace('origin/', '', git('symbolic-ref --short refs/remotes/origin/HEAD')) ?: 'unknown');
echo "- Last commit subjects:\n";
foreach (array_filter(explode("\n", git('log -8 --no-merges --format=%s'))) as $subject) {
  echo "  - $subject\n";
}

section('Agent files already here');
fact('Instruction files', array_values(array_filter(['AGENTS.md', 'CLAUDE.md', 'CLAUDE.local.md', 'GEMINI.md', '.cursorrules', '.cursor/rules', '.github/copilot-instructions.md', "$web/AGENTS.md"], 'file_exists')));
$skills = [];
foreach (glob('{.agents,.claude,.cursor}/skills/*/SKILL.md', GLOB_BRACE) ?: [] as $file) {
  $skills[basename(dirname($file))] = TRUE;
}
fact('Skills', array_keys($skills));

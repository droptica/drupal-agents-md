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
 * Reads the items of one top-level YAML list or map, inline or one per line.
 */
function yaml_items(string $file, string $key): array {
  if (!is_file($file) || !preg_match('/^' . preg_quote($key, '/') . ':[ \t]*(.*)\n((?:[ \t]+.*\n|-.*\n|[ \t]*\n)*)/m', file_get_contents($file) . "\n", $match)) {
    return [];
  }
  if (preg_match('/^\[(.*)\]/', $match[1], $inline)) {
    $items = explode(',', $inline[1]);
  }
  else {
    preg_match_all('/^[ \t]*(?:-[ \t]+([^#\n]+)|([\w.]+):.*)$/m', $match[2], $found);
    $items = array_map(static fn($item, $map_key) => $item !== '' ? $item : $map_key, $found[1], $found[2]);
  }
  return array_values(array_filter(array_map(static fn($item) => trim($item, " \t'\""), $items), 'strlen'));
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

/**
 * Reads a PHP file without its comments, so that disabled lines do not count.
 */
function php_code(string $file): string {
  $code = '';
  foreach (is_file($file) ? token_get_all((string) file_get_contents($file)) : [] as $token) {
    if (!is_array($token)) {
      $code .= $token;
    }
    elseif (!in_array($token[0], [T_COMMENT, T_DOC_COMMENT], TRUE)) {
      $code .= $token[1];
    }
  }
  return $code;
}

/**
 * Resolves a config path from settings.php. Drupal reads it from the web root.
 */
function config_dir(string $expression, string $web): string {
  if (!preg_match('/[\'"]([^\'"]+)[\'"]\s*$/', $expression, $match)) {
    return '';
  }
  $dir = $match[1][0] === '/' ? ltrim($match[1], '/') : "$web/$match[1]";
  $real = realpath($dir);
  return $real ? str_replace(getcwd() . '/', '', $real) : '';
}

/**
 * Collects what the code says about one directory in sites/.
 */
function read_site(string $dir, string $web): array {
  $site = ['sync' => '', 'file' => '', 'dirs' => [], 'splits' => [], 'conditional' => []];
  $files = glob("$dir/settings*.php") ?: [];
  // DDEV and local files hold fallbacks, so settings.php has the last word.
  usort($files, static fn($a, $b) => [basename($a) === 'settings.php', $a] <=> [basename($b) === 'settings.php', $b]);
  foreach ($files as $file) {
    $code = php_code($file);
    if (preg_match_all('/\$settings\[.config_sync_directory.\]\s*=\s*(.+?);/', $code, $matches)) {
      $site['sync'] = end($matches[1]);
      $site['file'] = basename($file);
    }
    if (preg_match_all('/\$config\[.config_split\.config_split\.(\w+).\]\[.status.\]\s*=\s*TRUE/i', $code, $matches, PREG_OFFSET_CAPTURE)) {
      foreach ($matches[1] as [$split, $offset]) {
        // Inside braces means a condition, such as "only on DDEV".
        $before = substr($code, 0, $offset);
        $site[substr_count($before, '{') > substr_count($before, '}') ? 'conditional' : 'splits'][] = $split;
      }
    }
  }
  $sync = config_dir($site['sync'], $web);
  if ($sync !== '') {
    $site['dirs'][] = $sync;
    foreach (['splits', 'conditional'] as $key) {
      $site[$key] = array_values(array_unique(array_filter($site[$key], static fn($split) => is_file("$sync/config_split.config_split.$split.yml"))));
    }
    foreach ($site['splits'] as $split) {
      $folder = yaml_value("$sync/config_split.config_split.$split.yml", 'folder');
      $folder = $folder === '' ? '' : config_dir("'$folder'", $web);
      if ($folder !== '') {
        $site['dirs'][] = $folder;
      }
    }
  }
  return $site;
}

/**
 * Reads the facts of one site from its sync directory and its active splits.
 */
function read_config(array $site, array $prefixes): array {
  $files = [];
  $facts = ['files' => 0, 'modules' => [], 'profile' => '', 'theme' => '', 'admin' => '', 'langcode' => '', 'found' => FALSE, 'ids' => array_fill_keys(array_keys($prefixes), [])];
  foreach ($site['dirs'] as $dir) {
    $files = array_unique(array_merge($files, array_map('basename', glob("$dir/*.yml") ?: [])));
    if (is_file("$dir/core.extension.yml")) {
      $facts['found'] = TRUE;
      foreach (['module', 'theme'] as $key) {
        $facts['modules'] = array_merge($facts['modules'], yaml_items("$dir/core.extension.yml", $key));
      }
    }
    $facts['profile'] = yaml_value("$dir/core.extension.yml", 'profile') ?: $facts['profile'];
    $facts['theme'] = yaml_value("$dir/system.theme.yml", 'default') ?: $facts['theme'];
    $facts['admin'] = yaml_value("$dir/system.theme.yml", 'admin') ?: $facts['admin'];
    $facts['langcode'] = yaml_value("$dir/system.site.yml", 'default_langcode') ?: $facts['langcode'];
    foreach ($prefixes as $label => $prefix) {
      $facts['ids'][$label] = array_values(array_unique(array_merge($facts['ids'][$label], config_ids($dir, $prefix))));
      sort($facts['ids'][$label]);
    }
  }
  foreach ($site['splits'] as $split) {
    foreach (['module', 'theme'] as $key) {
      $facts['modules'] = array_merge($facts['modules'], yaml_items($site['dirs'][0] . "/config_split.config_split.$split.yml", $key));
    }
  }
  $facts['files'] = count($files);
  $facts['ids']['Languages'] = array_values(array_diff($facts['ids']['Languages'], ['und', 'zxx']));
  return $facts;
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

$site_dirs = [];
foreach (glob("$web/sites/*/settings.php") ?: [] as $file) {
  $site_dirs[] = basename(dirname($file));
}
// Drupal looks for other sites only when sites.php exists.
$multisite = count($site_dirs) > 1 && is_file("$web/sites/sites.php");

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
$core = $locked['drupal/core'] ?? '0';
if ($multisite && $drush !== '') {
  $option = (int) $drush >= 14 ? '--url' : '--uri';
  fact('Site CLI', "$cli $option=SITE. MULTISITE: an unknown SITE gives no error, the command runs on another site. Without $option it runs on " . ($option === '--uri' && is_file('.ddev/config.yaml') ? 'the site of the main DDEV host, ' . (yaml_value('.ddev/config.yaml', 'name') ?: basename($root)) . '.ddev.site' : 'the fallback, sites/default'));
  if ($option === '--url' && (version_compare($core, '11.5.2', '<') || (version_compare($core, '12.0.0-dev', '>=') && version_compare($core, '12.0.2', '<')))) {
    fact('WARNING', "`dr --url` in core $core does not select the site, every command runs on sites/default. Read references/multisite.md in this skill");
  }
}
else {
  fact('Site CLI', $cli);
}
fact('PHP in composer.json', $required['php'] ?? ($composer['config']['platform']['php'] ?? ''));
fact('Web root', $web);

section('Local environment');
if (is_file('.ddev/config.yaml')) {
  fact('DDEV project', yaml_value('.ddev/config.yaml', 'name') ?: basename($root));
  fact('DDEV type and PHP', yaml_value('.ddev/config.yaml', 'type') . ', PHP ' . (yaml_value('.ddev/config.yaml', 'php_version') ?: 'default'));
  $commands = [];
  foreach (glob('.ddev/commands/*/*') ?: [] as $file) {
    $code = is_file($file) ? trim((string) file_get_contents($file)) : '';
    if ($code !== '' && !preg_match('/\.example$|README|^\./', basename($file)) && strpos($code, '#ddev-generated') === FALSE) {
      preg_match('/^## Description:\s*(.+)$/m', $code, $match);
      // DDEV takes the command name from "Usage", then from the file name.
      $name = preg_match('/^## Usage:\s*(\S+)/m', $code, $usage) ? $usage[1] : basename($file);
      $commands[] = "ddev $name" . (isset($match[1]) ? ' (' . trim($match[1]) . ')' : '');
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
fact('CI and deploy', array_merge(array_values(array_filter(['.gitlab-ci.yml', 'bitbucket-pipelines.yml', 'Jenkinsfile', 'azure-pipelines.yml', '.circleci/config.yml', '.platform.app.yaml', '.upsun/config.yaml', 'acquia-pipelines.yaml', 'pantheon.yml'], 'is_file')), glob('.github/workflows/*.y*ml') ?: []));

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
$sites = [];
if ($multisite) {
  section('Sites');
  $static = [];
  if (preg_match_all('/\$sites\[\s*[\'"]([^\'"]+)[\'"]\s*\]\s*=\s*[\'"]([^\'"]+)[\'"]/', php_code("$web/sites/sites.php"), $matches, PREG_SET_ORDER)) {
    foreach ($matches as $match) {
      $static[$match[2]][] = $match[1];
    }
  }
  $hosts = [];
  if (is_file('.ddev/config.yaml')) {
    $hosts[] = (yaml_value('.ddev/config.yaml', 'name') ?: basename($root)) . '.ddev.site';
    foreach (yaml_items('.ddev/config.yaml', 'additional_hostnames') as $host) {
      $hosts[] = "$host.ddev.site";
    }
    $hosts = array_merge($hosts, yaml_items('.ddev/config.yaml', 'additional_fqdns'));
    fact('DDEV hosts', $hosts);
  }
  // Many projects build $sites from an array of their own. There the directory
  // name usually comes just before its hosts.
  $guessed = [];
  $last = '';
  foreach (token_get_all((string) file_get_contents("$web/sites/sites.php")) as $token) {
    if (!is_array($token) || $token[0] !== T_CONSTANT_ENCAPSED_STRING) {
      continue;
    }
    $string = substr($token[1], 1, -1);
    if (in_array($string, $site_dirs, TRUE)) {
      $last = $string;
    }
    elseif ($last !== '' && in_array($string, $hosts, TRUE)) {
      $guessed[$last][] = "$string (from an array in sites.php, check it)";
    }
  }
  foreach ($site_dirs as $name) {
    $site = read_site("$web/sites/$name", $web);
    $data = read_config($site, $prefixes);
    if ($name === 'default') {
      fact($name, 'FALLBACK for each host that no other site matches | sync path ' . ($site['sync'] ?: 'not set'));
      // A default site with its own config is a real site too.
      $shared = array_filter($site_dirs, static fn($other) => $other !== 'default' && read_site("$web/sites/$other", $web)['sync'] === $site['sync']);
      if (!$data['found'] || $shared) {
        continue;
      }
    }
    $sites[$name] = $data;
    $local = array_values(array_intersect($static[$name] ?? [], $hosts));
    $notes = ['host ' . (implode(', ', $local ?: $static[$name] ?? $guessed[$name] ?? []) ?: ($name === 'default' ? 'each one without a site of its own' : (in_array($name, $hosts, TRUE) ? $name : 'not found, read sites.php')))];
    $notes[] = $site['dirs'] ? 'config ' . implode(' + ', $site['dirs']) . " ($data[files] files)" : 'no exported config, sync path ' . ($site['sync'] ?: 'not set');
    if ($site['splits']) {
      $notes[] = 'splits turned on in settings: ' . implode(', ', $site['splits']);
    }
    if ($site['conditional']) {
      $notes[] = 'splits turned on under a condition, not counted here: ' . implode(', ', $site['conditional']);
    }
    $dead = [];
    foreach ($data['ids']['Config splits'] as $split) {
      $folder = yaml_value($site['dirs'][0] . "/config_split.config_split.$split.yml", 'folder');
      if ($folder !== '' && config_dir("'$folder'", $web) === '') {
        $dead[] = $split;
      }
    }
    if ($dead) {
      $notes[] = 'splits whose folder does not exist: ' . implode(', ', $dead);
    }
    if ($data['found']) {
      $notes[] = 'profile ' . ($data['profile'] ?: 'none');
      $notes[] = 'theme ' . ($data['theme'] ?: 'none') . ', admin ' . ($data['admin'] ?: 'same');
      $notes[] = 'default language ' . ($data['langcode'] ?: 'unknown');
    }
    elseif ($site['dirs']) {
      $notes[] = 'NO core.extension.yml, so the modules and bundles are not known';
    }
    fact($name, implode(' | ', $notes));
  }

  section('Content model by site');
  $known = array_filter($sites, static fn($data) => $data['found']);
  if (!$known) {
    fact('Exported config', 'not found in the code. Read the bundles from each running site');
  }
  foreach (array_keys($prefixes) as $label) {
    $where = [];
    foreach ($known as $name => $data) {
      foreach ($data['ids'][$label] as $id) {
        $where[$id][] = $name;
      }
    }
    $groups = [];
    foreach ($where as $id => $names) {
      $groups[count($names) === count($known) ? 'every site' : implode(' + ', $names)][] = $id;
    }
    foreach ($groups as $names => $ids) {
      fact("$label on $names (" . count($ids) . ')', $ids);
    }
  }
}
else {
  section('Config');
  $name = in_array('default', $site_dirs, TRUE) || !$site_dirs ? 'default' : $site_dirs[0];
  $site = read_site("$web/sites/$name", $web);
  if ($site['sync'] !== '') {
    fact("Sync path in $name/$site[file]", $site['sync']);
  }
  if (!is_file(($site['dirs'][0] ?? '') . '/core.extension.yml')) {
    foreach (['config/sync', 'config/default', 'config', "$web/sites/default/config/sync"] as $candidate) {
      if (is_file("$candidate/core.extension.yml")) {
        $site['dirs'] = [$candidate];
        break;
      }
    }
  }
  $data = read_config($site, $prefixes);
  if (!$data['found']) {
    fact('Exported config', 'not found in the code. Read the bundles from the running site');
  }
  else {
    fact('Exported config', implode(' + ', $site['dirs']) . " ($data[files] files)");
    fact('Default theme', $data['theme']);
    fact('Admin theme', $data['admin']);
    foreach ($data['ids'] as $label => $ids) {
      if ($ids) {
        fact($label . ' (' . count($ids) . ')', $ids);
      }
    }
  }
  fact('Site directories', $site_dirs);
}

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
  if ($multisite && $known) {
    $on = array_keys(array_filter($known, static fn($data) => in_array($name, $data['modules'], TRUE)));
    $notes[] = 'on: ' . (count($on) === count($sites) ? 'every site' : (implode(', ', $on) ?: 'none'));
  }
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
fact('Instruction files', array_values(array_filter(['AGENTS.md', 'CLAUDE.md', 'CLAUDE.local.md', '.claude/CLAUDE.md', 'GEMINI.md', '.cursorrules', '.cursor/rules', '.github/copilot-instructions.md', "$web/AGENTS.md"], 'file_exists')));
$skills = [];
foreach (glob('{.agents,.claude,.cursor}/skills/*/SKILL.md', GLOB_BRACE) ?: [] as $file) {
  $skills[basename(dirname($file))] = TRUE;
}
fact('Skills', array_keys($skills));

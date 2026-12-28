<?php

/**
 * @file
 * Goes through a fixed checklist of facts about a Drupal project.
 *
 * The same code and config give the same facts, on each run and each machine.
 * Needs no database and no running site.
 *
 *   ddev exec php .agents/skills/drupal-agents-setup/scripts/discover.php
 *   php .agents/skills/drupal-agents-setup/scripts/discover.php [options] [project-root]
 *
 * Without options it only prints. Options:
 *   --write       Writes docs/agents/project-facts.md and the facts block of
 *                 AGENTS.md. Text outside the block stays as it is.
 *   --check       Exit code 1 when these two files differ from the project.
 *   --config=DIR  Reads the config from DIR. For a project without exported
 *                 config in the code: export it from the running site first.
 *
 * From settings*.php it reads only the config sync path. It prints no other
 * value from those files, so the output holds no credentials.
 */

const FACTS_FILE = 'docs/agents/project-facts.md';
const BLOCK_START = '<!-- drupal-facts:start. Written by discover.php --write. Do not edit by hand. -->';
const BLOCK_END = '<!-- drupal-facts:end -->';
const LIVE = 'exported from the running site';

// Hooks from the *.api.php files of Drupal 11 and 12 that the patterns in
// read_extension() do not match.
const CORE_HOOKS = [
  'block_access', 'cache_flush', 'config_translation_info',
  'default_admin_content_form_ignore_form_ids', 'default_admin_content_form_routes',
  'entity_bundle_create', 'entity_bundle_delete', 'entity_bundle_info', 'entity_duplicate',
  'entity_extra_field_info', 'entity_field_storage_info', 'entity_field_values_init',
  'entity_operation', 'entity_preload', 'entity_prepare_form', 'entity_prepare_view',
  'entity_revision_create', 'entity_revision_delete', 'entity_storage_load',
  'entity_translation_create', 'entity_translation_delete', 'entity_translation_insert',
  'entity_type_build', 'extension', 'field_formatter_third_party_settings_form',
  'field_info_max_weight', 'field_purge_field', 'field_purge_field_storage',
  'field_storage_config_update_forbid', 'field_views_data',
  'field_widget_third_party_settings_form', 'file_copy', 'file_download', 'file_move',
  'filetransfer_info', 'filter_format_disable', 'hook_info', 'image_style_flush', 'install_tasks',
  'js_settings_build', 'jsonapi_entity_field_filter_access', 'jsonapi_entity_filter_access',
  'language_types_info', 'library_info_build', 'migrate_prepare_row', 'module_preinstall',
  'module_preuninstall', 'navigation_content_top', 'navigation_defaults', 'node_search_ranking',
  'node_search_result', 'node_update_index', 'ranking', 'rebuild', 'removed_post_updates',
  'render_template', 'runtime_requirements', 'search_preprocess', 'shortcut_default_set',
  'themes_installed', 'themes_uninstalled', 'toolbar', 'update_dependencies', 'update_last_removed',
  'update_requirements', 'updater_info', 'verify_update_archive', 'views_analyze',
  'views_form_substitutions', 'views_invalidate_cache', 'views_post_build', 'views_post_execute',
  'views_post_render',
];

function stop(string $message): void {
  fwrite(STDERR, "$message\n");
  exit(2);
}

$mode = 'print';
$config_option = '';
$root = getcwd();
foreach (array_slice($argv, 1) as $argument) {
  if ($argument === '--write' || $argument === '--check') {
    $mode = substr($argument, 2);
  }
  elseif (strpos($argument, '--config=') === 0) {
    $config_option = (string) realpath(substr($argument, 9));
    if (!is_file("$config_option/core.extension.yml")) {
      stop('No core.extension.yml in ' . substr($argument, 9) . '. Export the config of the site to that directory first.');
    }
  }
  elseif ($argument[0] === '-') {
    stop("Unknown option $argument. Use --write, --check or --config=DIR.");
  }
  else {
    $root = realpath($argument);
  }
}
while ($root && !is_file("$root/composer.json") && dirname($root) !== $root) {
  $root = dirname($root);
}
if (!$root || !is_file("$root/composer.json")) {
  stop('No composer.json here or in a parent directory. Run this from the project.');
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

/**
 * Collects the output. A local section or note depends on the machine or the
 * day, so it is printed and never written to a file.
 */
$report = [];

function section(string $title, bool $local = FALSE): void {
  global $report;
  $report[] = ['title' => $title, 'local' => $local, 'lines' => []];
}

function fact(string $label, $value, string $local_note = ''): void {
  if (is_array($value)) {
    $value = implode(', ', $value);
  }
  line("- $label: " . ($value === '' ? 'none' : $value), $local_note);
}

function line(string $text, string $local_note = ''): void {
  global $report;
  $report[count($report) - 1]['lines'][] = [$text, $local_note];
}

/**
 * Shortens a version to major.minor, so that a patch release changes no file.
 */
function minor(string $version): string {
  return preg_match('/^\d+\.\d+/', $version, $match) ? $match[0] : $version;
}

/**
 * Lists the files under one extension. Nested extensions are left out.
 */
function extension_files(string $dir, array $extension_dirs): array {
  $files = [];
  $skip = ['node_modules', 'vendor', 'tests', 'dist', 'build', 'bower_components'];
  $tree = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(
    new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
    static function ($file) use ($skip, $extension_dirs) {
      $name = $file->getFilename();
      return !$file->isDir() || ($name[0] !== '.' && !in_array($name, $skip, TRUE) && !in_array($file->getPathname(), $extension_dirs, TRUE));
    }
  ), RecursiveIteratorIterator::LEAVES_ONLY, RecursiveIteratorIterator::CATCH_GET_CHILD);
  foreach ($tree as $file) {
    $files[] = substr($file->getPathname(), strlen($dir) + 1);
  }
  sort($files);
  return $files;
}

/**
 * Reads the ID and the kind of the entity type that a class declares.
 */
function entity_type(string $code): array {
  if (preg_match('/^[ \t]*(?:\*[ \t]*@|#\[)(Content|Config)EntityType\((.*)/ms', $code, $match) && preg_match('/\bid\s*[:=]\s*[\'"](\w+)[\'"]/', $match[2], $id)) {
    return [$id[1], strtolower($match[1])];
  }
  return [];
}

/**
 * Reads what one custom module or theme does, from its files.
 *
 * Hooks in attributes are all found. A hook function is matched by its name,
 * so a function for a hook that a contrib module defines can be missing.
 */
function read_extension(string $name, string $dir, array $extension_dirs, array $entity_types): array {
  $facts = array_fill_keys(['hooks', 'preprocess', 'suggestions', 'updates', 'entity types', 'plugins', 'commands', 'http', 'routes', 'permissions', 'subscribers', 'libraries', 'templates', 'components', 'config'], []);
  $entity_hooks = '(?:entity|node|user|media|taxonomy_term|paragraph|comment|file|block_content|menu_link_content|commerce_\w+' . implode('', array_map(static fn($type) => "|$type", $entity_types)) . ')_(?:insert|update|presave|predelete|delete|access|create|create_access|field_access|view|load)';
  $known_hooks = "/^(?:\w+_alter|$entity_hooks|cron|help|mail|theme|install|uninstall|modules_installed|modules_uninstalled|schema|requirements|tokens|token_info|entity_base_field_info|entity_bundle_field_info|page_attachments|page_top|page_bottom|user_login|user_logout|user_cancel|node_grants|node_access_records|views_data|views_pre_\w+|views_query_\w+)$/";
  foreach (extension_files($dir, $extension_dirs) as $file) {
    $base = basename($file);
    if (preg_match('/\.(php|module|theme|install|inc|profile)$/', $base)) {
      $raw = (string) file_get_contents("$dir/$file");
      $code = php_code("$dir/$file");
      $found = [];
      if (preg_match_all('/^function\s+&?' . preg_quote($name, '/') . '_(\w+)\s*\(/m', $code, $match)) {
        foreach ($match[1] as $hook) {
          if (preg_match('/^(?:update_\d+|post_update_\w+|deploy_\w+)$/', $hook)) {
            $facts['updates'][] = $hook;
          }
          elseif (preg_match($known_hooks, $hook) || in_array($hook, CORE_HOOKS, TRUE) || strpos($hook, 'preprocess') === 0) {
            $found[] = $hook;
          }
        }
      }
      if (preg_match_all('/^[ \t]*#\[Hook\(\s*(?:hook:\s*)?[\'"](\w+)[\'"]/m', $raw, $match)) {
        $found = array_merge($found, $match[1]);
      }
      foreach ($found as $hook) {
        $facts[strpos($hook, 'preprocess') === 0 ? 'preprocess' : (strpos($hook, 'theme_suggestions_') === 0 ? 'suggestions' : 'hooks')][] = $hook;
      }
      if ($type = entity_type($raw)) {
        $facts['entity types'][] = "$type[0] ($type[1])";
      }
      if (preg_match('#^src/Plugin/(.+)/(\w+)\.php$#', $file, $match) && !preg_match('/(Base|Interface|Trait|Manager)$/', $match[2])) {
        $facts['plugins'][] = str_replace('/', ' ', $match[1]) . ": $match[2]";
      }
      if (preg_match('#^src/(?:Drush/)?Commands?/#', $file) && preg_match_all('/^[ \t]*(?:\*[ \t]*@command[ \t]+|#\[(?:\w+\\\\)*(?:As)?Command\(\s*(?:name:\s*)?[\'"])([\w:.-]+)/m', $raw, $match)) {
        $facts['commands'] = array_merge($facts['commands'], $match[1]);
      }
      if (preg_match('/http_client|GuzzleHttp\\\\|curl_init|httpClient\(/', $code)) {
        $facts['http'][] = $file;
      }
      if (preg_match('#^src/EventSubscriber/(\w+)\.php$#', $file, $match)) {
        $facts['subscribers'][] = $match[1];
      }
    }
    elseif (preg_match('/\.routing\.yml$/', $base)) {
      preg_match_all('/^\s+path:\s*[\'"]?([^\'"\s#]+)/m', (string) file_get_contents("$dir/$file"), $match);
      $facts['routes'] = array_merge($facts['routes'], $match[1]);
    }
    elseif (preg_match('/\.(permissions|libraries)\.yml$/', $base, $kind)) {
      preg_match_all('/^[\'"]?([^\s#\'"][^:\'"]*)[\'"]?:/m', (string) file_get_contents("$dir/$file"), $match);
      $facts[$kind[1]] = array_merge($facts[$kind[1]], array_diff($match[1], ['permission_callbacks']));
    }
    elseif (substr($base, -10) === '.html.twig') {
      if (strpos("/$file", '/components/') === FALSE) {
        $facts['templates'][] = $file;
      }
    }
    elseif (substr($base, -14) === '.component.yml') {
      $facts['components'][] = substr($base, 0, -14);
    }
    elseif (preg_match('#^config/(install|optional)/#', $file)) {
      $facts['config'][] = $file;
    }
  }
  foreach ($facts as $key => $values) {
    $values = array_values(array_unique($values));
    sort($values, SORT_NATURAL);
    $facts[$key] = $values;
  }
  return $facts;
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
  $facts = ['modules' => [], 'profile' => '', 'theme' => '', 'admin' => '', 'langcode' => '', 'found' => FALSE, 'fields' => [], 'ids' => array_fill_keys(array_keys($prefixes), [])];
  foreach ($site['dirs'] as $dir) {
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
    foreach (glob("$dir/field.field.*.yml") ?: [] as $file) {
      [$entity_type, $bundle, $field] = explode('.', substr(basename($file, '.yml'), strlen('field.field.'))) + ['', '', ''];
      $type = yaml_value($file, 'field_type');
      if (preg_match('/^[ \t]+handler: [\'"]?default:(\w+)/m', (string) file_get_contents($file), $target)) {
        $type .= " to $target[1]";
      }
      $facts['fields']["$entity_type.$bundle"][$field] = $type;
    }
  }
  foreach ($site['splits'] as $split) {
    foreach (['module', 'theme'] as $key) {
      $facts['modules'] = array_merge($facts['modules'], yaml_items($site['dirs'][0] . "/config_split.config_split.$split.yml", $key));
    }
  }
  ksort($facts['fields']);
  foreach ($facts['fields'] as $bundle => $fields) {
    ksort($facts['fields'][$bundle]);
  }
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
$in_git = git('rev-parse --is-inside-work-tree') === 'true';
// Without composer.lock in Git, the installed versions differ per machine.
$local_lock = $lock && $in_git && git('ls-files -- composer.lock') === '';
$version = static function (string $package) use ($locked, $required, $local_lock): string {
  if (!isset($locked[$package]) || $local_lock) {
    return $required[$package] ?? ($package === 'drupal/core' ? $required['drupal/core-recommended'] ?? '' : '');
  }
  return minor($locked[$package]);
};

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

$ddev = is_file('.ddev/config.yaml');
// Without a name in the config, DDEV takes the directory name of each clone.
$ddev_name = $ddev ? yaml_value('.ddev/config.yaml', 'name') : '';
$ddev_host = $ddev_name !== '' ? $ddev_name : (getenv('DDEV_PROJECT') ?: basename($root));
if ($config_option !== '' && $multisite) {
  stop('--config reads one site, and this is a multisite. Export the config of each site to the code, or read it from each running site.');
}

section('Versions', TRUE);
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
if ($drush !== '' && $ddev) {
  $cli = str_replace('vendor/bin/', 'ddev ', $cli);
}
$core = $locked['drupal/core'] ?? '0';
if ($multisite && $drush !== '') {
  $option = (int) $drush >= 14 ? '--url' : '--uri';
  fact('Site CLI', "$cli $option=SITE. MULTISITE: an unknown SITE gives no error, the command runs on another site. Without $option it runs on " . ($option === '--uri' && $ddev ? "the site of the main DDEV host, $ddev_host.ddev.site" : 'the fallback, sites/default'));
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
$commands = [];
if ($ddev) {
  fact('DDEV project', $ddev_name ?: 'no name in the config, DDEV uses the directory name');
  fact('DDEV type and PHP', yaml_value('.ddev/config.yaml', 'type') . ', PHP ' . (yaml_value('.ddev/config.yaml', 'php_version') ?: 'default'));
  foreach (glob('.ddev/commands/*/*') ?: [] as $file) {
    $code = is_file($file) ? trim((string) file_get_contents($file)) : '';
    if ($code !== '' && !preg_match('/\.example$|README|^\./', basename($file)) && strpos($code, '#ddev-generated') === FALSE) {
      preg_match('/^## Description:\s*(.+)$/m', $code, $match);
      // DDEV takes the command name from "Usage", then from the file name.
      $name = preg_match('/^## Usage:\s*(\S+)/m', $code, $usage) ? $usage[1] : basename($file);
      $commands[$name] = "ddev $name" . (isset($match[1]) ? ' (' . trim($match[1]) . ')' : '');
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
$quality = [];
foreach ($tools as $name => [$package, $files]) {
  $found = array_values(array_filter($files, 'is_file'));
  if (isset($locked[$package]) || $found) {
    $quality[$name] = $found;
    fact($name, (isset($locked[$package]) ? $version($package) ?: 'installed' : 'NOT INSTALLED') . ', config: ' . ($found ? implode(', ', $found) : 'none'));
  }
}
$browser_tests = array_map('basename', array_merge(glob('playwright.config.*') ?: [], glob('cypress.config.*') ?: []));
fact('Playwright or Cypress config', $browser_tests);
fact('Composer scripts', array_keys($composer['scripts'] ?? []));
fact('CI and deploy', $ci = array_merge(array_values(array_filter(['.gitlab-ci.yml', 'bitbucket-pipelines.yml', 'Jenkinsfile', 'azure-pipelines.yml', '.circleci/config.yml', '.platform.app.yaml', '.upsun/config.yaml', 'acquia-pipelines.yaml', 'pantheon.yml'], 'is_file')), glob('.github/workflows/*.y*ml') ?: []));

$prefixes = [
  'Content types' => 'node.type.',
  'Paragraph types' => 'paragraphs.paragraphs_type.',
  'Media types' => 'media.type.',
  'Vocabularies' => 'taxonomy.vocabulary.',
  'Block types' => 'block_content.type.',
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
  if ($ddev) {
    $hosts[] = "$ddev_host.ddev.site";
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
    $notes[] = $site['dirs'] ? 'config ' . implode(' + ', $site['dirs']) : 'no exported config, sync path ' . ($site['sync'] ?: 'not set');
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
  if ($config_option !== '') {
    $site['dirs'] = [$config_option];
  }
  elseif (!is_file(($site['dirs'][0] ?? '') . '/core.extension.yml')) {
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
    fact('Exported config', $config_option !== '' ? 'not in the code. The config here was ' . LIVE : implode(' + ', $site['dirs']));
    fact('Default theme', $data['theme']);
    fact('Admin theme', $data['admin']);
    foreach ($data['ids'] as $label => $ids) {
      if ($ids) {
        fact($label . ' (' . count($ids) . ')', $ids);
      }
    }
  }
  $sites[$name] = $data;
  $known = array_filter($sites, static fn($data) => $data['found']);
}

section('Fields');
$fields_on = [];
foreach ($known as $name => $data) {
  foreach ($data['fields'] as $bundle => $fields) {
    foreach ($fields as $field => $type) {
      $fields_on[$bundle]["$field ($type)"][] = $name;
    }
  }
}
ksort($fields_on);
foreach ($fields_on as $bundle => $fields) {
  $notes = [];
  foreach ($fields as $field => $names) {
    $notes[] = $field . (count($names) === count($known) ? '' : ' only on ' . implode(' + ', $names));
  }
  fact($bundle, $notes);
}
if (!$fields_on) {
  line($known ? '- No configurable fields' : '- Not known, because there is no exported config in the code');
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
$extension_dirs = array_map(static fn($dir) => "./$dir", array_merge(...array_values($extensions) ?: [[]]));
$custom_types = [];
foreach ($extension_dirs as $dir) {
  foreach (glob("$dir/src/Entity/*.php") ?: [] as $file) {
    $custom_types[] = entity_type((string) file_get_contents($file))[0] ?? '';
  }
}
$custom_types = array_unique(array_filter($custom_types));
$custom = [];
foreach ($extensions as $name => $dirs) {
  // The copy that Drupal runs comes first.
  usort($dirs, static function ($a, $b) use ($web) {
    return [strpos($a, "$web/") !== 0, $a] <=> [strpos($b, "$web/") !== 0, $b];
  });
  $dir = $dirs[0];
  $info = "$dir/$name.info.yml";
  $details = read_extension($name, "./$dir", $extension_dirs, $custom_types);
  $custom[$name] = [
    'dir' => $dir,
    'type' => yaml_value($info, 'type'),
    'description' => $description = yaml_value($info, 'description'),
    'base theme' => yaml_value($info, 'base theme'),
  ] + $details;
  $notes = [];
  $local_note = '';
  if ($description) {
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
    $notes[] = count($details['components']) . ' SDC';
  }
  if (is_file("$dir/package.json")) {
    $notes[] = 'npm scripts: ' . implode(', ', array_keys(read_json("$dir/package.json")['scripts'] ?? []));
  }
  $custom[$name]['ignored'] = git('check-ignore ' . escapeshellarg($info)) !== '';
  // Drupal runs a copy that is not in Git, and the source is somewhere else.
  $custom[$name]['source'] = '';
  if ($in_git && git('ls-files -- ' . escapeshellarg($info)) === '') {
    foreach (array_slice($dirs, 1) as $copy) {
      if (git('ls-files -- ' . escapeshellarg("$copy/$name.info.yml")) !== '') {
        $custom[$name]['source'] = $copy;
        break;
      }
    }
  }
  if ($custom[$name]['source'] !== '') {
    $notes[] = "THIS COPY IS NOT IN GIT. EDIT THE SOURCE IN {$custom[$name]['source']}";
  }
  elseif ($custom[$name]['ignored']) {
    $notes[] = 'THIS COPY IS IGNORED BY GIT';
  }
  elseif ($in_git && git('ls-files -- ' . escapeshellarg($info)) === '') {
    $local_note = ' | THIS COPY IS NOT TRACKED BY GIT, and `git add -A` would add it';
  }
  foreach (array_slice($dirs, 1) as $copy) {
    if ($copy !== $custom[$name]['source']) {
      $notes[] = "second copy in $copy";
    }
  }
  $custom[$name]['copies'] = array_slice($dirs, 1);
  fact($dir, implode(' | ', $notes), $local_note);
}
if (!$extensions) {
  fact('Custom modules and themes', '');
}

section('Custom code in detail');
$labels = [
  'entity types' => 'entity types',
  'hooks' => 'hooks',
  'plugins' => 'plugins',
  'subscribers' => 'event subscribers',
  'commands' => 'CLI commands',
  'routes' => 'routes',
  'permissions' => 'permissions',
  'http' => 'HTTP client in',
  'updates' => 'update hooks',
];
$review = [];
foreach ($custom as $name => $extension) {
  $notes = [];
  foreach ($labels as $key => $label) {
    if ($extension[$key]) {
      $notes[] = "$label: " . implode(', ', $extension[$key]);
    }
  }
  if ($extension['type'] !== 'theme' && $extension['preprocess']) {
    $notes[] = 'preprocess: ' . implode(', ', $extension['preprocess']);
  }
  if ($notes) {
    fact($name, implode(' | ', $notes));
  }
  $reasons = array_filter([
    preg_grep('/_alter$|access|presave|_insert$|_update$|_delete$|cron/', $extension['hooks']) ? 'hooks that change behaviour' : '',
    preg_grep('/^QueueWorker/', $extension['plugins']) ? 'queue workers' : '',
    $extension['http'] ? 'an HTTP client' : '',
    $extension['updates'] ? 'update hooks' : '',
    $extension['entity types'] ? 'entity types' : '',
    $extension['subscribers'] ? 'event subscribers' : '',
    $extension['source'] !== '' ? 'how a change in the source reaches the copy that Drupal runs' : ($extension['copies'] ? 'more than one copy, find out which one people edit' : ''),
  ]);
  if ($reasons) {
    $review[] = "$extension[dir]: " . implode(', ', $reasons);
  }
}
line(end($report)['lines'] ? '- Note: a hook function that a contrib module defines can be missing here. Hooks in attributes are complete' : '- none');

section('Themes');
$default_themes = array_unique(array_filter(array_map(static fn($data) => $data['theme'], $known)));
sort($default_themes);
$themes = array_filter($custom, static fn($extension) => $extension['type'] === 'theme');
foreach (array_diff($default_themes, array_keys($themes)) as $name) {
  fact($name, 'default theme, not in the custom code');
}
foreach ($themes as $name => $theme) {
  $notes = [in_array($name, $default_themes, TRUE) ? 'default theme' : ($known ? 'not the default theme' : 'default or not: not known')];
  $notes[] = 'base theme ' . ($theme['base theme'] && $theme['base theme'] !== 'false' ? $theme['base theme'] : 'none');
  $directories = [];
  foreach ($theme['templates'] as $file) {
    $directory = dirname($file);
    $directories[$directory] = ($directories[$directory] ?? 0) + 1;
  }
  $notes[] = 'templates: ' . (implode(', ', array_map(static fn($directory, $count) => "$directory ($count)", array_keys($directories), $directories)) ?: 'none');
  foreach (['libraries', 'components', 'suggestions', 'preprocess'] as $key) {
    $notes[] = ($key === 'components' ? 'SDC' : $key) . ': ' . (implode(', ', $theme[$key]) ?: 'none');
  }
  fact($name, implode(' | ', $notes));
}
if (!$themes && !$default_themes) {
  line('- No custom theme' . ($known ? '' : '. The default theme is not known, because there is no exported config in the code'));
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

section('Git', TRUE);
fact('Remote', preg_replace('#//[^/@]+@#', '//', git('remote get-url origin')));
fact('Default branch', str_replace('origin/', '', git('symbolic-ref --short refs/remotes/origin/HEAD')) ?: 'unknown');
line('- Last commit subjects:');
foreach (array_filter(explode("\n", git('log -8 --no-merges --format=%s'))) as $subject) {
  line("  - $subject");
}

section('Agent files already here', TRUE);
fact('Instruction files', array_values(array_filter(['AGENTS.md', 'CLAUDE.md', 'CLAUDE.local.md', '.claude/CLAUDE.md', 'GEMINI.md', '.cursorrules', '.cursor/rules', '.github/copilot-instructions.md', "$web/AGENTS.md"], 'file_exists')));
$skills = [];
foreach (glob('{.agents,.claude,.cursor}/skills/*/SKILL.md', GLOB_BRACE) ?: [] as $file) {
  $skills[basename(dirname($file))] = TRUE;
}
fact('Skills', array_keys($skills));

foreach (array_keys($patches) as $package) {
  $review[] = "patches of $package: what breaks without them";
}
foreach ($ci as $file) {
  $review[] = "$file: what runs on a merge and on deploy";
}

// ---------------------------------------------------------------------------
// The checklist. Every row is printed for every project, in this order. "none"
// means that the script looked and found nothing. The README lists the rows.
// ---------------------------------------------------------------------------
$listed = static function (array $items, int $limit = 12): string {
  $items = array_values(array_unique($items));
  $more = count($items) - $limit;
  return !$items ? 'none' : (count($items) > 1 ? count($items) . ': ' : '') . implode(', ', $more > 0 ? array_slice($items, 0, $limit) : $items) . ($more > 0 ? " and $more more" : '');
};
$modules_on = array_unique(array_merge([], ...array_values(array_map(static fn($data) => $data['modules'], $known))));
$ids = static function (string $label) use ($known, $listed): string {
  if (!$known) {
    return 'not known, no exported config in the code';
  }
  $all = array_unique(array_merge(...array_values(array_map(static fn($data) => $data['ids'][$label], $known))));
  sort($all);
  return $listed($all);
};
$packages = static function (string $pattern, array $core_modules = []) use ($contrib, $modules_on, $known, $listed): string {
  $found = [];
  foreach (preg_grep($pattern, $contrib) as $name) {
    $found[] = $name . ($known ? (in_array($name, $modules_on, TRUE) ? ' (on)' : ' (off, or its submodules only)') : '');
  }
  foreach (array_intersect($core_modules, $modules_on) as $name) {
    $found[] = "$name (core, on)";
  }
  if (!$found && !$known) {
    return 'none in composer.json. Installed modules are not known';
  }
  return $listed($found);
};
$from_custom = static function (string $key, array $extensions) use ($listed): string {
  $found = array_filter(array_map(static fn($extension) => count($extension[$key]), $extensions));
  return !$found ? 'none' : (count($extensions) === 1 ? (string) reset($found) : implode(', ', array_map(static fn($name, $count) => "$name $count", array_keys($found), $found)));
};
$modules = array_filter($custom, static fn($extension) => $extension['type'] === 'module');
$profiles = array_filter($custom, static fn($extension) => $extension['type'] === 'profile');
$installed_profiles = array_unique(array_filter(array_map(static fn($data) => $data['profile'], $known)));
sort($installed_profiles);
// Tests outside the extensions, such as Codeception, Behat or Playwright.
$project_tests = [];
foreach (array_filter(['tests', 'test', 'cypress', 'e2e', 'features'], 'is_dir') as $dir) {
  $count = count(preg_grep('/(Cest|Cept|Test)\.php$|\.(spec|test|cy)\.\w+$|\.feature$/', extension_files($dir, [])));
  if ($count) {
    $project_tests[] = "$dir/ ($count files)";
  }
}
$prefix_counts = array_count_values(array_map(static fn($name) => strstr($name, '_', TRUE) ?: $name, array_keys($modules)));
arsort($prefix_counts);
$prefix = $prefix_counts && reset($prefix_counts) > 1 ? key($prefix_counts) . '_' : '';
$php = $ddev ? yaml_value('.ddev/config.yaml', 'php_version') : '';
$php = $php ?: ($required['php'] ?? ($composer['config']['platform']['php'] ?? ''));
if ($drush === '' && preg_match_all('/(?:^|[\s|^~])(\d+)/', $required['drush/drush'] ?? '', $match) && count(array_unique($match[1])) === 1) {
  // Not locked, but composer.json allows one major version only.
  $drush = $match[1][0];
}
$drush_version = isset($locked['drush/drush']) ? 'Drush ' . ($version('drush/drush') ?: (int) $drush) : (isset($required['drush/drush']) ? 'Drush not locked (' . $required['drush/drush'] . ')' : ($lock ? 'no Drush' : 'Drush not known, no composer.lock'));
$core_version = isset($locked['drupal/core']) ? ($version('drupal/core') ?: (int) $core) . ($local_lock ? ' (composer.lock is not in Git)' : '') : 'not locked (' . ($required['drupal/core-recommended'] ?? $required['drupal/core'] ?? 'no core in composer.json') . ')';
$config_dirs = $known ? ($config_option !== '' ? 'not in the code' : implode(', ', array_unique(array_merge(...array_values(array_map(static fn($name) => read_site("$web/sites/$name", $web)['dirs'] ?: ($multisite ? [] : $site['dirs']), array_keys($known))))))) : 'not in the code';
$field_count = count(array_merge([], ...array_values(array_map('array_keys', $fields_on))));
$default_theme_notes = array_map(static fn($name) => $name . (isset($themes[$name]) ? ' (custom, base theme ' . ($themes[$name]['base theme'] && $themes[$name]['base theme'] !== 'false' ? $themes[$name]['base theme'] : 'none') . ')' : ' (not in the custom code)'), $default_themes);

$checklist = [
  'Project name' => $composer['name'] ?? 'none in composer.json',
  'Drupal, PHP and Drush version' => "Drupal $core_version, PHP " . ($php ?: 'not set') . ", $drush_version",
  'Local environment' => $ddev ? 'DDEV' . ($ddev_name ? " ($ddev_name)" : '') . ', project commands ' . $listed(array_keys($commands)) : 'no DDEV config in the code',
  'Web root' => $web,
  'Multisite' => $multisite ? $listed(array_keys($sites)) : 'no',
  'Exported config' => $config_dirs,
  'Languages' => $ids('Languages'),
  'Install profile' => $listed(array_merge(array_map(static fn($name) => "$name (custom)", array_keys($profiles)), array_diff($installed_profiles, array_keys($profiles)))),
  'Custom modules' => $listed(array_keys($modules)),
  'Module prefix' => $prefix ?: 'none that repeats',
  'Default theme' => $known ? $listed($default_theme_notes) : 'not known, no exported config in the code',
  'Custom themes' => $listed(array_keys($themes)),
  'Theme templates' => $from_custom('templates', $themes),
  'Theme suggestions' => $from_custom('suggestions', $themes),
  'Preprocess functions in themes' => $from_custom('preprocess', $themes),
  'Single Directory Components' => $from_custom('components', $custom),
  'Content types' => $ids('Content types'),
  'Paragraph types' => $ids('Paragraph types'),
  'Media types' => $ids('Media types'),
  'Vocabularies' => $ids('Vocabularies'),
  'Block types' => $ids('Block types'),
  'Custom entity types' => $listed(array_merge([], ...array_values(array_map(static fn($extension) => $extension['entity types'], $custom)))),
  'Fields' => $known ? "$field_count on " . count($fields_on) . ' bundles' : 'not known, no exported config in the code',
  'Roles' => $ids('Roles'),
  'Workflows' => $ids('Workflows'),
  'Commerce' => $packages('/^commerce/'),
  'JSON:API and GraphQL' => $packages('/^(jsonapi|graphql)/', ['jsonapi']),
  'AI modules' => $packages('/^(ai|ai_.*|mcp.*|openai.*|gemini.*)$/'),
  'Search' => $packages('/^(search_api|elasticsearch|typesense|meilisearch|algolia)/', ['search']),
  'Code that calls other systems' => $listed(array_keys(array_filter($custom, static fn($extension) => $extension['http']))),
  'Quality tools' => $listed(array_merge(array_keys($quality), $browser_tests)),
  'Tests' => $listed(array_merge($project_tests, array_keys(array_filter($custom, static fn($extension) => glob("$extension[dir]/tests/src/*", GLOB_ONLYDIR))))),
  'Patches' => $listed(array_keys($patches)),
  'CI and deploy files' => $listed($ci),
];

// ---------------------------------------------------------------------------
// The facts block of AGENTS.md.
// ---------------------------------------------------------------------------
$in_ddev = $ddev ? 'ddev ' : '';
$run = $ddev ? 'ddev exec ' : '';
$new_cli = $drush !== '' && (int) $drush >= 14;
$broken_url = $multisite && $new_cli && (version_compare($core, '11.5.2', '<') || (version_compare($core, '12.0.0-dev', '>=') && version_compare($core, '12.0.2', '<')));
$site_command = static function (string $command) use ($in_ddev, $run, $new_cli, $multisite, $broken_url, $ddev): string {
  $quote = $ddev ? "'" : '';
  if ($broken_url) {
    return $command === 'cache:rebuild'
      ? ($ddev ? "ddev exec \"DRUPAL_DEV_SITE_PATH=sites/SITE dr php:eval 'drupal_flush_all_caches();'\"" : "DRUPAL_DEV_SITE_PATH=sites/SITE vendor/bin/dr php:eval 'drupal_flush_all_caches();'")
      : "$run{$quote}DRUPAL_DEV_SITE_PATH=sites/SITE " . ($ddev ? '' : 'vendor/bin/') . "dr $command$quote";
  }
  $cli = $ddev ? $in_ddev . ($new_cli ? 'dr' : 'drush') : 'vendor/bin/' . ($new_cli ? 'dr' : 'drush');
  return $cli . ($multisite && $command !== 'user:login' ? ($new_cli ? ' --url=SITE' : ' --uri=SITE') : '') . " $command";
};
$table = [];
if ($ddev) {
  $table[] = ['ddev start', 'start the site'];
}
$table[] = [$in_ddev . 'composer install', $local_lock ? 'composer.lock is not in Git, so versions differ per machine' : 'after a pull that changes composer.lock'];
if ($drush !== '') {
  $login = $site_command('user:login');
  if ($multisite || $new_cli) {
    $url = $multisite ? 'SITE_URL' : ($ddev_name ? "https://$ddev_name.ddev.site" : 'SITE_URL');
    $option = ($new_cli ? ' --url=' : ' --uri=') . $url;
    $login = substr($login, -1) === "'" ? substr($login, 0, -1) . "$option'" : $login . $option;
  }
  $table[] = [$login, 'one-time login link'];
  $table[] = [$site_command('cache:rebuild'), 'after PHP, YAML, Twig or service changes'];
  $table[] = [$site_command('updatedb'), 'run the update hooks'];
  if ($known && $config_option === '') {
    $table[] = [$site_command('config:status'), 'drift between the database and the code'];
    $table[] = [$site_command('config:export'), 'after a change in the admin UI'];
  }
}
foreach (['PHPCS' => ['phpcs', ''], 'PHPStan' => ['phpstan', ' analyse'], 'PHPUnit' => ['phpunit', '']] as $tool => [$name, $arguments]) {
  if (isset($commands[$name])) {
    continue;
  }
  // Core brings PHPUnit along. Without tests it ends with exit code 0, which
  // looks like a pass.
  if ($tool === 'PHPUnit' && empty($quality[$tool]) && !array_filter($custom, static fn($extension) => glob("$extension[dir]/tests/src/*", GLOB_ONLYDIR))) {
    continue;
  }
  if (isset($quality[$tool], $locked[$tools[$tool][0]])) {
    if ($tool === 'PHPUnit' && !$quality[$tool]) {
      $arguments = ' -c ' . ($web === '.' ? '' : "$web/") . 'core';
    }
    if ($tool === 'PHPCS' && !$quality[$tool] && isset($locked['drupal/coder'])) {
      $arguments = ' --standard=Drupal,DrupalPractice';
    }
    $table[] = ["{$run}vendor/bin/$name$arguments PATH", $quality[$tool] ? 'uses ' . $quality[$tool][0] : 'no config file in the project'];
  }
}
foreach ($themes as $theme) {
  $scripts = array_keys(read_json("$theme[dir]/package.json")['scripts'] ?? []);
  $build = array_values(array_intersect(['build', 'production', 'prod', 'compile'], $scripts))[0] ?? '';
  if ($build !== '') {
    $runner = is_file("$theme[dir]/yarn.lock") ? 'yarn' : (is_file("$theme[dir]/pnpm-lock.yaml") ? 'pnpm' : 'npm');
    $table[] = [$ddev ? "ddev exec 'cd $theme[dir] && $runner run $build'" : "cd $theme[dir] && $runner run $build", "theme assets, needs `$runner install` there first"];
  }
}
foreach ($commands as $name => $text) {
  $table[] = ["ddev $name", preg_match('/^ddev \S+ \((.*)\)$/', $text, $match) ? $match[1] : 'project command without a description, read it in .ddev/commands/ first'];
}

$block = [BLOCK_START, '', '## Stack', ''];
$block[] = "- Drupal $core_version, PHP " . ($php ?: 'not set') . ", $drush_version";
$block[] = $ddev ? '- Local environment: DDEV. Run every PHP, Composer and site command through `ddev`' : '- Local environment: no DDEV config in the code';
$block[] = "- Web root: `$web/`. Exported config: " . ($known && $config_option === '' ? '`' . str_replace(', ', '/`, `', $config_dirs) . '/`' : 'not in the code');
if ($drush !== '') {
  $block[] = '- Site CLI: `' . ($ddev ? 'ddev ' : 'vendor/bin/') . ($new_cli ? 'dr`. This project has no `drush` command' : 'drush`');
}
if ($multisite) {
  $block[] = '';
  $block[] = '## Sites';
  $block[] = '';
  $block[] = 'This is a multisite. Name the site in every site command. A wrong or missing name gives no error, the command runs on another site.';
  $block[] = '';
  $block[] = '| SITE | Config |';
  $block[] = '|---|---|';
  foreach ($sites as $name => $data) {
    $block[] = "| `$name` | " . (implode(', ', array_map(static fn($dir) => "`$dir/`", read_site("$web/sites/$name", $web)['dirs'])) ?: 'not in the code') . ' |';
  }
}
array_push($block, '', '## Commands', '', '```bash');
$width = min(60, max(array_map(static fn($row) => strlen($row[0]), $table)));
foreach ($table as [$command, $note]) {
  $block[] = str_pad($command, $width) . "  # $note";
}
$block[] = '```';
if (preg_grep('/ PATH$/', array_column($table, 0))) {
  array_push($block, '', 'Replace `PATH` with the file or directory that you changed.');
}
array_push($block, '', '## Where things are', '');
$git_note = static function (array $extension): string {
  if ($extension['source'] !== '') {
    return ' (not in Git, a copy that Drupal runs. Edit the source in `' . $extension['source'] . '/`)';
  }
  return $extension['ignored'] ? ' (ignored by Git)' : '';
};
if (count($custom) <= 12) {
  foreach ($custom as $name => $extension) {
    $text = trim(preg_replace('/\s+/', ' ', $extension['description']), ' .');
    $text = strlen($text) > 120 ? substr($text, 0, 117) . '...' : $text;
    $block[] = "- `$extension[dir]/`" . $git_note($extension) . ': ' . ($extension['type'] !== 'module' ? ($extension['type'] === 'profile' ? 'install profile' : $extension['type']) . ($text ? '. ' : '') . $text : ($text ?: 'no description in its info file'));
  }
}
else {
  $groups = [];
  foreach ($custom as $name => $extension) {
    $extension['source'] = $extension['source'] === '' ? '' : dirname($extension['source']);
    $groups['`' . dirname($extension['dir']) . '/`' . $git_note($extension)][] = "`$name`";
  }
  ksort($groups);
  foreach ($groups as $dir => $names) {
    $block[] = "- $dir: " . implode(', ', $names);
  }
}
foreach (['Content types', 'Languages'] as $label) {
  if ($known && $ids($label) !== 'none') {
    $block[] = "- $label: " . preg_replace('/^\d+: /', '', $ids($label));
  }
}
$block[] = '- Everything else the setup found, such as fields, hooks, routes, preprocess functions and components: `' . FACTS_FILE . '`';
array_push($block, '', BLOCK_END);
$block = implode("\n", $block);

// ---------------------------------------------------------------------------
// Output.
// ---------------------------------------------------------------------------
$table = "| # | Checked | Found |\n|---|---|---|\n";
$number = 0;
foreach ($checklist as $label => $value) {
  $table .= '| ' . ++$number . " | $label | " . str_replace('|', '\|', $value) . " |\n";
}
$print = static function (bool $with_local) use ($report): string {
  $text = '';
  foreach ($report as $section) {
    if (!$section['local'] || $with_local) {
      $text .= "\n## $section[title]\n\n";
      foreach ($section['lines'] as [$line, $note]) {
        $text .= $line . ($with_local ? $note : '') . "\n";
      }
    }
  }
  return $text;
};
$source = $config_option !== '' ? 'The config was ' . LIVE . ', so run it with `--config` again.' : 'It reads only the code and the exported config.';
$facts_file = "# Project facts\n\n<!-- Written by discover.php --write from the skill drupal-agents-setup. Do not edit by hand, run it again. $source -->\n\n## Checklist\n\n$table" . $print(FALSE);

if ($mode === 'print') {
  echo "# Project facts\n\n## Checklist\n\n$table" . $print(TRUE);
  echo "\n## Review list\n\nRead each item before you propose a rule.\n\n";
  foreach ($review as $index => $item) {
    echo $index + 1 . ". $item\n";
  }
  echo $review ? '' : "Nothing to review.\n";
  exit(0);
}

$old_facts = is_file(FACTS_FILE) ? (string) file_get_contents(FACTS_FILE) : '';
if ($config_option === '' && strpos($old_facts, 'The config was ' . LIVE) !== FALSE) {
  stop('The facts file holds the config of the running site. Export it again and add --config=DIR.');
}
$agents = is_file('AGENTS.md') ? (string) file_get_contents('AGENTS.md') : '';
$from_template = $agents === '';
if ($from_template) {
  $agents = str_replace('[web]/core', $web === '.' ? 'core' : "$web/core", (string) file_get_contents(__DIR__ . '/../assets/AGENTS-TEMPLATE.md'));
}
$starts = substr_count($agents, '<!-- drupal-facts:start');
$ends = substr_count($agents, BLOCK_END);
$start = strpos($agents, '<!-- drupal-facts:start');
$end = strpos($agents, BLOCK_END);
if ($starts !== $ends || $starts > 1 || ($starts === 1 && $end < $start)) {
  stop('AGENTS.md must hold the drupal-facts:start and drupal-facts:end markers once each, in this order. Repair them first.');
}
if ($starts === 1) {
  $new_agents = substr($agents, 0, $start) . $block . substr($agents, $end + strlen(BLOCK_END));
}
else {
  // The file is older than the block. Put it before the first "##" heading.
  $position = preg_match('/^## /m', $agents, $match, PREG_OFFSET_CAPTURE) ? $match[0][1] : strlen($agents);
  $new_agents = rtrim(substr($agents, 0, $position)) . "\n\n$block\n\n" . substr($agents, $position);
}

if ($mode === 'check') {
  $stale = array_keys(array_filter([
    FACTS_FILE => $old_facts !== $facts_file,
    'AGENTS.md' => $from_template || $new_agents !== $agents,
  ]));
  echo $stale ? 'Out of date: ' . implode(', ', $stale) . ". Run discover.php --write.\n" : "The facts match the project.\n";
  exit($stale ? 1 : 0);
}
if (!is_dir(dirname(FACTS_FILE))) {
  mkdir(dirname(FACTS_FILE), 0777, TRUE);
}
foreach ([FACTS_FILE => $facts_file, 'AGENTS.md' => $new_agents] as $file => $content) {
  if (file_put_contents($file, $content) === FALSE) {
    stop("Cannot write $file.");
  }
}
echo 'Wrote ' . FACTS_FILE . ' and ' . ($from_template ? 'a new AGENTS.md' : 'the facts block of AGENTS.md') . ".\n";

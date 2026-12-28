<?php

# $settings['config_sync_directory'] = '../config/old';
$settings['config_sync_directory'] = '../config/shop';
if (getenv('IS_DDEV_PROJECT') === 'true') {
  $config['config_split.config_split.development']['status'] = TRUE;
}
$config['config_split.config_split.no_such_split']['status'] = TRUE;
$config['config_split.config_split.shop_common']['status'] = TRUE;

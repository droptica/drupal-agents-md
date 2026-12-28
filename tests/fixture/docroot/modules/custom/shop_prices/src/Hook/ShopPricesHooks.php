<?php

namespace Drupal\shop_prices\Hook;

use Drupal\Core\Hook\Attribute\Hook;

class ShopPricesHooks {

  #[Hook('node_presave')]
  public function nodePresave(): void {}

  #[Hook('form_node_form_alter')]
  public function formAlter(): void {}

}

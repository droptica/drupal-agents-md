<?php

namespace Drupal\shop_prices\Plugin\QueueWorker;

class PriceImport {

  public function processItem(): void {
    \Drupal::httpClient()->get('https://erp.example.com');
  }

}

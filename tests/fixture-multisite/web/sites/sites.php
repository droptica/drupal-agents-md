<?php

// $sites['old.example.com'] = 'old';
$sites['shop.brands.ddev.site'] = 'shop';
foreach (['jobs'] as $name) {
  $sites["$name.brands.ddev.site"] = $name;
}

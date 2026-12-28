<?php

// $sites['old.example.com'] = 'old';
$sites['shop.brands.ddev.site'] = 'shop';
$host = $_SERVER['HTTP_HOST'] ?? '';
$map = [
  'blog' => ['main' => 'blog.brands.ddev.site'],
];
foreach ($map as $directory => $item) {
  $sites[$item['main']] = $directory;
}
foreach (['jobs'] as $name) {
  $sites["$name.brands.ddev.site"] = $name;
}

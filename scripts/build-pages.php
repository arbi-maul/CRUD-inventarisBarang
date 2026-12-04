<?php

declare(strict_types=1);

define('INVENTORY_PREVIEW', true);

require __DIR__ . '/../app/Inventory.php';
require __DIR__ . '/../app/view_helpers.php';

$items = Inventory::initialItems();
if ($items === []) {
    throw new RuntimeException('Data contoh inventaris kosong.');
}

$pagePreview = true;
$requestedPage = '';
$page = 1;
$perPage = 5;
$total = count($items);
$damaged = count(array_filter($items, static fn (array $item): bool => $item['condition'] === 'Rusak'));
$pages = (int) ceil($total / $perPage);
$offset = 0;
$rows = array_slice($items, 0, $perPage);
$selected = $items[0];
$form = ['code' => '', 'name' => '', 'quantity' => '', 'condition' => ''];
$id = 0;
$loadFailed = false;
$dialog = false;
$sheetUrl = '';
$profile = [];
$notice = '';
$errors = [];
$title = 'Daftar barang';
$demoItemsJson = json_encode($items, JSON_HEX_TAG | JSON_THROW_ON_ERROR);

$root = dirname(__DIR__);
$output = $root . '/dist';
if (!is_dir($output) && !mkdir($output)) {
    throw new RuntimeException('Folder dist tidak bisa dibuat.');
}

ob_start();
require $root . '/app/views/inventory.php';
$html = ob_get_clean();

if (file_put_contents($output . '/index.html', $html) === false
    || !copy($root . '/public/style.css', $output . '/style.css')
    || !copy($root . '/preview/preview.js', $output . '/preview.js')) {
    throw new RuntimeException('Build GitHub Pages gagal.');
}

echo "GitHub Pages siap di dist/\n";

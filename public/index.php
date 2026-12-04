<?php

declare(strict_types=1);

require __DIR__ . '/../app/Inventory.php';
require __DIR__ . '/../app/view_helpers.php';

if (!in_array(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), ['/', '/index.php'], true)) {
    http_response_code(404);
    exit('Halaman tidak ditemukan.');
}

session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$configPath = __DIR__ . '/../app/config.php';
$config = is_file($configPath) ? require $configPath : [];
$inventory = new Inventory($config);

function field(array $input, string $key): string
{
    return is_string($input[$key] ?? null) ? trim($input[$key]) : '';
}

$requestedPage = field($_GET, 'page');
$page = max(1, (int) $requestedPage);
$view = field($_GET, 'view');
$id = max(0, (int) field($_GET, 'id'));
$errors = [];
$draft = null;
$notice = $_SESSION['notice'] ?? '';
unset($_SESSION['notice']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], field($_POST, 'csrf'))) {
        http_response_code(403);
        exit('Sesi formulir tidak valid. Muat ulang halaman.');
    }

    $action = field($_POST, 'action');
    $view = match ($action) {
        'create' => 'tambah',
        'update' => 'ubah',
        'delete' => 'hapus',
        default => '',
    };
    $id = max(0, (int) field($_POST, 'id'));
    $draft = [
        'code' => strtoupper(field($_POST, 'code')),
        'name' => field($_POST, 'name'),
        'quantity' => field($_POST, 'quantity'),
        'condition' => field($_POST, 'condition'),
    ];

    if ($view === '' || ($action !== 'create' && $id === 0)) {
        http_response_code(400);
        exit('Permintaan tidak valid.');
    }
    if ($action !== 'delete') {
        if (!preg_match('/^[A-Z0-9-]{2,20}$/D', $draft['code'])) {
            $errors[] = 'Kode barang harus berisi 2–20 huruf, angka, atau tanda hubung.';
        }
        if ($draft['name'] === '' || mb_strlen($draft['name']) > 100 || str_starts_with($draft['name'], '=')) {
            $errors[] = 'Isi nama barang hingga 100 karakter tanpa awalan tanda sama dengan.';
        }
        if (!preg_match('/^\d{1,7}$/D', $draft['quantity'])) {
            $errors[] = 'Jumlah harus berupa bilangan bulat antara 0 dan 9.999.999.';
        }
        if (!in_array($draft['condition'], ['Baik', 'Rusak'], true)) {
            $errors[] = 'Pilih kondisi barang.';
        }
    }

    if ($errors === []) {
        try {
            $item = $draft;
            $item['quantity'] = (int) $item['quantity'];
            $inventory->save($action, $id, $item);
            $_SESSION['notice'] = match ($action) {
                'create' => 'Barang berhasil ditambahkan.',
                'update' => 'Perubahan barang berhasil disimpan.',
                'delete' => 'Barang berhasil dihapus.',
            };
            header('Location: ' . ($action === 'create' ? '/?page=terakhir' : url($page)), true, 303);
            exit;
        } catch (InventoryError $error) {
            $errors[] = $error->getMessage();
        } catch (Throwable $error) {
            error_log($error->getMessage());
            $errors[] = 'Penyimpanan belum terkonfirmasi. Periksa daftar barang sebelum mencoba kembali.';
        }
    }
}

$loadFailed = false;
try {
    $items = $inventory->all();
} catch (Throwable $error) {
    error_log($error->getMessage());
    http_response_code(503);
    $loadFailed = true;
    $items = [];
}

$total = count($items);
$damaged = count(array_filter($items, static fn (array $item): bool => $item['condition'] === 'Rusak'));
$perPage = 5;
$pages = max(1, (int) ceil($total / $perPage));
$page = $requestedPage === 'terakhir' ? $pages : min($page, $pages);
$offset = ($page - 1) * $perPage;
$rows = array_slice($items, $offset, $perPage);
$selected = null;
if (in_array($view, ['ubah', 'hapus'], true)) {
    foreach ($items as $item) {
        if ((int) $item['id'] === $id) {
            $selected = $item;
            break;
        }
    }
    if ($selected === null) {
        $view = '';
        if (!$loadFailed) {
            $errors[] = 'Barang sudah tidak tersedia.';
        }
    }
}

$dialog = !$loadFailed && in_array($view, ['tambah', 'ubah', 'hapus'], true);
$form = $draft ?? $selected ?? ['code' => '', 'name' => '', 'quantity' => '', 'condition' => ''];
$title = match ($view) {
    'tambah' => 'Tambah barang',
    'ubah' => 'Ubah barang',
    'hapus' => 'Hapus barang',
    default => 'Daftar barang',
};
$pagePreview = false;
$sheetUrl = $inventory->usesSheets() ? ($config['spreadsheet_url'] ?? '') : '';
$profilePath = __DIR__ . '/../app/profile.php';
$profile = is_file($profilePath) ? require $profilePath : [];

require __DIR__ . '/../app/views/inventory.php';

<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($title) ?> | Inventaris Barang</title>
    <meta name="theme-color" content="#f6f4fa">
    <link rel="stylesheet" href="<?= $pagePreview ? 'style.css' : '/style.css?v=6' ?>">
    <?php if ($pagePreview): ?><script src="preview.js" defer></script><?php endif ?>
</head>
<body>
<div class="inventory-page<?= $requestedPage === '' ? ' is-home' : '' ?>" <?= $dialog ? 'inert' : '' ?>>
    <header class="site-header">
        <div class="wrap header-inner">
            <a class="brand" href="<?= $pagePreview ? './' : '/' ?>" aria-label="Inventaris Barang, halaman utama">
                <span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i></span>
                Inventaris
            </a>
            <?php if ($sheetUrl !== '' && !$loadFailed): ?>
                <a class="source" href="<?= h($sheetUrl) ?>" target="_blank" rel="noopener">Google Sheets</a>
            <?php else: ?>
                <span class="source <?= $loadFailed ? 'offline' : '' ?>"><?= $pagePreview ? 'Demo GitHub Pages' : ($loadFailed ? 'Penyimpanan tidak tersedia' : 'Penyimpanan lokal') ?></span>
            <?php endif ?>
        </div>
    </header>
    <main class="wrap main">
        <section class="overview" aria-labelledby="overview-title">
            <div class="overview-intro">
                <h1 id="overview-title">Inventaris Barang</h1>
                <p>Catatan stok dan kondisi barang.</p>
            </div>
            <?php if (!$loadFailed): ?>
                <dl class="stats" aria-label="Ringkasan inventaris">
                    <div class="stat"><dt>Jenis barang</dt><dd><?= $total ?></dd></div>
                    <div class="stat stat-good"><dt>Kondisi baik</dt><dd><?= $total - $damaged ?></dd></div>
                    <div class="stat stat-bad"><dt>Kondisi rusak</dt><dd><?= $damaged ?></dd></div>
                </dl>
            <?php endif ?>
            <?php if ($profile !== []): ?>
                <dl class="identity" aria-label="Identitas mahasiswa">
                    <div><dt>Nama</dt><dd><?= h($profile['name']) ?></dd></div>
                    <div><dt>NIM</dt><dd><?= h($profile['nim']) ?></dd></div>
                    <div><dt>Kelas</dt><dd><?= h($profile['class']) ?></dd></div>
                </dl>
            <?php elseif ($pagePreview): ?>
                <p class="preview-note">Perubahan data tersimpan di browser ini.</p>
                <noscript>Aktifkan JavaScript untuk mengelola data dan membuka halaman berikutnya.</noscript>
            <?php endif ?>
        </section>
        <div class="ledger">
            <?php if ($notice !== ''): ?><p class="message success" role="status"><?= h($notice) ?></p><?php endif ?>
            <?php if ($loadFailed): ?>
                <p class="message error" role="alert">Data inventaris belum bisa dimuat. Periksa penyimpanan dan muat ulang halaman.</p>
            <?php endif ?>
            <?php if (!$dialog && $errors !== []): ?>
                <div class="message error" role="alert"><?php foreach ($errors as $error): ?><div><?= h($error) ?></div><?php endforeach ?></div>
            <?php endif ?>
            <section class="panel" aria-labelledby="list-title">
                <div class="panel-top">
                    <h2 id="list-title">Daftar barang</h2>
                    <?php if (!$loadFailed): ?><a class="button primary" href="<?= h(url($page, 'tambah')) ?>"><span aria-hidden="true">+</span> Tambah barang</a><?php endif ?>
                </div>
                <div class="table-layout">
                    <table role="table" aria-labelledby="list-title">
                        <thead role="rowgroup"><tr role="row">
                            <th scope="col" role="columnheader">ID</th>
                            <th scope="col" role="columnheader">Kode barang</th>
                            <th scope="col" role="columnheader">Nama barang</th>
                            <th scope="col" role="columnheader">Jumlah</th>
                            <th scope="col" role="columnheader">Kondisi</th>
                            <th scope="col" role="columnheader">Aksi</th>
                        </tr></thead>
                        <tbody role="rowgroup">
                        <?php foreach ($rows as $row): ?>
                            <tr class="item-row" role="row">
                                <td class="row-id" role="cell"><span class="mobile-label" aria-hidden="true">ID</span><?= h($row['id']) ?></td>
                                <td class="row-code" role="cell"><span class="mobile-label" aria-hidden="true">Kode</span><span class="code"><?= h($row['code']) ?></span></td>
                                <th class="row-name" scope="row" role="rowheader"><?= h($row['name']) ?></th>
                                <td class="row-count" role="cell"><span class="mobile-label" aria-hidden="true">Jumlah</span><?= h(number_format((int) $row['quantity'], 0, ',', '.')) ?></td>
                                <td class="row-condition" role="cell"><span class="condition <?= $row['condition'] === 'Baik' ? 'good' : 'bad' ?>"><?= h($row['condition']) ?></span></td>
                                <td class="row-actions" role="cell"><div class="actions">
                                    <a class="action action-edit" href="<?= h(url($page, 'ubah', (int) $row['id'])) ?>" aria-label="Ubah <?= h($row['name']) ?>">
                                        <span class="action-icon" aria-hidden="true"></span> Ubah
                                    </a>
                                    <a class="action action-delete" href="<?= h(url($page, 'hapus', (int) $row['id'])) ?>" aria-label="Hapus <?= h($row['name']) ?>">
                                        <span class="action-icon" aria-hidden="true"></span> Hapus
                                    </a>
                                </div></td>
                            </tr>
                        <?php endforeach ?>
                        <?php if ($rows === []): ?><tr role="row"><td class="empty" role="cell" colspan="6"><?= $loadFailed ? 'Data tidak tersedia.' : 'Belum ada barang. Tambahkan barang pertama.' ?></td></tr><?php endif ?>
                        </tbody>
                    </table>
                </div>
                <?php if (!$loadFailed): ?>
                    <div class="panel-footer">
                        <p><?= $total > 0 ? ($offset + 1) . '–' . min($total, $offset + $perPage) . ' dari ' . $total . ' barang' : '0 barang' ?></p>
                        <?php if ($pages > 1): ?>
                            <nav class="pagination" aria-label="Halaman daftar barang">
                                <?php for ($number = 1; $number <= $pages; $number++): ?>
                                    <a href="<?= h(url($number)) ?>" aria-label="Halaman <?= $number ?>" <?= $number === $page ? 'aria-current="page"' : '' ?>><?= $number ?></a>
                                <?php endfor ?>
                            </nav>
                        <?php endif ?>
                    </div>
                <?php endif ?>
            </section>
        </div>
    </main>
</div>
<?php if ($pagePreview): ?>
    <script type="application/json" id="preview-items"><?= $demoItemsJson ?></script>
    <?php foreach (['tambah' => 'Tambah barang', 'ubah' => 'Ubah barang', 'hapus' => 'Hapus barang'] as $view => $title): ?>
        <template id="preview-<?= h($view) ?>">
            <?php require __DIR__ . '/dialog.php'; ?>
        </template>
    <?php endforeach ?>
<?php endif ?>
<?php if ($dialog): ?>
    <?php require __DIR__ . '/dialog.php'; ?>
    <script>
        const dialog = document.querySelector('.dialog');
        const close = dialog.querySelector('.close');
        const form = dialog.querySelector('form');
        const submit = form.querySelector('button[type="submit"]');
        const submitLabel = submit.textContent;
        const overlay = dialog.parentElement;

        async function closeDialog() {
            if (overlay.classList.contains('is-closing')) return;

            overlay.classList.add('is-closing');
            const animations = overlay.getAnimations?.() ?? [];
            await Promise.allSettled(animations.map((animation) => animation.finished));
            location.assign(close.href);
        }

        dialog.addEventListener('click', (event) => {
            if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.altKey || event.shiftKey) return;
            if (!event.target.closest('.close, .dialog-footer .secondary')) return;

            event.preventDefault();
            closeDialog();
        });

        dialog.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') closeDialog();
            if (event.key !== 'Tab') return;

            const controls = dialog.querySelectorAll('a[href], input:not([type="hidden"]), select, button:not(:disabled)');
            const first = controls[0];
            const last = controls[controls.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        });

        form.addEventListener('submit', () => {
            submit.disabled = true;
            submit.textContent = submit.classList.contains('danger') ? 'Menghapus…' : 'Menyimpan…';
        });

        window.addEventListener('pageshow', (event) => {
            if (event.persisted) {
                submit.disabled = false;
                submit.textContent = submitLabel;
                overlay.classList.remove('is-closing');
            }
        });
    </script>
<?php endif ?>
</body>
</html>

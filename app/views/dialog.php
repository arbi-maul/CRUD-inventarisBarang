<div class="overlay">
        <section class="dialog" role="dialog" aria-modal="true" aria-labelledby="dialog-title">
            <header class="dialog-header">
                <h2 id="dialog-title"><?= h($title) ?></h2>
                <a class="close" href="<?= h(url($page)) ?>" aria-label="Tutup">×</a>
            </header>
            <?php if ($errors !== []): ?>
                <div class="message error" role="alert"><?php foreach ($errors as $error): ?><div><?= h($error) ?></div><?php endforeach ?></div>
            <?php endif ?>
            <form action="<?= h(url($page, $view, $id)) ?>" method="post">
                <?php if (!$pagePreview): ?><input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>"><?php endif ?>
                <input type="hidden" name="action" value="<?= match ($view) { 'tambah' => 'create', 'ubah' => 'update', 'hapus' => 'delete' } ?>">
                <?php if ($id > 0): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif ?>
                <?php if ($view === 'hapus'): ?>
                    <p class="delete-copy">Hapus <strong><?= h($selected['name']) ?></strong> (<span class="delete-code"><?= h($selected['code']) ?></span>) dari inventaris? Tindakan ini bersifat permanen.</p>
                <?php else: ?>
                    <div class="form-fields">
                        <?php if ($view === 'ubah'): ?><p class="item-id">ID barang <span><?= h($selected['id']) ?></span></p><?php endif ?>
                        <label>Kode barang <input name="code" value="<?= h($form['code']) ?>" placeholder="Contoh BR021" required minlength="2" maxlength="20" pattern="[A-Za-z0-9\-]{2,20}" autofocus></label>
                        <label>Nama barang <input name="name" value="<?= h($form['name']) ?>" placeholder="Nama barang" required maxlength="100"></label>
                        <div class="form-row">
                            <label>Jumlah <input name="quantity" type="number" value="<?= h($form['quantity']) ?>" placeholder="0" required min="0" max="9999999"></label>
                            <label>Kondisi <select name="condition" required>
                                <option value="">Pilih kondisi</option>
                                <?php foreach (['Baik', 'Rusak'] as $condition): ?>
                                    <option <?= $form['condition'] === $condition ? 'selected' : '' ?>><?= $condition ?></option>
                                <?php endforeach ?>
                            </select></label>
                        </div>
                    </div>
                <?php endif ?>
                <div class="dialog-footer">
                    <a class="button secondary" href="<?= h(url($page)) ?>" <?= $view === 'hapus' ? 'autofocus' : '' ?>>Batal</a>
                    <button class="button <?= $view === 'hapus' ? 'danger' : 'primary' ?>" type="submit"><?= match ($view) { 'tambah' => 'Simpan barang', 'ubah' => 'Simpan perubahan', 'hapus' => 'Hapus barang' } ?></button>
                </div>
            </form>
        </section>
    </div>

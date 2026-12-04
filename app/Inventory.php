<?php

final class InventoryError extends RuntimeException {}

final class Inventory
{
    private ?PDO $db = null;

    public function __construct(private array $config) {}

    public function usesSheets(): bool
    {
        return ($this->config['endpoint'] ?? '') !== '';
    }

    public static function initialItems(): array
    {
        $file = new SplFileObject(__DIR__ . '/../data/barang.csv');
        $file->fgetcsv(',', '"', '');
        $items = [];
        while (($row = $file->fgetcsv(',', '"', '')) !== false && count($row) === 5) {
            [$id, $code, $name, $quantity, $condition] = $row;
            $items[] = ['id' => (int) $id, 'code' => $code, 'name' => $name, 'quantity' => (int) $quantity, 'condition' => $condition];
        }

        return $items;
    }

    public function all(): array
    {
        if ($this->usesSheets()) {
            return $this->callSheets('list');
        }

        return $this->database()->query('SELECT id, code, name, quantity, condition FROM items ORDER BY id')->fetchAll();
    }

    public function save(string $action, int $id, array $item): void
    {
        if ($this->usesSheets()) {
            $this->callSheets($action, ['item' => $item, 'item_id' => $id]);
            return;
        }

        $db = $this->database();
        try {
            if ($action === 'create') {
                $statement = $db->prepare('INSERT INTO items (code, name, quantity, condition) VALUES (:code, :name, :quantity, :condition)');
                $statement->execute($item);
                return;
            }

            if ($action === 'update') {
                $statement = $db->prepare('UPDATE items SET code = :code, name = :name, quantity = :quantity, condition = :condition WHERE id = :id');
                $statement->execute($item + ['id' => $id]);
            } else {
                $statement = $db->prepare('DELETE FROM items WHERE id = ?');
                $statement->execute([$id]);
            }

            if ($statement->rowCount() === 0) {
                throw new InventoryError('Barang sudah tidak tersedia.');
            }
        } catch (PDOException $error) {
            if (($error->errorInfo[1] ?? null) === 19) {
                throw new InventoryError('Kode barang sudah digunakan.');
            }
            throw $error;
        }
    }

    private function database(): PDO
    {
        if ($this->db !== null) {
            return $this->db;
        }

        $db = new PDO('sqlite:' . __DIR__ . '/../data/inventaris.sqlite', options: [
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT => 5,
        ]);
        if ((int) $db->query('PRAGMA user_version')->fetchColumn() === 0) {
            $db->exec('BEGIN IMMEDIATE');
            try {
                if ((int) $db->query('PRAGMA user_version')->fetchColumn() === 0) {
                    $db->exec('CREATE TABLE items (id INTEGER PRIMARY KEY AUTOINCREMENT, code TEXT NOT NULL UNIQUE, name TEXT NOT NULL, quantity INTEGER NOT NULL, condition TEXT NOT NULL)');
                    $insert = $db->prepare('INSERT INTO items VALUES (?, ?, ?, ?, ?)');
                    foreach (self::initialItems() as $item) {
                        $insert->execute(array_values($item));
                    }
                    $db->exec('PRAGMA user_version = 1');
                }
                $db->exec('COMMIT');
            } catch (Throwable $error) {
                $db->exec('ROLLBACK');
                throw $error;
            }
        }

        return $this->db = $db;
    }

    private function callSheets(string $action, array $payload = []): array
    {
        $request = curl_init($this->config['endpoint']);
        curl_setopt_array($request, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload + ['action' => $action, 'token' => $this->config['token']], JSON_THROW_ON_ERROR),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => 25,
        ]);
        $body = curl_exec($request);
        $status = curl_getinfo($request, CURLINFO_RESPONSE_CODE);
        $result = is_string($body) ? json_decode($body, true) : null;
        if ($status !== 200 || !is_array($result) || !isset($result['ok'])) {
            throw new RuntimeException('Respons Google Sheets gagal.');
        }
        if (!$result['ok']) {
            if (isset($result['validation'])) {
                throw new InventoryError($result['validation']);
            }
            throw new RuntimeException('Operasi Google Sheets gagal.');
        }

        return $result['items'] ?? [];
    }
}

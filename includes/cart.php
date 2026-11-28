<?php
declare(strict_types=1);

/**
 * Logika keranjang belanja (modul Anggota 2).
 *
 * Keranjang disimpan di session: $_SESSION['cart'] = [product_id => qty].
 * Harga, stok, dan nama produk SELALU diambil ulang dari tabel products,
 * jadi harga di session tidak bisa dimanipulasi dari browser.
 */

/**
 * @return array<int, int> product_id => qty
 */
function cart_raw(): array
{
    $cart = $_SESSION['cart'] ?? [];

    if (!is_array($cart)) {
        return [];
    }

    $clean = [];
    foreach ($cart as $productId => $qty) {
        $productId = (int) $productId;
        $qty = (int) $qty;

        if ($productId > 0 && $qty > 0) {
            $clean[$productId] = $qty;
        }
    }

    return $clean;
}

/**
 * @param array<int, int> $cart
 */
function cart_save(array $cart): void
{
    $_SESSION['cart'] = $cart;
}

/**
 * Isi keranjang yang sudah digabung dengan data produk terbaru.
 * Produk yang sudah dihapus / stoknya habis otomatis dibuang.
 *
 * @return list<array{id:int, name:string, price:float, stock:int, image_path:?string, qty:int, subtotal:float}>
 */
function cart_items(): array
{
    $cart = cart_raw();

    if ($cart === []) {
        return [];
    }

    $ids = array_keys($cart);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $statement = db()->prepare(
        "SELECT id, name, price, stock, image_path FROM products WHERE id IN ({$placeholders})"
    );
    $statement->execute($ids);

    $products = [];
    foreach ($statement->fetchAll() as $row) {
        $products[(int) $row['id']] = $row;
    }

    $items = [];
    $changed = false;

    foreach ($cart as $productId => $qty) {
        if (!isset($products[$productId])) {
            unset($cart[$productId]);
            $changed = true;
            continue;
        }

        $product = $products[$productId];
        $stock = (int) $product['stock'];

        if ($stock < 1) {
            unset($cart[$productId]);
            $changed = true;
            continue;
        }

        if ($qty > $stock) {
            $qty = $stock;
            $cart[$productId] = $qty;
            $changed = true;
        }

        $price = (float) $product['price'];
        $items[] = [
            'id' => $productId,
            'name' => (string) $product['name'],
            'price' => $price,
            'stock' => $stock,
            'image_path' => $product['image_path'] !== null ? (string) $product['image_path'] : null,
            'qty' => $qty,
            'subtotal' => round($price * $qty, 2),
        ];
    }

    if ($changed) {
        cart_save($cart);
    }

    return $items;
}

/**
 * Tambah produk ke keranjang. Qty otomatis dibatasi jumlah stok.
 *
 * @return int qty akhir di keranjang
 */
function cart_add(int $productId, int $qty = 1): int
{
    if ($productId < 1) {
        throw new InvalidArgumentException('Produk yang dipilih tidak valid.');
    }

    if ($qty < 1) {
        throw new InvalidArgumentException('Jumlah produk minimal 1.');
    }

    $statement = db()->prepare('SELECT stock FROM products WHERE id = :id');
    $statement->execute(['id' => $productId]);
    $product = $statement->fetch();

    if ($product === false) {
        throw new InvalidArgumentException('Produk tidak ditemukan.');
    }

    $stock = (int) $product['stock'];
    if ($stock < 1) {
        throw new InvalidArgumentException('Stok produk ini sedang habis.');
    }

    $cart = cart_raw();
    $newQty = min(($cart[$productId] ?? 0) + $qty, $stock);
    $cart[$productId] = $newQty;
    cart_save($cart);

    return $newQty;
}

/**
 * Ubah jumlah. Qty 0 atau kurang berarti hapus item.
 */
function cart_update(int $productId, int $qty): void
{
    if ($productId < 1) {
        throw new InvalidArgumentException('Produk yang dipilih tidak valid.');
    }

    $cart = cart_raw();

    if (!array_key_exists($productId, $cart)) {
        return;
    }

    if ($qty < 1) {
        unset($cart[$productId]);
        cart_save($cart);

        return;
    }

    $statement = db()->prepare('SELECT stock FROM products WHERE id = :id');
    $statement->execute(['id' => $productId]);
    $product = $statement->fetch();

    if ($product === false || (int) $product['stock'] < 1) {
        unset($cart[$productId]);
        cart_save($cart);

        return;
    }

    $cart[$productId] = min($qty, (int) $product['stock']);
    cart_save($cart);
}

function cart_remove(int $productId): void
{
    $cart = cart_raw();
    unset($cart[$productId]);
    cart_save($cart);
}

function cart_clear(): void
{
    unset($_SESSION['cart']);
}

/**
 * @param list<array{subtotal: float}> $items
 */
function cart_total(array $items): float
{
    $total = 0.0;
    foreach ($items as $item) {
        $total += (float) $item['subtotal'];
    }

    return round($total, 2);
}

function cart_count(): int
{
    $count = 0;
    foreach (cart_items() as $item) {
        $count += (int) $item['qty'];
    }

    return $count;
}

/**
 * Tombol "Tambah ke Keranjang" siap pakai untuk halaman katalog/detail
 * produk milik anggota 1. Cukup panggil:
 *
 *   require_once __DIR__ . '/includes/app.php';
 *   require_once __DIR__ . '/includes/cart.php';
 *   echo cart_add_form($product['id'], (int) $product['stock']);
 *
 * Form mengirim POST ke cart.php (action=add).
 */
function cart_add_form(
    int $productId,
    int $stock,
    string $buttonClass = 'btn btn-primary',
    string $actionUrl = 'cart.php',
    string $label = 'Tambah ke Keranjang'
): string {
    $token = e(csrf_token());

    if ($stock < 1) {
        return '<button type="button" class="' . e($buttonClass) . '" disabled>Stok Habis</button>';
    }

    return '<form method="post" action="' . e($actionUrl) . '" class="d-inline">'
        . '<input type="hidden" name="csrf_token" value="' . $token . '">'
        . '<input type="hidden" name="action" value="add">'
        . '<input type="hidden" name="product_id" value="' . e($productId) . '">'
        . '<input type="hidden" name="qty" value="1">'
        . '<button type="submit" class="' . e($buttonClass) . '">' . e($label) . '</button>'
        . '</form>';
}

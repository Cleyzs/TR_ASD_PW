<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'app.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'cart.php';

require_user();

$categoryId = null;
if (isset($_GET['kategori']) && is_string($_GET['kategori'])) {
    $validatedCategoryId = filter_var($_GET['kategori'], FILTER_VALIDATE_INT);
    if ($validatedCategoryId !== false && $validatedCategoryId > 0) {
        $categoryId = $validatedCategoryId;
    }
}

$search = '';
if (isset($_GET['q']) && is_string($_GET['q'])) {
    $candidate = trim($_GET['q']);
    if (mb_strlen($candidate) <= 100) {
        $search = $candidate;
    }
}
$searchQuery = $search !== '' ? 'q=' . rawurlencode($search) . '&' : '';

$categoryStatement = db()->prepare(
    'SELECT c.id, c.name, COUNT(p.id) AS product_count
     FROM categories c
     LEFT JOIN products p ON p.category_id = c.id
     GROUP BY c.id, c.name
     ORDER BY c.name'
);
$categoryStatement->execute();
$categories = $categoryStatement->fetchAll();

$sql = 'SELECT p.id, p.name, p.description, p.price, p.stock, p.image_path,
               c.name AS category_name
        FROM products p
        INNER JOIN categories c ON c.id = p.category_id';
$conditions = [];
$parameters = [];
if ($categoryId !== null) {
    $conditions[] = 'c.id = :category_id';
    $parameters['category_id'] = $categoryId;
}
if ($search !== '') {
    $conditions[] = "p.name LIKE :search_name ESCAPE '!'";
    $parameters['search_name'] = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search) . '%';
}
if ($conditions !== []) {
    $sql .= ' WHERE ' . implode(' AND ', $conditions);
}
$sql .= ' ORDER BY p.created_at DESC, p.id DESC';

$productStatement = db()->prepare($sql);
$productStatement->execute($parameters);
$products = $productStatement->fetchAll();
$featuredProduct = $products[0] ?? null;

$pageTitle = 'Katalog Produk';
require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'header.php';
?>
<section class="catalog-hero" aria-labelledby="hero-title">
    <div class="catalog-hero-copy">
        <p class="eyebrow">Cita rasa dari usaha lokal</p>
        <h1 id="hero-title">Temukan rasa rumah, <span>dibuat dengan perhatian.</span></h1>
        <p class="hero-description">
            Hati-hati naruh di meja ruang tamu, tahu-tahu tinggal remahnya.
        </p>
        <a class="btn btn--primary btn--lg" href="#katalog">Jelajahi katalog <span aria-hidden="true">&rarr;</span></a>
    </div>
    <div class="catalog-hero-image">
        <?php if ($featuredProduct !== null && $featuredProduct['image_path'] !== null): ?>
            <img src="uploads/products/<?= e($featuredProduct['image_path']) ?>"
                 alt="<?= e($featuredProduct['name']) ?>"
                 onerror="var p = this.parentElement; this.remove(); p.classList.add('is-image-missing');">
            <span class="hero-image-caption">Pilihan untuk hari ini</span>
        <?php else: ?>
            <div class="hero-art" role="img"
                 aria-label="Ilustrasi semangkuk makanan hangat beruap dengan sumpit">
                <svg class="hero-art__drawing" viewBox="0 0 420 315" aria-hidden="true" focusable="false">
                    <!-- Bayangan mangkuk di meja -->
                    <ellipse class="hero-art__shadow" cx="210" cy="290" rx="112" ry="10"/>

                    <!-- Uap hangat -->
                    <path class="hero-art__steam" d="M166 98 C146 78 180 62 162 40"/>
                    <path class="hero-art__steam" d="M210 94 C190 72 224 56 206 34"/>
                    <path class="hero-art__steam" d="M254 98 C234 78 268 62 250 40"/>

                    <!-- Sumpit, ujungnya masuk ke mangkuk -->
                    <g class="hero-art__sticks">
                        <rect x="300" y="55" width="8" height="150" rx="4" transform="rotate(24 304 130)"/>
                        <rect x="284" y="62" width="8" height="150" rx="4" transform="rotate(24 288 137)"/>
                    </g>

                    <!-- Badan mangkuk -->
                    <path class="hero-art__bowl" d="M118 182 C118 250 156 286 210 286 C264 286 302 250 302 182 Z"/>

                    <!-- Nasi yang menggunung -->
                    <path class="hero-art__rice" d="M130 182 C130 138 162 112 210 112 C258 112 290 138 290 182 Z"/>

                    <!-- Bibir mangkuk -->
                    <ellipse class="hero-art__rim" cx="210" cy="182" rx="97" ry="14"/>

                    <!-- Telur dan irisan daun -->
                    <circle class="hero-art__egg" cx="180" cy="162" r="15"/>
                    <circle class="hero-art__yolk" cx="180" cy="162" r="7"/>
                    <rect class="hero-art__herb" x="232" y="150" width="14" height="4" rx="2"
                          transform="rotate(-18 239 152)"/>
                    <rect class="hero-art__herb" x="242" y="162" width="12" height="4" rx="2"
                          transform="rotate(12 248 164)"/>

                    <!-- Cabai sebagai aksen sambal -->
                    <path class="hero-art__chili" d="M330 258 C340 244 368 240 382 248 C384 258 376 268 362 271 C348 274 336 268 330 258 Z"/>
                    <path class="hero-art__chili-stem" d="M332 252 C326 244 328 236 336 232"/>
                </svg>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="catalog-section" id="katalog" aria-labelledby="catalog-title">
    <div class="section-heading">
        <div>
            <p class="eyebrow">Menu pilihan</p>
            <h2 id="catalog-title">Katalog produk</h2>
        </div>
        <?php if ($products !== []): ?>
            <p class="catalog-result-count"><?= e(count($products)) ?> produk</p>
        <?php endif; ?>
    </div>

    <form class="catalog-search" method="get" action="index.php" role="search">
        <?php if ($categoryId !== null): ?>
            <input type="hidden" name="kategori" value="<?= e($categoryId) ?>">
        <?php endif; ?>
        <label class="visually-hidden" for="cari-produk">Cari nama</label>
        <input class="input catalog-search__input" id="cari-produk" name="q" type="search"
               value="<?= e($search) ?>" maxlength="100"
               placeholder="Cari nama...">
        <button class="btn btn--primary" type="submit">Cari</button>
        <?php if ($search !== ''): ?>
            <a class="btn btn--outline" href="index.php<?= $categoryId !== null ? '?kategori=' . e($categoryId) : '' ?>">Reset</a>
        <?php endif; ?>
    </form>

    <?php if ($categories !== []): ?>
        <nav class="category-list" aria-label="Filter kategori produk">
            <a class="category-chip<?= $categoryId === null ? ' is-active' : '' ?>"
               href="index.php<?= $search !== '' ? '?' . e(rtrim($searchQuery, '&')) : '' ?>">Semua</a>
            <?php foreach ($categories as $category): ?>
                <a class="category-chip<?= $categoryId === (int) $category['id'] ? ' is-active' : '' ?>"
                   href="index.php?<?= e($searchQuery) ?>kategori=<?= e($category['id']) ?>">
                    <?= e($category['name']) ?>
                    <span><?= e($category['product_count']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>

    <?php if ($products === []): ?>
        <div class="empty-state">
            <span class="empty-state__mark" aria-hidden="true"></span>
            <h3><?= $search !== '' ? 'Produk tidak ditemukan' : ($categoryId === null ? 'Katalog masih disiapkan' : 'Belum ada produk di kategori ini') ?></h3>
            <p>
                <?php if ($search !== ''): ?>
                    Tidak ada produk yang cocok dengan &ldquo;<?= e($search) ?>&rdquo;. Coba kata kunci lain.
                <?php elseif ($categoryId === null): ?>
                    Produk akan tampil di sini setelah tersedia.
                <?php else: ?>
                    Coba pilih kategori lain untuk melihat produk yang tersedia.
                <?php endif; ?>
            </p>
            <?php if ($search !== '' || $categoryId !== null): ?>
                <a class="btn btn--outline" href="index.php">Lihat semua produk</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="product-grid">
            <?php foreach ($products as $product): ?>
                    <article class="product-card<?= (int) $product['stock'] < 1 ? ' product-card--soldout' : '' ?>">
                        <a class="product-card-image" href="detail_product.php?id=<?= e($product['id']) ?>">
                            <?php if ($product['image_path'] !== null): ?>
                                <img src="uploads/products/<?= e($product['image_path']) ?>"
                                     alt="<?= e($product['name']) ?>" loading="lazy"
                                     onerror="var p = this.parentElement; this.remove(); p.classList.add('is-image-missing');">
                            <?php else: ?>
                                <span class="product-image-placeholder" aria-hidden="true">MAKANAN</span>
                                <span class="visually-hidden">Gambar <?= e($product['name']) ?> belum tersedia</span>
                            <?php endif; ?>
                            <?php if ((int) $product['stock'] < 1): ?>
                                <span class="stock-label">Stok habis</span>
                            <?php endif; ?>
                        </a>
                        <div class="product-card-body">
                            <p class="product-category"><?= e($product['category_name']) ?></p>
                            <h3>
                                <a href="detail_product.php?id=<?= e($product['id']) ?>">
                                    <?= e($product['name']) ?>
                                </a>
                            </h3>
                            <p class="product-description"><?= e($product['description']) ?></p>
                            <div class="product-card-bottom">
                                <span class="product-price"><?= e(rupiah($product['price'])) ?></span>
                                <a class="product-detail-link" href="detail_product.php?id=<?= e($product['id']) ?>">
                                    Lihat detail <span aria-hidden="true">&rarr;</span>
                                </a>
                            </div>
                            <div class="product-card-cart">
                                <?= cart_add_form(
                                    (int) $product['id'],
                                    (int) $product['stock'],
                                    'btn btn--primary btn--sm btn--block'
                                ) ?>
                            </div>
                        </div>
                    </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'footer.php'; ?>

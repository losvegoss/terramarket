<?php
function get_categories(): array
{
    static $cache = null;
    if ($cache === null) {
        $cache = db()->query('SELECT id, name, slug FROM categories ORDER BY id')->fetchAll();
    }
    return $cache;
}

function category_id_from_slug(string $slug): ?int
{
    foreach (get_categories() as $c) {
        if ($c['slug'] === $slug) {
            return (int) $c['id'];
        }
    }
    return null;
}

function category_cover_image(int $categoryId): ?string
{
    $st = db()->prepare('SELECT image FROM products WHERE category_id = ? AND is_active = 1 ORDER BY id LIMIT 1');
    $st->execute([$categoryId]);
    $img = $st->fetchColumn();
    return $img === false ? null : (string) $img;
}

function catalog_where(?int $categoryId, string $q, bool $onlyActive): array
{
    $where  = [];
    $params = [];
    if ($onlyActive) {
        $where[] = 'p.is_active = 1';
    }
    if ($categoryId !== null) {
        $where[]  = 'p.category_id = ?';
        $params[] = $categoryId;
    }
    if ($q !== '') {
        $where[]  = "p.name LIKE ? ESCAPE '|'";
        $params[] = '%' . like_escape($q) . '%';
    }
    return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $params];
}

function catalog_count(?int $categoryId, string $q, bool $onlyActive): int
{
    [$whereSql, $params] = catalog_where($categoryId, $q, $onlyActive);
    $st = db()->prepare('SELECT COUNT(*) FROM products p' . $whereSql);
    $st->execute($params);
    return (int) $st->fetchColumn();
}

function catalog_list(?int $categoryId, string $q, bool $onlyActive, int $limit, int $offset): array
{
    [$whereSql, $params] = catalog_where($categoryId, $q, $onlyActive);
    $sql = 'SELECT p.id, p.name, p.price, p.stock, p.image, p.is_active, p.is_featured, p.created_at, '
         . 'c.name AS category_name, c.slug AS category_slug '
         . 'FROM products p JOIN categories c ON c.id = p.category_id' . $whereSql
         . ' ORDER BY p.created_at DESC, p.id DESC LIMIT ' . max(1, $limit) . ' OFFSET ' . max(0, $offset);
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

function product_find(int $id, bool $onlyActive = true): ?array
{
    $sql = 'SELECT p.id, p.category_id, p.name, p.description, p.price, p.stock, p.image, p.is_active, p.is_featured, '
         . 'c.name AS category_name, c.slug AS category_slug '
         . 'FROM products p JOIN categories c ON c.id = p.category_id WHERE p.id = ?'
         . ($onlyActive ? ' AND p.is_active = 1' : '') . ' LIMIT 1';
    $st = db()->prepare($sql);
    $st->execute([$id]);
    $row = $st->fetch();
    return $row ?: null;
}

function products_featured(int $limit): array
{
    $sql = 'SELECT p.id, p.name, p.price, p.stock, p.image, c.name AS category_name '
         . 'FROM products p JOIN categories c ON c.id = p.category_id '
         . 'WHERE p.is_active = 1 AND p.is_featured = 1 ORDER BY p.created_at DESC, p.id DESC LIMIT ' . max(1, $limit);
    return db()->query($sql)->fetchAll();
}

function products_latest(int $limit): array
{
    $sql = 'SELECT p.id, p.name, p.price, p.stock, p.image, c.name AS category_name '
         . 'FROM products p JOIN categories c ON c.id = p.category_id '
         . 'WHERE p.is_active = 1 ORDER BY p.created_at DESC, p.id DESC LIMIT ' . max(1, $limit);
    return db()->query($sql)->fetchAll();
}

function input_flag(array $in, string $key): int
{
    if (!isset($in[$key]) || is_array($in[$key])) {
        return 0;
    }
    return in_array($in[$key], [1, '1', true, 'true', 'on'], true) ? 1 : 0;
}

function product_save(?int $id, array $in, ?array $imageFile): int
{
    $name = input_str($in, 'name', 150);
    if (mb_strlen($name) < 3) {
        throw new AppException('Nama produk minimal 3 karakter.');
    }

    $categoryId = input_int($in, 'category_id');
    $validIds = array_map(static fn($c) => (int) $c['id'], get_categories());
    if ($categoryId === null || !in_array($categoryId, $validIds, true)) {
        throw new AppException('Kategori produk tidak valid.');
    }

    $price = input_int($in, 'price', 1, 100000000);
    if ($price === null) {
        throw new AppException('Harga harus berupa angka bulat antara Rp1 dan Rp100.000.000.');
    }
    $stock = input_int($in, 'stock', 0, 100000);
    if ($stock === null) {
        throw new AppException('Stok harus berupa angka bulat antara 0 dan 100.000.');
    }
    $description = input_str($in, 'description', 3000, true);
    if (mb_strlen($description) < 10) {
        throw new AppException('Deskripsi produk minimal 10 karakter.');
    }
    $isActive   = input_flag($in, 'is_active');
    $isFeatured = input_flag($in, 'is_featured');

    $hasNewImage = $imageFile !== null && ($imageFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    $oldImage = null;
    if ($id !== null) {
        $existing = product_find($id, false);
        if ($existing === null) {
            throw new AppException('Produk tidak ditemukan.', 404);
        }
        $oldImage = $existing['image'];
    } elseif (!$hasNewImage) {
        throw new AppException('Gambar produk wajib diunggah.');
    }

    $newImage = null;
    if ($hasNewImage) {
        $newImage = save_uploaded_image($imageFile, UPLOAD_JPEG_PNG, (int) cfg('max_product_image_bytes'), 'products');
    }

    try {
        if ($id === null) {
            $st = db()->prepare(
                'INSERT INTO products (category_id, name, description, price, stock, is_featured, image, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $st->execute([$categoryId, $name, $description, $price, $stock, $isFeatured, $newImage, $isActive]);
            $id = (int) db()->lastInsertId();
        } else {
            $st = db()->prepare(
                'UPDATE products SET category_id = ?, name = ?, description = ?, price = ?, stock = ?, is_featured = ?, '
                . 'image = ?, is_active = ? WHERE id = ?'
            );
            $st->execute([$categoryId, $name, $description, $price, $stock, $isFeatured, $newImage ?? $oldImage, $isActive, $id]);
        }
    } catch (Throwable $e) {
        delete_uploaded_file('products', $newImage);
        throw $e;
    }

    if ($newImage !== null && $oldImage !== null && $oldImage !== $newImage) {
        delete_uploaded_file('products', $oldImage);
    }
    return $id;
}

function product_delete(int $id): void
{
    $product = product_find($id, false);
    if ($product === null) {
        throw new AppException('Produk tidak ditemukan.', 404);
    }
    $st = db()->prepare('DELETE FROM products WHERE id = ?');
    $st->execute([$id]);
    delete_uploaded_file('products', $product['image']);
}

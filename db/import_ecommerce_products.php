<?php
// Import products from ecommerce/index.html into the database
// Usage: php db/import_ecommerce_products.php

require_once __DIR__ . '/../api/db.php';

function inferCategoryId(string $imagePath, string $name): int {
	$imagePath = strtolower($imagePath);
	$name = strtolower($name);
	if (strpos($imagePath, 'clothes') !== false || strpos($imagePath, 'shirt') !== false || strpos($name, 'shirt') !== false || strpos($name, 'skirt') !== false || strpos($name, 'jacket') !== false || strpos($name, 'top') !== false) {
		return 2; // Clothing
	}
	if (strpos($imagePath, 'sports') !== false || strpos($imagePath, 'shoe') !== false || strpos($name, 'shoe') !== false || strpos($name, 'trek') !== false || strpos($name, 'running') !== false) {
		return 3; // Footwear
	}
	if (strpos($imagePath, 'watch') !== false) {
		return 4; // Watches
	}
	if (strpos($imagePath, 'jewellery') !== false || strpos($name, 'ring') !== false || strpos($name, 'necklace') !== false || strpos($name, 'earring') !== false || strpos($imagePath, 'belt') !== false || strpos($imagePath, 'perfume') !== false || strpos($imagePath, 'shampoo') !== false) {
		return 7; // Accessories
	}
	if (strpos($imagePath, 'bag') !== false) {
		return 6; // Bags
	}
	if (strpos($imagePath, 'electronics') !== false) {
		return 1; // Electronics
	}
	return 1; // Default
}

function upsertProduct(array $p): void {
	$sql = 'SELECT id FROM products WHERE name = ? OR image_url = ? LIMIT 1';
	$stmt = pdo()->prepare($sql);
	$stmt->execute([$p['name'], $p['image_url']]);
	$existing = $stmt->fetch();
	if ($existing) {
		return;
	}
	$ins = pdo()->prepare('INSERT INTO products (category_id, name, description, price, stock_quantity, image_url) VALUES (?,?,?,?,?,?)');
	$ins->execute([$p['category_id'], $p['name'], $p['description'], $p['price'], $p['stock_quantity'], $p['image_url']]);
}

$htmlPath = __DIR__ . '/../ecommerce/index.html';
$html = file_get_contents($htmlPath);
if ($html === false) {
	fwrite(STDERR, "Failed to read ecommerce/index.html\n");
	exit(1);
}

// Regex to capture product img src, alt text (name), and nearest price in <p class="price">$xx.xx</p>
$pattern = '/<img[^>]+src=\"(\.\/assets\/images\/products\/[^\"]+)\"[^>]*alt=\"([^\"]+)\"[\s\S]*?<p\s+class=\"price\">\$([0-9]+\.[0-9]{2})<\/p>/i';
if (!preg_match_all($pattern, $html, $matches, PREG_SET_ORDER)) {
	echo "No products matched.\n";
	exit(0);
}

$inserted = 0;
$seen = [];
foreach ($matches as $m) {
	$image = $m[1];
	$name = trim(html_entity_decode($m[2]));
	$price = (float)$m[3];
	$key = strtolower($image . '|' . $name);
	if (isset($seen[$key])) continue;
	$seen[$key] = true;

	$categoryId = inferCategoryId($image, $name);
	$product = [
		'category_id' => $categoryId,
		'name' => $name,
		'description' => '',
		'price' => $price,
		'stock_quantity' => 50,
		'image_url' => $image,
	];
	upsertProduct($product);
	$inserted++;
}

echo "Imported/ensured $inserted products.\n";



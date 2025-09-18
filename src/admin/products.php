<?php
session_start();
require_once __DIR__ . '/../../api/db.php';
require_once __DIR__ . '/../../api/security.php';

// Check if user is logged in and is admin
if (!is_logged_in() || !is_admin()) {
    header('Location: ../../index.php');
    exit();
}

function esc($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// Handle product actions
$message = '';
$error = '';

// Delete product
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $stmt = pdo()->prepare("DELETE FROM products WHERE id = ?");
    if ($stmt->execute([$_GET['delete']])) {
        $message = "Product deleted successfully";
    } else {
        $error = "Failed to delete product";
    }
}

// Add/Edit product
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $description = $_POST['description'] ?? '';
    $price = (float)($_POST['price'] ?? 0);
    $stock = (int)($_POST['stock'] ?? 0);
    $category_id = (int)($_POST['category_id'] ?? 0);
    $image_url = $_POST['image_url'] ?? '';

    if (empty($name) || $price <= 0 || $category_id <= 0) {
        $error = "Please fill all required fields";
    } else {
        if (isset($_POST['id']) && is_numeric($_POST['id'])) {
            // Update existing product
            $stmt = pdo()->prepare("UPDATE products SET name = ?, description = ?, price = ?, stock_quantity = ?, category_id = ?, image_url = ? WHERE id = ?");
            if ($stmt->execute([$name, $description, $price, $stock, $category_id, $image_url, $_POST['id']])) {
                $message = "Product updated successfully";
            } else {
                $error = "Failed to update product";
            }
        } else {
            // Add new product
            $stmt = pdo()->prepare("INSERT INTO products (name, description, price, stock_quantity, category_id, image_url) VALUES (?, ?, ?, ?, ?, ?)");
            if ($stmt->execute([$name, $description, $price, $stock, $category_id, $image_url])) {
                $message = "Product added successfully";
            } else {
                $error = "Failed to add product";
            }
        }
    }
}

// Get all products with category names
$products = pdo()->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC")->fetchAll();

// Get all categories for dropdown
$categories = pdo()->query("SELECT id, name FROM categories ORDER BY name")->fetchAll();

// Get product statistics
$product_stats = [
    'total_products' => pdo()->query("SELECT COUNT(*) as count FROM products")->fetch()['count'] ?? 0,
    'low_stock' => pdo()->query("SELECT COUNT(*) as count FROM products WHERE stock_quantity <= 5 AND stock_quantity > 0")->fetch()['count'] ?? 0,
    'out_of_stock' => pdo()->query("SELECT COUNT(*) as count FROM products WHERE stock_quantity = 0")->fetch()['count'] ?? 0,
    'total_categories' => pdo()->query("SELECT COUNT(*) as count FROM categories")->fetch()['count'] ?? 0,
];

// Get product for editing if ID is provided
$edit_product = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $stmt = pdo()->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $edit_product = $stmt->fetch();
}
?><?php $activePage = 'products'; include __DIR__ . '/includes/layout.php'; ?>

<div class="container-fluid py-4">

    <!-- Page Heading -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4">
        <h1 class="h3 mb-3 mb-md-0 text-gray-800"><i class="fas fa-box me-2"></i>Product Management</h1>
        <div class="btn-group w-100 w-md-auto">
            <button onclick="window.location.reload(); return false;" class="btn btn-outline-primary btn-sm">
                <i class="fas fa-sync me-2"></i><span class="d-none d-sm-inline">Refresh Data</span>
            </button>
            <button onclick="showAddProductForm()" class="btn btn-primary btn-sm">
                <i class="fas fa-plus me-2"></i><span class="d-none d-sm-inline">Add Product</span>
            </button>
        </div>
    </div>

    <?php if ($message): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <strong>Success!</strong> <?php echo esc($message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php endif; ?>

    <?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <strong>Error!</strong> <?php echo esc($error); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php endif; ?>

    <!-- Product Statistics -->
    <div class="row mb-4">
        <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
            <div class="card stats-card h-100 border-0 shadow-sm">
                <div class="card-body d-flex align-items-center p-4">
                    <div class="flex-grow-1">
                        <div class="text-muted small text-uppercase fw-bold mb-2">Total Products</div>
                        <div class="h3 mb-1 fw-bold text-primary"><?php echo esc(number_format($product_stats['total_products'])); ?></div>
                        <div class="text-muted small">All products</div>
                    </div>
                    <div class="bg-primary bg-opacity-10 rounded-circle p-3">
                        <i class="fas fa-box fa-2x text-primary"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
            <div class="card stats-card h-100 border-0 shadow-sm">
                <div class="card-body d-flex align-items-center p-4">
                    <div class="flex-grow-1">
                        <div class="text-muted small text-uppercase fw-bold mb-2">Low Stock</div>
                        <div class="h3 mb-1 fw-bold text-warning"><?php echo esc(number_format($product_stats['low_stock'])); ?></div>
                        <div class="text-muted small">≤ 5 items remaining</div>
                    </div>
                    <div class="bg-warning bg-opacity-10 rounded-circle p-3">
                        <i class="fas fa-exclamation-triangle fa-2x text-warning"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
            <div class="card stats-card h-100 border-0 shadow-sm">
                <div class="card-body d-flex align-items-center p-4">
                    <div class="flex-grow-1">
                        <div class="text-muted small text-uppercase fw-bold mb-2">Out of Stock</div>
                        <div class="h3 mb-1 fw-bold text-danger"><?php echo esc(number_format($product_stats['out_of_stock'])); ?></div>
                        <div class="text-muted small">No inventory</div>
                    </div>
                    <div class="bg-danger bg-opacity-10 rounded-circle p-3">
                        <i class="fas fa-times-circle fa-2x text-danger"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
            <div class="card stats-card h-100 border-0 shadow-sm">
                <div class="card-body d-flex align-items-center p-4">
                    <div class="flex-grow-1">
                        <div class="text-muted small text-uppercase fw-bold mb-2">Categories</div>
                        <div class="h3 mb-1 fw-bold text-info"><?php echo esc(number_format($product_stats['total_categories'])); ?></div>
                        <div class="text-muted small">Product categories</div>
                    </div>
                    <div class="bg-info bg-opacity-10 rounded-circle p-3">
                        <i class="fas fa-tags fa-2x text-info"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Product Form -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0"><?php echo $edit_product ? 'Edit Product' : 'Add New Product'; ?></h5>
        </div>
        <div class="card-body">
            <form method="post" onsubmit="return validateProductForm();">
                <?php if ($edit_product): ?>
                    <input type="hidden" name="id" value="<?php echo esc($edit_product['id']); ?>" />
                <?php endif; ?>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="name" class="form-label">Product Name *</label>
                        <input type="text" class="form-control" id="name" name="name" value="<?php echo esc($edit_product['name'] ?? ''); ?>" required />
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="price" class="form-label">Price *</label>
                        <input type="number" class="form-control" id="price" step="0.01" min="0" name="price" value="<?php echo esc($edit_product['price'] ?? ''); ?>" required />
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="stock" class="form-label">Stock Quantity</label>
                        <input type="number" class="form-control" id="stock" min="0" name="stock" value="<?php echo esc($edit_product['stock_quantity'] ?? '0'); ?>" />
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="category_id" class="form-label">Category *</label>
                        <select class="form-control" id="category_id" name="category_id" required>
                            <option value="">Select category</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo esc($cat['id']); ?>" <?php echo (isset($edit_product['category_id']) && (int)$edit_product['category_id'] === (int)$cat['id']) ? 'selected' : ''; ?>>
                                    <?php echo esc($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12 mb-3">
                        <label for="image_url" class="form-label">Image URL</label>
                        <input type="url" class="form-control" id="image_url" name="image_url" value="<?php echo esc($edit_product['image_url'] ?? ''); ?>" placeholder="https://example.com/image.jpg" />
                    </div>

                    <div class="col-12 mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="4" placeholder="Enter product description..."><?php echo esc($edit_product['description'] ?? ''); ?></textarea>
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <button class="btn btn-primary" type="submit">
                        <i class="fas fa-save me-2"></i><?php echo $edit_product ? 'Save Changes' : 'Add Product'; ?>
                    </button>
                    <?php if ($edit_product): ?>
                        <a class="btn btn-secondary" href="products.php">
                            <i class="fas fa-times me-2"></i>Cancel
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Products Table -->
    <div class="card">
        <div class="card-header d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
            <h5 class="mb-0">All Products</h5>
            <div class="input-group w-100" style="max-width: 300px;">
                <span class="input-group-text"><i class="fas fa-search"></i></span>
                <input type="text" class="form-control" id="productSearch" placeholder="Search products...">
            </div>
        </div>
        <div class="card-body">
            <?php if (empty($products)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">No products found</h5>
                    <p class="text-muted">Start by adding your first product to the catalog.</p>
                    <button onclick="showAddProductForm()" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>Add First Product
                    </button>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th class="d-none d-sm-table-cell">ID</th>
                                <th class="d-none d-md-table-cell">Image</th>
                                <th>Name</th>
                                <th class="d-none d-lg-table-cell">Category</th>
                                <th>Price</th>
                                <th class="d-none d-md-table-cell">Stock</th>
                                <th class="d-none d-sm-table-cell">Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($products as $p):
                          $stock_quantity = (int)($p['stock_quantity'] ?? 0);
                          $stock_class = $stock_quantity === 0 ? 'badge bg-danger' : ($stock_quantity <= 5 ? 'badge bg-warning text-dark' : 'badge bg-success');
                          $stock_text = $stock_quantity === 0 ? 'Out of Stock' : ($stock_quantity <= 5 ? 'Low Stock' : 'In Stock');
                        ?>
                            <tr>
                                <td class="d-none d-sm-table-cell"><code><?php echo esc($p['id']); ?></code></td>
                                <td class="d-none d-md-table-cell">
                                    <?php if (!empty($p['image_url'])): ?>
                                        <img src="<?php echo esc($p['image_url']); ?>" alt="<?php echo esc($p['name']); ?>" class="rounded" style="width: 48px; height: 48px; object-fit: cover;" />
                                    <?php else: ?>
                                        <div class="bg-light rounded d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                                            <i class="fas fa-image text-muted"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div>
                                        <strong><?php echo esc($p['name']); ?></strong>
                                        <?php if (!empty($p['description'])): ?>
                                            <br><small class="text-muted d-none d-sm-block"><?php echo esc(substr($p['description'], 0, 50)) . (strlen($p['description']) > 50 ? '...' : ''); ?></small>
                                        <?php endif; ?>
                                        <div class="d-sm-none mt-1">
                                            <small class="text-muted">ID: <?php echo esc($p['id']); ?> | $<?php echo esc(number_format($p['price'] ?? 0, 2)); ?> | <?php echo esc($stock_quantity); ?> in stock</small>
                                        </div>
                                    </div>
                                </td>
                                <td class="d-none d-lg-table-cell">
                                    <span class="badge bg-secondary"><?php echo esc($p['category_name'] ?? 'Uncategorized'); ?></span>
                                </td>
                                <td>
                                    <strong class="text-success">$<?php echo esc(number_format($p['price'] ?? 0, 2)); ?></strong>
                                </td>
                                <td class="d-none d-md-table-cell">
                                    <span class="fw-bold"><?php echo esc($stock_quantity); ?></span>
                                </td>
                                <td class="d-none d-sm-table-cell">
                                    <span class="<?php echo $stock_class; ?>"><?php echo $stock_text; ?></span>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a class="btn btn-outline-primary" href="products.php?edit=<?php echo (int)$p['id']; ?>" title="Edit Product">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a class="btn btn-outline-danger" href="products.php?delete=<?php echo (int)$p['id']; ?>" onclick="return confirmDelete(<?php echo (int)$p['id']; ?>, '<?php echo esc($p['name']); ?>')" title="Delete Product">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
  </div>

  <script>
    function confirmDelete(id, name) {
      return confirm(`Are you sure you want to delete "${name}" (ID: ${id})?\n\nThis action cannot be undone.`);
    }

    function showAddProductForm() {
      // Scroll to the form section
      document.querySelector('.card-header h5').scrollIntoView({ behavior: 'smooth' });
      // Focus on the first input field
      document.getElementById('name').focus();
    }

    function validateProductForm() {
      const name = document.getElementById('name').value.trim();
      const price = parseFloat(document.getElementById('price').value || '0');
      const category = document.getElementById('category_id').value;
      const imageUrl = document.getElementById('image_url').value.trim();

      // Clear any previous error styling
      document.querySelectorAll('.form-control').forEach(input => {
        input.classList.remove('is-invalid');
      });
      document.querySelectorAll('.invalid-feedback').forEach(feedback => {
        feedback.remove();
      });

      let hasErrors = false;

      // Validate required fields
      if (!name) {
        showFieldError('name', 'Product name is required');
        hasErrors = true;
      }

      if (price <= 0 || isNaN(price)) {
        showFieldError('price', 'Price must be greater than 0');
        hasErrors = true;
      }

      if (!category) {
        showFieldError('category_id', 'Category is required');
        hasErrors = true;
      }

      // Validate image URL if provided
      if (imageUrl && !isValidUrl(imageUrl)) {
        showFieldError('image_url', 'Please enter a valid image URL');
        hasErrors = true;
      }

      return !hasErrors;
    }

    function showFieldError(fieldId, message) {
      const field = document.getElementById(fieldId);
      field.classList.add('is-invalid');

      const feedback = document.createElement('div');
      feedback.className = 'invalid-feedback';
      feedback.textContent = message;

      field.parentNode.appendChild(feedback);
    }

    function isValidUrl(string) {
      try {
        new URL(string);
        return true;
      } catch (_) {
        return false;
      }
    }

    // Product search functionality
    document.addEventListener('DOMContentLoaded', function() {
      const searchInput = document.getElementById('productSearch');
      if (searchInput) {
        searchInput.addEventListener('input', function() {
          const searchTerm = this.value.toLowerCase();
          const rows = document.querySelectorAll('tbody tr');

          rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            const shouldShow = text.includes(searchTerm);
            row.style.display = shouldShow ? '' : 'none';
          });
        });
      }
    });
  </script>

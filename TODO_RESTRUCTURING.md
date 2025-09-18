# Project Restructuring TODO

## Phase 1: Directory Consolidation (COMPLETED)
- [x] Move `ecommerce/` contents (excluding admin/) to `src/frontend/`
- [x] Move `ecommerce/admin/` contents to `src/admin/`
- [x] Remove duplicate directories: `api/`, `app/`, `new_structure/`, `ecommerce/`

## Phase 2: Update PHP Include Paths
- [x] Update `src/frontend/api/products.php` require path to `../../../api/db.php`
- [ ] Update all PHP files in `src/admin/` to use `../api/db.php` for database includes
- [ ] Update all PHP files in `src/frontend/` to use `../api/db.php` for database includes
- [ ] Update security.php includes in admin files to `../api/security.php`

## Phase 3: Update Asset References
- [x] Update `src/admin/includes/layout.php` asset references from `ecommerce/assets/` to `/assets/`
- [x] Update `src/admin/includes/sidebar.php` basePath to `/Ai-fraud-detection-system/src/admin/`
- [x] Update `src/admin/includes/sidebar.php` User Dashboard link to `/Ai-fraud-detection-system/src/frontend/dashboard.php`
- [ ] Update all CSS/JS references in `src/admin/` files from `ecommerce/assets/` to `../../assets/`
- [ ] Update all CSS/JS references in `src/frontend/` files from `ecommerce/assets/` to `../../assets/`
- [ ] Update asset_url() function calls in layout files

## Phase 4: Update Redirects and Links
- [x] Update `index.php` redirect to `src/frontend/index.php`
- [x] Update `public/index.php` redirects to `src/frontend/` and `src/admin/`
- [ ] Update all internal redirects in PHP files from `ecommerce/` paths to `src/frontend/` or `src/admin/`
- [ ] Update hardcoded URLs in JavaScript and HTML

## Phase 5: Update Admin Layout
- [x] Consolidate admin CSS files into single `admin_consolidated.css`
- [x] Update `src/admin/includes/layout.php` to use consolidated CSS

## Phase 6: Testing and Cleanup
- [ ] Test all main entry points and navigation
- [ ] Test admin panel functionality
- [ ] Test frontend user functionality
- [ ] Remove any remaining TODO files and temporary files
- [ ] Update README.md with new structure

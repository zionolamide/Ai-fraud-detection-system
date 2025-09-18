# FraudGuard Project Restructuring Plan

## Current Issues Identified
- Multiple overlapping directories: `api/`, `ecommerce/`, `src/`, `app/`, `new_structure/`
- Duplicate files across directories
- Inconsistent file organization
- Outdated path references in PHP files
- Mixed frontend and backend code

## Proposed Clean Structure

```
fraudguard/
├── 📁 src/                          # Main application code
│   ├── 📁 api/                     # PHP API endpoints
│   ├── 📁 frontend/                # E-commerce frontend pages
│   ├── 📁 admin/                   # Admin dashboard pages
│   └── 📁 includes/                # Shared PHP includes
├── 📁 assets/                      # Static assets (CSS, JS, Images)
├── 📁 ai_service/                  # Python AI fraud detection
├── 📁 db/                          # Database files and migrations
├── 📁 config/                      # Configuration files
├── 📁 scripts/                     # Utility scripts
├── 📁 tests/                       # Test files
├── 📁 docs/                        # Documentation
├── index.php                       # Main entry point
├── router.php                      # URL routing
└── README.md                       # Project documentation
```

## Implementation Steps

### Phase 1: Consolidate Core Directories
1. Move `ecommerce/` contents to `src/frontend/` (excluding admin/)
2. Move `ecommerce/admin/` contents to `src/admin/`
3. Keep `src/api/` as the main API directory
4. Keep `assets/` as the main assets directory

### Phase 2: Remove Duplicate Directories
1. Remove `api/` (duplicate of `src/api/`)
2. Remove `app/` (incomplete duplicate)
3. Remove `new_structure/` (assets duplicate)
4. Remove `ecommerce/` (moved to `src/frontend/`)

### Phase 3: Update File Paths
1. Update PHP `include`/`require` statements
2. Update CSS/JS file references in HTML/PHP
3. Update database connection paths
4. Update asset paths in templates

### Phase 4: Clean Up and Test
1. Remove any remaining duplicate files
2. Test basic functionality
3. Update documentation

## Files to Keep (Most Recent/Complete Versions)
- API: `src/api/` (most complete)
- Frontend: `ecommerce/` (main user interface)
- Admin: `src/admin/` (most complete)
- Assets: `assets/` (most complete)
- AI Service: `ai_service/` (keep as is)
- Database: `db/` (keep as is)

## Files to Remove
- `api/` directory (duplicate)
- `app/` directory (incomplete)
- `new_structure/` directory (duplicate assets)
- `ecommerce/` directory (after moving contents)
- All TODO and temporary files

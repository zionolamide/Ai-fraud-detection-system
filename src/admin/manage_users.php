<?php
session_start();
require_once __DIR__ . '/../../api/db.php';
require_once __DIR__ . '/../../api/security.php';

// Check if user is logged in and is admin
if (!is_logged_in() || !is_admin()) {
    header('Location: ../../api/login.php');
    exit();
}

function esc($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$success = '';
$error = '';

// Handle user role updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $userId = (int)($_POST['user_id'] ?? 0);
  $newRole = $_POST['new_role'] ?? '';
  if ($userId > 0 && in_array($newRole, ['admin','user'], true)) {
    $stmt = pdo()->prepare("UPDATE users SET user_type=? WHERE id=?");
    if ($stmt->execute([$newRole, $userId])) { $success = 'User role updated'; }
    else { $error = 'Failed to update role'; }
  } else {
    $error = 'Invalid input';
  }
}

// Fetch users
$users = pdo()->query("SELECT id, first_name, last_name, email_hash, user_type, created_at FROM users ORDER BY created_at DESC")->fetchAll();
?>
<?php $activePage = 'manage_users'; include __DIR__ . '/includes/layout.php'; ?>

<!-- User Statistics Cards -->
<div class="row mb-4">
    <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
        <div class="card stats-card h-100 border-0 shadow-sm">
            <div class="card-body d-flex align-items-center p-4">
                <div class="flex-grow-1">
                    <div class="text-muted small text-uppercase fw-bold mb-2">Total Users</div>
                    <div class="h3 mb-1 fw-bold text-primary"><?php echo esc(number_format(count($users))); ?></div>
                    <div class="text-muted small">
                        <i class="fas fa-users text-primary me-1"></i>
                        All registered users
                    </div>
                </div>
                <div class="bg-primary bg-opacity-10 rounded-circle p-3">
                    <i class="fas fa-users fa-2x text-primary"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
        <div class="card stats-card h-100 border-0 shadow-sm">
            <div class="card-body d-flex align-items-center p-4">
                <div class="flex-grow-1">
                    <div class="text-muted small text-uppercase fw-bold mb-2">Administrators</div>
                    <div class="h3 mb-1 fw-bold text-success">
                        <?php echo esc(number_format(count(array_filter($users, fn($u) => $u['user_type'] === 'admin')))); ?>
                    </div>
                    <div class="text-muted small">
                        <?php
                        $adminCount = count(array_filter($users, fn($u) => $u['user_type'] === 'admin'));
                        $totalCount = count($users);
                        echo esc(round(($adminCount / max($totalCount, 1)) * 100, 1)) . '% of total';
                        ?>
                    </div>
                </div>
                <div class="bg-success bg-opacity-10 rounded-circle p-3">
                    <i class="fas fa-user-shield fa-2x text-success"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
        <div class="card stats-card h-100 border-0 shadow-sm">
            <div class="card-body d-flex align-items-center p-4">
                <div class="flex-grow-1">
                    <div class="text-muted small text-uppercase fw-bold mb-2">Regular Users</div>
                    <div class="h3 mb-1 fw-bold text-info">
                        <?php echo esc(number_format(count(array_filter($users, fn($u) => $u['user_type'] !== 'admin')))); ?>
                    </div>
                    <div class="text-muted small">
                        <i class="fas fa-user text-info me-1"></i>
                        Standard accounts
                    </div>
                </div>
                <div class="bg-info bg-opacity-10 rounded-circle p-3">
                    <i class="fas fa-user fa-2x text-info"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
        <div class="card stats-card h-100 border-0 shadow-sm">
            <div class="card-body d-flex align-items-center p-4">
                <div class="flex-grow-1">
                    <div class="text-muted small text-uppercase fw-bold mb-2">New This Month</div>
                    <div class="h3 mb-1 fw-bold text-warning">
                        <?php
                        $thisMonth = date('Y-m');
                        $newThisMonth = count(array_filter($users, fn($u) => date('Y-m', strtotime($u['created_at'])) === $thisMonth));
                        echo esc(number_format($newThisMonth));
                        ?>
                    </div>
                    <div class="text-muted small">
                        <i class="fas fa-calendar-plus text-warning me-1"></i>
                        <?php echo esc(date('M Y')); ?> registrations
                    </div>
                </div>
                <div class="bg-warning bg-opacity-10 rounded-circle p-3">
                    <i class="fas fa-calendar-plus fa-2x text-warning"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Success/Error Messages -->
<?php if ($success): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <i class="fas fa-check-circle me-2"></i>
    <strong>Success!</strong> <?php echo esc($success); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>

<?php if ($error): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <i class="fas fa-exclamation-triangle me-2"></i>
    <strong>Error!</strong> <?php echo esc($error); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>

<!-- Users Table Card -->
<div class="card shadow">
    <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
        <h6 class="m-0 font-weight-bold text-primary">
            <i class="fas fa-users me-2"></i>All Users
        </h6>
        <div class="dropdown">
            <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" id="dropdownMenuButton" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="fas fa-ellipsis-v"></i>
            </button>
            <ul class="dropdown-menu" aria-labelledby="dropdownMenuButton">
                <li><h6 class="dropdown-header">User Actions</h6></li>
                <li><a class="dropdown-item" href="#" onclick="exportUsers()"><i class="fas fa-download me-2"></i>Export Users</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="#" onclick="window.location.reload(); return false;"><i class="fas fa-sync me-2"></i>Refresh Data</a></li>
            </ul>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="usersTable">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email Hash</th>
                        <th>Role</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?php echo esc($u['id']); ?></td>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="avatar-circle bg-primary text-white me-2" style="width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 14px; font-weight: bold;">
                                    <?php echo esc(substr($u['first_name'] ?? 'U', 0, 1) . substr($u['last_name'] ?? 'N', 0, 1)); ?>
                                </div>
                                <strong><?php echo esc(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? '')); ?></strong>
                            </div>
                        </td>
                        <td><code class="bg-light px-2 py-1 rounded small"><?php echo esc(substr((string)$u['email_hash'], 0, 16)) . '...'; ?></code></td>
                        <td>
                            <?php if($u['user_type'] === 'admin'): ?>
                                <span class="badge bg-primary"><i class="fas fa-user-shield me-1"></i>Admin</span>
                            <?php else: ?>
                                <span class="badge bg-secondary"><i class="fas fa-user me-1"></i>User</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo esc(date('M j, Y', strtotime((string)$u['created_at']))); ?></td>
                        <td>
                            <form method="post" class="d-inline">
                                <input type="hidden" name="user_id" value="<?php echo esc($u['id']); ?>">
                                <div class="input-group input-group-sm">
                                    <select name="new_role" class="form-select form-select-sm">
                                        <option value="user" <?php echo ($u['user_type']==='user'?'selected':''); ?>>User</option>
                                        <option value="admin" <?php echo ($u['user_type']==='admin'?'selected':''); ?>>Admin</option>
                                    </select>
                                    <button class="btn btn-sm btn-primary" type="submit">
                                        <i class="fas fa-save"></i>
                                    </button>
                                </div>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css" />

<script>
$(document).ready(function() {
    $('#usersTable').DataTable({
        "order": [[ 0, "desc" ]]
    });
});

function exportUsers() {
    const users = <?php echo json_encode($users); ?>;
    const csvContent = "data:text/csv;charset=utf-8,"
        + "ID,Name,Email Hash,Role,Created\n"
        + users.map(user =>
            `${user.id},"${(user.first_name || '')} ${(user.last_name || '')}","${user.email_hash}","${user.user_type}","${user.created_at}"`
        ).join("\n");

    const encodedUri = encodeURI(csvContent);
    const link = document.createElement("a");
    link.setAttribute("href", encodedUri);
    link.setAttribute("download", `users_export_${new Date().toISOString().split('T')[0]}.csv`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}
</script>

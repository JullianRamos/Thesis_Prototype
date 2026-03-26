<?php
$pageTitle = 'User Management';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/UserManager.php';

requireRole(ROLE_SUPERADMIN);

$userManager = new UserManager();
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $result = $userManager->register([
            'username' => $_POST['username'],
            'email' => $_POST['email'],
            'password' => $_POST['password'],
            'full_name' => $_POST['full_name'],
            'role' => $_POST['role'],
            'status' => 'active'
        ], $_SESSION['user_id']);
        
        if ($result['success']) {
            $message = 'User created successfully';
        } else {
            $error = $result['error'];
        }
    } elseif ($action === 'update') {
        $data = [
            'email' => $_POST['email'],
            'full_name' => $_POST['full_name'],
            'role' => $_POST['role'],
            'status' => $_POST['status']
        ];
        if (!empty($_POST['password'])) {
            $data['password'] = $_POST['password'];
        }
        
        $result = $userManager->updateUser($_POST['user_id'], $data);
        if ($result['success']) {
            $message = 'User updated successfully';
        } else {
            $error = $result['error'];
        }
    } elseif ($action === 'delete') {
        $result = $userManager->deleteUser($_POST['user_id']);
        if ($result['success']) {
            $message = 'User deleted successfully';
        } else {
            $error = $result['error'];
        }
    } elseif ($action === 'suspend') {
        $userManager->suspendUser($_POST['user_id']);
        $message = 'User suspended';
    } elseif ($action === 'activate') {
        $userManager->activateUser($_POST['user_id']);
        $message = 'User activated';
    }
}

$users = $userManager->getAllUsers();
$editUser = null;
if (isset($_GET['edit'])) {
    $editUser = $userManager->getUserById($_GET['edit']);
}
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="layout-with-sidebar">
    <aside class="sidebar">
        <ul class="sidebar-menu">
            <li><a href="dashboard.php" class="sidebar-link"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="users.php" class="sidebar-link active"><i class="fas fa-users"></i> User Management</a></li>
            <li><a href="config.php" class="sidebar-link"><i class="fas fa-cogs"></i> Configuration</a></li>
            <li><a href="windows.php" class="sidebar-link"><i class="fas fa-window-maximize"></i> Windows</a></li>
            <li><a href="reports.php" class="sidebar-link"><i class="fas fa-chart-bar"></i> Reports</a></li>
            <li><a href="logs.php" class="sidebar-link"><i class="fas fa-history"></i> Activity Logs</a></li>
            <li><a href="backup.php" class="sidebar-link"><i class="fas fa-database"></i> Backup</a></li>
        </ul>
    </aside>
    
    <main class="main-content">
        <div class="flex flex-between flex-center mb-4">
            <h1 style="font-size: 1.5rem;">User Management</h1>
            <button class="btn btn-primary" data-modal-toggle="addUserModal">
                <i class="fas fa-user-plus"></i> Add User
            </button>
        </div>
        
        <?php if ($message): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
        <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-body">
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>Full Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Last Login</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($user['username']); ?></strong></td>
                                <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $user['role'] === 'superadmin' ? 'purple' : 'info'; ?>">
                                        <?php echo ucfirst($user['role']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo $user['status'] === 'active' ? 'success' : ($user['status'] === 'suspended' ? 'danger' : 'gray'); ?>">
                                        <?php echo ucfirst($user['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo $user['last_login'] ? date('M d, Y H:i', strtotime($user['last_login'])) : 'Never'; ?></td>
                                <td>
                                    <?php if ($user['role'] !== 'superadmin'): ?>
                                    <a href="?edit=<?php echo $user['id']; ?>" class="btn btn-sm btn-secondary">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <?php if ($user['status'] === 'active'): ?>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="action" value="suspend">
                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-warning" onclick="return confirm('Suspend this user?')">
                                            <i class="fas fa-ban"></i>
                                        </button>
                                    </form>
                                    <?php else: ?>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="action" value="activate">
                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-success">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    </form>
                                    <?php endif; ?>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Delete this user permanently?')">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</div>

<div class="modal-overlay" id="addUserModal">
    <div class="modal">
        <div class="modal-header">
            <h2>Add New User</h2>
            <button class="modal-close">&times;</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <input type="hidden" name="action" value="create">
                
                <div class="form-group">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-input" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Full Name</label>
                    <input type="text" name="full_name" class="form-input" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-input" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-input" required minlength="6">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Role</label>
                    <select name="role" class="form-select" required>
                        <option value="admin">Admin (Cashier)</option>
                        <option value="superadmin">Superadmin</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary modal-close">Cancel</button>
                <button type="submit" class="btn btn-primary">Create User</button>
            </div>
        </form>
    </div>
</div>

<?php if ($editUser): ?>
<div class="modal-overlay active" id="editUserModal">
    <div class="modal">
        <div class="modal-header">
            <h2>Edit User</h2>
            <a href="users.php" class="modal-close">&times;</a>
        </div>
        <form method="POST">
            <div class="modal-body">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="user_id" value="<?php echo $editUser['id']; ?>">
                
                <div class="form-group">
                    <label class="form-label">Username</label>
                    <input type="text" class="form-input" value="<?php echo htmlspecialchars($editUser['username']); ?>" disabled>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Full Name</label>
                    <input type="text" name="full_name" class="form-input" value="<?php echo htmlspecialchars($editUser['full_name']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-input" value="<?php echo htmlspecialchars($editUser['email']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">New Password (leave blank to keep current)</label>
                    <input type="password" name="password" class="form-input" minlength="6">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Role</label>
                    <select name="role" class="form-select" required>
                        <option value="admin" <?php echo $editUser['role'] === 'admin' ? 'selected' : ''; ?>>Admin (Cashier)</option>
                        <option value="superadmin" <?php echo $editUser['role'] === 'superadmin' ? 'selected' : ''; ?>>Superadmin</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select" required>
                        <option value="active" <?php echo $editUser['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $editUser['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        <option value="suspended" <?php echo $editUser['status'] === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <a href="users.php" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Update User</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>

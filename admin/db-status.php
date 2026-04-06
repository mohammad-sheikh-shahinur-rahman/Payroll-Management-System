<?php
require_once '../includes/security.php';
requireAdmin();
$page_title = "Database Status";
require_once '../includes/header.php';

$status = [];
$errors = [];

// Test database connection
try {
    $pdo->query("SELECT 1");
    $status['connection'] = '✅ Connected';
} catch(PDOException $e) {
    $status['connection'] = '❌ Failed: ' . $e->getMessage();
    $errors[] = $e->getMessage();
}

// Test if database exists
try {
    $stmt = $pdo->query("SELECT DATABASE() as current_db");
    $current_db = $stmt->fetch()['current_db'];
    $status['database'] = '✅ Using database: ' . $current_db;
} catch(PDOException $e) {
    $status['database'] = '❌ Database error: ' . $e->getMessage();
    $errors[] = $e->getMessage();
}

// Test required tables
$required_tables = [
    'users', 'employees', 'salaries', 'salary_slips', 
    'attendance', 'leave_requests', 'company_settings', 
    'audit_log', 'departments', 'positions', 'leave_balances', 
    'notifications', 'system_backups'
];

foreach ($required_tables as $table) {
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        if ($stmt->rowCount() > 0) {
            $status[$table] = '✅ Table exists';
        } else {
            $status[$table] = '❌ Table missing';
            $errors[] = "Table '$table' does not exist";
        }
    } catch(PDOException $e) {
        $status[$table] = '❌ Error: ' . $e->getMessage();
        $errors[] = $e->getMessage();
    }
}

// Test sample queries
try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM employees");
    $employee_count = $stmt->fetch()['count'];
    $status['employees_query'] = "✅ Found $employee_count employees";
} catch(PDOException $e) {
    $status['employees_query'] = '❌ Error: ' . $e->getMessage();
    $errors[] = $e->getMessage();
}

try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
    $user_count = $stmt->fetch()['count'];
    $status['users_query'] = "✅ Found $user_count users";
} catch(PDOException $e) {
    $status['users_query'] = '❌ Error: ' . $e->getMessage();
    $errors[] = $e->getMessage();
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-database me-2"></i>Database Status</h2>
    <a href="dashboard.php" class="btn btn-secondary">
        <i class="bi bi-arrow-left me-2"></i>Back to Dashboard
    </a>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <h5><i class="bi bi-exclamation-triangle me-2"></i>Database Issues Found</h5>
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?>
                <li><?php echo htmlspecialchars($error); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php else: ?>
    <div class="alert alert-success">
        <i class="bi bi-check-circle me-2"></i>
        All database checks passed successfully!
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="bi bi-list-check me-2"></i>
            Database Status Report
        </h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <h6>Connection & Database</h6>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        Database Connection
                        <span class="badge bg-<?php echo strpos($status['connection'], '✅') !== false ? 'success' : 'danger'; ?> rounded-pill">
                            <?php echo $status['connection']; ?>
                        </span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        Database Selection
                        <span class="badge bg-<?php echo strpos($status['database'], '✅') !== false ? 'success' : 'danger'; ?> rounded-pill">
                            <?php echo $status['database']; ?>
                        </span>
                    </li>
                </ul>
            </div>
            <div class="col-md-6">
                <h6>Data Queries</h6>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        Employees Query
                        <span class="badge bg-<?php echo strpos($status['employees_query'], '✅') !== false ? 'success' : 'danger'; ?> rounded-pill">
                            <?php echo $status['employees_query']; ?>
                        </span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        Users Query
                        <span class="badge bg-<?php echo strpos($status['users_query'], '✅') !== false ? 'success' : 'danger'; ?> rounded-pill">
                            <?php echo $status['users_query']; ?>
                        </span>
                    </li>
                </ul>
            </div>
        </div>
        
        <hr>
        
        <h6>Required Tables</h6>
        <div class="row">
            <?php foreach ($required_tables as $table): ?>
                <div class="col-md-3 mb-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <span><?php echo ucfirst($table); ?></span>
                        <span class="badge bg-<?php echo strpos($status[$table], '✅') !== false ? 'success' : 'danger'; ?> rounded-pill">
                            <?php echo $status[$table]; ?>
                        </span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="mt-4">
    <h5>Troubleshooting Steps:</h5>
    <ol>
        <li><strong>Database Connection Failed:</strong> Check if MySQL server is running on the server</li>
        <li><strong>Access Denied:</strong> Verify database credentials in <code>includes/db.php</code></li>
        <li><strong>Database Not Found:</strong> Run the installation script to create the database</li>
        <li><strong>Missing Tables:</strong> Import the database schema from <code>database.sql</code></li>
    </ol>
</div>

<?php require_once '../includes/footer.php'; ?>

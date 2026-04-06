<?php
/**
 * Database Migration Runner
 * Handles database schema migrations and rollbacks
 *
 * Version: 2.0
 * Developed by: Mohammad Sheikh Shahinur Rahman
 * Website: https://shahinurrahman.com/
 * Email: info@shahinurrahman.com
 */

require_once __DIR__ . '/includes/config.php';

class MigrationRunner {
    private $pdo;
    private $migrationsPath;
    private $migrationsTable = 'migrations';
    
    public function __construct() {
        $this->migrationsPath = __DIR__ . '/migrations/';
        
        try {
            $dsn = sprintf(
                "mysql:host=%s;dbname=%s;charset=utf8mb4",
                config('db.host'),
                config('db.name')
            );
            
            $this->pdo = new PDO($dsn, config('db.user'), config('db.pass'), [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]);
            
            $this->createMigrationsTable();
        } catch (PDOException $e) {
            die("Database connection failed: " . $e->getMessage() . "\n");
        }
    }
    
    private function createMigrationsTable() {
        $sql = "CREATE TABLE IF NOT EXISTS {$this->migrationsTable} (
            id INT AUTO_INCREMENT PRIMARY KEY,
            migration VARCHAR(255) NOT NULL,
            batch INT NOT NULL,
            executed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        
        $this->pdo->exec($sql);
    }
    
    public function migrate() {
        echo "Running database migrations...\n\n";
        
        $files = glob($this->migrationsPath . '*.sql');
        sort($files);
        
        $batch = $this->getNextBatch();
        $executed = 0;
        
        foreach ($files as $file) {
            $migration = basename($file);
            
            if ($this->hasMigrationRun($migration)) {
                echo "✓ {$migration} (already executed)\n";
                continue;
            }
            
            try {
                $sql = file_get_contents($file);
                $this->pdo->exec($sql);
                
                $this->recordMigration($migration, $batch);
                echo "✓ {$migration}\n";
                $executed++;
                
            } catch (PDOException $e) {
                echo "✗ {$migration} - Error: " . $e->getMessage() . "\n";
                return false;
            }
        }
        
        if ($executed > 0) {
            echo "\nMigration completed successfully. {$executed} migration(s) executed.\n";
        } else {
            echo "\nNo new migrations to run.\n";
        }
        
        return true;
    }
    
    public function rollback($steps = 1) {
        echo "Rolling back {$steps} migration(s)...\n\n";
        
        $migrations = $this->getLastBatchMigrations($steps);
        
        if (empty($migrations)) {
            echo "No migrations to rollback.\n";
            return true;
        }
        
        foreach ($migrations as $migration) {
            $rollbackFile = $this->migrationsPath . 'rollback_' . $migration['migration'];
            
            if (file_exists($rollbackFile)) {
                try {
                    $sql = file_get_contents($rollbackFile);
                    $this->pdo->exec($sql);
                    
                    $this->removeMigration($migration['migration']);
                    echo "✓ Rolled back {$migration['migration']}\n";
                    
                } catch (PDOException $e) {
                    echo "✗ Failed to rollback {$migration['migration']} - Error: " . $e->getMessage() . "\n";
                    return false;
                }
            } else {
                echo "⚠ No rollback file found for {$migration['migration']}\n";
            }
        }
        
        echo "\nRollback completed.\n";
        return true;
    }
    
    public function status() {
        echo "Migration Status:\n\n";
        
        $files = glob($this->migrationsPath . '*.sql');
        sort($files);
        
        foreach ($files as $file) {
            $migration = basename($file);
            $status = $this->hasMigrationRun($migration) ? '✓' : '✗';
            echo "{$status} {$migration}\n";
        }
    }
    
    private function getNextBatch() {
        $stmt = $this->pdo->query("SELECT MAX(batch) as max_batch FROM {$this->migrationsTable}");
        $result = $stmt->fetch();
        return ($result['max_batch'] ?? 0) + 1;
    }
    
    private function hasMigrationRun($migration) {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM {$this->migrationsTable} WHERE migration = ?");
        $stmt->execute([$migration]);
        return $stmt->fetchColumn() > 0;
    }
    
    private function recordMigration($migration, $batch) {
        $stmt = $this->pdo->prepare("INSERT INTO {$this->migrationsTable} (migration, batch) VALUES (?, ?)");
        $stmt->execute([$migration, $batch]);
    }
    
    private function removeMigration($migration) {
        $stmt = $this->pdo->prepare("DELETE FROM {$this->migrationsTable} WHERE migration = ?");
        $stmt->execute([$migration]);
    }
    
    private function getLastBatchMigrations($steps) {
        $stmt = $this->pdo->query("SELECT DISTINCT batch FROM {$this->migrationsTable} ORDER BY batch DESC LIMIT {$steps}");
        $batches = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (empty($batches)) {
            return [];
        }
        
        $placeholders = str_repeat('?,', count($batches) - 1) . '?';
        $stmt = $this->pdo->prepare("SELECT * FROM {$this->migrationsTable} WHERE batch IN ({$placeholders}) ORDER BY executed_at DESC");
        $stmt->execute($batches);
        
        return $stmt->fetchAll();
    }
}

// CLI Interface
if (php_sapi_name() === 'cli') {
    $runner = new MigrationRunner();
    
    $command = $argv[1] ?? 'migrate';
    
    switch ($command) {
        case 'migrate':
            $runner->migrate();
            break;
            
        case 'rollback':
            $steps = $argv[2] ?? 1;
            $runner->rollback($steps);
            break;
            
        case 'status':
            $runner->status();
            break;
            
        default:
            echo "Usage: php migrate.php [migrate|rollback|status]\n";
            echo "  migrate   - Run pending migrations\n";
            echo "  rollback  - Rollback last migration(s)\n";
            echo "  status    - Show migration status\n";
            break;
    }
} else {
    // Web interface
    $runner = new MigrationRunner();
    
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'migrate':
                $success = $runner->migrate();
                $message = $success ? 'Migrations completed successfully.' : 'Migration failed.';
                break;
                
            case 'rollback':
                $steps = $_POST['steps'] ?? 1;
                $success = $runner->rollback($steps);
                $message = $success ? 'Rollback completed successfully.' : 'Rollback failed.';
                break;
                
            case 'status':
                ob_start();
                $runner->status();
                $message = ob_get_clean();
                break;
        }
    }
    
    // Simple web interface
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Database Migration Tool</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    </head>
    <body class="container mt-4">
        <h1>Database Migration Tool</h1>
        
        <?php if (isset($message)): ?>
            <div class="alert alert-info"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <div class="row">
            <div class="col-md-4">
                <form method="post" class="card">
                    <div class="card-header">Run Migrations</div>
                    <div class="card-body">
                        <input type="hidden" name="action" value="migrate">
                        <button type="submit" class="btn btn-primary">Run Migrations</button>
                    </div>
                </form>
            </div>
            
            <div class="col-md-4">
                <form method="post" class="card">
                    <div class="card-header">Rollback Migrations</div>
                    <div class="card-body">
                        <input type="hidden" name="action" value="rollback">
                        <div class="mb-3">
                            <label>Steps to rollback:</label>
                            <input type="number" name="steps" value="1" min="1" class="form-control">
                        </div>
                        <button type="submit" class="btn btn-warning">Rollback</button>
                    </div>
                </form>
            </div>
            
            <div class="col-md-4">
                <form method="post" class="card">
                    <div class="card-header">Migration Status</div>
                    <div class="card-body">
                        <input type="hidden" name="action" value="status">
                        <button type="submit" class="btn btn-info">Show Status</button>
                    </div>
                </form>
            </div>
        </div>
    </body>
    </html>
    <?php
}
?>

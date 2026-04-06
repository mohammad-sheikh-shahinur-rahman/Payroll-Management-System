<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Admin Functionality Test Suite
 * Tests all admin features and security
 */
class AdminFunctionalityTest extends TestCase
{
    private $adminFiles;
    private $requiredFeatures;

    protected function setUp(): void
    {
        $this->adminFiles = [
            'dashboard.php',
            'employees.php',
            'add-employee.php',
            'edit-employee.php',
            'salaries.php',
            'attendance.php',
            'leave-management.php',
            'reports.php',
            'audit-log.php',
            'impersonate.php',
            'backup-system.php',
            'company-settings.php',
            'generate-slip.php',
            'view-slips.php',
            'add-leave-request.php'
        ];

        $this->requiredFeatures = [
            'Employee Management',
            'Salary Management',
            'Attendance Management',
            'Leave Management',
            'Reports & Analytics',
            'Audit Logging',
            'Backup System',
            'Company Settings',
            'PDF Generation',
            'Admin Impersonation'
        ];
    }

    /**
     * Test all admin files exist
     */
    public function testAdminFilesExist(): void
    {
        foreach ($this->adminFiles as $file) {
            $filePath = __DIR__ . '/../../admin/' . $file;
            $this->assertFileExists($filePath, "Admin file $file should exist");
            $this->assertFileIsReadable($filePath, "Admin file $file should be readable");
        }
    }

    /**
     * Test admin files security implementation
     */
    public function testAdminFilesSecurity(): void
    {
        foreach ($this->adminFiles as $file) {
            $filePath = __DIR__ . '/../../admin/' . $file;
            $content = file_get_contents($filePath);
            
            // Check for security includes
            $this->assertStringContainsString('includes/security.php', $content, 
                "File $file should include security.php");
            
            // Check for admin authorization
            $this->assertStringContainsString('requireAdmin()', $content, 
                "File $file should require admin authorization");
            
            // Check for CSRF protection in forms
            if (strpos($content, '<form') !== false) {
                $this->assertStringContainsString('verifyCSRFToken()', $content, 
                    "File $file should verify CSRF tokens");
            }
            
            // Check for input sanitization
            if (strpos($content, '$_POST') !== false) {
                $this->assertStringContainsString('sanitizeInput', $content, 
                    "File $file should sanitize input");
            }
        }
    }

    /**
     * Test admin dashboard functionality
     */
    public function testAdminDashboard(): void
    {
        $dashboardFile = __DIR__ . '/../../admin/dashboard.php';
        $content = file_get_contents($dashboardFile);
        
        // Check for dashboard components
        $this->assertStringContainsString('Quick Statistics', $content);
        $this->assertStringContainsString('Recent Activities', $content);
        $this->assertStringContainsString('Quick Actions', $content);
        
        // Check for security
        $this->assertStringContainsString('requireAdmin()', $content);
        $this->assertStringContainsString('includes/security.php', $content);
    }

    /**
     * Test employee management functionality
     */
    public function testEmployeeManagement(): void
    {
        $employeesFile = __DIR__ . '/../../admin/employees.php';
        $content = file_get_contents($employeesFile);
        
        // Check for employee management features
        $this->assertStringContainsString('Employee Management', $content);
        $this->assertStringContainsString('Add New Employee', $content);
        $this->assertStringContainsString('Search employees', $content);
        
        // Check for security
        $this->assertStringContainsString('requireAdmin()', $content);
        $this->assertStringContainsString('sanitizeInput', $content);
    }

    /**
     * Test salary management functionality
     */
    public function testSalaryManagement(): void
    {
        $salariesFile = __DIR__ . '/../../admin/salaries.php';
        $content = file_get_contents($salariesFile);
        
        // Check for salary management features
        $this->assertStringContainsString('Salary Management', $content);
        $this->assertStringContainsString('Generate Salary Slip', $content);
        
        // Check for security
        $this->assertStringContainsString('requireAdmin()', $content);
    }

    /**
     * Test attendance management functionality
     */
    public function testAttendanceManagement(): void
    {
        $attendanceFile = __DIR__ . '/../../admin/attendance.php';
        $content = file_get_contents($attendanceFile);
        
        // Check for attendance management features
        $this->assertStringContainsString('Attendance Management', $content);
        $this->assertStringContainsString('Mark Attendance', $content);
        
        // Check for security
        $this->assertStringContainsString('requireAdmin()', $content);
    }

    /**
     * Test leave management functionality
     */
    public function testLeaveManagement(): void
    {
        $leaveFile = __DIR__ . '/../../admin/leave-management.php';
        $content = file_get_contents($leaveFile);
        
        // Check for leave management features
        $this->assertStringContainsString('Leave Management', $content);
        $this->assertStringContainsString('Leave Requests', $content);
        
        // Check for security
        $this->assertStringContainsString('requireAdmin()', $content);
    }

    /**
     * Test audit logging functionality
     */
    public function testAuditLogging(): void
    {
        $auditFile = __DIR__ . '/../../admin/audit-log.php';
        $content = file_get_contents($auditFile);
        
        // Check for audit logging features
        $this->assertStringContainsString('Audit Log', $content);
        $this->assertStringContainsString('Export', $content);
        $this->assertStringContainsString('Clean Old Logs', $content);
        
        // Check for security
        $this->assertStringContainsString('requireAdmin()', $content);
        $this->assertStringContainsString('verifyCSRFToken()', $content);
    }

    /**
     * Test admin impersonation functionality
     */
    public function testAdminImpersonation(): void
    {
        $impersonateFile = __DIR__ . '/../../admin/impersonate.php';
        $content = file_get_contents($impersonateFile);
        
        // Check for impersonation features
        $this->assertStringContainsString('Impersonate Employee', $content);
        $this->assertStringContainsString('View as Employee', $content);
        
        // Check for security
        $this->assertStringContainsString('requireAdmin()', $content);
        $this->assertStringContainsString('logSecurityEvent', $content);
    }

    /**
     * Test backup system functionality
     */
    public function testBackupSystem(): void
    {
        $backupFile = __DIR__ . '/../../admin/backup-system.php';
        $content = file_get_contents($backupFile);
        
        // Check for backup features
        $this->assertStringContainsString('Backup System', $content);
        $this->assertStringContainsString('Create Backup', $content);
        $this->assertStringContainsString('Restore Backup', $content);
        
        // Check for security
        $this->assertStringContainsString('requireAdmin()', $content);
    }

    /**
     * Test company settings functionality
     */
    public function testCompanySettings(): void
    {
        $settingsFile = __DIR__ . '/../../admin/company-settings.php';
        $content = file_get_contents($settingsFile);
        
        // Check for settings features
        $this->assertStringContainsString('Company Settings', $content);
        $this->assertStringContainsString('Update Settings', $content);
        
        // Check for security
        $this->assertStringContainsString('requireAdmin()', $content);
    }

    /**
     * Test PDF generation functionality
     */
    public function testPDFGeneration(): void
    {
        $generateFile = __DIR__ . '/../../admin/generate-slip.php';
        $content = file_get_contents($generateFile);
        
        // Check for PDF generation features
        $this->assertStringContainsString('Generate Salary Slip', $content);
        $this->assertStringContainsString('PDF', $content);
        
        // Check for security
        $this->assertStringContainsString('requireAdmin()', $content);
        $this->assertStringContainsString('verifyCSRFToken()', $content);
    }

    /**
     * Test admin file permissions
     */
    public function testAdminFilePermissions(): void
    {
        foreach ($this->adminFiles as $file) {
            $filePath = __DIR__ . '/../../admin/' . $file;
            
            // Check file permissions (should not be executable)
            $perms = fileperms($filePath);
            $this->assertNotEquals(0755, $perms & 0777, "Admin file $file should not be executable");
        }
    }

    /**
     * Test admin directory structure
     */
    public function testAdminDirectoryStructure(): void
    {
        $adminDir = __DIR__ . '/../../admin';
        
        $this->assertDirectoryExists($adminDir);
        $this->assertDirectoryIsReadable($adminDir);
        
        // Check for .htaccess protection
        $htaccessFile = $adminDir . '/.htaccess';
        if (file_exists($htaccessFile)) {
            $this->assertFileIsReadable($htaccessFile);
        }
    }

    /**
     * Test admin functionality integration
     */
    public function testAdminFunctionalityIntegration(): void
    {
        // Test that all required features are implemented
        foreach ($this->requiredFeatures as $feature) {
            $this->assertTrue($this->featureExists($feature), "Feature $feature should be implemented");
        }
    }

    /**
     * Test admin security integration
     */
    public function testAdminSecurityIntegration(): void
    {
        foreach ($this->adminFiles as $file) {
            $filePath = __DIR__ . '/../../admin/' . $file;
            $content = file_get_contents($filePath);
            
            // Check for comprehensive security implementation
            $this->assertStringContainsString('includes/security.php', $content);
            $this->assertStringContainsString('requireAdmin()', $content);
            
            // Check for proper error handling
            if (strpos($content, 'try') !== false) {
                $this->assertStringContainsString('catch', $content);
            }
        }
    }

    /**
     * Helper method to check if a feature exists
     */
    private function featureExists(string $feature): bool
    {
        $adminDir = __DIR__ . '/../../admin';
        $files = scandir($adminDir);
        
        foreach ($files as $file) {
            if ($file === '.' || $file === '..') continue;
            
            $content = file_get_contents($adminDir . '/' . $file);
            if (strpos($content, $feature) !== false) {
                return true;
            }
        }
        
        return false;
    }
}

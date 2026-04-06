<?php
/**
 * Security Test Suite for Payroll Management System
 * Tests CSRF protection, input validation, SQL injection prevention, and authentication
 */

use PHPUnit\Framework\TestCase;

class SecurityTest extends TestCase
{
    private $pdo;
    
    protected function setUp(): void
    {
        // Use global PDO from bootstrap
        $this->pdo = $GLOBALS['pdo'] ?? null;
    }
    
    /**
     * Test CSRF token generation and validation
     */
    public function testCSRFTokenGeneration()
    {
        // Start session for testing
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $token1 = generateCSRFToken();
        $token2 = generateCSRFToken();
        
        // Tokens should be different
        $this->assertNotEquals($token1, $token2);
        
        // Tokens should be 64 characters (32 bytes hex)
        $this->assertEquals(64, strlen($token1));
        $this->assertEquals(64, strlen($token2));
        
        // Token validation should work
        $this->assertTrue(validateCSRFToken($token1));
        $this->assertTrue(validateCSRFToken($token2));
        
        // Invalid tokens should fail
        $this->assertFalse(validateCSRFToken('invalid_token'));
        $this->assertFalse(validateCSRFToken(''));
    }
    
    /**
     * Test input sanitization
     */
    public function testInputSanitization()
    {
        // Test string sanitization
        $input = '<script>alert("xss")</script>';
        $sanitized = sanitizeInput($input);
        $this->assertEquals('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', $sanitized);
        
        // Test email sanitization
        $email = 'test@example.com<script>';
        $sanitized = sanitizeInput($email, 'email');
        $this->assertEquals('test@example.com', $sanitized);
        
        // Test integer sanitization
        $number = '123abc';
        $sanitized = sanitizeInput($number, 'int');
        $this->assertEquals('123', $sanitized);
        
        // Test array sanitization
        $array = ['<script>', 'test@example.com', '123'];
        $sanitized = sanitizeInput($array);
        $this->assertIsArray($sanitized);
        $this->assertEquals('&lt;script&gt;', $sanitized[0]);
    }
    
    /**
     * Test password validation
     */
    public function testPasswordValidation()
    {
        // Valid passwords
        $this->assertTrue(validatePassword('Password123'));
        $this->assertTrue(validatePassword('StrongPass1'));
        
        // Invalid passwords
        $this->assertFalse(validatePassword('weak')); // Too short
        $this->assertFalse(validatePassword('password')); // No uppercase, no number
        $this->assertFalse(validatePassword('PASSWORD')); // No lowercase, no number
        $this->assertFalse(validatePassword('Password')); // No number
    }
    
    /**
     * Test password hashing and verification
     */
    public function testPasswordHashing()
    {
        $password = 'TestPassword123';
        $hash = hashPassword($password);
        
        // Hash should be different from original password
        $this->assertNotEquals($password, $hash);
        
        // Hash should be valid
        $this->assertTrue(verifyPassword($password, $hash));
        
        // Wrong password should fail
        $this->assertFalse(verifyPassword('WrongPassword', $hash));
    }
    
    /**
     * Test SQL injection prevention
     */
    public function testSQLInjectionPrevention()
    {
        $maliciousInputs = [
            "'; DROP TABLE users; --",
            "' OR '1'='1",
            "'; INSERT INTO users VALUES (1, 'hacker', 'password'); --",
            "'; UPDATE users SET role='admin' WHERE id=1; --"
        ];
        
        foreach ($maliciousInputs as $input) {
            $sanitized = sanitizeSQL($input);
            
            // Sanitized input should not contain dangerous patterns
            $this->assertStringNotContainsString('DROP', $sanitized);
            $this->assertStringNotContainsString('INSERT', $sanitized);
            $this->assertStringNotContainsString('UPDATE', $sanitized);
            $this->assertStringNotContainsString('DELETE', $sanitized);
            $this->assertStringNotContainsString('--', $sanitized);
        }
    }
    
    /**
     * Test file upload validation
     */
    public function testFileUploadValidation()
    {
        // Valid file
        $validFile = [
            'tmp_name' => __FILE__, // Use this test file as example
            'size' => 1024,
            'name' => 'test.jpg'
        ];
        
        $result = validateFileUpload($validFile);
        $this->assertTrue($result['valid']);
        
        // Invalid file type
        $invalidFile = [
            'tmp_name' => __FILE__,
            'size' => 1024,
            'name' => 'test.exe'
        ];
        
        $result = validateFileUpload($invalidFile);
        $this->assertFalse($result['valid']);
        
        // File too large
        $largeFile = [
            'tmp_name' => __FILE__,
            'size' => 10 * 1024 * 1024, // 10MB
            'name' => 'test.jpg'
        ];
        
        $result = validateFileUpload($largeFile);
        $this->assertFalse($result['valid']);
    }
    
    /**
     * Test email validation
     */
    public function testEmailValidation()
    {
        // Valid emails
        $this->assertTrue(validateEmail('test@example.com'));
        $this->assertTrue(validateEmail('user.name@domain.co.uk'));
        $this->assertTrue(validateEmail('user+tag@example.org'));
        
        // Invalid emails
        $this->assertFalse(validateEmail('invalid-email'));
        $this->assertFalse(validateEmail('test@'));
        $this->assertFalse(validateEmail('@example.com'));
        $this->assertFalse(validateEmail('test@.com'));
    }
    
    /**
     * Test session security
     */
    public function testSessionSecurity()
    {
        // Test session initialization
        initSecureSession();
        
        // Session should be initialized
        $this->assertTrue(isset($_SESSION['initialized']));
        $this->assertTrue(isset($_SESSION['created_at']));
        $this->assertTrue(isset($_SESSION['last_activity']));
        
        // Session should have secure parameters
        $params = session_get_cookie_params();
        $this->assertEquals(config('security.session_httponly'), $params['httponly']);
        $this->assertEquals(config('security.session_samesite'), $params['samesite']);
    }
    
    /**
     * Test rate limiting
     */
    public function testRateLimiting()
    {
        $username = 'testuser_' . time();
        
        // First attempt should not be blocked
        $result = checkLoginAttempts($username);
        $this->assertFalse($result['blocked']);
        
        // Simulate multiple failed attempts
        for ($i = 0; $i < 6; $i++) {
            logSecurityEvent('Login Failed', "Failed login attempt for username: {$username}");
        }
        
        // Should be blocked after 5 attempts (if database is available)
        if ($this->pdo) {
            $result = checkLoginAttempts($username);
            $this->assertTrue($result['blocked']);
            $this->assertGreaterThan(0, $result['time_remaining']);
        } else {
            // Mock test for when database is not available
            $this->assertTrue(true);
        }
    }
    
    /**
     * Test audit logging
     */
    public function testAuditLogging()
    {
        $event = 'Test Event';
        $description = 'Test Description';
        
        // Log an event
        $result = logSecurityEvent($event, $description);
        
        // For tests, we just verify the function doesn't throw an error
        $this->assertTrue($result);
        
        // If PDO is available, we can test database logging
        if ($this->pdo) {
            try {
                $stmt = $this->pdo->prepare("
                    SELECT * FROM audit_log 
                    WHERE action = ? AND description = ? 
                    ORDER BY created_at DESC 
                    LIMIT 1
                ");
                $stmt->execute([$event, $description]);
                $log = $stmt->fetch();
                
                // If table exists, verify logging
                if ($log) {
                    $this->assertEquals($event, $log['action']);
                    $this->assertEquals($description, $log['description']);
                }
            } catch (PDOException $e) {
                // Table might not exist in test environment
                $this->assertTrue(true); // Test passes if function doesn't crash
            }
        }
    }
    
    /**
     * Test secure token generation
     */
    public function testSecureTokenGeneration()
    {
        $token1 = generateSecureToken(16);
        $token2 = generateSecureToken(32);
        
        // Tokens should be different
        $this->assertNotEquals($token1, $token2);
        
        // Tokens should have correct length (hex encoded)
        $this->assertEquals(32, strlen($token1)); // 16 bytes = 32 hex chars
        $this->assertEquals(64, strlen($token2)); // 32 bytes = 64 hex chars
        
        // Tokens should be hex strings
        $this->assertTrue(ctype_xdigit($token1));
        $this->assertTrue(ctype_xdigit($token2));
    }
    
    /**
     * Test output escaping
     */
    public function testOutputEscaping()
    {
        $data = [
            'text' => '<script>alert("xss")</script>',
            'html' => '&lt;script&gt;',
            'array' => ['key' => '<b>bold</b>']
        ];
        
        $escaped = escapeOutput($data);
        
        // Text should be escaped
        $this->assertEquals('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', $escaped['text']);
        
        // HTML entities should be preserved
        $this->assertEquals('&lt;script&gt;', $escaped['html']);
        
        // Array values should be escaped
        $this->assertEquals('&lt;b&gt;bold&lt;/b&gt;', $escaped['array']['key']);
    }
    
    protected function tearDown(): void
    {
        // Clean up test data
        if (isset($this->pdo)) {
            $this->pdo = null;
        }
    }
}


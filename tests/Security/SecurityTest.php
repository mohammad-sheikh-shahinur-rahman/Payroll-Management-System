<?php

use PHPUnit\Framework\TestCase;

/**
 * Security tests for the payroll system
 */
class SecurityTest extends TestCase
{
    /**
     * Test password hashing and verification
     */
    public function testPasswordHashing()
    {
        $password = 'TestPassword123';
        
        // Test password hashing
        $hash = hashPassword($password);
        $this->assertNotEquals($password, $hash);
        $this->assertTrue(password_verify($password, $hash));
        
        // Test password verification
        $this->assertTrue(verifyPassword($password, $hash));
        $this->assertFalse(verifyPassword('WrongPassword', $hash));
    }
    
    /**
     * Test password strength validation
     */
    public function testPasswordStrengthValidation()
    {
        // Valid passwords
        $this->assertTrue(validatePassword('StrongPass123'));
        $this->assertTrue(validatePassword('MySecureP@ss1'));
        $this->assertTrue(validatePassword('ComplexPassword123'));
        
        // Invalid passwords (too short)
        $this->assertFalse(validatePassword('weak'));
        $this->assertFalse(validatePassword('1234567'));
        
        // Invalid passwords (missing requirements)
        $this->assertFalse(validatePassword('nouppercase123')); // No uppercase
        $this->assertFalse(validatePassword('NOLOWERCASE123')); // No lowercase
        $this->assertFalse(validatePassword('NoNumbers')); // No numbers
    }
    
    /**
     * Test input sanitization
     */
    public function testInputSanitization()
    {
        // Test string sanitization
        $input = '<script>alert("XSS")</script>';
        $sanitized = sanitizeInput($input);
        $this->assertNotEquals($input, $sanitized);
        $this->assertStringContainsString('&lt;', $sanitized);
        $this->assertStringContainsString('&gt;', $sanitized);
        
        // Test email sanitization
        $email = 'test@example.com<script>';
        $sanitized = sanitizeInput($email, 'email');
        $this->assertEquals('test@example.com', $sanitized);
        
        // Test integer sanitization
        $number = '123abc';
        $sanitized = sanitizeInput($number, 'int');
        $this->assertEquals('123', $sanitized);
        
        // Test float sanitization
        $float = '123.45abc';
        $sanitized = sanitizeInput($float, 'float');
        $this->assertEquals('123.45', $sanitized);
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
     * Test secure token generation
     */
    public function testSecureTokenGeneration()
    {
        $token1 = generateSecureToken();
        $token2 = generateSecureToken();
        
        // Tokens should be different
        $this->assertNotEquals($token1, $token2);
        
        // Tokens should be 32 characters (16 bytes = 32 hex chars)
        $this->assertEquals(32, strlen($token1));
        $this->assertEquals(32, strlen($token2));
        
        // Tokens should be hexadecimal
        $this->assertTrue(ctype_xdigit($token1));
        $this->assertTrue(ctype_xdigit($token2));
    }
    
    /**
     * Test date validation
     */
    public function testDateValidation()
    {
        // Valid dates
        $this->assertTrue(validateDate('2024-01-15'));
        $this->assertTrue(validateDate('2024-12-31'));
        $this->assertTrue(validateDate('2024-02-29')); // Leap year
        
        // Invalid dates
        $this->assertFalse(validateDate('2024-13-01')); // Invalid month
        $this->assertFalse(validateDate('2024-01-32')); // Invalid day
        $this->assertFalse(validateDate('2023-02-29')); // Not leap year
        $this->assertFalse(validateDate('invalid-date'));
        $this->assertFalse(validateDate(''));
    }
    
    /**
     * Test time validation
     */
    public function testTimeValidation()
    {
        // Valid times
        $this->assertTrue(validateTime('09:00:00'));
        $this->assertTrue(validateTime('23:59:59'));
        $this->assertTrue(validateTime('12:30:45'));
        
        // Invalid times
        $this->assertFalse(validateTime('25:00:00')); // Invalid hour
        $this->assertFalse(validateTime('12:60:00')); // Invalid minute
        $this->assertFalse(validateTime('12:00:60')); // Invalid second
        $this->assertFalse(validateTime('invalid-time'));
        $this->assertFalse(validateTime(''));
    }
    
    /**
     * Test numeric range validation
     */
    public function testNumericRangeValidation()
    {
        // Valid ranges
        $this->assertTrue(validateNumericRange(5, 1, 10));
        $this->assertTrue(validateNumericRange(0, 0, 100));
        $this->assertTrue(validateNumericRange(100, 0, 100));
        $this->assertTrue(validateNumericRange(50)); // No min/max specified
        
        // Invalid ranges
        $this->assertFalse(validateNumericRange(0, 1, 10)); // Below minimum
        $this->assertFalse(validateNumericRange(11, 1, 10)); // Above maximum
        $this->assertFalse(validateNumericRange('abc', 1, 10)); // Not numeric
        $this->assertFalse(validateNumericRange('', 1, 10)); // Empty string
    }
    
    /**
     * Test SQL injection prevention
     */
    public function testSQLInjectionPrevention()
    {
        $maliciousInput = "'; DROP TABLE users; --";
        $sanitized = sanitizeSQL($maliciousInput);
        
        // Should remove SQL keywords and special characters
        $this->assertStringNotContainsString('DROP', $sanitized);
        $this->assertStringNotContainsString('TABLE', $sanitized);
        $this->assertStringNotContainsString('--', $sanitized);
        $this->assertStringNotContainsString("'", $sanitized);
        $this->assertStringNotContainsString(';', $sanitized);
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
        
        // Same token should be returned for same session
        $this->assertEquals($token1, $token2);
        
        // Token should be 64 characters (32 bytes = 64 hex chars)
        $this->assertEquals(64, strlen($token1));
        
        // Token should be hexadecimal
        $this->assertTrue(ctype_xdigit($token1));
        
        // Validate token
        $this->assertTrue(validateCSRFToken($token1));
        $this->assertFalse(validateCSRFToken('invalid-token'));
    }
}

// Include the security functions for testing
require_once __DIR__ . '/../../includes/security.php';

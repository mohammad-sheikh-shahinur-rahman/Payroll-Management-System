<?php
/**
 * Two-Factor Authentication Class for Payroll Management System
 * Provides secure 2FA implementation using TOTP (Time-based One-Time Password)
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

class TwoFactorAuth {
    private $tfa;
    private $pdo;
    
    public function __construct() {
        global $pdo;
        $this->pdo = $pdo;
        
        // Initialize TFA with application name
        $appName = getCompanySetting('company_name', 'Payroll System');
        $this->tfa = new RobThree\Auth\TwoFactorAuth($appName);
    }
    
    /**
     * Enable 2FA for a user
     */
    public function enable2FA($userId) {
        try {
            // Generate secret key
            $secret = $this->tfa->createSecret();
            
            // Generate backup codes
            $backupCodes = $this->generateBackupCodes();
            
            // Store in database
            $stmt = $this->pdo->prepare("
                INSERT INTO two_factor_auth (user_id, secret_key, backup_codes, is_enabled) 
                VALUES (?, ?, ?, 1) 
                ON DUPLICATE KEY UPDATE 
                secret_key = ?, backup_codes = ?, is_enabled = 1
            ");
            
            $backupCodesJson = json_encode($backupCodes);
            $stmt->execute([$userId, $secret, $backupCodesJson, $secret, $backupCodesJson]);
            
            return [
                'success' => true,
                'secret' => $secret,
                'qr_code' => $this->tfa->getQRCodeImageAsDataUri($secret, $this->getUserEmail($userId)),
                'backup_codes' => $backupCodes
            ];
            
        } catch (Exception $e) {
            error_log("2FA enable error: " . $e->getMessage());
            return ['success' => false, 'error' => 'Failed to enable 2FA'];
        }
    }
    
    /**
     * Disable 2FA for a user
     */
    public function disable2FA($userId) {
        try {
            $stmt = $this->pdo->prepare("
                UPDATE two_factor_auth 
                SET is_enabled = 0, secret_key = '', backup_codes = '' 
                WHERE user_id = ?
            ");
            $stmt->execute([$userId]);
            
            return ['success' => true];
            
        } catch (Exception $e) {
            error_log("2FA disable error: " . $e->getMessage());
            return ['success' => false, 'error' => 'Failed to disable 2FA'];
        }
    }
    
    /**
     * Verify 2FA code
     */
    public function verifyCode($userId, $code) {
        try {
            // Get user's 2FA secret
            $stmt = $this->pdo->prepare("
                SELECT secret_key, backup_codes 
                FROM two_factor_auth 
                WHERE user_id = ? AND is_enabled = 1
            ");
            $stmt->execute([$userId]);
            $result = $stmt->fetch();
            
            if (!$result) {
                return ['success' => false, 'error' => '2FA not enabled'];
            }
            
            // Check if it's a backup code
            $backupCodes = json_decode($result['backup_codes'], true) ?: [];
            if (in_array($code, $backupCodes)) {
                // Remove used backup code
                $this->removeBackupCode($userId, $code);
                return ['success' => true, 'type' => 'backup'];
            }
            
            // Verify TOTP code
            $isValid = $this->tfa->verifyCode($result['secret_key'], $code);
            
            return [
                'success' => $isValid,
                'error' => $isValid ? null : 'Invalid 2FA code'
            ];
            
        } catch (Exception $e) {
            error_log("2FA verification error: " . $e->getMessage());
            return ['success' => false, 'error' => 'Verification failed'];
        }
    }
    
    /**
     * Check if user has 2FA enabled
     */
    public function isEnabled($userId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT is_enabled 
                FROM two_factor_auth 
                WHERE user_id = ?
            ");
            $stmt->execute([$userId]);
            $result = $stmt->fetch();
            
            return $result && $result['is_enabled'] == 1;
            
        } catch (Exception $e) {
            error_log("2FA check error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get 2FA status and details
     */
    public function getStatus($userId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT is_enabled, backup_codes 
                FROM two_factor_auth 
                WHERE user_id = ?
            ");
            $stmt->execute([$userId]);
            $result = $stmt->fetch();
            
            if (!$result) {
                return [
                    'enabled' => false,
                    'backup_codes_remaining' => 0
                ];
            }
            
            $backupCodes = json_decode($result['backup_codes'], true) ?: [];
            
            return [
                'enabled' => $result['is_enabled'] == 1,
                'backup_codes_remaining' => count($backupCodes)
            ];
            
        } catch (Exception $e) {
            error_log("2FA status error: " . $e->getMessage());
            return ['enabled' => false, 'backup_codes_remaining' => 0];
        }
    }
    
    /**
     * Generate new backup codes
     */
    public function regenerateBackupCodes($userId) {
        try {
            $backupCodes = $this->generateBackupCodes();
            $backupCodesJson = json_encode($backupCodes);
            
            $stmt = $this->pdo->prepare("
                UPDATE two_factor_auth 
                SET backup_codes = ? 
                WHERE user_id = ?
            ");
            $stmt->execute([$backupCodesJson, $userId]);
            
            return ['success' => true, 'backup_codes' => $backupCodes];
            
        } catch (Exception $e) {
            error_log("2FA backup codes regeneration error: " . $e->getMessage());
            return ['success' => false, 'error' => 'Failed to regenerate backup codes'];
        }
    }
    
    /**
     * Generate QR code for setup
     */
    public function generateQRCode($userId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT secret_key 
                FROM two_factor_auth 
                WHERE user_id = ? AND is_enabled = 1
            ");
            $stmt->execute([$userId]);
            $result = $stmt->fetch();
            
            if (!$result) {
                return ['success' => false, 'error' => '2FA not enabled'];
            }
            
            $qrCode = $this->tfa->getQRCodeImageAsDataUri(
                $result['secret_key'], 
                $this->getUserEmail($userId)
            );
            
            return ['success' => true, 'qr_code' => $qrCode];
            
        } catch (Exception $e) {
            error_log("2FA QR code generation error: " . $e->getMessage());
            return ['success' => false, 'error' => 'Failed to generate QR code'];
        }
    }
    
    /**
     * Generate backup codes
     */
    private function generateBackupCodes() {
        $codes = [];
        for ($i = 0; $i < 10; $i++) {
            $codes[] = strtoupper(substr(md5(uniqid() . time() . $i), 0, 8));
        }
        return $codes;
    }
    
    /**
     * Remove used backup code
     */
    private function removeBackupCode($userId, $usedCode) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT backup_codes 
                FROM two_factor_auth 
                WHERE user_id = ?
            ");
            $stmt->execute([$userId]);
            $result = $stmt->fetch();
            
            if ($result) {
                $backupCodes = json_decode($result['backup_codes'], true) ?: [];
                $backupCodes = array_diff($backupCodes, [$usedCode]);
                
                $stmt = $this->pdo->prepare("
                    UPDATE two_factor_auth 
                    SET backup_codes = ? 
                    WHERE user_id = ?
                ");
                $stmt->execute([json_encode(array_values($backupCodes)), $userId]);
            }
            
        } catch (Exception $e) {
            error_log("2FA backup code removal error: " . $e->getMessage());
        }
    }
    
    /**
     * Get user email for QR code generation
     */
    private function getUserEmail($userId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT u.username, e.email 
                FROM users u 
                LEFT JOIN employees e ON u.employee_id = e.id 
                WHERE u.id = ?
            ");
            $stmt->execute([$userId]);
            $result = $stmt->fetch();
            
            return $result['email'] ?: $result['username'] . '@company.com';
            
        } catch (Exception $e) {
            return 'user@company.com';
        }
    }
    
    /**
     * Validate 2FA setup
     */
    public function validateSetup($userId, $code) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT secret_key 
                FROM two_factor_auth 
                WHERE user_id = ? AND is_enabled = 0
            ");
            $stmt->execute([$userId]);
            $result = $stmt->fetch();
            
            if (!$result) {
                return ['success' => false, 'error' => 'No pending 2FA setup found'];
            }
            
            $isValid = $this->tfa->verifyCode($result['secret_key'], $code);
            
            if ($isValid) {
                // Enable 2FA
                $stmt = $this->pdo->prepare("
                    UPDATE two_factor_auth 
                    SET is_enabled = 1 
                    WHERE user_id = ?
                ");
                $stmt->execute([$userId]);
            }
            
            return [
                'success' => $isValid,
                'error' => $isValid ? null : 'Invalid verification code'
            ];
            
        } catch (Exception $e) {
            error_log("2FA setup validation error: " . $e->getMessage());
            return ['success' => false, 'error' => 'Setup validation failed'];
        }
    }
}

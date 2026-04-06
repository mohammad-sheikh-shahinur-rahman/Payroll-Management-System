<?php

use PHPUnit\Framework\TestCase;

/**
 * Unit tests for salary calculation functionality
 */
class SalaryCalculationTest extends TestCase
{
    /**
     * Test basic salary calculation
     */
    public function testBasicSalaryCalculation()
    {
        $basicSalary = 5000.00;
        $allowances = [2000.00, 500.00, 300.00, 200.00]; // HRA, Transport, Food, Other
        $deductions = [500.00, 500.00]; // Tax, PF
        
        $netSalary = calculateNetSalary($basicSalary, $allowances, $deductions);
        
        $expectedNetSalary = 5000.00 + 3000.00 - 1000.00; // 7000.00
        $this->assertEquals($expectedNetSalary, $netSalary);
    }
    
    /**
     * Test salary calculation with zero allowances
     */
    public function testSalaryCalculationWithZeroAllowances()
    {
        $basicSalary = 4000.00;
        $allowances = [];
        $deductions = [400.00, 400.00]; // Tax, PF
        
        $netSalary = calculateNetSalary($basicSalary, $allowances, $deductions);
        
        $expectedNetSalary = 4000.00 - 800.00; // 3200.00
        $this->assertEquals($expectedNetSalary, $netSalary);
    }
    
    /**
     * Test salary calculation with zero deductions
     */
    public function testSalaryCalculationWithZeroDeductions()
    {
        $basicSalary = 6000.00;
        $allowances = [2400.00, 500.00, 300.00, 200.00]; // HRA, Transport, Food, Other
        $deductions = [];
        
        $netSalary = calculateNetSalary($basicSalary, $allowances, $deductions);
        
        $expectedNetSalary = 6000.00 + 3400.00; // 9400.00
        $this->assertEquals($expectedNetSalary, $netSalary);
    }
    
    /**
     * Test salary calculation with decimal values
     */
    public function testSalaryCalculationWithDecimals()
    {
        $basicSalary = 3750.50;
        $allowances = [1500.25, 250.75, 150.00, 100.50];
        $deductions = [375.05, 375.05];
        
        $netSalary = calculateNetSalary($basicSalary, $allowances, $deductions);
        
        $expectedNetSalary = 3750.50 + 2001.50 - 750.10; // 5001.90
        $this->assertEquals($expectedNetSalary, $netSalary, '', 0.01);
    }
    
    /**
     * Test working days calculation
     */
    public function testWorkingDaysCalculation()
    {
        // Test January 2024 (22 working days)
        $workingDays = getWorkingDaysInMonth(2024, 1);
        $this->assertEquals(22, $workingDays);
        
        // Test February 2024 (21 working days)
        $workingDays = getWorkingDaysInMonth(2024, 2);
        $this->assertEquals(21, $workingDays);
        
        // Test March 2024 (21 working days)
        $workingDays = getWorkingDaysInMonth(2024, 3);
        $this->assertEquals(21, $workingDays);
    }
    
    /**
     * Test currency formatting
     */
    public function testCurrencyFormatting()
    {
        $amount = 1234.56;
        
        // Test USD formatting
        $formatted = formatCurrency($amount, 'USD');
        $this->assertEquals('$1,234.56', $formatted);
        
        // Test EUR formatting
        $formatted = formatCurrency($amount, 'EUR');
        $this->assertEquals('€1,234.56', $formatted);
        
        // Test GBP formatting
        $formatted = formatCurrency($amount, 'GBP');
        $this->assertEquals('£1,234.56', $formatted);
        
        // Test unknown currency (should default to USD)
        $formatted = formatCurrency($amount, 'UNKNOWN');
        $this->assertEquals('$1,234.56', $formatted);
    }
    
    /**
     * Test month name retrieval
     */
    public function testMonthNameRetrieval()
    {
        $this->assertEquals('January', getMonthName(1));
        $this->assertEquals('February', getMonthName(2));
        $this->assertEquals('March', getMonthName(3));
        $this->assertEquals('April', getMonthName(4));
        $this->assertEquals('May', getMonthName(5));
        $this->assertEquals('June', getMonthName(6));
        $this->assertEquals('July', getMonthName(7));
        $this->assertEquals('August', getMonthName(8));
        $this->assertEquals('September', getMonthName(9));
        $this->assertEquals('October', getMonthName(10));
        $this->assertEquals('November', getMonthName(11));
        $this->assertEquals('December', getMonthName(12));
        
        // Test invalid month
        $this->assertEquals('Unknown', getMonthName(13));
        $this->assertEquals('Unknown', getMonthName(0));
    }
}

// Include the functions file for testing
require_once __DIR__ . '/../../includes/functions.php';

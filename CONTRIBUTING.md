# Contributing to Payroll Management System

Thank you for your interest in contributing to the Payroll Management System! This document provides guidelines and information for contributors.

## 🚀 Quick Start

1. **Fork the repository**
2. **Create a feature branch**: `git checkout -b feature/amazing-feature`
3. **Make your changes** following the guidelines below
4. **Run tests**: `composer test`
5. **Submit a pull request**

## 📋 Development Setup

### Prerequisites
- PHP 8.0 or higher
- MySQL 5.7 or higher
- Composer
- Git

### Local Development Setup

1. **Clone your fork**
   ```bash
   git clone https://github.com/yourusername/payroll-system.git
   cd payroll-system
   ```

2. **Install dependencies**
   ```bash
   composer install
   composer install --dev  # For development dependencies
   ```

3. **Configure environment**
   ```bash
   cp .env.example .env
   # Edit .env with your local settings
   ```

4. **Set up database**
   ```bash
   php setup-database.php
   php migrate.php migrate
   ```

5. **Run code quality checks**
   ```bash
   composer lint          # PHP-CS-Fixer
   composer stan          # PHPStan static analysis
   composer test          # PHPUnit tests
   ```

## 📝 Code Style Guidelines

### PHP Code Style (PSR-12)

We follow PSR-12 coding standards. Use PHP-CS-Fixer to automatically format your code:

```bash
composer lint
```

### Key Style Rules
- Use 4 spaces for indentation (no tabs)
- Use camelCase for variables and functions
- Use PascalCase for classes
- Use UPPER_CASE for constants
- Add type hints and return types where possible
- Add PHPDoc comments for all public methods

### Example
```php
<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Employee;
use App\Services\SalaryCalculator;

class EmployeeController
{
    private SalaryCalculator $calculator;

    public function __construct(SalaryCalculator $calculator)
    {
        $this->calculator = $calculator;
    }

    /**
     * Calculate employee salary for the given month
     */
    public function calculateSalary(int $employeeId, int $month, int $year): array
    {
        $employee = Employee::find($employeeId);
        
        if (!$employee) {
            throw new \InvalidArgumentException('Employee not found');
        }

        return $this->calculator->calculate($employee, $month, $year);
    }
}
```

## 🧪 Testing Guidelines

### Writing Tests

1. **Unit Tests**: Test individual functions and methods
2. **Integration Tests**: Test database interactions and file operations
3. **Security Tests**: Test security functions and vulnerabilities

### Test Structure

```php
<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Services\SalaryCalculator;

class SalaryCalculatorTest extends TestCase
{
    private SalaryCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new SalaryCalculator();
    }

    public function testCalculateBasicSalary(): void
    {
        $result = $this->calculator->calculateBasicSalary(50000, 22);
        
        $this->assertEquals(2272.73, $result, '', 0.01);
    }

    public function testCalculateOvertime(): void
    {
        $result = $this->calculator->calculateOvertime(100, 5);
        
        $this->assertEquals(750, $result);
    }
}
```

### Running Tests

```bash
# Run all tests
composer test

# Run specific test suite
composer test:unit
composer test:integration
composer test:security

# Run with coverage
composer test:coverage
```

## 🔒 Security Guidelines

### Security Checklist

Before submitting code, ensure:

- [ ] All user inputs are validated and sanitized
- [ ] SQL queries use prepared statements
- [ ] Output is properly escaped to prevent XSS
- [ ] CSRF tokens are included in all forms
- [ ] File uploads are validated and secured
- [ ] Authentication and authorization are properly implemented
- [ ] Sensitive data is not logged or exposed
- [ ] Error messages don't reveal system information

### Security Testing

```bash
# Run security tests
composer test:security

# Run static analysis for security issues
composer stan
```

## 🗄️ Database Guidelines

### Migrations

When making database changes:

1. **Create a new migration**
   ```bash
   php migrate.php create add_new_table
   ```

2. **Write the migration**
   ```php
   <?php

   return [
       'up' => "
           CREATE TABLE new_table (
               id INT AUTO_INCREMENT PRIMARY KEY,
               name VARCHAR(255) NOT NULL,
               created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
           ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
       ",
       'down' => "DROP TABLE IF EXISTS new_table;"
   ];
   ```

3. **Test the migration**
   ```bash
   php migrate.php migrate
   php migrate.php rollback
   php migrate.php migrate
   ```

### Database Conventions

- Use `snake_case` for table and column names
- Include `created_at` and `updated_at` timestamps
- Use `id` as primary key (auto-increment)
- Add proper indexes for frequently queried columns
- Use foreign key constraints where appropriate

## 🚀 Feature Development

### Feature Branch Workflow

1. **Create feature branch**
   ```bash
   git checkout -b feature/new-feature
   ```

2. **Make changes**
   - Write code following style guidelines
   - Add tests for new functionality
   - Update documentation

3. **Commit changes**
   ```bash
   git add .
   git commit -m "feat: add new feature description"
   ```

4. **Push and create PR**
   ```bash
   git push origin feature/new-feature
   ```

### Commit Message Format

We use [Conventional Commits](https://www.conventionalcommits.org/):

```
type(scope): description

[optional body]

[optional footer]
```

Types:
- `feat`: New feature
- `fix`: Bug fix
- `docs`: Documentation changes
- `style`: Code style changes (formatting, etc.)
- `refactor`: Code refactoring
- `test`: Adding or updating tests
- `chore`: Maintenance tasks

Examples:
```
feat(auth): add two-factor authentication
fix(salary): correct overtime calculation bug
docs(readme): update installation instructions
```

## 📋 Pull Request Guidelines

### Before Submitting

1. **Ensure tests pass**
   ```bash
   composer test
   composer lint
   composer stan
   ```

2. **Update documentation**
   - Update README.md if needed
   - Add inline documentation
   - Update CHANGELOG.md

3. **Check security**
   - Review for security vulnerabilities
   - Run security tests

### PR Template

```markdown
## Description
Brief description of changes

## Type of Change
- [ ] Bug fix
- [ ] New feature
- [ ] Breaking change
- [ ] Documentation update

## Testing
- [ ] Unit tests added/updated
- [ ] Integration tests added/updated
- [ ] Security tests pass
- [ ] Manual testing completed

## Security
- [ ] Input validation implemented
- [ ] SQL injection prevention
- [ ] XSS protection
- [ ] CSRF protection
- [ ] File upload security

## Checklist
- [ ] Code follows PSR-12 standards
- [ ] Tests pass
- [ ] Documentation updated
- [ ] No security vulnerabilities
- [ ] Migration files included (if needed)
```

## 🐛 Bug Reports

### Bug Report Template

```markdown
## Bug Description
Clear description of the bug

## Steps to Reproduce
1. Go to '...'
2. Click on '...'
3. See error

## Expected Behavior
What should happen

## Actual Behavior
What actually happens

## Environment
- PHP Version: 8.0+
- MySQL Version: 5.7+
- Browser: Chrome/Firefox/Safari
- OS: Windows/macOS/Linux

## Additional Information
Screenshots, logs, etc.
```

## 🚀 Release Process

### For Maintainers

1. **Update version**
   - Update version in `composer.json`
   - Update CHANGELOG.md

2. **Create release branch**
   ```bash
   git checkout -b release/v2.0.0
   ```

3. **Final testing**
   ```bash
   composer test
   composer lint
   composer stan
   ```

4. **Merge and tag**
   ```bash
   git checkout main
   git merge release/v2.0.0
   git tag v2.0.0
   git push origin main --tags
   ```

## 📞 Getting Help

- **Issues**: Use GitHub Issues for bug reports and feature requests
- **Discussions**: Use GitHub Discussions for questions and ideas
- **Security**: Report security vulnerabilities privately to maintainers

## 📄 License

By contributing, you agree that your contributions will be licensed under the MIT License.

---

Thank you for contributing to the Payroll Management System! 🎉

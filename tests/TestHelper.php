<?php

/**
 * TestHelper - Utility class for test assertions and data generation
 */
class TestHelper
{
    // Color constants for terminal output
    const GREEN = "\033[32m";
    const RED = "\033[31m";
    const YELLOW = "\033[33m";
    const BLUE = "\033[34m";
    const RESET = "\033[0m";
    const BOLD = "\033[1m";

    private static $testsPassed = 0;
    private static $testsFailed = 0;
    private static $testsSkipped = 0;
    private static $currentTestSuite = '';
    private static $testResults = [];

    /**
     * Set current test suite name
     */
    public static function setTestSuite($name)
    {
        self::$currentTestSuite = $name;
        echo self::BOLD . self::BLUE . "\n=== Testing: $name ===" . self::RESET . "\n";
    }

    /**
     * Assert that a condition is true
     */
    public static function assertTrue($condition, $message)
    {
        if ($condition) {
            self::$testsPassed++;
            echo self::GREEN . "[PASS] " . $message . self::RESET . "\n";
            self::$testResults[] = ['status' => 'PASS', 'suite' => self::$currentTestSuite, 'message' => $message];
            return true;
        } else {
            self::$testsFailed++;
            echo self::RED . "[FAIL] " . $message . self::RESET . "\n";
            self::$testResults[] = ['status' => 'FAIL', 'suite' => self::$currentTestSuite, 'message' => $message];
            throw new Exception("Assertion failed: $message");
        }
    }

    /**
     * Assert that a condition is false
     */
    public static function assertFalse($condition, $message)
    {
        return self::assertTrue(!$condition, $message);
    }

    /**
     * Assert that two values are equal
     */
    public static function assertEquals($expected, $actual, $message)
    {
        if ($expected == $actual) {
            self::$testsPassed++;
            echo self::GREEN . "[PASS] " . $message . self::RESET . "\n";
            self::$testResults[] = ['status' => 'PASS', 'suite' => self::$currentTestSuite, 'message' => $message];
            return true;
        } else {
            // Handle floating point comparison
            if (is_numeric($expected) && is_numeric($actual) && abs($expected - $actual) < 0.01) {
                self::$testsPassed++;
                echo self::GREEN . "[PASS] " . $message . " (within tolerance)" . self::RESET . "\n";
                self::$testResults[] = ['status' => 'PASS', 'suite' => self::$currentTestSuite, 'message' => $message];
                return true;
            }

            self::$testsFailed++;
            $expectedStr = is_array($expected) ? json_encode($expected) : $expected;
            $actualStr = is_array($actual) ? json_encode($actual) : $actual;
            echo self::RED . "[FAIL] " . $message . " (Expected: $expectedStr, Got: $actualStr)" . self::RESET . "\n";
            self::$testResults[] = ['status' => 'FAIL', 'suite' => self::$currentTestSuite, 'message' => $message, 'expected' => $expectedStr, 'actual' => $actualStr];
            throw new Exception("Assertion failed: $message");
        }
    }

    /**
     * Assert that two values are not equal
     */
    public static function assertNotEquals($expected, $actual, $message)
    {
        if ($expected != $actual) {
            self::$testsPassed++;
            echo self::GREEN . "[PASS] " . $message . self::RESET . "\n";
            self::$testResults[] = ['status' => 'PASS', 'suite' => self::$currentTestSuite, 'message' => $message];
            return true;
        } else {
            self::$testsFailed++;
            echo self::RED . "[FAIL] " . $message . " (Both values are: $expected)" . self::RESET . "\n";
            self::$testResults[] = ['status' => 'FAIL', 'suite' => self::$currentTestSuite, 'message' => $message];
            throw new Exception("Assertion failed: $message");
        }
    }

    /**
     * Assert that a value is null
     */
    public static function assertNull($value, $message)
    {
        return self::assertTrue($value === null, $message);
    }

    /**
     * Assert that a value is not null
     */
    public static function assertNotNull($value, $message)
    {
        return self::assertTrue($value !== null, $message);
    }

    /**
     * Assert that an array contains a key
     */
    public static function assertArrayHasKey($key, $array, $message)
    {
        return self::assertTrue(array_key_exists($key, $array), $message);
    }

    /**
     * Assert that a value is greater than another
     */
    public static function assertGreaterThan($threshold, $actual, $message)
    {
        return self::assertTrue($actual > $threshold, "$message (Expected > $threshold, Got: $actual)");
    }

    /**
     * Assert that a value is less than another
     */
    public static function assertLessThan($threshold, $actual, $message)
    {
        return self::assertTrue($actual < $threshold, "$message (Expected < $threshold, Got: $actual)");
    }

    /**
     * Assert that an array is empty
     */
    public static function assertEmpty($array, $message)
    {
        return self::assertTrue(empty($array), $message);
    }

    /**
     * Assert that an array is not empty
     */
    public static function assertNotEmpty($array, $message)
    {
        return self::assertTrue(!empty($array), $message);
    }

    /**
     * Assert that a string contains a substring
     */
    public static function assertContains($needle, $haystack, $message)
    {
        return self::assertTrue(strpos($haystack, $needle) !== false, $message);
    }

    /**
     * Skip a test
     */
    public static function skip($message)
    {
        self::$testsSkipped++;
        echo self::YELLOW . "[SKIP] " . $message . self::RESET . "\n";
        self::$testResults[] = ['status' => 'SKIP', 'suite' => self::$currentTestSuite, 'message' => $message];
    }

    /**
     * Get test statistics
     */
    public static function getStats()
    {
        return [
            'passed' => self::$testsPassed,
            'failed' => self::$testsFailed,
            'skipped' => self::$testsSkipped,
            'total' => self::$testsPassed + self::$testsFailed + self::$testsSkipped
        ];
    }

    /**
     * Get all test results
     */
    public static function getResults()
    {
        return self::$testResults;
    }

    /**
     * Reset test counters
     */
    public static function reset()
    {
        self::$testsPassed = 0;
        self::$testsFailed = 0;
        self::$testsSkipped = 0;
        self::$testResults = [];
    }

    /**
     * Print test summary
     */
    public static function printSummary()
    {
        $stats = self::getStats();
        echo "\n" . self::BOLD . "=== Test Summary ===" . self::RESET . "\n";
        echo self::GREEN . "Passed: " . $stats['passed'] . self::RESET . "\n";
        echo self::RED . "Failed: " . $stats['failed'] . self::RESET . "\n";
        echo self::YELLOW . "Skipped: " . $stats['skipped'] . self::RESET . "\n";
        echo self::BOLD . "Total: " . $stats['total'] . self::RESET . "\n";

        if ($stats['failed'] == 0) {
            echo "\n" . self::GREEN . self::BOLD . "✓ ALL TESTS PASSED!" . self::RESET . "\n";
        } else {
            echo "\n" . self::RED . self::BOLD . "✗ SOME TESTS FAILED" . self::RESET . "\n";
        }
    }

    /**
     * Generate unique timestamp-based identifier
     */
    public static function generateUniqueId()
    {
        return time() . '_' . mt_rand(1000, 9999);
    }

    /**
     * Clean up test data from database
     */
    public static function cleanupTestData($db, $uniqueId)
    {
        try {
            // Delete test data in reverse order of dependencies
            $db->exec("DELETE FROM purchase_costs WHERE header_id IN (SELECT id FROM purchase_headers WHERE doc_no LIKE '%$uniqueId%')");
            $db->exec("DELETE FROM purchase_lines WHERE header_id IN (SELECT id FROM purchase_headers WHERE doc_no LIKE '%$uniqueId%')");
            $db->exec("DELETE FROM purchase_headers WHERE doc_no LIKE '%$uniqueId%'");

            $db->exec("DELETE FROM quotation_lines WHERE header_id IN (SELECT id FROM quotations WHERE quote_no LIKE '%$uniqueId%')");
            // $db->exec("DELETE FROM inventory_reservations WHERE quotation_id IN (SELECT id FROM quotations WHERE quote_no LIKE '%$uniqueId%')");
            $db->exec("DELETE FROM quotations WHERE quote_no LIKE '%$uniqueId%'");

            $db->exec("DELETE FROM export_invoice_lines WHERE invoice_id IN (SELECT id FROM export_invoices WHERE invoice_no LIKE '%$uniqueId%')");
            $db->exec("DELETE FROM export_invoices WHERE invoice_no LIKE '%$uniqueId%'");

            $db->exec("DELETE FROM payments WHERE invoice_id IN (SELECT id FROM export_invoices WHERE invoice_no LIKE '%$uniqueId%')");

            $db->exec("DELETE FROM shipments WHERE tracking_no LIKE '%$uniqueId%'");

            $db->exec("DELETE FROM items WHERE code LIKE '%$uniqueId%'");
            $db->exec("DELETE FROM customers WHERE name LIKE '%TEST-$uniqueId%'");
            $db->exec("DELETE FROM suppliers WHERE name LIKE '%TEST-$uniqueId%'");

            echo self::YELLOW . "[CLEANUP] Test data cleaned up for ID: $uniqueId" . self::RESET . "\n";
        } catch (Exception $e) {
            echo self::RED . "[CLEANUP ERROR] " . $e->getMessage() . self::RESET . "\n";
        }
    }

    /**
     * Create test customer
     */
    public static function createTestCustomer($db, $uniqueId)
    {
        $stmt = $db->prepare("INSERT INTO customers (name, email, phone, address_line1, city, state, postal_code, country, tax_number) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            "TEST-CUSTOMER-$uniqueId",
            "test$uniqueId@example.com",
            "1234567890",
            "Test Address",
            "Test City",
            "Test State",
            "12345",
            "Test Country",
            "TAX-$uniqueId"
        ]);
        return $db->lastInsertId();
    }

    /**
     * Create test supplier
     */
    public static function createTestSupplier($db, $uniqueId)
    {
        $stmt = $db->prepare("INSERT INTO suppliers (name, email, phone, address_line1, city, state, postal_code, country, tax_number) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            "TEST-SUPPLIER-$uniqueId",
            "supplier$uniqueId@example.com",
            "9876543210",
            "Supplier Address",
            "Test City",
            "Test State",
            "12345",
            "Test Country",
            "TAX-$uniqueId"
        ]);
        return $db->lastInsertId();
    }

    /**
     * Create test item
     */
    public static function createTestItem($db, $uniqueId, $suffix = '')
    {
        $code = "ITEM-$uniqueId" . ($suffix ? "-$suffix" : '');
        $stmt = $db->prepare("INSERT INTO items (code, name, unit, description) VALUES (?, ?, ?, ?)");
        $stmt->execute([
            $code,
            "Test Item $uniqueId $suffix",
            "PCS",
            "Test item description"
        ]);
        return $db->lastInsertId();
    }

    /**
     * Add stock to item
     */
    public static function addStockToItem($db, $itemId, $quantity)
    {
        $stmt = $db->prepare("INSERT INTO stock_movements (item_id, movement_type, quantity, reference_type, reference_id, movement_date) VALUES (?, 'IN', ?, 'MANUAL', 0, ?)");
        $stmt->execute([$itemId, $quantity, date('Y-m-d')]);
    }
}

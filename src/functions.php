<?php

function e($string)
{
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

function redirect($path)
{
    // Define base path (you can also move this to a constant)
    $basePath = '/public/';

    // If path contains index.php?page=, use it directly
    // Otherwise, build the URL with index.php?page=
    if (strpos($path, 'index.php') !== false) {
        header("Location: " . $basePath . ltrim($path, '/'));
    } else {
        header("Location: " . $basePath . "index.php?page=" . ltrim($path, '/'));
    }
    exit;
}

function get_db()
{
    return Database::getInstance()->getConnection();
}

/**
 * Format currency amount with proper symbol
 * For INR amounts, always show ₹ symbol
 * For other currencies, show the currency code
 */
function formatCurrency($amount, $currencyCode = 'INR')
{
    $formatted = number_format($amount, 2);

    // Always use ₹ for INR display
    if (strtoupper($currencyCode) === 'INR' || strtoupper($currencyCode) === 'USD') {
        return '₹' . $formatted;
    }

    // For other currencies, show currency code
    return $currencyCode . ' ' . $formatted;
}

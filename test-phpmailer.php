<?php
/**
 * Test PHPMailer Installation
 * Run this to verify PHPMailer is working
 */

echo "<h2>Testing PHPMailer Installation</h2>";

// Check if autoload exists
if (file_exists('vendor/autoload.php')) {
    echo "✓ vendor/autoload.php found<br>";
} else {
    echo "✗ vendor/autoload.php NOT FOUND<br>";
    echo "Please create vendor/autoload.php<br>";
    exit;
}

// Load PHPMailer
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Check if PHPMailer class exists
if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
    echo "✓ PHPMailer class loaded successfully<br>";
} else {
    echo "✗ PHPMailer class NOT FOUND<br>";
    echo "Check your vendor/phpmailer/phpmailer/src/ folder<br>";
    exit;
}

// Create instance
try {
    $mail = new PHPMailer(true);
    echo "✓ PHPMailer instance created successfully<br>";
} catch (Exception $e) {
    echo "✗ Error creating PHPMailer: " . $e->getMessage() . "<br>";
    exit;
}

// Check required files
$required_files = [
    'vendor/phpmailer/phpmailer/src/PHPMailer.php',
    'vendor/phpmailer/phpmailer/src/SMTP.php',
    'vendor/phpmailer/phpmailer/src/Exception.php'
];

echo "<br><h3>Checking Required Files:</h3>";
foreach ($required_files as $file) {
    if (file_exists($file)) {
        echo "✓ $file<br>";
    } else {
        echo "✗ $file NOT FOUND<br>";
    }
}

echo "<br><h2>🎉 PHPMailer is installed correctly!</h2>";
echo "<p>You can now configure email settings in config/email-config.php</p>";
echo "<p style='color: red;'><strong>IMPORTANT:</strong> Delete this test file after verification!</p>";
?>
<?php
/**
 * Database Configuration
 * AI-Assisted Cybersecurity Risk Assessment & Security Audit Platform
 */

return [
    'host' => 'localhost',
    'database' => 'cybersecurity_audit',
    'username' => 'root',
    'password' => 'bie123',
    'charset' => 'utf8mb4',
    'options' => [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]
];

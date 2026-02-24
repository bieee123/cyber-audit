<?php
/**
 * Application Configuration
 * AI-Assisted Cybersecurity Risk Assessment & Security Audit Platform
 */

return [
    'app_name' => 'CyberSecurity Audit Platform',
    'base_url' => 'http://localhost/mini-project',
    'session_name' => 'cyber_audit_session',

    // File Upload Settings
    'upload_dir' => __DIR__ . '/../assets/uploads/',
    'max_file_size' => 10 * 1024 * 1024, // 10MB
    'allowed_extensions' => ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'txt', 'log', 'zip'],

    // AI Configuration (Supports OpenAI, Gemini, Grok)
    // Set AI_PROVIDER to: 'openai', 'gemini', or 'grok'
    'ai_provider' => getenv('AI_PROVIDER') ?: 'openai',
    'ai_api_key' => getenv('AI_API_KEY') ?: '',
    'ai_model' => getenv('AI_MODEL') ?: 'gpt-3.5-turbo',
    
    // API URLs for different providers
    'ai_api_urls' => [
        'openai' => 'https://api.openai.com/v1/chat/completions',
        'gemini' => 'https://generativelanguage.googleapis.com/v1beta/models/',
        'grok' => 'https://api.x.ai/v1/chat/completions',
    ],

    // Security
    'password_min_length' => 8,
    'session_timeout' => 3600, // 1 hour

    // Compliance Thresholds
    'compliance_secure' => 85,
    'compliance_acceptable' => 60,
];

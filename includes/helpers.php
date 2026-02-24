<?php
/**
 * Common Helper Functions
 */

/**
 * Sanitize output for HTML
 */
function e(string $string): string {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect to a URL
 */
function redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}

/**
 * Get POST data safely
 */
function post(string $key, $default = null) {
    return $_POST[$key] ?? $default;
}

/**
 * Get GET data safely
 */
function get(string $key, $default = null) {
    return $_GET[$key] ?? $default;
}

/**
 * Format date
 */
function formatDate($date, string $format = 'M d, Y'): string {
    if ($date instanceof DateTime) {
        return $date->format($format);
    }
    return date($format, strtotime($date));
}

/**
 * Format number
 */
function formatNumber($number, int $decimals = 2): string {
    return number_format($number, $decimals);
}

/**
 * Get risk level class for CSS
 */
function getRiskLevelClass(string $level): string {
    return match($level) {
        'critical' => 'bg-red-600 text-white',
        'high' => 'bg-orange-500 text-white',
        'medium' => 'bg-yellow-500 text-black',
        'low' => 'bg-green-500 text-white',
        default => 'bg-gray-500 text-white',
    };
}

/**
 * Get risk level info from score (for vulnerabilities)
 */
function getRiskLevelFromScore(int $score): array {
    if ($score >= 10) return ['class' => 'bg-red-600 text-white', 'label' => 'Critical'];
    if ($score >= 7) return ['class' => 'bg-orange-500 text-white', 'label' => 'High'];
    if ($score >= 4) return ['class' => 'bg-yellow-500 text-black', 'label' => 'Medium'];
    return ['class' => 'bg-green-500 text-white', 'label' => 'Low'];
}

/**
 * Get compliance status class
 */
function getComplianceClass(float $percentage): string {
    if ($percentage >= 85) {
        return 'text-green-600 font-semibold';
    } elseif ($percentage >= 60) {
        return 'text-yellow-600 font-semibold';
    }
    return 'text-red-600 font-semibold';
}

/**
 * Get compliance status label
 */
function getComplianceLabel(float $percentage): string {
    if ($percentage >= 85) {
        return 'Compliant';
    } elseif ($percentage >= 60) {
        return 'Needs Improvement';
    }
    return 'Non-Compliant';
}

/**
 * Get final audit opinion
 */
function getAuditOpinion(float $compliancePercentage, int $criticalRisks): array {
    if ($compliancePercentage >= 85 && $criticalRisks === 0) {
        return ['secure', 'Secure', 'The organization demonstrates a strong security posture with adequate controls in place.'];
    } elseif ($compliancePercentage >= 60) {
        return ['acceptable_risk', 'Acceptable Risk', 'The organization has an acceptable security posture but should address identified gaps.'];
    }
    return ['needs_immediate_action', 'Needs Immediate Action', 'The organization faces significant security risks requiring immediate attention.'];
}

/**
 * Calculate CIA criticality score
 */
function calculateCriticalityScore(string $confidentiality, string $integrity, string $availability): int {
    $scores = ['high' => 3, 'medium' => 2, 'low' => 1];
    return ($scores[$confidentiality] ?? 2) + 
           ($scores[$integrity] ?? 2) + 
           ($scores[$availability] ?? 2);
}

/**
 * Calculate exposure level based on organization profile
 */
function calculateExposureLevel(string $systemType, int $numEmployees, string $businessSector): string {
    $score = 0;
    
    // System type scoring
    $systemScores = [
        'cloud' => 3,
        'web' => 2,
        'mobile' => 2,
        'internal' => 1,
        'hybrid' => 3,
    ];
    $score += $systemScores[$systemType] ?? 2;
    
    // Employee count scoring
    if ($numEmployees > 500) $score += 3;
    elseif ($numEmployees > 100) $score += 2;
    elseif ($numEmployees > 20) $score += 1;
    
    // Business sector scoring (sensitive sectors)
    $sensitiveSectors = ['finance', 'healthcare', 'government', 'education'];
    if (in_array(strtolower($businessSector), $sensitiveSectors)) {
        $score += 2;
    }
    
    // Determine exposure level
    if ($score >= 6) return 'high';
    if ($score >= 4) return 'medium';
    return 'low';
}

/**
 * Format file size
 */
function formatFileSize(int $bytes): string {
    $units = ['B', 'KB', 'MB', 'GB'];
    $i = 0;
    while ($bytes >= 1024 && $i < count($units) - 1) {
        $bytes /= 1024;
        $i++;
    }
    return round($bytes, 2) . ' ' . $units[$i];
}

/**
 * Generate unique ID
 */
function generateId(): string {
    return bin2hex(random_bytes(16));
}

/**
 * Validate email
 */
function isValidEmail(string $email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Debug helper
 */
function dd(...$args): void {
    echo '<pre>';
    foreach ($args as $arg) {
        var_dump($arg);
        echo "\n";
    }
    echo '</pre>';
    exit;
}

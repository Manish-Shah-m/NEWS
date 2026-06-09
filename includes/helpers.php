<?php
require_once dirname(__DIR__) . '/config.php';

/**
 * Generate unique slug from title
 */
function slug_generate(string $title, PDO $pdo, string $table, int $excludeId = 0): string {
    $slug = strtolower(trim($title));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
    $slug = trim($slug, '-');
    
    if (empty($slug)) {
        $slug = 'untitled';
    }
    
    $originalSlug = $slug;
    $counter = 1;
    
    while (true) {
        $stmt = $pdo->prepare("SELECT id FROM {$table} WHERE slug = ? AND id != ?");
        $stmt->execute([$slug, $excludeId]);
        
        if (!$stmt->fetch()) {
            break;
        }
        
        $counter++;
        $slug = $originalSlug . '-' . $counter;
    }
    
    return $slug;
}

/**
 * Convert datetime to relative time ago format
 */
function time_ago(string $datetime): string {
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;
    
    if ($diff < 60) {
        return 'just now';
    } elseif ($diff < 3600) {
        $mins = floor($diff / 60);
        return $mins . ' minute' . ($mins > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 2592000) {
        $weeks = floor($diff / 604800);
        return $weeks . ' week' . ($weeks > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 31536000) {
        $months = floor($diff / 2592000);
        return $months . ' month' . ($months > 1 ? 's' : '') . ' ago';
    } else {
        $years = floor($diff / 31536000);
        return $years . ' year' . ($years > 1 ? 's' : '') . ' ago';
    }
}

/**
 * Truncate text to specified limit
 */
function truncate(string $text, int $limit = 100): string {
    $text = strip_tags($text);
    if (mb_strlen($text) <= $limit) {
        return $text;
    }
    return mb_substr($text, 0, $limit) . '...';
}

/**
 * Sanitize output for HTML display
 */
function sanitize_output(?string $str): string {
    if ($str === null) {
        return '';
    }
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

/**
 * Calculate reading time in minutes
 */
function reading_time(string $content): int {
    $wordCount = str_word_count(strip_tags($content));
    $minutes = ceil($wordCount / 200);
    return max(1, $minutes);
}

/**
 * Return 'active' class if current page matches
 */
function active_nav(string $page): string {
    $currentPage = basename($_SERVER['PHP_SELF']);
    return ($currentPage === $page) ? 'active' : '';
}

/**
 * Get absolute URL for the site
 */
function url(string $path = ''): string {
    return BASE_URL . ltrim($path, '/');
}

/**
 * Get asset URL
 */
function asset(string $path): string {
    return BASE_URL . 'assets/' . ltrim($path, '/');
}

/**
 * Highlight search term in text
 */
function highlight_search(string $text, string $query): string {
    if (empty($query)) {
        return sanitize_output($text);
    }
    
    $text = sanitize_output($text);
    $pattern = '/(' . preg_quote($query, '/') . ')/i';
    return preg_replace($pattern, '<mark>$1</mark>', $text);
}
<?php
/**
 * Path Configuration
 * Equipment Lending CMS
 * 
 * This file ensures all redirects work correctly regardless of the project location.
 * The base path is automatically detected from the current script location.
 */

// Get the base path of the project
// This automatically detects if the project is in a subdirectory
$script_name = $_SERVER['SCRIPT_NAME'];
$script_dir = dirname($script_name);

// Remove leading slash and normalize
$base_path = rtrim($script_dir, '/');
if ($base_path === '') {
    $base_path = '/';
} else {
    $base_path = '/' . ltrim($base_path, '/');
}

// Define base path constant
define('BASE_PATH', $base_path);

/**
 * Get the full URL path for redirects
 * This ensures redirects work correctly whether the project is at root or in a subdirectory
 * 
 * @param string $path Relative path (e.g., 'login.php', 'dashboard.php')
 * @return string Full path with base directory
 */
function getPath($path) {
    // Remove leading slash if present
    $path = ltrim($path, '/');
    
    // If base path is root, return just the path
    if (BASE_PATH === '/') {
        return $path;
    }
    
    // Otherwise, prepend base path
    return BASE_PATH . '/' . $path;
}

/**
 * Redirect helper function
 * Ensures redirects work correctly with the project base path
 * 
 * @param string $path Relative path to redirect to
 * @param int $code HTTP status code (default: 302)
 */
function redirect($path, $code = 302) {
    $url = getPath($path);
    header('Location: ' . $url, true, $code);
    exit();
}

?>


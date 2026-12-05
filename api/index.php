<?php
// =====================================================
// AKWAABA 360
// VERCEL SINGLE-FUNCTION PHP FRONT CONTROLLER (api/index.php)
// Routes both root (/) and /akwaaba/* URLs cleanly inside a
// single Vercel serverless function (staying within the
// Vercel Hobby plan 12-function limit) while preserving
// Apache/XAMPP SCRIPT_NAME and working-directory behavior.
// =====================================================

// Resolve canonical project root directory (one level above /api).
$rootDir = realpath(__DIR__ . '/..'); // Absolute path to Akwaaba 360 project root
if ($rootDir === false) { // Guard against unexpected filesystem failure
    http_response_code(500); // Internal Server Error
    exit('Application root could not be resolved.'); // Stop execution safely
}

// Parse and decode the requested URL path without its query string.
$rawUri = (string) ($_SERVER['REQUEST_URI'] ?? '/'); // Raw incoming request URI
$reqPath = (string) (parse_url($rawUri, PHP_URL_PATH) ?: '/'); // Extract path component
$reqPath = rawurldecode($reqPath); // Decode percent-encoded characters

// Normalize optional /akwaaba prefix so both /... and /akwaaba/... resolve identically.
if ($reqPath === '/akwaaba' || $reqPath === '/akwaaba/') { // Map /akwaaba root to homepage
    $reqPath = '/'; // Normalize to root
} elseif (strpos($reqPath, '/akwaaba/') === 0) { // Strip leading /akwaaba/ prefix
    $reqPath = substr($reqPath, strlen('/akwaaba')); // Keep clean sub-path
}

// Reject path traversal attempts immediately.
if (strpos($reqPath, '..') !== false || strpos($reqPath, "\0") !== false) { // Block directory traversal & null bytes
    http_response_code(400); // Bad Request
    exit('Invalid path.'); // Abort unsafe request
}

// Map root requests to index.php.
$relPath = ltrim($reqPath, '/'); // Remove leading slash
if ($relPath === '') { // Root URL maps to homepage
    $relPath = 'index.php'; // Default entry page
}

// Block direct web access to private internal directories and dotfiles.
$firstSegment = strtolower(explode('/', $relPath)[0]); // Extract top-level folder or filename
$blockedSegments = ['config', 'includes', 'database', 'vendor', 'api', 'node_modules']; // Internal directories forbidden via HTTP
if (str_starts_with($firstSegment, '.') || in_array($firstSegment, $blockedSegments, true)) { // Deny hidden or private paths
    http_response_code(404); // Not Found
    exit('Not found.'); // Stop execution
}

// Resolve target filesystem path strictly inside the project root.
$candidatePath = realpath($rootDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relPath)); // Canonical target path
if ($candidatePath !== false && is_dir($candidatePath)) { // Handle directory requests by checking for index.php
    $dirIndex = realpath($candidatePath . DIRECTORY_SEPARATOR . 'index.php'); // Look for directory index.php
    if ($dirIndex !== false) { // Use directory index when found
        $candidatePath = $dirIndex; // Switch target to index.php
        $relPath = rtrim($relPath, '/') . '/index.php'; // Update relative script path
    }
}

// Verify resolved file exists and resides inside the application root boundary.
if (
    $candidatePath === false || // File does not exist
    !is_file($candidatePath) || // Target is not a regular file
    !str_starts_with($candidatePath, $rootDir . DIRECTORY_SEPARATOR) // Prevent root escape
) {
    http_response_code(404); // Not Found
    exit('Page not found.'); // Return clean 404 response
}

// Dispatch PHP scripts with normalized server variables and working directory.
$ext = strtolower(pathinfo($candidatePath, PATHINFO_EXTENSION)); // Inspect file extension
if ($ext === 'php') { // Execute target PHP page
    $normalizedRel = str_replace('\\', '/', $relPath); // Normalize path separators to forward slashes
    $_SERVER['SCRIPT_FILENAME'] = $candidatePath; // Match Apache SCRIPT_FILENAME
    $_SERVER['SCRIPT_NAME'] = '/akwaaba/' . $normalizedRel; // Keep /akwaaba/* prefix for active-nav checks
    $_SERVER['PHP_SELF'] = $_SERVER['SCRIPT_NAME']; // Sync PHP_SELF with SCRIPT_NAME
    if ($normalizedRel !== 'feed/media.php') { // Skip session bootstrap for public binary video streams to avoid no-cache headers and DB session locks
        require_once $rootDir . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'session_handler.php'; // Preload MySQL session handler before any page executes
        ak360_start_session(); // Ensure serverless MySQL session is active for every route
    }
    chdir(dirname($candidatePath)); // Set working directory to target script folder for relative paths
    require $candidatePath; // Execute the requested Akwaaba 360 PHP page
    exit; // Finish cleanly
}

// Serve static assets cleanly if a static URL reaches the PHP router as fallback.
$mimeMap = [ // Common web MIME types for static assets
    'css' => 'text/css; charset=UTF-8', // Stylesheets
    'js' => 'application/javascript; charset=UTF-8', // JavaScript files
    'json' => 'application/json; charset=UTF-8', // JSON data
    'svg' => 'image/svg+xml', // Vector graphics
    'png' => 'image/png', // PNG images
    'jpg' => 'image/jpeg', // JPEG images
    'jpeg' => 'image/jpeg', // JPEG images
    'webp' => 'image/webp', // WebP images
    'gif' => 'image/gif', // GIF images
    'ico' => 'image/x-icon', // Favicon
    'mp4' => 'video/mp4', // MP4 video
    'webm' => 'video/webm', // WebM video
    'woff2' => 'font/woff2', // Web fonts
    'woff' => 'font/woff', // Web fonts
];
header('Content-Type: ' . ($mimeMap[$ext] ?? 'application/octet-stream')); // Set response MIME type
header('Cache-Control: public, max-age=86400'); // Cache static assets for 24 hours
readfile($candidatePath); // Stream static file bytes
exit; // Finish cleanly

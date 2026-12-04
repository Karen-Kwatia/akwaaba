<?php
// =====================================================
// AKWAABA 360
// DATABASE & SMTP BOOTSTRAP (includes/db.php)
// Loads local config/config.php when present (XAMPP),
// or connects via cloud environment variables on Vercel.
// =====================================================

$localConfigFile = __DIR__ . '/../config/config.php'; // Path to gitignored local XAMPP config file

if (is_file($localConfigFile)) { // Use local config/config.php when running on XAMPP
    require_once $localConfigFile; // Load local database and SMTP credentials
    if (isset($pdo) && $pdo instanceof PDO) { // Ensure global $pdo reference is synchronized
        $GLOBALS['pdo'] = $pdo; // Export PDO handle to $GLOBALS
    }
} else { // Cloud / Vercel mode: read database & SMTP credentials from environment variables
    $host = trim((string) (getenv('DB_HOST') ?: (getenv('MYSQLHOST') ?: '127.0.0.1'))); // Cloud MySQL hostname (trimmed)
    $port = trim((string) (getenv('DB_PORT') ?: (getenv('MYSQLPORT') ?: '3306'))); // Cloud MySQL port (trimmed)
    $dbname = trim((string) (getenv('DB_NAME') ?: (getenv('MYSQLDATABASE') ?: 'akwaaba360'))); // Cloud MySQL database name (trimmed)
    $username = trim((string) (getenv('DB_USER') ?: (getenv('MYSQLUSER') ?: 'root'))); // Cloud MySQL username (trimmed)
    $envPass = getenv('DB_PASS'); // Read primary DB_PASS environment variable
    if ($envPass === false) { // Fall back to MYSQLPASSWORD when DB_PASS is unset
        $envPass = getenv('MYSQLPASSWORD'); // Read secondary password variable
    }
    $password = ($envPass !== false) ? trim((string) $envPass) : ''; // Final MySQL password string (trimmed)

    $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4"; // Build UTF-8 PDO MySQL DSN
    $options = [ // Configure safe PDO error handling and associative fetching
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, // Throw exceptions on SQL failures
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, // Fetch associative arrays by default
        PDO::ATTR_EMULATE_PREPARES => false, // Enforce native MySQL prepared statements
    ];

    $dbSsl = strtolower(trim((string) (getenv('DB_SSL') ?: ''))); // Read optional TLS/SSL flag for managed cloud DBs
    $needsManagedTls = str_contains(strtolower($host), 'tidbcloud.com') || str_contains(strtolower($host), 'aivencloud.com'); // Auto-enable TLS for TiDB Cloud & Aiven
    if ($needsManagedTls || in_array($dbSsl, ['1', 'true', 'yes', 'required'], true)) { // Enable TLS when required (TiDB Cloud, Aiven, etc.)
        $sslCaPath = getenv('DB_SSL_CA') ?: ''; // Optional explicit CA certificate path from env
        if ($sslCaPath === '' || !is_file($sslCaPath)) { // Auto-detect standard Linux/Vercel Lambda system CA bundle so mysqlnd actually initiates TLS
            $systemCaPaths = [ // Common system CA bundle locations across Vercel AL2023, Debian, and Alpine
                '/etc/pki/tls/certs/ca-bundle.crt', // Amazon Linux 2 / AL2023 (Vercel Serverless default)
                '/etc/ssl/certs/ca-certificates.crt', // Debian / Ubuntu CA bundle
                '/etc/ssl/cert.pem', // Alpine / generic OpenSSL CA bundle
            ];
            foreach ($systemCaPaths as $candidateCa) { // Pick the first readable system CA bundle
                if (is_file($candidateCa) && is_readable($candidateCa)) { // Confirm CA file exists and is readable
                    $sslCaPath = $candidateCa; // Use detected system CA bundle
                    break; // Stop after finding valid CA file
                }
            }
        }
        if ($sslCaPath !== '' && is_file($sslCaPath)) { // Supply CA bundle so PHP PDO MySQL forces a real TLS handshake
            $options[PDO::MYSQL_ATTR_SSL_CA] = $sslCaPath; // Attach CA bundle to force TLS negotiation
        } else { // Fallback cipher hint so mysqlnd still enables TLS if no system CA file exists
            $options[PDO::MYSQL_ATTR_SSL_CIPHER] = 'DEFAULT'; // Force TLS cipher negotiation
        }
        $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false; // Avoid strict hostname-mismatch failures on serverless gateways
    }

    // Export optional SMTP configuration from environment variables for booking & reset emails.
    $smtpHost = getenv('SMTP_HOST') ?: 'smtp.gmail.com'; // SMTP server hostname
    $smtpPort = (int) (getenv('SMTP_PORT') ?: 587); // SMTP server port
    $smtpUsername = getenv('SMTP_USER') ?: ''; // SMTP login username
    $smtpPassword = getenv('SMTP_PASS') ?: ''; // SMTP login password/app password
    $smtpEncryption = getenv('SMTP_ENCRYPTION') ?: 'tls'; // SMTP encryption mode
    $mailFromAddress = getenv('MAIL_FROM_ADDRESS') ?: $smtpUsername; // Outgoing sender email
    $mailFromName = getenv('MAIL_FROM_NAME') ?: 'Akwaaba 360'; // Outgoing sender display name

    $GLOBALS['smtpHost'] = $smtpHost; // Export SMTP host globally
    $GLOBALS['smtpPort'] = $smtpPort; // Export SMTP port globally
    $GLOBALS['smtpUsername'] = $smtpUsername; // Export SMTP user globally
    $GLOBALS['smtpPassword'] = $smtpPassword; // Export SMTP password globally
    $GLOBALS['smtpEncryption'] = $smtpEncryption; // Export SMTP encryption globally
    $GLOBALS['mailFromAddress'] = $mailFromAddress; // Export sender email globally
    $GLOBALS['mailFromName'] = $mailFromName; // Export sender name globally

    try { // Establish cloud MySQL PDO connection safely
        $pdo = new PDO($dsn, $username, $password, $options); // Create PDO connection
        $GLOBALS['pdo'] = $pdo; // Export PDO connection globally
    } catch (PDOException $e) { // Handle connection errors without exposing credentials
        error_log('Cloud DB connection error: ' . $e->getMessage()); // Log technical details privately
        http_response_code(500); // Signal server error
        exit('Database connection failed. Please check your DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS, and DB_SSL environment variables.'); // Friendly setup message
    }
}
?>

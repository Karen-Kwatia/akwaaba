<?php
// =====================================================
// AKWAABA 360
// MYSQL-BACKED PHP SESSION HANDLER (FOR VERCEL SERVERLESS)
// Persists PHP $_SESSION data in MySQL (php_sessions)
// without per-request DDL overhead or redundant writes
// when session data has not changed during a page view.
// =====================================================

if (!class_exists('AkwaabaDbSessionHandler')) { // Declare session handler class once
    class AkwaabaDbSessionHandler implements SessionHandlerInterface // Implement PHP standard session handler
    {
        private PDO $pdo; // Active PDO database connection
        private ?string $lastReadId = null; // Track session ID read during this request
        private ?string $lastReadData = null; // Track session payload to skip unchanged writes

        public function __construct(PDO $pdo) // Accept shared PDO connection
        {
            $this->pdo = $pdo; // Store PDO handle
        }

        private function ensureTableExists(): void // Lazily create php_sessions only when SQLSTATE 42S02 occurs
        {
            $this->pdo->exec( // Create session table with InnoDB engine
                "CREATE TABLE IF NOT EXISTS php_sessions (
                    id VARCHAR(128) NOT NULL PRIMARY KEY,
                    data MEDIUMTEXT NOT NULL,
                    updated_at INT UNSIGNED NOT NULL,
                    INDEX idx_php_sessions_updated (updated_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
            );
        }

        public function open(string $path, string $name): bool // Zero-query open() to eliminate per-request DDL latency
        {
            return true; // Assume php_sessions exists (created lazily if missing)
        }

        public function close(): bool // Nothing to close on shared PDO connection
        {
            return true; // Return success
        }

        #[\ReturnTypeWillChange] // Maintain compatibility across PHP 8.1-8.4
        public function read(string $id): string // Load serialized session data by session ID
        {
            try { // Query stored session payload safely
                $stmt = $this->pdo->prepare("SELECT data FROM php_sessions WHERE id = ? LIMIT 1"); // Prepare read query
                $stmt->execute([$id]); // Bind session ID
                $row = $stmt->fetch(PDO::FETCH_ASSOC); // Fetch session row
                $payload = (is_array($row) && isset($row['data'])) ? (string) $row['data'] : ''; // Extract payload or empty string
                $this->lastReadId = $id; // Remember session ID read
                $this->lastReadData = $payload; // Remember initial payload to detect changes
                return $payload; // Return serialized session string
            } catch (PDOException $e) { // Lazily create php_sessions only if table is missing (42S02)
                if ((string) $e->getCode() === '42S02') { // Table does not exist yet
                    try { // Create table once and return empty session
                        $this->ensureTableExists(); // Bootstrap php_sessions lazily
                    } catch (Throwable $ignore) { // Ignore creation failure cleanly
                        error_log('Session table init error: ' . $ignore->getMessage()); // Log privately
                    }
                } else { // Log unexpected DB read error
                    error_log('Session read error: ' . $e->getMessage()); // Log privately
                }
                $this->lastReadId = $id; // Track session ID
                $this->lastReadData = ''; // Track empty payload
                return ''; // Return empty string
            }
        }

        public function write(string $id, string $data): bool // Persist session only when payload changed or is new
        {
            if ($this->lastReadId === $id && $this->lastReadData === $data) { // Skip redundant DB round trip on read-only clicks
                return true; // Nothing changed — avoid unnecessary INSERT/UPDATE latency
            }
            if ($data === '' && $this->lastReadData === '') { // Do not write empty anonymous guest sessions to MySQL
                return true; // Skip empty guest session write
            }
            try { // Upsert changed session row with current Unix timestamp
                $stmt = $this->pdo->prepare( // Prepare atomic upsert statement
                    "INSERT INTO php_sessions (id, data, updated_at)
                     VALUES (?, ?, ?)
                     ON DUPLICATE KEY UPDATE data = VALUES(data), updated_at = VALUES(updated_at)"
                );
                $ok = $stmt->execute([$id, $data, time()]); // Persist updated session data
                if ($ok) { // Update cached snapshot after successful write
                    $this->lastReadId = $id; // Sync cached ID
                    $this->lastReadData = $data; // Sync cached payload
                }
                return $ok; // Return write status
            } catch (PDOException $e) { // Auto-create table once if 42S02 occurs on first write
                if ((string) $e->getCode() === '42S02') { // Missing php_sessions table
                    try { // Create table and retry write once
                        $this->ensureTableExists(); // Create php_sessions table
                        $retry = $this->pdo->prepare( // Retry upsert statement
                            "INSERT INTO php_sessions (id, data, updated_at)
                             VALUES (?, ?, ?)
                             ON DUPLICATE KEY UPDATE data = VALUES(data), updated_at = VALUES(updated_at)"
                        );
                        return $retry->execute([$id, $data, time()]); // Retry persistence
                    } catch (Throwable $ignore) { // Log failure cleanly
                        error_log('Session retry write error: ' . $ignore->getMessage()); // Log privately
                    }
                } else { // Log write failure
                    error_log('Session write error: ' . $e->getMessage()); // Log privately
                }
                return false; // Signal failure
            }
        }

        public function destroy(string $id): bool // Delete a destroyed session row
        {
            $this->lastReadId = null; // Clear cached session ID
            $this->lastReadData = null; // Clear cached session data
            try { // Remove session record from MySQL
                $stmt = $this->pdo->prepare("DELETE FROM php_sessions WHERE id = ?"); // Prepare delete statement
                return $stmt->execute([$id]); // Execute parameterized delete
            } catch (Throwable $e) { // Log error cleanly
                error_log('Session destroy error: ' . $e->getMessage()); // Log privately
                return false; // Signal failure
            }
        }

        #[\ReturnTypeWillChange] // Maintain compatibility across PHP 8.1-8.4
        public function gc(int $max_lifetime): int|false // Purge expired sessions older than max_lifetime
        {
            try { // Delete stale sessions past expiration threshold
                $stmt = $this->pdo->prepare("DELETE FROM php_sessions WHERE updated_at < ?"); // Prepare cleanup query
                $stmt->execute([time() - $max_lifetime]); // Bind cutoff timestamp
                return $stmt->rowCount(); // Return count of removed sessions
            } catch (Throwable $e) { // Log error cleanly
                error_log('Session gc error: ' . $e->getMessage()); // Log privately
                return false; // Signal failure
            }
        }
    }
}

if (!function_exists('ak360_start_session')) { // Define unified session bootstrap helper once
    /**
     * Start a PHP session safely. On Vercel (or when USE_DB_SESSIONS=1),
     * automatically registers the MySQL session handler before session_start().
     */
    function ak360_start_session(): void // Initialize session with serverless-safe persistence
    {
        if (session_status() !== PHP_SESSION_NONE) { // Skip if session is already active
            return; // Already started
        }

        $isServerless = (bool) (getenv('VERCEL') || getenv('USE_DB_SESSIONS') === '1'); // Detect Vercel or DB-session mode

        if ($isServerless) { // Configure root-scoped secure cookies and MySQL session persistence
            global $pdo; // Keep $pdo in global scope when db.php is loaded from inside this function
            require_once __DIR__ . '/db.php'; // Ensure $pdo is loaded before registering handler
            if (isset($GLOBALS['pdo']) && $GLOBALS['pdo'] instanceof PDO) { // Verify PDO connection exists
                $pdo = $GLOBALS['pdo']; // Sync global $pdo reference
                $handler = new AkwaabaDbSessionHandler($GLOBALS['pdo']); // Instantiate MySQL session handler
                session_set_save_handler($handler, true); // Register handler with shutdown flush
            }
            if (!headers_sent()) { // Set cross-route cookie parameters cleanly before starting session
                $isHttps = ( // Detect HTTPS directly or behind Vercel's reverse proxy
                    (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || // Direct TLS indicator
                    strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https' // Reverse-proxy TLS header
                );
                session_set_cookie_params([ // Configure secure session cookie for root path
                    'lifetime' => 0, // Session cookie expires on browser close
                    'path' => '/', // Work across both / and /akwaaba/* routes
                    'secure' => $isHttps, // Enforce Secure flag when served over HTTPS
                    'httponly' => true, // Prevent JavaScript access to session cookie
                    'samesite' => 'Lax' // Protect against CSRF while keeping normal links working
                ]);
            }
        }

        session_start(); // Start PHP session cleanly
    }
}

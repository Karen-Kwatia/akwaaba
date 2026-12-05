<?php
// =====================================================
// AKWAABA 360
// DATABASE VIDEO STREAMING ENDPOINT (feed/media.php)
// Streams uploaded Experience Feed videos stored in the
// post_media table on read-only serverless hosts (Vercel)
// with full HTTP 206 Range support for iOS Safari & mobile.
// =====================================================

// Release any active PHP session lock immediately so parallel video Range requests never block.
if (session_status() === PHP_SESSION_ACTIVE) { // Check whether a session was started by api/index.php
    session_write_close(); // Close session lock before streaming binary video bytes
}

// Load the database connection directly without requiring authentication (approved videos are public).
require_once __DIR__ . '/../includes/db.php'; // Initialize shared $pdo connection

// Validate the numeric media ID query parameter.
$mediaId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT); // Parse positive integer ID
if (!$mediaId || $mediaId <= 0) { // Reject missing or non-positive IDs
    http_response_code(400); // Bad Request
    exit('Invalid media identifier.'); // Stop execution cleanly
}

try { // Fetch the stored binary video and MIME metadata from post_media
    $stmt = $pdo->prepare( // Prepare parameterized query for the requested media blob
        "SELECT mime_type, file_size, data FROM post_media WHERE id = ? LIMIT 1" // Select single media record
    );
    $stmt->execute([$mediaId]); // Bind validated media ID
    $media = $stmt->fetch(PDO::FETCH_ASSOC); // Retrieve record

    if (!$media || !isset($media['data'])) { // Return 404 when media was deleted or does not exist
        http_response_code(404); // Not Found
        exit('Media not found.'); // Stop cleanly
    }

    // Validate stored MIME type against safe media whitelist before emitting Content-Type header.
    $allowedMimes = [ // Safe displayable video and image MIME types
        'video/mp4', // MP4 video
        'video/webm', // WebM video
        'video/quicktime', // Apple QuickTime MOV video
        'image/jpeg', // JPEG photo
        'image/png', // PNG photo
        'image/webp' // WebP photo
    ];
    $mimeType = (string) ($media['mime_type'] ?? 'video/mp4'); // Read stored MIME type
    if (!in_array($mimeType, $allowedMimes, true)) { // Enforce safe MIME whitelist
        $mimeType = 'application/octet-stream'; // Safe fallback MIME type
    }

    $binaryData = (string) $media['data']; // Raw binary payload bytes
    $totalLength = strlen($binaryData); // Exact byte length of payload

    // Clear any default PHP cache-limiter headers so mobile Safari & Chrome can seek and cache Range responses cleanly.
    header_remove('Expires'); // Remove legacy 1981 Expires header if present
    header_remove('Pragma'); // Remove Pragma: no-cache if present

    // Emit common caching, MIME, and byte-range capability headers.
    header('Content-Type: ' . $mimeType); // Send accurate media MIME type
    header('Accept-Ranges: bytes'); // Advertise byte-range support required by iOS Safari <video>
    header('Cache-Control: public, max-age=31536000, immutable'); // Cache immutable media aggressively
    header('X-Content-Type-Options: nosniff'); // Prevent MIME sniffing

    $isHeadRequest = (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD'); // Detect HEAD metadata probes

    // Support HTTP Range requests (e.g. "Range: bytes=0-1" from iPhone Safari or video scrubbing).
    $rangeHeader = trim((string) ($_SERVER['HTTP_RANGE'] ?? '')); // Read optional client Range header
    if ($rangeHeader !== '' && preg_match('/^bytes=(\d*)-(\d*)$/', $rangeHeader, $matches)) { // Parse single byte-range request
        $start = ($matches[1] !== '') ? (int) $matches[1] : 0; // Requested start byte
        $end = ($matches[2] !== '') ? (int) $matches[2] : ($totalLength - 1); // Requested end byte

        if ($matches[1] === '' && $matches[2] !== '') { // Handle suffix byte-range requests (bytes=-N)
            $suffixLen = (int) $matches[2]; // Requested trailing bytes
            $start = max(0, $totalLength - $suffixLen); // Compute start offset
            $end = $totalLength - 1; // End at last byte
        }

        if ($end >= $totalLength) { // Clamp end offset to final byte index
            $end = $totalLength - 1; // Prevent out-of-bounds read
        }

        if ($start > $end || $start >= $totalLength || $totalLength === 0) { // Reject unsatisfiable byte range
            http_response_code(416); // Range Not Satisfiable
            header('Content-Range: bytes */' . $totalLength); // Report valid resource length
            exit; // Stop cleanly
        }

        $chunkLength = ($end - $start) + 1; // Exact byte count of requested slice
        http_response_code(206); // Partial Content
        header('Content-Range: bytes ' . $start . '-' . $end . '/' . $totalLength); // Emit satisfied byte range
        header('Content-Length: ' . $chunkLength); // Emit exact slice byte length

        if (!$isHeadRequest) { // Output binary slice for GET requests
            echo substr($binaryData, $start, $chunkLength); // Stream requested byte slice
        }
        exit; // Finish partial response cleanly
    }

    // Serve complete media payload when no Range header was requested.
    header('Content-Length: ' . $totalLength); // Emit full payload size
    if (!$isHeadRequest) { // Output full payload for GET requests
        echo $binaryData; // Stream complete video bytes
    }
    exit; // Finish cleanly

} catch (Throwable $e) { // Catch database or missing-table errors safely
    error_log('Feed media stream error: ' . $e->getMessage()); // Log technical detail privately
    http_response_code(404); // Return clean 404 when media cannot be served
    exit('Media unavailable.'); // Stop execution cleanly
}

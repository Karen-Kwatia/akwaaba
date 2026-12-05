<?php
// =====================================================
// AKWAABA 360
// EXPERIENCE FEED INTERACTIONS API (feed/interact.php)
// Handles live AJAX likes (post_likes) and comments /
// feedback (comments) on Experience Feed videos/posts.
// =====================================================

// Load central authentication, session state, and PDO connection.
require_once __DIR__ . '/../includes/auth.php'; // Start session and load $pdo

// Always respond with JSON.
header('Content-Type: application/json; charset=UTF-8'); // Set JSON response header

// Only accept POST interaction requests.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { // Reject GET requests
    http_response_code(405); // Method Not Allowed
    echo json_encode(['ok' => false, 'error' => 'Method not allowed.']); // Return error JSON
    exit; // Stop execution
}

// Require a logged-in user (tourist, guide, or admin) to like or comment.
if (empty($_SESSION['user_id'])) { // Reject unauthenticated guests
    http_response_code(401); // Unauthorized
    echo json_encode(['ok' => false, 'error' => 'Please log in to like or comment on videos.']); // Return login prompt
    exit; // Stop execution
}

// Validate CSRF token to prevent cross-site forged likes/comments.
$sessionCsrf = (string) ($_SESSION['feed_interact_csrf'] ?? ''); // Read expected CSRF token
$postedCsrf = (string) ($_POST['csrf_token'] ?? ''); // Read submitted CSRF token
if ($sessionCsrf === '' || !hash_equals($sessionCsrf, $postedCsrf)) { // Verify token match
    http_response_code(403); // Forbidden
    echo json_encode(['ok' => false, 'error' => 'Session expired. Please refresh and try again.']); // Return CSRF error
    exit; // Stop execution
}

$userId = (int) $_SESSION['user_id']; // Current authenticated user ID
$userRole = strtolower((string) ($_SESSION['user_role'] ?? '')); // Current authenticated user role
$userName = (string) ($_SESSION['user_name'] ?? 'Visitor'); // Current user's display name
$postId = (int) ($_POST['post_id'] ?? 0); // Target Experience Feed post ID
$action = trim((string) ($_POST['action'] ?? '')); // Requested action ('toggle_like', 'add_comment', or 'delete_post')

if ($postId <= 0) { // Reject invalid post IDs
    http_response_code(400); // Bad Request
    echo json_encode(['ok' => false, 'error' => 'Invalid post selected.']); // Return validation error
    exit; // Stop execution
}

// Fetch target post metadata for authorization and status checks.
$postCheck = $pdo->prepare("SELECT id, user_id, media_url, status FROM posts WHERE id = ? LIMIT 1"); // Query target post record
$postCheck->execute([$postId]); // Bind post ID
$postRow = $postCheck->fetch(PDO::FETCH_ASSOC); // Load post metadata row
if (!$postRow) { // Reject non-existent post IDs
    http_response_code(404); // Not Found
    echo json_encode(['ok' => false, 'error' => 'Video post not found.']); // Return not-found JSON
    exit; // Stop execution
}

// Restrict likes and comments strictly to approved public posts.
if ($action !== 'delete_post' && ($postRow['status'] ?? '') !== 'approved') { // Guard public interaction actions
    http_response_code(404); // Not Found
    echo json_encode(['ok' => false, 'error' => 'Video post not found.']); // Return not-found JSON
    exit; // Stop execution
}

try { // Execute requested interaction safely
    if ($action === 'delete_post') { // Permanently delete a video post if requested by an admin or the original uploader
        $isAdmin = ($userRole === 'admin'); // Check administrator privilege
        $isOwner = ((int) ($postRow['user_id'] ?? 0) === $userId); // Check original uploader ownership

        if (!$isAdmin && !$isOwner) { // Block users who are neither admin nor the post owner
            http_response_code(403); // Forbidden
            echo json_encode(['ok' => false, 'error' => 'You do not have permission to delete this video.']); // Return authorization error
            exit; // Stop execution
        }

        // Delete the post row (foreign keys cascade likes and comments automatically).
        $delStmt = $pdo->prepare("DELETE FROM posts WHERE id = ?"); // Prepare post deletion query
        $delStmt->execute([$postId]); // Execute parameterized delete

        // Safely remove locally uploaded video file from disk or database post_media blob.
        $rawMedia = ltrim(trim((string) ($postRow['media_url'] ?? '')), '/'); // Normalize stored media path
        if (strpos($rawMedia, 'akwaaba/') === 0) { // Strip optional app prefix if stored
            $rawMedia = substr($rawMedia, strlen('akwaaba/')); // Keep path relative to project root
        }
        if (preg_match('/^feed\/media\.php\?id=(\d+)$/', $rawMedia, $mediaMatch)) { // Clean up DB-stored serverless video blob
            try {
                $pdo->prepare("DELETE FROM post_media WHERE id = ?")->execute([(int) $mediaMatch[1]]); // Delete orphaned post_media row
            } catch (Throwable $mediaDelEx) {
                // Ignore if post_media table does not exist yet.
            }
        } elseif ($rawMedia !== '' && !filter_var($rawMedia, FILTER_VALIDATE_URL)) { // Only clean up local non-URL files
            $uploadsRoot = realpath(__DIR__ . '/../uploads'); // Resolve canonical uploads directory boundary
            $candidatePath = realpath(__DIR__ . '/../' . $rawMedia); // Resolve canonical path of stored media file
            if ($uploadsRoot !== false && $candidatePath !== false && str_starts_with($candidatePath, $uploadsRoot . DIRECTORY_SEPARATOR) && is_file($candidatePath)) { // Enforce strict confinement inside uploads/
                @unlink($candidatePath); // Remove orphaned uploaded video file from server disk
            }
        }

        echo json_encode(['ok' => true, 'deleted_post_id' => $postId]); // Confirm deletion to frontend
        exit; // Done
    }

    if ($action === 'toggle_like') { // Toggle a user's like on this video
        $chk = $pdo->prepare("SELECT 1 FROM post_likes WHERE post_id = ? AND user_id = ? LIMIT 1"); // Check existing like
        $chk->execute([$postId, $userId]); // Bind post and user IDs
        if ($chk->fetch()) { // Remove like when already liked
            $pdo->prepare("DELETE FROM post_likes WHERE post_id = ? AND user_id = ?")->execute([$postId, $userId]); // Delete like row
            $liked = false; // Now unliked
        } else { // Insert like when not yet liked
            $pdo->prepare("INSERT IGNORE INTO post_likes (post_id, user_id) VALUES (?, ?)")->execute([$postId, $userId]); // Insert like row
            $liked = true; // Now liked
        }

        $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM post_likes WHERE post_id = ?"); // Count live likes
        $cntStmt->execute([$postId]); // Bind post ID
        $likeCount = (int) $cntStmt->fetchColumn(); // Read live count

        echo json_encode(['ok' => true, 'liked' => $liked, 'like_count' => $likeCount]); // Return updated like state
        exit; // Done
    }

    if ($action === 'add_comment') { // Add a new comment / feedback message on this video
        $commentText = trim((string) ($_POST['comment'] ?? '')); // Read comment body
        if ($commentText === '' || mb_strlen($commentText) > 500) { // Validate length (1..500 chars)
            http_response_code(400); // Bad Request
            echo json_encode(['ok' => false, 'error' => 'Please enter a comment between 1 and 500 characters.']); // Return validation error
            exit; // Stop execution
        }

        $ins = $pdo->prepare("INSERT INTO comments (post_id, user_id, comment) VALUES (?, ?, ?)"); // Insert new comment row
        $ins->execute([$postId, $userId, $commentText]); // Bind post ID, user ID, and comment text
        $commentId = (int) $pdo->lastInsertId(); // New comment ID

        $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM comments WHERE post_id = ?"); // Count live comments
        $cntStmt->execute([$postId]); // Bind post ID
        $commentCount = (int) $cntStmt->fetchColumn(); // Read live comment count

        echo json_encode([ // Return newly saved comment for instant DOM rendering
            'ok' => true, // Success flag
            'comment_count' => $commentCount, // Updated comment total
            'comment' => [ // Comment object
                'id' => $commentId, // Comment ID
                'user_name' => $userName, // Commenter name
                'comment' => $commentText, // Raw comment text (escaped in JS via textContent)
                'created_at' => date('j M Y, g:i A'), // Friendly timestamp
            ],
        ]);
        exit; // Done
    }

    http_response_code(400); // Unknown action
    echo json_encode(['ok' => false, 'error' => 'Unsupported action.']); // Return error JSON
} catch (Throwable $e) { // Handle DB failures safely
    error_log('Feed interact error: ' . $e->getMessage()); // Log privately
    http_response_code(500); // Internal Server Error
    echo json_encode(['ok' => false, 'error' => 'Could not save interaction right now.']); // Return friendly JSON error
}

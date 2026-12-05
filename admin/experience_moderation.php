<?php
/*
 * =====================================================
 * AKWAABA 360
 * ADMIN EXPERIENCE VIDEO MODERATION
 * =====================================================
 *
 * PURPOSE
 * Allows administrators to:
 * 1. View pending visitor experience videos.
 * 2. Watch videos before making a decision.
 * 3. See uploader and destination information.
 * 4. Approve videos for the public Experience Feed.
 * 5. Remove videos that should not be published.
 * 6. Review approved and removed videos.
 *
 * SECURITY
 * 1. Only administrators can access this page.
 * 2. All moderation actions use POST requests.
 * 3. CSRF protection validates every moderation action.
 * 4. Only pending videos can be approved or removed.
 * 5. Output is escaped before being displayed.
 */

// Load authentication, session and database connection.
require_once __DIR__ . '/../includes/auth.php';

// Restrict this page to administrators.
requireRole(['admin'], '/akwaaba/auth/login.php');

// =====================================================
// HELPER FUNCTION
// =====================================================

function moderationEscape($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// =====================================================
// CSRF TOKEN
// =====================================================

// Generate a security token for moderation forms.
if (empty($_SESSION['admin_experience_moderation_csrf'])) {
    $_SESSION['admin_experience_moderation_csrf'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['admin_experience_moderation_csrf'];

// =====================================================
// FLASH MESSAGE
// =====================================================

// Retrieve a message left by a previous moderation action.
$flashMessage = $_SESSION['admin_experience_moderation_message'] ?? '';
$flashType = $_SESSION['admin_experience_moderation_type'] ?? 'success';

// Clear the stored message after retrieving it.
unset(
    $_SESSION['admin_experience_moderation_message'],
    $_SESSION['admin_experience_moderation_type']
);

// =====================================================
// HANDLE APPROVE AND REMOVE ACTIONS
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $postId = filter_input(INPUT_POST, 'post_id', FILTER_VALIDATE_INT);
    $action = $_POST['moderation_action'] ?? '';
    $submittedToken = $_POST['csrf_token'] ?? '';
    $returnStatus = $_POST['return_status'] ?? 'pending'; // Preserve active filter tab after permanent deletion

    // Validate the security token before changing anything.
    if (
        !is_string($submittedToken) ||
        !hash_equals($csrfToken, $submittedToken)
    ) {

        $_SESSION['admin_experience_moderation_message'] =
            'Your session has expired. Please refresh the page and try again.';

        $_SESSION['admin_experience_moderation_type'] = 'error';

    } elseif (!$postId || !in_array($action, ['approve', 'remove', 'delete'], true)) { // Allow approve, remove, and permanent delete actions

        $_SESSION['admin_experience_moderation_message'] =
            'Invalid moderation request. Please try again.';

        $_SESSION['admin_experience_moderation_type'] = 'error';

    } elseif ($action === 'delete') { // Permanently delete video post and its uploaded file from disk

        try { // Execute permanent video deletion safely

            // Fetch stored media path before deleting the database record.
            $lookupPost = $pdo->prepare("SELECT id, media_url FROM posts WHERE id = ? LIMIT 1"); // Query target video post
            $lookupPost->execute([$postId]); // Bind target post ID
            $targetPost = $lookupPost->fetch(PDO::FETCH_ASSOC); // Load target row

            if ($targetPost) { // Delete record and physical upload when found

                // Delete the database record (cascades likes and comments).
                $deletePost = $pdo->prepare("DELETE FROM posts WHERE id = ?"); // Prepare permanent SQL DELETE
                $deletePost->execute([$postId]); // Execute parameterized delete

                // Safely unlink local uploaded video file or delete matching database post_media blob.
                $rawMedia = ltrim(trim((string) ($targetPost['media_url'] ?? '')), '/'); // Normalize media path
                if (strpos($rawMedia, 'akwaaba/') === 0) { // Remove optional app prefix
                    $rawMedia = substr($rawMedia, strlen('akwaaba/')); // Keep relative path
                }
                if (preg_match('/^feed\/media\.php\?id=(\d+)$/', $rawMedia, $mediaMatch)) { // Clean up DB-stored serverless video blob
                    try {
                        $pdo->prepare("DELETE FROM post_media WHERE id = ?")->execute([(int) $mediaMatch[1]]); // Delete orphaned post_media row
                    } catch (Throwable $mediaDelEx) {
                        // Ignore cleanly if post_media table does not exist yet.
                    }
                } elseif ($rawMedia !== '' && !filter_var($rawMedia, FILTER_VALIDATE_URL)) { // Restrict file cleanup to local paths
                    $uploadsRoot = realpath(__DIR__ . '/../uploads'); // Canonical uploads root
                    $candidatePath = realpath(__DIR__ . '/../' . $rawMedia); // Canonical target file path
                    if ($uploadsRoot !== false && $candidatePath !== false && str_starts_with($candidatePath, $uploadsRoot . DIRECTORY_SEPARATOR) && is_file($candidatePath)) { // Verify file lies inside uploads/
                        @unlink($candidatePath); // Delete physical video file from server disk
                    }
                }

                $_SESSION['admin_experience_moderation_message'] = 'The experience video has been permanently deleted.'; // Flash confirmation message
                $_SESSION['admin_experience_moderation_type'] = 'success'; // Success flash style

            } else { // Video no longer exists

                $_SESSION['admin_experience_moderation_message'] = 'This video could not be deleted because it no longer exists.'; // Flash not-found error
                $_SESSION['admin_experience_moderation_type'] = 'error'; // Error flash style
            }

        } catch (PDOException $exception) { // Handle database errors cleanly

            error_log('Experience permanent delete error: ' . $exception->getMessage()); // Log technical detail privately
            $_SESSION['admin_experience_moderation_message'] = 'A database error occurred while deleting the video. Please try again.'; // Friendly error flash
            $_SESSION['admin_experience_moderation_type'] = 'error'; // Error flash style
        }

    } else {

        // Convert the administrator's action into a database status.
        $newStatus = ($action === 'approve') ? 'approved' : 'removed';

        try {

            // Allow approving pending/removed videos and removing pending/approved videos.
            $updatePost = $pdo->prepare( // Prepare parameterized SQL UPDATE query for moderation status change
                "UPDATE posts
                 SET status = ?
                 WHERE id = ?
                 AND post_type = 'video'
                 AND status <> ?" // Ensure status only changes when transitioning to a different moderation state
            );

            $updatePost->execute([ // Bind new status, post ID, and guard against redundant identical updates
                $newStatus, // Target status ('approved' or 'removed')
                $postId, // Integer ID of the video post being moderated
                $newStatus // Skip rows that already have the target status
            ]);

            if ($updatePost->rowCount() === 1) {

                if ($action === 'approve') {

                    $_SESSION['admin_experience_moderation_message'] =
                        'The experience video has been approved and is now eligible to appear in the public Experience Feed.';

                } else {

                    $_SESSION['admin_experience_moderation_message'] =
                        'The experience video has been removed from publication.';

                }

                $_SESSION['admin_experience_moderation_type'] = 'success';

            } else {

                $_SESSION['admin_experience_moderation_message'] =
                    'This video could not be updated. It may already have been reviewed or may no longer exist.';

                $_SESSION['admin_experience_moderation_type'] = 'error';
            }

        } catch (PDOException $exception) {

            // Record the technical error privately for troubleshooting.
            error_log(
                'Experience moderation error: ' .
                $exception->getMessage()
            );

            $_SESSION['admin_experience_moderation_message'] =
                'A database error occurred. Please try again.';

            $_SESSION['admin_experience_moderation_type'] = 'error';
        }
    }

    // Redirect to prevent the browser from resubmitting the POST request.
    $safeReturnStatus = in_array($returnStatus, ['pending', 'approved', 'removed'], true) ? $returnStatus : 'pending'; // Validate return tab parameter
    $redirectStatus = ( // Choose destination tab after moderation action
        $action === 'approve' ? 'approved' : // Show approved tab after approving
        ($action === 'remove' ? 'removed' : // Show removed tab after removing
        ($action === 'delete' ? $safeReturnStatus : 'pending')) // Stay on current tab after permanent deletion
    );

    header(
        'Location: experience_moderation.php?status=' .
        urlencode($redirectStatus)
    );

    exit;
}

// =====================================================
// DETERMINE WHICH VIDEOS TO DISPLAY
// =====================================================

// Only these database statuses are allowed as filters.
$allowedStatuses = [
    'pending',
    'approved',
    'removed'
];

$selectedStatus = $_GET['status'] ?? 'pending';

// Fall back to pending if an invalid filter is supplied.
if (!in_array($selectedStatus, $allowedStatuses, true)) {
    $selectedStatus = 'pending';
}

// =====================================================
// RETRIEVE VIDEO COUNTS
// =====================================================

$videoCounts = [
    'pending' => 0,
    'approved' => 0,
    'removed' => 0
];

$countQuery = $pdo->query(
    "SELECT status, COUNT(*) AS total
     FROM posts
     WHERE post_type = 'video'
     GROUP BY status"
);

foreach ($countQuery->fetchAll(PDO::FETCH_ASSOC) as $countRow) {

    $status = $countRow['status'];

    if (array_key_exists($status, $videoCounts)) {
        $videoCounts[$status] = (int) $countRow['total'];
    }
}

// =====================================================
// RETRIEVE VIDEOS FOR THE SELECTED FILTER
// =====================================================

$videoQuery = $pdo->prepare(
    "SELECT
        p.id,
        p.user_id,
        p.site_id,
        p.caption,
        p.media_url,
        p.status,
        p.created_at,
        u.name AS uploader_name,
        u.email AS uploader_email,
        s.name AS site_name
     FROM posts p
     INNER JOIN users u
        ON p.user_id = u.id
     LEFT JOIN sites s
        ON p.site_id = s.id
     WHERE p.post_type = 'video'
       AND p.status = ?
     ORDER BY p.created_at DESC"
);

$videoQuery->execute([$selectedStatus]);

$videos = $videoQuery->fetchAll(PDO::FETCH_ASSOC);

// Load the shared language system and website header.
require_once __DIR__ . '/../includes/language.php';
require_once __DIR__ . '/../includes/header.php';
?>

<style>

/* =====================================================
   MODERATION PAGE BASE
   ===================================================== */

.moderation-page {
    min-height: 75vh;
    padding: 45px 20px 70px;
    background: #F7F6F0;
}

.moderation-container {
    width: 100%;
    max-width: 1160px;
    margin: 0 auto;
}

/* =====================================================
   PAGE INTRODUCTION
   ===================================================== */

.moderation-heading {
    margin-bottom: 30px;
}

.moderation-eyebrow {
    margin: 0 0 10px;
    color: #B4872D;
    font-family: 'DM Sans', sans-serif;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 2px;
    text-transform: uppercase;
}

.moderation-heading h1 {
    margin: 0 0 12px;
    color: #12372A;
    font-family: 'Playfair Display', serif;
    font-size: clamp(30px, 5vw, 42px);
    font-weight: 600;
}

.moderation-heading p {
    max-width: 720px;
    margin: 0;
    color: #69736C;
    font-family: 'DM Sans', sans-serif;
    font-size: 14px;
    line-height: 1.8;
}

/* =====================================================
   STATUS SUMMARY CARDS
   ===================================================== */

.moderation-counts {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 30px;
}

.moderation-count-card {
    padding: 22px;
    border: 1px solid #E3E9E4;
    border-radius: 6px;
    background: #FFFFFF;
}

.moderation-count-card span {
    display: block;
    margin-bottom: 9px;
    color: #69736C;
    font-family: 'DM Sans', sans-serif;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 1px;
    text-transform: uppercase;
}

.moderation-count-card strong {
    color: #12372A;
    font-family: 'Playfair Display', serif;
    font-size: 32px;
}

/* =====================================================
   STATUS FILTERS
   ===================================================== */

.moderation-filters {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 28px;
}

.moderation-filter {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-height: 42px;
    padding: 0 17px;
    border: 1px solid #DCE4DD;
    border-radius: 4px;
    background: #FFFFFF;
    color: #12372A;
    font-family: 'DM Sans', sans-serif;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    transition: 0.2s ease;
}

.moderation-filter:hover,
.moderation-filter.active {
    border-color: #12372A;
    background: #12372A;
    color: #FFFFFF;
}

/* =====================================================
   VIDEO SUBMISSION CARDS
   ===================================================== */

.moderation-video-list {
    display: grid;
    grid-template-columns: 1fr;
    gap: 22px;
}

.moderation-video-card {
    display: grid;
    grid-template-columns: minmax(0, 1.05fr) minmax(0, 1fr);
    gap: 25px;
    padding: 24px;
    border: 1px solid #E3E9E4;
    border-radius: 6px;
    background: #FFFFFF;
}

.moderation-video-preview {
    width: 100%;
    max-height: 340px;
    border-radius: 5px;
    background: #111111;
    object-fit: contain;
}

.moderation-video-details {
    min-width: 0;
}

.moderation-video-details h2 {
    margin: 0 0 12px;
    color: #12372A;
    font-family: 'Playfair Display', serif;
    font-size: 23px;
    font-weight: 600;
}

.moderation-caption {
    margin: 0 0 20px;
    color: #58645D;
    font-family: 'DM Sans', sans-serif;
    font-size: 14px;
    line-height: 1.8;
    overflow-wrap: anywhere;
}

.moderation-information {
    display: grid;
    gap: 12px;
    margin-bottom: 22px;
}

.moderation-information div {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.moderation-information span {
    color: #78827B;
    font-family: 'DM Sans', sans-serif;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 1px;
    text-transform: uppercase;
}

.moderation-information strong {
    color: #26342B;
    font-family: 'DM Sans', sans-serif;
    font-size: 13px;
    font-weight: 600;
    overflow-wrap: anywhere;
}

.moderation-status {
    display: inline-block;
    margin-bottom: 18px;
    padding: 7px 11px;
    border-radius: 3px;
    background: #F5EEDB;
    color: #795B1F;
    font-family: 'DM Sans', sans-serif;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.8px;
    text-transform: uppercase;
}

.moderation-status.approved {
    background: #E5F2EB;
    color: #176B45;
}

.moderation-status.removed {
    background: #FBE9E7;
    color: #A12B22;
}

/* =====================================================
   MODERATION ACTIONS
   ===================================================== */

.moderation-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 18px;
}

.moderation-action-form {
    margin: 0;
}

.moderation-action-button {
    min-height: 43px;
    padding: 0 18px;
    border: none;
    border-radius: 4px;
    color: #FFFFFF;
    font-family: 'DM Sans', sans-serif;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: opacity 0.2s ease;
}

.moderation-action-button:hover {
    opacity: 0.88;
}

.moderation-action-button.approve {
    background: #176B45;
}

.moderation-action-button.remove {
    background: #B42318;
}

.moderation-action-button.delete { /* Dark crimson styling for permanent delete button */
    background: #7A1212; /* High-contrast deep crimson background */
}

/* =====================================================
   EMPTY STATE AND FEEDBACK
   ===================================================== */

.moderation-empty {
    padding: 55px 25px;
    border: 1px solid #E3E9E4;
    border-radius: 6px;
    background: #FFFFFF;
    text-align: center;
}

.moderation-empty h2 {
    margin: 0 0 10px;
    color: #12372A;
    font-family: 'Playfair Display', serif;
    font-size: 25px;
}

.moderation-empty p {
    margin: 0;
    color: #69736C;
    font-family: 'DM Sans', sans-serif;
    font-size: 14px;
    line-height: 1.8;
}

.moderation-message {
    margin-bottom: 25px;
    padding: 15px 18px;
    border-radius: 4px;
    font-family: 'DM Sans', sans-serif;
    font-size: 14px;
    line-height: 1.6;
}

.moderation-message.success {
    border: 1px solid #B8DCC6;
    background: #EAF5EE;
    color: #176B45;
}

.moderation-message.error {
    border: 1px solid #E8BDB9;
    background: #FBEDEC;
    color: #A12B22;
}

/* =====================================================
   NAVIGATION LINKS
   ===================================================== */

.moderation-back {
    display: inline-block;
    margin-top: 30px;
    color: #176B45;
    font-family: 'DM Sans', sans-serif;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
}

.moderation-back:hover {
    text-decoration: underline;
}

/* =====================================================
   RESPONSIVE DESIGN
   ===================================================== */

@media (max-width: 760px) {

    .moderation-page {
        padding: 32px 15px 50px;
    }

    .moderation-counts {
        grid-template-columns: 1fr;
        gap: 12px;
    }

    .moderation-count-card {
        padding: 18px;
    }

    .moderation-video-card {
        grid-template-columns: 1fr;
        gap: 18px;
        padding: 18px;
    }

    .moderation-video-preview {
        max-height: 280px;
    }

    .moderation-video-details h2 {
        font-size: 21px;
    }

    .moderation-actions {
        flex-direction: column;
    }

    .moderation-action-form,
    .moderation-action-button {
        width: 100%;
        box-sizing: border-box;
    }

    .moderation-filter {
        flex: 1 1 auto;
    }
}

</style>

<!-- =====================================================
     MODERATION PAGE CONTENT
     ===================================================== -->

<section class="moderation-page">

    <div class="moderation-container">

        <!-- Page introduction. -->
        <header class="moderation-heading ak-hero" style="--ak-hero-img: url('/akwaaba/images/home/ka_hero.jpg');"><!-- Vibrant photographic hero heading -->

            <!-- Translated administration eyebrow. -->
            <p class="moderation-eyebrow">
                <?php echo ak360_t('admin_eyebrow_general'); // Output translated administration eyebrow ?>
            </p>

            <h1><?php echo ak360_t('experience_moderation'); ?></h1>

            <!-- Translated moderation page subtitle. -->
            <p>
                <?php echo ak360_t('moderation_subtitle'); // Output translated moderation instructions ?>
            </p>

        </header>

        <!-- Display moderation feedback after an action. -->
        <?php if ($flashMessage !== ''): ?>

            <div class="moderation-message <?= moderationEscape($flashType) ?>">
                <?= moderationEscape($flashMessage) ?>
            </div>

        <?php endif; ?>

        <!-- Display the number of videos in each status. -->
        <section class="moderation-counts">

            <!-- Count of pending experience videos. -->
            <div class="moderation-count-card">
                <span><?php echo ak360_t('mod_pending_review'); // Output translated Pending Review label ?></span>
                <strong><?= $videoCounts['pending'] ?></strong>
            </div>

            <!-- Count of approved experience videos. -->
            <div class="moderation-count-card">
                <span><?php echo ak360_t('mod_approved_videos'); // Output translated Approved Videos label ?></span>
                <strong><?= $videoCounts['approved'] ?></strong>
            </div>

            <!-- Count of removed experience videos. -->
            <div class="moderation-count-card">
                <span><?php echo ak360_t('mod_removed_videos'); // Output translated Removed Videos label ?></span>
                <strong><?= $videoCounts['removed'] ?></strong>
            </div>

        </section>

        <!-- Allow administrators to switch between video statuses. -->
        <nav class="moderation-filters" aria-label="Video status filters">

            <a
                href="experience_moderation.php?status=pending"
                class="moderation-filter <?= $selectedStatus === 'pending' ? 'active' : '' ?>"
            >
                <?php echo ak360_t('mod_tab_pending'); // Output translated Pending tab ?>
                (<?= $videoCounts['pending'] ?>)
            </a>

            <a
                href="experience_moderation.php?status=approved"
                class="moderation-filter <?= $selectedStatus === 'approved' ? 'active' : '' ?>"
            >
                <?php echo ak360_t('mod_tab_approved'); // Output translated Approved tab ?>
                (<?= $videoCounts['approved'] ?>)
            </a>

            <a
                href="experience_moderation.php?status=removed"
                class="moderation-filter <?= $selectedStatus === 'removed' ? 'active' : '' ?>"
            >
                <?php echo ak360_t('mod_tab_removed'); // Output translated Removed tab ?>
                (<?= $videoCounts['removed'] ?>)
            </a>

        </nav>

        <!-- Display videos matching the selected status. -->
        <?php if (empty($videos)): ?>

            <div class="moderation-empty">

                <?php if ($selectedStatus === 'pending'): ?>

                    <!-- Translated empty state for Pending tab. -->
                    <h2><?php echo ak360_t('mod_empty_pending_title'); // Output translated empty pending heading ?></h2>

                    <p>
                        <?php echo ak360_t('mod_empty_pending_desc'); // Output translated empty pending description ?>
                    </p>

                <?php elseif ($selectedStatus === 'approved'): ?>

                    <!-- Translated empty state for Approved tab. -->
                    <h2><?php echo ak360_t('mod_empty_approved_title'); // Output translated empty approved heading ?></h2>

                    <p>
                        <?php echo ak360_t('mod_empty_approved_desc'); // Output translated empty approved description ?>
                    </p>

                <?php else: ?>

                    <!-- Translated empty state for Removed tab. -->
                    <h2><?php echo ak360_t('mod_empty_removed_title'); // Output translated empty removed heading ?></h2>

                    <p>
                        <?php echo ak360_t('mod_empty_removed_desc'); // Output translated empty removed description ?>
                    </p>

                <?php endif; ?>

            </div>

        <?php else: ?>

            <div class="moderation-video-list">

                <?php foreach ($videos as $video): ?>

                    <?php
                    // Build the public URL for either a direct HTTPS cloud video (Cloudinary) or a local uploaded video.
                    $rawMediaPath = trim((string) $video['media_url']); // Read stored video path or URL
                    $videoUrl = (filter_var($rawMediaPath, FILTER_VALIDATE_URL) && str_starts_with(strtolower($rawMediaPath), 'https://')) // Detect HTTPS cloud video URL
                        ? $rawMediaPath // Use permanent HTTPS cloud URL directly
                        : '/akwaaba/' . ltrim($rawMediaPath, '/'); // Prefix local XAMPP/server path

                    // Determine the video MIME type from its URL path extension.
                    $urlPathOnly = (string) (parse_url($rawMediaPath, PHP_URL_PATH) ?: $rawMediaPath); // Strip query string before inspecting extension
                    $extension = strtolower( // Extract lowercase file extension
                        pathinfo($urlPathOnly, PATHINFO_EXTENSION)
                    );

                    $videoMimeTypes = [
                        'mp4' => 'video/mp4',
                        'webm' => 'video/webm',
                        'mov' => 'video/quicktime'
                    ];

                    $videoMimeType = $videoMimeTypes[$extension] ?? 'video/mp4';

                    // Prepare a readable submission date.
                    $submissionDate = date(
                        'M j, Y \a\t g:i A',
                        strtotime($video['created_at'])
                    );

                    // Use a fallback when the caption is empty.
                    $displayCaption = trim((string) $video['caption']);

                    if ($displayCaption === '') {
                        $displayCaption = 'No caption provided.';
                    }
                    ?>

                    <article class="moderation-video-card">

                        <!-- Video preview. -->
                        <div>

                            <!-- Direct src attribute lets browser honor exact Content-Type from feed/media.php, Cloudinary, or local files (MP4/MOV/WebM). -->
                            <video
                                class="moderation-video-preview"
                                src="<?= moderationEscape($videoUrl) ?>"
                                controls
                                playsinline
                                preload="metadata"
                            >
                                <?php echo ak360_t('video_not_supported'); // Output translated unsupported-video fallback ?>
                            </video>

                        </div>

                        <!-- Submission information and moderation actions. -->
                        <div class="moderation-video-details">

                            <span class="moderation-status <?= moderationEscape($video['status']) ?>">
                                <?php echo ak360_t('mod_tab_' . $video['status']); // Output translated moderation status badge ?>
                            </span>

                            <h2>
                                <?php echo ak360_t('submission_prefix'); // Output translated submission prefix ?> #<?= (int) $video['id'] ?>
                            </h2>

                            <p class="moderation-caption">
                                <?= nl2br(moderationEscape($displayCaption)) ?>
                            </p>

                            <div class="moderation-information">

                                <div>
                                    <span><?php echo ak360_t('uploaded_by_label'); // Output translated Uploaded By label ?></span>
                                    <strong>
                                        <?= moderationEscape($video['uploader_name']) ?>
                                    </strong>
                                </div>

                                <div>
                                    <span><?php echo ak360_t('email_address'); // Output translated Email Address label ?></span>
                                    <strong>
                                        <?= moderationEscape($video['uploader_email']) ?>
                                    </strong>
                                </div>

                                <div>
                                    <span><?php echo ak360_t('label_site'); // Output translated Destination label ?></span>
                                    <strong>
                                        <?= moderationEscape($video['site_name'] ?? ak360_translate('not_specified')) ?>
                                    </strong>
                                </div>

                                <div>
                                    <span><?php echo ak360_t('label_date'); // Output translated Date label ?></span>
                                    <strong>
                                        <?= moderationEscape($submissionDate) ?>
                                    </strong>
                                </div>

                            </div>

                            <!-- Moderation actions based on current video status. -->
                            <div class="moderation-actions">

                                <?php if ($video['status'] !== 'approved'): ?>

                                    <!-- Approve the visitor's video. -->
                                    <form
                                        method="POST"
                                        class="moderation-action-form"
                                        onsubmit="return confirm('Approve this video and make it eligible for the public Experience Feed?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= moderationEscape($csrfToken) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="post_id"
                                            value="<?= (int) $video['id'] ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="moderation_action"
                                            value="approve"
                                        >

                                        <button
                                            type="submit"
                                            class="moderation-action-button approve"
                                        >
                                            <?php echo ak360_t('mod_approve_btn'); // Output translated Approve Video button label ?>
                                        </button>

                                    </form>

                                <?php endif; ?>

                                <?php if ($video['status'] !== 'removed'): ?>

                                    <!-- Remove the visitor's video from publication. -->
                                    <form
                                        method="POST"
                                        class="moderation-action-form"
                                        onsubmit="return confirm('Are you sure you want to remove this video?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= moderationEscape($csrfToken) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="post_id"
                                            value="<?= (int) $video['id'] ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="moderation_action"
                                            value="remove"
                                        >

                                        <button
                                            type="submit"
                                            class="moderation-action-button remove"
                                        >
                                            <?php echo ak360_t('mod_remove_btn'); // Output translated Remove Video button label ?>
                                        </button>

                                    </form>

                                <?php endif; ?>

                                <!-- Permanently delete the visitor's video from the database and disk. -->
                                <form
                                    method="POST"
                                    class="moderation-action-form"
                                    onsubmit="return confirm(<?= moderationEscape(json_encode(ak360_translate('mod_delete_confirm'))) ?>);"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= moderationEscape($csrfToken) ?>"
                                    > <!-- CSRF token for permanent delete -->

                                    <input
                                        type="hidden"
                                        name="post_id"
                                        value="<?= (int) $video['id'] ?>"
                                    > <!-- Video post ID to delete -->

                                    <input
                                        type="hidden"
                                        name="return_status"
                                        value="<?= moderationEscape($selectedStatus) ?>"
                                    > <!-- Preserve current filter tab after delete -->

                                    <input
                                        type="hidden"
                                        name="moderation_action"
                                        value="delete"
                                    > <!-- Permanent delete moderation action -->

                                    <button
                                        type="submit"
                                        class="moderation-action-button delete"
                                    >
                                        <?php echo ak360_t('mod_delete_btn'); // Output translated Delete Permanently button label ?>
                                    </button> <!-- Submit permanent delete -->

                                </form>

                            </div>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

        <!-- Return to the administrator dashboard. -->
        <a
            href="dashboard.php"
            class="moderation-back"
        >
            &larr; <?php echo ak360_t('back_to_admin_dashboard'); ?>
        </a>

    </div>

</section>

<!-- Fix MediaRecorder WebM videos that report Infinity / 0:00 duration while keeping Play 100% reliable. -->
<script>
(function () { // Probe real duration for unindexed WebM videos safely without stalling Play
    function fixWebmDuration(vid) { // Resolve Infinity/NaN duration once using the seeked event
        if (vid.dataset.webmProbed === '1' || vid.dataset.webmReloaded === '1') { // Never re-probe after reload
            return; // Prevent infinite seek loops
        }
        if (vid.duration === Infinity || Number.isNaN(vid.duration)) { // Detect missing MediaRecorder WebM duration header
            vid.dataset.webmProbed = '1'; // Mark video as probed once
            vid.addEventListener('seeked', function onProbeSeeked() { // Wait until end-of-stream seek actually finishes
                vid.pause(); // Ensure player stays paused cleanly before resetting to 0
                vid.currentTime = 0; // Return playhead to 0:00 with true duration displayed
            }, { once: true });
            vid.currentTime = 1e7; // Seek past end so browser computes exact stream length
        }
    }

    document.querySelectorAll('.moderation-video-preview').forEach(function (vid) { // Inspect every moderation video player
        if (vid.readyState >= 1) { // Handle metadata already loaded before script executed
            fixWebmDuration(vid); // Probe duration right away
        }
        vid.addEventListener('loadedmetadata', function () { fixWebmDuration(vid); }); // Probe when metadata finishes loading

        // Ensure clicking Play always starts cleanly even on unindexed MediaRecorder WebM streams.
        vid.addEventListener('play', function () { // Guard playback start
            if (vid.ended || (Number.isFinite(vid.duration) && vid.duration > 0 && vid.currentTime >= vid.duration - 0.25)) { // Reset if parked at end
                vid.currentTime = 0; // Restart cleanly from 0:00
            }
            if (vid.dataset.webmProbed === '1' && vid.dataset.webmReloaded !== '1') { // Verify Chromium WebM decoder advances after seek probe
                const startPos = vid.currentTime; // Capture initial playhead position
                setTimeout(function () { // Check 400ms later whether playback actually progressed
                    if (!vid.paused && Math.abs(vid.currentTime - startPos) < 0.02) { // Recover automatically if unindexed WebM stalled at 0
                        vid.dataset.webmReloaded = '1'; // Reload at most once
                        vid.load(); // Re-initialize decoder cleanly from byte 0
                        vid.play().catch(function () {}); // Resume playback seamlessly
                    }
                }, 400); // Allow brief buffer time
            }
        });
    });
})();
</script>

<?php
// Load the shared website footer.
require_once __DIR__ . '/../includes/footer.php';
?>

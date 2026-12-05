<?php
// =====================================================
// AKWAABA 360
// DESTINATION-BASED EXPERIENCE FEED
// =====================================================

// Load the shared authentication and database connection.
require_once __DIR__ . '/../includes/auth.php';

// Load the existing destination retrieval functions.
require_once __DIR__ . '/../includes/site_functions.php';

// =====================================================
// HELPER FUNCTIONS
// =====================================================

/**
 * Safely escape values before displaying them in HTML.
 */
function feedEscape($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

/**
 * Convert stored media paths into usable website URLs.
 * Returns empty string if a local file does not exist on disk.
 */
function feedMediaUrl($mediaPath)
{
    if (empty($mediaPath)) {
        return '';
    }

    // Allow secure external HTTPS media URLs.
    if (filter_var($mediaPath, FILTER_VALIDATE_URL)) {
        $scheme = strtolower(
            (string) parse_url($mediaPath, PHP_URL_SCHEME)
        );

        return $scheme === 'https' ? $mediaPath : '';
    }

    // Remove leading slashes from locally stored media paths.
    $mediaPath = ltrim(trim((string) $mediaPath), '/'); // Trim whitespace and strip leading slashes
    if (strpos($mediaPath, 'akwaaba/') === 0) { // Check whether the stored path already starts with 'akwaaba/'
        $mediaPath = substr($mediaPath, strlen('akwaaba/')); // Remove redundant 'akwaaba/' prefix before filesystem lookup
    }

    if (!(getenv('VERCEL') && str_starts_with($mediaPath, 'images/')) && !file_exists(__DIR__ . '/../' . $mediaPath)) { // Verify the referenced local media file exists on CDN or disk
        return ''; // Return empty string so the feed renders a clean placeholder instead of a broken media icon
    }

    return '/akwaaba/' . $mediaPath; // Return the absolute web-accessible URL for the verified file
}

// =====================================================
// DESTINATION IMAGE CONFIGURATION
// =====================================================

// Reuse cover photos for existing sites and resolve cover_image dynamically for all 7 destinations.
$destinationImages = [ // Preferred fallback photo map for original 3 sites
    1 => 'images/destinations/cape-coast-castle/aerial-view.jpg.jpeg', // Cape Coast Castle
    2 => 'images/destinations/kakum-national-park/canopy-walk-1.jpg.jpeg', // Kakum National Park
    3 => 'images/destinations/mole-national-park/mole-park-entrance.jpg.jpeg' // Mole National Park
];

// Generate CSRF token for live AJAX likes and comments on feed videos.
if (empty($_SESSION['feed_interact_csrf'])) { // Initialize interaction token once per session
    $_SESSION['feed_interact_csrf'] = bin2hex(random_bytes(32)); // Generate 64-char random hex token
}
$feedInteractCsrf = $_SESSION['feed_interact_csrf']; // Active CSRF token for feed/interact.php

// Helper to validate safe HTTPS embed URLs for YouTube & TikTok videos.
function feedSafeEmbedUrl(?string $url): string // Permit only HTTPS YouTube or TikTok embed URLs
{
    if (empty($url) || !filter_var($url, FILTER_VALIDATE_URL)) { // Reject empty or malformed URLs
        return ''; // Invalid URL
    }
    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME)); // Extract scheme
    $host = strtolower((string) parse_url($url, PHP_URL_HOST)); // Extract host
    if ($scheme !== 'https') { // Enforce HTTPS
        return ''; // Reject insecure URLs
    }
    foreach (['youtube.com', 'youtube-nocookie.com', 'tiktok.com'] as $allowed) { // Whitelist video hosts
        if ($host === $allowed || str_ends_with($host, '.' . $allowed)) { // Match exact or subdomain
            return (string) $url; // Safe embed URL
        }
    }
    return ''; // Reject untrusted host
}

// =====================================================
// DETERMINE USER ACCESS
// =====================================================

// Check whether someone is logged in.
$isLoggedIn = isset($_SESSION['user_id']);

// Only tourists can upload experiences.
$isTourist = (
    $isLoggedIn &&
    isset($_SESSION['user_role']) &&
    $_SESSION['user_role'] === 'tourist'
);

// Track the signed-in user ID and administrator role for video deletion permissions.
$currentUserId = $isLoggedIn ? (int) $_SESSION['user_id'] : 0; // Active signed-in user ID (0 when guest)
$isAdmin = ( // Determine whether the signed-in user is an administrator
    $isLoggedIn && // User must be authenticated
    isset($_SESSION['user_role']) && // Session role must be present
    $_SESSION['user_role'] === 'admin' // Role must equal admin
);

// =====================================================
// DETERMINE WHETHER A DESTINATION WAS SELECTED
// =====================================================

// Read the selected destination ID from the URL.
$requestedSiteId = filter_input(
    INPUT_GET,
    'site_id',
    FILTER_VALIDATE_INT
);

// Prepare variables used by the page.
$selectedSite = null;
$experiences = [];
$likesByPost = []; // Map post_id => total likes count
$userLikedPosts = []; // Map post_id => true if logged-in user liked it
$commentsByPost = []; // Map post_id => array of visitor comments
$sites = [];
$experienceCounts = [];
$feedError = false;
$invalidSite = false;

// =====================================================
// RETRIEVE DESTINATIONS OR SELECTED DESTINATION
// =====================================================

try {

    if ($requestedSiteId !== null && $requestedSiteId !== false) {

        // Retrieve the selected active destination.
        $selectedSite = getSiteById($requestedSiteId);

        // Check whether the destination exists and is active.
        if (!$selectedSite) {
            $invalidSite = true;
        } else {

            // Retrieve only approved experiences belonging
            // to the selected destination.
            $sql = "
                SELECT
                    p.id,
                    p.user_id, -- Fetch uploader user ID so owners can delete their own videos
                    p.post_type,
                    p.media_url,
                    p.embed_url,
                    p.caption,
                    p.created_at,
                    s.name AS site_name,
                    u.name AS user_name

                FROM posts p

                INNER JOIN users u
                    ON u.id = p.user_id

                INNER JOIN sites s
                    ON s.id = p.site_id

                WHERE p.status = 'approved'
                    AND p.site_id = :site_id

                ORDER BY p.created_at DESC
            ";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                ':site_id' => $requestedSiteId
            ]);

            $experiences = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Load live like counts, active user's likes, and visitor comments for all visible posts.
            if (!empty($experiences)) { // Query social interactions only when posts exist
                $postIds = array_map(fn($row) => (int) $row['id'], $experiences); // Collect integer post IDs
                $placeholders = implode(',', array_fill(0, count($postIds), '?')); // Build safe IN placeholders

                $likeCountStmt = $pdo->prepare("SELECT post_id, COUNT(*) AS cnt FROM post_likes WHERE post_id IN ({$placeholders}) GROUP BY post_id"); // Count likes per post
                $likeCountStmt->execute($postIds); // Bind post IDs
                foreach ($likeCountStmt->fetchAll(PDO::FETCH_ASSOC) as $lc) { // Populate like count map
                    $likesByPost[(int) $lc['post_id']] = (int) $lc['cnt']; // Store like count
                }

                if ($isLoggedIn) { // Check which posts the current logged-in user has already liked
                    $myLikeStmt = $pdo->prepare("SELECT post_id FROM post_likes WHERE user_id = ? AND post_id IN ({$placeholders})"); // User's liked posts
                    $myLikeStmt->execute(array_merge([(int) $_SESSION['user_id']], $postIds)); // Bind user ID + post IDs
                    foreach ($myLikeStmt->fetchAll(PDO::FETCH_COLUMN) as $likedPid) { // Mark liked post IDs
                        $userLikedPosts[(int) $likedPid] = true; // Flag as liked
                    }
                }

                $commStmt = $pdo->prepare( // Load all visitor comments & feedback ordered oldest-to-newest
                    "SELECT c.id, c.post_id, c.comment, c.created_at, u.name AS user_name
                     FROM comments c
                     INNER JOIN users u ON u.id = c.user_id
                     WHERE c.post_id IN ({$placeholders})
                     ORDER BY c.created_at ASC, c.id ASC"
                );
                $commStmt->execute($postIds); // Bind post IDs
                foreach ($commStmt->fetchAll(PDO::FETCH_ASSOC) as $cRow) { // Group comments by post ID
                    $commentsByPost[(int) $cRow['post_id']][] = $cRow; // Append comment to its post
                }
            }
        }

    } else {

        // No destination was selected.
        // Retrieve all active destinations.
        $sites = getActiveSites();

        // Count approved experiences for each destination.
        $countSql = "
            SELECT
                site_id,
                COUNT(*) AS experience_count

            FROM posts

            WHERE status = 'approved'
                AND site_id IS NOT NULL

            GROUP BY site_id
        ";

        $countStmt = $pdo->query($countSql);

        $countResults = $countStmt->fetchAll(PDO::FETCH_ASSOC);

        // Organize the counts using destination IDs.
        foreach ($countResults as $countResult) {

            $experienceCounts[
                (int) $countResult['site_id']
            ] = (int) $countResult['experience_count'];
        }
    }

} catch (PDOException $exception) {

    // Record the error for the developer.
    error_log(
        'Experience Feed database error: ' .
        $exception->getMessage()
    );

    // Display a friendly message instead of exposing database details.
    $feedError = true;
}

// =====================================================
// LOAD THE SHARED WEBSITE HEADER
// =====================================================

require_once __DIR__ . '/../includes/header.php';

?>

<!-- =====================================================
     EXPERIENCE FEED
===================================================== -->

<section class="experience-feed-page">

    <!-- =================================================
         PAGE INTRODUCTION
    ================================================== -->

    <div class="experience-feed-intro">

        <div class="experience-feed-heading">

            <?php if ($selectedSite): ?>

                <h1>
                    <?php echo feedEscape($selectedSite['name']); ?>
                    <?php echo ak360_t('experiences'); ?>
                </h1>

                <p>
                    <?php echo ak360_t('destination_experiences_desc'); ?>
                </p>

            <?php else: ?>

                <h1><?php echo ak360_t('experience_feed_title'); ?></h1>

                <p>
                    <?php echo ak360_t('experience_feed_desc'); ?>
                </p>

            <?php endif; ?>

        </div>

        <div class="experience-feed-actions">

            <?php if ($isTourist): ?>

                <!-- Pass the selected destination to the upload page. -->
                <a
                    href="/akwaaba/feed/upload.php<?php
                        echo $selectedSite
                            ? '?site_id=' . (int) $selectedSite['id']
                            : '';
                    ?>"
                    class="upload-btn"
                >
                    <?php echo ak360_t('share_your_experience'); ?>
                </a>

            <?php elseif (!$isLoggedIn): ?>

                <?php
                $loginRedirect = $selectedSite
                    ? 'feed/upload.php?site_id=' . (int) $selectedSite['id']
                    : 'feed/upload.php';
                ?>
                <a
                    href="/akwaaba/auth/login.php?redirect=<?php echo rawurlencode($loginRedirect); ?>"
                    class="upload-btn"
                >
                    <?php echo ak360_t('log_in_to_share'); ?>
                </a>

            <?php endif; ?>

        </div>

    </div>


    <!-- =================================================
         DISPLAY DATABASE ERROR
    ================================================== -->

    <?php if ($feedError): ?>

        <div class="feed-message feed-error">

            <!-- Translated feed loading error heading. -->
            <h2><?php echo ak360_t('feed_unable_load'); // Output translated error title ?></h2>

            <!-- Translated feed loading error description. -->
            <p>
                <?php echo ak360_t('feed_error_desc'); // Output translated error message ?>
            </p>

        </div>


    <!-- =================================================
         INVALID DESTINATION
    ================================================== -->

    <?php elseif ($invalidSite): ?>

        <div class="feed-message feed-error">

            <!-- Translated invalid destination heading. -->
            <h2><?php echo ak360_t('destination_not_found'); // Output translated not-found title ?></h2>

            <!-- Translated invalid destination description. -->
            <p>
                <?php echo ak360_t('feed_dest_not_found_desc'); // Output translated not-found message ?>
            </p>

            <a
                href="/akwaaba/feed/feed.php"
                class="upload-btn"
            >
                <?php echo ak360_t('view_all_destinations'); // Output translated View All Destinations label ?>
            </a>

        </div>


    <!-- =================================================
         DESTINATION SELECTION PAGE
    ================================================== -->

    <?php elseif (!$selectedSite): ?>

        <div class="section-heading">

            <h2><?php echo ak360_t('choose_destination_heading'); ?></h2>

            <p>
                <?php echo ak360_t('choose_destination_desc'); ?>
            </p>

        </div>

        <?php if (!empty($sites)): ?>

            <!-- Display all active destinations. -->
            <div class="destination-grid">

                <?php foreach ($sites as $site): ?>

                    <?php
                    // Retrieve the destination's database ID.
                    $siteId = (int) $site['id'];

                    // Retrieve its display information.
                    $siteName = $site['name'] ?? 'Unnamed Destination';

                    $siteRegion = $site['region'] ?? '';

                    $siteDescription = $site['description'] ?? '';

                    // Resolve cover photo from site's cover_image column first, then fallback map (Vercel CDN-aware).
                    $isFeedVercelCdn = (bool) getenv('VERCEL'); // Static images/ live on Vercel edge CDN
                    $dbCover = ltrim(trim((string) ($site['cover_image'] ?? '')), '/'); // Normalize DB cover_image path
                    $coverImage = ($dbCover !== '' && (($isFeedVercelCdn && str_starts_with($dbCover, 'images/')) || file_exists(__DIR__ . '/../' . $dbCover))) // Check DB cover photo first
                        ? $dbCover // Use verified database cover_image (supports all 7 sites!)
                        : ($destinationImages[$siteId] ?? null); // Fallback to legacy map

                    // Check whether the photograph exists on CDN or disk.
                    $imageExists = ( // Confirm resolved image is reachable
                        $coverImage !== null &&
                        (($isFeedVercelCdn && str_starts_with($coverImage, 'images/')) || file_exists(__DIR__ . '/../' . $coverImage))
                    );

                    // Retrieve the approved experience count.
                    $experienceCount = $experienceCounts[$siteId] ?? 0;

                    // Create the destination-specific feed URL.
                    $destinationFeedUrl =
                        '/akwaaba/feed/feed.php?site_id=' . $siteId;
                    ?>

                    <article class="destination-card">

                        <?php if ($imageExists): ?>

                            <!-- Display the destination photograph. -->
                            <img
                                class="destination-card-image"
                                src="/akwaaba/<?php
                                    echo feedEscape($coverImage);
                                ?>"
                                alt="<?php echo feedEscape($siteName); ?>"
                                loading="lazy"
                            >

                        <?php else: ?>

                            <!-- Display a fallback if no photograph exists. -->
                            <div class="destination-image-placeholder">
                                <?php echo ak360_t('photo_coming_soon'); // Output translated photo placeholder ?>
                            </div>

                        <?php endif; ?>


                        <div class="destination-card-content">

                            <h2>
                                <?php echo feedEscape($siteName); ?>
                            </h2>

                            <?php if (!empty($siteRegion)): ?>

                                <p>
                                    <!-- Translated location label and region name. -->
                                    <strong><?php echo ak360_t('location_label'); // Output translated Location prefix ?></strong>
                                    <?php echo ak360_t_value('region', $siteRegion); // Output translated region name ?>
                                </p>

                            <?php endif; ?>

                            <?php if (!empty($siteDescription)): ?>

                                <p>
                                    <?php echo feedEscape(ak360_site_desc($siteId, $siteDescription)); // Output localized destination summary ?>
                                </p>

                            <?php else: ?>

                                <!-- Translated fallback destination experiences description. -->
                                <p>
                                    <?php echo ak360_t('destination_experiences_desc'); // Output translated fallback description ?>
                                </p>

                            <?php endif; ?>

                            <!-- Display the number of approved experiences. -->
                            <p class="destination-experience-count">

                                <?php echo $experienceCount; ?>
                                <?php echo ak360_t('experiences'); // Output translated Experiences counter label ?>

                            </p>

                            <!-- Open the feed for this destination only. -->
                            <a
                                href="<?php echo feedEscape(
                                    $destinationFeedUrl
                                ); ?>"
                                class="view-experiences-btn"
                            >
                                <?php echo ak360_t('view_experiences_btn'); ?>
                            </a>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="feed-message feed-empty">

                <!-- Translated empty-destinations heading. -->
                <h2><?php echo ak360_t('no_destinations_available'); // Output translated empty heading ?></h2>

                <!-- Translated empty-destinations explanation. -->
                <p>
                    <?php echo ak360_t('no_destinations_available_desc'); // Output translated empty description ?>
                </p>

            </div>

        <?php endif; ?>


    <!-- =================================================
         SELECTED DESTINATION'S EXPERIENCE FEED
    ================================================== -->

    <?php else: ?>

        <!-- Provide navigation back to the destination list. -->
        <div class="experience-feed-navigation">

            <a
                href="/akwaaba/feed/feed.php"
                class="back"
            >
                &larr; <?php echo ak360_t('back_to_destinations'); ?>
            </a>

            <!-- Allow visitors to view the full destination details. -->
            <a
                href="/akwaaba/destination.php?id=<?php
                    echo (int) $selectedSite['id'];
                ?>"
                class="back"
            >
                <?php echo ak360_t('view_destination_details'); ?>
            </a>

        </div>


        <?php if (!empty($experiences)): ?>

            <!-- Display experiences belonging to this destination. -->
            <div class="experience-feed">

                <?php foreach ($experiences as $experience): ?>

                    <?php
                    // Convert the stored media path into a website URL.
                    $mediaUrl = feedMediaUrl(
                        $experience['media_url'] ?? ''
                    );

                    // Retrieve the experience type.
                    $postType = strtolower(
                        $experience['post_type'] ?? ''
                    );
                    ?>

                    <article
                        class="experience-post"
                        data-post-id="<?php
                            echo (int) $experience['id'];
                        ?>"
                    >

                        <div class="experience-media">

                            <?php if (
                                $postType === 'video' &&
                                $mediaUrl
                            ): ?>

                                <!-- Display an uploaded visitor video. -->
                                <video
                                    class="post-video"
                                    src="<?php echo feedEscape($mediaUrl); ?>"
                                    playsinline
                                    muted
                                    loop
                                    controls
                                >
                                    <?php echo ak360_t('video_not_supported'); // Output translated fallback when HTML5 video is unsupported ?>
                                </video>

                            <?php elseif (
                                $postType === 'image' &&
                                $mediaUrl
                            ): ?>

                                <!-- Display an uploaded visitor photograph. -->
                                <img
                                    class="post-image"
                                    src="<?php echo feedEscape($mediaUrl); ?>"
                                    alt="Visitor experience"
                                    loading="lazy"
                                >

                            <?php elseif (
                                in_array($postType, ['tiktok', 'youtube'], true) &&
                                feedSafeEmbedUrl($experience['embed_url'] ?? '') !== ''
                            ): ?>

                                <!-- Display embedded YouTube or TikTok visitor/travel video cleanly. -->
                                <iframe
                                    class="post-embed"
                                    src="<?php echo feedEscape(feedSafeEmbedUrl($experience['embed_url'])); ?>"
                                    title="<?php echo feedEscape(($experience['site_name'] ?? 'Ghana') . ' ' . strtoupper($postType) . ' video'); ?>"
                                    loading="lazy"
                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                    allowfullscreen
                                ></iframe>

                            <?php else: ?>

                                <!-- Fallback when the media is unavailable. -->
                                <div class="experience-media-unavailable">

                                    <p>
                                        <?php echo ak360_t('media_unavailable'); // Output translated missing-media notice ?>
                                    </p>

                                </div>

                            <?php endif; ?>

                        </div>


                        <!-- Display the contributor's information. -->
                        <div class="post-info">

                            <h2 class="post-location">

                                <?php echo feedEscape(
                                    $experience['site_name']
                                ); ?>

                            </h2>

                            <?php if (!empty($experience['caption'])): ?>

                                <p class="post-caption">

                                    <?php echo nl2br(
                                        feedEscape($experience['caption'])
                                    ); ?>

                                </p>

                            <?php endif; ?>

                            <p class="post-user">

                                <?php echo ak360_t('shared_by'); ?>
                                <?php echo feedEscape(
                                    $experience['user_name']
                                ); ?>

                            </p>

                            <?php
                            // Prepare live like count, active liked state, comments list, and delete permission for this video post.
                            $pid = (int) $experience['id']; // Integer post ID
                            $likeCount = $likesByPost[$pid] ?? 0; // Total likes on this post
                            $isLiked = !empty($userLikedPosts[$pid]); // Whether signed-in user liked it
                            $postComments = $commentsByPost[$pid] ?? []; // Comments array for this post
                            $canDeletePost = $isLoggedIn && ($isAdmin || ((int) ($experience['user_id'] ?? 0) === $currentUserId)); // Allow admins or the original uploader to delete
                            ?>

                            <!-- Interactive Like, Comment & Delete Action Bar styled with high contrast on light ivory card. -->
                            <div class="post-social-bar" style="display:flex; flex-wrap:wrap; gap:10px; align-items:center; margin-top:16px; padding-top:14px; border-top:1px solid rgba(27,24,19,0.14);">
                                <button
                                    type="button"
                                    class="feed-like-btn <?php echo $isLiked ? 'is-liked' : ''; ?>"
                                    data-post-id="<?php echo $pid; ?>"
                                    style="display:inline-flex; align-items:center; gap:6px; padding:8px 15px; border-radius:999px; border:1.5px solid <?php echo $isLiked ? '#CE1126' : '#1b1813'; ?>; background:<?php echo $isLiked ? '#CE1126' : '#ffffff'; ?>; color:<?php echo $isLiked ? '#ffffff' : '#1b1813'; ?>; font-size:13px; font-weight:700; cursor:pointer; box-shadow:0 2px 6px rgba(18,16,12,0.08);"
                                >
                                    <span class="like-heart" style="color:<?php echo $isLiked ? '#ffffff' : '#CE1126'; ?>; font-size:15px;"><?php echo $isLiked ? '&#10084;' : '&#9825;'; ?></span>
                                    <span><?php echo ak360_t('like_btn'); ?></span>
                                    <strong class="like-count"><?php echo $likeCount; ?></strong>
                                </button>

                                <button
                                    type="button"
                                    class="feed-comment-toggle"
                                    data-target="comments-box-<?php echo $pid; ?>"
                                    style="display:inline-flex; align-items:center; gap:6px; padding:8px 15px; border-radius:999px; border:1.5px solid #006B3F; background:#e5efe9; color:#143324; font-size:13px; font-weight:700; cursor:pointer; box-shadow:0 2px 6px rgba(18,16,12,0.06);"
                                >
                                    &#128172; <span><?php echo ak360_t('comments_label'); ?></span>
                                    <strong class="comment-count" id="comment-count-<?php echo $pid; ?>"><?php echo count($postComments); ?></strong>
                                </button>

                                <?php if ($canDeletePost): // Show Delete Video button only to admins or the user who posted it ?>
                                    <button
                                        type="button"
                                        class="feed-delete-btn"
                                        data-post-id="<?php echo $pid; ?>"
                                        style="display:inline-flex; align-items:center; gap:6px; padding:8px 15px; border-radius:999px; border:1.5px solid #B42318; background:#fff5f5; color:#B42318; font-size:13px; font-weight:700; cursor:pointer; box-shadow:0 2px 6px rgba(18,16,12,0.06);"
                                    >
                                        &#128465; <span><?php echo ak360_t('delete_video_btn'); // Output translated Delete Video label ?></span>
                                    </button>
                                <?php endif; // End owner/admin delete button check ?>

                                <?php if (!$isAdmin): // Hide destination review & feedback shortcut for administrators ?>
                                    <a
                                        href="/akwaaba/destination.php?id=<?php echo (int) $selectedSite['id']; ?>#visitor-reviews"
                                        style="margin-left:auto; color:#006B3F; font-size:13px; font-weight:700; text-decoration:underline;"
                                    >
                                        <span style="color:#d9a227;">&#9733;</span> <?php echo ak360_t('write_review_title'); // Shortcut to rate & review site ?>
                                    </a>
                                <?php endif; // End non-admin review link check ?>
                            </div>

                            <!-- Live Comments & Video Feedback Drawer (high-contrast warm parchment box). -->
                            <div id="comments-box-<?php echo $pid; ?>" class="post-comments-drawer" style="margin-top:12px; padding:14px; border-radius:8px; background:#f4ede1; border:1px solid rgba(27,24,19,0.16);">
                                <div class="post-comments-list" id="comments-list-<?php echo $pid; ?>" style="display:grid; gap:8px; max-height:190px; overflow-y:auto; margin-bottom:10px;">
                                    <?php if (empty($postComments)): // Encourage first comment ?>
                                        <p class="no-comments-note" style="margin:0; font-size:13px; color:#5b5348;"><?php echo ak360_t('be_first_comment'); // Translated empty comments prompt ?></p>
                                    <?php else: // Render existing visitor comments ?>
                                        <?php foreach ($postComments as $cm): // One item per comment ?>
                                            <div style="padding:9px 12px; border-radius:6px; background:#ffffff; border:1px solid rgba(27,24,19,0.1); font-size:13px; color:#1b1813;">
                                                <strong style="color:#006B3F;"><?php echo feedEscape($cm['user_name']); ?>:</strong>
                                                <span><?php echo feedEscape($cm['comment']); ?></span>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>

                                <?php if ($isLoggedIn): // Inline AJAX comment & feedback form for signed-in users ?>
                                    <form class="feed-comment-form" data-post-id="<?php echo $pid; ?>" style="display:flex; gap:8px;">
                                        <input
                                            type="text"
                                            name="comment"
                                            maxlength="500"
                                            required
                                            placeholder="<?php echo ak360_t('add_comment_placeholder'); ?>"
                                            style="flex:1; padding:10px 12px; border-radius:6px; border:1px solid rgba(27,24,19,0.28); background:#ffffff; color:#1b1813; font-size:13px;"
                                        >
                                        <button type="submit" style="padding:10px 18px; border:0; border-radius:6px; background:#006B3F; color:#ffffff; font-size:12px; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; cursor:pointer;">
                                            <?php echo ak360_t('post_comment_btn'); ?>
                                        </button>
                                    </form>
                                <?php else: // Prompt guests to log in to like or comment ?>
                                    <a href="/akwaaba/auth/login.php?redirect=<?php echo rawurlencode('feed/feed.php?site_id=' . (int) $selectedSite['id']); ?>" style="color:#006B3F; font-size:13px; font-weight:700; text-decoration:underline;">
                                        <?php echo ak360_t('login_to_like_comment'); // Translated guest login link ?> &rarr;
                                    </a>
                                <?php endif; ?>
                            </div>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

            <!-- Live AJAX Like & Comment handler wired to feed/interact.php. -->
            <script>
            (function () { // Encapsulate live feed likes & comments JS
                const csrfToken = <?php echo json_encode($feedInteractCsrf); ?>; // Server CSRF token
                const isLoggedIn = <?php echo $isLoggedIn ? 'true' : 'false'; ?>; // Auth flag
                const loginUrl = '/akwaaba/auth/login.php?redirect=' + encodeURIComponent('feed/feed.php?site_id=<?php echo (int) $selectedSite['id']; ?>'); // Login fallback URL

                // Handle live Like toggle clicks.
                document.querySelectorAll('.feed-like-btn').forEach(function (btn) { // Wire every like button
                    btn.addEventListener('click', async function () { // Toggle like via AJAX
                        if (!isLoggedIn) { window.location.href = loginUrl; return; } // Redirect guests to login
                        const postId = btn.dataset.postId; // Target post ID
                        const body = new URLSearchParams({ csrf_token: csrfToken, post_id: postId, action: 'toggle_like' }); // Form payload
                        try { // POST to interact.php
                            const res = await fetch('/akwaaba/feed/interact.php', { method: 'POST', body: body }); // Send AJAX request
                            const data = await res.json(); // Parse JSON reply
                            if (data && data.ok) { // Update high-contrast button appearance & live count
                                btn.classList.toggle('is-liked', Boolean(data.liked)); // Sync class
                                btn.style.background = data.liked ? '#CE1126' : '#ffffff'; // Red when liked, crisp white when unliked
                                btn.style.borderColor = data.liked ? '#CE1126' : '#1b1813'; // Matching high-contrast border
                                btn.style.color = data.liked ? '#ffffff' : '#1b1813'; // White ink on red, dark ink on white
                                const heart = btn.querySelector('.like-heart'); // Heart glyph
                                const cnt = btn.querySelector('.like-count'); // Counter node
                                if (heart) { // Sync heart icon & contrast color
                                    heart.innerHTML = data.liked ? '&#10084;' : '&#9825;'; // Toggle solid/outline heart
                                    heart.style.color = data.liked ? '#ffffff' : '#CE1126'; // Crisp heart color
                                }
                                if (cnt) cnt.textContent = String(data.like_count); // Update count
                            }
                        } catch (err) { console.error('Like error:', err); } // Log failure silently
                    });
                });

                // Toggle comments drawer visibility when clicking the Comments button.
                document.querySelectorAll('.feed-comment-toggle').forEach(function (btn) { // Wire drawer toggle buttons
                    btn.addEventListener('click', function () { // Show/hide comments box
                        const box = document.getElementById(btn.dataset.target); // Matching drawer
                        if (box) box.style.display = (box.style.display === 'none') ? 'block' : 'none'; // Toggle display
                    });
                });

                // Handle live AJAX Comment / Feedback form submissions.
                document.querySelectorAll('.feed-comment-form').forEach(function (form) { // Wire each comment form
                    form.addEventListener('submit', async function (e) { // Submit comment without page reload
                        e.preventDefault(); // Prevent full reload
                        const postId = form.dataset.postId; // Target post ID
                        const input = form.querySelector('input[name="comment"]'); // Comment input field
                        const text = (input && input.value ? input.value : '').trim(); // Read comment text
                        if (!text) return; // Ignore blank comments
                        const body = new URLSearchParams({ csrf_token: csrfToken, post_id: postId, action: 'add_comment', comment: text }); // Form payload
                        try { // POST comment to interact.php
                            const res = await fetch('/akwaaba/feed/interact.php', { method: 'POST', body: body }); // Send AJAX request
                            const data = await res.json(); // Parse JSON response
                            if (data && data.ok && data.comment) { // Append comment immediately
                                const list = document.getElementById('comments-list-' + postId); // Comments list container
                                if (list) { // Remove empty placeholder & append new comment safely
                                    const emptyNote = list.querySelector('.no-comments-note'); // Optional empty text
                                    if (emptyNote) emptyNote.remove(); // Clear placeholder
                                    const item = document.createElement('div'); // Create high-contrast white comment bubble
                                    item.style.cssText = 'padding:9px 12px; border-radius:6px; background:#ffffff; border:1px solid rgba(27,24,19,0.1); font-size:13px; color:#1b1813;';
                                    const strong = document.createElement('strong'); // Author element
                                    strong.style.color = '#006B3F'; // Deep forest green username
                                    strong.textContent = data.comment.user_name + ': '; // Safe text
                                    const span = document.createElement('span'); // Comment body
                                    span.textContent = data.comment.comment; // Safe text
                                    item.appendChild(strong); // Mount author
                                    item.appendChild(span); // Mount text
                                    list.appendChild(item); // Add to comments list
                                    list.scrollTop = list.scrollHeight; // Scroll to latest comment
                                }
                                const cntEl = document.getElementById('comment-count-' + postId); // Counter badge
                                if (cntEl) cntEl.textContent = String(data.comment_count); // Update comment count
                                if (input) input.value = ''; // Clear input box
                            }
                        } catch (err) { console.error('Comment error:', err); } // Log failure cleanly
                    });
                });

                // Handle live AJAX Delete Video clicks for administrators and original uploaders.
                const deleteConfirmMsg = <?php echo json_encode(ak360_translate('delete_video_confirm')); ?>; // Translated delete confirmation prompt
                const deleteFailedMsg = <?php echo json_encode(ak360_translate('delete_video_failed')); ?>; // Translated delete error fallback
                document.querySelectorAll('.feed-delete-btn').forEach(function (btn) { // Wire every Delete Video button
                    btn.addEventListener('click', async function () { // Confirm and send AJAX delete request
                        if (!window.confirm(deleteConfirmMsg)) { return; } // Require explicit user confirmation
                        const postId = btn.dataset.postId; // Target post ID to delete
                        btn.disabled = true; // Prevent duplicate delete submissions
                        btn.style.opacity = '0.55'; // Show busy feedback on button
                        const body = new URLSearchParams({ csrf_token: csrfToken, post_id: postId, action: 'delete_post' }); // Form payload
                        try { // Send POST delete request to interact.php
                            const res = await fetch('/akwaaba/feed/interact.php', { method: 'POST', body: body }); // Execute AJAX call
                            const data = await res.json(); // Parse JSON reply
                            if (data && data.ok) { // Remove deleted video card smoothly from feed
                                const card = btn.closest('.experience-post'); // Locate parent video post article
                                if (card) { // Animate and remove the deleted card
                                    card.style.transition = 'opacity 0.25s ease'; // Smooth fade transition
                                    card.style.opacity = '0'; // Fade card out
                                    setTimeout(function () { // Remove node once fade finishes
                                        card.remove(); // Detach deleted post from DOM
                                        if (document.querySelectorAll('.experience-post').length === 0) { // Reload to show empty-feed message when last video is gone
                                            window.location.reload(); // Refresh page cleanly
                                        }
                                    }, 260); // Match transition timing
                                }
                            } else { // Surface server authorization/validation error
                                btn.disabled = false; // Re-enable button
                                btn.style.opacity = '1'; // Restore button opacity
                                window.alert((data && data.error) ? data.error : deleteFailedMsg); // Notify user of error
                            }
                        } catch (err) { // Handle network failure gracefully
                            console.error('Delete error:', err); // Log error for debugging
                            btn.disabled = false; // Re-enable button
                            btn.style.opacity = '1'; // Restore button opacity
                            window.alert(deleteFailedMsg); // Notify user
                        }
                    });
                });
            })();
            </script>

        <?php else: ?>

            <!-- Friendly message when this destination has no approved posts. -->
            <div class="feed-message feed-empty">

                <h2><?php echo ak360_t('no_experiences_yet'); ?></h2>

                <p>
                    <?php echo ak360_t('no_experiences_desc'); ?>
                </p>

                <?php if ($isTourist): ?>

                    <a
                        href="/akwaaba/feed/upload.php?site_id=<?php
                            echo (int) $selectedSite['id'];
                        ?>"
                        class="upload-btn"
                    >
                        <?php echo ak360_t('be_first_to_share'); ?>
                    </a>

                <?php endif; ?>

            </div>

        <?php endif; ?>

    <?php endif; ?>

</section>

<!-- Load the existing Experience Feed JavaScript. -->
<script src="/akwaaba/feed/feed.js"></script>

<?php

// Load the shared footer.
// This also closes the main container and HTML document.
require_once __DIR__ . '/../includes/footer.php';

?>

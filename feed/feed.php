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

    if (!file_exists(__DIR__ . '/../' . $mediaPath)) { // Verify the referenced local media file physically exists on disk
        return ''; // Return empty string so the feed renders a clean placeholder instead of a broken media icon
    }

    return '/akwaaba/' . $mediaPath; // Return the absolute web-accessible URL for the verified file
}

// =====================================================
// DESTINATION IMAGE CONFIGURATION
// =====================================================

// Reuse the same destination photographs as Explore Sites.
$destinationImages = [
    1 => 'images/destinations/cape-coast-castle/aerial-view.jpg.jpeg',
    2 => 'images/destinations/kakum-national-park/canopy-walk-1.jpg.jpeg',
    3 => 'images/destinations/mole-national-park/mole-park-entrance.jpg.jpeg'
];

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

                    // Find its configured cover photograph.
                    $coverImage = $destinationImages[$siteId] ?? null;

                    // Check whether the photograph exists.
                    $imageExists = (
                        $coverImage !== null &&
                        file_exists(
                            __DIR__ . '/../' . $coverImage
                        )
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
                                    <!-- Translated location label. -->
                                    <strong><?php echo ak360_t('location_label'); // Output translated Location prefix ?></strong>
                                    <?php echo feedEscape($siteRegion); ?>
                                </p>

                            <?php endif; ?>

                            <?php if (!empty($siteDescription)): ?>

                                <p>
                                    <?php echo feedEscape($siteDescription); ?>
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
                                $postType === 'tiktok' &&
                                !empty($experience['embed_url'])
                            ): ?>

                                <!-- Display the visitor's TikTok embed. -->
                                <iframe
                                    class="post-embed"
                                    src="<?php echo feedEscape(
                                        $experience['embed_url']
                                    ); ?>"
                                    title="Visitor TikTok experience"
                                    loading="lazy"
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

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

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

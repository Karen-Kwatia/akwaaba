<?php
// =====================================================
// AKWAABA 360
// DESTINATION DETAILS PAGE
// =====================================================

// Load authentication, session information and the PDO connection.
require_once __DIR__ . '/includes/auth.php';

// Load shared destination database functions.
require_once __DIR__ . '/includes/site_functions.php';

// =====================================================
// HELPER FUNCTIONS
// =====================================================

// Safely display text retrieved from the database.
function destinationEscape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Check whether a local image path exists on disk.
function destinationLocalFileExists($path) // Verify a stored relative image path exists under the app root
{
    if (empty($path)) { // Reject empty or null paths immediately
        return false; // File cannot exist if path is blank
    }

    $clean = ltrim(trim((string) $path), '/'); // Trim whitespace and remove any leading slash
    if (strpos($clean, 'akwaaba/') === 0) { // Check if the stored path includes the project folder prefix
        $clean = substr($clean, strlen('akwaaba/')); // Strip the leading 'akwaaba/' prefix for filesystem lookup
    }

    return file_exists(__DIR__ . '/' . $clean); // Return true only when the file is physically present on disk
}

// Build two-letter initials for a guide avatar fallback.
function destinationGuideInitials($name) // Derive up to two uppercase initials from a guide's full name
{
    $parts = preg_split('/\s+/', trim((string) $name)); // Split the guide name into individual words
    $initials = ''; // Initialize the resulting initials string
    foreach ($parts as $part) { // Loop through each word in the name
        if ($part !== '') { // Skip any empty tokens
            $initials .= strtoupper(mb_substr($part, 0, 1)); // Append the uppercase first character of this word
            if (strlen($initials) >= 2) { // Stop once we have collected two initials
                break; // Exit loop after two letters
            }
        }
    }
    return $initials !== '' ? $initials : 'TG'; // Fall back to 'TG' (Tour Guide) if the name was blank
}

// Convert a database image path into a website image URL.
function destinationImageUrl($path)
{
    if (empty($path)) {
        return '';
    }

    $path = trim($path);
    $path = ltrim($path, '/');

    // Avoid adding the project folder twice.
    if (strpos($path, 'akwaaba/') === 0) {
        $path = substr($path, strlen('akwaaba/'));
    }

    // Encode individual path sections safely.
    $pathParts = explode('/', $path);
    $encodedParts = array_map('rawurlencode', $pathParts);

    return '/akwaaba/' . implode('/', $encodedParts);
}

// Validate external embed URLs before placing them in an iframe.
function destinationSafeEmbedUrl($url, array $allowedDomains)
{
    if (empty($url) || !filter_var($url, FILTER_VALIDATE_URL)) {
        return null;
    }

    $urlParts = parse_url($url);

    // Only allow secure HTTPS embeds.
    if (
        !isset($urlParts['scheme']) ||
        strtolower($urlParts['scheme']) !== 'https'
    ) {
        return null;
    }

    $host = strtolower($urlParts['host'] ?? '');

    // Check whether the hostname belongs to an approved domain.
    foreach ($allowedDomains as $domain) {
        if (
            $host === $domain ||
            str_ends_with($host, '.' . $domain)
        ) {
            return $url;
        }
    }

    return null;
}

// =====================================================
// RETRIEVE THE SELECTED DESTINATION
// =====================================================

// Read and validate the destination ID from the URL.
$siteId = isset($_GET['id'])
    ? filter_var($_GET['id'], FILTER_VALIDATE_INT)
    : false;

// Initialise destination information.
$site = null;
$siteImages = [];
$sitePrices = [];
$siteVideos = [];
$siteGuides = [];
$pageError = null;

// Determine whether the current visitor is a logged-in tourist.
$isTourist = (
    !empty($_SESSION['user_id']) &&
    ($_SESSION['user_role'] ?? '') === 'tourist'
);

// =====================================================
// LOAD DESTINATION INFORMATION
// =====================================================

try {

    if ($siteId !== false && $siteId > 0) {

        // Retrieve the selected active destination.
        $site = getSiteById($siteId);

        if ($site) {

            // Retrieve destination photographs.
            $siteImages = getSiteImages($siteId);

            // Retrieve destination ticket prices.
            $sitePrices = getSitePrices($siteId);

            // Retrieve active destination videos.
            $siteVideos = getSiteVideos($siteId);

            // Retrieve guides associated with the destination.
            $siteGuides = getSiteGuides($siteId);

            // Filter gallery to images that exist on disk.
            $siteImages = array_values(array_filter($siteImages, function ($img) { // Keep only gallery items whose local image file exists
                return !empty($img['image_path']) && destinationLocalFileExists($img['image_path']); // Verify path is non-empty and exists on disk
            })); // Re-index the filtered gallery array sequentially

            // Use the cover photograph if the gallery is empty and the cover exists.
            if (empty($siteImages) && !empty($site['cover_image']) && destinationLocalFileExists($site['cover_image'])) { // Check if cover image can serve as fallback gallery photo
                $siteImages[] = [ // Append a single synthetic gallery item built from the site's cover image
                    'image_path' => $site['cover_image'], // Use the destination's cover_image path
                    'alt_text' => $site['name'] . ' cover photograph' // Build descriptive alt text from the site name
                ];
            }
        }
    }

} catch (PDOException $exception) {

    // Record the technical error without exposing it to visitors.
    error_log('Destination page database error: ' . $exception->getMessage());

    $pageError = 'We are currently unable to load this destination. Please try again later.';
}

// =====================================================
// PREPARE MAP AND MEDIA EMBED URLS
// =====================================================

$mapEmbedUrl = null;
$tourEmbedUrl = null;

// Validate the 360-degree tour embed URL.
if ($site && !empty($site['tour_embed_url'])) {
    $tourEmbedUrl = destinationSafeEmbedUrl(
        $site['tour_embed_url'],
        ['google.com', 'googleusercontent.com']
    );
}

// Generate a Google Maps embed URL when coordinates exist.
if (
    $site &&
    is_numeric($site['latitude']) &&
    is_numeric($site['longitude'])
) {
    $coordinates = $site['latitude'] . ',' . $site['longitude'];

    $mapEmbedUrl = 'https://www.google.com/maps?q=' .
        rawurlencode($coordinates) .
        '&output=embed';
}

// =====================================================
// LOAD THE SHARED WEBSITE HEADER
// =====================================================

// The shared header opens the HTML document and main content area.
require_once __DIR__ . '/includes/header.php';

?>

<style>

/* Main destination page container. */
.destination-detail {
    max-width: 1200px;
    margin: 0 auto;
    padding: 35px 20px 70px;
    color: #202B27;
}

/* Back navigation link. */
.destination-back {
    display: inline-block;
    margin-bottom: 25px;
    color: #1f4a35;
    text-decoration: none;
    font-weight: 600;
}

.destination-back:hover {
    text-decoration: underline;
}

/* Destination heading section. */
.destination-heading {
    margin-bottom: 30px;
}

.destination-heading h1 {
    margin-bottom: 12px;
    color: #12100c;
    font-family: 'Cormorant Garamond', Georgia, serif;
    font-size: clamp(34px, 5vw, 55px);
    font-weight: 400;
}

/* Destination location and category. */
.destination-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    color: #69756F;
    font-size: 14px;
}

/* Booking and experience-sharing button container. */
.destination-booking-action {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px;
    margin-top: 22px;
}

/* Shared appearance for destination action buttons. */
.destination-booking-button,
.destination-experience-button {
    display: inline-block;
    padding: 13px 25px;
    border-radius: 6px;
    color: #FFFFFF;
    font-size: 15px;
    font-weight: 600;
    text-decoration: none;
    transition: background 0.2s ease, transform 0.2s ease;
}

/* Booking button appearance. */
.destination-booking-button {
    background: #087F5B;
}

/* Booking button hover effect. */
.destination-booking-button:hover {
    background: #073B32;
    color: #FFFFFF;
    transform: translateY(-2px);
}

/* Share experience button appearance. */
.destination-experience-button {
    background: #D9A441;
    color: #202B27;
}

/* Share experience button hover effect. */
.destination-experience-button:hover {
    background: #F5B82E;
    color: #202B27;
    transform: translateY(-2px);
}

/* General destination section spacing. */
.destination-section {
    margin-top: 55px;
}

.destination-section h2 {
    margin-bottom: 22px;
    color: #12100c;
    font-family: 'Cormorant Garamond', Georgia, serif;
    font-size: 34px;
    font-weight: 400;
}

/* Destination overview description. */
.destination-description {
    max-width: 900px;
    line-height: 1.9;
    color: #4c554f;
    font-size: 16px;
}

/* Destination photograph gallery. */
.destination-gallery {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 18px;
}

.destination-gallery figure {
    margin: 0;
    overflow: hidden;
    border-radius: 12px;
    background: #e8e0d3;
}

.destination-gallery img {
    display: block;
    width: 100%;
    height: 250px;
    object-fit: cover;
    transition: transform 0.3s ease;
}

.destination-gallery figure:hover img {
    transform: scale(1.04);
}

.destination-gallery figcaption {
    padding: 12px;
    color: #4c554f;
    font-size: 13px;
}

/* Video and guide card layouts. */
.destination-card-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    gap: 22px;
}

.destination-content-card {
    overflow: hidden;
    border: 1px solid #e6dfd3;
    border-radius: 12px;
    background: #fff;
}

.destination-content-card iframe,
.destination-embed iframe {
    display: block;
    width: 100%;
    aspect-ratio: 16 / 9;
    border: 0;
}

.destination-card-content {
    padding: 18px;
}

.destination-card-content h3 {
    margin: 0 0 10px;
    color: #1f4a35;
    font-size: 19px;
}

.destination-card-content p {
    margin: 7px 0;
    color: #69756F;
    line-height: 1.7;
    font-size: 14px;
}

/* Tour guide photograph. */
.destination-guide-photo {
    width: 100%;
    height: 230px;
    object-fit: cover;
}

/* Ticket price table. */
.destination-price-table {
    width: 100%;
    border-collapse: collapse;
    background: #fff;
    border-radius: 10px;
    overflow: hidden;
}

.destination-price-table th,
.destination-price-table td {
    padding: 15px;
    border-bottom: 1px solid #e6dfd3;
    text-align: left;
}

.destination-price-table th {
    background: #1f4a35;
    color: #fff;
    font-weight: 500;
}

.destination-price {
    color: #1f4a35;
    font-weight: 700;
}

/* Destination information panel. */
.destination-information {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 18px;
}

.destination-information-card {
    padding: 20px;
    border-radius: 10px;
    background: #fff;
    border: 1px solid #e6dfd3;
}

.destination-information-card h3 {
    margin-top: 0;
    color: #1f4a35;
    font-size: 17px;
}

/* Embedded map and 360 tour containers. */
.destination-embed {
    overflow: hidden;
    border-radius: 12px;
    background: #e8e0d3;
}

.destination-embed iframe {
    min-height: 400px;
}

/* Empty content messages. */
.destination-empty {
    padding: 20px;
    border-radius: 10px;
    background: #fff;
    color: #69756F;
    border: 1px solid #e6dfd3;
}

/* Mobile layout adjustments. */
@media (max-width: 600px) {

    .destination-detail {
        padding: 25px 15px 50px;
    }

    .destination-gallery img {
        height: 220px;
    }

    .destination-section h2 {
        font-size: 29px;
    }

    .destination-price-table th,
    .destination-price-table td {
        padding: 11px 9px;
        font-size: 13px;
    }

    .destination-embed iframe {
        min-height: 300px;
    }

    .destination-booking-action {
        flex-direction: column;
        align-items: stretch;
    }

    .destination-booking-button,
    .destination-experience-button {
        display: block;
        width: 100%;
        text-align: center;
    }
}

/* Respect visitors who prefer reduced motion. */
@media (prefers-reduced-motion: reduce) {

    .destination-gallery img,
    .destination-booking-button,
    .destination-experience-button {
        transition: none;
    }
}

</style>

<!-- =====================================================
     DESTINATION PAGE CONTENT
     ===================================================== -->

<div class="destination-detail">

    <!-- Provide a link back to the destination listing. -->
    <a href="/akwaaba/explore_sites.php" class="destination-back">
        &larr; <?php echo ak360_t('back_to_explore'); ?>
    </a>

    <?php if ($pageError): ?>

        <div class="destination-empty">
            <?php echo destinationEscape($pageError); ?>
        </div>

    <?php elseif (!$site): ?>

        <div class="destination-empty">
            <h2><?php echo ak360_t('destination_not_found'); ?></h2>
            <p><?php echo ak360_t('destination_not_found_desc'); ?></p>
        </div>

    <?php else: ?>

        <!-- Destination name and location. -->
        <section class="destination-heading">

            <h1>
                <?php echo destinationEscape($site['name']); ?>
            </h1>

            <div class="destination-meta">

                <?php if (!empty($site['category'])): ?>
                    <!-- Translated destination category pill. -->
                    <span>
                        <?php echo ak360_t_value('category', $site['category']); // Translate category label ?>
                    </span>
                <?php endif; ?>

                <span>
                    <?php
                    // Append "Region" only when the region name does not already include it.
                    $regionText = trim((string) ($site['region'] ?? '')); // Read and trim the destination's region string
                    echo destinationEscape( // Safely HTML-escape the formatted region label
                        stripos($regionText, 'region') !== false // Check case-insensitively whether "region" is already present
                            ? $regionText // Keep the region text as-is to avoid "Central Region Region"
                            : $regionText . ' Region' // Append " Region" suffix when not already present
                    );
                    ?>
                </span>

            </div>

            <!-- =================================================
                 DESTINATION ACTION BUTTONS
                 ================================================= -->

            <div class="destination-booking-action">

                <?php if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] === 'tourist'): ?>
                    <!-- Destination booking button (tourists and guests only). -->
                    <a
                        href="/akwaaba/booking/book.php?site_id=<?php echo (int) $site['id']; ?>"
                        class="destination-booking-button"
                    >
                        <?php echo ak360_t('book_this_destination'); ?>
                    </a>
                <?php endif; ?>

                <!-- Launch the full Hybrid Interactive 3D & 360° Virtual Tour for this site. -->
                <a
                    href="/akwaaba/virtual_tour.php?site_id=<?php echo (int) $site['id']; ?>"
                    class="destination-feed-button"
                >
                    <?php echo ak360_t('vt_launch_btn'); // Output translated Launch 3D Virtual Tour label ?>
                </a>

                <!-- View approved community experiences for this site. -->
                <a
                    href="/akwaaba/feed/feed.php?site_id=<?php echo (int) $site['id']; ?>"
                    class="destination-feed-button"
                >
                    <?php echo ak360_t('visitor_experiences'); ?>
                </a>

                <?php if ($isTourist): ?>

                    <a
                        href="/akwaaba/feed/upload.php?site_id=<?php echo (int) $site['id']; ?>"
                        class="destination-experience-button"
                    >
                        <?php echo ak360_t('share_your_experience'); ?>
                    </a>

                <?php endif; ?>

            </div>

        </section>

        <!-- Destination overview. -->
        <section class="destination-section">

            <h2><?php echo ak360_t('about_destination'); ?></h2>

            <?php if (!empty($site['description'])): ?>

                <div class="destination-description">
                    <?php echo nl2br(destinationEscape($site['description'])); ?>
                </div>

            <?php else: ?>

                <div class="destination-empty">
                    <?php echo ak360_t('about_coming_soon'); ?>
                </div>

            <?php endif; ?>

        </section>

        <!-- Destination photograph gallery. -->
        <section class="destination-section">

            <h2><?php echo ak360_t('explore_the_destination'); ?></h2>

            <?php if (!empty($siteImages)): ?>

                <div class="destination-gallery">

                    <?php foreach ($siteImages as $image): ?>

                        <?php
                        $imageUrl = destinationImageUrl($image['image_path']);

                        $imageAlt = !empty($image['alt_text'])
                            ? $image['alt_text']
                            : $site['name'] . ' photograph';
                        ?>

                        <figure>

                            <img
                                src="<?php echo destinationEscape($imageUrl); ?>"
                                alt="<?php echo destinationEscape($imageAlt); ?>"
                                loading="lazy"
                            >

                            <?php if (!empty($image['alt_text'])): ?>
                                <figcaption>
                                    <?php echo destinationEscape($image['alt_text']); ?>
                                </figcaption>
                            <?php endif; ?>

                        </figure>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="destination-empty">
                    <?php echo ak360_t('photos_coming_soon'); ?>
                </div>

            <?php endif; ?>

            <?php if (!empty($site['media_credit'])): ?>
                <p class="destination-description">
                    <small>
                        <!-- Translated media credit label. -->
                        <?php echo ak360_t('media_credit_label'); // Output translated media credit prefix ?>
                        <?php echo destinationEscape($site['media_credit']); ?>
                    </small>
                </p>
            <?php endif; ?>

        </section>

        <!-- Destination videos. -->
        <section class="destination-section">

            <h2><?php echo ak360_t('destination_videos'); ?></h2>

            <?php if (!empty($siteVideos)): ?>

                <div class="destination-card-grid">

                    <?php foreach ($siteVideos as $video): ?>

                        <?php
                        $videoEmbedUrl = destinationSafeEmbedUrl(
                            $video['embed_url'],
                            [
                                'youtube.com',
                                'youtube-nocookie.com',
                                'tiktok.com'
                            ]
                        );
                        ?>

                        <?php if ($videoEmbedUrl): ?>

                            <article class="destination-content-card">

                                <iframe
                                    src="<?php echo destinationEscape($videoEmbedUrl); ?>"
                                    title="<?php echo destinationEscape($video['title']); ?>"
                                    loading="lazy"
                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                    allowfullscreen
                                ></iframe>

                                <div class="destination-card-content">

                                    <h3>
                                        <?php echo destinationEscape($video['title']); ?>
                                    </h3>

                                    <p>
                                        <!-- Translated video platform label. -->
                                        <?php echo ak360_t('platform_label'); // Output translated platform prefix ?>
                                        <?php echo destinationEscape(ucfirst($video['platform'])); ?>
                                    </p>

                                    <?php if (!empty($video['description'])): ?>
                                        <p>
                                            <?php echo destinationEscape($video['description']); ?>
                                        </p>
                                    <?php endif; ?>

                                </div>

                            </article>

                        <?php endif; ?>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="destination-empty">
                    <?php echo ak360_t('videos_coming_soon'); ?>
                </div>

            <?php endif; ?>

        </section>

        <!-- Destination admission prices. -->
        <section class="destination-section">

            <h2><?php echo ak360_t('admission_prices'); ?></h2>

            <?php if (!empty($sitePrices)): ?>

                <table class="destination-price-table">

                    <thead>
                        <tr>
                            <th><?php echo ak360_t('ticket_category'); ?></th>
                            <th><?php echo ak360_t('admission_price'); ?></th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($sitePrices as $price): ?>

                            <tr>
                                <td>
                                    <?php echo destinationEscape(ucfirst($price['ticket_type'])); ?>
                                </td>

                                <td class="destination-price">
                                    GHS
                                    <?php echo number_format((float) $price['price_ghs'], 2); ?>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            <?php else: ?>

                <div class="destination-empty">
                    <?php echo ak360_t('prices_unavailable'); ?>
                </div>

            <?php endif; ?>

        </section>

        <!-- Opening hours and accessibility information. -->
        <section class="destination-section">

            <h2><?php echo ak360_t('visitor_information'); ?></h2>

            <div class="destination-information">

                <div class="destination-information-card">

                    <h3><?php echo ak360_t('opening_hours'); ?></h3>

                    <p>
                        <?php
                        echo !empty($site['opening_hours'])
                            ? nl2br(destinationEscape($site['opening_hours']))
                            : ak360_t('opening_hours_missing');
                        ?>
                    </p>

                </div>

                <div class="destination-information-card">

                    <h3><?php echo ak360_t('accessibility'); ?></h3>

                    <p>
                        <?php
                        echo !empty($site['accessibility'])
                            ? nl2br(destinationEscape($site['accessibility']))
                            : ak360_t('accessibility_missing');
                        ?>
                    </p>

                </div>

            </div>

        </section>

        <!-- Destination tour guides. -->
        <section class="destination-section">

            <h2><?php echo ak360_t('available_guides'); ?></h2>

            <?php if (!empty($siteGuides)): ?>

                <div class="destination-card-grid">

                    <?php foreach ($siteGuides as $guide): ?>

                        <article class="destination-content-card">

                            <?php if (!empty($guide['photo']) && destinationLocalFileExists($guide['photo'])): ?>

                                <!-- Display the guide's photo when the file exists locally. -->
                                <img
                                    class="destination-guide-photo"
                                    src="<?php echo destinationEscape(destinationImageUrl($guide['photo'])); ?>"
                                    alt="<?php echo destinationEscape($guide['guide_name']); ?>"
                                    loading="lazy"
                                >

                            <?php else: ?>

                                <!-- Fall back to an editorial initials avatar when no photo is available. -->
                                <div class="destination-guide-avatar" aria-hidden="true">
                                    <span><?php echo destinationEscape(destinationGuideInitials($guide['guide_name'])); ?></span>
                                </div>

                            <?php endif; ?>

                            <div class="destination-card-content">

                                <h3>
                                    <?php echo destinationEscape($guide['guide_name']); ?>
                                </h3>

                                <p>
                                    <?php echo ak360_t('experience_years'); ?>:
                                    <?php echo (int) $guide['years_experience']; ?> <?php echo ak360_t('years_label'); ?>
                                </p>

                                <?php if (!empty($guide['bio'])): ?>
                                    <p>
                                        <?php echo destinationEscape($guide['bio']); ?>
                                    </p>
                                <?php endif; ?>

                                <p>
                                    <?php echo ak360_t('languages_spoken_label'); ?>:
                                    <?php
                                    echo !empty($guide['languages_spoken']) // Display guide languages when available
                                        ? destinationEscape($guide['languages_spoken']) // Output escaped list of languages spoken
                                        : ak360_t('not_specified'); // Output translated 'Not specified' fallback
                                    ?>
                                </p>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="destination-empty">
                    <?php echo ak360_t('no_guides_listed'); ?>
                </div>

            <?php endif; ?>

        </section>

        <!-- 360-degree & Interactive 3D virtual tour. -->
        <section class="destination-section">

            <h2><?php echo ak360_t('virtual_tour_360'); ?></h2>

            <!-- Prominent buttons launching the full interactive 3D walkthrough or multi-scene 360° photo views. -->
            <p style="margin: 0 0 18px; display: flex; flex-wrap: wrap; gap: 10px;">
                <a
                    href="/akwaaba/virtual_tour.php?site_id=<?php echo (int) $site['id']; ?>"
                    class="btn btn-primary"
                >
                    <?php echo ak360_t('vt_launch_btn'); // Output translated Launch 3D Virtual Tour CTA ?> &rarr;
                </a>
                <a
                    href="/akwaaba/virtual_tour.php?site_id=<?php echo (int) $site['id']; ?>&mode=360"
                    class="btn btn-outline"
                >
                    <?php echo ak360_t('vt_tab_360'); // Output translated Live Google Street View 360° CTA ?> &rarr;
                </a>
            </p>

            <?php if ($tourEmbedUrl): ?>

                <div class="destination-embed">

                    <iframe
                        src="<?php echo destinationEscape($tourEmbedUrl); ?>"
                        title="360-degree virtual tour of <?php echo destinationEscape($site['name']); ?>"
                        loading="lazy"
                        allowfullscreen
                        referrerpolicy="no-referrer-when-downgrade"
                    ></iframe>

                </div>

            <?php else: ?>

                <div class="destination-empty">
                    <?php echo ak360_t('virtual_tour_unavailable'); ?>
                </div>

            <?php endif; ?>

        </section>

        <!-- Google Maps destination location. -->
        <section class="destination-section">

            <h2><?php echo ak360_t('find_destination'); ?></h2>

            <?php if ($mapEmbedUrl): ?>

                <div class="destination-embed">

                    <iframe
                        src="<?php echo destinationEscape($mapEmbedUrl); ?>"
                        title="Map showing the location of <?php echo destinationEscape($site['name']); ?>"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                        allowfullscreen
                    ></iframe>

                </div>

            <?php else: ?>

                <div class="destination-empty">
                    <?php echo ak360_t('map_unavailable'); ?>
                </div>

            <?php endif; ?>

        </section>

    <?php endif; ?>

</div>

<?php
// Load the shared Akwaaba 360 footer.
require_once __DIR__ . '/includes/footer.php';
?>

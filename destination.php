<?php
// =====================================================
// AKWAABA 360
// DESTINATION DETAILS PAGE
// =====================================================

// Load the authentication system and session information.
require_once __DIR__ . '/includes/auth.php';

// Load the shared destination database functions.
require_once __DIR__ . '/includes/site_functions.php';

// =====================================================
// HELPER FUNCTIONS
// =====================================================

// Safely display text retrieved from the database.
function destinationEscape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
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

            // Use the cover photograph if the gallery is empty.
            if (empty($siteImages) && !empty($site['cover_image'])) {
                $siteImages[] = [
                    'image_path' => $site['cover_image'],
                    'alt_text' => $site['name'] . ' cover photograph'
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

/* Booking button container. */
.destination-booking-action {
    margin-top: 22px;
}

/* Booking button appearance. */
.destination-booking-button {
    display: inline-block;
    padding: 13px 25px;
    border-radius: 6px;
    background: #087F5B;
    color: #FFFFFF;
    font-size: 15px;
    font-weight: 600;
    text-decoration: none;
    transition: background 0.2s ease, transform 0.2s ease;
}

/* Booking button hover effect. */
.destination-booking-button:hover {
    background: #073B32;
    color: #FFFFFF;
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

    .destination-booking-button {
        display: block;
        width: 100%;
        text-align: center;
    }
}

/* Respect visitors who prefer reduced motion. */
@media (prefers-reduced-motion: reduce) {

    .destination-gallery img,
    .destination-booking-button {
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
        &larr; Back to Explore Sites
    </a>

    <?php if ($pageError): ?>

        <div class="destination-empty">
            <?php echo destinationEscape($pageError); ?>
        </div>

    <?php elseif (!$site): ?>

        <div class="destination-empty">
            <h2>Destination Not Found</h2>
            <p>
                Sorry, this destination does not exist or is currently unavailable.
            </p>
        </div>

    <?php else: ?>

        <!-- Destination name and location. -->
        <section class="destination-heading">

            <h1>
                <?php echo destinationEscape($site['name']); ?>
            </h1>

            <div class="destination-meta">

                <?php if (!empty($site['category'])): ?>
                    <span>
                        <?php echo destinationEscape($site['category']); ?>
                    </span>
                <?php endif; ?>

                <span>
                    <?php echo destinationEscape($site['region']); ?> Region
                </span>

            </div>

            <!-- =================================================
                 BOOKING BUTTON
                 ================================================= -->

            <div class="destination-booking-action">

                <!--
                    Open the existing booking module.
                    Pass the selected destination ID so the booking
                    module can identify which destination was selected.
                -->
                <a
                    href="/akwaaba/booking/book.php?site_id=<?php echo (int) $site['id']; ?>"
                    class="destination-booking-button"
                >
                    Book This Destination
                </a>

            </div>

        </section>

        <!-- Destination overview. -->
        <section class="destination-section">

            <h2>About This Destination</h2>

            <?php if (!empty($site['description'])): ?>

                <div class="destination-description">
                    <?php echo nl2br(destinationEscape($site['description'])); ?>
                </div>

            <?php else: ?>

                <div class="destination-empty">
                    More information about this destination will be available soon.
                </div>

            <?php endif; ?>

        </section>

        <!-- Destination photograph gallery. -->
        <section class="destination-section">

            <h2>Explore the Destination</h2>

            <?php if (!empty($siteImages)): ?>

                <div class="destination-gallery">

                    <?php foreach ($siteImages as $image): ?>

                        <?php
                        // Convert the database image path into a website URL.
                        $imageUrl = destinationImageUrl($image['image_path']);

                        // Use the database alt text or a fallback description.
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
                    Photographs for this destination are coming soon.
                </div>

            <?php endif; ?>

            <?php if (!empty($site['media_credit'])): ?>
                <p class="destination-description">
                    <small>
                        Media credit:
                        <?php echo destinationEscape($site['media_credit']); ?>
                    </small>
                </p>
            <?php endif; ?>

        </section>

        <!-- Destination videos. -->
        <section class="destination-section">

            <h2>Destination Videos</h2>

            <?php if (!empty($siteVideos)): ?>

                <div class="destination-card-grid">

                    <?php foreach ($siteVideos as $video): ?>

                        <?php
                        // Validate the video embed URL against supported platforms.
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
                                        Platform:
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
                    Videos for this destination are coming soon.
                </div>

            <?php endif; ?>

        </section>

        <!-- Destination admission prices. -->
        <section class="destination-section">

            <h2>Admission Prices</h2>

            <?php if (!empty($sitePrices)): ?>

                <table class="destination-price-table">

                    <thead>
                        <tr>
                            <th>Ticket Category</th>
                            <th>Admission Price</th>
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
                    Admission prices are currently unavailable.
                </div>

            <?php endif; ?>

        </section>

        <!-- Opening hours and accessibility information. -->
        <section class="destination-section">

            <h2>Visitor Information</h2>

            <div class="destination-information">

                <div class="destination-information-card">

                    <h3>Opening Hours</h3>

                    <p>
                        <?php
                        echo !empty($site['opening_hours'])
                            ? nl2br(destinationEscape($site['opening_hours']))
                            : 'Opening hours have not been provided.';
                        ?>
                    </p>

                </div>

                <div class="destination-information-card">

                    <h3>Accessibility</h3>

                    <p>
                        <?php
                        echo !empty($site['accessibility'])
                            ? nl2br(destinationEscape($site['accessibility']))
                            : 'Accessibility information has not been provided.';
                        ?>
                    </p>

                </div>

            </div>

        </section>

        <!-- Destination tour guides. -->
        <section class="destination-section">

            <h2>Available Tour Guides</h2>

            <?php if (!empty($siteGuides)): ?>

                <div class="destination-card-grid">

                    <?php foreach ($siteGuides as $guide): ?>

                        <article class="destination-content-card">

                            <?php if (!empty($guide['photo'])): ?>

                                <img
                                    class="destination-guide-photo"
                                    src="<?php echo destinationEscape(destinationImageUrl($guide['photo'])); ?>"
                                    alt="<?php echo destinationEscape($guide['guide_name']); ?>"
                                    loading="lazy"
                                >

                            <?php endif; ?>

                            <div class="destination-card-content">

                                <h3>
                                    <?php echo destinationEscape($guide['guide_name']); ?>
                                </h3>

                                <p>
                                    Experience:
                                    <?php echo (int) $guide['years_experience']; ?> years
                                </p>

                                <?php if (!empty($guide['bio'])): ?>
                                    <p>
                                        <?php echo destinationEscape($guide['bio']); ?>
                                    </p>
                                <?php endif; ?>

                                <p>
                                    Languages:
                                    <?php
                                    echo !empty($guide['languages_spoken'])
                                        ? destinationEscape($guide['languages_spoken'])
                                        : 'Not specified';
                                    ?>
                                </p>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="destination-empty">
                    No tour guides are currently listed for this destination.
                </div>

            <?php endif; ?>

        </section>

        <!-- 360-degree virtual tour. -->
        <section class="destination-section">

            <h2>360° Virtual Tour</h2>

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
                    A 360° virtual tour for this destination is not available.
                </div>

            <?php endif; ?>

        </section>

        <!-- Google Maps destination location. -->
        <section class="destination-section">

            <h2>Find This Destination</h2>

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
                    The location map is currently unavailable.
                </div>

            <?php endif; ?>

        </section>

    <?php endif; ?>

</div>

<?php

// =====================================================
// LOAD THE SHARED WEBSITE FOOTER
// =====================================================

// The footer closes the main content area and HTML document.
require_once __DIR__ . '/includes/footer.php';

?>
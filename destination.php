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

    if (getenv('VERCEL') && str_starts_with($clean, 'images/')) { // On Vercel CDN, static images/ are served from edge outside the PHP Lambda bundle
        return true; // Trust verified static images/ path served by Vercel CDN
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
$siteReviews = []; // Holds visitor ratings & reviews for this destination
$pageError = null;

// Generate CSRF token for destination guide inquiries and visitor reviews.
if (empty($_SESSION['dest_csrf'])) { // Initialize CSRF token once per session
    $_SESSION['dest_csrf'] = bin2hex(random_bytes(32)); // Store 64-character random hex token
}
$destCsrf = $_SESSION['dest_csrf']; // Read active destination CSRF token

// Read and clear one-time flash feedback messages.
$destFlash = $_SESSION['dest_flash'] ?? ''; // Flash message from guide inquiry or review POST
$destFlashType = $_SESSION['dest_flash_type'] ?? 'success'; // Flash style ('success' or 'error')
unset($_SESSION['dest_flash'], $_SESSION['dest_flash_type']); // Show flash only once

// Helper to extract a YouTube video ID from an embed or watch URL for thumbnail previews.
function destinationYoutubeId(string $url): ?string // Extract 11-character YouTube ID
{
    if (preg_match('/(?:embed\/|v=|youtu\.be\/|shorts\/)([A-Za-z0-9_-]{11})/', $url, $m)) { // Match standard YouTube URL patterns
        return $m[1]; // Return extracted video ID
    }
    return null; // Not a recognized YouTube URL
}

// Handle POST submissions for Contact Tour Guide (Group/Excursion) and Visitor Reviews.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $siteId !== false && $siteId > 0) { // Process form submissions on this destination
    $postedCsrf = (string) ($_POST['csrf_token'] ?? ''); // Read submitted CSRF token
    $postAction = trim((string) ($_POST['dest_action'] ?? '')); // Read action identifier

    if (!hash_equals($destCsrf, $postedCsrf)) { // Reject mismatched CSRF tokens
        $_SESSION['dest_flash'] = 'Your session expired. Please refresh and try again.'; // CSRF error
        $_SESSION['dest_flash_type'] = 'error'; // Mark error
    } elseif ($postAction === 'guide_inquiry') { // Visitor/school contacting a guide for a group or excursion
        $guideIdVal = isset($_POST['guide_id']) && (int) $_POST['guide_id'] > 0 ? (int) $_POST['guide_id'] : null; // Optional specific guide ID
        $senderName = trim((string) ($_POST['sender_name'] ?? ($_SESSION['user_name'] ?? ''))); // Sender full name
        $senderEmail = trim((string) ($_POST['sender_email'] ?? ($_SESSION['user_email'] ?? ''))); // Sender email address
        $senderPhone = trim((string) ($_POST['sender_phone'] ?? '')); // Optional phone/WhatsApp number
        $prefDate = trim((string) ($_POST['preferred_date'] ?? '')); // Preferred visit date
        $groupSize = (int) ($_POST['group_size'] ?? 0); // Expected number of people (supports 1 to 500+)
        $groupType = trim((string) ($_POST['group_type'] ?? 'School Excursion')); // Group category
        $inquiryMsg = trim((string) ($_POST['message'] ?? '')); // Message to the tour guide

        if ($senderName === '' || !filter_var($senderEmail, FILTER_VALIDATE_EMAIL) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $prefDate) || $groupSize < 1 || $groupSize > 1000 || $inquiryMsg === '') { // Validate fields
            $_SESSION['dest_flash'] = 'Please fill in your name, valid email, visit date, group size (1–1000), and message for the guide.'; // Validation error
            $_SESSION['dest_flash_type'] = 'error'; // Mark error
        } else { // Save inquiry to MySQL guide_inquiries
            try { // Execute parameterized INSERT safely
                $inqStmt = $pdo->prepare( // Insert group excursion inquiry
                    "INSERT INTO guide_inquiries (site_id, guide_id, user_id, sender_name, sender_email, sender_phone, preferred_date, group_size, group_type, message, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')"
                );
                $inqStmt->execute([ // Bind sanitized values
                    $siteId, // Target destination ID
                    $guideIdVal, // Chosen tour guide (or null for any site guide)
                    !empty($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null, // Logged-in user ID if present
                    $senderName, // Visitor or school coordinator name
                    $senderEmail, // Contact email
                    $senderPhone !== '' ? $senderPhone : null, // Optional contact phone
                    $prefDate, // Requested tour date
                    $groupSize, // Group size (e.g. 45 students)
                    $groupType, // Group type label
                    $inquiryMsg, // Detailed excursion notes
                ]);
                $_SESSION['dest_flash'] = 'Your message for ' . $groupSize . ' visitors has been sent to the tour guide! They will contact you at ' . $senderEmail . ' to arrange custom group capacity.'; // Confirmation message
                $_SESSION['dest_flash_type'] = 'success'; // Mark success
            } catch (Throwable $e) { // Handle SQL failures cleanly
                error_log('Guide inquiry insert error: ' . $e->getMessage()); // Log privately
                $_SESSION['dest_flash'] = 'Could not send your inquiry right now. Please try again.'; // Friendly error
                $_SESSION['dest_flash_type'] = 'error'; // Mark error
            }
        }
        header('Location: destination.php?id=' . (int) $siteId . '#contact-guide'); // PRG redirect back to guide contact section
        exit; // Stop execution
    } elseif ($postAction === 'site_review') { // Signed-in visitor submitting a destination rating & review
        if (empty($_SESSION['user_id'])) { // Require sign-in to submit reviews
            $_SESSION['dest_flash'] = 'Please log in to leave a review or feedback.'; // Login prompt
            $_SESSION['dest_flash_type'] = 'error'; // Mark error
        } elseif (strtolower((string) ($_SESSION['user_role'] ?? '')) === 'admin') { // Block administrators from posting destination reviews or feedback
            $_SESSION['dest_flash'] = 'Administrators cannot submit destination reviews or feedback.'; // Role restriction notice
            $_SESSION['dest_flash_type'] = 'error'; // Mark error
        } else { // Validate star rating (1–5) while keeping written feedback text optional
            $ratingVal = (int) ($_POST['rating'] ?? 5); // 1 to 5 stars selected by clicking a star
            $reviewText = trim((string) ($_POST['comment'] ?? '')); // Optional visitor feedback text
            if ($ratingVal < 1 || $ratingVal > 5) { // Only require a valid 1–5 star rating
                $_SESSION['dest_flash'] = 'Please click between 1 and 5 stars to rate this destination.'; // Validation error
                $_SESSION['dest_flash_type'] = 'error'; // Mark error
            } else { // Persist review in site_reviews (empty text stored cleanly if omitted)
                try { // Insert new destination review
                    $revStmt = $pdo->prepare("INSERT INTO site_reviews (site_id, user_id, rating, comment) VALUES (?, ?, ?, ?)"); // Parameterized INSERT
                    $revStmt->execute([$siteId, (int) $_SESSION['user_id'], $ratingVal, $reviewText]); // Save rating & optional comment
                    $_SESSION['dest_flash'] = 'Thank you! Your ' . $ratingVal . '-star review has been published.'; // Success message
                    $_SESSION['dest_flash_type'] = 'success'; // Mark success
                } catch (Throwable $e) { // Handle DB errors gracefully
                    error_log('Site review insert error: ' . $e->getMessage()); // Log privately
                    $_SESSION['dest_flash'] = 'Could not save your review right now. Please try again.'; // Friendly error
                    $_SESSION['dest_flash_type'] = 'error'; // Mark error
                }
            }
        }
        header('Location: destination.php?id=' . (int) $siteId . '#visitor-reviews'); // PRG redirect back to reviews section
        exit; // Stop execution
    }
}

// Determine whether the current visitor is a logged-in tourist or administrator.
$isTourist = (
    !empty($_SESSION['user_id']) &&
    ($_SESSION['user_role'] ?? '') === 'tourist'
);
$isAdmin = ( // Check whether the signed-in account is an administrator
    !empty($_SESSION['user_id']) && // User must be authenticated
    strtolower((string) ($_SESSION['user_role'] ?? '')) === 'admin' // Role must equal admin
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

            // Retrieve visitor ratings & reviews for this destination from site_reviews.
            try { // Load destination reviews newest first
                $revListStmt = $pdo->prepare( // Join with users table to display reviewer names
                    "SELECT r.id, r.rating, r.comment, r.created_at, u.name AS reviewer_name
                     FROM site_reviews r
                     INNER JOIN users u ON u.id = r.user_id
                     WHERE r.site_id = ?
                     ORDER BY r.created_at DESC, r.id DESC"
                );
                $revListStmt->execute([$siteId]); // Bind site ID
                $siteReviews = $revListStmt->fetchAll(PDO::FETCH_ASSOC); // Fetch review rows
            } catch (Throwable $revErr) { // Keep empty array cleanly if table absent
                $siteReviews = []; // Default empty reviews
            }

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

// Compute hero banner photograph, starting ticket price, and live average visitor rating.
$heroCoverUrl = '/akwaaba/images/home/cc_hero.jpg'; // Default fallback photographic hero background
if ($site && !empty($site['cover_image']) && destinationLocalFileExists($site['cover_image'])) { // Prefer verified site cover_image
    $heroCoverUrl = destinationImageUrl($site['cover_image']); // Use site's primary cover photo
} elseif (!empty($siteImages[0]['image_path'])) { // Fall back to first verified gallery image
    $heroCoverUrl = destinationImageUrl($siteImages[0]['image_path']); // Use first gallery image
}

$minTicketPrice = null; // Lowest admission rate for quick-fact chip
foreach ($sitePrices as $spRow) { // Find minimum admission price in GHS
    $pVal = (float) ($spRow['price_ghs'] ?? 0); // Cast price to float
    if ($minTicketPrice === null || $pVal < $minTicketPrice) { // Track lowest ticket price
        $minTicketPrice = $pVal; // Save starting rate
    }
}

$reviewCount = count($siteReviews); // Total visitor reviews count
$avgRating = 0.0; // Average star rating (0 when no reviews yet)
if ($reviewCount > 0) { // Calculate live mean rating out of 5
    $ratingSum = 0; // Accumulate star ratings
    foreach ($siteReviews as $rvRow) { // Sum every review rating
        $ratingSum += (int) ($rvRow['rating'] ?? 5); // Add integer rating
    }
    $avgRating = round($ratingSum / $reviewCount, 1); // Round to 1 decimal place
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
    width: 100%; /* Keep detail wrapper strictly bounded to viewport width */
    max-width: 1200px; /* Constrain desktop editorial reading width */
    box-sizing: border-box; /* Include horizontal padding inside the 100% width calculation */
    margin: 0 auto; /* Center container horizontally */
    padding: 35px 20px 70px; /* Balanced breathing room around sections */
    color: #202B27; /* Primary dark ink color */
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

/* =====================================================
   VIBRANT INTERACTIVE DESTINATION SHOWCASE ENHANCEMENTS
   ===================================================== */

/* Cinematic photographic hero banner with Ghana flag animated bottom stripe. */
.dest-hero { position: relative; overflow: hidden; border-radius: 14px; padding: 48px 46px 42px; margin-bottom: 24px; background: linear-gradient(122deg, rgba(18, 16, 12, 0.90) 0%, rgba(20, 51, 36, 0.80) 56%, rgba(181, 72, 42, 0.66) 100%), var(--dest-hero-img) center/cover no-repeat; color: #f4ede1; box-shadow: 0 24px 52px rgba(18, 16, 12, 0.24); } /* Rich full-bleed hero */
.dest-hero::after { content: ''; position: absolute; left: 0; right: 0; bottom: 0; height: 7px; background: linear-gradient(90deg, #CE1126 0%, #FCD116 33%, #006B3F 66%, #CE1126 100%); background-size: 200% 100%; animation: ak360GhanaRibbonSlide 4.5s linear infinite; } /* Animated Ghana flag accent bar */
.dest-hero-badges { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin-bottom: 14px; } /* Category, region & rating badge row */
.dest-hero-pill { display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; border-radius: 999px; font-size: 11px; font-weight: 700; letter-spacing: 0.14em; text-transform: uppercase; background: rgba(18, 16, 12, 0.72); border: 1px solid rgba(252, 209, 22, 0.52); color: #FCD116; backdrop-filter: blur(6px); } /* Gold-bordered dark glass pill */
.dest-hero-pill--rating { background: rgba(252, 209, 22, 0.18); border-color: #FCD116; color: #ffffff; text-decoration: none; cursor: pointer; transition: transform 0.2s ease, background 0.2s ease; } /* Clickable rating badge */
.dest-hero-pill--rating:hover { transform: translateY(-2px); background: rgba(252, 209, 22, 0.30); } /* Rating hover lift */
.dest-hero h1 { margin: 0 0 14px; color: #ffffff; font-family: var(--f-display); font-size: clamp(36px, 5.4vw, 58px); font-weight: 400; line-height: 1.06; text-shadow: 0 4px 20px rgba(0, 0, 0, 0.35); } /* Dramatic destination headline */
.dest-hero-facts { display: grid; grid-template-columns: repeat(auto-fit, minmax(185px, 1fr)); gap: 12px; margin: 22px 0 26px; } /* Hero quick-facts glass strip */
.dest-hero-fact { padding: 13px 16px; border-radius: 8px; background: rgba(255, 255, 255, 0.10); border: 1px solid rgba(255, 255, 255, 0.18); backdrop-filter: blur(8px); } /* Individual glass fact card */
.dest-hero-fact span { display: block; font-size: 10px; font-weight: 700; letter-spacing: 0.16em; text-transform: uppercase; color: #FCD116; margin-bottom: 4px; } /* Fact label */
.dest-hero-fact strong { display: block; font-size: 14px; font-weight: 600; color: #ffffff; line-height: 1.35; } /* Fact value */
.dest-hero .destination-booking-action { margin-top: 8px; } /* Hero CTA spacing */
.dest-hero .destination-booking-button { background: #FCD116; color: #12100c; border: 0; font-weight: 700; box-shadow: 0 10px 24px rgba(0, 0, 0, 0.25); } /* High-contrast gold primary CTA */
.dest-hero .destination-booking-button:hover { background: #ffffff; color: #12100c; transform: translateY(-2px); } /* Primary CTA hover */
.dest-hero .destination-feed-button { background: rgba(255, 255, 255, 0.14); color: #ffffff; border: 1px solid rgba(255, 255, 255, 0.42); backdrop-filter: blur(6px); } /* Glass secondary CTA */
.dest-hero .destination-feed-button:hover { background: #006B3F; border-color: #006B3F; color: #ffffff; transform: translateY(-2px); } /* Secondary hover */
.dest-hero .destination-experience-button { background: #CE1126; color: #ffffff; border: 0; } /* Vivid Ghana red share CTA */
.dest-hero .destination-experience-button:hover { background: #a80d1e; transform: translateY(-2px); } /* Share hover */

/* Sticky horizontal quick-jump navigation pill bar. */
.dest-jump-nav { position: sticky; top: 76px; z-index: 40; display: flex; gap: 8px; overflow-x: auto; padding: 10px 14px; margin: 0 0 32px; border-radius: 10px; background: rgba(251, 248, 242, 0.94); border: 1px solid var(--hairline); box-shadow: 0 10px 28px rgba(18, 16, 12, 0.08); backdrop-filter: blur(10px); -webkit-overflow-scrolling: touch; } /* Sticky section nav bar */
.dest-jump-link { flex: 0 0 auto; padding: 8px 15px; border-radius: 999px; font-size: 12px; font-weight: 700; letter-spacing: 0.06em; color: var(--ink); background: #ffffff; border: 1px solid rgba(27, 24, 19, 0.12); text-decoration: none; transition: all 0.18s ease; } /* Individual jump pill */
.dest-jump-link:hover, .dest-jump-link.is-active { background: #006B3F; border-color: #006B3F; color: #ffffff; transform: translateY(-1px); } /* Active/hover pill */

/* Elevated section card panels replacing flat transparent sections. */
.destination-section { width: 100%; max-width: 100%; min-width: 0; box-sizing: border-box; padding: 30px 32px; margin-bottom: 28px; border-radius: 12px; background: #ffffff; border: 1px solid var(--hairline); box-shadow: 0 12px 30px rgba(18, 16, 12, 0.05); scroll-margin-top: 145px; } /* Crisp white editorial section card bounded to viewport */
.destination-section *, .destination-section *::before, .destination-section *::after { box-sizing: border-box; } /* Prevent padded inputs, textareas, and cards from overflowing mobile viewports */
.destination-section h2 { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin-top: 0; padding-bottom: 14px; border-bottom: 2px solid #f0e7d8; position: relative; overflow-wrap: anywhere; } /* Section heading wrapping cleanly on narrow screens */
.destination-section h2::after { content: ''; position: absolute; left: 0; bottom: -2px; width: 64px; height: 3px; border-radius: 2px; background: linear-gradient(90deg, #CE1126, #FCD116, #006B3F); } /* Ghana tricolor heading rule */

/* Interactive zoomable gallery cards with hover lens pill. */
.dest-gallery-item { position: relative; overflow: hidden; border-radius: 10px; border: 1px solid var(--hairline); background: #12100c; cursor: zoom-in; margin: 0; box-shadow: 0 10px 24px rgba(18, 16, 12, 0.08); transition: transform 0.24s ease, box-shadow 0.24s ease; } /* Clickable gallery tile */
.dest-gallery-item:hover { transform: translateY(-4px); box-shadow: 0 18px 36px rgba(18, 16, 12, 0.18); } /* Gallery hover lift */
.dest-gallery-item img { width: 100%; height: 245px; object-fit: cover; display: block; transition: transform 0.45s ease; } /* Crisp gallery photo */
.dest-gallery-item:hover img { transform: scale(1.06); } /* Smooth zoom on hover */
.dest-gallery-zoom-pill { position: absolute; top: 12px; right: 12px; padding: 6px 12px; border-radius: 999px; background: rgba(18, 16, 12, 0.78); border: 1px solid rgba(252, 209, 22, 0.65); color: #FCD116; font-size: 11px; font-weight: 700; letter-spacing: 0.08em; opacity: 0.92; transition: transform 0.2s ease; } /* Zoom badge */
.dest-gallery-item figcaption { padding: 11px 14px; background: #fbf8f2; color: var(--ink-soft); font-size: 13px; font-weight: 500; } /* Clean caption bar */

/* Full-screen Interactive Lightbox overlay. */
.dest-lightbox { position: fixed; inset: 0; z-index: 9999; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 24px; background: rgba(12, 10, 8, 0.94); backdrop-filter: blur(8px); } /* Fullscreen dark modal */
.dest-lightbox[hidden] { display: none !important; } /* Keep hidden until opened */
.dest-lightbox-img { max-width: min(92vw, 1080px); max-height: 74vh; border-radius: 10px; box-shadow: 0 24px 60px rgba(0, 0, 0, 0.6); object-fit: contain; } /* Centered large photo */
.dest-lightbox-bar { display: flex; align-items: center; justify-content: space-between; gap: 16px; width: min(92vw, 900px); margin-top: 16px; color: #f4ede1; font-size: 14px; } /* Caption & controls strip */
.dest-lightbox-btn { padding: 10px 18px; border-radius: 999px; border: 1px solid rgba(252, 209, 22, 0.55); background: rgba(255, 255, 255, 0.12); color: #ffffff; font-weight: 700; cursor: pointer; } /* Lightbox nav button */
.dest-lightbox-btn:hover { background: #FCD116; color: #12100c; } /* Gold hover */

/* Interactive Ticket Price Cards + Live Trip Cost Calculator. */
.dest-price-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 18px; } /* Ticket cards grid */
.dest-price-card { padding: 20px; border-radius: 10px; background: linear-gradient(180deg, #ffffff 0%, #fbf7ef 100%); border: 1px solid var(--hairline); border-top: 4px solid #006B3F; display: flex; flex-direction: column; gap: 10px; box-shadow: 0 8px 20px rgba(18, 16, 12, 0.05); transition: transform 0.2s ease, border-color 0.2s ease; } /* Individual interactive price card */
.dest-price-card:hover { transform: translateY(-2px); border-top-color: #d9a227; } /* Subtle hover lift */
.dest-price-card-label { font-size: 11px; font-weight: 700; letter-spacing: 0.16em; text-transform: uppercase; color: var(--ink-muted); } /* Ticket category label */
.dest-price-card-amount { font-family: var(--f-display); font-size: 30px; font-weight: 600; color: #006B3F; line-height: 1.1; } /* Bold GHS price */
.dest-stepper { display: inline-flex; align-items: center; gap: 10px; margin-top: auto; padding-top: 6px; } /* Quantity stepper row */
.dest-step-btn { width: 34px; height: 34px; border-radius: 50%; border: 1.5px solid #006B3F; background: #ffffff; color: #006B3F; font-size: 18px; font-weight: 700; cursor: pointer; display: grid; place-items: center; transition: all 0.15s ease; } /* Circular +/- button */
.dest-step-btn:hover { background: #006B3F; color: #ffffff; } /* Hover fill */
.dest-step-val { min-width: 26px; text-align: center; font-size: 16px; font-weight: 700; color: var(--ink); } /* Numeric quantity display */
.dest-calc-bar { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px; padding: 18px 24px; border-radius: 10px; background: linear-gradient(135deg, #12100c 0%, #143324 100%); border-left: 5px solid #FCD116; color: #f4ede1; } /* Live cost total banner */
.dest-calc-total { font-family: var(--f-display); font-size: 32px; color: #FCD116; line-height: 1; } /* Vivid gold estimated GHS total */

/* Vibrant Visitor Info & Guide Language Chips. */
.destination-information-card { border-left: 4px solid #006B3F; background: linear-gradient(180deg, #ffffff 0%, #fbf7ef 100%); box-shadow: 0 8px 20px rgba(18, 16, 12, 0.05); } /* Rich info card */
.dest-lang-chips { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; } /* Spoken language chip row */
.dest-lang-chip { padding: 4px 10px; border-radius: 999px; background: #e5efe9; color: #143324; font-size: 11px; font-weight: 700; } /* Individual language pill */
.dest-guide-exp-pill { display: inline-block; padding: 4px 11px; border-radius: 999px; background: rgba(217, 162, 39, 0.18); color: #7c5607; font-size: 11px; font-weight: 700; margin-bottom: 10px; } /* Guide experience badge */

/* Live Visitor Rating Summary Banner. */
.dest-rating-summary { display: flex; align-items: center; flex-wrap: wrap; gap: 18px; padding: 18px 22px; margin-bottom: 22px; border-radius: 10px; background: linear-gradient(135deg, #fbf7ef 0%, #f4ede1 100%); border: 1px solid rgba(217, 162, 39, 0.42); max-width: 100%; } /* Rating score box */
.dest-rating-score { font-family: var(--f-display); font-size: 42px; font-weight: 700; color: var(--ink); line-height: 1; } /* Large numeric rating */

/* Responsive mobile-safe inquiry & review forms preventing horizontal overflow on phones. */
.dest-inquiry-form { background: var(--surface, #fbf8f2); border: 1px solid var(--hairline); border-radius: 10px; padding: clamp(16px, 4vw, 24px); display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 220px), 1fr)); gap: 16px; width: 100%; max-width: 100%; min-width: 0; } /* Responsive large-group form */
.dest-inquiry-form > div, .dest-review-form > div { min-width: 0; max-width: 100%; } /* Prevent CSS grid items from forcing horizontal overflow */
.dest-field-input { display: block; width: 100%; max-width: 100%; min-width: 0; padding: 11px 12px; border: 1px solid var(--hairline-strong); border-radius: 6px; background: #ffffff; color: var(--ink); font-family: inherit; font-size: 14px; } /* Mobile-safe input, select & textarea */
.dest-reviews-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 240px), 1fr)); gap: 16px; margin-bottom: 24px; width: 100%; max-width: 100%; min-width: 0; } /* Responsive visitor review cards grid */
.dest-review-card { padding: clamp(16px, 4vw, 22px); border-radius: 10px; background: var(--white, #ffffff); border: 1px solid var(--hairline); border-top: 3px solid var(--gold, #d9a227); box-shadow: var(--shadow-calm); min-width: 0; max-width: 100%; overflow-wrap: anywhere; } /* Single review card */
.dest-review-card-head { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 6px 12px; margin-bottom: 10px; } /* Wrapping reviewer name & stars */
.dest-review-form-card { padding: clamp(16px, 4vw, 24px); border-radius: 10px; background: var(--surface, #fbf8f2); border: 1px solid var(--hairline); width: 100%; max-width: 100%; min-width: 0; overflow: hidden; } /* Bounded review form wrapper */
.dest-review-form { display: grid; grid-template-columns: minmax(0, 1fr); gap: 14px; width: 100%; max-width: 100%; min-width: 0; } /* Single-column fluid review form */
.dest-star-picker { display: flex; flex-wrap: wrap; align-items: center; gap: 6px 12px; width: 100%; max-width: 100%; min-width: 0; } /* Wrapping star rating picker container */
.dest-star-row { display: inline-flex; align-items: center; gap: 4px; flex-wrap: nowrap; max-width: 100%; } /* Keeps 5 stars aligned cleanly together */
.review-star-btn { background: transparent; border: 0; padding: 2px 3px; font-size: clamp(28px, 7.5vw, 34px); line-height: 1; cursor: pointer; color: #FCD116; transition: transform 0.15s ease, color 0.15s ease; } /* Responsive touch-friendly star button */
.dest-star-picker-label { font-size: 14px; font-weight: 700; color: var(--forest); max-width: 100%; overflow-wrap: break-word; } /* Wrapping rating label text */
.dest-review-form .btn, .dest-inquiry-form .btn { max-width: 100%; white-space: normal; text-align: center; } /* Ensure submit buttons stay inside card bounds */

@media (max-width: 720px) {
    .dest-hero { padding: 32px 22px 30px; } /* Compact mobile hero */
    .destination-section { padding: 20px 16px; } /* Compact mobile cards */
    .dest-jump-nav { top: 66px; } /* Adjust sticky offset on phones */
    .dest-star-picker-label { flex-basis: 100%; font-size: 13px; } /* Place rating readout on clean line below stars on narrow phones */
    .dest-review-form .btn, .dest-inquiry-form .btn { width: 100%; } /* Full-width touch-friendly submit buttons on phones */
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

        <!-- Cinematic photographic hero banner with live stats & action buttons. -->
        <section class="dest-hero" style="--dest-hero-img: url('<?php echo destinationEscape($heroCoverUrl); ?>');">

            <!-- Category, Region & Live Average Rating badges. -->
            <div class="dest-hero-badges">
                <?php if (!empty($site['category'])): // Translated destination category pill ?>
                    <span class="dest-hero-pill">
                        <?php echo ak360_t_value('category', $site['category']); // Translate category label ?>
                    </span>
                <?php endif; ?>

                <span class="dest-hero-pill">
                    <?php
                    // Output translated destination region name cleanly.
                    $regionText = trim((string) ($site['region'] ?? '')); // Read destination region
                    echo ak360_t_value('region', $regionText); // Translate region name across EN/TW/FR/ES
                    ?>
                </span>

                <?php if ($reviewCount > 0): // Clickable live star rating pill jumping to reviews ?>
                    <a href="#visitor-reviews" class="dest-hero-pill dest-hero-pill--rating">
                        &#9733; <?php echo number_format($avgRating, 1); ?> &middot; <?php echo $reviewCount; ?> <?php echo ak360_t('dest_nav_reviews'); ?>
                    </a>
                <?php endif; ?>
            </div>

            <h1>
                <?php echo destinationEscape($site['name']); // Destination display title ?>
            </h1>

            <!-- Glassmorphic quick-facts summary bar. -->
            <div class="dest-hero-facts">
                <div class="dest-hero-fact">
                    <span><?php echo ak360_t('opening_hours'); // Opening Hours label ?></span>
                    <strong><?php echo destinationEscape($site['opening_hours'] ?: ak360_translate('opening_hours_missing')); // Hours ?></strong>
                </div>
                <?php if ($minTicketPrice !== null): // Starting admission price card ?>
                    <div class="dest-hero-fact">
                        <span><?php echo ak360_t('admission_prices'); // Prices label ?></span>
                        <strong><?php echo ak360_t('from_price_prefix'); ?> GHS <?php echo number_format($minTicketPrice, 2); // Starting price ?></strong>
                    </div>
                <?php endif; ?>
                <div class="dest-hero-fact">
                    <span><?php echo ak360_t('available_guides'); // Guides label ?></span>
                    <strong><?php echo count($siteGuides); ?> <?php echo ak360_t('dest_nav_guides'); // Certified guides count ?></strong>
                </div>
            </div>

            <!-- Primary destination action buttons. -->
            <div class="destination-booking-action">

                <?php if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] === 'tourist'): ?>
                    <!-- Destination booking button (tourists and guests only). -->
                    <a
                        href="/akwaaba/booking/book.php?site_id=<?php echo (int) $site['id']; ?>"
                        class="destination-booking-button"
                    >
                        <?php echo ak360_t('book_this_destination'); ?> &rarr;
                    </a>
                <?php endif; ?>

                <!-- Launch the full Hybrid Interactive 3D & 360° Virtual Tour for this site. -->
                <a
                    href="/akwaaba/virtual_tour.php?site_id=<?php echo (int) $site['id']; ?>"
                    class="destination-feed-button"
                >
                    &#127760; <?php echo ak360_t('vt_launch_btn'); // Output translated Launch 3D Virtual Tour label ?>
                </a>

                <!-- View approved community experiences for this site. -->
                <a
                    href="/akwaaba/feed/feed.php?site_id=<?php echo (int) $site['id']; ?>"
                    class="destination-feed-button"
                >
                    &#127909; <?php echo ak360_t('visitor_experiences'); ?>
                </a>

                <?php if ($isTourist): ?>
                    <a
                        href="/akwaaba/feed/upload.php?site_id=<?php echo (int) $site['id']; ?>"
                        class="destination-experience-button"
                    >
                        + <?php echo ak360_t('share_your_experience'); ?>
                    </a>
                <?php endif; ?>

            </div>

        </section>

        <!-- Interactive sticky quick-jump navigation pills across destination sections. -->
        <nav class="dest-jump-nav" aria-label="Destination sections">
            <a href="#dest-about" class="dest-jump-link is-active"><?php echo ak360_t('dest_nav_about'); // About pill ?></a>
            <a href="#dest-gallery" class="dest-jump-link"><?php echo ak360_t('dest_nav_gallery'); // Gallery pill ?></a>
            <a href="#destination-videos" class="dest-jump-link"><?php echo ak360_t('dest_nav_videos'); // Videos pill ?></a>
            <a href="#dest-pricing" class="dest-jump-link"><?php echo ak360_t('dest_nav_prices'); // Prices & Calculator pill ?></a>
            <a href="#dest-guides" class="dest-jump-link"><?php echo ak360_t('dest_nav_guides'); // Guides pill ?></a>
            <a href="#contact-guide" class="dest-jump-link"><?php echo ak360_t('group_excursion_title'); // Group Excursion pill ?></a>
            <a href="#visitor-reviews" class="dest-jump-link"><?php echo ak360_t('dest_nav_reviews'); // Reviews pill ?> (<?php echo $reviewCount; ?>)</a>
            <a href="#dest-virtual-map" class="dest-jump-link"><?php echo ak360_t('dest_nav_map'); // 360 & Map pill ?></a>
        </nav>

        <!-- Destination overview. -->
        <section class="destination-section" id="dest-about">

            <h2><?php echo ak360_t('about_destination'); ?></h2>

            <?php if (!empty($site['description'])): ?>

                <div class="destination-description">
                    <?php echo nl2br(destinationEscape(ak360_site_desc((int) $site['id'], (string) $site['description']))); // Output localized destination description ?>
                </div>

            <?php else: ?>

                <div class="destination-empty">
                    <?php echo ak360_t('about_coming_soon'); ?>
                </div>

            <?php endif; ?>

        </section>

        <!-- Destination interactive photograph gallery with fullscreen lightbox. -->
        <section class="destination-section" id="dest-gallery">

            <h2><?php echo ak360_t('explore_the_destination'); ?></h2>

            <?php if (!empty($siteImages)): ?>

                <div class="destination-gallery">

                    <?php foreach ($siteImages as $imgIdx => $image): // Render clickable photo cards opening full-screen lightbox ?>

                        <?php
                        $imageUrl = destinationImageUrl($image['image_path']); // Web-accessible photo URL

                        $imageAlt = !empty($image['alt_text']) // Descriptive caption / alt text
                            ? $image['alt_text']
                            : $site['name'] . ' photograph';
                        ?>

                        <figure
                            class="dest-gallery-item"
                            tabindex="0"
                            role="button"
                            data-lightbox-index="<?php echo (int) $imgIdx; ?>"
                            data-lightbox-src="<?php echo destinationEscape($imageUrl); ?>"
                            data-lightbox-caption="<?php echo destinationEscape($imageAlt); ?>"
                        >

                            <img
                                src="<?php echo destinationEscape($imageUrl); ?>"
                                alt="<?php echo destinationEscape($imageAlt); ?>"
                                loading="lazy"
                            >
                            <span class="dest-gallery-zoom-pill" aria-hidden="true">&#128269; <?php echo ak360_t('dest_view_photo'); // Hover zoom badge ?></span>

                            <?php if (!empty($image['alt_text'])): ?>
                                <figcaption>
                                    <?php echo destinationEscape($image['alt_text']); // Photo caption ?>
                                </figcaption>
                            <?php endif; ?>

                        </figure>

                    <?php endforeach; ?>

                </div>

                <!-- Interactive Full-Screen Photo Lightbox Modal. -->
                <div id="dest-lightbox" class="dest-lightbox" hidden role="dialog" aria-modal="true" aria-label="Photo gallery viewer">
                    <img id="dest-lightbox-img" class="dest-lightbox-img" src="" alt="">
                    <div class="dest-lightbox-bar">
                        <button type="button" id="dest-lb-prev" class="dest-lightbox-btn">&larr;</button>
                        <div style="text-align:center;">
                            <div id="dest-lb-caption" style="font-weight:600;"></div>
                            <small id="dest-lb-counter" style="color:#FCD116;"></small>
                        </div>
                        <div style="display:flex; gap:8px;">
                            <button type="button" id="dest-lb-next" class="dest-lightbox-btn">&rarr;</button>
                            <button type="button" id="dest-lb-close" class="dest-lightbox-btn">&#10005;</button>
                        </div>
                    </div>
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

        <!-- Scrollable Interactive Destination YouTube Video Playlist. -->
        <section class="destination-section" id="destination-videos">

            <h2><?php echo ak360_t('destination_videos'); ?></h2>

            <?php
            // Filter valid embeddable videos so the first video plays in the featured stage and all videos appear in the scrollable selector strip.
            $playableVideos = []; // Collect validated video items
            foreach ($siteVideos as $vRow) { // Validate each video embed URL
                $vEmbed = destinationSafeEmbedUrl($vRow['embed_url'], ['youtube.com', 'youtube-nocookie.com', 'tiktok.com']); // Check safe embed host
                if ($vEmbed) { // Keep only verified videos
                    $playableVideos[] = [ // Store structured video metadata
                        'embed' => $vEmbed, // Verified HTTPS iframe URL
                        'title' => (string) ($vRow['title'] ?? ''), // Video title
                        'description' => (string) ($vRow['description'] ?? ''), // Video description
                        'platform' => (string) ($vRow['platform'] ?? 'youtube'), // Video platform
                        'yt_id' => destinationYoutubeId($vEmbed), // Extracted YouTube ID for preview thumbnail
                    ];
                }
            }
            ?>

            <?php if (!empty($playableVideos)): // Render featured player + scrollable video picker strip ?>

                <!-- Featured active YouTube video player stage. -->
                <div style="border-radius: 10px; overflow: hidden; border: 1px solid var(--hairline); background: var(--night); box-shadow: var(--shadow-calm-hover); margin-bottom: 18px;">
                    <div style="position: relative; width: 100%; aspect-ratio: 16 / 9; background: #000;">
                        <iframe
                            id="dest-main-video-frame"
                            src="<?php echo destinationEscape($playableVideos[0]['embed']); ?>"
                            title="<?php echo destinationEscape($playableVideos[0]['title']); ?>"
                            style="position: absolute; inset: 0; width: 100%; height: 100%; border: 0;"
                            loading="lazy"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                            allowfullscreen
                        ></iframe>
                    </div>
                    <div style="padding: 18px 22px; background: var(--surface, #fbf8f2);">
                        <h3 id="dest-main-video-title" style="margin: 0 0 6px; font-family: var(--f-display); font-size: 24px; color: var(--ink);">
                            <?php echo destinationEscape($playableVideos[0]['title']); // Active video heading ?>
                        </h3>
                        <p id="dest-main-video-desc" style="margin: 0; color: var(--ink-soft); font-size: 14px;">
                            <?php echo destinationEscape($playableVideos[0]['description']); // Active video summary ?>
                        </p>
                    </div>
                </div>

                <!-- Scrollable horizontal YouTube playlist selector so visitors can scroll and pick any video. -->
                <p style="margin: 0 0 10px; font-size: 12px; font-weight: 600; letter-spacing: 0.14em; text-transform: uppercase; color: var(--forest);">
                    <?php echo ak360_t('scroll_select_video_hint'); // Translated scroll & select hint ?> (<?php echo count($playableVideos); ?>)
                </p>
                <div class="dest-video-scroller" style="display: flex; gap: 14px; overflow-x: auto; padding: 4px 2px 14px; scroll-snap-type: x mandatory; -webkit-overflow-scrolling: touch;">
                    <?php foreach ($playableVideos as $vIdx => $vItem): // Render one scrollable selector card per video ?>
                        <button
                            type="button"
                            class="dest-video-pick <?php echo $vIdx === 0 ? 'is-active' : ''; ?>"
                            data-embed="<?php echo destinationEscape($vItem['embed']); ?>"
                            data-title="<?php echo destinationEscape($vItem['title']); ?>"
                            data-desc="<?php echo destinationEscape($vItem['description']); ?>"
                            style="flex: 0 0 265px; scroll-snap-align: start; display: flex; flex-direction: column; overflow: hidden; padding: 0; border-radius: 8px; border: 2px solid <?php echo $vIdx === 0 ? 'var(--gold, #d9a227)' : 'var(--hairline, rgba(27,24,19,0.14))'; ?>; background: var(--white, #ffffff); text-align: left; cursor: pointer; transition: transform 0.2s ease, border-color 0.2s ease;"
                        >
                            <!-- Real YouTube video preview thumbnail with play indicator. -->
                            <span style="position: relative; width: 100%; height: 142px; background: #14120e; display: block; overflow: hidden;">
                                <?php if (!empty($vItem['yt_id'])): // Show crisp YouTube HQ thumbnail ?>
                                    <img
                                        src="https://img.youtube.com/vi/<?php echo destinationEscape($vItem['yt_id']); ?>/hqdefault.jpg"
                                        alt="<?php echo destinationEscape($vItem['title']); ?>"
                                        style="width: 100%; height: 100%; object-fit: cover; display: block;"
                                        loading="lazy"
                                    >
                                <?php endif; ?>
                                <span style="position: absolute; inset: 0; display: grid; place-items: center; background: rgba(18, 16, 12, 0.28); color: #FCD116; font-size: 32px;">&#9654;</span>
                            </span>
                            <span style="padding: 12px 14px; display: block;">
                                <span style="display: block; font-size: 10px; font-weight: 700; letter-spacing: 0.16em; text-transform: uppercase; color: var(--forest); margin-bottom: 4px;">
                                    <?php echo destinationEscape(ucfirst($vItem['platform'])); ?> &middot; 0<?php echo (int) ($vIdx + 1); ?>
                                </span>
                                <strong style="display: block; font-family: var(--f-display); font-size: 18px; color: var(--ink); line-height: 1.25;">
                                    <?php echo destinationEscape($vItem['title']); // Playlist item title ?>
                                </strong>
                            </span>
                        </button>
                    <?php endforeach; ?>
                </div>

                <!-- Interactive playlist switcher script. -->
                <script>
                (function () { // Wire scrollable video selector cards to the featured player
                    const mainFrame = document.getElementById('dest-main-video-frame'); // Featured iframe player
                    const mainTitle = document.getElementById('dest-main-video-title'); // Featured title element
                    const mainDesc = document.getElementById('dest-main-video-desc'); // Featured description element
                    const picks = Array.from(document.querySelectorAll('.dest-video-pick')); // All scrollable playlist buttons
                    picks.forEach(function (btn) { // Bind click handler per video card
                        btn.addEventListener('click', function () { // Switch active video on click
                            if (mainFrame) mainFrame.src = btn.dataset.embed + '?autoplay=1'; // Load & autoplay chosen video
                            if (mainTitle) mainTitle.textContent = btn.dataset.title || ''; // Update active title
                            if (mainDesc) mainDesc.textContent = btn.dataset.desc || ''; // Update active description
                            picks.forEach(function (other) { // Update gold border highlight
                                const active = other === btn; // Check selected card
                                other.classList.toggle('is-active', active); // Toggle active class
                                other.style.borderColor = active ? '#d9a227' : 'rgba(27,24,19,0.14)'; // Highlight gold border
                            });
                        });
                    });
                })();
                </script>

            <?php else: ?>

                <div class="destination-empty">
                    <?php echo ak360_t('videos_coming_soon'); ?>
                </div>

            <?php endif; ?>

        </section>

        <!-- Interactive Destination Admission Prices & Live Trip Cost Estimator. -->
        <section class="destination-section" id="dest-pricing">

            <h2><?php echo ak360_t('admission_prices'); ?></h2>

            <?php if (!empty($sitePrices)): // Render interactive ticket cards with live +/- cost calculator ?>

                <p style="margin: 0 0 18px; color: var(--ink-soft); font-size: 14px;">
                    <?php echo ak360_t('dest_calc_hint'); // Translated interactive calculator hint ?>
                </p>

                <div class="dest-price-grid" id="dest-price-calc">
                    <?php foreach ($sitePrices as $pIdx => $price): // One vibrant interactive card per ticket category ?>
                        <?php $unitGhs = (float) $price['price_ghs']; // Unit ticket price in GHS ?>
                        <div class="dest-price-card" data-unit-price="<?php echo number_format($unitGhs, 2, '.', ''); ?>">
                            <span class="dest-price-card-label">
                                <?php echo ak360_t_value('ticket', $price['ticket_type']); // Translated ticket category (Adult, Foreigner, Student, Child) ?>
                            </span>
                            <strong class="dest-price-card-amount">
                                GHS <?php echo number_format($unitGhs, 2); // Formatted ticket price ?>
                            </strong>
                            <div class="dest-stepper">
                                <button type="button" class="dest-step-btn dest-step-minus" aria-label="Decrease">&minus;</button>
                                <span class="dest-step-val"><?php echo $pIdx === 0 ? '1' : '0'; // Pre-select 1 visitor on first card ?></span>
                                <button type="button" class="dest-step-btn dest-step-plus" aria-label="Increase">+</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Live Calculated Trip Total Banner. -->
                <div class="dest-calc-bar">
                    <div>
                        <span style="display:block; font-size:11px; font-weight:700; letter-spacing:0.16em; text-transform:uppercase; color:#e4d9c7; margin-bottom:4px;">
                            <?php echo ak360_t('dest_estimated_total'); // Estimated Total label ?> (<span id="dest-calc-people">1</span> <?php echo ak360_t('label_people'); ?>)
                        </span>
                        <strong class="dest-calc-total" id="dest-calc-total">
                            GHS <?php echo number_format((float) ($sitePrices[0]['price_ghs'] ?? 0), 2); // Initial total ?>
                        </strong>
                    </div>
                    <?php if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] === 'tourist'): // Quick Book Tour CTA for guests/tourists ?>
                        <a href="/akwaaba/booking/book.php?site_id=<?php echo (int) $site['id']; ?>" class="btn btn-secondary">
                            <?php echo ak360_t('book_this_destination'); ?> &rarr;
                        </a>
                    <?php endif; ?>
                </div>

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
        <section class="destination-section" id="dest-guides">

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

                                <span class="dest-guide-exp-pill">
                                    &#127894; <?php echo ak360_t('experience_years'); ?>: <?php echo (int) $guide['years_experience']; ?> <?php echo ak360_t('years_label'); // Experience badge ?>
                                </span>

                                <?php if (!empty($guide['bio'])): ?>
                                    <p>
                                        <?php echo destinationEscape($guide['bio']); ?>
                                    </p>
                                <?php endif; ?>

                                <div class="dest-lang-chips" aria-label="<?php echo ak360_t('languages_spoken_label'); ?>">
                                    <?php
                                    // Render each spoken language as a crisp translated green chip.
                                    $spokenList = array_filter(array_map('trim', explode(',', (string) ($guide['languages_spoken'] ?? '')))); // Split comma-separated languages
                                    if (!empty($spokenList)) { // Output individual language tags
                                        foreach ($spokenList as $spLang) { // Translate each language chip
                                            echo '<span class="dest-lang-chip">' . ak360_t_value('lang', $spLang) . '</span>'; // Translated language pill
                                        }
                                    } else { // Fallback when guide has no languages listed
                                        echo '<span class="dest-lang-chip">' . ak360_t('not_specified') . '</span>'; // Translated fallback
                                    }
                                    ?>
                                </div>

                                <!-- Quick button pre-selecting this guide in the Advance Group/Excursion Contact Form below. -->
                                <p style="margin-top: 14px;">
                                    <a
                                        href="#contact-guide"
                                        class="btn btn-outline"
                                        onclick="var sel = document.getElementById('inquiry-guide-id'); if (sel) sel.value = '<?php echo (int) ($guide['guide_id'] ?? 0); ?>';"
                                    >
                                        <?php echo ak360_t('contact_guide_btn'); // Contact Tour Guide button ?>
                                    </a>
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

        <!-- Advance Contact Tour Guide / Large Group & School Excursion Inquiry Form (supports >15 visitors). -->
        <section class="destination-section" id="contact-guide">
            <h2><?php echo ak360_t('group_excursion_title'); // Large group / school excursion heading ?></h2>
            <p style="margin: 0 0 18px; color: var(--ink-soft); max-width: 70ch;">
                <?php echo ak360_t('group_excursion_desc'); // Explain advance contact for groups larger than 15 ?>
            </p>

            <?php if ($destFlash !== ''): // Show flash confirmation after sending guide inquiry or review ?>
                <div style="padding: 14px 18px; border-radius: 6px; margin-bottom: 18px; border-left: 4px solid <?php echo $destFlashType === 'success' ? '#006B3F' : '#CE1126'; ?>; background: <?php echo $destFlashType === 'success' ? '#e5efe9' : '#fbeae6'; ?>; color: <?php echo $destFlashType === 'success' ? '#143324' : '#8b1e10'; ?>; font-weight: 500;">
                    <?php echo destinationEscape($destFlash); // Output escaped flash feedback ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="destination.php?id=<?php echo (int) $site['id']; ?>#contact-guide" class="dest-inquiry-form">
                <input type="hidden" name="csrf_token" value="<?php echo destinationEscape($destCsrf); ?>">
                <input type="hidden" name="dest_action" value="guide_inquiry">

                <!-- Choose specific tour guide or any available site guide. -->
                <div>
                    <label for="inquiry-guide-id" style="display:block; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.14em; margin-bottom:6px;"><?php echo ak360_t('label_guide'); ?></label>
                    <select id="inquiry-guide-id" name="guide_id" class="dest-field-input">
                        <option value="0"><?php echo ak360_t('any_certified_guide'); // Translated default option ?> <?php echo destinationEscape($site['name']); ?></option>
                        <?php foreach ($siteGuides as $gOpt): // List all certified guides at this destination ?>
                            <option value="<?php echo (int) ($gOpt['guide_id'] ?? 0); ?>"><?php echo destinationEscape($gOpt['guide_name']); ?> (<?php echo (int) $gOpt['years_experience']; ?> <?php echo ak360_t('years_label'); // Translated years label ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Sender full name. -->
                <div>
                    <label for="inquiry-name" style="display:block; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.14em; margin-bottom:6px;"><?php echo ak360_t('full_name'); ?></label>
                    <input type="text" id="inquiry-name" name="sender_name" required value="<?php echo destinationEscape($_SESSION['user_name'] ?? ''); ?>" placeholder="e.g. Dr. Kwame Mensah / Achimota School" class="dest-field-input">
                </div>

                <!-- Sender contact email. -->
                <div>
                    <label for="inquiry-email" style="display:block; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.14em; margin-bottom:6px;"><?php echo ak360_t('email_address'); ?></label>
                    <input type="email" id="inquiry-email" name="sender_email" required value="<?php echo destinationEscape($_SESSION['user_email'] ?? ''); ?>" placeholder="coordinator@school.edu.gh" class="dest-field-input">
                </div>

                <!-- Optional phone / WhatsApp contact. -->
                <div>
                    <label for="inquiry-phone" style="display:block; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.14em; margin-bottom:6px;"><?php echo ak360_t('phone_whatsapp_label'); // Translated Phone / WhatsApp label ?></label>
                    <input type="tel" id="inquiry-phone" name="sender_phone" placeholder="+233 24 000 0000" class="dest-field-input">
                </div>

                <!-- Preferred excursion date. -->
                <div>
                    <label for="inquiry-date" style="display:block; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.14em; margin-bottom:6px;"><?php echo ak360_t('label_date'); ?></label>
                    <input type="date" id="inquiry-date" name="preferred_date" required min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" class="dest-field-input">
                </div>

                <!-- Expected group size (supports large school excursions 16–500+). -->
                <div>
                    <label for="inquiry-size" style="display:block; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.14em; margin-bottom:6px;"><?php echo ak360_t('label_people'); ?> (1–1000)</label>
                    <input type="number" id="inquiry-size" name="group_size" required min="1" max="1000" value="30" class="dest-field-input">
                </div>

                <!-- Group type dropdown. -->
                <div>
                    <label for="inquiry-type" style="display:block; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.14em; margin-bottom:6px;"><?php echo ak360_t('group_type_label'); // Translated Group Type label ?></label>
                    <select id="inquiry-type" name="group_type" class="dest-field-input">
                        <option value="School Excursion"><?php echo ak360_t('group_opt_school'); // Translated School Excursion option ?></option>
                        <option value="Corporate Retreat"><?php echo ak360_t('group_opt_corporate'); // Translated Corporate option ?></option>
                        <option value="Family & Friends"><?php echo ak360_t('group_opt_family'); // Translated Family option ?></option>
                        <option value="Church / Community"><?php echo ak360_t('group_opt_community'); // Translated Community option ?></option>
                        <option value="Private Custom Tour"><?php echo ak360_t('group_opt_private'); // Translated Private Tour option ?></option>
                    </select>
                </div>

                <!-- Detailed excursion message. -->
                <div style="grid-column: 1 / -1;">
                    <label for="inquiry-msg" style="display:block; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.14em; margin-bottom:6px;"><?php echo ak360_t('message_to_guide_label'); // Translated guide message label ?></label>
                    <textarea id="inquiry-msg" name="message" required rows="3" placeholder="<?php echo ak360_t('message_to_guide_placeholder'); // Translated message placeholder ?>" class="dest-field-input"></textarea>
                </div>

                <div style="grid-column: 1 / -1;">
                    <button type="submit" class="btn btn-primary"><?php echo ak360_t('send_inquiry_btn'); // Submit guide message ?></button>
                </div>
            </form>
        </section>

        <!-- Visitor Reviews & Feedback section allowing visitors to read and submit ratings/reviews. -->
        <section class="destination-section" id="visitor-reviews">
            <h2><?php echo ak360_t('reviews_heading'); // Visitor Reviews & Feedback heading ?> (<?php echo $reviewCount; ?>)</h2>

            <?php if ($reviewCount > 0): // Render vibrant live average rating summary bar ?>
                <div class="dest-rating-summary">
                    <span class="dest-rating-score"><?php echo number_format($avgRating, 1); // Live mean score ?></span>
                    <div>
                        <div style="color:#d9a227; font-size:22px; letter-spacing:2px; line-height:1;">
                            <?php $roundedStars = (int) round($avgRating); echo str_repeat('&#9733;', $roundedStars) . str_repeat('&#9734;', 5 - $roundedStars); // Average star glyphs ?>
                        </div>
                        <small style="color:var(--ink-soft); font-weight:600; font-size:13px;">
                            <?php echo ak360_t('dest_avg_rating'); // Visitor Rating label ?> &middot; <?php echo $reviewCount; ?> <?php echo ak360_t('dest_nav_reviews'); ?>
                        </small>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($siteReviews)): // Display existing visitor reviews ?>
                <div class="dest-reviews-grid">
                    <?php foreach ($siteReviews as $rev): // Render one card per visitor review ?>
                        <article class="dest-review-card">
                            <div class="dest-review-card-head">
                                <strong style="font-family: var(--f-display); font-size: 20px; color: var(--ink);"><?php echo destinationEscape($rev['reviewer_name']); ?></strong>
                                <span style="color: #d9a227; font-size: 16px; letter-spacing: 2px;" aria-label="<?php echo (int) $rev['rating']; ?> out of 5 stars">
                                    <?php echo str_repeat('&#9733;', (int) $rev['rating']) . str_repeat('&#9734;', 5 - (int) $rev['rating']); // Star rating display ?>
                                </span>
                            </div>
                            <?php if (trim((string) $rev['comment']) !== ''): // Only render comment paragraph when text was provided ?>
                                <p style="margin: 0 0 10px; color: var(--ink-soft); font-size: 14px; line-height: 1.65;">
                                    <?php echo nl2br(destinationEscape($rev['comment'])); // Escaped review body ?>
                                </p>
                            <?php endif; ?>
                            <small style="color: var(--ink-muted); font-size: 11px;">
                                <?php echo date('j M Y', strtotime($rev['created_at'])); // Review date ?>
                            </small>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Review & Feedback submission form (hidden for administrators). -->
            <div class="dest-review-form-card">
                <h3 style="margin: 0 0 12px; font-family: var(--f-display); font-size: 24px; color: var(--ink);"><?php echo ak360_t('write_review_title'); // Leave a Review heading ?></h3>
                <?php if ($isAdmin): // Block administrators from leaving reviews or feedback ?>
                    <p style="margin: 0; color: var(--ink-soft); font-size: 14px;">
                        <?php echo ak360_t('admin_cannot_review'); // Output translated read-only notice for admin accounts ?>
                    </p>
                <?php elseif (!empty($_SESSION['user_id'])): // Allow logged-in non-admin visitors to post reviews ?>
                    <form method="POST" action="destination.php?id=<?php echo (int) $site['id']; ?>#visitor-reviews" class="dest-review-form">
                        <input type="hidden" name="csrf_token" value="<?php echo destinationEscape($destCsrf); ?>">
                        <input type="hidden" name="dest_action" value="site_review">
                        <!-- Interactive Clickable 1–5 Star Rating Picker (wraps cleanly on narrow phone screens). -->
                        <div>
                            <label style="display:block; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.14em; margin-bottom:8px;"><?php echo ak360_t('click_star_to_rate'); // Translated star picker prompt ?></label>
                            <input type="hidden" id="review-rating-input" name="rating" value="5">
                            <div id="star-picker" class="dest-star-picker" role="radiogroup" aria-label="<?php echo ak360_t('click_star_to_rate'); ?>">
                                <div class="dest-star-row">
                                    <?php for ($s = 1; $s <= 5; $s++): // Render 5 clickable gold stars ?>
                                        <button
                                            type="button"
                                            class="review-star-btn"
                                            data-value="<?php echo $s; ?>"
                                            aria-label="<?php echo $s; ?> / 5"
                                            aria-checked="<?php echo $s === 5 ? 'true' : 'false'; ?>"
                                        >&#9733;</button>
                                    <?php endfor; ?>
                                </div>
                                <span id="star-picker-label" class="dest-star-picker-label"><?php echo ak360_t('star_label_5'); // Translated 5-star readout ?></span>
                            </div>
                        </div>
                        <div>
                            <label for="review-comment" style="display:block; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.14em; margin-bottom:6px;"><?php echo ak360_t('your_review_optional_label'); // Translated review textarea label ?></label>
                            <textarea id="review-comment" name="comment" rows="3" maxlength="800" placeholder="<?php echo ak360_t('your_review_placeholder'); // Translated placeholder prefix ?> <?php echo destinationEscape($site['name']); ?>..." class="dest-field-input"></textarea>
                        </div>
                        <div>
                            <button type="submit" class="btn btn-primary"><?php echo ak360_t('submit_review_btn'); // Submit Review CTA ?></button>
                        </div>
                    </form>
                    <!-- Interactive star hover & click logic updating rating automatically. -->
                    <script>
                    (function () { // Wire clickable 1-5 stars to hidden rating input
                        const starBtns = Array.from(document.querySelectorAll('.review-star-btn')); // All 5 star buttons
                        const ratingInput = document.getElementById('review-rating-input'); // Hidden numeric rating field
                        const labelEl = document.getElementById('star-picker-label'); // Live text readout
                        const labels = { // Localized 1-5 star labels in active language
                            1: <?php echo json_encode(ak360_translate('star_label_1')); ?>, // 1-star localized label
                            2: <?php echo json_encode(ak360_translate('star_label_2')); ?>, // 2-star localized label
                            3: <?php echo json_encode(ak360_translate('star_label_3')); ?>, // 3-star localized label
                            4: <?php echo json_encode(ak360_translate('star_label_4')); ?>, // 4-star localized label
                            5: <?php echo json_encode(ak360_translate('star_label_5')); ?> // 5-star localized label
                        };
                        let currentRating = 5; // Default 5 stars until user clicks

                        function paintStars(val) { // Color stars 1..val in Ghanaian gold and remaining in light grey
                            starBtns.forEach(function (btn) { // Update every star button
                                const v = parseInt(btn.dataset.value, 10); // Star numeric value
                                const active = v <= val; // True if star is lit
                                btn.style.color = active ? '#d9a227' : '#d2cabd'; // Lit gold vs muted grey
                                btn.style.transform = v === val ? 'scale(1.14)' : 'scale(1)'; // Subtle pop on active star
                            });
                            if (labelEl) labelEl.textContent = labels[val] || (val + ' / 5'); // Update rating label
                        }

                        starBtns.forEach(function (btn) { // Bind hover preview and click selection
                            btn.addEventListener('mouseenter', function () { paintStars(parseInt(btn.dataset.value, 10)); }); // Preview hovered rating
                            btn.addEventListener('click', function () { // Lock in clicked star rating immediately
                                currentRating = parseInt(btn.dataset.value, 10); // Save chosen rating
                                if (ratingInput) ratingInput.value = String(currentRating); // Update hidden form input
                                starBtns.forEach(function (b) { b.setAttribute('aria-checked', b === btn ? 'true' : 'false'); }); // Sync ARIA
                                paintStars(currentRating); // Highlight selected stars
                            });
                        });

                        const picker = document.getElementById('star-picker'); // Restore locked rating when pointer leaves
                        if (picker) picker.addEventListener('mouseleave', function () { paintStars(currentRating); }); // Reset preview
                        paintStars(currentRating); // Initial paint
                    })();
                    </script>
                <?php else: // Prompt guests to log in first ?>
                    <p style="margin: 0 0 12px; color: var(--ink-soft);"><?php echo ak360_t('login_to_review_prompt'); // Translated login prompt prefix ?> <?php echo destinationEscape($site['name']); ?>.</p>
                    <a href="/akwaaba/auth/login.php?redirect=<?php echo rawurlencode('destination.php?id=' . (int) $site['id']); ?>" class="btn btn-primary"><?php echo ak360_t('login'); ?></a>
                <?php endif; ?>
            </div>
        </section>

        <!-- 360-degree & Interactive 3D virtual tour. -->
        <section class="destination-section" id="dest-virtual-map">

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

<!-- Interactive Photo Lightbox, Live Trip Cost Calculator, and Active Sticky Jump-Nav Logic. -->
<script>
(function () { // Wire interactive destination page widgets cleanly
    // 1. Interactive Full-Screen Photo Gallery Lightbox.
    const galleryItems = Array.from(document.querySelectorAll('.dest-gallery-item')); // All clickable photo tiles
    const lb = document.getElementById('dest-lightbox'); // Lightbox modal overlay
    const lbImg = document.getElementById('dest-lightbox-img'); // Lightbox image element
    const lbCap = document.getElementById('dest-lb-caption'); // Lightbox caption text
    const lbCnt = document.getElementById('dest-lb-counter'); // Lightbox counter text
    const lbPrev = document.getElementById('dest-lb-prev'); // Previous photo button
    const lbNext = document.getElementById('dest-lb-next'); // Next photo button
    const lbClose = document.getElementById('dest-lb-close'); // Close modal button
    let lbIndex = 0; // Active photo index

    function openLightbox(idx) { // Display chosen gallery photo in fullscreen modal
        if (!lb || !galleryItems.length) return; // Guard empty gallery
        lbIndex = (idx + galleryItems.length) % galleryItems.length; // Wrap index cleanly
        const item = galleryItems[lbIndex]; // Active tile
        if (lbImg) { lbImg.src = item.dataset.lightboxSrc || ''; lbImg.alt = item.dataset.lightboxCaption || ''; } // Set image
        if (lbCap) lbCap.textContent = item.dataset.lightboxCaption || ''; // Set caption
        if (lbCnt) lbCnt.textContent = (lbIndex + 1) + ' / ' + galleryItems.length; // Update counter
        lb.hidden = false; // Show modal
        document.body.style.overflow = 'hidden'; // Lock background scroll while lightbox is open
    }

    function closeLightbox() { // Hide lightbox and restore scrolling
        if (!lb) return; // Guard missing modal
        lb.hidden = true; // Hide overlay
        document.body.style.overflow = ''; // Restore scroll
    }

    galleryItems.forEach(function (tile, i) { // Open lightbox on click or Enter/Space
        tile.addEventListener('click', function () { openLightbox(i); }); // Mouse/tap open
        tile.addEventListener('keydown', function (e) { // Keyboard accessibility
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); openLightbox(i); } // Open via keyboard
        });
    });

    if (lbPrev) lbPrev.addEventListener('click', function () { openLightbox(lbIndex - 1); }); // Previous photo
    if (lbNext) lbNext.addEventListener('click', function () { openLightbox(lbIndex + 1); }); // Next photo
    if (lbClose) lbClose.addEventListener('click', closeLightbox); // Close button
    if (lb) lb.addEventListener('click', function (e) { if (e.target === lb) closeLightbox(); }); // Backdrop click close
    document.addEventListener('keydown', function (e) { // Keyboard navigation inside lightbox
        if (!lb || lb.hidden) return; // Only handle when open
        if (e.key === 'Escape') closeLightbox(); // Escape closes
        if (e.key === 'ArrowLeft') openLightbox(lbIndex - 1); // Left arrow previous
        if (e.key === 'ArrowRight') openLightbox(lbIndex + 1); // Right arrow next
    });

    // 2. Live Interactive Admission Ticket Cost Calculator.
    const priceCards = Array.from(document.querySelectorAll('.dest-price-card')); // All ticket cards
    const totalEl = document.getElementById('dest-calc-total'); // Estimated GHS total readout
    const peopleEl = document.getElementById('dest-calc-people'); // Total people readout

    function recalcTripCost() { // Compute total visitors and total GHS cost immediately
        let totalCost = 0; // Running GHS total
        let totalPeople = 0; // Running visitor count
        priceCards.forEach(function (card) { // Sum every ticket category card
            const unit = parseFloat(card.dataset.unitPrice || '0'); // Unit price
            const valEl = card.querySelector('.dest-step-val'); // Quantity element
            const qty = Math.max(0, parseInt(valEl ? valEl.textContent : '0', 10) || 0); // Current quantity
            totalCost += unit * qty; // Add category subtotal
            totalPeople += qty; // Add people count
        });
        if (totalEl) totalEl.textContent = 'GHS ' + totalCost.toFixed(2); // Render formatted GHS total
        if (peopleEl) peopleEl.textContent = String(totalPeople); // Render total headcount
    }

    priceCards.forEach(function (card) { // Wire +/- stepper buttons on each ticket card
        const minus = card.querySelector('.dest-step-minus'); // Decrement button
        const plus = card.querySelector('.dest-step-plus'); // Increment button
        const valEl = card.querySelector('.dest-step-val'); // Quantity text
        if (minus && valEl) { // Handle decrement tap
            minus.addEventListener('click', function () { // Subtract 1 down to 0
                const cur = Math.max(0, (parseInt(valEl.textContent, 10) || 0) - 1); // Clamp at 0
                valEl.textContent = String(cur); // Update display
                recalcTripCost(); // Recompute total
            });
        }
        if (plus && valEl) { // Handle increment tap
            plus.addEventListener('click', function () { // Add 1 up to 50
                const cur = Math.min(50, (parseInt(valEl.textContent, 10) || 0) + 1); // Cap at 50 per card
                valEl.textContent = String(cur); // Update display
                recalcTripCost(); // Recompute total
            });
        }
    });

    // 3. Highlight Active Pill in Sticky Jump-Nav Bar on Click & Scroll.
    const jumpLinks = Array.from(document.querySelectorAll('.dest-jump-link')); // All jump pills
    jumpLinks.forEach(function (link) { // Highlight clicked section pill immediately
        link.addEventListener('click', function () { // Sync active class on tap
            jumpLinks.forEach(function (l) { l.classList.toggle('is-active', l === link); }); // Set active pill
        });
    });
})();
</script>

<?php
// Load the shared Akwaaba 360 footer.
require_once __DIR__ . '/includes/footer.php';
?>

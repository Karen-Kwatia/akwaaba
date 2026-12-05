<?php
// =====================================================
// AKWAABA 360
// EXPLORE SITES PAGE
// =====================================================

// Load the authentication system and database connection.
require_once __DIR__ . '/includes/auth.php';

// Load the functions used to retrieve destination information.
require_once __DIR__ . '/includes/site_functions.php';

// =====================================================
// FILTER PARAMETERS
// =====================================================

// Read optional region and category filter selections from the query string.
$selectedRegion = trim((string) ($_GET['region'] ?? '')); // Read selected region filter from ?region=
$selectedCategory = trim((string) ($_GET['category'] ?? '')); // Read selected category filter from ?category=

// Initialise lookup lists and matching destination records.
$regions = []; // Holds distinct active regions for the filter dropdown
$categories = []; // Holds distinct active categories for the filter dropdown
$sites = []; // Holds the resulting active destination records to render

try { // Query filter options and matching active sites safely
    // Load distinct regions and categories available among active sites.
    $regions = getSiteRegions(); // Retrieve sorted list of unique active regions
    $categories = getSiteCategories(); // Retrieve sorted list of unique active categories

    // Ignore any region or category value that does not match an active option.
    if ($selectedRegion !== '' && !in_array($selectedRegion, $regions, true)) { // Validate region against allowed DB values
        $selectedRegion = ''; // Reset invalid region selection to "All Regions"
    }
    if ($selectedCategory !== '' && !in_array($selectedCategory, $categories, true)) { // Validate category against allowed DB values
        $selectedCategory = ''; // Reset invalid category selection to "All Categories"
    }

    // Fetch active destinations matching the validated filters.
    $sites = getActiveSites($selectedRegion ?: null, $selectedCategory ?: null); // Query active sites filtered by optional region and category
} catch (PDOException $exception) { // Catch any database query error gracefully
    // Log database errors and display an empty state rather than crashing.
    error_log('Explore Sites database error: ' . $exception->getMessage()); // Record SQL failure details in the server log
    $sites = []; // Fall back to an empty destination list
}

// =====================================================
// DESTINATION COVER IMAGE RESOLUTION
// =====================================================

// Preferred local cover photographs mapped by destination ID.
$destinationImages = [ // Explicit high-resolution cover image map keyed by site ID
    1 => 'images/destinations/cape-coast-castle/aerial-view.jpg.jpeg', // Cover photo for Cape Coast Castle (ID 1)
    2 => 'images/destinations/kakum-national-park/canopy-walk-1.jpg.jpeg', // Cover photo for Kakum National Park (ID 2)
    3 => 'images/destinations/mole-national-park/mole-park-entrance.jpg.jpeg' // Cover photo for Mole National Park (ID 3)
];

// Safely HTML-escape destination text before rendering.
if (!function_exists('escapeSiteOutput')) { // Define helper only if not already declared
    function escapeSiteOutput($value): string // Convert any value to an HTML-safe UTF-8 string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); // Escape special HTML characters including quotes
    }
}

/**
 * Resolve the best available local cover image path for a destination card.
 */
function resolveSiteCoverImage(array $site, array $destinationImages): ?string // Find an existing local image file for a destination
{
    $siteId = (int) ($site['id'] ?? 0); // Cast site ID to an integer for safe map and DB lookups

    $isVercelCdn = (bool) getenv('VERCEL'); // On Vercel, static images/ are served from edge CDN outside the PHP Lambda bundle

    // 1. Check configured destination image map.
    if (isset($destinationImages[$siteId]) && (($isVercelCdn && str_starts_with($destinationImages[$siteId], 'images/')) || file_exists(__DIR__ . '/' . $destinationImages[$siteId]))) { // Confirm mapped cover photo exists on CDN or disk
        return $destinationImages[$siteId]; // Return mapped cover image path
    }

    // 2. Check the site's cover_image column if it exists on CDN or disk.
    $cover = ltrim(trim((string) ($site['cover_image'] ?? '')), '/'); // Normalize stored cover_image path
    if ($cover !== '' && (($isVercelCdn && str_starts_with($cover, 'images/')) || file_exists(__DIR__ . '/' . $cover))) { // Verify cover_image exists on CDN or disk
        return $cover; // Return database cover image path
    }

    // 3. Fall back to the first gallery image in site_images.
    try { // Look up destination gallery records safely
        $gallery = getSiteImages($siteId); // Load gallery rows for this destination
        foreach ($gallery as $img) { // Check each gallery image in sort order
            $path = ltrim(trim((string) ($img['image_path'] ?? '')), '/'); // Normalize gallery image path
            if ($path !== '' && (($isVercelCdn && str_starts_with($path, 'images/')) || file_exists(__DIR__ . '/' . $path))) { // Confirm gallery photo exists on CDN or disk
                return $path; // Return first valid gallery photo path
            }
        }
    } catch (Throwable $e) { // Ignore gallery lookup failures cleanly
        // Ignore gallery lookup errors and fall back cleanly.
    }

    // Return null so the template renders a placeholder box.
    return null; // Indicate no local photograph is available
}

// Guarantee $sites is always iterable.
if (!is_array($sites)) { // Guard against unexpected non-array values
    $sites = []; // Default to an empty array
}

// Load the shared website header.
require_once __DIR__ . '/includes/header.php'; // Render shared top navigation and stylesheets
?>

<!-- Full-bleed Calm Premium page wrapper. -->
<div class="calm-page">

    <!-- Editorial Hero Header -->
    <section class="calm-hero-banner" style="--banner-img: url('/akwaaba/images/home/cc_hero.jpg');">
        <!-- Constrain hero text width to the editorial container grid. -->
        <div class="calm-hero-banner__inner">
            <!-- Translated gold eyebrow label above the page title. -->
            <span class="calm-eyebrow"><?= ak360_t('discover_ghana'); ?></span>
            <!-- Translated editorial display headline with italicized emphasis. -->
            <h1><?= ak360_t('explore_hero_title'); ?> <em><?= ak360_t('explore_hero_emphasis'); ?></em></h1>
            <!-- Short decorative gold divider line. -->
            <span class="calm-rule"></span>
            <!-- Translated introduction paragraph describing Ghana's destinations. -->
            <p><?= ak360_t('explore_hero_desc'); ?></p>
            <!-- Primary button launching the Interactive 3D & 360° Virtual Tours experience directly from Explore Sites. -->
            <div style="margin-top: 22px;">
                <a href="/akwaaba/virtual_tour.php" class="btn btn-secondary">
                    <?= ak360_t('vt_launch_btn'); // Output translated Launch 3D Virtual Tour button ?> &rarr;
                </a>
            </div>
        </div>
    </section>

    <!-- Main centered editorial content shell. -->
    <div class="calm-shell">

        <!-- Region & Category Filter Bar -->
        <?php if (!empty($regions) || !empty($categories)): // Show filter controls when at least one region or category exists ?>
            <!-- GET form submitting filter parameters back to explore_sites.php. -->
            <form method="GET" action="explore_sites.php" class="calm-filter-bar" aria-label="<?= ak360_t('filter_button'); ?>">
                <!-- Region dropdown filter field. -->
                <div class="calm-filter-field">
                    <!-- Translated label for the Region select menu. -->
                    <label for="filter-region"><?= ak360_t('region_label'); ?></label>
                    <!-- Region select menu populated from active database regions. -->
                    <select id="filter-region" name="region">
                        <!-- Default unfiltered option showing all regions. -->
                        <option value=""><?= ak360_t('all_regions'); ?></option>
                        <?php foreach ($regions as $regionOption): // Loop through every available region ?>
                            <!-- Option for this region, marked selected when active. -->
                            <option
                                value="<?= escapeSiteOutput($regionOption); ?>"
                                <?= $selectedRegion === $regionOption ? 'selected' : ''; ?>
                            >
                                <?= ak360_t_value('region', $regionOption); // Display translated region name ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Category dropdown filter field. -->
                <div class="calm-filter-field">
                    <!-- Translated label for the Category select menu. -->
                    <label for="filter-category"><?= ak360_t('category_label'); ?></label>
                    <!-- Category select menu populated from active database categories. -->
                    <select id="filter-category" name="category">
                        <!-- Default unfiltered option showing all categories. -->
                        <option value=""><?= ak360_t('all_categories'); ?></option>
                        <?php foreach ($categories as $categoryOption): // Loop through every available category ?>
                            <!-- Option for this category, marked selected when active. -->
                            <option
                                value="<?= escapeSiteOutput($categoryOption); ?>"
                                <?= $selectedCategory === $categoryOption ? 'selected' : ''; ?>
                            >
                                <?= ak360_t_value('category', $categoryOption); // Display translated category name ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Filter submit and optional reset buttons. -->
                <div class="calm-filter-actions">
                    <!-- Apply selected region and category filters. -->
                    <button type="submit" class="btn btn-primary"><?= ak360_t('filter_button'); ?></button>
                    <?php if ($selectedRegion !== '' || $selectedCategory !== ''): // Show Reset button only when a filter is active ?>
                        <!-- Clear all filters and reload all active destinations. -->
                        <a href="explore_sites.php" class="btn btn-outline"><?= ak360_t('reset_button'); ?></a>
                    <?php endif; ?>
                </div>
            </form>
        <?php endif; ?>

        <!-- Section Heading -->
        <div class="calm-section-head">
            <!-- Section eyebrow and title column. -->
            <div>
                <!-- Translated dark-forest eyebrow label. -->
                <span class="calm-eyebrow calm-eyebrow--dark"><?= ak360_t('curated_sites'); ?></span>
                <!-- Translated Featured Destinations heading. -->
                <h2><?= ak360_t('featured_destinations'); ?></h2>
            </div>
            <!-- Count of matching active destinations (singular or plural). -->
            <p class="calm-count-note">
                <?= count($sites); ?> <?= count($sites) === 1 ? ak360_t('destination_singular') : ak360_t('destination_plural'); ?>
            </p>
        </div>

        <?php if (!empty($sites)): // Render destination card grid when matching sites exist ?>
            <!-- Responsive multi-column grid of destination cards. -->
            <div class="destination-grid">
                <?php foreach ($sites as $site): // Iterate over every matching active destination ?>
                    <?php
                    // Prepare destination metadata, resolved cover image, and action URLs.
                    $siteId = (int) ($site['id'] ?? 0); // Integer ID for URL query strings
                    $siteName = trim((string) ($site['name'] ?? 'Unnamed Destination')); // Display name with fallback
                    $siteDescription = trim((string) ($site['description'] ?? '')); // Short destination summary
                    $siteRegion = trim((string) ($site['region'] ?? '')); // Geographic region label
                    $siteCategory = trim((string) ($site['category'] ?? '')); // Site category badge text
                    $coverImage = resolveSiteCoverImage($site, $destinationImages); // Best available local cover image path
                    $destinationUrl = 'destination.php?id=' . $siteId; // Link to full destination detail page
                    $virtualTourUrl = 'virtual_tour.php?site_id=' . $siteId; // Link to this destination's 3D & 360° virtual tour
                    $bookUrl = 'booking/book.php?site_id=' . $siteId; // Link to book a tour for this site
                    ?>

                    <!-- Individual destination showcase card. -->
                    <article class="destination-card">
                        <!-- Clickable cover photograph linking to the destination details page. -->
                        <a href="<?= escapeSiteOutput($destinationUrl); ?>" class="destination-card-media" aria-label="View <?= escapeSiteOutput($siteName); ?>">
                            <?php if ($coverImage !== null): // Display the resolved local cover image when available ?>
                                <!-- Lazy-loaded destination photograph. -->
                                <img
                                    src="/akwaaba/<?= escapeSiteOutput($coverImage); ?>"
                                    alt="<?= escapeSiteOutput($siteName); ?>"
                                    loading="lazy"
                                >
                            <?php else: // Render a styled fallback banner when no photo exists ?>
                                <!-- Placeholder banner shown when a site lacks an image. -->
                                <div class="destination-image-placeholder">
                                    <?= ak360_t('photo_coming_soon'); ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($siteCategory !== ''): // Overlay category badge when category is set ?>
                                <!-- Floating frosted-obsidian category badge. -->
                                <span class="badge destination-card-badge">
                                    <?= ak360_t_value('category', $siteCategory); // Output translated site category ?>
                                </span>
                            <?php endif; ?>
                        </a>

                        <!-- Card text body and action buttons. -->
                        <div class="destination-card-content">
                            <?php if ($siteRegion !== ''): // Show region eyebrow when available ?>
                                <!-- Destination region label. -->
                                <p class="destination-card-region">
                                    <?= ak360_t_value('region', $siteRegion); // Output translated region name ?>
                                </p>
                            <?php endif; ?>

                            <!-- Destination title linking to the detail page. -->
                            <h3>
                                <a href="<?= escapeSiteOutput($destinationUrl); ?>">
                                    <?= escapeSiteOutput($siteName); ?>
                                </a>
                            </h3>

                            <!-- Destination description localized in active language with DB fallback. -->
                            <p class="destination-card-desc">
                                <?= escapeSiteOutput( // Escape localized destination summary for safe HTML rendering
                                    ak360_site_desc($siteId, $siteDescription) // Display translated site description in active language
                                ); ?>
                            </p>

                            <!-- Card footer buttons (Explore Site + 3D Tour + Book Tour for tourists/guests). -->
                            <div class="button-group destination-card-actions">
                                <!-- Primary button opening the destination detail page. -->
                                <a href="<?= escapeSiteOutput($destinationUrl); ?>" class="btn btn-primary">
                                    <?= ak360_t('explore_site_btn'); ?>
                                </a>
                                <!-- Button launching this destination's photorealistic 3D & 360° virtual tour directly. -->
                                <a href="<?= escapeSiteOutput($virtualTourUrl); ?>" class="btn btn-secondary">
                                    <?= ak360_t('nav_virtual_tours'); // Output translated 3D Tours button ?>
                                </a>
                                <!-- Only show the Book Tour button to guests and tourists (not admins or guides). -->
                                <?php if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] === 'tourist'): // Restrict booking button to guests and tourists ?>
                                    <!-- Secondary outline button launching the booking workflow for this site. -->
                                    <a href="<?= escapeSiteOutput($bookUrl); ?>" class="btn btn-outline">
                                        <?= ak360_t('book_tour_btn'); ?>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: // Render an empty-state panel when no active sites match the filters ?>
            <!-- Centered empty-state card with optional filter reset action. -->
            <div class="calm-empty-state">
                <!-- Translated empty-state title. -->
                <h3><?= ak360_t('no_destinations_found'); ?></h3>
                <!-- Translated empty-state guidance message. -->
                <p><?= ak360_t('no_destinations_desc'); ?></p>
                <?php if ($selectedRegion !== '' || $selectedCategory !== ''): // Offer a quick reset button when filters caused zero results ?>
                    <!-- Reset filters to view all destinations. -->
                    <a href="explore_sites.php" class="btn btn-primary"><?= ak360_t('view_all_destinations'); ?></a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    </div>
</div>

<?php
// Load the shared website footer and close the HTML document.
require_once __DIR__ . '/includes/footer.php'; // Render shared footer and closing tags
?>

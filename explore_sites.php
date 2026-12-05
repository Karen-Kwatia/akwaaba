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

<!-- Page-specific vibrant Ghanaian showcase styles for Explore Sites. -->
<style>
/* Photographic Explore Sites hero banner with emerald-obsidian-terracotta depth & animated Ghana flag ribbon. */
.explore-hero { position: relative; overflow: hidden; padding: clamp(54px, 7vw, 88px) 24px clamp(52px, 6.5vw, 76px); background: linear-gradient(122deg, rgba(18, 16, 12, 0.90) 0%, rgba(20, 51, 36, 0.80) 54%, rgba(181, 72, 42, 0.64) 100%), url('/akwaaba/images/home/cc_hero.jpg') center/cover no-repeat; color: #f4ede1; } /* Full-bleed photographic hero */
.explore-hero::after { content: ''; position: absolute; left: 0; right: 0; bottom: 0; height: 7px; background: linear-gradient(90deg, #CE1126 0%, #FCD116 33%, #006B3F 66%, #CE1126 100%); background-size: 200% 100%; animation: ak360GhanaRibbonSlide 4.5s linear infinite; } /* Animated moving Ghana flag bottom ribbon */
.explore-hero__inner { max-width: 1200px; margin: 0 auto; position: relative; z-index: 2; } /* Centered hero content container */
.explore-hero h1 { margin: 8px 0 12px; color: #ffffff; font-family: var(--f-display); font-size: clamp(40px, 5.8vw, 66px); font-weight: 400; line-height: 1.04; text-shadow: 0 4px 22px rgba(0, 0, 0, 0.38); } /* Dramatic hero headline */
.explore-hero h1 em { color: #FCD116; font-style: italic; } /* Warm Ghana gold emphasis */
.explore-hero p { margin: 0; max-width: 62ch; color: #ece4d5; font-size: 16px; line-height: 1.72; } /* Readable hero lead copy */
.explore-hero-stats { display: flex; flex-wrap: wrap; gap: 12px; margin: 24px 0 26px; } /* Luminous glassmorphic stat chips row */
.explore-stat-chip { display: inline-flex; align-items: center; gap: 10px; padding: 10px 18px; border-radius: 10px; background: rgba(255, 255, 255, 0.11); border: 1px solid rgba(252, 209, 22, 0.36); backdrop-filter: blur(8px); } /* Individual glass stat pill */
.explore-stat-chip strong { font-family: var(--f-display); font-size: 26px; font-weight: 600; color: #FCD116; line-height: 1; } /* Gold stat figure */
.explore-stat-chip span { font-size: 11px; font-weight: 700; letter-spacing: 0.14em; text-transform: uppercase; color: #f4ede1; } /* Stat label */
.explore-hero-ctas { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; } /* Primary hero CTA group */
.explore-cta-gold { display: inline-flex; align-items: center; gap: 8px; padding: 13px 24px; border-radius: 8px; background: #FCD116; color: #12100c; font-size: 12px; font-weight: 700; letter-spacing: 0.14em; text-transform: uppercase; text-decoration: none; box-shadow: 0 10px 26px rgba(0, 0, 0, 0.28); transition: transform 0.2s ease, background 0.2s ease; } /* High-contrast gold primary CTA */
.explore-cta-gold:hover { background: #ffffff; color: #12100c; transform: translateY(-2px); } /* Gold CTA hover lift */
.explore-cta-glass { display: inline-flex; align-items: center; gap: 8px; padding: 12px 22px; border-radius: 8px; background: rgba(255, 255, 255, 0.14); border: 1px solid rgba(255, 255, 255, 0.42); color: #ffffff; font-size: 12px; font-weight: 700; letter-spacing: 0.14em; text-transform: uppercase; text-decoration: none; backdrop-filter: blur(6px); transition: transform 0.2s ease, background 0.2s ease; } /* Secondary glass CTA */
.explore-cta-glass:hover { background: #006B3F; border-color: #006B3F; color: #ffffff; transform: translateY(-2px); } /* Glass CTA emerald hover */

/* Interactive live search + one-tap region quick-filter panel floating cleanly above the grid. */
.explore-interactive-panel { background: #ffffff; border: 1px solid var(--hairline); border-top: 4px solid #006B3F; border-radius: 14px; padding: clamp(18px, 3vw, 26px); margin: -28px 0 32px; position: relative; z-index: 4; box-shadow: 0 18px 40px rgba(18, 16, 12, 0.10); } /* Elevated interactive control card */
.explore-search-row { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; margin-bottom: 16px; } /* Live search box row */
.explore-search-wrap { display: flex; align-items: center; gap: 10px; flex: 1 1 260px; min-width: 0; box-sizing: border-box; padding: 0 12px 0 16px; border: 1.5px solid rgba(20, 51, 36, 0.22); border-radius: 999px; background: #fbf8f2; transition: border-color 0.2s ease, box-shadow 0.2s ease, background 0.2s ease; } /* Flex pill search bar preventing icon/text overlap */
.explore-search-wrap:focus-within { background: #ffffff; border-color: #006B3F; box-shadow: 0 0 0 4px rgba(0, 107, 63, 0.14); } /* Emerald focus glow around entire pill */
.explore-search-icon { display: inline-flex; align-items: center; justify-content: center; flex: 0 0 auto; color: #006B3F; pointer-events: none; } /* Non-overlapping flex search SVG icon */
input[type="search"].explore-search-input { flex: 1 1 auto; min-width: 0; width: 100%; box-sizing: border-box; margin: 0 !important; padding: 12px 4px !important; border: 0 !important; border-radius: 0 !important; background: transparent !important; box-shadow: none !important; outline: none !important; color: var(--ink); font-size: 14px; font-family: inherit; } /* Clean borderless input inside flex pill */
.explore-search-clear { flex: 0 0 auto; width: 26px; height: 26px; border: 0; border-radius: 50%; background: rgba(18, 16, 12, 0.10); color: var(--ink); font-size: 16px; line-height: 1; cursor: pointer; display: none; align-items: center; justify-content: center; } /* Clear search icon button */
.explore-search-clear.is-visible { display: inline-flex; } /* Reveal clear button when typing */
.explore-region-pills { display: flex; gap: 8px; overflow-x: auto; padding-bottom: 4px; margin-bottom: 18px; -webkit-overflow-scrolling: touch; } /* Horizontally scrollable region filter pills */
.explore-region-pill { flex: 0 0 auto; padding: 8px 16px; border-radius: 999px; border: 1.5px solid rgba(27, 24, 19, 0.14); background: #fbf8f2; color: var(--ink); font-size: 12px; font-weight: 700; letter-spacing: 0.04em; cursor: pointer; transition: all 0.18s ease; } /* Individual quick-filter region pill */
.explore-region-pill:hover { border-color: #006B3F; color: #006B3F; background: #eef6f1; transform: translateY(-1px); } /* Pill hover accent */
.explore-region-pill.is-active { background: #006B3F; border-color: #006B3F; color: #ffffff; box-shadow: 0 6px 14px rgba(0, 107, 63, 0.24); } /* Active emerald region pill */
.explore-filter-form { display: flex; flex-wrap: wrap; gap: 14px; align-items: flex-end; padding-top: 16px; border-top: 1px dashed rgba(27, 24, 19, 0.14); } /* Integrated server dropdown filter bar */
.explore-filter-form .calm-filter-field { flex: 1 1 200px; min-width: 0; } /* Responsive dropdown fields */

/* Elevated vibrant destination showcase cards. */
.explore-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 330px), 1fr)); gap: 26px; } /* Mobile-safe responsive destination card grid */
.explore-card { position: relative; display: flex; flex-direction: column; overflow: hidden; background: #ffffff; border: 1px solid rgba(27, 24, 19, 0.10); border-radius: 14px; box-shadow: 0 12px 30px rgba(18, 16, 12, 0.07); transition: transform 0.28s ease, box-shadow 0.28s ease, border-color 0.28s ease; } /* Crisp elevated white showcase card */
.explore-card::before { content: ''; position: absolute; top: 0; left: 0; right: 0; height: 4px; background: linear-gradient(90deg, #CE1126, #FCD116, #006B3F); opacity: 0; transition: opacity 0.25s ease; z-index: 3; } /* Ghana tricolor hover top accent */
.explore-card:hover { transform: translateY(-6px); box-shadow: 0 22px 44px rgba(18, 16, 12, 0.14); border-color: rgba(217, 162, 39, 0.55); } /* Vibrant hover lift */
.explore-card:hover::before { opacity: 1; } /* Reveal Ghana tricolor bar on hover */
.explore-card[hidden] { display: none !important; } /* Hide filtered-out cards cleanly */
.explore-card-media { position: relative; display: block; height: 235px; overflow: hidden; background: #12100c; text-decoration: none; } /* Clickable cover photo frame */
.explore-card-media img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform 0.55s ease; } /* High-res cover image */
.explore-card:hover .explore-card-media img { transform: scale(1.07); } /* Smooth editorial zoom on hover */
.explore-card-media::after { content: ''; position: absolute; inset: 0; background: linear-gradient(180deg, rgba(18, 16, 12, 0.16) 0%, rgba(18, 16, 12, 0.04) 45%, rgba(18, 16, 12, 0.72) 100%); pointer-events: none; } /* Subtle dark vignette for crisp badges */
.explore-card-3d-tag { position: absolute; top: 14px; left: 14px; z-index: 2; padding: 5px 11px; border-radius: 999px; background: rgba(0, 107, 63, 0.88); border: 1px solid rgba(252, 209, 22, 0.65); color: #ffffff; font-size: 10px; font-weight: 700; letter-spacing: 0.12em; text-transform: uppercase; backdrop-filter: blur(4px); } /* 3D/360 capability tag */
.explore-card-cat { position: absolute; top: 14px; right: 14px; z-index: 2; padding: 5px 12px; border-radius: 999px; background: rgba(18, 16, 12, 0.80); border: 1px solid rgba(255, 255, 255, 0.28); color: #FCD116; font-size: 10px; font-weight: 700; letter-spacing: 0.12em; text-transform: uppercase; backdrop-filter: blur(6px); } /* Frosted category badge */
.explore-card-region-pill { position: absolute; left: 14px; bottom: 14px; z-index: 2; display: inline-flex; align-items: center; gap: 6px; padding: 6px 13px; border-radius: 999px; background: rgba(18, 16, 12, 0.74); border: 1px solid rgba(252, 209, 22, 0.50); color: #ffffff; font-size: 11px; font-weight: 700; letter-spacing: 0.08em; backdrop-filter: blur(6px); } /* Glowing region pill over image */
.explore-card-body { display: flex; flex-direction: column; flex: 1; padding: 22px 24px 24px; } /* Card text & actions body */
.explore-card-body h3 { margin: 0 0 10px; font-family: var(--f-display); font-size: 29px; font-weight: 500; line-height: 1.12; } /* Editorial destination title */
.explore-card-body h3 a { color: var(--ink); text-decoration: none; transition: color 0.18s ease; } /* Clickable heading */
.explore-card-body h3 a:hover { color: #006B3F; } /* Emerald hover on title */
.explore-card-desc { margin: 0 0 18px; color: var(--ink-soft); font-size: 14px; line-height: 1.68; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; } /* Crisp 3-line summary */
.explore-card-actions { display: flex; flex-wrap: wrap; gap: 8px; margin-top: auto; padding-top: 14px; border-top: 1px solid rgba(27, 24, 19, 0.08); } /* Card CTA button strip */
.explore-btn-primary { flex: 1 1 auto; display: inline-flex; align-items: center; justify-content: center; padding: 10px 15px; border-radius: 7px; background: #006B3F; color: #ffffff; font-size: 11px; font-weight: 700; letter-spacing: 0.14em; text-transform: uppercase; text-decoration: none; transition: all 0.18s ease; } /* Emerald primary explore button */
.explore-btn-primary:hover { background: #143324; color: #FCD116; transform: translateY(-1px); } /* Primary button hover */
.explore-btn-tour { display: inline-flex; align-items: center; justify-content: center; padding: 10px 14px; border-radius: 7px; background: #FCD116; color: #12100c; font-size: 11px; font-weight: 700; letter-spacing: 0.12em; text-transform: uppercase; text-decoration: none; transition: all 0.18s ease; } /* Vivid gold 3D tour button */
.explore-btn-tour:hover { background: #e5bb0b; color: #12100c; transform: translateY(-1px); } /* Gold button hover */
.explore-btn-book { display: inline-flex; align-items: center; justify-content: center; padding: 9px 14px; border-radius: 7px; border: 1.5px solid #12100c; background: transparent; color: #12100c; font-size: 11px; font-weight: 700; letter-spacing: 0.12em; text-transform: uppercase; text-decoration: none; transition: all 0.18s ease; } /* Crisp outline booking button */
.explore-btn-book:hover { background: #12100c; color: #ffffff; transform: translateY(-1px); } /* Outline button hover */
.explore-live-empty { display: none; text-align: center; padding: 44px 24px; margin-top: 16px; border-radius: 14px; background: #ffffff; border: 1px dashed rgba(27, 24, 19, 0.22); } /* Client-side zero-match empty panel */
.explore-live-empty.is-visible { display: block; } /* Show empty state when search yields 0 cards */
@media (max-width: 640px) {
    .explore-interactive-panel { margin-top: -16px; padding: 16px; } /* Compact mobile interactive bar */
    .explore-card-body { padding: 18px; } /* Compact mobile card padding */
    .explore-card-actions a { flex: 1 1 100%; } /* Touch-friendly stacked buttons on narrow phones */
}
</style>

<!-- Full-bleed Calm Premium page wrapper. -->
<div class="calm-page">

    <!-- Vibrant Photographic Ghanaian Hero Header -->
    <section class="explore-hero">
        <!-- Constrain hero text width to the editorial container grid. -->
        <div class="explore-hero__inner">
            <!-- Translated gold eyebrow label above the page title. -->
            <span class="calm-eyebrow"><?= ak360_t('discover_ghana'); ?></span>
            <!-- Translated editorial display headline with italicized gold emphasis. -->
            <h1><?= ak360_t('explore_hero_title'); ?> <em><?= ak360_t('explore_hero_emphasis'); ?></em></h1>
            <!-- Short decorative gold divider line. -->
            <span class="calm-rule"></span>
            <!-- Translated introduction paragraph describing Ghana's destinations. -->
            <p><?= ak360_t('explore_hero_desc'); ?></p>

            <!-- Live Glassmorphic Quick-Stat Chips showing active destinations, regions, and 3D tours. -->
            <div class="explore-hero-stats">
                <div class="explore-stat-chip">
                    <strong><?= count($sites); // Active destinations count ?></strong>
                    <span><?= ak360_t('explore_stat_sites'); // Translated Iconic Destinations label ?></span>
                </div>
                <div class="explore-stat-chip">
                    <strong><?= count($regions); // Distinct regions covered count ?></strong>
                    <span><?= ak360_t('explore_stat_regions'); // Translated Regions Covered label ?></span>
                </div>
                <div class="explore-stat-chip">
                    <strong>3D &middot; 360&deg;</strong>
                    <span><?= ak360_t('explore_stat_tours'); // Translated 3D & 360° Tours label ?></span>
                </div>
            </div>

            <!-- High-contrast hero CTAs launching 3D Virtual Tours or the Community Experience Feed. -->
            <div class="explore-hero-ctas">
                <a href="/akwaaba/virtual_tour.php" class="explore-cta-gold">
                    &#127760; <?= ak360_t('vt_launch_btn'); // Output translated Launch 3D Virtual Tour button ?> &rarr;
                </a>
                <a href="/akwaaba/feed/feed.php" class="explore-cta-glass">
                    &#127909; <?= ak360_t('experiences'); // Output translated Experience Feed shortcut ?> &rarr;
                </a>
            </div>
        </div>
    </section>

    <!-- Main centered editorial content shell. -->
    <div class="calm-shell">

        <!-- Interactive Live Search, One-Tap Region Quick Pills & Server Filter Form -->
        <div class="explore-interactive-panel">
            <!-- Instant Live Search Box filtering cards smoothly without page reload. -->
            <div class="explore-search-row">
                <div class="explore-search-wrap">
                    <span class="explore-search-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    </span>
                    <input
                        type="search"
                        id="explore-live-search"
                        class="explore-search-input"
                        placeholder="<?= ak360_t('explore_search_placeholder'); // Translated live search placeholder ?>"
                        aria-label="<?= ak360_t('explore_search_placeholder'); ?>"
                    >
                    <button type="button" id="explore-search-clear" class="explore-search-clear" aria-label="<?= ak360_t('explore_instant_clear'); ?>">&times;</button>
                </div>
            </div>

            <?php if (!empty($regions)): // Render one-tap horizontal region quick-filter pills ?>
                <div class="explore-region-pills" role="tablist" aria-label="<?= ak360_t('region_label'); ?>">
                    <button
                        type="button"
                        class="explore-region-pill <?= $selectedRegion === '' ? 'is-active' : ''; ?>"
                        data-region-pill=""
                    >
                        <?= ak360_t('all_regions'); // All Regions quick pill ?>
                    </button>
                    <?php foreach ($regions as $regionOption): // Render one interactive pill per Ghana region ?>
                        <button
                            type="button"
                            class="explore-region-pill <?= $selectedRegion === $regionOption ? 'is-active' : ''; ?>"
                            data-region-pill="<?= escapeSiteOutput(strtolower($regionOption)); ?>"
                        >
                            <?= ak360_t_value('region', $regionOption); // Translated region pill label ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Classic Region & Category Server Filter Form -->
            <?php if (!empty($regions) || !empty($categories)): // Show filter controls when at least one region or category exists ?>
                <form method="GET" action="explore_sites.php" class="explore-filter-form" aria-label="<?= ak360_t('filter_button'); ?>">
                    <!-- Region dropdown filter field. -->
                    <div class="calm-filter-field">
                        <label for="filter-region"><?= ak360_t('region_label'); ?></label>
                        <select id="filter-region" name="region">
                            <option value=""><?= ak360_t('all_regions'); ?></option>
                            <?php foreach ($regions as $regionOption): // Loop through every available region ?>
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
                        <label for="filter-category"><?= ak360_t('category_label'); ?></label>
                        <select id="filter-category" name="category">
                            <option value=""><?= ak360_t('all_categories'); ?></option>
                            <?php foreach ($categories as $categoryOption): // Loop through every available category ?>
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
                        <button type="submit" class="btn btn-primary"><?= ak360_t('filter_button'); ?></button>
                        <?php if ($selectedRegion !== '' || $selectedCategory !== ''): // Show Reset button only when a filter is active ?>
                            <a href="explore_sites.php" class="btn btn-outline"><?= ak360_t('reset_button'); ?></a>
                        <?php endif; ?>
                    </div>
                </form>
            <?php endif; ?>
        </div>

        <!-- Section Heading with live dynamic destination counter -->
        <div class="calm-section-head">
            <div>
                <span class="calm-eyebrow calm-eyebrow--dark"><?= ak360_t('curated_sites'); ?></span>
                <h2><?= ak360_t('featured_destinations'); ?></h2>
            </div>
            <p class="calm-count-note" id="explore-live-count" data-singular="<?= ak360_t('destination_singular'); ?>" data-plural="<?= ak360_t('destination_plural'); ?>">
                <?= count($sites); ?> <?= count($sites) === 1 ? ak360_t('destination_singular') : ak360_t('destination_plural'); ?>
            </p>
        </div>

        <?php if (!empty($sites)): // Render destination card grid when matching sites exist ?>
            <!-- Responsive multi-column grid of vibrant destination showcase cards. -->
            <div class="explore-grid" id="explore-sites-grid">
                <?php foreach ($sites as $site): // Iterate over every matching active destination ?>
                    <?php
                    // Prepare destination metadata, resolved cover image, localized description, and action URLs.
                    $siteId = (int) ($site['id'] ?? 0); // Integer ID for URL query strings
                    $siteName = trim((string) ($site['name'] ?? 'Unnamed Destination')); // Display name with fallback
                    $siteDescription = trim((string) ($site['description'] ?? '')); // Raw DB destination summary
                    $localizedDesc = ak360_site_desc($siteId, $siteDescription); // Localized destination description in active language
                    $siteRegion = trim((string) ($site['region'] ?? '')); // Geographic region label
                    $siteCategory = trim((string) ($site['category'] ?? '')); // Site category badge text
                    $coverImage = resolveSiteCoverImage($site, $destinationImages); // Best available local cover image path
                    $destinationUrl = 'destination.php?id=' . $siteId; // Link to full destination detail page
                    $virtualTourUrl = 'virtual_tour.php?site_id=' . $siteId; // Link to this destination's 3D & 360° virtual tour
                    $bookUrl = 'booking/book.php?site_id=' . $siteId; // Link to book a tour for this site
                    $searchHaystack = strtolower($siteName . ' ' . $siteRegion . ' ' . $siteCategory . ' ' . $localizedDesc); // Combined lowercase search index
                    ?>

                    <!-- Individual vibrant destination showcase card. -->
                    <article
                        class="explore-card"
                        data-site-region="<?= escapeSiteOutput(strtolower($siteRegion)); ?>"
                        data-search-text="<?= escapeSiteOutput($searchHaystack); ?>"
                    >
                        <!-- Clickable cover photograph with glowing region, category, and 3D badges. -->
                        <a href="<?= escapeSiteOutput($destinationUrl); ?>" class="explore-card-media" aria-label="View <?= escapeSiteOutput($siteName); ?>">
                            <?php if ($coverImage !== null): // Display the resolved local cover image when available ?>
                                <img
                                    src="/akwaaba/<?= escapeSiteOutput($coverImage); ?>"
                                    alt="<?= escapeSiteOutput($siteName); ?>"
                                    loading="lazy"
                                >
                            <?php else: // Render a styled fallback banner when no photo exists ?>
                                <div class="destination-image-placeholder">
                                    <?= ak360_t('photo_coming_soon'); ?>
                                </div>
                            <?php endif; ?>

                            <!-- 3D & 360° Virtual Tour capability badge. -->
                            <span class="explore-card-3d-tag">&#127760; 3D &middot; 360&deg;</span>

                            <?php if ($siteCategory !== ''): // Overlay category badge when category is set ?>
                                <span class="explore-card-cat">
                                    <?= ak360_t_value('category', $siteCategory); // Output translated site category ?>
                                </span>
                            <?php endif; ?>

                            <?php if ($siteRegion !== ''): // Overlay luminous region pill at bottom-left ?>
                                <span class="explore-card-region-pill">
                                    &#128205; <?= ak360_t_value('region', $siteRegion); // Output translated region name ?>
                                </span>
                            <?php endif; ?>
                        </a>

                        <!-- Card text body and vibrant action buttons. -->
                        <div class="explore-card-body">
                            <h3>
                                <a href="<?= escapeSiteOutput($destinationUrl); ?>">
                                    <?= escapeSiteOutput($siteName); ?>
                                </a>
                            </h3>

                            <!-- Destination description localized in active language with DB fallback. -->
                            <p class="explore-card-desc">
                                <?= escapeSiteOutput($localizedDesc); // Output localized site description ?>
                            </p>

                            <!-- Card footer buttons (Explore Site + 3D Tours + Book Tour for tourists/guests). -->
                            <div class="explore-card-actions">
                                <a href="<?= escapeSiteOutput($destinationUrl); ?>" class="explore-btn-primary">
                                    <?= ak360_t('explore_site_btn'); ?> &rarr;
                                </a>
                                <a href="<?= escapeSiteOutput($virtualTourUrl); ?>" class="explore-btn-tour">
                                    &#127760; <?= ak360_t('nav_virtual_tours'); // Output translated 3D Tours button ?>
                                </a>
                                <!-- Only show the Book Tour button to guests and tourists (not admins or guides). -->
                                <?php if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] === 'tourist'): // Restrict booking button to guests and tourists ?>
                                    <a href="<?= escapeSiteOutput($bookUrl); ?>" class="explore-btn-book">
                                        <?= ak360_t('book_tour_btn'); ?>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <!-- Instant client-side empty-search card with one-tap Clear Search button. -->
            <div class="explore-live-empty" id="explore-live-empty">
                <h3><?= ak360_t('no_destinations_found'); // Translated empty search heading ?></h3>
                <p><?= ak360_t('no_destinations_desc'); // Translated empty search hint ?></p>
                <button type="button" id="explore-reset-instant" class="btn btn-primary"><?= ak360_t('explore_instant_clear'); // One-tap clear search ?></button>
            </div>

            <!-- Interactive Live Search & One-Tap Region Pill Filtering Logic. -->
            <script>
            (function () { // Wire instant search input and region quick-filter pills
                const searchInput = document.getElementById('explore-live-search'); // Instant search input box
                const clearBtn = document.getElementById('explore-search-clear'); // Clear search icon button
                const resetEmptyBtn = document.getElementById('explore-reset-instant'); // Empty-state clear CTA
                const pills = Array.from(document.querySelectorAll('.explore-region-pill')); // All region filter pills
                const cards = Array.from(document.querySelectorAll('#explore-sites-grid .explore-card')); // All rendered site cards
                const countEl = document.getElementById('explore-live-count'); // Live matching destinations counter
                const emptyBox = document.getElementById('explore-live-empty'); // Zero-results panel
                let activeRegion = <?= json_encode(strtolower($selectedRegion)); ?>; // Sync initial active region pill

                function applyExploreFilter() { // Filter cards live by search text and chosen region pill
                    const query = (searchInput ? searchInput.value : '').trim().toLowerCase(); // Normalized search term
                    if (clearBtn) clearBtn.classList.toggle('is-visible', query.length > 0); // Show/hide inline × clear button
                    let visibleCount = 0; // Track matching destination count

                    cards.forEach(function (card) { // Evaluate every destination card
                        const cardRegion = (card.dataset.siteRegion || '').toLowerCase(); // Card region attribute
                        const haystack = (card.dataset.searchText || '').toLowerCase(); // Card combined search text
                        const matchesRegion = !activeRegion || cardRegion === activeRegion; // Region match check
                        const matchesQuery = !query || haystack.indexOf(query) !== -1; // Live text match check
                        const show = matchesRegion && matchesQuery; // Final visibility flag
                        card.hidden = !show; // Toggle visibility cleanly
                        if (show) visibleCount += 1; // Increment visible counter
                    });

                    if (countEl) { // Update live destination count banner
                        const label = visibleCount === 1 ? (countEl.dataset.singular || 'destination') : (countEl.dataset.plural || 'destinations'); // Singular vs plural
                        countEl.textContent = visibleCount + ' ' + label; // Render live matching count
                    }
                    if (emptyBox) emptyBox.classList.toggle('is-visible', visibleCount === 0); // Show empty state when 0 match
                }

                if (searchInput) searchInput.addEventListener('input', applyExploreFilter); // Filter immediately on keystroke
                if (clearBtn) { // Clear search text on × click
                    clearBtn.addEventListener('click', function () {
                        searchInput.value = ''; // Empty input
                        searchInput.focus(); // Keep focus for quick re-typing
                        applyExploreFilter(); // Restore cards
                    });
                }
                if (resetEmptyBtn) { // Reset both live search and region pill from empty state
                    resetEmptyBtn.addEventListener('click', function () {
                        if (searchInput) searchInput.value = ''; // Clear search query
                        activeRegion = ''; // Reset region filter to All Regions
                        pills.forEach(function (p) { p.classList.toggle('is-active', p.dataset.regionPill === ''); }); // Highlight All Regions pill
                        applyExploreFilter(); // Show all cards again
                    });
                }
                pills.forEach(function (pill) { // Bind one-tap region quick-filter pills
                    pill.addEventListener('click', function () {
                        activeRegion = pill.dataset.regionPill || ''; // Select chosen region
                        pills.forEach(function (p) { p.classList.toggle('is-active', p === pill); }); // Sync active pill highlight
                        applyExploreFilter(); // Filter cards instantaneously
                    });
                });
            })();
            </script>
        <?php else: // Render an empty-state panel when no active sites match the filters ?>
            <!-- Centered empty-state card with optional filter reset action. -->
            <div class="calm-empty-state">
                <h3><?= ak360_t('no_destinations_found'); ?></h3>
                <p><?= ak360_t('no_destinations_desc'); ?></p>
                <?php if ($selectedRegion !== '' || $selectedCategory !== ''): // Offer a quick reset button when filters caused zero results ?>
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

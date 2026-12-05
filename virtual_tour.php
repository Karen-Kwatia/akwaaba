<?php
// =====================================================
// AKWAABA 360
// MATTERPORT-STYLE PHOTOREALISTIC 3D SPATIAL WALKTHROUGH
// & LIVE GOOGLE STREET VIEW 360° VIRTUAL TOUR PAGE
// =====================================================

// Load central authentication, session state, and PDO connection.
require_once __DIR__ . '/includes/auth.php'; // Start session and load $pdo

// Load destination query helpers (getActiveSites, getSiteById).
require_once __DIR__ . '/includes/site_functions.php'; // Import destination lookup functions

// Load the 4-language translation system before building localized spatial tour data.
require_once __DIR__ . '/includes/language.php'; // Load ak360_translate(), ak360_t(), $currentLanguage

// Helper to HTML-escape dynamic text safely.
function vtEsc($value): string // Convert any value to an HTML-safe UTF-8 string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); // Escape special HTML characters and quotes
}

// Validate external Google Maps / Street View iframe URLs safely.
function vtSafeEmbedUrl($url): ?string // Permit only HTTPS Google Maps embed URLs
{
    if (empty($url) || !filter_var($url, FILTER_VALIDATE_URL)) { // Reject empty or malformed URLs
        return null; // Indicate no safe embed is available
    }
    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME)); // Extract URL protocol scheme
    $host = strtolower((string) parse_url($url, PHP_URL_HOST)); // Extract URL hostname
    if ($scheme !== 'https') { // Enforce HTTPS-only embeds
        return null; // Reject insecure HTTP URLs
    }
    if ($host === 'google.com' || str_ends_with($host, '.google.com')) { // Whitelist Google Maps/Street View domains
        return (string) $url; // Return verified HTTPS embed URL
    }
    return null; // Reject untrusted third-party iframe hosts
}

// Load all active destinations for the top site-switcher pills.
$activeSites = []; // Holds all active destination rows
try { // Query active destinations safely
    $activeSites = getActiveSites(); // Retrieve sorted list of active destinations
} catch (Throwable $e) { // Handle database lookup errors cleanly
    error_log('Virtual tour sites load error: ' . $e->getMessage()); // Log technical details privately
}

// Resolve the requested destination ID (?site_id=1|2|3), defaulting to the first active site.
$requestedSiteId = isset($_GET['site_id']) ? (int) $_GET['site_id'] : 0; // Read optional site_id from URL
$selectedSite = null; // Holds the active destination row being explored

if ($requestedSiteId > 0) { // Try loading the requested active destination
    foreach ($activeSites as $row) { // Match against active sites list
        if ((int) $row['id'] === $requestedSiteId) { // Found matching active site
            $selectedSite = $row; // Select requested site
            break; // Exit lookup loop
        }
    }
}
if (!$selectedSite && !empty($activeSites)) { // Default to the first active destination when omitted or invalid
    $selectedSite = $activeSites[0]; // Pick first active site (Cape Coast Castle)
}

$activeSiteId = (int) ($selectedSite['id'] ?? 1); // Active integer site ID
$safe360Embed = vtSafeEmbedUrl($selectedSite['tour_embed_url'] ?? null); // Verified real Google Street View 360° embed URL

// Define the 4 translated heritage landmarks per site, mapped to the exact 360° viewpoint & spherical coordinates.
$landmarksBySite = [ // Map site ID to its 4 translated landmark stories and 3D spherical coordinates
    1 => [ // Cape Coast Castle heritage stops
        ['sceneIndex' => 0, 'lon' => 0, 'lat' => 4, 'title' => ak360_translate('vt_s1_h1_title'), 'desc' => ak360_translate('vt_s1_h1_desc')], // Main Courtyard & Ramparts
        ['sceneIndex' => 1, 'lon' => 18, 'lat' => -5, 'title' => ak360_translate('vt_s1_h2_title'), 'desc' => ak360_translate('vt_s1_h2_desc')], // Seaward Cannon Battery
        ['sceneIndex' => 0, 'lon' => -48, 'lat' => -4, 'title' => ak360_translate('vt_s1_h3_title'), 'desc' => ak360_translate('vt_s1_h3_desc')], // Door of No Return
        ['sceneIndex' => 2, 'lon' => -12, 'lat' => 4, 'title' => ak360_translate('vt_s1_h4_title'), 'desc' => ak360_translate('vt_s1_h4_desc')], // Governor's Hall & Heritage Museum
    ],
    2 => [ // Kakum National Park heritage stops
        ['sceneIndex' => 0, 'lon' => -42, 'lat' => 6, 'title' => ak360_translate('vt_s2_h1_title'), 'desc' => ak360_translate('vt_s2_h1_desc')], // Canopy Entry Platform
        ['sceneIndex' => 0, 'lon' => 4, 'lat' => -4, 'title' => ak360_translate('vt_s2_h2_title'), 'desc' => ak360_translate('vt_s2_h2_desc')], // Suspended Canopy Walkway
        ['sceneIndex' => 1, 'lon' => 14, 'lat' => 8, 'title' => ak360_translate('vt_s2_h3_title'), 'desc' => ak360_translate('vt_s2_h3_desc')], // Ancient Kapok Emergent Tree
        ['sceneIndex' => 2, 'lon' => -14, 'lat' => 5, 'title' => ak360_translate('vt_s2_h4_title'), 'desc' => ak360_translate('vt_s2_h4_desc')], // Rainforest Mist Overlook
    ],
    3 => [ // Mole National Park heritage stops
        ['sceneIndex' => 1, 'lon' => 12, 'lat' => -4, 'title' => ak360_translate('vt_s3_h1_title'), 'desc' => ak360_translate('vt_s3_h1_desc')], // Escarpment Viewing Terrace
        ['sceneIndex' => 0, 'lon' => 2, 'lat' => -6, 'title' => ak360_translate('vt_s3_h2_title'), 'desc' => ak360_translate('vt_s3_h2_desc')], // Elephant Watering Hole
        ['sceneIndex' => 0, 'lon' => -48, 'lat' => 4, 'title' => ak360_translate('vt_s3_h3_title'), 'desc' => ak360_translate('vt_s3_h3_desc')], // Acacia & Baobab Savannah
        ['sceneIndex' => 2, 'lon' => -10, 'lat' => -4, 'title' => ak360_translate('vt_s3_h4_title'), 'desc' => ak360_translate('vt_s3_h4_desc')], // Guided Walking Safari Trail
    ],
    4 => [ // Kwame Nkrumah Memorial Park heritage stop
        ['sceneIndex' => 0, 'lon' => 0, 'lat' => 2, 'title' => ak360_translate('vt_p4_1_title'), 'desc' => ak360_translate('vt_p4_1_desc')], // Mausoleum & Reflecting Pools
    ],
    5 => [ // Manhyia Palace Museum heritage stop
        ['sceneIndex' => 0, 'lon' => 0, 'lat' => 2, 'title' => ak360_translate('vt_p5_1_title'), 'desc' => ak360_translate('vt_p5_1_desc')], // Royal Palace Courtyard
    ],
    6 => [ // Nzulezu Stilt Village heritage stop
        ['sceneIndex' => 0, 'lon' => 0, 'lat' => 0, 'title' => ak360_translate('vt_p6_1_title'), 'desc' => ak360_translate('vt_p6_1_desc')], // Lake Tadane Stilt Walkways
    ],
    7 => [ // Wli Waterfalls heritage stop
        ['sceneIndex' => 0, 'lon' => 0, 'lat' => 4, 'title' => ak360_translate('vt_p7_1_title'), 'desc' => ak360_translate('vt_p7_1_desc')], // Agumatsa Waterfall Pool
    ],
];

// Select the active site's localized landmark stories (falling back to site 1 for newly added sites).
$siteLandmarks = $landmarksBySite[$activeSiteId] ?? $landmarksBySite[1]; // Active 4 landmarks array

// Define 3D spatial pin layouts and 3D floor teleport portal links for each viewpoint index (0, 1, 2).
$sceneHotspotLayout = [ // Per-site spatial map placing 3D info beacons and walking portals inside each panorama
    1 => [ // Cape Coast Castle spatial links
        0 => [ // Viewpoint 0: Main Courtyard
            'pins' => [['landmark' => 0, 'lon' => 0, 'lat' => 4], ['landmark' => 2, 'lon' => -48, 'lat' => -4]], // Courtyard & Door of No Return
            'portals' => [['targetScene' => 1, 'lon' => 52, 'lat' => -14], ['targetScene' => 2, 'lon' => -112, 'lat' => 6]], // Walk to Cannons or Veranda
        ],
        1 => [ // Viewpoint 1: Seaward Cannons
            'pins' => [['landmark' => 1, 'lon' => 18, 'lat' => -5], ['landmark' => 2, 'lon' => -38, 'lat' => -6]], // Seaward Cannons & Door of No Return
            'portals' => [['targetScene' => 0, 'lon' => -136, 'lat' => -12], ['targetScene' => 2, 'lon' => 116, 'lat' => 5]], // Walk to Courtyard or Veranda
        ],
        2 => [ // Viewpoint 2: Upper Veranda
            'pins' => [['landmark' => 3, 'lon' => -12, 'lat' => 4], ['landmark' => 0, 'lon' => 42, 'lat' => -8]], // Governor's Hall & Courtyard Overview
            'portals' => [['targetScene' => 0, 'lon' => 104, 'lat' => -16], ['targetScene' => 1, 'lon' => -84, 'lat' => -14]], // Walk to Courtyard or Cannons
        ],
    ],
    2 => [ // Kakum National Park spatial links
        0 => [ // Viewpoint 0: Canopy Bridge Crossing
            'pins' => [['landmark' => 1, 'lon' => 4, 'lat' => -4], ['landmark' => 0, 'lon' => -42, 'lat' => 6]], // Suspended Bridge & Entry Platform
            'portals' => [['targetScene' => 1, 'lon' => 50, 'lat' => -10], ['targetScene' => 2, 'lon' => -108, 'lat' => -6]], // Walk to Treehouse or Dawn Mist
        ],
        1 => [ // Viewpoint 1: Treetop Platform
            'pins' => [['landmark' => 2, 'lon' => 14, 'lat' => 8], ['landmark' => 0, 'lon' => -38, 'lat' => -5]], // Kapok Tree & Entry Platform
            'portals' => [['targetScene' => 0, 'lon' => -124, 'lat' => -12], ['targetScene' => 2, 'lon' => 92, 'lat' => -6]], // Walk to Bridge or Dawn Mist
        ],
        2 => [ // Viewpoint 2: Rainforest Dawn Mist
            'pins' => [['landmark' => 3, 'lon' => -14, 'lat' => 5], ['landmark' => 2, 'lon' => 36, 'lat' => 2]], // Mist Overlook & Ancient Kapok
            'portals' => [['targetScene' => 0, 'lon' => 112, 'lat' => -10], ['targetScene' => 1, 'lon' => -104, 'lat' => -10]], // Walk to Bridge or Treehouse
        ],
    ],
    3 => [ // Mole National Park spatial links
        0 => [ // Viewpoint 0: Elephant Watering Hole
            'pins' => [['landmark' => 1, 'lon' => 2, 'lat' => -6], ['landmark' => 2, 'lon' => -48, 'lat' => 4]], // Watering Hole & Acacia Savannah
            'portals' => [['targetScene' => 1, 'lon' => 62, 'lat' => -8], ['targetScene' => 2, 'lon' => -112, 'lat' => -12]], // Walk to Escarpment or Safari Trail
        ],
        1 => [ // Viewpoint 1: Escarpment Overlook
            'pins' => [['landmark' => 0, 'lon' => 12, 'lat' => -4], ['landmark' => 2, 'lon' => -36, 'lat' => -2]], // Viewing Terrace & Savannah
            'portals' => [['targetScene' => 0, 'lon' => -118, 'lat' => -14], ['targetScene' => 2, 'lon' => 94, 'lat' => -12]], // Walk to Watering Hole or Safari Trail
        ],
        2 => [ // Viewpoint 2: Golden Hour Safari Trail
            'pins' => [['landmark' => 3, 'lon' => -10, 'lat' => -4], ['landmark' => 2, 'lon' => 42, 'lat' => 4]], // Walking Safari Trail & Savannah
            'portals' => [['targetScene' => 0, 'lon' => 108, 'lat' => -12], ['targetScene' => 1, 'lon' => -104, 'lat' => -10]], // Walk to Watering Hole or Escarpment
        ],
    ],
];

// Load the active destination's 360° photorealistic viewpoints dynamically from MySQL (site_panoramas).
$walkthroughScenes = []; // Holds all photorealistic 3D walkthrough viewpoints from MySQL
$siteLayout = $sceneHotspotLayout[$activeSiteId] ?? []; // Spatial pins/portals map for this site
try { // Query site_panoramas table ordered by sort_order
    $panoStmt = $pdo->prepare( // Prepare parameterized lookup of 360° panoramas for this destination
        "SELECT image_path, title_key, desc_key, start_lon, start_lat
         FROM site_panoramas
         WHERE site_id = ?
         ORDER BY sort_order ASC, id ASC"
    );
    $panoStmt->execute([$activeSiteId]); // Bind active destination ID
    $dbRows = $panoStmt->fetchAll(PDO::FETCH_ASSOC); // Fetch ordered panorama records
    $isVercelCdn = (bool) getenv('VERCEL'); // On Vercel, static images/ panoramas are served from edge CDN
    foreach ($dbRows as $idx => $dbPano) { // Build each interactive 3D spatial viewpoint
        $relFile = ltrim(trim((string) $dbPano['image_path']), '/'); // Normalize relative image path
        if ($relFile === '' || (!( $isVercelCdn && str_starts_with($relFile, 'images/')) && !file_exists(__DIR__ . '/' . $relFile))) { // Verify file exists on CDN or disk
            continue; // Skip missing panorama asset
        }

        // Resolve 3D floating info pins for this viewpoint from the spatial layout map.
        $scenePins = []; // Collect 3D info beacons for this viewpoint
        foreach (($siteLayout[$idx]['pins'] ?? []) as $pinSpec) { // Convert pin specification into localized payload
            $lmIdx = (int) $pinSpec['landmark']; // Referenced landmark index
            if (isset($siteLandmarks[$lmIdx])) { // Confirm landmark exists
                $scenePins[] = [ // Append 3D info beacon
                    'landmarkIndex' => $lmIdx, // Used to sync bottom landmark highlight
                    'lon' => (float) $pinSpec['lon'], // 3D spherical longitude inside panorama
                    'lat' => (float) $pinSpec['lat'], // 3D spherical latitude inside panorama
                    'title' => $siteLandmarks[$lmIdx]['title'], // Localized landmark heading
                    'desc' => $siteLandmarks[$lmIdx]['desc'], // Localized landmark story
                ];
            }
        }

        // Resolve Matterport-style 3D floor teleport portals linking to neighboring viewpoints.
        $scenePortals = $siteLayout[$idx]['portals'] ?? []; // Array of neighboring scene links

        $walkthroughScenes[] = [ // Append verified MySQL-backed photorealistic 3D viewpoint
            'type' => 'photo', // Photorealistic 3D photo sphere scene
            'src' => '/akwaaba/' . $relFile, // Web-accessible URL to panorama photo
            'startLon' => (int) ($dbPano['start_lon'] ?? 0), // Initial horizontal look heading
            'startLat' => (int) ($dbPano['start_lat'] ?? 0), // Initial vertical look pitch
            'title' => ak360_translate((string) $dbPano['title_key']), // Localized viewpoint name
            'desc' => ak360_translate((string) $dbPano['desc_key']), // Localized viewpoint summary
            'pins' => $scenePins, // Floating 3D heritage beacons inside this viewpoint
            'portals' => $scenePortals, // 3D floor teleport portals to adjacent viewpoints
        ];
    }
} catch (Throwable $e) { // Log DB errors cleanly without breaking page render
    error_log('Virtual tour site_panoramas lookup error: ' . $e->getMessage()); // Record SQL failure privately
}

// Resolve a real destination photograph from site_images to preview the Live Google Street View 360° card.
$streetViewThumb = $walkthroughScenes[0]['src'] ?? ''; // Fallback preview thumbnail if gallery is empty
try { // Query site_images for the active destination's primary gallery photograph
    $isVercelThumbCdn = (bool) getenv('VERCEL'); // Static images/ are served by Vercel edge CDN
    foreach (getSiteImages($activeSiteId) as $galleryImg) { // Inspect each gallery image row in order
        $galPath = ltrim(trim((string) ($galleryImg['image_path'] ?? '')), '/'); // Normalize relative path
        if ($galPath !== '' && (($isVercelThumbCdn && str_starts_with($galPath, 'images/')) || file_exists(__DIR__ . '/' . $galPath))) { // Verify image exists on CDN or disk
            $streetViewThumb = '/akwaaba/' . $galPath; // Use real destination photo for the Street View card
            break; // Stop after finding the primary photo
        }
    }
} catch (Throwable $e) { // Keep fallback thumbnail cleanly on DB error
    error_log('Virtual tour Street View thumbnail lookup error: ' . $e->getMessage()); // Log privately
}

// Load the shared website header and Calm Premium stylesheets.
require_once __DIR__ . '/includes/header.php'; // Render shared header and top navigation
?>

<style>
/* Full-bleed virtual tour wrapper aligned with Calm Premium design tokens. */
.vt-page { padding: 8px 0 64px; } /* Set outer vertical padding */
.vt-container { width: 100%; max-width: 1200px; margin: 0 auto; } /* Center tour workspace */

/* Top obsidian editorial hero header. */
.vt-hero { padding: clamp(32px, 4.5vw, 50px) clamp(24px, 4vw, 48px); border-radius: 8px; background: linear-gradient(135deg, var(--night, #12100c) 0%, var(--night-soft, #1d1a14) 100%); color: var(--paper, #f4ede1); margin-bottom: 24px; position: relative; overflow: hidden; box-shadow: var(--shadow-calm-hover); } /* Obsidian hero panel */
.vt-hero::after { content: ''; position: absolute; left: 0; right: 0; bottom: 0; height: 3px; background: linear-gradient(90deg, var(--gold), var(--forest), var(--clay)); } /* Ghanaian tricolor accent stripe */
.vt-hero-top { display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 20px; } /* Split hero title and action links */
.vt-hero h1 { margin: 0 0 10px; color: var(--white, #ffffff); font-family: var(--f-display); font-size: clamp(34px, 5vw, 56px); font-weight: 300; line-height: 1.04; } /* Editorial serif headline */
.vt-hero p { margin: 0; color: #e4d9c7; max-width: 66ch; font-size: 15px; font-weight: 300; } /* Subtitle description */
.vt-hero-actions { display: flex; flex-wrap: wrap; gap: 10px; } /* Align top destination CTA buttons */
.vt-hero-actions .btn { margin: 0; } /* Remove extra bottom margin on hero buttons */

/* Destination switcher pills bar. */
.vt-site-switcher { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 24px; padding-top: 20px; border-top: 1px solid rgba(244, 237, 225, 0.14); } /* Horizontal site switcher */
.vt-site-pill { display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; border-radius: 4px; border: 1px solid rgba(244, 237, 225, 0.28); color: var(--paper); text-decoration: none; font-size: 11px; font-weight: 600; letter-spacing: 0.16em; text-transform: uppercase; transition: all 0.22s ease; } /* Base site selector pill */
.vt-site-pill:hover, .vt-site-pill.is-active { background: var(--gold); border-color: var(--gold); color: var(--night); } /* Active gold site pill */

/* Mode Tabs + Atmosphere & Camera Toolbar. */
.vt-toolbar { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; padding: 16px 20px; background: var(--surface, #fbf8f2); border: 1px solid var(--hairline); border-radius: 8px 8px 0 0; border-bottom: 0; } /* Toolbar above stage */
.vt-tabs, .vt-tools { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; } /* Group mode tabs and tools */
.vt-tab-btn, .vt-tool-btn { padding: 10px 16px; border-radius: 4px; border: 1px solid var(--hairline-strong); background: var(--white); color: var(--ink); font-family: var(--f-body); font-size: 11px; font-weight: 600; letter-spacing: 0.15em; text-transform: uppercase; cursor: pointer; transition: all 0.2s ease; } /* Shared toolbar button style */
.vt-tab-btn.is-active { background: var(--night); border-color: var(--night); color: var(--gold); } /* Active mode tab */
.vt-tool-btn:hover, .vt-tool-btn.is-active { background: var(--gold); border-color: var(--gold); color: var(--night); } /* Active atmosphere/tour button */

/* Interactive 3D Walkthrough & Live Street View Stage. */
.vt-stage { position: relative; width: 100%; height: 580px; background: var(--night); border: 1px solid var(--hairline); border-radius: 0 0 8px 8px; overflow: hidden; box-shadow: var(--shadow-calm-hover); } /* Primary 3D viewport frame */
.vt-canvas-host { position: relative; width: 100%; height: 100%; cursor: grab; transition: filter 0.45s ease; } /* WebGL canvas mount point */
.vt-canvas-host:active { cursor: grabbing; } /* Drag cursor feedback */
.vt-canvas-host.vt-atmo-day { filter: saturate(1.04) contrast(1.02); } /* Crisp natural daylight grading */
.vt-canvas-host.vt-atmo-sunset { filter: sepia(0.18) saturate(1.26) brightness(0.95); } /* Warm Ghanaian sunset grading */
.vt-canvas-host.vt-atmo-night { filter: brightness(0.72) contrast(1.12) saturate(0.88); } /* Atmospheric twilight grading */
.vt-360-frame { width: 100%; height: 100%; border: 0; display: block; } /* Full-stage Google Street View iframe */

/* Smooth radial warp curtain during Matterport-style viewpoint walk transitions. */
.vt-warp-overlay { position: absolute; inset: 0; z-index: 6; pointer-events: none; background: radial-gradient(circle at center, rgba(18, 16, 12, 0.15) 0%, rgba(18, 16, 12, 0.94) 85%); opacity: 0; transition: opacity 0.24s ease; } /* Hidden when idle */
.vt-warp-overlay.is-warping { opacity: 1; } /* Fade in smoothly while stepping forward */

/* Top-left Viewpoint HUD & Top-right Live 3D Compass HUD. */
.vt-hud-top { position: absolute; top: 18px; left: 18px; right: 18px; z-index: 4; display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; pointer-events: none; } /* Non-blocking HUD strip */
.vt-hud-pill { display: inline-flex; align-items: center; gap: 10px; padding: 10px 16px; border-radius: 4px; background: rgba(18, 16, 12, 0.78); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); border: 1px solid rgba(217, 162, 39, 0.35); color: var(--paper); font-size: 12px; } /* Glassmorphic HUD badge */
.vt-hud-pill .vt-hud-num { color: var(--gold); font-weight: 700; letter-spacing: 0.16em; font-size: 11px; } /* Viewpoint number badge */
.vt-hud-pill strong { font-family: var(--f-display); font-size: 17px; font-weight: 500; color: var(--white); letter-spacing: 0.02em; } /* Viewpoint name */
.vt-compass-dial { position: relative; width: 24px; height: 24px; border-radius: 50%; border: 1px solid rgba(217, 162, 39, 0.65); display: grid; place-items: center; } /* Circular compass dial */
.vt-compass-needle { width: 2px; height: 14px; background: linear-gradient(to bottom, var(--gold) 50%, rgba(244, 237, 225, 0.35) 50%); border-radius: 2px; transform-origin: center; transition: transform 0.08s linear; } /* Live rotating compass needle */
.vt-compass-readout { font-size: 11px; font-weight: 600; letter-spacing: 0.14em; color: var(--gold); } /* Cardinal heading label */

/* 3D-projected floating overlay for interactive heritage beacons and floor teleport portals. */
.vt-3d-markers { position: absolute; inset: 0; z-index: 3; pointer-events: none; overflow: hidden; } /* Container holding 3D pins */
.vt-3d-pin { position: absolute; top: 0; left: 0; display: inline-flex; flex-direction: column; align-items: center; gap: 6px; padding: 0; border: 0; background: transparent; cursor: pointer; opacity: 0; transition: opacity 0.2s ease; will-change: transform; } /* Base 3D marker wrapper */

/* Pulsing Ghanaian Gold 3D Heritage Info Beacon. */
.vt-pin-pulse { position: absolute; top: 0; left: 50%; width: 38px; height: 38px; margin-left: -19px; border-radius: 50%; border: 2px solid var(--gold); animation: vtBeaconPulse 2.2s ease-out infinite; pointer-events: none; } /* Expanding golden radar ring */
.vt-pin-core { position: relative; z-index: 1; width: 36px; height: 36px; border-radius: 50%; background: rgba(18, 16, 12, 0.88); border: 2px solid var(--gold); color: var(--gold); display: grid; place-items: center; font-family: var(--f-body); font-size: 12px; font-weight: 700; box-shadow: 0 6px 20px rgba(0, 0, 0, 0.45); transition: transform 0.2s ease, background 0.2s ease, color 0.2s ease; } /* Numbered gold beacon circle */
.vt-3d-pin-info:hover .vt-pin-core { transform: scale(1.14); background: var(--gold); color: var(--night); } /* Highlight beacon on hover */

/* Matterport-style 3D Tilted Floor Teleport Portal Ring. */
.vt-portal-ring { width: 52px; height: 52px; border-radius: 50%; border: 2.5px solid rgba(255, 255, 255, 0.92); background: radial-gradient(circle, rgba(217, 162, 39, 0.35) 0%, rgba(18, 16, 12, 0.55) 75%); display: grid; place-items: center; transform: perspective(160px) rotateX(48deg); box-shadow: 0 0 22px rgba(217, 162, 39, 0.55), inset 0 0 12px rgba(255, 255, 255, 0.35); transition: transform 0.22s ease, border-color 0.22s ease, background 0.22s ease; } /* Tilted 3D floor stepping ring */
.vt-portal-arrow { color: var(--white); font-size: 20px; font-weight: 700; line-height: 1; } /* Upward directional walk arrow */
.vt-3d-pin-portal:hover .vt-portal-ring { transform: perspective(160px) rotateX(36deg) scale(1.16); border-color: var(--gold); background: radial-gradient(circle, rgba(217, 162, 39, 0.72) 0%, rgba(18, 16, 12, 0.65) 80%); } /* Lift floor ring on hover */

/* Floating crisp tooltip tag attached below each 3D beacon or portal. */
.vt-pin-label { padding: 5px 11px; border-radius: 4px; background: rgba(18, 16, 12, 0.86); border: 1px solid rgba(217, 162, 39, 0.45); color: var(--paper); font-family: var(--f-body); font-size: 11px; font-weight: 600; letter-spacing: 0.06em; white-space: nowrap; box-shadow: 0 8px 20px rgba(0, 0, 0, 0.35); transition: background 0.2s ease, color 0.2s ease; } /* Readable dark tooltip pill */
.vt-portal-label { border-color: rgba(255, 255, 255, 0.45); color: var(--white); } /* Crisp white border for walk portals */
.vt-3d-pin:hover .vt-pin-label { background: var(--gold); border-color: var(--gold); color: var(--night); } /* Gold highlight on hover */

@keyframes vtBeaconPulse { /* Smooth radar pulse animation on 3D landmark beacons */
    0% { transform: scale(0.95); opacity: 0.85; }
    100% { transform: scale(1.75); opacity: 0; }
}

/* Floating editorial heritage story card over the 3D scene. */
.vt-hotspot-card { position: absolute; left: 22px; bottom: 54px; z-index: 5; width: min(400px, calc(100% - 44px)); padding: 22px 24px; border-radius: 6px; background: rgba(18, 16, 12, 0.92); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); border: 1px solid rgba(217, 162, 39, 0.48); color: var(--paper); box-shadow: 0 20px 44px rgba(0, 0, 0, 0.48); } /* Glassmorphic obsidian story card */
.vt-hotspot-card h3 { margin: 0 0 8px; color: var(--gold); font-family: var(--f-display); font-size: 26px; font-weight: 500; } /* Landmark title in gold */
.vt-hotspot-card p { margin: 0 0 16px; color: #e4d9c7; font-size: 14px; line-height: 1.68; } /* Heritage story text */
.vt-card-actions { display: flex; gap: 10px; align-items: center; } /* Listen + Close buttons */

/* Bottom translucent controls hint ribbon. */
.vt-controls-hint { position: absolute; left: 0; right: 0; bottom: 0; z-index: 4; padding: 10px 18px; background: rgba(18, 16, 12, 0.8); color: #dfd4c2; font-size: 11px; letter-spacing: 0.09em; text-align: center; pointer-events: none; } /* Non-blocking controls legend */

/* Fallback message when WebGL/Three.js is unavailable. */
.vt-fallback { position: absolute; inset: 0; z-index: 7; display: grid; place-items: center; padding: 28px; text-align: center; background: var(--night); color: var(--paper); } /* Centered fallback overlay */
.vt-fallback[hidden] { display: none; } /* Respect HTML hidden attribute */

/* Viewpoints & Landmarks panels below the viewport. */
.vt-landmarks-panel { margin-top: 24px; padding: 26px 28px; background: var(--surface, #fbf8f2); border: 1px solid var(--hairline); border-radius: 8px; box-shadow: var(--shadow-calm); } /* Warm ivory panel */
.vt-landmarks-panel h2 { margin: 0 0 6px; font-family: var(--f-display); font-size: 30px; font-weight: 500; color: var(--ink); } /* Section heading */
.vt-landmarks-panel > p { margin: 0 0 20px; color: var(--ink-soft); font-size: 14px; } /* Guidance copy */
.vt-viewpoint-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; } /* 4-column landmark button grid */
.vt-viewpoint-btn { display: flex; flex-direction: column; align-items: flex-start; gap: 6px; padding: 16px 18px; border: 1px solid var(--hairline); border-radius: 6px; background: var(--white); color: var(--ink); text-align: left; cursor: pointer; transition: all 0.22s ease; } /* Individual landmark jump card */
.vt-viewpoint-btn span { color: var(--gold); font-size: 10px; font-weight: 700; letter-spacing: 0.2em; text-transform: uppercase; } /* Landmark step badge */
.vt-viewpoint-btn strong { font-family: var(--f-display); font-size: 20px; font-weight: 500; color: var(--ink); line-height: 1.2; } /* Landmark title */
.vt-viewpoint-btn:hover, .vt-viewpoint-btn.is-active { border-color: var(--gold); background: var(--paper); transform: translateY(-2px); box-shadow: var(--shadow-calm); } /* Active/hover gold highlight */

/* 360° Viewpoints thumbnail strip. */
.vt-pano-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; } /* 4-column viewpoint card grid */
.vt-pano-scene-btn { display: flex; flex-direction: column; align-items: stretch; overflow: hidden; padding: 0; border: 1px solid var(--hairline); border-radius: 6px; background: var(--white); color: var(--ink); text-align: left; cursor: pointer; transition: all 0.22s ease; } /* Viewpoint thumbnail card */
.vt-pano-thumb-box { position: relative; width: 100%; height: 112px; min-height: 112px; flex-shrink: 0; overflow: hidden; background: var(--night-soft, #1d1a14); } /* Fixed-height non-collapsing photo frame */
.vt-pano-thumb-box img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; display: block; transition: transform 0.35s ease; } /* Full-bleed crisp thumbnail photo */
.vt-pano-scene-btn:hover .vt-pano-thumb-box img { transform: scale(1.05); } /* Subtle hover zoom on viewpoint preview */
.vt-pano-live-badge { position: absolute; top: 8px; right: 8px; z-index: 2; padding: 3px 8px; border-radius: 3px; background: rgba(18, 16, 12, 0.84); border: 1px solid rgba(217, 162, 39, 0.7); color: var(--gold); font-family: var(--f-body); font-size: 9px; font-weight: 700; letter-spacing: 0.16em; text-transform: uppercase; } /* Crisp gold badge over Live Street View photo */
.vt-pano-scene-meta { padding: 12px 14px; } /* Card label padding */
.vt-pano-scene-meta span { display: block; color: var(--gold); font-size: 10px; font-weight: 700; letter-spacing: 0.18em; text-transform: uppercase; margin-bottom: 4px; } /* Viewpoint number badge */
.vt-pano-scene-meta strong { display: block; font-family: var(--f-display); font-size: 18px; font-weight: 500; color: var(--ink); line-height: 1.2; } /* Viewpoint title */
.vt-pano-scene-btn:hover, .vt-pano-scene-btn.is-active { border-color: var(--gold); background: var(--paper); transform: translateY(-2px); box-shadow: var(--shadow-calm); } /* Active gold highlight */

/* Responsive breakpoints for tablet and phone viewports. */
@media (max-width: 960px) { .vt-viewpoint-grid, .vt-pano-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } .vt-stage { height: 480px; } } /* 2-column grids on tablets */
@media (max-width: 600px) { .vt-viewpoint-grid, .vt-pano-grid { grid-template-columns: 1fr; } .vt-stage { height: 420px; } .vt-hud-top { flex-direction: column; } } /* Stacked layout on phones */
</style>

<!-- Main Photorealistic 3D Spatial Walkthrough & Live Street View wrapper. -->
<div class="vt-page">
    <!-- Centered editorial container. -->
    <div class="vt-container">

        <!-- Obsidian hero header with site switcher pills and quick actions. -->
        <section class="vt-hero">
            <div class="vt-hero-top">
                <!-- Eyebrow, active destination headline, and translated subtitle. -->
                <div>
                    <span class="calm-eyebrow"><?php echo ak360_t('vt_eyebrow'); // Output translated 3D & 360° eyebrow ?></span>
                    <h1><?php echo vtEsc($selectedSite['name'] ?? ak360_translate('vt_title')); // Display active destination name ?></h1>
                    <p><?php echo ak360_t('vt_subtitle'); // Output translated photorealistic walkthrough description ?></p>
                </div>

                <!-- Quick navigation buttons (Details + Book Tour for tourists/guests only). -->
                <div class="vt-hero-actions">
                    <a href="/akwaaba/destination.php?id=<?php echo $activeSiteId; ?>" class="btn btn-secondary">
                        <?php echo ak360_t('view_destination_details'); // Link back to destination details ?>
                    </a>
                    <?php if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] === 'tourist'): // Hide booking button from admins and guides ?>
                        <a href="/akwaaba/booking/book.php?site_id=<?php echo $activeSiteId; ?>" class="btn btn-outline" style="color: var(--paper); border-color: rgba(244, 237, 225, 0.4);">
                            <?php echo ak360_t('book_this_destination'); // Link to tour booking page ?>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Destination switcher pills allowing instant jumps between all active Ghanaian sites. -->
            <nav class="vt-site-switcher" aria-label="<?php echo ak360_t('choose_destination_heading'); ?>">
                <?php foreach ($activeSites as $siteOption): // Render one switcher pill per active site ?>
                    <a
                        href="/akwaaba/virtual_tour.php?site_id=<?php echo (int) $siteOption['id']; ?>"
                        class="vt-site-pill <?php echo (int) $siteOption['id'] === $activeSiteId ? 'is-active' : ''; ?>"
                    >
                        <?php echo vtEsc($siteOption['name']); // Display destination name ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        </section>

        <!-- Mode Tabs (3D Spatial Walkthrough vs Live Google Street View 360°) & Atmosphere Toolbar. -->
        <div class="vt-toolbar">
            <!-- Mode switcher buttons. -->
            <div class="vt-tabs" role="tablist">
                <button type="button" class="vt-tab-btn is-active" id="vt-tab-3d" role="tab" aria-selected="true">
                    <?php echo ak360_t('vt_tab_3d'); // 3D Spatial Walkthrough tab ?>
                </button>
                <button type="button" class="vt-tab-btn" id="vt-tab-360" role="tab" aria-selected="false">
                    <?php echo ak360_t('vt_tab_360'); // Live Google Street View 360° tab ?>
                </button>
            </div>

            <!-- Atmosphere grading, guided auto-tour, reset & fullscreen controls (shown in 3D Walkthrough mode). -->
            <div class="vt-tools" id="vt-3d-tools">
                <button type="button" class="vt-tool-btn vt-light-btn is-active" data-light="day"><?php echo ak360_t('vt_light_day'); // Daylight atmosphere ?></button>
                <button type="button" class="vt-tool-btn vt-light-btn" data-light="sunset"><?php echo ak360_t('vt_light_sunset'); // Golden Sunset atmosphere ?></button>
                <button type="button" class="vt-tool-btn vt-light-btn" data-light="night"><?php echo ak360_t('vt_light_night'); // Twilight atmosphere ?></button>
                <button type="button" class="vt-tool-btn" id="vt-auto-btn" data-label-play="<?php echo ak360_t('vt_guided_play'); ?>" data-label-stop="<?php echo ak360_t('vt_guided_stop'); ?>"><?php echo ak360_t('vt_guided_play'); // Guided Auto Tour button ?></button>
                <button type="button" class="vt-tool-btn" id="vt-reset-btn"><?php echo ak360_t('vt_reset_view'); // Reset camera button ?></button>
                <button type="button" class="vt-tool-btn" id="vt-fullscreen-btn"><?php echo ak360_t('vt_fullscreen'); // Fullscreen button ?></button>
            </div>
            <!-- Fullscreen control for the Live Google Street View tab. -->
            <div class="vt-tools" id="vt-360-tools" style="display: none;">
                <button type="button" class="vt-tool-btn" id="vt-360-fullscreen-btn"><?php echo ak360_t('vt_fullscreen'); // Fullscreen toggle for Street View ?></button>
            </div>
        </div>

        <!-- Stage 1: Photorealistic Matterport-Style 3D Spatial Walkthrough. -->
        <div class="vt-stage" id="vt-3d-stage">
            <!-- WebGL 3D photo sphere canvas mount point. -->
            <div class="vt-canvas-host" id="vt-canvas-host"></div>

            <!-- 3D-projected interactive heritage beacons and floor teleport portals overlay. -->
            <div class="vt-3d-markers" id="vt-3d-markers"></div>

            <!-- Smooth radial transition curtain during viewpoint walk-warps. -->
            <div class="vt-warp-overlay" id="vt-warp-overlay" aria-hidden="true"></div>

            <!-- Top HUD: active viewpoint badge (left) and live 3D compass heading (right). -->
            <div class="vt-hud-top">
                <div class="vt-hud-pill">
                    <span class="vt-hud-num" id="vt-hud-scene-badge">01 / 0<?php echo count($walkthroughScenes); ?></span>
                    <strong id="vt-hud-scene-title"><?php echo vtEsc($walkthroughScenes[0]['title'] ?? ''); // Initial viewpoint title ?></strong>
                </div>
                <div class="vt-hud-pill" aria-hidden="true">
                    <span class="vt-compass-dial"><span class="vt-compass-needle" id="vt-compass-needle"></span></span>
                    <span class="vt-compass-readout" id="vt-compass-heading">N · 0°</span>
                </div>
            </div>

            <!-- Floating editorial landmark info card (revealed when clicking a 3D beacon or landmark below). -->
            <aside class="vt-hotspot-card" id="vt-hotspot-card" hidden>
                <h3 id="vt-card-title"></h3>
                <p id="vt-card-desc"></p>
                <div class="vt-card-actions">
                    <button type="button" class="vt-tool-btn" id="vt-narrate-btn"><?php echo ak360_t('vt_narrate_btn'); // Listen aloud button ?></button>
                    <button type="button" class="vt-tool-btn" id="vt-card-close"><?php echo ak360_t('vt_close_card'); // Close story card button ?></button>
                </div>
            </aside>

            <!-- Keyboard, mouse, and 3D pin navigation hint strip. -->
            <div class="vt-controls-hint">
                <?php echo ak360_t('vt_controls_hint'); // Output translated controls legend ?>
            </div>

            <!-- Graceful fallback overlay if WebGL or Three.js CDN is unavailable. -->
            <div class="vt-fallback" id="vt-webgl-fallback" hidden>
                <p><?php echo ak360_t('vt_webgl_fallback'); // Output translated WebGL fallback notice ?></p>
            </div>
        </div>

        <!-- Stage 2: Live Google Street View / Satellite 360° Embed (hidden until tab clicked). -->
        <div class="vt-stage" id="vt-360-stage" hidden>
            <?php if ($safe360Embed): // Embed verified HTTPS Google Street View 360° panorama ?>
                <iframe
                    class="vt-360-frame"
                    src="<?php echo vtEsc($safe360Embed); ?>"
                    title="<?php echo vtEsc(($selectedSite['name'] ?? '') . ' 360°'); ?>"
                    loading="lazy"
                    allowfullscreen
                    referrerpolicy="no-referrer-when-downgrade"
                ></iframe>
            <?php else: // Graceful notice when a newly added site has no Street View URL yet ?>
                <div class="vt-fallback">
                    <p><?php echo ak360_t('virtual_tour_unavailable'); // Output translated unavailable message ?></p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Photorealistic 360° Viewpoints Selector Strip (loaded dynamically from MySQL site_panoramas + Live Street View). -->
        <section class="vt-landmarks-panel" id="vt-pano-panel">
            <h2><?php echo ak360_t('vt_pano_heading'); // 360° Photo Viewpoints heading ?> (<?php echo count($walkthroughScenes) + ($safe360Embed ? 1 : 0); ?>)</h2>
            <p><?php echo ak360_t('vt_pano_hint'); // Translated 360° scene switching hint ?></p>

            <div class="vt-pano-grid">
                <?php foreach ($walkthroughScenes as $pIdx => $pScene): // Render one preview thumbnail card per MySQL 360° viewpoint ?>
                    <button type="button" class="vt-pano-scene-btn <?php echo $pIdx === 0 ? 'is-active' : ''; ?>" data-scene-type="photo" data-pano-index="<?php echo (int) $pIdx; ?>">
                        <span class="vt-pano-thumb-box">
                            <img src="<?php echo vtEsc($pScene['src']); ?>" alt="<?php echo vtEsc($pScene['title']); ?>" loading="eager" decoding="async">
                        </span>
                        <div class="vt-pano-scene-meta">
                            <span>360° · 0<?php echo (int) ($pIdx + 1); // Viewpoint badge ?></span>
                            <strong><?php echo vtEsc($pScene['title']); // Translated viewpoint title ?></strong>
                        </div>
                    </button>
                <?php endforeach; ?>
                <?php if ($safe360Embed): // Include 4th card jumping straight to real Google Street View 360° with destination photo preview ?>
                    <button type="button" class="vt-pano-scene-btn" data-scene-type="streetview">
                        <span class="vt-pano-thumb-box">
                            <?php if ($streetViewThumb !== ''): // Render verified destination photo behind the 360° LIVE badge ?>
                                <img src="<?php echo vtEsc($streetViewThumb); ?>" alt="<?php echo ak360_t('vt_pano_streetview'); ?>" loading="eager" decoding="async">
                            <?php endif; ?>
                            <span class="vt-pano-live-badge" aria-hidden="true">360° LIVE</span>
                        </span>
                        <div class="vt-pano-scene-meta">
                            <span>360° · 0<?php echo count($walkthroughScenes) + 1; // Street View badge ?></span>
                            <strong><?php echo ak360_t('vt_pano_streetview'); // Translated Google Street View title ?></strong>
                        </div>
                    </button>
                <?php endif; ?>
            </div>
        </section>

        <!-- Key Heritage Landmarks & Stories quick-jump strip below the viewpoints. -->
        <section class="vt-landmarks-panel" id="vt-landmarks-panel">
            <h2><?php echo ak360_t('vt_hotspots_heading'); // Key Landmarks & Viewpoints heading ?></h2>
            <p><?php echo ak360_t('vt_select_hotspot_hint'); // Translated landmark selection guidance ?></p>

            <div class="vt-viewpoint-grid">
                <?php foreach ($siteLandmarks as $idx => $hs): // Render one quick-jump button per heritage landmark ?>
                    <button type="button" class="vt-viewpoint-btn" data-hotspot-index="<?php echo (int) $idx; ?>">
                        <span>0<?php echo (int) ($idx + 1); // Landmark number badge ?></span>
                        <strong><?php echo vtEsc($hs['title']); // Translated landmark title ?></strong>
                    </button>
                <?php endforeach; ?>
            </div>
        </section>

    </div>
</div>

<!-- Inject server-side MySQL 360° viewpoints, 3D pins, teleport portals, and 4-language labels into JS. -->
<script>
// Pass PHP spatial walkthrough configuration and localized strings safely to virtual-tour-3d.js.
window.AK360_VIRTUAL_TOUR = <?php echo json_encode([ // Serialize spatial tour config as valid JSON
    'siteId' => $activeSiteId, // Active destination ID (1=Cape Coast, 2=Kakum, 3=Mole)
    'lang' => $currentLanguage, // Active UI language code for voice narration
    'scenes' => $walkthroughScenes, // MySQL-backed photorealistic 360° viewpoints with 3D pins & portals
    'landmarks' => $siteLandmarks, // 4 translated heritage landmarks mapped to viewpoints & coordinates
    'i18n' => [ // Localized micro-labels used inside 3D spatial markers and audio controls
        'goTo' => ak360_translate('vt_walk_to'), // Localized "Walk to" prefix for 3D teleport portals
        'stopAudio' => ak360_translate('vt_speaking_btn'), // Localized Stop Audio toggle label
        'audioUnsupported' => ak360_translate('vt_audio_unsupported'), // Localized unsupported audio message
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;

// Mode tab switcher toggling between 3D Spatial Walkthrough and Live Google Street View 360°.
(function () { // Encapsulate tab toggle logic
    const tab3d = document.getElementById('vt-tab-3d'); // 3D Spatial Walkthrough tab button
    const tab360 = document.getElementById('vt-tab-360'); // Live Street View 360° tab button
    const stage3d = document.getElementById('vt-3d-stage'); // Photorealistic 3D WebGL stage
    const stage360 = document.getElementById('vt-360-stage'); // Live Google Street View iframe stage
    const tools3d = document.getElementById('vt-3d-tools'); // Atmosphere & Auto Tour controls toolbar
    const tools360 = document.getElementById('vt-360-tools'); // Street View fullscreen button toolbar
    const landmarks = document.getElementById('vt-landmarks-panel'); // Key Landmarks quick-jump panel
    const fs360Btn = document.getElementById('vt-360-fullscreen-btn'); // Fullscreen button for Street View stage

    function switchMode(mode) { // Toggle visibility between '3d' walkthrough and 'streetview' live embed
        const is3d = mode === '3d'; // True when 3D Spatial Walkthrough is active
        tab3d.classList.toggle('is-active', is3d); // Style active 3D tab
        tab360.classList.toggle('is-active', !is3d); // Style active Street View tab
        tab3d.setAttribute('aria-selected', is3d ? 'true' : 'false'); // Update ARIA state on 3D tab
        tab360.setAttribute('aria-selected', !is3d ? 'true' : 'false'); // Update ARIA state on Street View tab
        stage3d.hidden = !is3d; // Show or hide 3D spatial stage
        stage360.hidden = is3d; // Show or hide Street View stage
        if (tools3d) tools3d.style.display = is3d ? 'flex' : 'none'; // Show atmosphere/auto-tour tools only in 3D mode
        if (tools360) tools360.style.display = is3d ? 'none' : 'flex'; // Show Street View fullscreen button only in Street View
        if (landmarks) landmarks.hidden = !is3d; // Show interactive landmark stories in 3D mode
        if (is3d) { // Refresh 3D canvas aspect ratio when switching back to 3D
            window.dispatchEvent(new Event('resize')); // Trigger 3D resize handler
        }
    }

    // Expose tab switcher so the "360° LIVE" card in the viewpoints strip can jump straight to Street View.
    window.AK360_SWITCH_TOUR_TAB = function (target) { // Global helper for scene cards
        switchMode(target === 'streetview' ? 'streetview' : '3d'); // Activate requested tab
    };

    if (fs360Btn && stage360) { // Wire fullscreen toggle for the Street View stage
        fs360Btn.addEventListener('click', function () { // Toggle browser Fullscreen API
            if (!document.fullscreenElement) { // Enter fullscreen when inactive
                stage360.requestFullscreen?.().catch(function () {}); // Request fullscreen safely
            } else { // Exit fullscreen when active
                document.exitFullscreen?.().catch(function () {}); // Exit fullscreen safely
            }
        });
    }

    tab3d.addEventListener('click', function () { switchMode('3d'); }); // Switch to 3D Spatial Walkthrough
    tab360.addEventListener('click', function () { switchMode('streetview'); }); // Switch to Live Street View 360°

    // Honor ?mode=360 or ?mode=streetview in the URL to open directly onto Live Google Street View 360°.
    const requestedMode = new URLSearchParams(window.location.search).get('mode'); // Read optional mode query parameter
    if (requestedMode === '360' || requestedMode === 'streetview') { // Jump directly to Live Street View when requested
        switchMode('streetview'); // Open Tab 2 immediately
    }
})();
</script>

<!-- Load Three.js WebGL library from cdnjs and mount the Photorealistic 3D Spatial Walkthrough engine with cache-busting. -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
<script src="/akwaaba/assets/js/virtual-tour-3d.js?v=<?php echo substr((string) (@md5_file(__DIR__ . '/assets/js/virtual-tour-3d.js') ?: '1'), 0, 10); // Content hash for instant Vercel cache refresh ?>"></script>

<?php
// Load the shared website footer and close the HTML document.
require_once __DIR__ . '/includes/footer.php'; // Render shared footer
?>

<?php
// =====================================================
// booking/book.php - INTERACTIVE & VIBRANT TOUR BOOKING
// First step of booking: choose a Ghanaian destination
// (with rich photo cards), pick a tour language via
// interactive pills, select a live date & time slot with
// availability meters, or contact a guide for groups 15+.
// =====================================================

// Load shared authentication, session, and PDO connection.
require_once __DIR__ . '/../includes/auth.php'; // Start session and load $pdo
// Load live slot availability helpers and disable stale browser caching.
require_once __DIR__ . '/slot_helpers.php'; // Import sendNoCacheHeaders()
sendNoCacheHeaders(); // Always serve live MySQL slot availability

// Tour booking is for tourists (and browsing guests), not admins or guides.
if (isset($_SESSION['user_role']) && $_SESSION['user_role'] !== 'tourist') { // Block admins and guides from booking
    $roleHome = $_SESSION['user_role'] === 'admin' // Pick matching dashboard
        ? '/akwaaba/admin/dashboard.php' // Admin dashboard
        : '/akwaaba/guide/dashboard.php'; // Guide dashboard
    header('Location: ' . $roleHome); // Redirect non-tourists
    exit; // Stop execution
}

// Helper to resolve a verified local cover photo URL for any destination row.
function bookingSitePhotoUrl(array $siteRow): string // Resolve existing local or CDN image URL for a site
{
    $cover = ltrim(trim((string) ($siteRow['cover_image'] ?? '')), '/'); // Normalize cover_image path
    if ($cover !== '' && ((getenv('VERCEL') && str_starts_with($cover, 'images/')) || file_exists(__DIR__ . '/../' . $cover))) { // Verify cover exists on CDN or disk
        return '/akwaaba/' . $cover; // Return web-accessible cover URL
    }
    return '/akwaaba/images/home/cc_hero.jpg'; // Graceful photographic fallback
}

// Read optional site_id and preselected language_id from query string.
$siteId = isset($_GET['site_id']) ? (int) $_GET['site_id'] : 0; // Requested destination ID
$preselectedLangId = isset($_GET['language_id']) ? (int) $_GET['language_id'] : 0; // Optional preselected language ID

// Look up the chosen active destination if a valid site_id was provided.
$site = null; // Active destination record
if ($siteId > 0) { // Query site details when site_id is positive
    $siteQuery = $pdo->prepare( // Fetch site metadata including cover photo & category
        "SELECT id, name, category, region, description, opening_hours, cover_image
         FROM sites
         WHERE id = ? AND status = 'active'"
    );
    $siteQuery->execute([$siteId]); // Bind site ID
    $site = $siteQuery->fetch(PDO::FETCH_ASSOC) ?: null; // Fetch site row or null
}

// Fetch prices and available tour languages when a destination is selected.
$prices = []; // Site admission price rows
$languages = []; // Languages with live upcoming open slots
if ($site) { // Load site prices and languages
    $priceQuery = $pdo->prepare( // Fetch admission categories sorted by price
        "SELECT ticket_type, price_ghs
         FROM site_prices
         WHERE site_id = ?
         ORDER BY price_ghs DESC"
    );
    $priceQuery->execute([$siteId]); // Bind site ID
    $prices = $priceQuery->fetchAll(PDO::FETCH_ASSOC); // Fetch price rows

    // Load only languages that have at least one future slot with open spaces computed live from bookings.
    $languageQuery = $pdo->prepare( // Live language availability query
        "SELECT DISTINCT languages.id, languages.name
         FROM tour_slots
         INNER JOIN languages ON tour_slots.language_id = languages.id
         WHERE tour_slots.site_id = ?
           AND COALESCE((
               SELECT SUM(b.num_people)
               FROM bookings b
               WHERE b.slot_id = tour_slots.id
                 AND b.status IN ('pending', 'confirmed', 'completed')
           ), 0) < tour_slots.capacity
           AND (tour_slots.tour_date > CURDATE()
                OR (tour_slots.tour_date = CURDATE()
                    AND tour_slots.start_time > CURTIME()))
         ORDER BY languages.name"
    );
    $languageQuery->execute([$siteId]); // Bind site ID
    $languages = $languageQuery->fetchAll(PDO::FETCH_ASSOC); // Fetch available languages
}

// When no site is chosen yet, load all active sites with their cover photo, category, and starting price.
$allSites = []; // List of all active destinations for visual picker
if (!$site) { // Query rich site cards
    $allSites = $pdo->query( // Fetch active sites with minimum admission price & upcoming slot count
        "SELECT s.id, s.name, s.category, s.region, s.opening_hours, s.cover_image,
                (SELECT MIN(sp.price_ghs) FROM site_prices sp WHERE sp.site_id = s.id) AS min_price,
                (SELECT COUNT(*) FROM tour_slots ts WHERE ts.site_id = s.id AND TIMESTAMP(ts.tour_date, ts.start_time) > NOW()) AS upcoming_slots
         FROM sites s
         WHERE s.status = 'active'
         ORDER BY s.name ASC"
    )->fetchAll(PDO::FETCH_ASSOC); // Fetch all active destination cards
}

// Render shared header and navigation.
require_once __DIR__ . '/../includes/header.php'; // Include shared header
?>

<!-- Load booking stylesheet. -->
<link rel="stylesheet" href="/akwaaba/assets/css/booking.css">

<style>
/* Vibrant interactive booking layout enhancements. */
.bk-hero { position: relative; overflow: hidden; padding: 44px 48px; border-radius: 10px; background: linear-gradient(120deg, rgba(18, 16, 12, 0.88) 0%, rgba(0, 107, 63, 0.78) 62%, rgba(217, 162, 39, 0.56) 100%), url('<?php echo $site ? htmlspecialchars(bookingSitePhotoUrl($site), ENT_QUOTES, 'UTF-8') : '/akwaaba/images/home/cc_hero.jpg'; ?>') center/cover no-repeat; color: #f4ede1; margin-bottom: 26px; box-shadow: 0 20px 44px rgba(18, 16, 12, 0.2); } /* Vivid photographic hero banner */
.bk-hero::after { content: ''; position: absolute; left: 0; right: 0; bottom: 0; height: 6px; background: linear-gradient(90deg, #CE1126 0 33.3%, #FCD116 33.3% 66.6%, #006B3F 66.6% 100%); } /* Ghana flag accent stripe */
.bk-hero-top { display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 18px; } /* Hero flex header */
.bk-hero h1 { margin: 8px 0 8px; color: #ffffff; font-family: var(--f-display); font-size: clamp(32px, 4.8vw, 50px); font-weight: 400; line-height: 1.06; } /* Hero display heading */
.bk-hero p { margin: 0; color: #f0e6d4; font-size: 15px; max-width: 64ch; } /* Hero subtitle */

/* 4-step interactive booking progress tracker. */
.bk-steps { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; margin-bottom: 26px; } /* 4-step progress strip */
.bk-step-pill { display: flex; align-items: center; gap: 10px; padding: 12px 16px; border-radius: 8px; background: #ffffff; border: 1px solid var(--hairline); font-size: 12px; font-weight: 600; color: var(--ink-muted); } /* Inactive step pill */
.bk-step-pill.is-active { background: linear-gradient(135deg, #12100c, #1f4a35); border-color: #d9a227; color: #ffffff; box-shadow: 0 10px 24px rgba(18, 16, 12, 0.14); } /* Active step pill */
.bk-step-pill.is-done { border-color: #006B3F; background: #e5efe9; color: #143324; } /* Completed step pill */
.bk-step-num { width: 24px; height: 24px; border-radius: 50%; display: grid; place-items: center; background: rgba(217, 162, 39, 0.22); color: var(--ink); font-size: 11px; font-weight: 700; flex-shrink: 0; } /* Step number circle */
.bk-step-pill.is-active .bk-step-num { background: #FCD116; color: #12100c; } /* Highlight active step circle */

/* Vibrant destination photo cards grid when choosing a site. */
.bk-site-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 22px; margin-top: 22px; } /* Responsive photo card grid */
.bk-site-card { display: flex; flex-direction: column; overflow: hidden; border-radius: 10px; background: #ffffff; border: 1px solid var(--hairline); text-decoration: none; color: inherit; box-shadow: 0 12px 28px rgba(18, 16, 12, 0.08); transition: transform 0.22s ease, border-color 0.22s ease, box-shadow 0.22s ease; } /* Clickable photo card */
.bk-site-card:hover { transform: translateY(-5px); border-color: #d9a227; box-shadow: 0 22px 44px rgba(18, 16, 12, 0.16); } /* Hover elevation */
.bk-site-thumb { position: relative; height: 185px; overflow: hidden; background: #1d1a14; } /* Card photo wrapper */
.bk-site-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform 0.45s ease; } /* Crisp site photo */
.bk-site-card:hover .bk-site-thumb img { transform: scale(1.06); } /* Smooth zoom on hover */
.bk-site-region-tag { position: absolute; top: 12px; left: 12px; padding: 5px 11px; border-radius: 4px; background: rgba(18, 16, 12, 0.84); border: 1px solid rgba(252, 209, 22, 0.55); color: #FCD116; font-size: 10px; font-weight: 700; letter-spacing: 0.14em; text-transform: uppercase; } /* Region overlay badge */
.bk-site-price-tag { position: absolute; bottom: 12px; right: 12px; padding: 5px 11px; border-radius: 4px; background: #006B3F; color: #ffffff; font-size: 11px; font-weight: 700; } /* Starting price badge */
.bk-site-body { padding: 20px 22px 22px; display: flex; flex-direction: column; gap: 8px; flex: 1; } /* Card content */
.bk-site-body h3 { margin: 0; font-family: var(--f-display); font-size: 26px; font-weight: 600; color: var(--ink); line-height: 1.15; } /* Card site title */
.bk-site-meta { margin: 0; font-size: 13px; color: var(--ink-soft); } /* Hours & slots meta */
.bk-site-cta { margin-top: auto; padding-top: 10px; color: #006B3F; font-size: 12px; font-weight: 700; letter-spacing: 0.15em; text-transform: uppercase; } /* Book CTA cue */

/* Interactive language pills bar + price chips grid. */
.bk-price-chips { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 12px; margin-top: 14px; } /* Vibrant ticket price pills */
.bk-price-chip { padding: 14px 16px; border-radius: 8px; background: linear-gradient(180deg, #ffffff 0%, #fbf7ef 100%); border: 1px solid var(--hairline); border-left: 4px solid #006B3F; } /* Individual price tile */
.bk-price-chip span { display: block; font-size: 11px; font-weight: 700; letter-spacing: 0.14em; text-transform: uppercase; color: var(--ink-muted); margin-bottom: 4px; } /* Ticket label */
.bk-price-chip strong { display: block; font-family: var(--f-display); font-size: 24px; color: #006B3F; } /* GHS amount */

.bk-lang-pills { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 8px; } /* Interactive language buttons */
.bk-lang-pill { padding: 12px 20px; border-radius: 6px; border: 2px solid var(--hairline-strong); background: #ffffff; color: var(--ink); font-family: var(--f-body); font-size: 13px; font-weight: 700; letter-spacing: 0.08em; cursor: pointer; transition: all 0.2s ease; } /* Language pill button */
.bk-lang-pill:hover { border-color: #d9a227; transform: translateY(-2px); } /* Hover highlight */
.bk-lang-pill.is-selected { background: #006B3F; border-color: #006B3F; color: #ffffff; box-shadow: 0 8px 20px rgba(0, 107, 63, 0.28); } /* Active language pill */

/* Large group / school excursion callout banner. */
.bk-group-banner { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 18px; margin-top: 26px; padding: 24px 28px; border-radius: 10px; background: linear-gradient(135deg, #143324 0%, #1d1a14 100%); border-left: 5px solid #FCD116; color: #f4ede1; box-shadow: 0 14px 32px rgba(18, 16, 12, 0.14); } /* Excursion highlight banner */
.bk-group-banner h3 { margin: 0 0 6px; color: #FCD116; font-family: var(--f-display); font-size: 26px; font-weight: 500; } /* Excursion heading */
.bk-group-banner p { margin: 0; color: #e4d9c7; font-size: 14px; max-width: 60ch; } /* Excursion description */

/* Responsive breakpoints. */
@media (max-width: 820px) { .bk-steps { grid-template-columns: repeat(2, minmax(0, 1fr)); } .bk-hero { padding: 30px 24px; } } /* 2-column step bar on tablets */
</style>

<!-- Interactive 4-Step Booking Progress Indicator. -->
<div class="bk-steps" aria-label="Booking progress">
    <div class="bk-step-pill <?php echo !$site ? 'is-active' : 'is-done'; ?>">
        <span class="bk-step-num">1</span>
        <span><?php echo ak360_t('label_site'); // Step 1: Destination ?></span>
    </div>
    <div class="bk-step-pill <?php echo $site ? 'is-active' : ''; ?>">
        <span class="bk-step-num">2</span>
        <span><?php echo ak360_t('step_select_session'); // Step 2: Language & Time ?></span>
    </div>
    <div class="bk-step-pill">
        <span class="bk-step-num">3</span>
        <span><?php echo ak360_t('choose_tickets'); // Step 3: Tickets ?></span>
    </div>
    <div class="bk-step-pill">
        <span class="bk-step-num">4</span>
        <span><?php echo ak360_t('qr_pass_step'); // Translated QR Pass step label ?></span>
    </div>
</div>

<?php if (!$site): // STEP 1: NO DESTINATION CHOSEN YET — SHOW VIBRANT PHOTO CARDS ?>

    <section class="bk-hero">
        <div class="bk-hero-top">
            <div>
                <span class="calm-eyebrow" style="color:#FCD116;"><?php echo ak360_t('guided_tours'); // Eyebrow ?></span>
                <h1><?php echo ak360_t('book_a_tour'); // Main heading ?></h1>
                <p><?php echo $siteId > 0 ? ak360_t('site_not_found_prompt') : ak360_t('choose_site_prompt'); // Guidance text ?></p>
            </div>
            <?php if (($_SESSION['user_role'] ?? '') === 'tourist'): // Quick shortcut to My Bookings ?>
                <a href="my_bookings.php" class="btn btn-secondary"><?php echo ak360_t('my_bookings'); ?></a>
            <?php endif; ?>
        </div>
    </section>

    <section class="content-card">
        <h2 style="margin-top:0;"><?php echo ak360_t('featured_destinations'); // Destination picker title ?> (<?php echo count($allSites); ?>)</h2>
        <div class="bk-site-grid">
            <?php foreach ($allSites as $oneSite): // Render rich photo card per active Ghanaian destination ?>
                <a class="bk-site-card" href="book.php?site_id=<?php echo (int) $oneSite['id']; ?>">
                    <div class="bk-site-thumb">
                        <img src="<?php echo htmlspecialchars(bookingSitePhotoUrl($oneSite), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($oneSite['name'], ENT_QUOTES, 'UTF-8'); ?>" loading="eager">
                        <span class="bk-site-region-tag"><?php echo ak360_t_value('region', $oneSite['region']); // Translated region badge ?></span>
                        <?php if ($oneSite['min_price'] !== null): // Show starting admission price ?>
                            <span class="bk-site-price-tag"><?php echo ak360_t('from_price_prefix'); // Translated From prefix ?> GHS <?php echo number_format((float) $oneSite['min_price'], 0); ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="bk-site-body">
                        <h3><?php echo htmlspecialchars($oneSite['name'], ENT_QUOTES, 'UTF-8'); ?></h3>
                        <p class="bk-site-meta">
                            <?php echo htmlspecialchars($oneSite['opening_hours'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                            <?php if ((int) $oneSite['upcoming_slots'] > 0): // Show live upcoming tour session count ?>
                                &middot; <strong><?php echo (int) $oneSite['upcoming_slots']; ?> <?php echo ak360_t('open_sessions_label'); // Translated open sessions label ?></strong>
                            <?php endif; ?>
                        </p>
                        <span class="bk-site-cta"><?php echo ak360_t('step_select_session'); ?> &rarr;</span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

<?php else: // STEP 2: DESTINATION CHOSEN — INTERACTIVE LANGUAGE PILLS, LIVE DATES & TIMES ?>

    <!-- Photographic hero banner for the selected destination. -->
    <section class="bk-hero">
        <div class="bk-hero-top">
            <div>
                <span class="calm-eyebrow" style="color:#FCD116;"><?php echo ak360_t_value('region', $site['region']); // Translated region eyebrow ?></span>
                <h1><?php echo htmlspecialchars($site['name'], ENT_QUOTES, 'UTF-8'); ?></h1>
                <p><?php echo htmlspecialchars($site['opening_hours'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
            </div>
            <div style="display:flex; gap:10px; flex-wrap:wrap;">
                <a href="book.php" class="btn btn-secondary">&larr; <?php echo ak360_t('all_sites_btn'); ?></a>
                <a href="/akwaaba/destination.php?id=<?php echo (int) $site['id']; ?>#contact-guide" class="btn btn-outline" style="color:#f4ede1; border-color:rgba(244,237,225,0.5);">
                    <?php echo ak360_t('contact_guide_btn'); // Direct jump to large group inquiry ?>
                </a>
            </div>
        </div>
    </section>

    <!-- Ticket price preview tiles (showing Adult, Foreigner, Student, Child). -->
    <?php if ($prices): ?>
        <section class="content-card">
            <h2 style="margin-top:0;"><?php echo ak360_t('ticket_prices'); ?></h2>
            <div class="bk-price-chips">
                <?php foreach ($prices as $price): // Render one colorful price card per ticket category ?>
                    <div class="bk-price-chip">
                        <span><?php echo ak360_t_value('ticket', $price['ticket_type']); // Adult, Foreigner, Student, Child ?></span>
                        <strong>GHS <?php echo number_format((float) $price['price_ghs'], 2); ?></strong>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <!-- Interactive Language, Date & Available Times Picker (#available-times anchor). -->
    <section class="content-card" id="available-times">
        <h2 style="margin-top:0;"><?php echo ak360_t('choose_your_tour'); ?></h2>

        <?php if (!$languages): ?>
            <p class="booking-message"><?php echo ak360_t('no_tours_available'); ?></p>
        <?php else: ?>
            <form id="slot-form" action="details.php" method="get">

                <!-- STEP 1: INTERACTIVE LANGUAGE PILLS + ACCESSIBLE SELECT -->
                <label for="language"><?php echo ak360_t('step_language'); ?></label>
                <div class="bk-lang-pills" id="bk-lang-pills" role="group" aria-label="<?php echo ak360_t('step_language'); ?>">
                    <?php foreach ($languages as $language): // Interactive clickable language buttons ?>
                        <?php $isPre = ($preselectedLangId > 0 && $preselectedLangId === (int) $language['id']); // Check preselected language ?>
                        <button
                            type="button"
                            class="bk-lang-pill <?php echo $isPre ? 'is-selected' : ''; ?>"
                            data-lang-id="<?php echo (int) $language['id']; ?>"
                        >
                            <?php echo ak360_t_value('lang', $language['name']); // Translated language name ?>
                        </button>
                    <?php endforeach; ?>
                </div>

                <!-- Hidden/synced select driving booking.js live AJAX slot lookup. -->
                <select id="language" name="language_id" style="position:absolute; opacity:0; pointer-events:none; height:1px; width:1px;"
                        data-site-id="<?php echo (int) $site['id']; ?>"
                        data-msg-loading="<?php echo ak360_t('js_loading_dates'); ?>"
                        data-msg-error="<?php echo ak360_t('js_load_dates_error'); ?>"
                        data-msg-empty="<?php echo ak360_t('js_no_tours_lang'); ?>"
                        data-label-of="<?php echo ak360_t('js_spaces_of'); ?>"
                        data-label-left="<?php echo ak360_t('js_spaces_left_suffix'); ?>"
                        data-label-guide="<?php echo ak360_t('label_guide'); ?>"
                        required>
                    <option value=""><?php echo ak360_t('choose_language_option'); ?></option>
                    <?php foreach ($languages as $language): ?>
                        <option value="<?php echo (int) $language['id']; ?>" <?php echo $preselectedLangId === (int) $language['id'] ? 'selected' : ''; ?>>
                            <?php echo ak360_t_value('lang', $language['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <!-- STEP 2: LIVE AVAILABLE DATES -->
                <div id="date-step" class="booking-step" hidden>
                    <p class="step-label"><?php echo ak360_t('step_date'); ?></p>
                    <div id="date-options" class="option-grid"></div>
                </div>

                <!-- STEP 3: LIVE AVAILABLE TIMES WITH AVAILABILITY BARS -->
                <div id="time-step" class="booking-step" hidden>
                    <p class="step-label"><?php echo ak360_t('step_time'); ?></p>
                    <div id="time-options" class="option-grid"></div>
                </div>

                <p id="slot-message" class="booking-message" aria-live="polite"></p>
                <input type="hidden" id="slot-id" name="slot_id" value="">

                <button type="submit" id="continue-button" class="btn btn-primary" disabled style="margin-top: 20px;">
                    <?php echo ak360_t('continue_button'); ?> &rarr;
                </button>
            </form>
        <?php endif; ?>

        <!-- Large Group / School Excursion advance-contact callout (for groups beyond standard slot capacity). -->
        <div class="bk-group-banner">
            <div>
                <h3><?php echo ak360_t('group_excursion_title'); // School excursion / 15+ visitors heading ?></h3>
                <p><?php echo ak360_t('group_excursion_desc'); // Explain advance guide contact for large groups ?></p>
            </div>
            <a href="/akwaaba/destination.php?id=<?php echo (int) $site['id']; ?>#contact-guide" class="btn btn-secondary">
                <?php echo ak360_t('contact_guide_btn'); // Contact Tour Guide button ?> &rarr;
            </a>
        </div>
    </section>

    <!-- Load interactive booking script with automatic cache-busting so updates apply immediately. -->
    <script src="/akwaaba/assets/js/booking.js?v=<?php echo (int) @filemtime(__DIR__ . '/../assets/js/booking.js'); ?>"></script>

<?php endif; ?>

<?php
// Render shared website footer.
require_once __DIR__ . '/../includes/footer.php'; // Include shared footer
?>

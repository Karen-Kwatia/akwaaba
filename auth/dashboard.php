<?php
// =====================================================
// AKWAABA 360
// TOURIST DASHBOARD — VIBRANT FULL-CLICKABLE WORKSPACE
// =====================================================

// Load the authentication system and restore the user's session.
require_once __DIR__ . '/../includes/auth.php'; // Start session and provide $pdo

// Make sure only logged-in users can access this dashboard.
requireLogin('login.php'); // Redirect guests to login screen

// Redirect admins and guides to their own role dashboards.
$currentRole = strtolower($_SESSION['user_role'] ?? 'tourist'); // Normalize role string
if ($currentRole === 'admin') { // Administrators use admin/dashboard.php
    header('Location: ../admin/dashboard.php'); // Redirect admin
    exit; // Stop execution
}
if ($currentRole === 'guide') { // Guides use guide/dashboard.php
    header('Location: ../guide/dashboard.php'); // Redirect guide
    exit; // Stop execution
}

// Load the central 4-language translation system.
require_once __DIR__ . '/../includes/language.php'; // Load ak360_t() and $languageTranslations

// Retrieve the logged-in tourist's identity and translated role label.
$userId = (int) ($_SESSION['user_id'] ?? 0); // Current tourist ID
$userRole = strtolower($_SESSION['user_role'] ?? 'tourist'); // Role slug
$userName = (string) ($_SESSION['user_name'] ?? ''); // Display name
$roleTranslationKey = 'role_' . $userRole; // Lookup key for translated role
$translatedRole = $languageTranslations[$currentLanguage][$roleTranslationKey] // Translated role in active language
    ?? $languageTranslations['en'][$roleTranslationKey] // Fallback to English
    ?? ucfirst($userRole); // Final fallback

$safeUserName = htmlspecialchars($userName, ENT_QUOTES, 'UTF-8'); // Escaped tourist name
$safeTranslatedRole = htmlspecialchars($translatedRole, ENT_QUOTES, 'UTF-8'); // Escaped role label

// Fetch live personal travel metrics for the vibrant KPI summary strip.
$upcomingCount = 0; // Active future reservations count
$completedCount = 0; // Completed tour count
$stampsCount = 0; // Heritage Passport stamps earned
$activeSitesCount = 0; // Active Ghanaian destinations count
try { // Query all 4 live summary numbers in a single SQL round trip for speed
    $kpiStmt = $pdo->prepare( // Batch upcoming, completed, stamps, and active site counts into 1 query
        "SELECT
            (SELECT COUNT(*) FROM bookings b INNER JOIN tour_slots ts ON ts.id = b.slot_id WHERE b.user_id = ? AND b.status IN ('pending','confirmed') AND TIMESTAMP(ts.tour_date, ts.start_time) > NOW()) AS upcoming_cnt,
            (SELECT COUNT(*) FROM bookings WHERE user_id = ? AND status = 'completed') AS completed_cnt,
            (SELECT COUNT(*) FROM stamps WHERE user_id = ?) AS stamps_cnt,
            (SELECT COUNT(*) FROM sites WHERE status = 'active') AS sites_cnt"
    );
    $kpiStmt->execute([$userId, $userId, $userId]); // Bind user ID for personal subqueries
    $kpiRow = $kpiStmt->fetch(PDO::FETCH_ASSOC) ?: []; // Fetch single aggregated row
    $upcomingCount = (int) ($kpiRow['upcoming_cnt'] ?? 0); // Read upcoming bookings count
    $completedCount = (int) ($kpiRow['completed_cnt'] ?? 0); // Read completed bookings count
    $stampsCount = (int) ($kpiRow['stamps_cnt'] ?? 0); // Read Heritage Passport stamps count
    $activeSitesCount = (int) ($kpiRow['sites_cnt'] ?? 0); // Read active destinations count
} catch (Throwable $e) { // Keep zeros gracefully on DB error
    error_log('Tourist dashboard stats error: ' . $e->getMessage()); // Log privately
}

// Load the shared website header and navigation.
require_once __DIR__ . '/../includes/header.php'; // Render shared header
?>

<style>
/* Vibrant Ghanaian editorial Tourist Dashboard styles. */
.dashboard-page { min-height: 75vh; padding: 12px 0 48px; } /* Outer vertical spacing */
.dashboard-container { width: 100%; max-width: 1180px; margin: 0 auto; } /* Centered editorial container */

/* Rich photographic welcome hero with emerald-obsidian gradient and Ghana flag bottom bar. */
.dashboard-welcome { position: relative; overflow: hidden; display: flex; flex-direction: column; justify-content: center; min-height: 290px; padding: 52px 56px; border-radius: 10px; background: linear-gradient(125deg, rgba(18, 16, 12, 0.88) 0%, rgba(20, 51, 36, 0.82) 58%, rgba(181, 72, 42, 0.72) 100%), url('/akwaaba/images/home/cc_hero.jpg') center/cover no-repeat; color: var(--paper, #f4ede1); box-shadow: 0 22px 48px rgba(18, 16, 12, 0.22); } /* Vivid photographic hero */
.dashboard-welcome::after { content: ''; position: absolute; left: 0; right: 0; bottom: 0; height: 6px; background: linear-gradient(90deg, #CE1126 0 33.3%, #FCD116 33.3% 66.6%, #006B3F 66.6% 100%); } /* Ghana flag accent bar */
.dashboard-eyebrow { margin: 0 0 14px; color: #FCD116; font-size: 11px; font-weight: 700; letter-spacing: 0.28em; text-transform: uppercase; } /* Vivid gold eyebrow */
.dashboard-welcome h1 { max-width: 760px; margin: 0 0 14px; color: #ffffff; font-family: var(--f-display); font-size: clamp(34px, 5vw, 54px); font-weight: 400; line-height: 1.08; } /* Editorial welcome title */
.dashboard-intro { max-width: 640px; margin: 0; color: #f2e8d6; font-size: 15px; line-height: 1.75; } /* Welcome copy */

/* Vivid 4-column live KPI metrics strip. */
.dash-kpi-strip { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 18px; margin-top: 24px; } /* 4-column live stats */
.dash-kpi-card { padding: 22px 24px; border-radius: 8px; background: var(--white, #ffffff); border: 1px solid var(--hairline); border-top: 4px solid var(--kpi-accent, #d9a227); box-shadow: 0 10px 26px rgba(18, 16, 12, 0.06); } /* Vibrant KPI tile */
.dash-kpi-card span { display: block; font-size: 11px; font-weight: 700; letter-spacing: 0.16em; text-transform: uppercase; color: var(--ink-muted); margin-bottom: 8px; } /* KPI label */
.dash-kpi-card strong { display: block; font-family: var(--f-display); font-size: 38px; font-weight: 600; color: var(--ink); line-height: 1; } /* KPI number */

/* Section headings. */
.dashboard-section { margin-top: 44px; } /* Space between sections */
.dashboard-section h2 { margin: 0 0 8px; color: var(--ink); font-family: var(--f-display); font-size: 32px; font-weight: 500; } /* Section headline */
.dashboard-heading-line { width: 64px; height: 4px; margin: 12px 0 24px; border-radius: 2px; background: linear-gradient(90deg, #CE1126, #FCD116, #006B3F); } /* Ghana tricolor rule */

/* Full-clickable vibrant 2x2 action cards grid. */
.dashboard-actions { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 22px; } /* 2-column action cards */
.dashboard-action-card { position: relative; display: flex; flex-direction: column; align-items: flex-start; min-height: 230px; padding: 30px; border: 1px solid var(--hairline); border-left: 5px solid var(--card-accent, #1f4a35); border-radius: 8px; background: linear-gradient(180deg, #ffffff 0%, #fbf7ef 100%); color: inherit; text-decoration: none; cursor: pointer; box-shadow: 0 10px 24px rgba(18, 16, 12, 0.06); transition: transform 0.22s ease, border-color 0.22s ease, box-shadow 0.22s ease; } /* Entire card is one clickable link */
.dashboard-action-card:hover { transform: translateY(-4px); border-color: var(--card-accent, #d9a227); box-shadow: 0 22px 44px rgba(18, 16, 12, 0.14); } /* Lift whole card on hover */
.dashboard-action-card:focus-visible { outline: 3px solid var(--gold); outline-offset: 4px; } /* Keyboard focus ring */
.dashboard-action-icon { display: flex; justify-content: center; align-items: center; width: 52px; height: 52px; margin-bottom: 20px; border-radius: 10px; background: var(--card-icon-bg, rgba(31, 74, 53, 0.12)); color: var(--card-accent, #1f4a35); transition: transform 0.22s ease; } /* Vivid icon medallion */
.dashboard-action-card:hover .dashboard-action-icon { transform: scale(1.08); } /* Pop icon on hover */
.dashboard-action-icon svg { width: 25px; height: 25px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; } /* Crisp stroke icons */
.dashboard-action-card h3 { margin: 0 0 10px; color: var(--ink); font-family: var(--f-display); font-size: 26px; font-weight: 600; } /* Card title */
.dashboard-action-card p { margin: 0 0 22px; color: var(--ink-soft); font-size: 14px; line-height: 1.7; } /* Card summary */
.dashboard-action-link { display: inline-flex; align-items: center; gap: 8px; margin-top: auto; color: var(--card-accent, #b5482a); font-size: 12px; font-weight: 700; letter-spacing: 0.14em; text-transform: uppercase; } /* Action CTA cue */
.dashboard-action-link span { font-size: 18px; transition: transform 0.2s ease; } /* Sliding arrow */
.dashboard-action-card:hover .dashboard-action-link span { transform: translateX(6px); } /* Slide arrow when hovering anywhere on card */

/* Account badge strip. */
.dashboard-account { display: flex; justify-content: space-between; align-items: center; gap: 25px; margin-top: 40px; padding: 26px 32px; border: 1px solid var(--hairline); border-radius: 8px; background: var(--white); box-shadow: 0 10px 24px rgba(18, 16, 12, 0.05); } /* Account strip */
.dashboard-account h2 { margin: 0 0 6px; color: var(--ink); font-family: var(--f-display); font-size: 26px; font-weight: 500; } /* Account title */
.dashboard-account-description { margin: 0; color: var(--ink-soft); font-size: 14px; } /* Account description */
.dashboard-role { display: flex; flex-direction: column; gap: 6px; min-width: 170px; padding: 14px 20px; border-left: 4px solid #006B3F; border-radius: 4px; background: var(--forest-soft); } /* Role badge */
.dashboard-role-label { color: var(--forest); font-size: 10px; font-weight: 700; letter-spacing: 0.16em; text-transform: uppercase; } /* Role eyebrow */
.dashboard-role-value { color: var(--ink); font-size: 15px; font-weight: 700; } /* Role text */

/* Responsive breakpoints. */
@media (max-width: 900px) { .dash-kpi-strip { grid-template-columns: repeat(2, minmax(0, 1fr)); } } /* 2-col stats on tablets */
@media (max-width: 768px) { .dashboard-welcome { padding: 36px 26px; } .dashboard-actions { grid-template-columns: 1fr; } .dashboard-account { flex-direction: column; align-items: flex-start; } .dashboard-role { width: 100%; } } /* Mobile stack */
@media (max-width: 520px) { .dash-kpi-strip { grid-template-columns: 1fr; } } /* Single-col stats on small phones */
</style>

<!-- Main Tourist Dashboard content wrapper. -->
<div class="dashboard-page">
    <div class="dashboard-container">

        <!-- Photographic welcome hero section. -->
        <section class="dashboard-welcome">
            <p class="dashboard-eyebrow"><?php echo ak360_t('dashboard_welcome_label'); // Welcome eyebrow ?></p>
            <h1><?php echo ak360_t('dashboard_welcome'); // Greeting prefix ?> <?php echo $safeUserName; ?>!</h1>
            <p class="dashboard-intro"><?php echo ak360_t('dashboard_description'); // Welcome intro ?></p>
        </section>

        <!-- Live travel metrics KPI bar. -->
        <section class="dash-kpi-strip" aria-label="Travel summary">
            <article class="dash-kpi-card" style="--kpi-accent: #006B3F;">
                <span><?php echo ak360_t('upcoming_heading'); // Upcoming Tours label ?></span>
                <strong><?php echo $upcomingCount; // Live upcoming reservations ?></strong>
            </article>
            <article class="dash-kpi-card" style="--kpi-accent: #d9a227;">
                <span><?php echo ak360_t('status_completed'); // Completed Tours label ?></span>
                <strong><?php echo $completedCount; // Live completed tours ?></strong>
            </article>
            <article class="dash-kpi-card" style="--kpi-accent: #CE1126;">
                <span><?php echo ak360_t('heritage_passport_label'); // Translated Heritage Passport label ?></span>
                <strong><?php echo $stampsCount; // Live Heritage Passport stamps ?></strong>
            </article>
            <article class="dash-kpi-card" style="--kpi-accent: #1f4a35;">
                <span><?php echo ak360_t('featured_destinations'); // Active Destinations label ?></span>
                <strong><?php echo $activeSitesCount; // Live active destinations ?></strong>
            </article>
        </section>

        <!-- Full-clickable quick-action cards (Preferences removed; entire card responds to click). -->
        <section class="dashboard-section">
            <h2><?php echo ak360_t('your_account'); // Quick actions title ?></h2>
            <div class="dashboard-heading-line"></div>

            <div class="dashboard-actions">
                <!-- Card 1: Explore Destinations & 3D Tours (entire card clickable). -->
                <a href="../explore_sites.php" class="dashboard-action-card" style="--card-accent: #006B3F; --card-icon-bg: rgba(0, 107, 63, 0.12);">
                    <div class="dashboard-action-icon">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                    </div>
                    <h3><?php echo ak360_t('explore_destinations'); // Explore Destinations heading ?></h3>
                    <p><?php echo ak360_t('dashboard_description'); // Explore summary ?></p>
                    <span class="dashboard-action-link"><?php echo ak360_t('explore_ghana'); // CTA label ?> <span aria-hidden="true">&rarr;</span></span>
                </a>

                <!-- Card 2: Book a Guided Tour (entire card clickable). -->
                <a href="../booking/book.php" class="dashboard-action-card" style="--card-accent: #d9a227; --card-icon-bg: rgba(217, 162, 39, 0.16);">
                    <div class="dashboard-action-icon">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 9a3 3 0 0 0 0 6v3h20v-3a3 3 0 0 1 0-6V6H2v3Z"/><path d="M13 6v2M13 11v2M13 16v2"/></svg>
                    </div>
                    <h3><?php echo ak360_t('book_a_tour'); // Book a Tour heading ?></h3>
                    <p><?php echo ak360_t('guides_description'); // Guided tours summary ?></p>
                    <span class="dashboard-action-link"><?php echo ak360_t('book_a_tour'); // CTA label ?> <span aria-hidden="true">&rarr;</span></span>
                </a>

                <!-- Card 3: My Bookings & QR Tickets (entire card clickable). -->
                <a href="../booking/my_bookings.php" class="dashboard-action-card" style="--card-accent: #CE1126; --card-icon-bg: rgba(206, 17, 38, 0.1);">
                    <div class="dashboard-action-icon">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                    </div>
                    <h3><?php echo ak360_t('my_bookings'); // My Bookings heading ?></h3>
                    <p><?php echo ak360_t('your_reservations'); // Reservations summary ?></p>
                    <span class="dashboard-action-link"><?php echo ak360_t('my_bookings'); // CTA label ?> <span aria-hidden="true">&rarr;</span></span>
                </a>

                <!-- Card 4: Experience Feed & Share Moments (entire card clickable). -->
                <a href="../feed/feed.php" class="dashboard-action-card" style="--card-accent: #1f4a35; --card-icon-bg: rgba(31, 74, 53, 0.14);">
                    <div class="dashboard-action-icon">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="3"/><path d="m10 8 6 4-6 4V8Z"/></svg>
                    </div>
                    <h3><?php echo ak360_t('share_experiences'); // Share Experiences heading ?></h3>
                    <p><?php echo ak360_t('share_description'); // Experience feed summary ?></p>
                    <span class="dashboard-action-link"><?php echo ak360_t('experiences'); // CTA label ?> <span aria-hidden="true">&rarr;</span></span>
                </a>
            </div>
        </section>

        <!-- Account summary strip. -->
        <section class="dashboard-account">
            <div>
                <h2><?php echo ak360_t('your_account'); // Account section title ?></h2>
                <p class="dashboard-account-description"><?php echo ak360_t('account_type'); // Account type label ?></p>
            </div>
            <div class="dashboard-role">
                <span class="dashboard-role-label"><?php echo ak360_t('account_type'); // Role label ?></span>
                <span class="dashboard-role-value"><?php echo $safeTranslatedRole; // Translated role ?></span>
            </div>
        </section>

    </div>
</div>

<?php
// Include the shared website footer.
require_once __DIR__ . '/../includes/footer.php'; // Render shared footer
?>

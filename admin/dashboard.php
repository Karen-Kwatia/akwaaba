<?php
// =====================================================
// AKWAABA 360
// ADMINISTRATOR DASHBOARD — VIBRANT FULL-CLICKABLE WORKSPACE
// =====================================================

// Load reusable authentication and PDO connection.
require_once __DIR__ . '/../includes/auth.php'; // Start session and load $pdo

// Allow only logged-in administrators to access this page.
requireRole(['admin'], '../auth/login.php'); // Enforce admin-only access

// Load central 4-language translation system.
require_once __DIR__ . '/../includes/language.php'; // Load ak360_t()

// Retrieve administrator name safely.
$userName = (string) ($_SESSION['user_name'] ?? ''); // Active admin display name
$safeUserName = htmlspecialchars($userName, ENT_QUOTES, 'UTF-8'); // Escaped admin name

// Fetch live platform-wide KPI stats for the top metrics strip.
$statUsers = 0; // Total registered users
$statSites = 0; // Total active tourist sites
$statBookings = 0; // Total tour reservations
$statPendingMod = 0; // Pending Experience Feed uploads awaiting moderation
try { // Query all 4 live platform KPIs in a single SQL round trip for speed
    $kpiRow = $pdo->query( // Aggregate users, active sites, bookings, and pending posts in 1 query
        "SELECT
            (SELECT COUNT(*) FROM users) AS u_cnt,
            (SELECT COUNT(*) FROM sites WHERE status = 'active') AS s_cnt,
            (SELECT COUNT(*) FROM bookings) AS b_cnt,
            (SELECT COUNT(*) FROM posts WHERE status = 'pending') AS p_cnt"
    )->fetch(PDO::FETCH_ASSOC) ?: []; // Fetch aggregated row
    $statUsers = (int) ($kpiRow['u_cnt'] ?? 0); // Total users count
    $statSites = (int) ($kpiRow['s_cnt'] ?? 0); // Active sites count
    $statBookings = (int) ($kpiRow['b_cnt'] ?? 0); // Total bookings count
    $statPendingMod = (int) ($kpiRow['p_cnt'] ?? 0); // Pending moderation posts count
} catch (Throwable $e) { // Keep default zeros on error
    error_log('Admin dashboard stats error: ' . $e->getMessage()); // Log privately
}

// Include shared website header and navigation.
require_once __DIR__ . '/../includes/header.php'; // Render shared header
?>

<style>
/* Vibrant Ghanaian editorial Admin Dashboard styles. */
.admin-dashboard { min-height: 75vh; padding: 12px 0 48px; } /* Outer spacing */
.admin-container { width: 100%; max-width: 1180px; margin: 0 auto; } /* Centered editorial container */

/* Rich photographic welcome hero with warm savannah sunset overlay and Ghana flag bottom bar. */
.admin-welcome { position: relative; overflow: hidden; display: flex; flex-direction: column; justify-content: center; min-height: 290px; padding: 52px 56px; border-radius: 10px; background: linear-gradient(125deg, rgba(18, 16, 12, 0.9) 0%, rgba(122, 34, 22, 0.78) 55%, rgba(20, 51, 36, 0.84) 100%), url('/akwaaba/images/panoramas/mole-escarpment-360.jpg') center/cover no-repeat; color: var(--paper); box-shadow: 0 22px 48px rgba(18, 16, 12, 0.22); } /* Vivid photographic admin hero */
.admin-welcome::after { content: ''; position: absolute; left: 0; right: 0; bottom: 0; height: 6px; background: linear-gradient(90deg, #CE1126 0 33.3%, #FCD116 33.3% 66.6%, #006B3F 66.6% 100%); } /* Ghana flag bottom stripe */
.admin-eyebrow { margin: 0 0 14px; color: #FCD116; font-size: 11px; font-weight: 700; letter-spacing: 0.28em; text-transform: uppercase; } /* Gold eyebrow */
.admin-welcome h1 { max-width: 760px; margin: 0 0 14px; color: #ffffff; font-family: var(--f-display); font-size: clamp(34px, 5vw, 54px); font-weight: 400; line-height: 1.08; } /* Editorial title */
.admin-welcome-description { max-width: 650px; margin: 0; color: #f2e8d6; font-size: 15px; line-height: 1.75; } /* Admin subtitle */

/* Vivid 4-column KPI summary strip. */
.admin-kpi-strip { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 18px; margin-top: 24px; } /* 4-column live metrics */
.admin-kpi-card { padding: 22px 24px; border-radius: 8px; background: #ffffff; border: 1px solid var(--hairline); border-top: 4px solid var(--kpi-accent, #d9a227); box-shadow: 0 10px 26px rgba(18, 16, 12, 0.06); } /* KPI tile */
.admin-kpi-card span { display: block; font-size: 11px; font-weight: 700; letter-spacing: 0.16em; text-transform: uppercase; color: var(--ink-muted); margin-bottom: 8px; } /* Metric label */
.admin-kpi-card strong { display: block; font-family: var(--f-display); font-size: 38px; font-weight: 600; color: var(--ink); line-height: 1; } /* Metric number */

/* Management section heading. */
.admin-section { margin-top: 44px; } /* Section vertical spacing */
.admin-section-heading { margin: 0 0 8px; color: var(--ink); font-family: var(--f-display); font-size: 32px; font-weight: 500; } /* Section headline */
.admin-section-description { margin: 0; color: var(--ink-soft); font-size: 14px; line-height: 1.7; } /* Section subtitle */
.admin-heading-line { width: 64px; height: 4px; margin: 14px 0 24px; border-radius: 2px; background: linear-gradient(90deg, #CE1126, #FCD116, #006B3F); } /* Ghana tricolor rule */

/* Full-clickable vibrant 2x2 management cards grid. */
.admin-management-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 22px; } /* 2-column management grid */
.admin-management-card { display: flex; flex-direction: column; align-items: flex-start; min-height: 225px; padding: 30px; border: 1px solid var(--hairline); border-left: 5px solid var(--card-accent, #1f4a35); border-radius: 8px; background: linear-gradient(180deg, #ffffff 0%, #fbf7ef 100%); color: inherit; text-decoration: none; cursor: pointer; box-shadow: 0 10px 24px rgba(18, 16, 12, 0.06); transition: transform 0.22s ease, border-color 0.22s ease, box-shadow 0.22s ease; } /* Entire card clickable */
.admin-management-card:hover { transform: translateY(-4px); border-color: var(--card-accent, #d9a227); box-shadow: 0 22px 44px rgba(18, 16, 12, 0.14); } /* Lift whole card on hover */
.admin-management-card:focus-visible { outline: 3px solid var(--gold); outline-offset: 4px; } /* Accessible focus outline */
.admin-card-icon { display: flex; justify-content: center; align-items: center; width: 52px; height: 52px; margin-bottom: 20px; border-radius: 10px; background: var(--card-icon-bg, rgba(217, 162, 39, 0.14)); color: var(--card-accent, #1f4a35); transition: transform 0.22s ease; } /* Vivid icon badge */
.admin-management-card:hover .admin-card-icon { transform: scale(1.08); } /* Pop icon on hover */
.admin-card-icon svg { width: 25px; height: 25px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; } /* Crisp icons */
.admin-management-card h3 { margin: 0 0 10px; color: var(--ink); font-family: var(--f-display); font-size: 26px; font-weight: 600; } /* Card headline */
.admin-management-card p { margin: 0 0 18px; color: var(--ink-soft); font-size: 14px; line-height: 1.75; } /* Card description */
.admin-card-cta { display: inline-flex; align-items: center; gap: 8px; margin-top: auto; color: var(--card-accent, #1f4a35); font-size: 12px; font-weight: 700; letter-spacing: 0.14em; text-transform: uppercase; } /* Action cue */
.admin-card-cta span { font-size: 18px; transition: transform 0.2s ease; } /* Sliding arrow */
.admin-management-card:hover .admin-card-cta span { transform: translateX(6px); } /* Slide arrow on hover */

/* Account badge strip. */
.admin-account-panel { display: flex; align-items: center; justify-content: space-between; gap: 25px; margin-top: 40px; padding: 26px 32px; border: 1px solid var(--hairline); border-radius: 8px; background: #ffffff; box-shadow: 0 10px 24px rgba(18, 16, 12, 0.05); } /* Account strip */
.admin-account-panel h2 { margin: 0 0 6px; color: var(--ink); font-family: var(--f-display); font-size: 26px; font-weight: 500; } /* Account title */
.admin-account-description { margin: 0; color: var(--ink-soft); font-size: 14px; } /* Account description */
.admin-role-display { display: flex; flex-direction: column; gap: 6px; min-width: 170px; padding: 14px 20px; border-left: 4px solid #CE1126; border-radius: 4px; background: var(--clay-soft); } /* Role badge */
.admin-role-label { color: #9c2b1a; font-size: 10px; font-weight: 700; letter-spacing: 0.16em; text-transform: uppercase; } /* Role eyebrow */
.admin-role-value { color: var(--ink); font-size: 15px; font-weight: 700; } /* Role text */

/* Responsive breakpoints. */
@media (max-width: 900px) { .admin-kpi-strip { grid-template-columns: repeat(2, minmax(0, 1fr)); } } /* 2-col stats on tablets */
@media (max-width: 768px) { .admin-welcome { padding: 36px 26px; } .admin-management-grid { grid-template-columns: 1fr; } .admin-account-panel { flex-direction: column; align-items: flex-start; } .admin-role-display { width: 100%; } } /* Mobile stack */
@media (max-width: 520px) { .admin-kpi-strip { grid-template-columns: 1fr; } } /* Single-col stats on phones */
</style>

<!-- Main Admin Dashboard content wrapper. -->
<div class="admin-dashboard">
    <div class="admin-container">

        <!-- Photographic administrator welcome hero. -->
        <section class="admin-welcome">
            <p class="admin-eyebrow"><?php echo ak360_t('admin_dashboard_title'); // Admin eyebrow ?></p>
            <h1><?php echo ak360_t('admin_welcome'); // Admin greeting ?> <?php echo $safeUserName; ?>!</h1>
            <p class="admin-welcome-description"><?php echo ak360_t('admin_description'); // Admin description ?></p>
        </section>

        <!-- Live Platform KPI metrics strip. -->
        <section class="admin-kpi-strip" aria-label="Platform overview">
            <article class="admin-kpi-card" style="--kpi-accent: #1f4a35;">
                <span><?php echo ak360_t('user_management'); // Users metric label ?></span>
                <strong><?php echo number_format($statUsers); // Total users count ?></strong>
            </article>
            <article class="admin-kpi-card" style="--kpi-accent: #006B3F;">
                <span><?php echo ak360_t('featured_destinations'); // Active sites label ?></span>
                <strong><?php echo number_format($statSites); // Total active sites ?></strong>
            </article>
            <article class="admin-kpi-card" style="--kpi-accent: #d9a227;">
                <span><?php echo ak360_t('stat_total_bookings'); // Total bookings label ?></span>
                <strong><?php echo number_format($statBookings); // Total bookings count ?></strong>
            </article>
            <article class="admin-kpi-card" style="--kpi-accent: #CE1126;">
                <span><?php echo ak360_t('status_pending'); // Pending moderation label ?></span>
                <strong><?php echo number_format($statPendingMod); // Pending videos count ?></strong>
            </article>
        </section>

        <!-- Full-clickable Platform Management cards (Preferences section removed). -->
        <section class="admin-section">
            <h2 class="admin-section-heading"><?php echo ak360_t('platform_management'); // Management heading ?></h2>
            <p class="admin-section-description"><?php echo ak360_t('admin_workspace_desc'); // Management subtitle ?></p>
            <div class="admin-heading-line"></div>

            <div class="admin-management-grid">
                <!-- Card 1: User Management (entire card clickable). -->
                <a href="users.php" class="admin-management-card" style="--card-accent: #1f4a35; --card-icon-bg: rgba(31, 74, 53, 0.12);" aria-label="<?php echo ak360_t('user_management'); ?>">
                    <div class="admin-card-icon">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M20 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    </div>
                    <h3><?php echo ak360_t('user_management'); // User Management title ?></h3>
                    <p><?php echo ak360_t('user_management_desc'); // User Management summary ?></p>
                    <span class="admin-card-cta"><?php echo ak360_t('user_management'); // CTA label ?> <span aria-hidden="true">&rarr;</span></span>
                </a>

                <!-- Card 2: Destination Management (entire card clickable). -->
                <a href="destinations.php" class="admin-management-card" style="--card-accent: #006B3F; --card-icon-bg: rgba(0, 107, 63, 0.12);" aria-label="<?php echo ak360_t('destination_management'); ?>">
                    <div class="admin-card-icon">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                    </div>
                    <h3><?php echo ak360_t('destination_management'); // Destination Management title ?></h3>
                    <p><?php echo ak360_t('destination_management_desc'); // Destination Management summary ?></p>
                    <span class="admin-card-cta"><?php echo ak360_t('destination_management'); // CTA label ?> <span aria-hidden="true">&rarr;</span></span>
                </a>

                <!-- Card 3: Booking Oversight (entire card clickable). -->
                <a href="bookings.php" class="admin-management-card" style="--card-accent: #d9a227; --card-icon-bg: rgba(217, 162, 39, 0.16);" aria-label="<?php echo ak360_t('booking_oversight'); ?>">
                    <div class="admin-card-icon">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/></svg>
                    </div>
                    <h3><?php echo ak360_t('booking_oversight'); // Booking Oversight title ?></h3>
                    <p><?php echo ak360_t('booking_oversight_desc'); // Booking Oversight summary ?></p>
                    <span class="admin-card-cta"><?php echo ak360_t('booking_oversight'); // CTA label ?> <span aria-hidden="true">&rarr;</span></span>
                </a>

                <!-- Card 4: Experience Moderation (entire card clickable). -->
                <a href="experience_moderation.php" class="admin-management-card" style="--card-accent: #CE1126; --card-icon-bg: rgba(206, 17, 38, 0.1);" aria-label="<?php echo ak360_t('experience_moderation'); ?>">
                    <div class="admin-card-icon">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M7 8h10M7 12h10M7 16h6"/></svg>
                    </div>
                    <h3><?php echo ak360_t('experience_moderation'); // Experience Moderation title ?></h3>
                    <p><?php echo ak360_t('experience_moderation_desc'); // Experience Moderation summary ?></p>
                    <span class="admin-card-cta"><?php echo ak360_t('experience_moderation'); // CTA label ?> <span aria-hidden="true">&rarr;</span></span>
                </a>
            </div>
        </section>

        <!-- Administrator account role panel. -->
        <section class="admin-account-panel">
            <div>
                <h2><?php echo ak360_t('administrator_account'); // Admin account heading ?></h2>
                <p class="admin-account-description"><?php echo ak360_t('administrator_account_desc'); // Admin account summary ?></p>
            </div>
            <div class="admin-role-display">
                <span class="admin-role-label"><?php echo ak360_t('account_type'); // Role label ?></span>
                <span class="admin-role-value"><?php echo ak360_t('role_admin'); // Translated Admin role ?></span>
            </div>
        </section>

    </div>
</div>

<?php
// Include the shared website footer.
require_once __DIR__ . '/../includes/footer.php'; // Render shared footer
?>

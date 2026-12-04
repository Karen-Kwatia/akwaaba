<?php
// =====================================================
// AKWAABA 360
// TOUR GUIDE DASHBOARD — VIBRANT FULL-CLICKABLE WORKSPACE
// =====================================================

// Load reusable authentication and PDO connection.
require_once __DIR__ . '/../includes/auth.php'; // Start session and load $pdo

// Allow only logged-in guides to access this dashboard.
requireRole(['guide'], '../auth/login.php'); // Enforce guide-only access

// Load central 4-language translation system.
require_once __DIR__ . '/../includes/language.php'; // Load ak360_t() and $languageTranslations

// Retrieve guide identity and translated role label.
$userId = (int) ($_SESSION['user_id'] ?? 0); // Active guide's user ID
$userRole = strtolower($_SESSION['user_role'] ?? 'guide'); // Role slug
$userName = (string) ($_SESSION['user_name'] ?? ''); // Guide full name
$roleTranslationKey = 'role_' . $userRole; // Role translation key
$translatedRole = $languageTranslations[$currentLanguage][$roleTranslationKey]
    ?? $languageTranslations['en'][$roleTranslationKey]
    ?? ucfirst($userRole);

$safeUserName = htmlspecialchars($userName, ENT_QUOTES, 'UTF-8'); // Escaped guide name
$safeTranslatedRole = htmlspecialchars($translatedRole, ENT_QUOTES, 'UTF-8'); // Escaped role label

// Fetch live guide metrics (assigned site, upcoming sessions, booked guests, group inquiries).
$assignedSiteName = '—'; // Assigned destination display name
$upcomingSlotsCount = 0; // Upcoming scheduled sessions count
$activeGuestsCount = 0; // Total active booked visitors across guide's sessions
$pendingInquiriesCount = 0; // Pending group/excursion contact inquiries
try { // Load guide KPIs safely
    $gStmt = $pdo->prepare("SELECT g.id, s.name AS site_name FROM guides g LEFT JOIN sites s ON s.id = g.site_id WHERE g.user_id = ? LIMIT 1"); // Lookup guide record
    $gStmt->execute([$userId]); // Bind user ID
    $gRow = $gStmt->fetch(PDO::FETCH_ASSOC); // Fetch guide row
    if ($gRow) { // Compute guide KPIs when profile exists
        $gId = (int) $gRow['id']; // Guide ID
        $assignedSiteName = (string) ($gRow['site_name'] ?? '—'); // Assigned site name

        $s1 = $pdo->prepare("SELECT COUNT(*) FROM tour_slots WHERE guide_id = ? AND TIMESTAMP(tour_date, start_time) > NOW()"); // Upcoming sessions count
        $s1->execute([$gId]); // Bind guide ID
        $upcomingSlotsCount = (int) $s1->fetchColumn(); // Read session count

        $s2 = $pdo->prepare("SELECT COALESCE(SUM(b.num_people), 0) FROM bookings b INNER JOIN tour_slots ts ON ts.id = b.slot_id WHERE ts.guide_id = ? AND b.status IN ('pending','confirmed')"); // Active guests count
        $s2->execute([$gId]); // Bind guide ID
        $activeGuestsCount = (int) $s2->fetchColumn(); // Read guest count

        // Check guide_inquiries count safely once table is present.
        try { // Guard against missing table before migration
            $s3 = $pdo->prepare("SELECT COUNT(*) FROM guide_inquiries WHERE guide_id = ? AND status = 'pending'"); // Pending excursion inquiries
            $s3->execute([$gId]); // Bind guide ID
            $pendingInquiriesCount = (int) $s3->fetchColumn(); // Read inquiry count
        } catch (Throwable $ignore) { // Ignore if table not yet created
            $pendingInquiriesCount = 0; // Default zero
        }
    }
} catch (Throwable $e) { // Keep default KPIs cleanly on error
    error_log('Guide dashboard stats error: ' . $e->getMessage()); // Log privately
}

// Load shared website header and navigation.
require_once __DIR__ . '/../includes/header.php'; // Render shared header
?>

<style>
/* Vibrant Ghanaian editorial Guide Dashboard styles. */
.guide-dashboard { min-height: 75vh; padding: 12px 0 48px; } /* Outer spacing */
.guide-container { width: 100%; max-width: 1180px; margin: 0 auto; } /* Centered editorial container */

/* Rich photographic welcome banner with emerald rainforest overlay and Ghana flag bottom bar. */
.guide-welcome { position: relative; overflow: hidden; display: flex; flex-direction: column; justify-content: center; min-height: 290px; padding: 52px 56px; border-radius: 10px; background: linear-gradient(125deg, rgba(18, 16, 12, 0.86) 0%, rgba(0, 107, 63, 0.78) 60%, rgba(217, 162, 39, 0.52) 100%), url('/akwaaba/images/panoramas/kakum-canopy-bridge-360.jpg') center/cover no-repeat; color: var(--paper); box-shadow: 0 22px 48px rgba(18, 16, 12, 0.22); } /* Vivid photographic guide hero */
.guide-welcome::after { content: ''; position: absolute; left: 0; right: 0; bottom: 0; height: 6px; background: linear-gradient(90deg, #CE1126 0 33.3%, #FCD116 33.3% 66.6%, #006B3F 66.6% 100%); } /* Ghana flag accent bar */
.guide-eyebrow { margin: 0 0 14px; color: #FCD116; font-size: 11px; font-weight: 700; letter-spacing: 0.28em; text-transform: uppercase; } /* Gold eyebrow */
.guide-welcome h1 { max-width: 760px; margin: 0 0 14px; color: #ffffff; font-family: var(--f-display); font-size: clamp(34px, 5vw, 54px); font-weight: 400; line-height: 1.08; } /* Display greeting */
.guide-welcome-description { max-width: 640px; margin: 0; color: #f2e8d6; font-size: 15px; line-height: 1.75; } /* Guide subtitle */

/* Vivid 4-column KPI strip. */
.guide-kpi-strip { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 18px; margin-top: 24px; } /* 4-column stats */
.guide-kpi-card { padding: 22px 24px; border-radius: 8px; background: #ffffff; border: 1px solid var(--hairline); border-top: 4px solid var(--kpi-accent, #006B3F); box-shadow: 0 10px 26px rgba(18, 16, 12, 0.06); } /* KPI tile */
.guide-kpi-card span { display: block; font-size: 11px; font-weight: 700; letter-spacing: 0.16em; text-transform: uppercase; color: var(--ink-muted); margin-bottom: 8px; } /* KPI label */
.guide-kpi-card strong { display: block; font-family: var(--f-display); font-size: 32px; font-weight: 600; color: var(--ink); line-height: 1.1; } /* KPI metric */

/* Workspace cards section. */
.guide-section { margin-top: 44px; } /* Section spacing */
.guide-section-heading { margin: 0 0 8px; color: var(--ink); font-family: var(--f-display); font-size: 32px; font-weight: 500; } /* Section headline */
.guide-heading-line { width: 64px; height: 4px; margin: 12px 0 24px; border-radius: 2px; background: linear-gradient(90deg, #CE1126, #FCD116, #006B3F); } /* Ghana tricolor rule */

/* Full-clickable vibrant guide workspace cards. */
.guide-information-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 22px; } /* 2-column grid */
.guide-information-card { display: flex; flex-direction: column; align-items: flex-start; min-height: 230px; padding: 30px; border: 1px solid var(--hairline); border-left: 5px solid var(--card-accent, #006B3F); border-radius: 8px; background: linear-gradient(180deg, #ffffff 0%, #fbf7ef 100%); color: inherit; text-decoration: none; cursor: pointer; box-shadow: 0 10px 24px rgba(18, 16, 12, 0.06); transition: transform 0.22s ease, border-color 0.22s ease, box-shadow 0.22s ease; } /* Entire card clickable */
.guide-information-card:hover { transform: translateY(-4px); border-color: var(--card-accent, #d9a227); box-shadow: 0 22px 44px rgba(18, 16, 12, 0.14); } /* Hover lift */
.guide-card-icon { display: flex; align-items: center; justify-content: center; width: 52px; height: 52px; margin-bottom: 20px; border-radius: 10px; background: var(--card-icon-bg, rgba(0, 107, 63, 0.12)); color: var(--card-accent, #006B3F); transition: transform 0.22s ease; } /* Vivid icon box */
.guide-information-card:hover .guide-card-icon { transform: scale(1.08); } /* Pop icon on hover */
.guide-card-icon svg { width: 25px; height: 25px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; } /* Crisp icons */
.guide-information-card h3 { margin: 0 0 10px; color: var(--ink); font-family: var(--f-display); font-size: 26px; font-weight: 600; } /* Card title */
.guide-information-card p { margin: 0 0 20px; color: var(--ink-soft); font-size: 14px; line-height: 1.75; } /* Card summary */
.guide-card-cta { display: inline-flex; align-items: center; gap: 8px; margin-top: auto; color: var(--card-accent, #006B3F); font-size: 12px; font-weight: 700; letter-spacing: 0.14em; text-transform: uppercase; } /* Action link cue */
.guide-card-cta span { font-size: 18px; transition: transform 0.2s ease; } /* Sliding arrow */
.guide-information-card:hover .guide-card-cta span { transform: translateX(6px); } /* Slide arrow on card hover */

/* Account badge strip. */
.guide-account-panel { display: flex; align-items: center; justify-content: space-between; gap: 25px; margin-top: 40px; padding: 26px 32px; border: 1px solid var(--hairline); border-radius: 8px; background: #ffffff; box-shadow: 0 10px 24px rgba(18, 16, 12, 0.05); } /* Account strip */
.guide-account-heading { margin: 0 0 6px; color: var(--ink); font-family: var(--f-display); font-size: 26px; font-weight: 500; } /* Account heading */
.guide-account-description { margin: 0; color: var(--ink-soft); font-size: 14px; } /* Account description */
.guide-role-display { display: flex; flex-direction: column; gap: 6px; min-width: 170px; padding: 14px 20px; border-left: 4px solid #d9a227; border-radius: 4px; background: var(--gold-soft); } /* Role badge */
.guide-role-label { color: #7c5607; font-size: 10px; font-weight: 700; letter-spacing: 0.16em; text-transform: uppercase; } /* Role eyebrow */
.guide-role-value { color: var(--ink); font-size: 15px; font-weight: 700; } /* Role label */

/* Responsive breakpoints. */
@media (max-width: 900px) { .guide-kpi-strip { grid-template-columns: repeat(2, minmax(0, 1fr)); } } /* 2-col KPIs on tablets */
@media (max-width: 768px) { .guide-welcome { padding: 36px 26px; } .guide-information-grid { grid-template-columns: 1fr; } .guide-account-panel { flex-direction: column; align-items: flex-start; } .guide-role-display { width: 100%; } } /* Mobile stack */
@media (max-width: 520px) { .guide-kpi-strip { grid-template-columns: 1fr; } } /* Single-col KPIs on phones */
</style>

<!-- Main Guide Dashboard content wrapper. -->
<div class="guide-dashboard">
    <div class="guide-container">

        <!-- Photographic welcome banner. -->
        <section class="guide-welcome">
            <p class="guide-eyebrow"><?php echo ak360_t('guide_dashboard_title'); // Guide eyebrow ?></p>
            <h1><?php echo ak360_t('guide_welcome'); // Guide greeting ?> <?php echo $safeUserName; ?>!</h1>
            <p class="guide-welcome-description"><?php echo ak360_t('guide_welcome_desc'); // Guide subtitle ?></p>
        </section>

        <!-- Live Guide KPI metrics strip. -->
        <section class="guide-kpi-strip" aria-label="Guide summary">
            <article class="guide-kpi-card" style="--kpi-accent: #006B3F;">
                <span><?php echo ak360_t('label_site'); // Assigned Site label ?></span>
                <strong><?php echo htmlspecialchars($assignedSiteName, ENT_QUOTES, 'UTF-8'); // Site name ?></strong>
            </article>
            <article class="guide-kpi-card" style="--kpi-accent: #d9a227;">
                <span><?php echo ak360_t('upcoming_heading'); // Upcoming Sessions label ?></span>
                <strong><?php echo $upcomingSlotsCount; // Upcoming slot count ?></strong>
            </article>
            <article class="guide-kpi-card" style="--kpi-accent: #1f4a35;">
                <span><?php echo ak360_t('label_people'); // Booked Guests label ?></span>
                <strong><?php echo $activeGuestsCount; // Active booked guests ?></strong>
            </article>
            <article class="guide-kpi-card" style="--kpi-accent: #CE1126;">
                <span><?php echo ak360_t('group_requests_label'); // Translated Group Requests label ?></span>
                <strong><?php echo $pendingInquiriesCount; // Pending excursion requests ?></strong>
            </article>
        </section>

        <!-- Full-clickable Guide workspace cards (Preferences section removed). -->
        <section class="guide-section">
            <h2 class="guide-section-heading"><?php echo ak360_t('guide_workspace_title'); // Workspace heading ?></h2>
            <div class="guide-heading-line"></div>

            <div class="guide-information-grid">
                <!-- Card 1: Guide Activities, Schedule & Group Excursion Inquiries (entire card clickable). -->
                <a href="activities.php" class="guide-information-card" style="--card-accent: #006B3F; --card-icon-bg: rgba(0, 107, 63, 0.12);" aria-label="<?php echo ak360_t('guide_activities_title'); ?>">
                    <div class="guide-card-icon">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m15.5 8.5-2.2 4.8-4.8 2.2 2.2-4.8 4.8-2.2Z"/></svg>
                    </div>
                    <h3><?php echo ak360_t('guide_activities_title'); // Guide Activities heading ?></h3>
                    <p><?php echo ak360_t('guide_activities_desc'); // Guide Activities summary ?></p>
                    <span class="guide-card-cta"><?php echo ak360_t('guide_activities_title'); // CTA label ?> <span aria-hidden="true">&rarr;</span></span>
                </a>

                <!-- Card 2: Professional Profile & Languages (entire card clickable). -->
                <a href="profile.php" class="guide-information-card" style="--card-accent: #d9a227; --card-icon-bg: rgba(217, 162, 39, 0.16);" aria-label="<?php echo ak360_t('professional_profile'); ?>">
                    <div class="guide-card-icon">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                    </div>
                    <h3><?php echo ak360_t('professional_profile'); // Professional Profile heading ?></h3>
                    <p><?php echo ak360_t('guide_profile_desc'); // Profile summary ?></p>
                    <span class="guide-card-cta"><?php echo ak360_t('professional_profile'); // CTA label ?> <span aria-hidden="true">&rarr;</span></span>
                </a>
            </div>
        </section>

        <!-- Guide account role summary panel. -->
        <section class="guide-account-panel">
            <div>
                <h2 class="guide-account-heading"><?php echo ak360_t('guide_account_role'); // Account role heading ?></h2>
                <p class="guide-account-description"><?php echo ak360_t('guide_account_desc'); // Account role summary ?></p>
            </div>
            <div class="guide-role-display">
                <span class="guide-role-label"><?php echo ak360_t('guide_account_role'); // Role label ?></span>
                <span class="guide-role-value"><?php echo $safeTranslatedRole; // Translated role ?></span>
            </div>
        </section>

    </div>
</div>

<?php
// Include the shared website footer.
require_once __DIR__ . '/../includes/footer.php'; // Render shared footer
?>

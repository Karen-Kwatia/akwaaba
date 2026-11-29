<?php
// =====================================================
// AKWAABA 360
// TOURIST DASHBOARD
// =====================================================

// Load the authentication system and restore the user's session.
require_once __DIR__ . '/../includes/auth.php';

// Make sure only logged-in users can access this dashboard.
requireLogin('login.php');

// Redirect admins and guides to their own dashboards.
$currentRole = strtolower($_SESSION['user_role'] ?? 'tourist'); // Normalize the logged-in user's role to lowercase
if ($currentRole === 'admin') { // Check whether the user is an administrator
    header('Location: ../admin/dashboard.php'); // Redirect administrators to the Admin Dashboard
    exit; // Stop executing the tourist dashboard script
}
if ($currentRole === 'guide') { // Check whether the user is a tour guide
    header('Location: ../guide/dashboard.php'); // Redirect tour guides to the Guide Dashboard
    exit; // Stop executing the tourist dashboard script
}

// Load the central language translation system.
require_once __DIR__ . '/../includes/language.php';

// =====================================================
// RETRIEVE USER ACCOUNT INFORMATION
// =====================================================

// Get the user's account role from the session.
$userRole = strtolower($_SESSION['user_role'] ?? 'tourist');

// Get the logged-in user's name safely.
$userName = $_SESSION['user_name'] ?? '';

// Build the translation key for the user's role.
$roleTranslationKey = 'role_' . $userRole;

// Translate the user's role.
// Fall back to English if the selected language has no translation.
$translatedRole = $languageTranslations[$currentLanguage][$roleTranslationKey]
    ?? $languageTranslations['en'][$roleTranslationKey]
    ?? ucfirst($userRole);

// Escape the user's name before displaying it.
$safeUserName = htmlspecialchars(
    $userName,
    ENT_QUOTES,
    'UTF-8'
);

// Escape the translated role.
$safeTranslatedRole = htmlspecialchars(
    $translatedRole,
    ENT_QUOTES,
    'UTF-8'
);

// =====================================================
// LOAD THE SHARED WEBSITE HEADER
// =====================================================

require_once __DIR__ . '/../includes/header.php';
?>

<style>

/* =====================================================
   TOURIST DASHBOARD
   ===================================================== */

/* Main dashboard background and spacing. */
.dashboard-page { /* Begin rules for .dashboard-page */
    min-height: 75vh; /* Ensure minimum height of 75vh */
    padding: 12px 0 40px; /* Set inner padding to 12px 0 40px */
    background: transparent; /* Set background fill to transparent */
}

/* Keep dashboard content centred. */
.dashboard-container { /* Begin rules for .dashboard-container */
    width: 100%; /* Set width to 100% */
    max-width: 1160px; /* Constrain maximum width to 1160px */
    margin: 0 auto; /* Set outer margin spacing to 0 auto */
}

/* =====================================================
   WELCOME SECTION
   ===================================================== */

.dashboard-welcome { /* Begin rules for .dashboard-welcome */
    position: relative; /* Set positioning context to relative */
    overflow: hidden; /* Control content overflow (hidden) */
    display: flex; /* Set layout display mode to flex */
    flex-direction: column; /* Arrange flex items along column axis */
    justify-content: center; /* Distribute items along main axis (center) */
    min-height: 300px; /* Ensure minimum height of 300px */
    padding: 55px 60px; /* Set inner padding to 55px 60px */
    border-radius: 8px; /* Round corners by 8px */
    background: linear-gradient(135deg, var(--night, #12100c) 0%, var(--night-soft, #1d1a14) 100%); /* Set background fill to linear-gradient(135deg, var(--night, #12100c) 0%, var(--night-soft, #1d1a14) 100%) */
    color: var(--paper, #f4ede1); /* Set foreground text color to var(--paper, #f4ede1) */
}

/* Decorative circle in the welcome section. */
.dashboard-welcome::after { /* Begin rules for .dashboard-welcome::after */
    content: ""; /* Insert pseudo-element content ("") */
    position: absolute; /* Set positioning context to absolute */
    right: -95px; /* Offset from right edge by -95px */
    bottom: -180px; /* Offset from bottom edge by -180px */
    width: 390px; /* Set width to 390px */
    height: 390px; /* Set height to 390px */
    border: 1px solid rgba(217, 162, 39, 0.28); /* Draw border (1px solid rgba(217, 162, 39, 0.28)) */
    border-radius: 50%; /* Round corners by 50% */
    pointer-events: none; /* Disable pointer hit-testing (none) */
}

/* Second decorative circle. */
.dashboard-welcome::before { /* Begin rules for .dashboard-welcome::before */
    content: ""; /* Insert pseudo-element content ("") */
    position: absolute; /* Set positioning context to absolute */
    right: 10px; /* Offset from right edge by 10px */
    bottom: -130px; /* Offset from bottom edge by -130px */
    width: 260px; /* Set width to 260px */
    height: 260px; /* Set height to 260px */
    border: 1px solid rgba(244, 237, 225, 0.09); /* Draw border (1px solid rgba(244, 237, 225, 0.09)) */
    border-radius: 50%; /* Round corners by 50% */
    pointer-events: none; /* Disable pointer hit-testing (none) */
}

/* Small welcome section label. */
.dashboard-eyebrow { /* Begin rules for .dashboard-eyebrow */
    position: relative; /* Set positioning context to relative */
    z-index: 1; /* Set stacking layer to 1 */
    margin: 0 0 18px; /* Set outer margin spacing to 0 0 18px */
    color: var(--gold, #d9a227); /* Set foreground text color to var(--gold, #d9a227) */
    font-family: var(--f-body, 'Jost', sans-serif); /* Use font family var(--f-body, 'Jost', sans-serif) */
    font-size: 12px; /* Set text size to 12px */
    font-weight: 600; /* Set font weight to 600 */
    letter-spacing: 2.5px; /* Adjust letter spacing to 2.5px */
    text-transform: uppercase; /* Transform text casing to uppercase */
}

/* Main welcome heading. */
.dashboard-welcome h1 { /* Begin rules for .dashboard-welcome h1 */
    position: relative; /* Set positioning context to relative */
    z-index: 1; /* Set stacking layer to 1 */
    max-width: 750px; /* Constrain maximum width to 750px */
    margin: 0 0 18px; /* Set outer margin spacing to 0 0 18px */
    color: var(--white, #ffffff); /* Set foreground text color to var(--white, #ffffff) */
    font-family: var(--f-display, 'Cormorant Garamond', Georgia, serif); /* Use font family var(--f-display, 'Cormorant Garamond', Georgia, serif) */
    font-size: clamp(34px, 5vw, 51px); /* Set text size to clamp(34px, 5vw, 51px) */
    font-weight: 500; /* Set font weight to 500 */
    line-height: 1.15; /* Set line height to 1.15 */
}

/* Welcome description. */
.dashboard-intro { /* Begin rules for .dashboard-intro */
    position: relative; /* Set positioning context to relative */
    z-index: 1; /* Set stacking layer to 1 */
    max-width: 650px; /* Constrain maximum width to 650px */
    margin: 0; /* Set outer margin spacing to 0 */
    color: #e4d9c7; /* Set foreground text color to #e4d9c7 */
    font-family: var(--f-body, 'Jost', sans-serif); /* Use font family var(--f-body, 'Jost', sans-serif) */
    font-size: 15px; /* Set text size to 15px */
    line-height: 1.8; /* Set line height to 1.8 */
}

/* =====================================================
   DASHBOARD SECTION INTRODUCTIONS
   ===================================================== */

.dashboard-section { /* Begin rules for .dashboard-section */
    margin-top: 55px; /* Add top margin of 55px */
}

/* Section heading. */
.dashboard-section h2 { /* Begin rules for .dashboard-section h2 */
    margin: 0 0 10px; /* Set outer margin spacing to 0 0 10px */
    color: var(--ink, #1b1813); /* Set foreground text color to var(--ink, #1b1813) */
    font-family: var(--f-display, 'Cormorant Garamond', Georgia, serif); /* Use font family var(--f-display, 'Cormorant Garamond', Georgia, serif) */
    font-size: 30px; /* Set text size to 30px */
    font-weight: 500; /* Set font weight to 500 */
}

/* Section description. */
.dashboard-section-description { /* Begin rules for .dashboard-section-description */
    margin: 0; /* Set outer margin spacing to 0 */
    color: var(--ink-soft, #5b5348); /* Set foreground text color to var(--ink-soft, #5b5348) */
    font-family: var(--f-body, 'Jost', sans-serif); /* Use font family var(--f-body, 'Jost', sans-serif) */
    font-size: 14px; /* Set text size to 14px */
    line-height: 1.7; /* Set line height to 1.7 */
}

/* Small decorative line under section headings. */
.dashboard-heading-line { /* Begin rules for .dashboard-heading-line */
    width: 48px; /* Set width to 48px */
    height: 3px; /* Set height to 3px */
    margin: 18px 0 25px; /* Set outer margin spacing to 18px 0 25px */
    background: var(--gold, #d9a227); /* Set background fill to var(--gold, #d9a227) */
}

/* =====================================================
   DASHBOARD ACTION CARDS
   ===================================================== */

.dashboard-actions { /* Begin rules for .dashboard-actions */
    display: grid; /* Set layout display mode to grid */
    grid-template-columns: repeat(2, minmax(0, 1fr)); /* Define CSS grid columns (repeat(2, minmax(0, 1fr))) */
    gap: 22px; /* Set spacing gap to 22px */
}

/* Individual action card. */
.dashboard-action-card { /* Begin rules for .dashboard-action-card */
    display: flex; /* Set layout display mode to flex */
    flex-direction: column; /* Arrange flex items along column axis */
    align-items: flex-start; /* Align items along cross axis (flex-start) */
    min-height: 235px; /* Ensure minimum height of 235px */
    padding: 30px; /* Set inner padding to 30px */
    border: 1px solid var(--hairline, rgba(27, 24, 19, 0.11)); /* Draw border (1px solid var(--hairline, rgba(27, 24, 19, 0.11))) */
    border-radius: 6px; /* Round corners by 6px */
    background: var(--surface, #fbf8f2); /* Set background fill to var(--surface, #fbf8f2) */
    transition: border-color 0.2s, transform 0.2s, box-shadow 0.2s; /* Smoothly animate state changes (border-color 0.2s, transform 0.2s, box-shadow 0.2s) */
}

/* Hover effect for action cards. */
.dashboard-action-card:hover { /* Begin rules for .dashboard-action-card:hover */
    border-color: var(--gold, #d9a227); /* Set border color to var(--gold, #d9a227) */
    transform: translateY(-3px); /* Apply 2D transform (translateY(-3px)) */
    box-shadow: var(--shadow-calm-hover, 0 22px 48px rgba(18, 16, 12, 0.12)); /* Apply elevation shadow (var(--shadow-calm-hover, 0 22px 48px rgba(18, 16, 12, 0.12))) */
}

/* Icon container. */
.dashboard-action-icon { /* Begin rules for .dashboard-action-icon */
    display: flex; /* Set layout display mode to flex */
    justify-content: center; /* Distribute items along main axis (center) */
    align-items: center; /* Align items along cross axis (center) */
    width: 48px; /* Set width to 48px */
    height: 48px; /* Set height to 48px */
    margin-bottom: 22px; /* Add bottom margin of 22px */
    border-radius: 4px; /* Round corners by 4px */
    background: var(--gold-soft, rgba(217, 162, 39, 0.14)); /* Set background fill to var(--gold-soft, rgba(217, 162, 39, 0.14)) */
    color: var(--ink, #1b1813); /* Set foreground text color to var(--ink, #1b1813) */
}

/* SVG icons. */
.dashboard-action-icon svg { /* Begin rules for .dashboard-action-icon svg */
    width: 23px; /* Set width to 23px */
    height: 23px; /* Set height to 23px */
    fill: none; /* Set SVG fill to none */
    stroke: currentColor; /* Set SVG stroke color to currentColor */
    stroke-width: 1.7; /* Set SVG stroke thickness to 1.7 */
    stroke-linecap: round; /* Round SVG line ends (round) */
    stroke-linejoin: round; /* Round SVG path corners (round) */
}

/* Action card heading. */
.dashboard-action-card h3 { /* Begin rules for .dashboard-action-card h3 */
    margin: 0 0 10px; /* Set outer margin spacing to 0 0 10px */
    color: var(--ink, #1b1813); /* Set foreground text color to var(--ink, #1b1813) */
    font-family: var(--f-display, 'Cormorant Garamond', Georgia, serif); /* Use font family var(--f-display, 'Cormorant Garamond', Georgia, serif) */
    font-size: 24px; /* Set text size to 24px */
    font-weight: 500; /* Set font weight to 500 */
}

/* Action card description. */
.dashboard-action-card p { /* Begin rules for .dashboard-action-card p */
    margin: 0 0 22px; /* Set outer margin spacing to 0 0 22px */
    color: var(--ink-soft, #5b5348); /* Set foreground text color to var(--ink-soft, #5b5348) */
    font-family: var(--f-body, 'Jost', sans-serif); /* Use font family var(--f-body, 'Jost', sans-serif) */
    font-size: 14px; /* Set text size to 14px */
    line-height: 1.7; /* Set line height to 1.7 */
}

/* Action card link. */
.dashboard-action-link { /* Begin rules for .dashboard-action-link */
    display: inline-flex; /* Set layout display mode to inline-flex */
    align-items: center; /* Align items along cross axis (center) */
    gap: 9px; /* Set spacing gap to 9px */
    margin-top: auto; /* Add top margin of auto */
    color: var(--clay, #b5482a); /* Set foreground text color to var(--clay, #b5482a) */
    font-family: var(--f-body, 'Jost', sans-serif); /* Use font family var(--f-body, 'Jost', sans-serif) */
    font-size: 13px; /* Set text size to 13px */
    font-weight: 600; /* Set font weight to 600 */
    text-decoration: none; /* Set text decoration to none */
    transition: color 0.2s; /* Smoothly animate state changes (color 0.2s) */
}

/* Action card link hover. */
.dashboard-action-link:hover { /* Begin rules for .dashboard-action-link:hover */
    color: var(--ink, #1b1813); /* Set foreground text color to var(--ink, #1b1813) */
}

/* Arrow beside the action link. */
.dashboard-action-link span { /* Begin rules for .dashboard-action-link span */
    font-size: 18px; /* Set text size to 18px */
    transition: transform 0.2s; /* Smoothly animate state changes (transform 0.2s) */
}

.dashboard-action-link:hover span { /* Begin rules for .dashboard-action-link:hover span */
    transform: translateX(4px); /* Apply 2D transform (translateX(4px)) */
}

/* =====================================================
   ACCOUNT INFORMATION
   ===================================================== */

.dashboard-account { /* Begin rules for .dashboard-account */
    display: flex; /* Set layout display mode to flex */
    justify-content: space-between; /* Distribute items along main axis (space-between) */
    align-items: center; /* Align items along cross axis (center) */
    gap: 25px; /* Set spacing gap to 25px */
    margin-top: 55px; /* Add top margin of 55px */
    padding: 28px 32px; /* Set inner padding to 28px 32px */
    border: 1px solid var(--hairline, rgba(27, 24, 19, 0.11)); /* Draw border (1px solid var(--hairline, rgba(27, 24, 19, 0.11))) */
    border-radius: 6px; /* Round corners by 6px */
    background: var(--surface, #fbf8f2); /* Set background fill to var(--surface, #fbf8f2) */
}

/* Account information heading. */
.dashboard-account h2 { /* Begin rules for .dashboard-account h2 */
    margin: 0 0 7px; /* Set outer margin spacing to 0 0 7px */
    color: var(--ink, #1b1813); /* Set foreground text color to var(--ink, #1b1813) */
    font-family: var(--f-display, 'Cormorant Garamond', Georgia, serif); /* Use font family var(--f-display, 'Cormorant Garamond', Georgia, serif) */
    font-size: 25px; /* Set text size to 25px */
    font-weight: 500; /* Set font weight to 500 */
}

/* Account information description. */
.dashboard-account-description { /* Begin rules for .dashboard-account-description */
    margin: 0; /* Set outer margin spacing to 0 */
    color: var(--ink-soft, #5b5348); /* Set foreground text color to var(--ink-soft, #5b5348) */
    font-family: var(--f-body, 'Jost', sans-serif); /* Use font family var(--f-body, 'Jost', sans-serif) */
    font-size: 14px; /* Set text size to 14px */
}

/* Account role display. */
.dashboard-role { /* Begin rules for .dashboard-role */
    display: flex; /* Set layout display mode to flex */
    flex-direction: column; /* Arrange flex items along column axis */
    gap: 7px; /* Set spacing gap to 7px */
    min-width: 150px; /* Set minimum width to 150px */
    padding: 14px 19px; /* Set inner padding to 14px 19px */
    border-left: 3px solid var(--gold, #d9a227); /* Draw left accent border (3px solid var(--gold, #d9a227)) */
    background: var(--paper, #f4ede1); /* Set background fill to var(--paper, #f4ede1) */
}

/* Account type label. */
.dashboard-role-label { /* Begin rules for .dashboard-role-label */
    color: var(--ink-muted, #7a7062); /* Set foreground text color to var(--ink-muted, #7a7062) */
    font-family: var(--f-body, 'Jost', sans-serif); /* Use font family var(--f-body, 'Jost', sans-serif) */
    font-size: 11px; /* Set text size to 11px */
    font-weight: 600; /* Set font weight to 600 */
    letter-spacing: 1px; /* Adjust letter spacing to 1px */
    text-transform: uppercase; /* Transform text casing to uppercase */
}

/* Account role value. */
.dashboard-role-value { /* Begin rules for .dashboard-role-value */
    color: var(--ink, #1b1813); /* Set foreground text color to var(--ink, #1b1813) */
    font-family: var(--f-body, 'Jost', sans-serif); /* Use font family var(--f-body, 'Jost', sans-serif) */
    font-size: 14px; /* Set text size to 14px */
    font-weight: 600; /* Set font weight to 600 */
}

/* =====================================================
   RESPONSIVE DESIGN
   ===================================================== */

@media (max-width: 768px) { /* Apply responsive layout for (max-width: 768px) */

    .dashboard-page { /* Begin rules for .dashboard-page */
        padding: 35px 18px 55px; /* Set inner padding to 35px 18px 55px */
    }

    .dashboard-welcome { /* Begin rules for .dashboard-welcome */
        min-height: 270px; /* Ensure minimum height of 270px */
        padding: 38px 30px; /* Set inner padding to 38px 30px */
    }

    .dashboard-welcome h1 { /* Begin rules for .dashboard-welcome h1 */
        font-size: 36px; /* Set text size to 36px */
    }

    .dashboard-section { /* Begin rules for .dashboard-section */
        margin-top: 42px; /* Add top margin of 42px */
    }

    .dashboard-actions { /* Begin rules for .dashboard-actions */
        grid-template-columns: 1fr; /* Define CSS grid columns (1fr) */
        gap: 16px; /* Set spacing gap to 16px */
    }

    .dashboard-action-card { /* Begin rules for .dashboard-action-card */
        min-height: 210px; /* Ensure minimum height of 210px */
        padding: 25px; /* Set inner padding to 25px */
    }

    .dashboard-account { /* Begin rules for .dashboard-account */
        align-items: flex-start; /* Align items along cross axis (flex-start) */
        flex-direction: column; /* Arrange flex items along column axis */
        padding: 25px; /* Set inner padding to 25px */
    }

    .dashboard-role { /* Begin rules for .dashboard-role */
        width: 100%; /* Set width to 100% */
        box-sizing: border-box; /* Include padding and border in size (border-box) */
    }
}

@media (max-width: 480px) { /* Apply responsive layout for (max-width: 480px) */

    .dashboard-page { /* Begin rules for .dashboard-page */
        padding: 25px 14px 45px; /* Set inner padding to 25px 14px 45px */
    }

    .dashboard-welcome { /* Begin rules for .dashboard-welcome */
        min-height: 260px; /* Ensure minimum height of 260px */
        padding: 30px 23px; /* Set inner padding to 30px 23px */
    }

    .dashboard-welcome h1 { /* Begin rules for .dashboard-welcome h1 */
        font-size: 31px; /* Set text size to 31px */
    }

    .dashboard-intro { /* Begin rules for .dashboard-intro */
        font-size: 13px; /* Set text size to 13px */
    }

    .dashboard-section h2 { /* Begin rules for .dashboard-section h2 */
        font-size: 25px; /* Set text size to 25px */
    }

    .dashboard-account { /* Begin rules for .dashboard-account */
        padding: 22px; /* Set inner padding to 22px */
    }
}

</style>

<!-- =====================================================
     TOURIST DASHBOARD CONTENT
     ===================================================== -->

<div class="dashboard-page">

    <div class="dashboard-container">

        <!-- =================================================
             PERSONAL WELCOME SECTION
             ================================================= -->

        <section class="dashboard-welcome">

            <!-- Identify the user's personal travel space. -->
            <p class="dashboard-eyebrow">
                <?php
                echo htmlspecialchars(
                    ak360_translate('dashboard_welcome_label'),
                    ENT_QUOTES,
                    'UTF-8'
                );
                ?>
            </p>

            <!-- Personalise the greeting using the user's name. -->
            <h1>
                <?php
                echo htmlspecialchars(
                    ak360_translate('dashboard_welcome'),
                    ENT_QUOTES,
                    'UTF-8'
                );
                ?>
                <?php echo $safeUserName; ?>!
            </h1>

            <!-- Introduce the platform and encourage exploration. -->
            <p class="dashboard-intro">
                <?php
                echo htmlspecialchars(
                    ak360_translate('dashboard_description'),
                    ENT_QUOTES,
                    'UTF-8'
                );
                ?>
            </p>

        </section>

        <!-- =================================================
             QUICK ACTIONS
             ================================================= -->

        <section class="dashboard-section">

            <!-- Introduce the available dashboard actions. -->
            <h2>
                <?php
                echo htmlspecialchars(
                    ak360_translate('your_account'),
                    ENT_QUOTES,
                    'UTF-8'
                );
                ?>
            </h2>

            <div class="dashboard-heading-line"></div>

            <!-- Display the user's available actions. -->
            <div class="dashboard-actions">

                <!-- Explore destinations action. -->
                <article class="dashboard-action-card">

                    <div class="dashboard-action-icon">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/>
                            <circle cx="12" cy="10" r="2.5"/>
                        </svg>
                    </div>

                    <h3>
                        <?php echo ak360_t('explore_destinations'); ?>
                    </h3>

                    <p>
                        <?php echo ak360_t('dashboard_description'); ?>
                    </p>

                    <a
                        href="../explore_sites.php"
                        class="dashboard-action-link"
                    >
                        <?php echo ak360_t('explore_ghana'); ?>
                        <span aria-hidden="true">&rarr;</span>
                    </a>

                </article>

                <!-- My bookings action. -->
                <article class="dashboard-action-card">

                    <div class="dashboard-action-icon">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="18" rx="2"/>
                            <path d="M16 2v4M8 2v4M3 10h18"/>
                        </svg>
                    </div>

                    <h3>
                        <?php echo ak360_t('my_bookings'); ?>
                    </h3>

                    <p>
                        <?php echo ak360_t('guides_description'); ?>
                    </p>

                    <a
                        href="../booking/my_bookings.php"
                        class="dashboard-action-link"
                    >
                        <?php echo ak360_t('my_bookings'); ?>
                        <span aria-hidden="true">&rarr;</span>
                    </a>

                </article>

                <!-- Share experiences action. -->
                <article class="dashboard-action-card">

                    <div class="dashboard-action-icon">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="3" y="3" width="18" height="18" rx="3"/>
                            <path d="m10 8 6 4-6 4V8Z"/>
                        </svg>
                    </div>

                    <h3>
                        <?php echo ak360_t('share_experiences'); ?>
                    </h3>

                    <p>
                        <?php echo ak360_t('share_description'); ?>
                    </p>

                    <a
                        href="../feed/upload.php"
                        class="dashboard-action-link"
                    >
                        <?php echo ak360_t('share_your_experience'); ?>
                        <span aria-hidden="true">&rarr;</span>
                    </a>

                </article>

                <!-- Manage preferences action. -->
                <article class="dashboard-action-card">

                    <div class="dashboard-action-icon">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="12" cy="12" r="3"/>
                            <path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1-1.7 2.9-.2-.1a1.7 1.7 0 0 0-1.8.2 1.7 1.7 0 0 0-.8 1.5v.2h-3.4v-.2a1.7 1.7 0 0 0-1-1.5 1.7 1.7 0 0 0-1.8.1l-.2.1-1.7-2.9.1-.1A1.7 1.7 0 0 0 7.5 15a1.7 1.7 0 0 0-1.4-1H6v-3.4h.2a1.7 1.7 0 0 0 1.5-1 1.7 1.7 0 0 0-.1-1.8l-.1-.2 2.9-1.7.1.1a1.7 1.7 0 0 0 1.9.3 1.7 1.7 0 0 0 1-1.4V4h3.4v.2a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.1l.2-.1 1.7 2.9-.1.1a1.7 1.7 0 0 0-.3 1.9 1.7 1.7 0 0 0 1.4 1h.2v3.4h-.2a1.7 1.7 0 0 0-1.6.2Z"/>
                        </svg>
                    </div>

                    <h3>
                        <?php echo ak360_t('manage_preferences'); ?>
                    </h3>

                    <p>
                        <?php echo ak360_t('preferences_title'); ?>
                    </p>

                    <a
                        href="preferences.php"
                        class="dashboard-action-link"
                    >
                        <?php echo ak360_t('manage_preferences'); ?>
                        <span aria-hidden="true">&rarr;</span>
                    </a>

                </article>

            </div>

        </section>

        <!-- =================================================
             ACCOUNT INFORMATION
             ================================================= -->

        <section class="dashboard-account">

            <div>
                <h2>
                    <?php echo ak360_t('your_account'); ?>
                </h2>

                <p class="dashboard-account-description">
                    <?php echo ak360_t('account_type'); ?>
                </p>
            </div>

            <!-- Display the user's translated account role. -->
            <div class="dashboard-role">

                <span class="dashboard-role-label">
                    <?php echo ak360_t('account_type'); ?>
                </span>

                <span class="dashboard-role-value">
                    <?php echo $safeTranslatedRole; ?>
                </span>

            </div>

        </section>

    </div>

</div>

<?php
// Include the shared website footer.
require_once __DIR__ . '/../includes/footer.php';
?>

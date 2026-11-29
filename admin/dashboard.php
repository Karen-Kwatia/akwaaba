<?php
// =====================================================
// AKWAABA 360
// ADMINISTRATOR DASHBOARD
// =====================================================

// Load the reusable authentication functions.
require_once __DIR__ . '/../includes/auth.php';

// Allow only logged-in administrators to access this page.
requireRole(['admin'], '../auth/login.php');

// Load the central language translation system.
require_once __DIR__ . '/../includes/language.php';

// =====================================================
// RETRIEVE ADMINISTRATOR ACCOUNT INFORMATION
// =====================================================

// Get the logged-in administrator's name safely.
$userName = $_SESSION['user_name'] ?? '';

// Safely prepare the administrator's name for display.
$safeUserName = htmlspecialchars(
    $userName,
    ENT_QUOTES,
    'UTF-8'
);

// Include the shared website header and navigation.
require_once __DIR__ . '/../includes/header.php';
?>

<style>

/* =====================================================
   ADMIN DASHBOARD BASE
   ===================================================== */

.admin-dashboard { /* Begin rules for .admin-dashboard */
    min-height: 75vh; /* Ensure minimum height of 75vh */
    padding: 12px 0 40px; /* Set inner padding to 12px 0 40px */
    background: transparent; /* Set background fill to transparent */
}

.admin-container { /* Begin rules for .admin-container */
    width: 100%; /* Set width to 100% */
    max-width: 1160px; /* Constrain maximum width to 1160px */
    margin: 0 auto; /* Set outer margin spacing to 0 auto */
}

/* =====================================================
   ADMIN WELCOME PANEL
   ===================================================== */

.admin-welcome { /* Begin rules for .admin-welcome */
    position: relative; /* Set positioning context to relative */
    overflow: hidden; /* Control content overflow (hidden) */
    display: flex; /* Set layout display mode to flex */
    flex-direction: column; /* Arrange flex items along column axis */
    justify-content: center; /* Distribute items along main axis (center) */
    min-height: 300px; /* Ensure minimum height of 300px */
    padding: 55px 60px; /* Set inner padding to 55px 60px */
    border-radius: 7px; /* Round corners by 7px */
    background: linear-gradient(135deg, var(--night, #12100c) 0%, var(--night-soft, #1d1a14) 100%); /* Set background fill to linear-gradient(135deg, var(--night, #12100c) 0%, var(--night-soft, #1d1a14) 100%) */
    color: var(--paper, #f4ede1); /* Set foreground text color to var(--paper, #f4ede1) */
}

.admin-welcome::before { /* Begin rules for .admin-welcome::before */
    content: ""; /* Insert pseudo-element content ("") */
    position: absolute; /* Set positioning context to absolute */
    right: -100px; /* Offset from right edge by -100px */
    bottom: -190px; /* Offset from bottom edge by -190px */
    width: 420px; /* Set width to 420px */
    height: 420px; /* Set height to 420px */
    border: 1px solid rgba(217, 162, 39, 0.28); /* Draw border (1px solid rgba(217, 162, 39, 0.28)) */
    border-radius: 50%; /* Round corners by 50% */
    pointer-events: none; /* Disable pointer hit-testing (none) */
}

.admin-welcome::after { /* Begin rules for .admin-welcome::after */
    content: ""; /* Insert pseudo-element content ("") */
    position: absolute; /* Set positioning context to absolute */
    right: 25px; /* Offset from right edge by 25px */
    bottom: -140px; /* Offset from bottom edge by -140px */
    width: 280px; /* Set width to 280px */
    height: 280px; /* Set height to 280px */
    border: 1px solid rgba(244, 237, 225, 0.09); /* Draw border (1px solid rgba(244, 237, 225, 0.09)) */
    border-radius: 50%; /* Round corners by 50% */
    pointer-events: none; /* Disable pointer hit-testing (none) */
}

.admin-eyebrow { /* Begin rules for .admin-eyebrow */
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

.admin-welcome h1 { /* Begin rules for .admin-welcome h1 */
    position: relative; /* Set positioning context to relative */
    z-index: 1; /* Set stacking layer to 1 */
    max-width: 760px; /* Constrain maximum width to 760px */
    margin: 0 0 18px; /* Set outer margin spacing to 0 0 18px */
    color: var(--white, #ffffff); /* Set foreground text color to var(--white, #ffffff) */
    font-family: var(--f-display, 'Cormorant Garamond', Georgia, serif); /* Use font family var(--f-display, 'Cormorant Garamond', Georgia, serif) */
    font-size: clamp(35px, 5vw, 52px); /* Set text size to clamp(35px, 5vw, 52px) */
    font-weight: 500; /* Set font weight to 500 */
    line-height: 1.15; /* Set line height to 1.15 */
}

.admin-welcome-description { /* Begin rules for .admin-welcome-description */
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
   ADMIN SECTION HEADINGS
   ===================================================== */

.admin-section { /* Begin rules for .admin-section */
    margin-top: 55px; /* Add top margin of 55px */
}

.admin-section-heading { /* Begin rules for .admin-section-heading */
    margin: 0 0 10px; /* Set outer margin spacing to 0 0 10px */
    color: var(--ink, #1b1813); /* Set foreground text color to var(--ink, #1b1813) */
    font-family: var(--f-display, 'Cormorant Garamond', Georgia, serif); /* Use font family var(--f-display, 'Cormorant Garamond', Georgia, serif) */
    font-size: 30px; /* Set text size to 30px */
    font-weight: 500; /* Set font weight to 500 */
}

.admin-section-description { /* Begin rules for .admin-section-description */
    margin: 0; /* Set outer margin spacing to 0 */
    color: var(--ink-soft, #5b5348); /* Set foreground text color to var(--ink-soft, #5b5348) */
    font-family: var(--f-body, 'Jost', sans-serif); /* Use font family var(--f-body, 'Jost', sans-serif) */
    font-size: 14px; /* Set text size to 14px */
    line-height: 1.8; /* Set line height to 1.8 */
}

.admin-heading-line { /* Begin rules for .admin-heading-line */
    width: 48px; /* Set width to 48px */
    height: 3px; /* Set height to 3px */
    margin: 18px 0 25px; /* Set outer margin spacing to 18px 0 25px */
    background: var(--gold, #d9a227); /* Set background fill to var(--gold, #d9a227) */
}

/* =====================================================
   ADMIN MANAGEMENT AREAS
   ===================================================== */

.admin-management-grid { /* Begin rules for .admin-management-grid */
    display: grid; /* Set layout display mode to grid */
    grid-template-columns: repeat(2, minmax(0, 1fr)); /* Define CSS grid columns (repeat(2, minmax(0, 1fr))) */
    gap: 22px; /* Set spacing gap to 22px */
}

.admin-management-card { /* Begin rules for .admin-management-card */
    display: flex; /* Set layout display mode to flex */
    flex-direction: column; /* Arrange flex items along column axis */
    align-items: flex-start; /* Align items along cross axis (flex-start) */
    min-height: 215px; /* Ensure minimum height of 215px */
    padding: 30px; /* Set inner padding to 30px */
    border: 1px solid var(--hairline, rgba(27, 24, 19, 0.11)); /* Draw border (1px solid var(--hairline, rgba(27, 24, 19, 0.11))) */
    border-radius: 6px; /* Round corners by 6px */
    background: var(--surface, #fbf8f2); /* Set background fill to var(--surface, #fbf8f2) */
    transition: /* Begin multi-line transition value */
        transform 0.2s ease, /* Continuation of multi-line value */
        border-color 0.2s ease, /* Continuation of multi-line value */
        box-shadow 0.2s ease; /* End multi-line property value */
    color: inherit; /* Set foreground text color to inherit */
    text-decoration: none; /* Set text decoration to none */
}

/* Subtle hover effect for management cards. */
.admin-management-card:hover { /* Begin rules for .admin-management-card:hover */
    transform: translateY(-3px); /* Apply 2D transform (translateY(-3px)) */
    border-color: var(--gold, #d9a227); /* Set border color to var(--gold, #d9a227) */
    box-shadow: var(--shadow-calm-hover, 0 22px 48px rgba(18, 16, 12, 0.12)); /* Apply elevation shadow (var(--shadow-calm-hover, 0 22px 48px rgba(18, 16, 12, 0.12))) */
}

/* Keyboard accessibility for clickable cards. */
.admin-management-card:focus-visible { /* Begin rules for .admin-management-card:focus-visible */
    outline: 3px solid var(--gold, #d9a227); /* Set focus outline (3px solid var(--gold, #d9a227)) */
    outline-offset: 4px; /* Offset focus outline by 4px */
}

/* Management card icon. */
.admin-card-icon { /* Begin rules for .admin-card-icon */
    display: flex; /* Set layout display mode to flex */
    justify-content: center; /* Distribute items along main axis (center) */
    align-items: center; /* Align items along cross axis (center) */
    width: 49px; /* Set width to 49px */
    height: 49px; /* Set height to 49px */
    margin-bottom: 22px; /* Add bottom margin of 22px */
    border-radius: 4px; /* Round corners by 4px */
    background: var(--gold-soft, rgba(217, 162, 39, 0.14)); /* Set background fill to var(--gold-soft, rgba(217, 162, 39, 0.14)) */
    color: var(--ink, #1b1813); /* Set foreground text color to var(--ink, #1b1813) */
}

.admin-card-icon svg { /* Begin rules for .admin-card-icon svg */
    width: 24px; /* Set width to 24px */
    height: 24px; /* Set height to 24px */
    fill: none; /* Set SVG fill to none */
    stroke: currentColor; /* Set SVG stroke color to currentColor */
    stroke-width: 1.7; /* Set SVG stroke thickness to 1.7 */
    stroke-linecap: round; /* Round SVG line ends (round) */
    stroke-linejoin: round; /* Round SVG path corners (round) */
}

.admin-management-card h3 { /* Begin rules for .admin-management-card h3 */
    margin: 0 0 10px; /* Set outer margin spacing to 0 0 10px */
    color: var(--ink, #1b1813); /* Set foreground text color to var(--ink, #1b1813) */
    font-family: var(--f-display, 'Cormorant Garamond', Georgia, serif); /* Use font family var(--f-display, 'Cormorant Garamond', Georgia, serif) */
    font-size: 24px; /* Set text size to 24px */
    font-weight: 500; /* Set font weight to 500 */
}

.admin-management-card p { /* Begin rules for .admin-management-card p */
    margin: 0; /* Set outer margin spacing to 0 */
    color: var(--ink-soft, #5b5348); /* Set foreground text color to var(--ink-soft, #5b5348) */
    font-family: var(--f-body, 'Jost', sans-serif); /* Use font family var(--f-body, 'Jost', sans-serif) */
    font-size: 14px; /* Set text size to 14px */
    line-height: 1.8; /* Set line height to 1.8 */
}

/* =====================================================
   ADMIN ACCOUNT PANEL
   ===================================================== */

.admin-account-panel { /* Begin rules for .admin-account-panel */
    display: flex; /* Set layout display mode to flex */
    align-items: center; /* Align items along cross axis (center) */
    justify-content: space-between; /* Distribute items along main axis (space-between) */
    gap: 25px; /* Set spacing gap to 25px */
    margin-top: 55px; /* Add top margin of 55px */
    padding: 30px 32px; /* Set inner padding to 30px 32px */
    border: 1px solid var(--hairline, rgba(27, 24, 19, 0.11)); /* Draw border (1px solid var(--hairline, rgba(27, 24, 19, 0.11))) */
    border-radius: 6px; /* Round corners by 6px */
    background: var(--surface, #fbf8f2); /* Set background fill to var(--surface, #fbf8f2) */
}

.admin-account-panel h2 { /* Begin rules for .admin-account-panel h2 */
    margin: 0 0 8px; /* Set outer margin spacing to 0 0 8px */
    color: var(--ink, #1b1813); /* Set foreground text color to var(--ink, #1b1813) */
    font-family: var(--f-display, 'Cormorant Garamond', Georgia, serif); /* Use font family var(--f-display, 'Cormorant Garamond', Georgia, serif) */
    font-size: 25px; /* Set text size to 25px */
    font-weight: 500; /* Set font weight to 500 */
}

.admin-account-description { /* Begin rules for .admin-account-description */
    margin: 0; /* Set outer margin spacing to 0 */
    color: var(--ink-soft, #5b5348); /* Set foreground text color to var(--ink-soft, #5b5348) */
    font-family: var(--f-body, 'Jost', sans-serif); /* Use font family var(--f-body, 'Jost', sans-serif) */
    font-size: 14px; /* Set text size to 14px */
    line-height: 1.7; /* Set line height to 1.7 */
}

.admin-role-display { /* Begin rules for .admin-role-display */
    display: flex; /* Set layout display mode to flex */
    flex-direction: column; /* Arrange flex items along column axis */
    gap: 7px; /* Set spacing gap to 7px */
    min-width: 155px; /* Set minimum width to 155px */
    padding: 15px 20px; /* Set inner padding to 15px 20px */
    border-left: 3px solid var(--gold, #d9a227); /* Draw left accent border (3px solid var(--gold, #d9a227)) */
    background: var(--paper, #f4ede1); /* Set background fill to var(--paper, #f4ede1) */
}

.admin-role-label { /* Begin rules for .admin-role-label */
    color: var(--ink-muted, #7a7062); /* Set foreground text color to var(--ink-muted, #7a7062) */
    font-family: var(--f-body, 'Jost', sans-serif); /* Use font family var(--f-body, 'Jost', sans-serif) */
    font-size: 11px; /* Set text size to 11px */
    font-weight: 600; /* Set font weight to 600 */
    letter-spacing: 1px; /* Adjust letter spacing to 1px */
    text-transform: uppercase; /* Transform text casing to uppercase */
}

.admin-role-value { /* Begin rules for .admin-role-value */
    color: var(--ink, #1b1813); /* Set foreground text color to var(--ink, #1b1813) */
    font-family: var(--f-body, 'Jost', sans-serif); /* Use font family var(--f-body, 'Jost', sans-serif) */
    font-size: 14px; /* Set text size to 14px */
    font-weight: 600; /* Set font weight to 600 */
}

/* =====================================================
   ADMIN PREFERENCES
   ===================================================== */

.admin-preferences { /* Begin rules for .admin-preferences */
    display: flex; /* Set layout display mode to flex */
    align-items: center; /* Align items along cross axis (center) */
    justify-content: space-between; /* Distribute items along main axis (space-between) */
    gap: 25px; /* Set spacing gap to 25px */
    margin-top: 22px; /* Add top margin of 22px */
    padding: 27px 32px; /* Set inner padding to 27px 32px */
    border: 1px solid var(--hairline, rgba(27, 24, 19, 0.11)); /* Draw border (1px solid var(--hairline, rgba(27, 24, 19, 0.11))) */
    border-radius: 6px; /* Round corners by 6px */
    background: var(--surface, #fbf8f2); /* Set background fill to var(--surface, #fbf8f2) */
}

.admin-preferences h3 { /* Begin rules for .admin-preferences h3 */
    margin: 0 0 7px; /* Set outer margin spacing to 0 0 7px */
    color: var(--ink, #1b1813); /* Set foreground text color to var(--ink, #1b1813) */
    font-family: var(--f-display, 'Cormorant Garamond', Georgia, serif); /* Use font family var(--f-display, 'Cormorant Garamond', Georgia, serif) */
    font-size: 23px; /* Set text size to 23px */
    font-weight: 500; /* Set font weight to 500 */
}

.admin-preferences p { /* Begin rules for .admin-preferences p */
    margin: 0; /* Set outer margin spacing to 0 */
    color: var(--ink-soft, #5b5348); /* Set foreground text color to var(--ink-soft, #5b5348) */
    font-family: var(--f-body, 'Jost', sans-serif); /* Use font family var(--f-body, 'Jost', sans-serif) */
    font-size: 14px; /* Set text size to 14px */
    line-height: 1.7; /* Set line height to 1.7 */
}

.admin-preferences-button { /* Begin rules for .admin-preferences-button */
    display: inline-flex; /* Set layout display mode to inline-flex */
    align-items: center; /* Align items along cross axis (center) */
    justify-content: center; /* Distribute items along main axis (center) */
    gap: 9px; /* Set spacing gap to 9px */
    flex-shrink: 0; /* Control flex shrinking (0) */
    min-height: 44px; /* Ensure minimum height of 44px */
    padding: 0 22px; /* Set inner padding to 0 22px */
    border: 1px solid var(--night, #12100c); /* Draw border (1px solid var(--night, #12100c)) */
    border-radius: 3px; /* Round corners by 3px */
    background: var(--night, #12100c); /* Set background fill to var(--night, #12100c) */
    color: var(--paper, #f4ede1); /* Set foreground text color to var(--paper, #f4ede1) */
    font-family: var(--f-body, 'Jost', sans-serif); /* Use font family var(--f-body, 'Jost', sans-serif) */
    font-size: 12px; /* Set text size to 12px */
    font-weight: 600; /* Set font weight to 600 */
    letter-spacing: 0.12em; /* Adjust letter spacing to 0.12em */
    text-transform: uppercase; /* Transform text casing to uppercase */
    text-decoration: none; /* Set text decoration to none */
    transition: background 0.2s, border-color 0.2s, color 0.2s; /* Smoothly animate state changes (background 0.2s, border-color 0.2s, color 0.2s) */
}

.admin-preferences-button:hover { /* Begin rules for .admin-preferences-button:hover */
    border-color: var(--gold, #d9a227); /* Set border color to var(--gold, #d9a227) */
    background: var(--gold, #d9a227); /* Set background fill to var(--gold, #d9a227) */
    color: var(--night, #12100c); /* Set foreground text color to var(--night, #12100c) */
}

/* =====================================================
   RESPONSIVE DESIGN
   ===================================================== */

@media (max-width: 768px) { /* Apply responsive layout for (max-width: 768px) */

    .admin-dashboard { /* Begin rules for .admin-dashboard */
        padding: 35px 18px 55px; /* Set inner padding to 35px 18px 55px */
    }

    .admin-welcome { /* Begin rules for .admin-welcome */
        min-height: 275px; /* Ensure minimum height of 275px */
        padding: 38px 30px; /* Set inner padding to 38px 30px */
    }

    .admin-welcome h1 { /* Begin rules for .admin-welcome h1 */
        font-size: 37px; /* Set text size to 37px */
    }

    .admin-section { /* Begin rules for .admin-section */
        margin-top: 42px; /* Add top margin of 42px */
    }

    .admin-management-grid { /* Begin rules for .admin-management-grid */
        grid-template-columns: 1fr; /* Define CSS grid columns (1fr) */
        gap: 16px; /* Set spacing gap to 16px */
    }

    .admin-management-card { /* Begin rules for .admin-management-card */
        min-height: 185px; /* Ensure minimum height of 185px */
        padding: 25px; /* Set inner padding to 25px */
    }

    .admin-account-panel { /* Begin rules for .admin-account-panel */
        align-items: flex-start; /* Align items along cross axis (flex-start) */
        flex-direction: column; /* Arrange flex items along column axis */
        padding: 25px; /* Set inner padding to 25px */
    }

    .admin-role-display { /* Begin rules for .admin-role-display */
        width: 100%; /* Set width to 100% */
        box-sizing: border-box; /* Include padding and border in size (border-box) */
    }

    .admin-preferences { /* Begin rules for .admin-preferences */
        align-items: flex-start; /* Align items along cross axis (flex-start) */
        flex-direction: column; /* Arrange flex items along column axis */
        padding: 25px; /* Set inner padding to 25px */
    }

    .admin-preferences-button { /* Begin rules for .admin-preferences-button */
        width: 100%; /* Set width to 100% */
        box-sizing: border-box; /* Include padding and border in size (border-box) */
    }
}

@media (max-width: 480px) { /* Apply responsive layout for (max-width: 480px) */

    .admin-dashboard { /* Begin rules for .admin-dashboard */
        padding: 25px 14px 45px; /* Set inner padding to 25px 14px 45px */
    }

    .admin-welcome { /* Begin rules for .admin-welcome */
        min-height: 255px; /* Ensure minimum height of 255px */
        padding: 30px 23px; /* Set inner padding to 30px 23px */
    }

    .admin-welcome h1 { /* Begin rules for .admin-welcome h1 */
        font-size: 31px; /* Set text size to 31px */
    }

    .admin-welcome-description { /* Begin rules for .admin-welcome-description */
        font-size: 13px; /* Set text size to 13px */
    }

    .admin-section-heading { /* Begin rules for .admin-section-heading */
        font-size: 25px; /* Set text size to 25px */
    }

    .admin-account-panel, /* Also target .admin-account-panel */
    .admin-preferences { /* Begin rules for .admin-preferences */
        padding: 22px; /* Set inner padding to 22px */
    }
}

</style>

<!-- =====================================================
     ADMIN DASHBOARD CONTENT
     ===================================================== -->

<div class="admin-dashboard">

    <div class="admin-container">

        <!-- Administrator welcome panel. -->
        <section class="admin-welcome">

            <p class="admin-eyebrow">
                <?php
                echo htmlspecialchars(
                    ak360_translate('admin_dashboard_title'),
                    ENT_QUOTES,
                    'UTF-8'
                );
                ?>
            </p>

            <h1>
                <?php
                echo htmlspecialchars(
                    ak360_translate('admin_welcome'),
                    ENT_QUOTES,
                    'UTF-8'
                );
                ?>
                <?php echo $safeUserName; ?>!
            </h1>

            <p class="admin-welcome-description">
                <?php
                echo htmlspecialchars(
                    ak360_translate('admin_description'),
                    ENT_QUOTES,
                    'UTF-8'
                );
                ?>
            </p>

        </section>

        <!-- Platform management overview. -->
        <section class="admin-section">

            <h2 class="admin-section-heading">
                <?php echo ak360_t('platform_management'); ?>
            </h2>

            <p class="admin-section-description">
                <?php echo ak360_t('admin_workspace_desc'); ?>
            </p>

            <div class="admin-heading-line"></div>

            <div class="admin-management-grid">

                <!-- User management card. -->
                <a
                    href="users.php"
                    class="admin-management-card"
                    aria-label="Open User Management"
                >

                    <div class="admin-card-icon">

                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                            <circle cx="9" cy="7" r="4"/>
                            <path d="M20 21v-2a4 4 0 0 0-3-3.87"/>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                        </svg>

                    </div>

                    <h3><?php echo ak360_t('user_management'); ?></h3>

                    <p>
                        <?php echo ak360_t('user_management_desc'); ?>
                    </p>

                </a>

                <!-- Destination management card linking to admin/destinations.php. -->
                <a
                    href="destinations.php"
                    class="admin-management-card"
                    aria-label="<?php echo ak360_t('destination_management'); ?>"
                >

                    <div class="admin-card-icon">

                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/>
                            <circle cx="12" cy="10" r="2.5"/>
                        </svg>

                    </div>

                    <h3><?php echo ak360_t('destination_management'); ?></h3>

                    <p>
                        <?php echo ak360_t('destination_management_desc'); ?>
                    </p>

                </a>

                <!-- Booking oversight card linking to admin/bookings.php. -->
                <a
                    href="bookings.php"
                    class="admin-management-card"
                    aria-label="<?php echo ak360_t('booking_oversight'); ?>"
                >

                    <div class="admin-card-icon">

                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="3" y="5" width="18" height="16" rx="2"/>
                            <path d="M16 3v4M8 3v4M3 11h18"/>
                        </svg>

                    </div>

                    <h3><?php echo ak360_t('booking_oversight'); ?></h3>

                    <p>
                        <?php echo ak360_t('booking_oversight_desc'); ?>
                    </p>

                </a>

                <!-- Experience moderation card. -->
                <a
                    href="experience_moderation.php"
                    class="admin-management-card"
                    aria-label="Open Experience Video Moderation"
                >

                    <div class="admin-card-icon">

                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="3" y="3" width="18" height="18" rx="2"/>
                            <path d="M7 8h10M7 12h10M7 16h6"/>
                        </svg>

                    </div>

                    <h3><?php echo ak360_t('experience_moderation'); ?></h3>

                    <p>
                        <?php echo ak360_t('experience_moderation_desc'); ?>
                    </p>

                </a>

            </div>

        </section>

        <!-- Administrator account information. -->
        <section class="admin-account-panel">

            <div>

                <h2>
                    <?php echo ak360_t('administrator_account'); ?>
                </h2>

                <p class="admin-account-description">
                    <?php echo ak360_t('administrator_account_desc'); ?>
                </p>

            </div>

            <div class="admin-role-display">

                <span class="admin-role-label">
                    <?php echo ak360_t('account_type'); ?>
                </span>

                <span class="admin-role-value">
                    <?php echo ak360_t('role_admin'); ?>
                </span>

            </div>

        </section>

        <!-- Administrator preferences. -->
        <section class="admin-preferences">

            <div>

                <h3>
                    <?php
                    echo htmlspecialchars(
                        ak360_translate('preferences'),
                        ENT_QUOTES,
                        'UTF-8'
                    );
                    ?>
                </h3>

                <p>
                    <?php echo ak360_t('manage_lang_currency_desc'); ?>
                </p>

            </div>

            <a
                href="../auth/preferences.php"
                class="admin-preferences-button"
            >
                <?php
                echo htmlspecialchars(
                    ak360_translate('preferences'),
                    ENT_QUOTES,
                    'UTF-8'
                );
                ?>

                <span aria-hidden="true">&rarr;</span>
            </a>

        </section>

    </div>

</div>

<?php
// Include the shared website footer.
require_once __DIR__ . '/../includes/footer.php';
?>

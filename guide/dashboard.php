<?php
// =====================================================
// AKWAABA 360
// TOUR GUIDE DASHBOARD
// =====================================================

// Load the reusable authentication functions.
require_once __DIR__ . '/../includes/auth.php';

// Allow only logged-in guides to access this dashboard.
requireRole(['guide'], '../auth/login.php');

// Load the central language translation system.
require_once __DIR__ . '/../includes/language.php';

// =====================================================
// RETRIEVE GUIDE ACCOUNT INFORMATION
// =====================================================

// Get the guide's account role from the session.
$userRole = strtolower($_SESSION['user_role'] ?? 'guide');

// Get the logged-in guide's name safely.
$userName = $_SESSION['user_name'] ?? '';

// Build the translation key for the account role.
$roleTranslationKey = 'role_' . $userRole;

// Translate the account role.
// Fall back to English if the selected language has no translation.
$translatedRole = $languageTranslations[$currentLanguage][$roleTranslationKey]
    ?? $languageTranslations['en'][$roleTranslationKey]
    ?? ucfirst($userRole);

// Safely prepare the guide's name for display.
$safeUserName = htmlspecialchars(
    $userName,
    ENT_QUOTES,
    'UTF-8'
);

// Safely prepare the translated role.
$safeTranslatedRole = htmlspecialchars(
    $translatedRole,
    ENT_QUOTES,
    'UTF-8'
);

// Load the shared website header and navigation.
require_once __DIR__ . '/../includes/header.php';
?>

<style>

/* =====================================================
   GUIDE DASHBOARD BASE
   ===================================================== */

.guide-dashboard { /* Begin rules for .guide-dashboard */
    min-height: 75vh; /* Ensure minimum height of 75vh */
    padding: 12px 0 40px; /* Set inner padding to 12px 0 40px */
    background: transparent; /* Set background fill to transparent */
}

.guide-container { /* Begin rules for .guide-container */
    width: 100%; /* Set width to 100% */
    max-width: 1160px; /* Constrain maximum width to 1160px */
    margin: 0 auto; /* Set outer margin spacing to 0 auto */
}

/* =====================================================
   GUIDE WELCOME PANEL
   ===================================================== */

.guide-welcome { /* Begin rules for .guide-welcome */
    position: relative; /* Set positioning context to relative */
    overflow: hidden; /* Control content overflow (hidden) */
    display: flex; /* Set layout display mode to flex */
    flex-direction: column; /* Arrange flex items along column axis */
    justify-content: center; /* Distribute items along main axis (center) */
    min-height: 310px; /* Ensure minimum height of 310px */
    padding: 55px 60px; /* Set inner padding to 55px 60px */
    border-radius: 7px; /* Round corners by 7px */
    background: linear-gradient(135deg, var(--night, #12100c) 0%, var(--night-soft, #1d1a14) 100%); /* Set background fill to linear-gradient(135deg, var(--night, #12100c) 0%, var(--night-soft, #1d1a14) 100%) */
    color: var(--paper, #f4ede1); /* Set foreground text color to var(--paper, #f4ede1) */
}

/* Decorative heritage-inspired circular detail. */
.guide-welcome::before { /* Begin rules for .guide-welcome::before */
    content: ""; /* Insert pseudo-element content ("") */
    position: absolute; /* Set positioning context to absolute */
    right: -100px; /* Offset from right edge by -100px */
    bottom: -200px; /* Offset from bottom edge by -200px */
    width: 430px; /* Set width to 430px */
    height: 430px; /* Set height to 430px */
    border: 1px solid rgba(217, 162, 39, 0.28); /* Draw border (1px solid rgba(217, 162, 39, 0.28)) */
    border-radius: 50%; /* Round corners by 50% */
    pointer-events: none; /* Disable pointer hit-testing (none) */
}

.guide-welcome::after { /* Begin rules for .guide-welcome::after */
    content: ""; /* Insert pseudo-element content ("") */
    position: absolute; /* Set positioning context to absolute */
    right: 25px; /* Offset from right edge by 25px */
    bottom: -145px; /* Offset from bottom edge by -145px */
    width: 290px; /* Set width to 290px */
    height: 290px; /* Set height to 290px */
    border: 1px solid rgba(244, 237, 225, 0.09); /* Draw border (1px solid rgba(244, 237, 225, 0.09)) */
    border-radius: 50%; /* Round corners by 50% */
    pointer-events: none; /* Disable pointer hit-testing (none) */
}

/* Small heading above the welcome message. */
.guide-eyebrow { /* Begin rules for .guide-eyebrow */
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

/* Main dashboard heading. */
.guide-welcome h1 { /* Begin rules for .guide-welcome h1 */
    position: relative; /* Set positioning context to relative */
    z-index: 1; /* Set stacking layer to 1 */
    max-width: 750px; /* Constrain maximum width to 750px */
    margin: 0 0 18px; /* Set outer margin spacing to 0 0 18px */
    color: var(--white, #ffffff); /* Set foreground text color to var(--white, #ffffff) */
    font-family: var(--f-display, 'Cormorant Garamond', Georgia, serif); /* Use font family var(--f-display, 'Cormorant Garamond', Georgia, serif) */
    font-size: clamp(35px, 5vw, 52px); /* Set text size to clamp(35px, 5vw, 52px) */
    font-weight: 500; /* Set font weight to 500 */
    line-height: 1.15; /* Set line height to 1.15 */
}

/* Guide introduction. */
.guide-welcome-description { /* Begin rules for .guide-welcome-description */
    position: relative; /* Set positioning context to relative */
    z-index: 1; /* Set stacking layer to 1 */
    max-width: 620px; /* Constrain maximum width to 620px */
    margin: 0; /* Set outer margin spacing to 0 */
    color: #e4d9c7; /* Set foreground text color to #e4d9c7 */
    font-family: var(--f-body, 'Jost', sans-serif); /* Use font family var(--f-body, 'Jost', sans-serif) */
    font-size: 15px; /* Set text size to 15px */
    line-height: 1.8; /* Set line height to 1.8 */
}

/* =====================================================
   GUIDE WORKSPACE INTRODUCTION
   ===================================================== */

.guide-section { /* Begin rules for .guide-section */
    margin-top: 55px; /* Add top margin of 55px */
}

.guide-section-heading { /* Begin rules for .guide-section-heading */
    margin: 0 0 10px; /* Set outer margin spacing to 0 0 10px */
    color: var(--ink, #1b1813); /* Set foreground text color to var(--ink, #1b1813) */
    font-family: var(--f-display, 'Cormorant Garamond', Georgia, serif); /* Use font family var(--f-display, 'Cormorant Garamond', Georgia, serif) */
    font-size: 30px; /* Set text size to 30px */
    font-weight: 500; /* Set font weight to 500 */
}

.guide-heading-line { /* Begin rules for .guide-heading-line */
    width: 48px; /* Set width to 48px */
    height: 3px; /* Set height to 3px */
    margin: 18px 0 25px; /* Set outer margin spacing to 18px 0 25px */
    background: var(--gold, #d9a227); /* Set background fill to var(--gold, #d9a227) */
}

/* =====================================================
   GUIDE INFORMATION CARDS
   ===================================================== */

.guide-information-grid { /* Begin rules for .guide-information-grid */
    display: grid; /* Set layout display mode to grid */
    grid-template-columns: repeat(2, minmax(0, 1fr)); /* Define CSS grid columns (repeat(2, minmax(0, 1fr))) */
    gap: 22px; /* Set spacing gap to 22px */
}

/* Individual information card. */
.guide-information-card { /* Begin rules for .guide-information-card */
    display: flex; /* Set layout display mode to flex */
    flex-direction: column; /* Arrange flex items along column axis */
    align-items: flex-start; /* Align items along cross axis (flex-start) */
    min-height: 225px; /* Ensure minimum height of 225px */
    padding: 30px; /* Set inner padding to 30px */
    border: 1px solid var(--hairline, rgba(27, 24, 19, 0.11)); /* Draw border (1px solid var(--hairline, rgba(27, 24, 19, 0.11))) */
    border-radius: 6px; /* Round corners by 6px */
    background: var(--surface, #fbf8f2); /* Set background fill to var(--surface, #fbf8f2) */
    color: inherit; /* Inherit editorial ink colors when rendered as an anchor link */
    text-decoration: none; /* Remove default underline on clickable card links */
    transition: /* Begin multi-line transition value */
        transform 0.2s ease, /* Continuation of multi-line value */
        border-color 0.2s ease, /* Continuation of multi-line value */
        box-shadow 0.2s ease; /* End multi-line property value */
}

/* Subtle card hover effect. */
.guide-information-card:hover { /* Begin rules for .guide-information-card:hover */
    transform: translateY(-3px); /* Apply 2D transform (translateY(-3px)) */
    border-color: var(--gold, #d9a227); /* Set border color to var(--gold, #d9a227) */
    box-shadow: var(--shadow-calm-hover, 0 22px 48px rgba(18, 16, 12, 0.12)); /* Apply elevation shadow (var(--shadow-calm-hover, 0 22px 48px rgba(18, 16, 12, 0.12))) */
}

/* Icon background. */
.guide-card-icon { /* Begin rules for .guide-card-icon */
    display: flex; /* Set layout display mode to flex */
    align-items: center; /* Align items along cross axis (center) */
    justify-content: center; /* Distribute items along main axis (center) */
    width: 49px; /* Set width to 49px */
    height: 49px; /* Set height to 49px */
    margin-bottom: 22px; /* Add bottom margin of 22px */
    border-radius: 4px; /* Round corners by 4px */
    background: var(--gold-soft, rgba(217, 162, 39, 0.14)); /* Set background fill to var(--gold-soft, rgba(217, 162, 39, 0.14)) */
    color: var(--ink, #1b1813); /* Set foreground text color to var(--ink, #1b1813) */
}

/* SVG icon appearance. */
.guide-card-icon svg { /* Begin rules for .guide-card-icon svg */
    width: 24px; /* Set width to 24px */
    height: 24px; /* Set height to 24px */
    fill: none; /* Set SVG fill to none */
    stroke: currentColor; /* Set SVG stroke color to currentColor */
    stroke-width: 1.7; /* Set SVG stroke thickness to 1.7 */
    stroke-linecap: round; /* Round SVG line ends (round) */
    stroke-linejoin: round; /* Round SVG path corners (round) */
}

/* Card heading. */
.guide-information-card h3 { /* Begin rules for .guide-information-card h3 */
    margin: 0 0 10px; /* Set outer margin spacing to 0 0 10px */
    color: var(--ink, #1b1813); /* Set foreground text color to var(--ink, #1b1813) */
    font-family: var(--f-display, 'Cormorant Garamond', Georgia, serif); /* Use font family var(--f-display, 'Cormorant Garamond', Georgia, serif) */
    font-size: 24px; /* Set text size to 24px */
    font-weight: 500; /* Set font weight to 500 */
}

/* Card description. */
.guide-information-card p { /* Begin rules for .guide-information-card p */
    margin: 0; /* Set outer margin spacing to 0 */
    color: var(--ink-soft, #5b5348); /* Set foreground text color to var(--ink-soft, #5b5348) */
    font-family: var(--f-body, 'Jost', sans-serif); /* Use font family var(--f-body, 'Jost', sans-serif) */
    font-size: 14px; /* Set text size to 14px */
    line-height: 1.8; /* Set line height to 1.8 */
}

/* =====================================================
   GUIDE ACCOUNT DETAILS
   ===================================================== */

.guide-account-panel { /* Begin rules for .guide-account-panel */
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

.guide-account-heading { /* Begin rules for .guide-account-heading */
    margin: 0 0 8px; /* Set outer margin spacing to 0 0 8px */
    color: var(--ink, #1b1813); /* Set foreground text color to var(--ink, #1b1813) */
    font-family: var(--f-display, 'Cormorant Garamond', Georgia, serif); /* Use font family var(--f-display, 'Cormorant Garamond', Georgia, serif) */
    font-size: 25px; /* Set text size to 25px */
    font-weight: 500; /* Set font weight to 500 */
}

.guide-account-description { /* Begin rules for .guide-account-description */
    margin: 0; /* Set outer margin spacing to 0 */
    color: var(--ink-soft, #5b5348); /* Set foreground text color to var(--ink-soft, #5b5348) */
    font-family: var(--f-body, 'Jost', sans-serif); /* Use font family var(--f-body, 'Jost', sans-serif) */
    font-size: 14px; /* Set text size to 14px */
    line-height: 1.7; /* Set line height to 1.7 */
}

/* Role information display. */
.guide-role-display { /* Begin rules for .guide-role-display */
    display: flex; /* Set layout display mode to flex */
    flex-direction: column; /* Arrange flex items along column axis */
    gap: 7px; /* Set spacing gap to 7px */
    min-width: 155px; /* Set minimum width to 155px */
    padding: 15px 20px; /* Set inner padding to 15px 20px */
    border-left: 3px solid var(--gold, #d9a227); /* Draw left accent border (3px solid var(--gold, #d9a227)) */
    background: var(--paper, #f4ede1); /* Set background fill to var(--paper, #f4ede1) */
}

.guide-role-label { /* Begin rules for .guide-role-label */
    color: var(--ink-muted, #7a7062); /* Set foreground text color to var(--ink-muted, #7a7062) */
    font-family: var(--f-body, 'Jost', sans-serif); /* Use font family var(--f-body, 'Jost', sans-serif) */
    font-size: 11px; /* Set text size to 11px */
    font-weight: 600; /* Set font weight to 600 */
    letter-spacing: 1px; /* Adjust letter spacing to 1px */
    text-transform: uppercase; /* Transform text casing to uppercase */
}

.guide-role-value { /* Begin rules for .guide-role-value */
    color: var(--ink, #1b1813); /* Set foreground text color to var(--ink, #1b1813) */
    font-family: var(--f-body, 'Jost', sans-serif); /* Use font family var(--f-body, 'Jost', sans-serif) */
    font-size: 14px; /* Set text size to 14px */
    font-weight: 600; /* Set font weight to 600 */
}

/* =====================================================
   PREFERENCES ACTION
   ===================================================== */

.guide-preferences { /* Begin rules for .guide-preferences */
    display: flex; /* Set layout display mode to flex */
    justify-content: space-between; /* Distribute items along main axis (space-between) */
    align-items: center; /* Align items along cross axis (center) */
    gap: 25px; /* Set spacing gap to 25px */
    margin-top: 22px; /* Add top margin of 22px */
    padding: 27px 32px; /* Set inner padding to 27px 32px */
    border: 1px solid var(--hairline, rgba(27, 24, 19, 0.11)); /* Draw border (1px solid var(--hairline, rgba(27, 24, 19, 0.11))) */
    border-radius: 6px; /* Round corners by 6px */
    background: var(--surface, #fbf8f2); /* Set background fill to var(--surface, #fbf8f2) */
}

.guide-preferences h3 { /* Begin rules for .guide-preferences h3 */
    margin: 0 0 7px; /* Set outer margin spacing to 0 0 7px */
    color: var(--ink, #1b1813); /* Set foreground text color to var(--ink, #1b1813) */
    font-family: var(--f-display, 'Cormorant Garamond', Georgia, serif); /* Use font family var(--f-display, 'Cormorant Garamond', Georgia, serif) */
    font-size: 23px; /* Set text size to 23px */
    font-weight: 500; /* Set font weight to 500 */
}

.guide-preferences p { /* Begin rules for .guide-preferences p */
    margin: 0; /* Set outer margin spacing to 0 */
    color: var(--ink-soft, #5b5348); /* Set foreground text color to var(--ink-soft, #5b5348) */
    font-family: var(--f-body, 'Jost', sans-serif); /* Use font family var(--f-body, 'Jost', sans-serif) */
    font-size: 14px; /* Set text size to 14px */
    line-height: 1.7; /* Set line height to 1.7 */
}

/* Preferences button. */
.guide-preferences-button { /* Begin rules for .guide-preferences-button */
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

.guide-preferences-button:hover { /* Begin rules for .guide-preferences-button:hover */
    border-color: var(--gold, #d9a227); /* Set border color to var(--gold, #d9a227) */
    background: var(--gold, #d9a227); /* Set background fill to var(--gold, #d9a227) */
    color: var(--night, #12100c); /* Set foreground text color to var(--night, #12100c) */
}

/* =====================================================
   RESPONSIVE DESIGN
   ===================================================== */

@media (max-width: 768px) { /* Apply responsive layout for (max-width: 768px) */

    .guide-dashboard { /* Begin rules for .guide-dashboard */
        padding: 35px 18px 55px; /* Set inner padding to 35px 18px 55px */
    }

    .guide-welcome { /* Begin rules for .guide-welcome */
        min-height: 275px; /* Ensure minimum height of 275px */
        padding: 38px 30px; /* Set inner padding to 38px 30px */
    }

    .guide-welcome h1 { /* Begin rules for .guide-welcome h1 */
        font-size: 37px; /* Set text size to 37px */
    }

    .guide-section { /* Begin rules for .guide-section */
        margin-top: 42px; /* Add top margin of 42px */
    }

    .guide-information-grid { /* Begin rules for .guide-information-grid */
        grid-template-columns: 1fr; /* Define CSS grid columns (1fr) */
        gap: 16px; /* Set spacing gap to 16px */
    }

    .guide-information-card { /* Begin rules for .guide-information-card */
        min-height: 190px; /* Ensure minimum height of 190px */
        padding: 25px; /* Set inner padding to 25px */
    }

    .guide-account-panel { /* Begin rules for .guide-account-panel */
        align-items: flex-start; /* Align items along cross axis (flex-start) */
        flex-direction: column; /* Arrange flex items along column axis */
        padding: 25px; /* Set inner padding to 25px */
    }

    .guide-role-display { /* Begin rules for .guide-role-display */
        width: 100%; /* Set width to 100% */
        box-sizing: border-box; /* Include padding and border in size (border-box) */
    }

    .guide-preferences { /* Begin rules for .guide-preferences */
        align-items: flex-start; /* Align items along cross axis (flex-start) */
        flex-direction: column; /* Arrange flex items along column axis */
        padding: 25px; /* Set inner padding to 25px */
    }

    .guide-preferences-button { /* Begin rules for .guide-preferences-button */
        width: 100%; /* Set width to 100% */
        box-sizing: border-box; /* Include padding and border in size (border-box) */
    }
}

@media (max-width: 480px) { /* Apply responsive layout for (max-width: 480px) */

    .guide-dashboard { /* Begin rules for .guide-dashboard */
        padding: 25px 14px 45px; /* Set inner padding to 25px 14px 45px */
    }

    .guide-welcome { /* Begin rules for .guide-welcome */
        min-height: 255px; /* Ensure minimum height of 255px */
        padding: 30px 23px; /* Set inner padding to 30px 23px */
    }

    .guide-welcome h1 { /* Begin rules for .guide-welcome h1 */
        font-size: 31px; /* Set text size to 31px */
    }

    .guide-welcome-description { /* Begin rules for .guide-welcome-description */
        font-size: 13px; /* Set text size to 13px */
    }

    .guide-section-heading { /* Begin rules for .guide-section-heading */
        font-size: 25px; /* Set text size to 25px */
    }

    .guide-account-panel, /* Also target .guide-account-panel */
    .guide-preferences { /* Begin rules for .guide-preferences */
        padding: 22px; /* Set inner padding to 22px */
    }
}

</style>

<!-- =====================================================
     GUIDE DASHBOARD CONTENT
     ===================================================== -->

<div class="guide-dashboard">

    <div class="guide-container">

        <!-- =================================================
             PERSONAL WELCOME PANEL
             ================================================= -->

        <section class="guide-welcome">

            <!-- Identify the guide's workspace. -->
            <p class="guide-eyebrow">
                <?php echo ak360_t('guide_dashboard_title'); ?>
            </p>

            <!-- Display a personalised greeting. -->
            <h1>
                <?php echo ak360_t('guide_welcome'); ?>
                <?php echo $safeUserName; ?>!
            </h1>

            <!-- Introduce the guide's workspace. -->
            <p class="guide-welcome-description">
                <?php echo ak360_t('guide_welcome_desc'); ?>
            </p>

        </section>

        <!-- =================================================
             GUIDE WORKSPACE INFORMATION
             ================================================= -->

        <section class="guide-section">

            <h2 class="guide-section-heading">
                <?php echo ak360_t('guide_workspace_title'); ?>
            </h2>

            <div class="guide-heading-line"></div>

            <div class="guide-information-grid">

                <!-- Guide activities card linking to guide/activities.php. -->
                <a
                    href="activities.php"
                    class="guide-information-card"
                    aria-label="<?php echo ak360_t('guide_activities_title'); ?>"
                >

                    <div class="guide-card-icon">

                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"/>
                            <path d="m15.5 8.5-2.2 4.8-4.8 2.2 2.2-4.8 4.8-2.2Z"/>
                        </svg>

                    </div>

                    <h3><?php echo ak360_t('guide_activities_title'); ?></h3>

                    <p>
                        <?php echo ak360_t('guide_activities_desc'); ?>
                    </p>

                </a>

                <!-- Professional profile card linking to guide/profile.php. -->
                <a
                    href="profile.php"
                    class="guide-information-card"
                    aria-label="<?php echo ak360_t('professional_profile'); ?>"
                >

                    <div class="guide-card-icon">

                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="12" cy="8" r="4"/>
                            <path d="M4 21a8 8 0 0 1 16 0"/>
                        </svg>

                    </div>

                    <h3><?php echo ak360_t('professional_profile'); ?></h3>

                    <p>
                        <?php echo ak360_t('guide_profile_desc'); ?>
                    </p>

                </a>

            </div>

        </section>

        <!-- =================================================
             GUIDE ACCOUNT DETAILS
             ================================================= -->

        <section class="guide-account-panel">

            <div>

                <h2 class="guide-account-heading">
                    <?php echo ak360_t('guide_account_role'); ?>
                </h2>

                <p class="guide-account-description">
                    <?php echo ak360_t('guide_account_desc'); ?>
                </p>

            </div>

            <!-- Display the translated account role. -->
            <div class="guide-role-display">

                <span class="guide-role-label">
                    <?php echo ak360_t('guide_account_role'); ?>
                </span>

                <span class="guide-role-value">
                    <?php echo $safeTranslatedRole; ?>
                </span>

            </div>

        </section>

        <!-- =================================================
             GUIDE PREFERENCES
             ================================================= -->

        <section class="guide-preferences">

            <div>

                <h3>
                    <?php echo ak360_t('preferences'); ?>
                </h3>

                <p>
                    <?php echo ak360_t('manage_lang_currency_desc'); ?>
                </p>

            </div>

            <!-- Link to the existing preferences page. -->
            <a
                href="../auth/preferences.php"
                class="guide-preferences-button"
            >
                <?php echo ak360_t('preferences'); ?>

                <span aria-hidden="true">&rarr;</span>
            </a>

        </section>

    </div>

</div>

<?php
// Include the shared website footer.
require_once __DIR__ . '/../includes/footer.php';
?>

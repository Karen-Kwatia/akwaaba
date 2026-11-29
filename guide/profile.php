<?php
// =====================================================
// AKWAABA 360
// GUIDE PROFESSIONAL PROFILE (guide/profile.php)
// =====================================================

// Load central authentication, session restore, and PDO database connection.
require_once __DIR__ . '/../includes/auth.php'; // Initialize auth session and $pdo

// Allow only logged-in tour guides to access their professional profile.
requireRole(['guide'], '../auth/login.php'); // Enforce guide-only role access

// Load the central 4-language translation system.
require_once __DIR__ . '/../includes/language.php'; // Provide ak360_t() and ak360_t_value()

// Helper to HTML-escape dynamic text safely.
function guideProfEsc($value): string // Convert any value to an HTML-safe UTF-8 string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); // Escape special HTML characters
}

// Helper to build two-letter initials when no guide photo exists on disk.
function guideInitials(string $fullName): string // Derive up to two uppercase initials
{
    $parts = preg_split('/\s+/', trim($fullName)); // Split full name on whitespace
    $out = ''; // Initialize initials buffer
    foreach ($parts as $p) { // Loop over each word
        if ($p !== '') { // Skip empty tokens
            $out .= strtoupper(mb_substr($p, 0, 1)); // Append uppercase initial
            if (strlen($out) >= 2) { // Stop after two letters
                break; // Exit loop
            }
        }
    }
    return $out !== '' ? $out : 'TG'; // Default to 'TG' when name is blank
}

// Generate a CSRF security token for profile updates.
if (empty($_SESSION['guide_profile_csrf'])) { // Initialize CSRF token once per session
    $_SESSION['guide_profile_csrf'] = bin2hex(random_bytes(32)); // Generate 64-char random hex token
}
$csrfToken = $_SESSION['guide_profile_csrf']; // Read active CSRF token

// Read and clear any one-time flash message from the previous save.
$flashMessage = $_SESSION['guide_prof_flash'] ?? ''; // Retrieve feedback notice
$flashType = $_SESSION['guide_prof_flash_type'] ?? 'success'; // Retrieve banner type
unset($_SESSION['guide_prof_flash'], $_SESSION['guide_prof_flash_type']); // Ensure notice displays once

$userId = (int) $_SESSION['user_id']; // Integer ID of the logged-in guide user

// =====================================================
// HANDLE PROFILE UPDATE SUBMISSION (POST)
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') { // Process submitted professional profile changes
    $submittedToken = (string) ($_POST['csrf_token'] ?? ''); // Read submitted CSRF token
    $fullName = trim((string) ($_POST['full_name'] ?? '')); // Read updated full name
    $siteId = (int) ($_POST['site_id'] ?? 0); // Read assigned destination ID
    $yearsExp = max(0, min(60, (int) ($_POST['years_experience'] ?? 0))); // Clamp experience between 0 and 60
    $bio = trim((string) ($_POST['bio'] ?? '')); // Read guide biography
    $selectedLangs = is_array($_POST['language_ids'] ?? null) ? array_map('intval', $_POST['language_ids']) : []; // Read checked language IDs

    if (!hash_equals($csrfToken, $submittedToken)) { // Verify CSRF token
        $_SESSION['guide_prof_flash'] = 'Session expired. Please refresh and try again.'; // Set CSRF error notice
        $_SESSION['guide_prof_flash_type'] = 'error'; // Mark banner as error
    } elseif ($fullName === '' || $siteId <= 0) { // Require name and assigned destination
        $_SESSION['guide_prof_flash'] = 'Full name and assigned destination are required.'; // Set validation error notice
        $_SESSION['guide_prof_flash_type'] = 'error'; // Mark banner as error
    } else { // Save profile, user name, and spoken languages inside one atomic transaction
        try { // Wrap multi-table write in try/catch
            $pdo->beginTransaction(); // Start database transaction

            // Update the guide's display name in users and sync the active session.
            $uStmt = $pdo->prepare("UPDATE users SET name = ? WHERE id = ?"); // Prepare user name update
            $uStmt->execute([$fullName, $userId]); // Save new full name
            $_SESSION['user_name'] = $fullName; // Refresh session display name immediately

            // Check whether a guides row already exists for this user.
            $gCheck = $pdo->prepare("SELECT id FROM guides WHERE user_id = ? LIMIT 1"); // Lookup existing guide profile
            $gCheck->execute([$userId]); // Bind user_id
            $existingGuideId = (int) ($gCheck->fetchColumn() ?: 0); // Read existing guide ID or 0

            if ($existingGuideId > 0) { // Update existing guide profile row
                $gUpd = $pdo->prepare("UPDATE guides SET site_id = ?, bio = ?, years_experience = ? WHERE id = ?"); // Prepare update
                $gUpd->execute([$siteId, $bio, $yearsExp, $existingGuideId]); // Save updated site, bio, experience
                $guideId = $existingGuideId; // Keep guide ID for guide_languages sync
            } else { // Insert a new guide profile row when none exists yet
                $gIns = $pdo->prepare("INSERT INTO guides (user_id, site_id, bio, years_experience) VALUES (?, ?, ?, ?)"); // Prepare insert
                $gIns->execute([$userId, $siteId, $bio, $yearsExp]); // Insert guide record
                $guideId = (int) $pdo->lastInsertId(); // Capture newly created guide ID
            }

            // Replace guide_languages rows with the guide's checked languages.
            $delLangs = $pdo->prepare("DELETE FROM guide_languages WHERE guide_id = ?"); // Clear previous language assignments
            $delLangs->execute([$guideId]); // Execute cleanup

            $validLangIds = array_map('intval', $pdo->query("SELECT id FROM languages")->fetchAll(PDO::FETCH_COLUMN)); // Load valid language IDs
            $insLang = $pdo->prepare("INSERT IGNORE INTO guide_languages (guide_id, language_id) VALUES (?, ?)"); // Prepare language assignment insert
            foreach (array_unique($selectedLangs) as $lid) { // Insert each validated checked language
                if (in_array($lid, $validLangIds, true)) { // Guard against tampered IDs
                    $insLang->execute([$guideId, $lid]); // Link language to guide
                }
            }

            $pdo->commit(); // Commit all user, guide, and language changes atomically
            $_SESSION['guide_prof_flash'] = 'Professional profile updated successfully.'; // Set success notice
            $_SESSION['guide_prof_flash_type'] = 'success'; // Mark banner as success
        } catch (Throwable $e) { // Roll back cleanly on any SQL error
            if ($pdo->inTransaction()) { // Check if transaction is still open
                $pdo->rollBack(); // Revert partial changes
            }
            error_log('Guide profile update error: ' . $e->getMessage()); // Log technical details privately
            $_SESSION['guide_prof_flash'] = 'Could not update profile. Please try again.'; // Set friendly error notice
            $_SESSION['guide_prof_flash_type'] = 'error'; // Mark banner as error
        }
    }

    header('Location: profile.php'); // Redirect using Post/Redirect/Get
    exit; // Stop execution immediately
}

// =====================================================
// LOAD CURRENT GUIDE PROFILE, SITES & LANGUAGES
// =====================================================

// Fetch the guide's user info and linked guide profile details.
$userStmt = $pdo->prepare("SELECT id, name, email, role, country, created_at FROM users WHERE id = ? LIMIT 1"); // Prepare user lookup
$userStmt->execute([$userId]); // Bind user_id
$userRow = $userStmt->fetch(PDO::FETCH_ASSOC) ?: []; // Fetch user details

$guideStmt = $pdo->prepare( // Prepare guide profile lookup with assigned destination name
    "SELECT g.*, s.name AS site_name
     FROM guides g
     LEFT JOIN sites s ON s.id = g.site_id
     WHERE g.user_id = ?
     LIMIT 1"
);
$guideStmt->execute([$userId]); // Bind user_id
$guideRow = $guideStmt->fetch(PDO::FETCH_ASSOC) ?: null; // Fetch guide profile row

// Load active sites and all supported languages for the edit form.
$activeSites = $pdo->query("SELECT id, name FROM sites WHERE status = 'active' ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC); // Fetch active sites
$allLanguages = $pdo->query("SELECT id, name FROM languages ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC); // Fetch all languages

// Load currently assigned language IDs and readable names for this guide.
$guideLangIds = []; // Holds integer language IDs spoken by this guide
$guideLangNames = []; // Holds translated language labels for preview
if ($guideRow) { // Query spoken languages only if guide profile exists
    $glStmt = $pdo->prepare( // Prepare guide_languages lookup
        "SELECT l.id, l.name
         FROM guide_languages gl
         INNER JOIN languages l ON l.id = gl.language_id
         WHERE gl.guide_id = ?
         ORDER BY l.name ASC"
    );
    $glStmt->execute([(int) $guideRow['id']]); // Bind guide ID
    foreach ($glStmt->fetchAll(PDO::FETCH_ASSOC) as $lRow) { // Collect IDs and names
        $guideLangIds[] = (int) $lRow['id']; // Store integer language ID
        $guideLangNames[] = ak360_t_value('lang', $lRow['name']); // Store translated language label
    }
}

// Check whether the guide's stored photo exists physically on disk.
$photoPath = ltrim(trim((string) ($guideRow['photo'] ?? '')), '/'); // Normalize stored photo path
$hasPhoto = $photoPath !== '' && file_exists(__DIR__ . '/../' . $photoPath); // Verify file existence on disk

// Load the shared website header and Calm Premium stylesheets.
require_once __DIR__ . '/../includes/header.php'; // Render shared top navigation
?>

<style>
/* Guide profile layout matching the warm Ghanaian editorial design system. */
.guide-prof-page { padding: 12px 0 48px; } /* Set vertical page spacing */
.guide-prof-container { width: 100%; max-width: 1160px; margin: 0 auto; } /* Center container at 1160px */
.guide-prof-hero { display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 20px; padding: 40px 44px; border-radius: 8px; background: linear-gradient(135deg, var(--night, #12100c) 0%, var(--night-soft, #1d1a14) 100%); color: var(--paper, #f4ede1); margin-bottom: 30px; } /* Style obsidian hero banner */
.guide-prof-hero h1 { margin: 0 0 10px; color: var(--white, #ffffff); font-family: var(--f-display); font-size: clamp(32px, 4.5vw, 48px); font-weight: 400; } /* Style headline */
.guide-prof-hero p { margin: 0; color: #e4d9c7; max-width: 62ch; font-size: 14px; } /* Style subtitle */
.guide-prof-eyebrow { margin: 0 0 10px; color: var(--gold, #d9a227); font-size: 11px; font-weight: 600; letter-spacing: 0.24em; text-transform: uppercase; } /* Style gold eyebrow */
.guide-prof-grid { display: grid; grid-template-columns: 340px minmax(0, 1fr); gap: 26px; align-items: start; } /* Two-column preview + edit layout */
.guide-prof-card { padding: 28px; background: var(--surface, #fbf8f2); border: 1px solid var(--hairline); border-radius: 6px; box-shadow: var(--shadow-calm); } /* Style warm ivory card */
.guide-prof-card h2 { margin: 0 0 16px; font-family: var(--f-display); font-size: 28px; font-weight: 500; color: var(--ink); } /* Style card heading */
.guide-avatar-box { width: 100%; height: 210px; border-radius: 6px; overflow: hidden; margin-bottom: 20px; background: linear-gradient(135deg, var(--night), var(--forest-deep)); display: grid; place-items: center; color: var(--gold); font-family: var(--f-display); font-size: 56px; letter-spacing: 0.08em; } /* Style initials/photo frame */
.guide-avatar-box img { width: 100%; height: 100%; object-fit: cover; display: block; } /* Fill photo frame cleanly */
.guide-meta-list { list-style: none; padding: 0; margin: 16px 0 0; } /* Reset preview metadata list */
.guide-meta-list li { padding: 10px 0; border-bottom: 1px solid var(--hairline); font-size: 14px; color: var(--ink-soft); } /* Style metadata row */
.guide-meta-list strong { display: block; font-size: 11px; letter-spacing: 0.14em; text-transform: uppercase; color: var(--ink-muted); margin-bottom: 3px; } /* Style metadata label */
.guide-field { margin-bottom: 18px; } /* Vertical spacing between form fields */
.guide-field label { display: block; margin-bottom: 8px; } /* Label spacing */
.guide-lang-checks { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 8px; } /* Wrapping language checkbox grid */
.guide-lang-check { display: inline-flex; align-items: center; gap: 8px; padding: 10px 14px; border: 1px solid var(--hairline-strong); border-radius: 4px; background: var(--white); cursor: pointer; font-size: 13px; text-transform: none; letter-spacing: 0; font-weight: 500; } /* Style language checkbox pill */
.guide-prof-flash { padding: 14px 18px; border-radius: 6px; margin-bottom: 22px; font-size: 14px; font-weight: 500; } /* Base flash notice */
.guide-prof-flash.success { background: var(--forest-soft); border-left: 3px solid var(--forest); color: var(--forest); } /* Success banner colors */
.guide-prof-flash.error { background: var(--clay-soft); border-left: 3px solid var(--clay); color: var(--clay); } /* Error banner colors */
@media (max-width: 860px) { .guide-prof-grid { grid-template-columns: 1fr; } .guide-prof-hero { padding: 28px 22px; } } /* Stack preview above form on tablets/phones */
</style>

<!-- Guide Professional Profile main wrapper. -->
<div class="guide-prof-page">
    <!-- Centered container. -->
    <div class="guide-prof-container">

        <!-- Dark editorial hero banner. -->
        <section class="guide-prof-hero">
            <div>
                <p class="guide-prof-eyebrow"><?php echo ak360_t('guide_eyebrow_profile'); // Translated eyebrow ?></p>
                <h1><?php echo ak360_t('professional_profile'); // Translated Professional Profile title ?></h1>
                <p><?php echo ak360_t('guide_profile_subtitle'); // Translated subtitle ?></p>
            </div>
            <a href="dashboard.php" class="btn btn-secondary">&larr; <?php echo ak360_t('back_to_guide_dashboard'); // Back link ?></a>
        </section>

        <?php if ($flashMessage !== ''): // Render flash notice after profile save ?>
            <div class="guide-prof-flash <?php echo guideProfEsc($flashType); ?>" role="status">
                <?php echo guideProfEsc($flashMessage); // Display escaped feedback ?>
            </div>
        <?php endif; ?>

        <!-- Two-column layout: Public Preview card + Profile Edit Form. -->
        <div class="guide-prof-grid">

            <!-- Left column: how visitors see this guide on destination.php. -->
            <aside class="guide-prof-card">
                <h2><?php echo ak360_t('public_preview_heading'); // Public Visitor Preview heading ?></h2>

                <div class="guide-avatar-box">
                    <?php if ($hasPhoto): // Show uploaded guide photograph when present on disk ?>
                        <img src="/akwaaba/<?php echo guideProfEsc($photoPath); ?>" alt="<?php echo guideProfEsc($userRow['name'] ?? ''); ?>">
                    <?php else: // Fall back to crisp editorial initials avatar ?>
                        <span><?php echo guideProfEsc(guideInitials((string) ($userRow['name'] ?? ''))); ?></span>
                    <?php endif; ?>
                </div>

                <h3 style="margin: 0 0 6px; font-size: 26px;"><?php echo guideProfEsc($userRow['name'] ?? ''); // Guide display name ?></h3>
                <p style="margin: 0; font-size: 13px; color: var(--ink-muted);"><?php echo guideProfEsc($userRow['email'] ?? ''); // Guide email ?></p>

                <ul class="guide-meta-list">
                    <li>
                        <strong><?php echo ak360_t('assigned_destination'); // Assigned Destination label ?></strong>
                        <?php echo guideProfEsc($guideRow['site_name'] ?? ak360_translate('not_specified')); // Site name ?>
                    </li>
                    <li>
                        <strong><?php echo ak360_t('experience_years'); // Experience label ?></strong>
                        <?php echo (int) ($guideRow['years_experience'] ?? 0); ?> <?php echo ak360_t('years_label'); // Years count ?>
                    </li>
                    <li>
                        <strong><?php echo ak360_t('languages_spoken_label'); // Languages label ?></strong>
                        <?php echo !empty($guideLangNames) ? implode(', ', $guideLangNames) : ak360_t('not_specified'); // Spoken languages list ?>
                    </li>
                    <li>
                        <strong><?php echo ak360_t('biography_label'); // Biography label ?></strong>
                        <?php echo !empty($guideRow['bio']) ? nl2br(guideProfEsc($guideRow['bio'])) : ak360_t('not_specified'); // Guide bio ?>
                    </li>
                </ul>
            </aside>

            <!-- Right column: editable guide profile form. -->
            <section class="guide-prof-card">
                <h2><?php echo ak360_t('edit_profile_heading'); // Update Your Guide Profile heading ?></h2>

                <form method="POST" action="profile.php">
                    <input type="hidden" name="csrf_token" value="<?php echo guideProfEsc($csrfToken); ?>">

                    <!-- Full name field. -->
                    <div class="guide-field">
                        <label for="guide-name"><?php echo ak360_t('full_name'); // Full Name label ?></label>
                        <input type="text" id="guide-name" name="full_name" required value="<?php echo guideProfEsc($userRow['name'] ?? ''); ?>">
                    </div>

                    <!-- Assigned destination dropdown. -->
                    <div class="guide-field">
                        <label for="guide-site"><?php echo ak360_t('assigned_destination'); // Assigned Destination label ?></label>
                        <select id="guide-site" name="site_id" required>
                            <?php foreach ($activeSites as $sOpt): // List active destinations ?>
                                <option value="<?php echo (int) $sOpt['id']; ?>" <?php echo ((int) ($guideRow['site_id'] ?? 0) === (int) $sOpt['id']) ? 'selected' : ''; ?>>
                                    <?php echo guideProfEsc($sOpt['name']); // Destination name ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Years of experience input. -->
                    <div class="guide-field">
                        <label for="guide-years"><?php echo ak360_t('years_experience_label'); // Years of Experience label ?></label>
                        <input type="number" id="guide-years" name="years_experience" min="0" max="60" value="<?php echo (int) ($guideRow['years_experience'] ?? 0); ?>" required>
                    </div>

                    <!-- Spoken languages checkboxes. -->
                    <div class="guide-field">
                        <label><?php echo ak360_t('languages_spoken_label'); // Languages Spoken label ?></label>
                        <div class="guide-lang-checks">
                            <?php foreach ($allLanguages as $lOpt): // Render checkbox for each supported language ?>
                                <?php $isChecked = in_array((int) $lOpt['id'], $guideLangIds, true); // Check if guide speaks this language ?>
                                <label class="guide-lang-check">
                                    <input type="checkbox" name="language_ids[]" value="<?php echo (int) $lOpt['id']; ?>" <?php echo $isChecked ? 'checked' : ''; ?>>
                                    <span><?php echo ak360_t_value('lang', $lOpt['name']); // Translated language name ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Guide biography textarea. -->
                    <div class="guide-field">
                        <label for="guide-bio"><?php echo ak360_t('biography_label'); // Biography label ?></label>
                        <textarea id="guide-bio" name="bio" rows="5"><?php echo guideProfEsc($guideRow['bio'] ?? ''); ?></textarea>
                    </div>

                    <!-- Save Changes button. -->
                    <button type="submit" class="btn btn-primary"><?php echo ak360_t('save_changes_btn'); // Save Changes button ?></button>
                </form>
            </section>

        </div>

    </div>
</div>

<?php
// Load the shared website footer.
require_once __DIR__ . '/../includes/footer.php'; // Render shared footer
?>

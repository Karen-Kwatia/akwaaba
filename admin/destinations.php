<?php
// =====================================================
// AKWAABA 360
// ADMIN DESTINATION MANAGEMENT (admin/destinations.php)
// =====================================================

// Load central authentication, session restore, and PDO database connection.
require_once __DIR__ . '/../includes/auth.php'; // Initialize auth session and $pdo

// Restrict this page strictly to logged-in administrators.
requireRole(['admin'], '../auth/login.php'); // Enforce admin-only access

// Load the 4-language translation system.
require_once __DIR__ . '/../includes/language.php'; // Provide ak360_t() and ak360_t_value()

// Helper to HTML-escape dynamic output safely.
function destAdminEsc($value): string // Convert any value into an HTML-safe UTF-8 string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); // Escape special HTML entities and quotes
}

// Generate a CSRF token for all destination management POST actions.
if (empty($_SESSION['admin_destinations_csrf'])) { // Create token once per session
    $_SESSION['admin_destinations_csrf'] = bin2hex(random_bytes(32)); // Store 64-character random hex token
}
$csrfToken = $_SESSION['admin_destinations_csrf']; // Read active CSRF token for forms

// Read and clear any one-time flash message from the previous POST action.
$flashMessage = $_SESSION['admin_dest_flash'] ?? ''; // Retrieve feedback banner message
$flashType = $_SESSION['admin_dest_flash_type'] ?? 'success'; // Retrieve banner style ('success' or 'error')
unset($_SESSION['admin_dest_flash'], $_SESSION['admin_dest_flash_type']); // Ensure flash displays only once

// =====================================================
// HANDLE POST ACTIONS (TOGGLE STATUS, ADD, UPDATE)
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') { // Process submitted destination management forms
    $submittedToken = (string) ($_POST['csrf_token'] ?? ''); // Read submitted CSRF token
    $action = trim((string) ($_POST['action'] ?? '')); // Read requested action type

    if (!hash_equals($csrfToken, $submittedToken)) { // Verify CSRF token matches session token
        $_SESSION['admin_dest_flash'] = 'Session expired. Please refresh and try again.'; // Set CSRF error message
        $_SESSION['admin_dest_flash_type'] = 'error'; // Mark flash banner as error
    } elseif ($action === 'toggle_status') { // Toggle a destination between active and inactive
        $siteId = (int) ($_POST['site_id'] ?? 0); // Read target destination ID
        $newStatus = ($_POST['new_status'] ?? '') === 'active' ? 'active' : 'inactive'; // Whitelist target status

        if ($siteId > 0) { // Proceed only for a valid positive site ID
            $stmt = $pdo->prepare("UPDATE sites SET status = ? WHERE id = ?"); // Prepare parameterized status update
            $stmt->execute([$newStatus, $siteId]); // Apply the new active/inactive status
            $_SESSION['admin_dest_flash'] = 'Destination status updated successfully.'; // Record success flash
            $_SESSION['admin_dest_flash_type'] = 'success'; // Mark flash banner as success
        }
    } elseif ($action === 'save_site') { // Create a new destination or update an existing one
        $siteId = (int) ($_POST['site_id'] ?? 0); // 0 for new site, >0 when editing an existing site
        $name = trim((string) ($_POST['name'] ?? '')); // Read destination name
        $region = trim((string) ($_POST['region'] ?? '')); // Read geographic region
        $category = trim((string) ($_POST['category'] ?? 'Historical Site')); // Read site category
        $description = trim((string) ($_POST['description'] ?? '')); // Read site overview description
        $openingHours = trim((string) ($_POST['opening_hours'] ?? '')); // Read opening hours text
        $accessibility = trim((string) ($_POST['accessibility'] ?? '')); // Read accessibility notes

        if ($name === '' || $region === '') { // Require at least a name and region
            $_SESSION['admin_dest_flash'] = 'Destination name and region are required.'; // Store validation error
            $_SESSION['admin_dest_flash_type'] = 'error'; // Mark flash banner as error
        } else { // Save valid destination record to the database
            try { // Wrap database write in try/catch for clean error handling
                if ($siteId > 0) { // Update an existing destination record
                    $stmt = $pdo->prepare( // Prepare parameterized UPDATE query
                        "UPDATE sites
                         SET name = ?, region = ?, category = ?, description = ?, opening_hours = ?, accessibility = ?
                         WHERE id = ?"
                    );
                    $stmt->execute([$name, $region, $category, $description, $openingHours, $accessibility, $siteId]); // Execute update
                    $_SESSION['admin_dest_flash'] = 'Destination details updated successfully.'; // Set update success notice
                } else { // Insert a new active destination record
                    $stmt = $pdo->prepare( // Prepare parameterized INSERT query
                        "INSERT INTO sites (name, region, category, description, opening_hours, accessibility, status)
                         VALUES (?, ?, ?, ?, ?, ?, 'active')"
                    );
                    $stmt->execute([$name, $region, $category, $description, $openingHours, $accessibility]); // Execute insert
                    $_SESSION['admin_dest_flash'] = 'New destination created successfully.'; // Set creation success notice
                }
                $_SESSION['admin_dest_flash_type'] = 'success'; // Mark flash banner as success
            } catch (PDOException $e) { // Handle SQL failures safely
                error_log('Admin destination save error: ' . $e->getMessage()); // Log technical details privately
                $_SESSION['admin_dest_flash'] = 'Could not save destination. Please try again.'; // Show friendly error
                $_SESSION['admin_dest_flash_type'] = 'error'; // Mark flash banner as error
            }
        }
    }

    header('Location: destinations.php'); // Redirect using Post/Redirect/Get to prevent duplicate submissions
    exit; // Stop execution immediately after redirect
}

// =====================================================
// LOAD SUMMARY STATS, FILTERS & DESTINATIONS LIST
// =====================================================

// Read optional edit target ID and filter parameters from the URL.
$editSiteId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0; // Optional site ID currently open in edit form
$filterStatus = trim((string) ($_GET['status'] ?? '')); // Optional active/inactive status filter
$searchQuery = trim((string) ($_GET['search'] ?? '')); // Optional search text filter

// Load site record for editing when ?edit=ID is supplied.
$editingSite = null; // Holds the site currently being edited, if any
if ($editSiteId > 0) { // Query the requested site when an edit ID was given
    $editStmt = $pdo->prepare("SELECT * FROM sites WHERE id = ? LIMIT 1"); // Prepare single-site lookup
    $editStmt->execute([$editSiteId]); // Execute lookup with integer ID
    $editingSite = $editStmt->fetch(PDO::FETCH_ASSOC) ?: null; // Store record or null if not found
}

// Compute summary statistics across all destinations and upcoming tour slots.
$totalSites = (int) $pdo->query("SELECT COUNT(*) FROM sites")->fetchColumn(); // Count every site in database
$activeSites = (int) $pdo->query("SELECT COUNT(*) FROM sites WHERE status = 'active'")->fetchColumn(); // Count active sites
$inactiveSites = max(0, $totalSites - $activeSites); // Compute inactive site count
$upcomingSlotsCount = (int) $pdo->query("SELECT COUNT(*) FROM tour_slots WHERE tour_date >= CURDATE()")->fetchColumn(); // Count upcoming tour slots

// Build filtered destination query with upcoming slot and guide counts.
$whereParts = []; // Collect SQL WHERE conditions dynamically
$params = []; // Collect bound parameter values matching $whereParts

if (in_array($filterStatus, ['active', 'inactive'], true)) { // Apply validated status filter when provided
    $whereParts[] = 's.status = ?'; // Match site status column
    $params[] = $filterStatus; // Bind status value
}
if ($searchQuery !== '') { // Apply keyword search across name, region, and category
    $whereParts[] = '(s.name LIKE ? OR s.region LIKE ? OR s.category LIKE ?)'; // Search key text fields
    $like = '%' . $searchQuery . '%'; // Wrap search term with SQL wildcards
    $params[] = $like; // Bind search term for name
    $params[] = $like; // Bind search term for region
    $params[] = $like; // Bind search term for category
}

$whereSql = !empty($whereParts) ? ('WHERE ' . implode(' AND ', $whereParts)) : ''; // Join active WHERE predicates

$sitesSql = "
    SELECT
        s.*,
        (SELECT COUNT(*) FROM tour_slots ts WHERE ts.site_id = s.id AND ts.tour_date >= CURDATE()) AS upcoming_slots,
        (SELECT COUNT(*) FROM guides g WHERE g.site_id = s.id) AS guide_count
    FROM sites s
    {$whereSql}
    ORDER BY s.id ASC
"; // Query all matching destinations along with upcoming slot and guide counts

$sitesStmt = $pdo->prepare($sitesSql); // Prepare filtered destinations query
$sitesStmt->execute($params); // Execute with bound filter parameters
$sitesList = $sitesStmt->fetchAll(PDO::FETCH_ASSOC); // Fetch resulting destination rows

// Load the shared website header and Calm Premium stylesheets.
require_once __DIR__ . '/../includes/header.php'; // Render shared header and navigation
?>

<style>
/* Wrapper aligning destination management cleanly with the shared editorial layout. */
.admin-mgmt-page { padding: 12px 0 48px; } /* Set vertical page spacing */
.admin-mgmt-container { width: 100%; max-width: 1180px; margin: 0 auto; } /* Center container at 1180px max width */

/* Top dark obsidian banner matching dashboards and admin detail pages. */
.admin-mgmt-hero { display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 20px; padding: 40px 44px; border-radius: 8px; background: linear-gradient(135deg, var(--night, #12100c) 0%, var(--night-soft, #1d1a14) 100%); color: var(--paper, #f4ede1); margin-bottom: 32px; } /* Style obsidian hero panel */
.admin-mgmt-hero h1 { margin: 0 0 10px; color: var(--white, #ffffff); font-family: var(--f-display); font-size: clamp(32px, 4.5vw, 48px); font-weight: 400; } /* Style hero headline */
.admin-mgmt-hero p { margin: 0; color: #e4d9c7; max-width: 62ch; font-size: 14px; } /* Style hero subtitle */
.admin-mgmt-eyebrow { margin: 0 0 10px; color: var(--gold, #d9a227); font-size: 11px; font-weight: 600; letter-spacing: 0.24em; text-transform: uppercase; } /* Style gold eyebrow label */

/* Four-column KPI summary strip. */
.admin-kpi-row { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 18px; margin-bottom: 28px; } /* Create 4-column stat grid */
.admin-kpi-card { padding: 22px 24px; background: var(--surface, #fbf8f2); border: 1px solid var(--hairline); border-radius: 6px; box-shadow: var(--shadow-calm); } /* Style stat card surface */
.admin-kpi-card span { display: block; color: var(--ink-muted); font-size: 11px; font-weight: 600; letter-spacing: 0.16em; text-transform: uppercase; margin-bottom: 8px; } /* Style stat label */
.admin-kpi-card strong { display: block; color: var(--ink); font-family: var(--f-display); font-size: 36px; font-weight: 500; line-height: 1; } /* Style large numeric metric */

/* Form and filter card containers. */
.admin-panel { padding: 26px 28px; background: var(--surface, #fbf8f2); border: 1px solid var(--hairline); border-radius: 6px; box-shadow: var(--shadow-calm); margin-bottom: 26px; } /* Style warm ivory admin panel */
.admin-panel h2 { margin: 0 0 18px; font-family: var(--f-display); font-size: 28px; font-weight: 500; color: var(--ink); } /* Style panel heading */
.admin-form-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; } /* 3-column form field grid */
.admin-form-full { grid-column: 1 / -1; } /* Span full width for textarea fields */
.admin-filter-row { display: flex; flex-wrap: wrap; gap: 14px; align-items: flex-end; } /* Horizontal filter bar layout */
.admin-filter-row > div { flex: 1 1 200px; } /* Allow filter inputs to flex evenly */
.admin-actions-inline { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; } /* Align inline row buttons */
.admin-actions-inline form { margin: 0; display: inline-flex; } /* Keep inline POST forms compact */
.admin-actions-inline .btn { margin: 0; padding: 8px 14px; font-size: 10px; } /* Size row action buttons cleanly */

/* Status pills for active and inactive sites. */
.site-pill { display: inline-block; padding: 4px 10px; border-radius: 3px; font-size: 10px; font-weight: 600; letter-spacing: 0.14em; text-transform: uppercase; } /* Base pill badge */
.site-pill.active { background: var(--forest-soft); color: var(--forest); } /* Active green badge */
.site-pill.inactive { background: var(--clay-soft); color: var(--clay); } /* Inactive clay badge */

/* Flash message banner styling. */
.admin-flash { padding: 14px 18px; border-radius: 6px; margin-bottom: 22px; font-size: 14px; font-weight: 500; } /* Base flash notice */
.admin-flash.success { background: var(--forest-soft); border-left: 3px solid var(--forest); color: var(--forest); } /* Success banner colors */
.admin-flash.error { background: var(--clay-soft); border-left: 3px solid var(--clay); color: var(--clay); } /* Error banner colors */

/* Responsive breakpoints for tablet and mobile screens. */
@media (max-width: 900px) { .admin-kpi-row { grid-template-columns: repeat(2, minmax(0, 1fr)); } .admin-form-grid { grid-template-columns: 1fr; } } /* Collapse grids on medium screens */
@media (max-width: 540px) { .admin-kpi-row { grid-template-columns: 1fr; } .admin-mgmt-hero { padding: 28px 22px; } } /* Stack KPI cards on small phones */
</style>

<!-- Main Admin Destination Management wrapper. -->
<div class="admin-mgmt-page">
    <!-- Centered content container. -->
    <div class="admin-mgmt-container">

        <!-- Dark editorial hero header with back-to-dashboard action. -->
        <section class="admin-mgmt-hero">
            <!-- Hero title and subtitle column. -->
            <div>
                <!-- Translated breadcrumb eyebrow. -->
                <p class="admin-mgmt-eyebrow"><?php echo ak360_t('admin_dest_eyebrow'); // Output translated eyebrow ?></p>
                <!-- Translated page title. -->
                <h1><?php echo ak360_t('destination_management'); // Output translated page heading ?></h1>
                <!-- Translated page subtitle. -->
                <p><?php echo ak360_t('admin_dest_subtitle'); // Output translated subtitle ?></p>
            </div>
            <!-- Return link back to Admin Dashboard. -->
            <a href="dashboard.php" class="btn btn-secondary">&larr; <?php echo ak360_t('back_to_admin_dashboard'); // Output back link ?></a>
        </section>

        <?php if ($flashMessage !== ''): // Show one-time status banner after form submission ?>
            <!-- Feedback banner after creating, editing, or toggling a destination. -->
            <div class="admin-flash <?php echo destAdminEsc($flashType); ?>" role="status">
                <?php echo destAdminEsc($flashMessage); // Display escaped flash text ?>
            </div>
        <?php endif; ?>

        <!-- Summary KPI cards showing destination totals and upcoming tour capacity. -->
        <section class="admin-kpi-row">
            <!-- Total destinations KPI. -->
            <article class="admin-kpi-card">
                <span><?php echo ak360_t('stat_total_destinations'); // Output Total Destinations label ?></span>
                <strong><?php echo number_format($totalSites); // Output total site count ?></strong>
            </article>
            <!-- Active destinations KPI. -->
            <article class="admin-kpi-card">
                <span><?php echo ak360_t('stat_active_destinations'); // Output Active Sites label ?></span>
                <strong><?php echo number_format($activeSites); // Output active site count ?></strong>
            </article>
            <!-- Inactive destinations KPI. -->
            <article class="admin-kpi-card">
                <span><?php echo ak360_t('stat_inactive_destinations'); // Output Inactive Sites label ?></span>
                <strong><?php echo number_format($inactiveSites); // Output inactive site count ?></strong>
            </article>
            <!-- Upcoming tour slots KPI. -->
            <article class="admin-kpi-card">
                <span><?php echo ak360_t('stat_upcoming_slots'); // Output Upcoming Tour Slots label ?></span>
                <strong><?php echo number_format($upcomingSlotsCount); // Output upcoming slot count ?></strong>
            </article>
        </section>

        <!-- Search and status filter panel. -->
        <section class="admin-panel">
            <!-- GET filter form narrowing the destinations table. -->
            <form method="GET" action="destinations.php" class="admin-filter-row">
                <!-- Keyword search input. -->
                <div>
                    <label for="dest-search"><?php echo ak360_t('search_btn'); // Output Search label ?></label>
                    <input type="search" id="dest-search" name="search" value="<?php echo destAdminEsc($searchQuery); ?>" placeholder="<?php echo ak360_t('site_name_label'); ?>">
                </div>
                <!-- Status dropdown filter. -->
                <div>
                    <label for="dest-status"><?php echo ak360_t('col_status'); // Output Status label ?></label>
                    <select id="dest-status" name="status">
                        <option value=""><?php echo ak360_t('all_statuses'); // Output All statuses option ?></option>
                        <option value="active" <?php echo $filterStatus === 'active' ? 'selected' : ''; ?>><?php echo ak360_t('status_active'); // Output Active option ?></option>
                        <option value="inactive" <?php echo $filterStatus === 'inactive' ? 'selected' : ''; ?>><?php echo ak360_t('status_inactive'); // Output Inactive option ?></option>
                    </select>
                </div>
                <!-- Filter submit and reset buttons. -->
                <div class="admin-actions-inline">
                    <button type="submit" class="btn btn-primary"><?php echo ak360_t('filter_button'); // Output Filter button ?></button>
                    <a href="destinations.php" class="btn btn-outline"><?php echo ak360_t('clear_btn'); // Output Clear button ?></a>
                </div>
            </form>
        </section>

        <!-- Responsive table listing all destinations with edit and toggle actions. -->
        <section class="admin-panel">
            <!-- Section heading. -->
            <h2><?php echo ak360_t('featured_destinations'); // Output Destinations list heading ?> (<?php echo count($sitesList); ?>)</h2>

            <!-- Scrollable table container. -->
            <div class="calm-table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th><?php echo ak360_t('site_name_label'); // Destination Name column ?></th>
                            <th><?php echo ak360_t('region_label'); // Region column ?></th>
                            <th><?php echo ak360_t('category_label'); // Category column ?></th>
                            <th><?php echo ak360_t('slots_count_label'); // Upcoming Slots column ?></th>
                            <th><?php echo ak360_t('col_status'); // Status column ?></th>
                            <th><?php echo ak360_t('col_actions'); // Actions column ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sitesList as $siteRow): // Render one table row per destination ?>
                            <?php $isActive = ($siteRow['status'] ?? 'active') === 'active'; // Check active flag ?>
                            <tr>
                                <!-- Destination name and opening hours preview. -->
                                <td>
                                    <strong><?php echo destAdminEsc($siteRow['name']); // Display site name ?></strong><br>
                                    <small><?php echo destAdminEsc($siteRow['opening_hours'] ?? ''); // Display opening hours ?></small>
                                </td>
                                <!-- Geographic region. -->
                                <td><?php echo destAdminEsc($siteRow['region']); // Display region ?></td>
                                <!-- Translated site category. -->
                                <td><?php echo ak360_t_value('category', $siteRow['category'] ?? ''); // Display translated category ?></td>
                                <!-- Count of upcoming tour slots at this destination. -->
                                <td><?php echo (int) $siteRow['upcoming_slots']; // Display upcoming slots count ?></td>
                                <!-- Active or inactive status badge. -->
                                <td>
                                    <span class="site-pill <?php echo $isActive ? 'active' : 'inactive'; ?>">
                                        <?php echo ak360_t($isActive ? 'status_active' : 'status_inactive'); // Display translated status ?>
                                    </span>
                                </td>
                                <!-- Row action buttons (Edit, Activate/Deactivate, View Public Page). -->
                                <td>
                                    <div class="admin-actions-inline">
                                        <!-- Open this destination in the edit form below. -->
                                        <a href="destinations.php?edit=<?php echo (int) $siteRow['id']; ?>#site-editor" class="btn btn-outline"><?php echo ak360_t('edit_btn'); // Edit button ?></a>
                                        <!-- Toggle destination visibility via CSRF-protected POST. -->
                                        <form method="POST" action="destinations.php">
                                            <input type="hidden" name="csrf_token" value="<?php echo destAdminEsc($csrfToken); ?>">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="site_id" value="<?php echo (int) $siteRow['id']; ?>">
                                            <input type="hidden" name="new_status" value="<?php echo $isActive ? 'inactive' : 'active'; ?>">
                                            <button type="submit" class="btn <?php echo $isActive ? 'btn-danger' : 'btn-primary'; ?>">
                                                <?php echo ak360_t($isActive ? 'deactivate_btn' : 'activate_btn'); // Toggle label ?>
                                            </button>
                                        </form>
                                        <!-- View public destination details page in a new tab. -->
                                        <a href="../destination.php?id=<?php echo (int) $siteRow['id']; ?>" class="btn btn-secondary" target="_blank" rel="noopener"><?php echo ak360_t('view_public_btn'); // View Page link ?></a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Add or Edit Destination form card. -->
        <section class="admin-panel" id="site-editor">
            <!-- Switch heading between Edit Destination and Add New Destination. -->
            <h2><?php echo ak360_t($editingSite ? 'edit_destination_heading' : 'add_destination_heading'); // Output form title ?></h2>

            <!-- CSRF-protected form for creating or updating a destination. -->
            <form method="POST" action="destinations.php">
                <input type="hidden" name="csrf_token" value="<?php echo destAdminEsc($csrfToken); ?>">
                <input type="hidden" name="action" value="save_site">
                <input type="hidden" name="site_id" value="<?php echo (int) ($editingSite['id'] ?? 0); ?>">

                <div class="admin-form-grid">
                    <!-- Destination name field. -->
                    <div>
                        <label for="site-name"><?php echo ak360_t('site_name_label'); // Destination Name label ?></label>
                        <input type="text" id="site-name" name="name" required value="<?php echo destAdminEsc($editingSite['name'] ?? ''); ?>">
                    </div>
                    <!-- Region field. -->
                    <div>
                        <label for="site-region"><?php echo ak360_t('region_label'); // Region label ?></label>
                        <input type="text" id="site-region" name="region" required value="<?php echo destAdminEsc($editingSite['region'] ?? ''); ?>">
                    </div>
                    <!-- Category field. -->
                    <div>
                        <label for="site-category"><?php echo ak360_t('category_label'); // Category label ?></label>
                        <input type="text" id="site-category" name="category" value="<?php echo destAdminEsc($editingSite['category'] ?? 'Historical Site'); ?>">
                    </div>
                    <!-- Opening hours field. -->
                    <div>
                        <label for="site-hours"><?php echo ak360_t('opening_hours'); // Opening Hours label ?></label>
                        <input type="text" id="site-hours" name="opening_hours" value="<?php echo destAdminEsc($editingSite['opening_hours'] ?? ''); ?>">
                    </div>
                    <!-- Accessibility field. -->
                    <div class="admin-form-full">
                        <label for="site-access"><?php echo ak360_t('accessibility'); // Accessibility label ?></label>
                        <input type="text" id="site-access" name="accessibility" value="<?php echo destAdminEsc($editingSite['accessibility'] ?? ''); ?>">
                    </div>
                    <!-- Description textarea. -->
                    <div class="admin-form-full">
                        <label for="site-desc"><?php echo ak360_t('description_label'); // Description label ?></label>
                        <textarea id="site-desc" name="description" rows="4"><?php echo destAdminEsc($editingSite['description'] ?? ''); ?></textarea>
                    </div>
                </div>

                <!-- Save and optional Cancel Edit buttons. -->
                <div class="admin-actions-inline" style="margin-top: 18px;">
                    <button type="submit" class="btn btn-primary"><?php echo ak360_t('save_changes_btn'); // Save button ?></button>
                    <?php if ($editingSite): // Show cancel button when editing an existing site ?>
                        <a href="destinations.php" class="btn btn-outline"><?php echo ak360_t('cancel_btn'); // Cancel edit link ?></a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

    </div>
</div>

<?php
// Load the shared website footer and close the HTML document.
require_once __DIR__ . '/../includes/footer.php'; // Render shared footer
?>

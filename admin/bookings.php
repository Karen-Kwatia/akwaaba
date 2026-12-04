<?php
// =====================================================
// AKWAABA 360
// ADMIN BOOKING OVERSIGHT (admin/bookings.php)
// =====================================================

// Load central authentication, session restore, and PDO database connection.
require_once __DIR__ . '/../includes/auth.php'; // Initialize auth session and $pdo
// Load shared live slot sync helper so admin status changes keep tour_slots.booked_count exact.
require_once __DIR__ . '/../booking/slot_helpers.php'; // Import syncSlotBookedCount() helper

// Restrict this page strictly to logged-in administrators.
requireRole(['admin'], '../auth/login.php'); // Enforce admin-only access

// Load the 4-language translation system.
require_once __DIR__ . '/../includes/language.php'; // Provide ak360_t() and ak360_t_value()

// Helper to HTML-escape dynamic output safely.
function bookingAdminEsc($value): string // Convert any value into an HTML-safe UTF-8 string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); // Escape special HTML characters and quotes
}

// Generate a CSRF token for all admin booking status updates.
if (empty($_SESSION['admin_bookings_csrf'])) { // Create token once per session
    $_SESSION['admin_bookings_csrf'] = bin2hex(random_bytes(32)); // Store 64-character random hex token
}
$csrfToken = $_SESSION['admin_bookings_csrf']; // Read active CSRF token

// Read and clear any one-time flash message from the previous POST action.
$flashMessage = $_SESSION['admin_bookings_flash'] ?? ''; // Retrieve feedback banner message
$flashType = $_SESSION['admin_bookings_flash_type'] ?? 'success'; // Retrieve banner style ('success' or 'error')
unset($_SESSION['admin_bookings_flash'], $_SESSION['admin_bookings_flash_type']); // Clear flash after reading

// =====================================================
// HANDLE POST ACTIONS (CONFIRM, COMPLETE, CANCEL)
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') { // Process admin booking status changes
    $submittedToken = (string) ($_POST['csrf_token'] ?? ''); // Read submitted CSRF token
    $bookingId = (int) ($_POST['booking_id'] ?? 0); // Read target booking ID
    $newStatus = trim((string) ($_POST['new_status'] ?? '')); // Read requested new booking status

    if (!hash_equals($csrfToken, $submittedToken)) { // Verify CSRF token
        $_SESSION['admin_bookings_flash'] = 'Session expired. Please refresh and try again.'; // Set CSRF error notice
        $_SESSION['admin_bookings_flash_type'] = 'error'; // Mark flash as error
    } elseif ($bookingId <= 0 || !in_array($newStatus, ['confirmed', 'completed', 'cancelled'], true)) { // Validate target ID and status
        $_SESSION['admin_bookings_flash'] = 'Invalid booking update request.'; // Set validation error notice
        $_SESSION['admin_bookings_flash_type'] = 'error'; // Mark flash as error
    } else { // Execute atomic status transition inside a database transaction
        try { // Wrap transaction in try/catch to guarantee rollback on error
            $pdo->beginTransaction(); // Start transaction so slot capacity and status stay consistent

            // Lock the booking row to inspect its current status, slot, and party size.
            $bkStmt = $pdo->prepare( // Prepare locked SELECT query
                "SELECT b.id, b.user_id, b.slot_id, b.num_people, b.status, ts.site_id
                 FROM bookings b
                 INNER JOIN tour_slots ts ON ts.id = b.slot_id
                 WHERE b.id = ?
                 FOR UPDATE"
            );
            $bkStmt->execute([$bookingId]); // Execute row-lock lookup
            $bk = $bkStmt->fetch(PDO::FETCH_ASSOC); // Fetch locked booking row

            if (!$bk) { // Abort cleanly if the booking does not exist
                $pdo->rollBack(); // Release transaction lock
                $_SESSION['admin_bookings_flash'] = 'Booking not found.'; // Store not-found message
                $_SESSION['admin_bookings_flash_type'] = 'error'; // Mark flash as error
            } else { // Apply valid state transition
                $oldStatus = (string) $bk['status']; // Capture previous booking status

                // Update booking status to the requested value.
                $upStmt = $pdo->prepare("UPDATE bookings SET status = ? WHERE id = ?"); // Prepare status update
                $upStmt->execute([$newStatus, $bookingId]); // Persist new status

                // Recalculate tour_slots.booked_count directly from active reservations after status change.
                syncSlotBookedCount($pdo, (int) $bk['slot_id']); // Keep slot availability permanently in sync with bookings

                // Award a Heritage Passport stamp automatically when marking a tour completed (checking unique user_id + site_id).
                if ($newStatus === 'completed') { // Check whether tour is now completed
                    $stampCheck = $pdo->prepare("SELECT id FROM stamps WHERE user_id = ? AND site_id = ? LIMIT 1"); // Check unique (user_id, site_id) stamp
                    $stampCheck->execute([(int) $bk['user_id'], (int) $bk['site_id']]); // Bind tourist ID and destination ID
                    if (!$stampCheck->fetch()) { // Insert stamp only if this tourist has not earned one for this site yet
                        $stampIns = $pdo->prepare("INSERT IGNORE INTO stamps (user_id, site_id, booking_id) VALUES (?, ?, ?)"); // Safe insert guarding unique constraint
                        $stampIns->execute([(int) $bk['user_id'], (int) $bk['site_id'], $bookingId]); // Award Heritage Passport stamp
                    }
                }

                $pdo->commit(); // Commit all booking, slot, and stamp changes atomically
                $_SESSION['admin_bookings_flash'] = 'Booking #' . $bookingId . ' updated to ' . $newStatus . '.'; // Set success message
                $_SESSION['admin_bookings_flash_type'] = 'success'; // Mark flash as success
            }
        } catch (Throwable $e) { // Roll back on any unexpected database error
            if ($pdo->inTransaction()) { // Only roll back when transaction is still open
                $pdo->rollBack(); // Revert partial changes
            }
            error_log('Admin booking oversight update error: ' . $e->getMessage()); // Log technical details privately
            $_SESSION['admin_bookings_flash'] = 'Could not update booking status. Please try again.'; // Set friendly error notice
            $_SESSION['admin_bookings_flash_type'] = 'error'; // Mark flash as error
        }
    }

    header('Location: bookings.php'); // Redirect via PRG to avoid double submission on reload
    exit; // Stop script execution immediately
}

// =====================================================
// LOAD SUMMARY STATS, FILTERS & RESERVATIONS LIST
// =====================================================

// Read filter parameters from the query string.
$filterStatus = trim((string) ($_GET['status'] ?? '')); // Optional booking status filter
$filterSiteId = isset($_GET['site_id']) ? (int) $_GET['site_id'] : 0; // Optional destination ID filter
$searchQuery = trim((string) ($_GET['search'] ?? '')); // Optional tourist/email/QR search text

// Compute booking overview statistics across the platform.
$totalBookings = (int) $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn(); // Count all reservations
$confirmedBookings = (int) $pdo->query("SELECT COUNT(*) FROM bookings WHERE status IN ('confirmed', 'completed')")->fetchColumn(); // Count confirmed & completed
$pendingBookings = (int) $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'pending'")->fetchColumn(); // Count awaiting-payment bookings
$confirmedRevenue = (float) $pdo->query("SELECT COALESCE(SUM(total_ghs), 0) FROM bookings WHERE status IN ('confirmed', 'completed')")->fetchColumn(); // Sum confirmed revenue in GHS

// Load all sites for the destination filter dropdown.
$allSites = $pdo->query("SELECT id, name FROM sites ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC); // Fetch sites A-Z

// Build dynamic WHERE clause for the reservations table.
$whereParts = []; // Collect SQL filter expressions
$params = []; // Collect bound values

if (in_array($filterStatus, ['pending', 'confirmed', 'completed', 'cancelled'], true)) { // Apply validated status filter
    $whereParts[] = 'b.status = ?'; // Filter bookings by status
    $params[] = $filterStatus; // Bind status value
}
if ($filterSiteId > 0) { // Apply destination filter when chosen
    $whereParts[] = 'ts.site_id = ?'; // Filter by destination ID
    $params[] = $filterSiteId; // Bind site ID
}
if ($searchQuery !== '') { // Apply keyword search across tourist name, email, and QR token
    $whereParts[] = '(u.name LIKE ? OR u.email LIKE ? OR b.qr_token LIKE ?)'; // Search tourist identity and pass token
    $like = '%' . $searchQuery . '%'; // Wrap query with SQL wildcards
    $params[] = $like; // Bind for user name
    $params[] = $like; // Bind for user email
    $params[] = $like; // Bind for QR token
}

$whereSql = !empty($whereParts) ? ('WHERE ' . implode(' AND ', $whereParts)) : ''; // Join active WHERE predicates

// Retrieve reservations joined with tourist, tour slot, site, language, guide, and latest payment details.
$bookingsSql = "
    SELECT
        b.id,
        b.num_people,
        b.total_ghs,
        b.status,
        b.qr_token,
        b.created_at,
        u.name AS tourist_name,
        u.email AS tourist_email,
        ts.tour_date,
        ts.start_time,
        s.name AS site_name,
        l.name AS language_name,
        gu.name AS guide_name,
        (SELECT p.method FROM payments p WHERE p.booking_id = b.id ORDER BY p.id DESC LIMIT 1) AS payment_method,
        (SELECT p.status FROM payments p WHERE p.booking_id = b.id ORDER BY p.id DESC LIMIT 1) AS payment_status
    FROM bookings b
    INNER JOIN users u ON u.id = b.user_id
    INNER JOIN tour_slots ts ON ts.id = b.slot_id
    INNER JOIN sites s ON s.id = ts.site_id
    INNER JOIN languages l ON l.id = ts.language_id
    INNER JOIN guides g ON g.id = ts.guide_id
    INNER JOIN users gu ON gu.id = g.user_id
    {$whereSql}
    ORDER BY b.created_at DESC, b.id DESC
"; // Query full reservation details newest first

$bookingsStmt = $pdo->prepare($bookingsSql); // Prepare reservations query
$bookingsStmt->execute($params); // Execute with bound filters
$bookingsList = $bookingsStmt->fetchAll(PDO::FETCH_ASSOC); // Fetch all matching bookings

// Load the shared website header and Calm Premium stylesheets.
require_once __DIR__ . '/../includes/header.php'; // Render shared header and navigation
?>

<style>
/* Wrapper aligning booking oversight cleanly with the shared editorial layout. */
.admin-bk-page { padding: 12px 0 48px; } /* Set vertical page spacing */
.admin-bk-container { width: 100%; max-width: 1200px; margin: 0 auto; } /* Center container at 1200px max width */

/* Top dark obsidian banner matching dashboards and admin pages. */
.admin-bk-hero { display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 20px; padding: 40px 44px; border-radius: 8px; background: linear-gradient(135deg, var(--night, #12100c) 0%, var(--night-soft, #1d1a14) 100%); color: var(--paper, #f4ede1); margin-bottom: 32px; } /* Style obsidian hero panel */
.admin-bk-hero h1 { margin: 0 0 10px; color: var(--white, #ffffff); font-family: var(--f-display); font-size: clamp(32px, 4.5vw, 48px); font-weight: 400; } /* Style hero headline */
.admin-bk-hero p { margin: 0; color: #e4d9c7; max-width: 62ch; font-size: 14px; } /* Style hero subtitle */
.admin-bk-eyebrow { margin: 0 0 10px; color: var(--gold, #d9a227); font-size: 11px; font-weight: 600; letter-spacing: 0.24em; text-transform: uppercase; } /* Style gold eyebrow label */

/* Four-column KPI summary strip. */
.admin-bk-kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 18px; margin-bottom: 28px; } /* 4-column stat grid */
.admin-bk-kpi { padding: 22px 24px; background: var(--surface, #fbf8f2); border: 1px solid var(--hairline); border-radius: 6px; box-shadow: var(--shadow-calm); } /* Style KPI card surface */
.admin-bk-kpi span { display: block; color: var(--ink-muted); font-size: 11px; font-weight: 600; letter-spacing: 0.16em; text-transform: uppercase; margin-bottom: 8px; } /* Style KPI label */
.admin-bk-kpi strong { display: block; color: var(--ink); font-family: var(--f-display); font-size: 34px; font-weight: 500; line-height: 1.05; } /* Style KPI metric */

/* Warm ivory filter and table panels. */
.admin-bk-panel { padding: 26px 28px; background: var(--surface, #fbf8f2); border: 1px solid var(--hairline); border-radius: 6px; box-shadow: var(--shadow-calm); margin-bottom: 26px; } /* Style panel surface */
.admin-bk-panel h2 { margin: 0 0 18px; font-family: var(--f-display); font-size: 28px; font-weight: 500; color: var(--ink); } /* Style panel heading */
.admin-bk-filters { display: flex; flex-wrap: wrap; gap: 14px; align-items: flex-end; } /* Horizontal filter layout */
.admin-bk-filters > div { flex: 1 1 190px; } /* Equal flex filter columns */
.admin-bk-actions { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; } /* Align row action buttons */
.admin-bk-actions form { margin: 0; display: inline-flex; } /* Keep inline POST forms tight */
.admin-bk-actions .btn { margin: 0; padding: 7px 12px; font-size: 10px; } /* Compact table action button sizing */

/* Reservation status pill badges. */
.bk-pill { display: inline-block; padding: 4px 10px; border-radius: 3px; font-size: 10px; font-weight: 600; letter-spacing: 0.14em; text-transform: uppercase; } /* Base status badge */
.bk-pill.pending { background: var(--gold-soft); color: #7c5607; } /* Pending gold badge */
.bk-pill.confirmed { background: var(--forest-soft); color: var(--forest); } /* Confirmed green badge */
.bk-pill.completed { background: var(--forest-soft); color: var(--forest); } /* Completed green badge */
.bk-pill.cancelled { background: var(--clay-soft); color: var(--clay); } /* Cancelled clay badge */

/* Flash message banner styling. */
.admin-bk-flash { padding: 14px 18px; border-radius: 6px; margin-bottom: 22px; font-size: 14px; font-weight: 500; } /* Base flash notice */
.admin-bk-flash.success { background: var(--forest-soft); border-left: 3px solid var(--forest); color: var(--forest); } /* Success variant */
.admin-bk-flash.error { background: var(--clay-soft); border-left: 3px solid var(--clay); color: var(--clay); } /* Error variant */

/* Responsive breakpoints for tablet and mobile viewports. */
@media (max-width: 900px) { .admin-bk-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } } /* 2-column KPI grid on tablets */
@media (max-width: 540px) { .admin-bk-kpis { grid-template-columns: 1fr; } .admin-bk-hero { padding: 28px 22px; } } /* Single-column KPI stack on phones */
</style>

<!-- Main Admin Booking Oversight wrapper. -->
<div class="admin-bk-page">
    <!-- Centered content container. -->
    <div class="admin-bk-container">

        <!-- Dark editorial hero header with back-to-dashboard action. -->
        <section class="admin-bk-hero">
            <!-- Hero title and subtitle column. -->
            <div>
                <!-- Translated breadcrumb eyebrow. -->
                <p class="admin-bk-eyebrow"><?php echo ak360_t('admin_bookings_eyebrow'); // Output translated eyebrow ?></p>
                <!-- Translated page title. -->
                <h1><?php echo ak360_t('booking_oversight'); // Output translated Booking Oversight title ?></h1>
                <!-- Translated page subtitle. -->
                <p><?php echo ak360_t('admin_bookings_subtitle'); // Output translated subtitle ?></p>
            </div>
            <!-- Return link back to Admin Dashboard. -->
            <a href="dashboard.php" class="btn btn-secondary">&larr; <?php echo ak360_t('back_to_admin_dashboard'); // Output back link ?></a>
        </section>

        <?php if ($flashMessage !== ''): // Show feedback banner after status update ?>
            <div class="admin-bk-flash <?php echo bookingAdminEsc($flashType); ?>" role="status">
                <?php echo bookingAdminEsc($flashMessage); // Display escaped flash notice ?>
            </div>
        <?php endif; ?>

        <!-- Summary KPI cards showing reservation counts and confirmed revenue. -->
        <section class="admin-bk-kpis">
            <!-- Total bookings KPI. -->
            <article class="admin-bk-kpi">
                <span><?php echo ak360_t('stat_total_bookings'); // Total Bookings label ?></span>
                <strong><?php echo number_format($totalBookings); // Total booking count ?></strong>
            </article>
            <!-- Confirmed & completed bookings KPI. -->
            <article class="admin-bk-kpi">
                <span><?php echo ak360_t('stat_confirmed_bookings'); // Confirmed label ?></span>
                <strong><?php echo number_format($confirmedBookings); // Confirmed count ?></strong>
            </article>
            <!-- Pending payment bookings KPI. -->
            <article class="admin-bk-kpi">
                <span><?php echo ak360_t('stat_pending_bookings'); // Pending Payment label ?></span>
                <strong><?php echo number_format($pendingBookings); // Pending count ?></strong>
            </article>
            <!-- Confirmed revenue KPI in GHS. -->
            <article class="admin-bk-kpi">
                <span><?php echo ak360_t('stat_total_revenue'); // Confirmed Revenue label ?></span>
                <strong>GHS <?php echo number_format($confirmedRevenue, 2); // Total confirmed GHS ?></strong>
            </article>
        </section>

        <!-- Filter & search bar for narrowing reservations. -->
        <section class="admin-bk-panel">
            <!-- GET filter form submitting back to bookings.php. -->
            <form method="GET" action="bookings.php" class="admin-bk-filters">
                <!-- Search input for tourist name, email, or QR token. -->
                <div>
                    <label for="bk-search"><?php echo ak360_t('search_btn'); // Search label ?></label>
                    <input type="search" id="bk-search" name="search" value="<?php echo bookingAdminEsc($searchQuery); ?>" placeholder="<?php echo ak360_t('search_bookings_placeholder'); ?>">
                </div>
                <!-- Destination dropdown filter. -->
                <div>
                    <label for="bk-site"><?php echo ak360_t('label_site'); // Destination label ?></label>
                    <select id="bk-site" name="site_id">
                        <option value="0"><?php echo ak360_t('all_destinations_option'); // All Destinations option ?></option>
                        <?php foreach ($allSites as $siteOpt): // Populate dropdown with all sites ?>
                            <option value="<?php echo (int) $siteOpt['id']; ?>" <?php echo $filterSiteId === (int) $siteOpt['id'] ? 'selected' : ''; ?>>
                                <?php echo bookingAdminEsc($siteOpt['name']); // Output site name ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <!-- Status dropdown filter. -->
                <div>
                    <label for="bk-status"><?php echo ak360_t('col_status'); // Status label ?></label>
                    <select id="bk-status" name="status">
                        <option value=""><?php echo ak360_t('all_statuses'); // All statuses option ?></option>
                        <option value="pending" <?php echo $filterStatus === 'pending' ? 'selected' : ''; ?>><?php echo ak360_t('status_pending'); // Pending option ?></option>
                        <option value="confirmed" <?php echo $filterStatus === 'confirmed' ? 'selected' : ''; ?>><?php echo ak360_t('status_confirmed'); // Confirmed option ?></option>
                        <option value="completed" <?php echo $filterStatus === 'completed' ? 'selected' : ''; ?>><?php echo ak360_t('status_completed'); // Completed option ?></option>
                        <option value="cancelled" <?php echo $filterStatus === 'cancelled' ? 'selected' : ''; ?>><?php echo ak360_t('status_cancelled'); // Cancelled option ?></option>
                    </select>
                </div>
                <!-- Filter submit and reset buttons. -->
                <div class="admin-bk-actions">
                    <button type="submit" class="btn btn-primary"><?php echo ak360_t('filter_button'); // Filter button ?></button>
                    <a href="bookings.php" class="btn btn-outline"><?php echo ak360_t('clear_btn'); // Clear button ?></a>
                </div>
            </form>
        </section>

        <!-- Reservations table panel. -->
        <section class="admin-bk-panel">
            <!-- Section heading with live filtered row count. -->
            <h2><?php echo ak360_t('booking_oversight'); // Section heading ?> (<?php echo count($bookingsList); ?>)</h2>

            <?php if (empty($bookingsList)): // Render empty-state message when no reservations match ?>
                <div class="calm-empty-state">
                    <h3><?php echo ak360_t('no_bookings_found'); // Translated empty-state title ?></h3>
                </div>
            <?php else: // Render full reservations oversight table ?>
                <div class="calm-table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th><?php echo ak360_t('col_booking_ref'); // Ref column ?></th>
                                <th><?php echo ak360_t('col_tourist'); // Tourist column ?></th>
                                <th><?php echo ak360_t('col_destination_tour'); // Destination & Session column ?></th>
                                <th><?php echo ak360_t('col_amount'); // Amount & Payment column ?></th>
                                <th><?php echo ak360_t('col_status'); // Status column ?></th>
                                <th><?php echo ak360_t('col_actions'); // Actions column ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bookingsList as $bkRow): // Render each reservation row ?>
                                <?php $rowStatus = (string) $bkRow['status']; // Capture current row status ?>
                                <tr>
                                    <!-- Booking reference ID. -->
                                    <td><strong>AK360-<?php echo str_pad((string) $bkRow['id'], 5, '0', STR_PAD_LEFT); // Formatted reference ?></strong></td>
                                    <!-- Tourist name and email. -->
                                    <td>
                                        <strong><?php echo bookingAdminEsc($bkRow['tourist_name']); // Tourist name ?></strong><br>
                                        <small><?php echo bookingAdminEsc($bkRow['tourist_email']); // Tourist email ?></small>
                                    </td>
                                    <!-- Destination, tour date/time, language, guide, and guest count. -->
                                    <td>
                                        <strong><?php echo bookingAdminEsc($bkRow['site_name']); // Destination name ?></strong><br>
                                        <small>
                                            <?php echo date('D j M Y', strtotime($bkRow['tour_date'])); // Tour date ?>
                                            &middot; <?php echo date('g:i A', strtotime($bkRow['start_time'])); // Start time ?>
                                            &middot; <?php echo ak360_t_value('lang', $bkRow['language_name']); // Translated language ?>
                                            &middot; <?php echo (int) $bkRow['num_people']; ?> <?php echo ak360_t('label_people'); // Guest count ?>
                                        </small>
                                    </td>
                                    <!-- Total GHS amount and latest payment method/status. -->
                                    <td>
                                        <strong>GHS <?php echo number_format((float) $bkRow['total_ghs'], 2); // Total GHS ?></strong>
                                        <?php if (!empty($bkRow['payment_method'])): // Show latest payment info when recorded ?>
                                            <br><small><?php echo ak360_t('pay_' . $bkRow['payment_method']); ?> &middot; <?php echo ak360_t_value('pay_status', $bkRow['payment_status'] ?? ''); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <!-- Translated status pill badge. -->
                                    <td>
                                        <span class="bk-pill <?php echo bookingAdminEsc($rowStatus); ?>">
                                            <?php echo ak360_t('status_' . $rowStatus); // Translated status label ?>
                                        </span>
                                    </td>
                                    <!-- Admin workflow action buttons (Confirm, Complete, Cancel). -->
                                    <td>
                                        <div class="admin-bk-actions">
                                            <?php if ($rowStatus === 'pending'): // Allow confirming awaiting-payment bookings ?>
                                                <form method="POST" action="bookings.php">
                                                    <input type="hidden" name="csrf_token" value="<?php echo bookingAdminEsc($csrfToken); ?>">
                                                    <input type="hidden" name="booking_id" value="<?php echo (int) $bkRow['id']; ?>">
                                                    <input type="hidden" name="new_status" value="confirmed">
                                                    <button type="submit" class="btn btn-primary"><?php echo ak360_t('mark_confirmed_btn'); // Confirm button ?></button>
                                                </form>
                                            <?php endif; ?>

                                            <?php if ($rowStatus === 'confirmed'): // Allow marking confirmed tours as completed ?>
                                                <form method="POST" action="bookings.php">
                                                    <input type="hidden" name="csrf_token" value="<?php echo bookingAdminEsc($csrfToken); ?>">
                                                    <input type="hidden" name="booking_id" value="<?php echo (int) $bkRow['id']; ?>">
                                                    <input type="hidden" name="new_status" value="completed">
                                                    <button type="submit" class="btn btn-secondary"><?php echo ak360_t('mark_completed_btn'); // Complete button ?></button>
                                                </form>
                                            <?php endif; ?>

                                            <?php if (in_array($rowStatus, ['pending', 'confirmed'], true)): // Allow cancelling active bookings ?>
                                                <form method="POST" action="bookings.php" onsubmit="return confirm('Cancel this reservation and release its seats?');">
                                                    <input type="hidden" name="csrf_token" value="<?php echo bookingAdminEsc($csrfToken); ?>">
                                                    <input type="hidden" name="booking_id" value="<?php echo (int) $bkRow['id']; ?>">
                                                    <input type="hidden" name="new_status" value="cancelled">
                                                    <button type="submit" class="btn btn-danger"><?php echo ak360_t('cancel_btn'); // Cancel button ?></button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

    </div>
</div>

<?php
// Load the shared website footer and close the HTML document.
require_once __DIR__ . '/../includes/footer.php'; // Render shared footer
?>

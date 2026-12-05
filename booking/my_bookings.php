<?php
// =====================================================
// booking/my_bookings.php - VIBRANT TOURIST BOOKINGS PAGE
// Displays the tourist's upcoming and past/cancelled
// reservations with destination photos, live summary
// stats, QR pass links, reschedule, and cancel actions.
// =====================================================

// Load shared login system, session, and PDO connection.
require_once __DIR__ . '/../includes/auth.php'; // Start session and load $pdo

// Restrict My Bookings strictly to logged-in tourists.
requireRole(['tourist'], '../auth/login.php'); // Enforce tourist-only access

// Generate CSRF token for inline Cancel booking forms.
if (empty($_SESSION['csrf_token'])) { // Create token once per session
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); // Generate 64-char random token
}

// Read and clear any one-time flash message from cancel.php or reschedule.php.
$successMessage = $_SESSION['booking_success'] ?? ''; // Success flash
$errorMessage = $_SESSION['booking_error'] ?? ''; // Error flash
unset($_SESSION['booking_success'], $_SESSION['booking_error']); // Show once

// Helper to resolve a verified destination thumbnail URL for each booking card.
function myBookingPhotoUrl(?string $coverPath): string // Resolve verified local or CDN image path
{
    $rel = ltrim(trim((string) $coverPath), '/'); // Normalize stored path
    if ($rel !== '' && ((getenv('VERCEL') && str_starts_with($rel, 'images/')) || file_exists(__DIR__ . '/../' . $rel))) { // Confirm file exists on CDN or locally
        return '/akwaaba/' . $rel; // Return web-accessible photo URL
    }
    return '/akwaaba/images/home/cc_hero.jpg'; // Photographic fallback
}

// Retrieve all bookings belonging to this tourist along with site photos, region, and guide names.
$bookingQuery = $pdo->prepare( // Prepare full reservation lookup
    "SELECT bookings.id,
            bookings.num_people,
            bookings.total_ghs,
            bookings.status,
            tour_slots.tour_date,
            tour_slots.start_time,
            sites.id          AS site_id,
            sites.name        AS site_name,
            sites.region      AS site_region,
            sites.cover_image AS site_cover,
            languages.name    AS language_name,
            gu.name           AS guide_name,
            (TIMESTAMP(tour_slots.tour_date, tour_slots.start_time) > NOW()) AS is_upcoming,
            (TIMESTAMP(tour_slots.tour_date, tour_slots.start_time) > NOW() + INTERVAL 24 HOUR) AS can_change
     FROM bookings
     INNER JOIN tour_slots ON bookings.slot_id = tour_slots.id
     INNER JOIN sites      ON tour_slots.site_id = sites.id
     INNER JOIN languages  ON tour_slots.language_id = languages.id
     INNER JOIN guides g   ON tour_slots.guide_id = g.id
     INNER JOIN users gu   ON g.user_id = gu.id
     WHERE bookings.user_id = ?
     ORDER BY tour_slots.tour_date, tour_slots.start_time"
);
$bookingQuery->execute([$_SESSION['user_id']]); // Bind current tourist ID

// Partition reservations into Upcoming vs Past & Cancelled lists.
$upcoming = []; // Active future reservations
$past = []; // Completed, past, or cancelled reservations
$completedTotal = 0; // Completed tour counter
foreach ($bookingQuery->fetchAll(PDO::FETCH_ASSOC) as $booking) { // Classify each reservation
    if ($booking['status'] === 'completed') { // Track completed count
        $completedTotal++; // Increment completed counter
    }
    $isActive = in_array($booking['status'], ['pending', 'confirmed'], true); // Check active reservation status
    if ($booking['is_upcoming'] && $isActive) { // Future active reservation
        $upcoming[] = $booking; // Append to upcoming
    } else { // Past or cancelled reservation
        $past[] = $booking; // Append to past
    }
}
$past = array_reverse($past); // Show newest past bookings first

// Retrieve this tourist's advance Group & School Excursion inquiries (pending, replied, approved, or declined).
$groupRequests = []; // Holds tourist's group excursion requests
try { // Query guide_inquiries linked to this user ID or email address
    $userEmail = (string) ($_SESSION['user_email'] ?? ''); // Logged-in tourist email for matching
    $grpStmt = $pdo->prepare( // Load group excursion inquiries with site photo and guide name
        "SELECT gi.*,
                s.name AS site_name,
                s.region AS site_region,
                s.cover_image AS site_cover,
                gu.name AS guide_name
         FROM guide_inquiries gi
         INNER JOIN sites s ON s.id = gi.site_id
         LEFT JOIN guides g ON g.id = gi.guide_id
         LEFT JOIN users gu ON gu.id = g.user_id
         WHERE gi.user_id = ? OR (? <> '' AND LOWER(gi.sender_email) = LOWER(?))
         ORDER BY gi.created_at DESC, gi.id DESC"
    );
    $grpStmt->execute([(int) $_SESSION['user_id'], $userEmail, $userEmail]); // Bind tourist ID and email
    $groupRequests = $grpStmt->fetchAll(PDO::FETCH_ASSOC); // Fetch group excursion requests
} catch (Throwable $grpErr) { // Fail gracefully if table unavailable
    $groupRequests = []; // Default to empty list
}

// Render shared website header.
require_once __DIR__ . '/../includes/header.php'; // Include shared header
?>

<!-- Load booking stylesheet. -->
<link rel="stylesheet" href="/akwaaba/assets/css/booking.css">

<style>
/* Vibrant photographic hero & rich booking cards for My Bookings. */
.mb-hero { position: relative; overflow: hidden; padding: 44px 48px; border-radius: 10px; background: linear-gradient(125deg, rgba(18, 16, 12, 0.88) 0%, rgba(0, 107, 63, 0.78) 60%, rgba(181, 72, 42, 0.68) 100%), url('/akwaaba/images/panoramas/cape-coast-cannons-360.jpg') center/cover no-repeat; color: #f4ede1; margin-bottom: 24px; box-shadow: 0 20px 44px rgba(18, 16, 12, 0.2); } /* Vivid photographic hero */
.mb-hero::after { content: ''; position: absolute; left: 0; right: 0; bottom: 0; height: 6px; background: linear-gradient(90deg, #CE1126 0 33.3%, #FCD116 33.3% 66.6%, #006B3F 66.6% 100%); } /* Ghana flag accent bar */
.mb-hero-row { display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 18px; } /* Hero flex layout */
.mb-hero h1 { margin: 8px 0 8px; color: #ffffff; font-family: var(--f-display); font-size: clamp(32px, 4.8vw, 50px); font-weight: 400; line-height: 1.06; } /* Display headline */
.mb-hero p { margin: 0; color: #f0e6d4; font-size: 15px; } /* Hero subtitle */

/* 3-column live reservation stats strip. */
.mb-stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; margin-bottom: 24px; } /* Stats grid */
.mb-stat-card { padding: 20px 24px; border-radius: 8px; background: #ffffff; border: 1px solid var(--hairline); border-top: 4px solid var(--stat-accent, #006B3F); box-shadow: 0 10px 24px rgba(18, 16, 12, 0.06); } /* Stat tile */
.mb-stat-card span { display: block; font-size: 11px; font-weight: 700; letter-spacing: 0.16em; text-transform: uppercase; color: var(--ink-muted); margin-bottom: 6px; } /* Stat label */
.mb-stat-card strong { display: block; font-family: var(--f-display); font-size: 36px; color: var(--ink); line-height: 1; } /* Stat number */

/* Rich horizontal booking card with destination thumbnail photo. */
.mb-card { display: grid; grid-template-columns: 180px minmax(0, 1fr); overflow: hidden; border-radius: 10px; background: #ffffff; border: 1px solid var(--hairline); border-left: 5px solid #006B3F; box-shadow: 0 12px 26px rgba(18, 16, 12, 0.07); transition: transform 0.2s ease, box-shadow 0.2s ease; } /* Rich booking card */
.mb-card:hover { transform: translateY(-2px); box-shadow: 0 18px 36px rgba(18, 16, 12, 0.12); } /* Hover lift */
.mb-card.is-pending { border-left-color: #d9a227; } /* Gold stripe for awaiting payment */
.mb-card.is-cancelled { border-left-color: #CE1126; opacity: 0.85; } /* Red stripe for cancelled */
.mb-card.is-completed { border-left-color: #1f4a35; } /* Emerald stripe for completed */
.mb-card-photo { position: relative; min-height: 165px; background: #1d1a14; } /* Photo wrapper */
.mb-card-photo img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; display: block; } /* Full-bleed site photo */
.mb-card-body { padding: 20px 24px; display: flex; flex-direction: column; gap: 10px; } /* Card text & actions */
.mb-card-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; flex-wrap: wrap; } /* Header row */
.mb-card-head h3 { margin: 0; font-family: var(--f-display); font-size: 26px; font-weight: 600; color: var(--ink); line-height: 1.15; } /* Site title */
.mb-card-pills { display: flex; flex-wrap: wrap; gap: 8px; } /* Detail chips row */
.mb-pill { padding: 5px 10px; border-radius: 4px; background: #f4ede1; color: var(--ink); font-size: 12px; font-weight: 600; } /* Metadata pill */

@media (max-width: 720px) { .mb-stats { grid-template-columns: 1fr; } .mb-card { grid-template-columns: 1fr; } .mb-card-photo { height: 150px; } .mb-hero { padding: 30px 22px; } } /* Mobile stack */
</style>

<!-- Photographic hero header for My Bookings. -->
<section class="mb-hero">
    <div class="mb-hero-row">
        <div>
            <span class="calm-eyebrow" style="color:#FCD116;"><?php echo ak360_t('your_reservations'); // Eyebrow ?></span>
            <h1><?php echo ak360_t('my_bookings'); // Page title ?></h1>
            <p><?php echo ak360_t('my_bookings_hero_desc'); // Translated My Bookings subtitle ?></p>
        </div>
        <a href="book.php" class="btn btn-secondary">+ <?php echo ak360_t('book_a_tour'); // Book new tour button ?></a>
    </div>
</section>

<!-- Live reservation statistics bar. -->
<section class="mb-stats" aria-label="Booking summary">
    <article class="mb-stat-card" style="--stat-accent: #006B3F;">
        <span><?php echo ak360_t('upcoming_heading'); // Upcoming count label ?></span>
        <strong><?php echo count($upcoming); // Upcoming reservations count ?></strong>
    </article>
    <article class="mb-stat-card" style="--stat-accent: #d9a227;">
        <span><?php echo ak360_t('status_completed'); // Completed count label ?></span>
        <strong><?php echo $completedTotal; // Completed tours count ?></strong>
    </article>
    <article class="mb-stat-card" style="--stat-accent: #CE1126;">
        <span><?php echo ak360_t('stat_total_bookings'); // Total count label ?></span>
        <strong><?php echo count($upcoming) + count($past); // All reservations count ?></strong>
    </article>
</section>

<section class="content-card">
    <!-- Flash feedback messages from cancel.php or reschedule.php. -->
    <?php if ($successMessage): ?>
        <p class="booking-success"><?php echo htmlspecialchars($successMessage); ?></p>
    <?php endif; ?>
    <?php if ($errorMessage): ?>
        <p class="booking-error"><?php echo htmlspecialchars($errorMessage); ?></p>
    <?php endif; ?>

    <!-- UPCOMING BOOKINGS -->
    <h2 style="margin-top:0;"><?php echo ak360_t('upcoming_heading'); ?> (<?php echo count($upcoming); ?>)</h2>

    <?php if (!$upcoming): ?>
        <p><?php echo ak360_t('no_upcoming_tours'); ?></p>
        <a href="book.php" class="btn btn-primary"><?php echo ak360_t('book_a_tour'); ?></a>
    <?php else: ?>
        <div class="booking-list">
            <?php foreach ($upcoming as $booking): // Render vibrant photo card for each upcoming booking ?>
                <article class="mb-card is-<?php echo htmlspecialchars($booking['status']); ?>">
                    <div class="mb-card-photo">
                        <img src="<?php echo htmlspecialchars(myBookingPhotoUrl($booking['site_cover'] ?? null), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($booking['site_name']); ?>">
                    </div>
                    <div class="mb-card-body">
                        <div class="mb-card-head">
                            <div>
                                <small style="display:block; font-size:10px; font-weight:700; letter-spacing:0.16em; text-transform:uppercase; color:#006B3F; margin-bottom:4px;">
                                    AK360-<?php echo str_pad((string) $booking['id'], 6, '0', STR_PAD_LEFT); ?> &middot; <?php echo ak360_t_value('region', $booking['site_region']); // Translated site region ?>
                                </small>
                                <h3><?php echo htmlspecialchars($booking['site_name']); ?></h3>
                            </div>
                            <span class="status-badge status-<?php echo htmlspecialchars($booking['status']); ?>">
                                <?php echo ak360_t('status_' . $booking['status']); ?>
                            </span>
                        </div>

                        <div class="mb-card-pills">
                            <span class="mb-pill">&#128197; <?php echo date('D j M Y', strtotime($booking['tour_date'])); ?></span>
                            <span class="mb-pill">&#128337; <?php echo date('g:i A', strtotime($booking['start_time'])); ?></span>
                            <span class="mb-pill"><?php echo ak360_t_value('lang', $booking['language_name']); ?></span>
                            <span class="mb-pill"><?php echo (int) $booking['num_people']; ?> <?php echo ak360_t('label_people'); ?></span>
                            <span class="mb-pill" style="background:#e5efe9; color:#143324;">GHS <?php echo number_format((float) $booking['total_ghs'], 2); ?></span>
                        </div>

                        <div class="booking-card-actions">
                            <?php if ($booking['status'] === 'pending'): ?>
                                <a href="pay.php?booking_id=<?php echo (int) $booking['id']; ?>" class="btn btn-primary"><?php echo ak360_t('pay_now'); ?></a>
                            <?php endif; ?>
                            <a href="confirmation.php?booking_id=<?php echo (int) $booking['id']; ?>" class="btn btn-secondary"><?php echo ak360_t('view_ticket'); ?> / QR</a>
                            <?php if ($booking['can_change']): ?>
                                <a href="reschedule.php?booking_id=<?php echo (int) $booking['id']; ?>" class="btn btn-outline"><?php echo ak360_t('reschedule'); ?></a>
                                <form action="cancel.php" method="post" class="inline-form" onsubmit="return confirm('Cancel this booking? This cannot be undone.');">
                                    <input type="hidden" name="booking_id" value="<?php echo (int) $booking['id']; ?>">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                    <button type="submit" class="btn btn-danger"><?php echo ak360_t('cancel_booking'); ?></button>
                                </form>
                            <?php else: ?>
                                <span class="small-print"><?php echo ak360_t('within_24h_note'); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- PAST AND CANCELLED BOOKINGS -->
    <?php if ($past): ?>
        <h2 style="margin-top:34px;"><?php echo ak360_t('past_and_cancelled'); ?> (<?php echo count($past); ?>)</h2>
        <div class="booking-list">
            <?php foreach ($past as $booking): // Render vibrant card for each past/cancelled booking ?>
                <article class="mb-card is-<?php echo htmlspecialchars($booking['status']); ?>">
                    <div class="mb-card-photo">
                        <img src="<?php echo htmlspecialchars(myBookingPhotoUrl($booking['site_cover'] ?? null), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($booking['site_name']); ?>">
                    </div>
                    <div class="mb-card-body">
                        <div class="mb-card-head">
                            <div>
                                <small style="display:block; font-size:10px; font-weight:700; letter-spacing:0.16em; text-transform:uppercase; color:var(--ink-muted); margin-bottom:4px;">
                                    AK360-<?php echo str_pad((string) $booking['id'], 6, '0', STR_PAD_LEFT); ?> &middot; <?php echo ak360_t_value('region', $booking['site_region']); // Translated site region ?>
                                </small>
                                <h3><?php echo htmlspecialchars($booking['site_name']); ?></h3>
                            </div>
                            <span class="status-badge status-<?php echo htmlspecialchars($booking['status']); ?>">
                                <?php echo ak360_t('status_' . $booking['status']); ?>
                            </span>
                        </div>
                        <div class="mb-card-pills">
                            <span class="mb-pill"><?php echo date('D j M Y', strtotime($booking['tour_date'])); ?></span>
                            <span class="mb-pill"><?php echo date('g:i A', strtotime($booking['start_time'])); ?></span>
                            <span class="mb-pill"><?php echo (int) $booking['num_people']; ?> <?php echo ak360_t('label_people'); ?></span>
                            <span class="mb-pill">GHS <?php echo number_format((float) $booking['total_ghs'], 2); ?></span>
                        </div>
                        <div class="booking-card-actions">
                            <a href="confirmation.php?booking_id=<?php echo (int) $booking['id']; ?>" class="btn btn-outline"><?php echo ak360_t('view_ticket'); ?></a>
                            <a href="/akwaaba/destination.php?id=<?php echo (int) $booking['site_id']; ?>#visitor-reviews" class="btn btn-secondary"><?php echo ak360_t('write_review_title'); ?></a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- GROUP & SCHOOL EXCURSION REQUESTS -->
    <?php if (!empty($groupRequests)): // Show advance large-group requests so tourists can track approval & guide replies ?>
        <h2 style="margin-top:34px;"><?php echo ak360_t('group_requests_heading'); // Group & Excursion Requests heading ?> (<?php echo count($groupRequests); ?>)</h2>
        <div class="booking-list">
            <?php foreach ($groupRequests as $gr): // Render one card per group excursion inquiry ?>
                <?php
                // Map inquiry status to card accent border and badge class.
                $grStatus = strtolower((string) ($gr['status'] ?? 'pending')); // Normalize inquiry status
                $grCardClass = ($grStatus === 'approved') ? 'confirmed' : (($grStatus === 'declined') ? 'cancelled' : 'pending'); // Card border color class
                ?>
                <article class="mb-card is-<?php echo htmlspecialchars($grCardClass); ?>">
                    <div class="mb-card-photo">
                        <img src="<?php echo htmlspecialchars(myBookingPhotoUrl($gr['site_cover'] ?? null), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($gr['site_name']); ?>">
                    </div>
                    <div class="mb-card-body">
                        <div class="mb-card-head">
                            <div>
                                <small style="display:block; font-size:10px; font-weight:700; letter-spacing:0.16em; text-transform:uppercase; color:#006B3F; margin-bottom:4px;">
                                    <?php echo htmlspecialchars($gr['group_type']); // Group category ?> &middot; <?php echo ak360_t_value('region', $gr['site_region']); // Translated site region ?>
                                </small>
                                <h3><?php echo htmlspecialchars($gr['site_name']); // Destination name ?></h3>
                            </div>
                            <span class="status-badge status-<?php echo htmlspecialchars($grCardClass); ?>">
                                <?php echo htmlspecialchars(ucfirst($grStatus)); // Inquiry status badge ?>
                            </span>
                        </div>
                        <div class="mb-card-pills">
                            <span class="mb-pill">&#128197; <?php echo date('D j M Y', strtotime($gr['preferred_date'])); // Requested visit date ?></span>
                            <span class="mb-pill">&#128101; <?php echo (int) $gr['group_size']; ?> <?php echo ak360_t('label_people'); // Group headcount ?></span>
                            <?php if (!empty($gr['guide_name'])): // Show assigned tour guide name ?>
                                <span class="mb-pill"><?php echo ak360_t('label_guide'); ?>: <?php echo htmlspecialchars($gr['guide_name']); // Guide name ?></span>
                            <?php endif; ?>
                            <?php if (!empty($gr['booking_id'])): // Show confirmed booking reference when approved ?>
                                <span class="mb-pill" style="background:#e5efe9; color:#143324;">AK360-<?php echo str_pad((string) $gr['booking_id'], 6, '0', STR_PAD_LEFT); // Linked booking ref ?></span>
                            <?php endif; ?>
                        </div>
                        <?php if (trim((string) ($gr['guide_reply'] ?? '')) !== ''): // Display guide's response note when provided ?>
                            <p style="margin:4px 0 0; padding:10px 12px; border-radius:6px; background:#f4ede1; font-size:13px; color:#1b1813;">
                                <strong><?php echo ak360_t('guide_reply_label'); // Guide Reply label ?>:</strong>
                                <?php echo htmlspecialchars($gr['guide_reply']); // Escaped guide reply ?>
                            </p>
                        <?php endif; ?>
                        <div class="booking-card-actions">
                            <?php if (!empty($gr['booking_id'])): // Direct QR ticket link once guide approves ?>
                                <a href="confirmation.php?booking_id=<?php echo (int) $gr['booking_id']; ?>" class="btn btn-secondary"><?php echo ak360_t('view_ticket'); ?> / QR</a>
                            <?php endif; ?>
                            <a href="/akwaaba/destination.php?id=<?php echo (int) $gr['site_id']; ?>#contact-guide" class="btn btn-outline"><?php echo ak360_t('view_destination_details'); // Destination link ?></a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php
// Render shared website footer.
require_once __DIR__ . '/../includes/footer.php'; // Include shared footer
?>

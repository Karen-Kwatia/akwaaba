<?php
// =====================================================
// AKWAABA 360
// GUIDE ACTIVITIES WORKSPACE (guide/activities.php)
// =====================================================

// Load central authentication, session restore, and PDO database connection.
require_once __DIR__ . '/../includes/auth.php'; // Initialize auth session and $pdo

// Allow only logged-in tour guides to access this workspace.
requireRole(['guide'], '../auth/login.php'); // Enforce guide-only role access

// Load 4-language translations and live tour slot helpers.
require_once __DIR__ . '/../includes/language.php'; // Provide ak360_t() and ak360_t_value()
require_once __DIR__ . '/../booking/slot_helpers.php'; // Provide sendNoCacheHeaders() and syncSlotBookedCount()

// Prevent browser caching so booked guest counts are always fresh from MySQL.
sendNoCacheHeaders(); // Send Cache-Control: no-store headers

// Helper to HTML-escape dynamic output safely.
function guideActEsc($value): string // Convert any value to an HTML-safe UTF-8 string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); // Escape special HTML characters and quotes
}

// Generate a CSRF security token for all guide POST forms.
if (empty($_SESSION['guide_activities_csrf'])) { // Initialize CSRF token once per session
    $_SESSION['guide_activities_csrf'] = bin2hex(random_bytes(32)); // Generate 64-char random hex token
}
$csrfToken = $_SESSION['guide_activities_csrf']; // Read active CSRF token

// Read and clear any one-time flash message from the previous action.
$flashMessage = $_SESSION['guide_act_flash'] ?? ''; // Retrieve feedback message
$flashType = $_SESSION['guide_act_flash_type'] ?? 'success'; // Retrieve banner style ('success' or 'error')
unset($_SESSION['guide_act_flash'], $_SESSION['guide_act_flash_type']); // Ensure flash displays once

// Load the logged-in user's guide profile record.
$userId = (int) $_SESSION['user_id']; // Integer user ID from active session
$guideStmt = $pdo->prepare( // Prepare query loading guide record and assigned site name
    "SELECT g.*, s.name AS site_name
     FROM guides g
     LEFT JOIN sites s ON s.id = g.site_id
     WHERE g.user_id = ?
     LIMIT 1"
);
$guideStmt->execute([$userId]); // Bind logged-in guide's user_id
$guideProfile = $guideStmt->fetch(PDO::FETCH_ASSOC) ?: null; // Store profile array or null if not yet created
$guideId = (int) ($guideProfile['id'] ?? 0); // Integer guide ID for slot and booking queries

// =====================================================
// HANDLE POST ACTIONS (ADD SLOT, MARK TOUR COMPLETED)
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') { // Process guide activity form submissions
    $submittedToken = (string) ($_POST['csrf_token'] ?? ''); // Read submitted CSRF token
    $action = trim((string) ($_POST['action'] ?? '')); // Read requested action name

    if (!hash_equals($csrfToken, $submittedToken)) { // Verify CSRF token
        $_SESSION['guide_act_flash'] = 'Session expired. Please refresh and try again.'; // Set CSRF error notice
        $_SESSION['guide_act_flash_type'] = 'error'; // Mark banner as error
    } elseif ($guideId <= 0) { // Ensure the guide has an initialized guide profile
        $_SESSION['guide_act_flash'] = 'Please save your Professional Profile first before scheduling tours.'; // Prompt profile creation
        $_SESSION['guide_act_flash_type'] = 'error'; // Mark banner as error
    } elseif ($action === 'add_slot') { // Schedule a new upcoming guided tour slot
        $siteId = (int) ($_POST['site_id'] ?? 0); // Read chosen destination ID
        $languageId = (int) ($_POST['language_id'] ?? 0); // Read chosen tour language ID
        $tourDate = trim((string) ($_POST['tour_date'] ?? '')); // Read YYYY-MM-DD tour date
        $startTime = trim((string) ($_POST['start_time'] ?? '')); // Read HH:MM start time
        $capacity = (int) ($_POST['capacity'] ?? 15); // Read maximum guest capacity

        // Normalize HH:MM to HH:MM:00 for MySQL TIME comparison.
        if (preg_match('/^\d{2}:\d{2}$/', $startTime)) { // Check standard HTML time input format
            $startTime .= ':00'; // Append seconds for MySQL TIME column
        }

        if ($siteId <= 0 || $languageId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tourDate) || !preg_match('/^\d{2}:\d{2}:\d{2}$/', $startTime)) { // Validate required fields
            $_SESSION['guide_act_flash'] = 'Please select a destination, language, valid date, and start time.'; // Validation error message
            $_SESSION['guide_act_flash_type'] = 'error'; // Mark banner as error
        } elseif ($capacity < 1 || $capacity > 500) { // Allow custom large group/excursion capacities up to 500 visitors
            $_SESSION['guide_act_flash'] = 'Capacity must be between 1 and 500 visitors.'; // Capacity error message
            $_SESSION['guide_act_flash_type'] = 'error'; // Mark banner as error
        } elseif (strtotime($tourDate . ' ' . $startTime) <= time()) { // Prevent creating sessions in the past
            $_SESSION['guide_act_flash'] = 'Tour date and time must be in the future.'; // Past-date error message
            $_SESSION['guide_act_flash_type'] = 'error'; // Mark banner as error
        } else { // Insert the new tour slot safely
            try { // Catch duplicate slot conflicts cleanly
                $insSlot = $pdo->prepare( // Prepare parameterized tour_slots INSERT
                    "INSERT INTO tour_slots (site_id, guide_id, language_id, tour_date, start_time, capacity, booked_count)
                     VALUES (?, ?, ?, ?, ?, ?, 0)"
                );
                $insSlot->execute([$siteId, $guideId, $languageId, $tourDate, $startTime, $capacity]); // Execute insert
                $_SESSION['guide_act_flash'] = 'New tour session scheduled successfully.'; // Set success feedback
                $_SESSION['guide_act_flash_type'] = 'success'; // Mark banner as success
            } catch (PDOException $e) { // Handle UNIQUE (guide_id, tour_date, start_time) or FK errors
                error_log('Guide schedule slot error: ' . $e->getMessage()); // Log database details privately
                $_SESSION['guide_act_flash'] = 'Could not schedule session (you may already have a tour at that exact date and time).'; // Friendly conflict notice
                $_SESSION['guide_act_flash_type'] = 'error'; // Mark banner as error
            }
        }
    } elseif ($action === 'complete_booking') { // Mark a confirmed tourist reservation as completed
        $bookingId = (int) ($_POST['booking_id'] ?? 0); // Read target booking ID

        if ($bookingId > 0) { // Verify positive booking ID
            try { // Wrap completion and passport stamp award in a transaction
                $pdo->beginTransaction(); // Start atomic transaction

                // Verify the booking belongs to one of THIS guide's tour slots.
                $bkStmt = $pdo->prepare( // Prepare ownership-checked locked query
                    "SELECT b.id, b.user_id, b.slot_id, b.status, ts.site_id
                     FROM bookings b
                     INNER JOIN tour_slots ts ON ts.id = b.slot_id
                     WHERE b.id = ? AND ts.guide_id = ?
                     FOR UPDATE"
                );
                $bkStmt->execute([$bookingId, $guideId]); // Bind booking ID and current guide ID
                $bk = $bkStmt->fetch(PDO::FETCH_ASSOC); // Fetch matching booking row

                if ($bk && $bk['status'] === 'confirmed') { // Allow completing confirmed bookings
                    $upd = $pdo->prepare("UPDATE bookings SET status = 'completed' WHERE id = ?"); // Prepare completion update
                    $upd->execute([$bookingId]); // Mark booking completed

                    // Award a Heritage Passport stamp if the tourist does not already have one for this site.
                    $stampCheck = $pdo->prepare("SELECT id FROM stamps WHERE user_id = ? AND site_id = ? LIMIT 1"); // Check duplicate stamp
                    $stampCheck->execute([(int) $bk['user_id'], (int) $bk['site_id']]); // Bind tourist and site IDs
                    if (!$stampCheck->fetch()) { // Insert stamp only when not yet earned
                        $stampIns = $pdo->prepare("INSERT INTO stamps (user_id, site_id, booking_id) VALUES (?, ?, ?)"); // Prepare stamp insert
                        $stampIns->execute([(int) $bk['user_id'], (int) $bk['site_id'], $bookingId]); // Award Heritage Passport stamp
                    }

                    syncSlotBookedCount($pdo, (int) $bk['slot_id']); // Keep tour_slots.booked_count synchronized
                    $pdo->commit(); // Commit completion and stamp atomically
                    $_SESSION['guide_act_flash'] = 'Tour booking marked as completed.'; // Store success feedback
                    $_SESSION['guide_act_flash_type'] = 'success'; // Mark banner as success
                } else { // Reject unauthorized or already-completed bookings
                    $pdo->rollBack(); // Release transaction lock
                    $_SESSION['guide_act_flash'] = 'Only confirmed reservations on your tours can be marked completed.'; // Set error feedback
                    $_SESSION['guide_act_flash_type'] = 'error'; // Mark banner as error
                }
            } catch (Throwable $e) { // Roll back on any unexpected database failure
                if ($pdo->inTransaction()) { // Check if transaction is open
                    $pdo->rollBack(); // Undo partial updates
                }
                error_log('Guide complete booking error: ' . $e->getMessage()); // Log technical details
                $_SESSION['guide_act_flash'] = 'Could not update booking status. Please try again.'; // Friendly error notice
                $_SESSION['guide_act_flash_type'] = 'error'; // Mark banner as error
            }
        }
    } elseif ($action === 'update_inquiry') { // Respond to or approve an incoming large-group / school excursion inquiry
        $inqId = (int) ($_POST['inquiry_id'] ?? 0); // Target inquiry ID
        $newStatus = trim((string) ($_POST['inquiry_status'] ?? 'replied')); // Desired inquiry status
        $replyText = trim((string) ($_POST['guide_reply'] ?? '')); // Guide response note

        if ($inqId > 0 && in_array($newStatus, ['approved', 'replied', 'declined'], true)) { // Validate inputs
            try { // Wrap inquiry update and automatic booking creation in one atomic transaction
                $pdo->beginTransaction(); // Start database transaction

                // Lock and load the target inquiry addressed to this guide or their assigned site.
                $inqFetch = $pdo->prepare( // Prepare ownership-checked locked inquiry lookup
                    "SELECT * FROM guide_inquiries
                     WHERE id = ? AND (guide_id = ? OR (guide_id IS NULL AND site_id = ?))
                     LIMIT 1 FOR UPDATE"
                );
                $inqFetch->execute([$inqId, $guideId, (int) ($guideProfile['site_id'] ?? 0)]); // Bind inquiry, guide, and site IDs
                $inqRow = $inqFetch->fetch(PDO::FETCH_ASSOC); // Load locked inquiry row

                if (!$inqRow) { // Abort cleanly if inquiry does not belong to this guide
                    $pdo->rollBack(); // Release transaction lock
                    $_SESSION['guide_act_flash'] = 'Group excursion inquiry not found for your account.'; // Error message
                    $_SESSION['guide_act_flash_type'] = 'error'; // Error style
                } else { // Update inquiry status and auto-create a confirmed booking upon approval
                    $updInq = $pdo->prepare( // Persist new inquiry status, guide reply, and assigned guide ID
                        "UPDATE guide_inquiries
                         SET status = ?, guide_reply = ?, guide_id = COALESCE(guide_id, ?)
                         WHERE id = ?"
                    );
                    $updInq->execute([$newStatus, $replyText, $guideId, $inqId]); // Execute inquiry update

                    $createdBookingRef = ''; // Optional booking reference when a new booking is generated
                    $existingBookingId = (int) ($inqRow['booking_id'] ?? 0); // Check if a booking was already created

                    if ($newStatus === 'approved' && $existingBookingId <= 0) { // Create real confirmed booking when approving a group tour
                        $touristUserId = (int) ($inqRow['user_id'] ?? 0); // Use linked account ID if logged in when requesting

                        if ($touristUserId <= 0 && !empty($inqRow['sender_email'])) { // Fall back to matching tourist account by email
                            $uMatch = $pdo->prepare("SELECT id FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1"); // Match existing user email
                            $uMatch->execute([trim((string) $inqRow['sender_email'])]); // Bind sender email
                            $touristUserId = (int) ($uMatch->fetchColumn() ?: 0); // Resolve matching user ID
                        }

                        if ($touristUserId > 0) { // Create custom high-capacity tour slot and confirmed booking for the tourist
                            $inqSiteId = (int) $inqRow['site_id']; // Destination site ID
                            $groupSize = max(1, (int) $inqRow['group_size']); // Requested number of visitors
                            $prefDate = (string) $inqRow['preferred_date']; // Requested visit date (YYYY-MM-DD)
                            $groupType = (string) ($inqRow['group_type'] ?? 'Group Excursion'); // Group category label

                            // Pick the guide's primary spoken language (defaulting to English ID 1).
                            $langStmt = $pdo->prepare("SELECT language_id FROM guide_languages WHERE guide_id = ? ORDER BY language_id ASC LIMIT 1"); // Query guide language
                            $langStmt->execute([$guideId]); // Bind guide ID
                            $langId = (int) ($langStmt->fetchColumn() ?: 1); // Fallback to English (1)

                            // Create a dedicated custom-capacity tour slot on the requested date without colliding with existing guide times.
                            $candidateTimes = ['09:00:00', '10:00:00', '11:00:00', '13:00:00', '14:00:00', '15:00:00', '16:00:00']; // Candidate start times
                            $slotId = 0; // Resolved tour slot ID
                            $slotCheck = $pdo->prepare("SELECT id FROM tour_slots WHERE guide_id = ? AND tour_date = ? AND start_time = ? LIMIT 1"); // Check time conflict

                            foreach ($candidateTimes as $tryTime) { // Find first available start time for this guide on the requested date
                                $slotCheck->execute([$guideId, $prefDate, $tryTime]); // Test guide + date + time uniqueness
                                if (!$slotCheck->fetchColumn()) { // Time is free — create dedicated group slot
                                    $slotCap = max(15, $groupSize); // Ensure slot capacity accommodates the entire group
                                    $insSlot = $pdo->prepare( // Insert custom high-capacity tour slot
                                        "INSERT INTO tour_slots (site_id, guide_id, language_id, tour_date, start_time, capacity, booked_count)
                                         VALUES (?, ?, ?, ?, ?, ?, 0)"
                                    );
                                    $insSlot->execute([$inqSiteId, $guideId, $langId, $prefDate, $tryTime, $slotCap]); // Create slot
                                    $slotId = (int) $pdo->lastInsertId(); // Capture new slot ID
                                    break; // Stop searching once slot is created
                                }
                            }

                            if ($slotId <= 0) { // If every standard hour is taken on that date, expand an existing slot on that date
                                $reuseStmt = $pdo->prepare("SELECT id FROM tour_slots WHERE guide_id = ? AND tour_date = ? ORDER BY start_time ASC LIMIT 1 FOR UPDATE"); // Lock earliest slot
                                $reuseStmt->execute([$guideId, $prefDate]); // Bind guide and date
                                $slotId = (int) ($reuseStmt->fetchColumn() ?: 0); // Capture existing slot ID
                                if ($slotId > 0) { // Expand capacity so the large group fits cleanly
                                    $pdo->prepare("UPDATE tour_slots SET capacity = capacity + ? WHERE id = ?")->execute([$groupSize, $slotId]); // Raise slot capacity
                                }
                            }

                            if ($slotId > 0) { // Insert confirmed booking and pay-at-site payment record
                                $isStudentGroup = (stripos($groupType, 'school') !== false || stripos($groupType, 'student') !== false); // Detect school/student excursion
                                $preferredRateType = $isStudentGroup ? 'student' : 'Ghanaian'; // Choose student rate for schools, Adult rate otherwise
                                $priceStmt = $pdo->prepare("SELECT price_ghs FROM site_prices WHERE site_id = ? AND LOWER(ticket_type) = LOWER(?) LIMIT 1"); // Fetch destination unit rate
                                $priceStmt->execute([$inqSiteId, $preferredRateType]); // Bind site and ticket type
                                $unitPrice = $priceStmt->fetchColumn(); // Read unit price in GHS
                                if ($unitPrice === false) { // Fallback to Adult/Ghanaian rate or GHS 20.00
                                    $fallbackStmt = $pdo->prepare("SELECT price_ghs FROM site_prices WHERE site_id = ? ORDER BY price_ghs ASC LIMIT 1"); // Query fallback rate
                                    $fallbackStmt->execute([$inqSiteId]); // Bind site ID
                                    $unitPrice = $fallbackStmt->fetchColumn() ?: 20.00; // Default to GHS 20.00
                                }
                                $totalGhs = round(((float) $unitPrice) * $groupSize, 2); // Total cost for the approved group
                                $qrToken = 'AK360-GRP-' . strtoupper(bin2hex(random_bytes(8))); // Unique scannable QR token

                                $insBooking = $pdo->prepare( // Insert confirmed booking so it immediately appears under the tourist's My Bookings
                                    "INSERT INTO bookings (user_id, slot_id, num_people, total_ghs, status, qr_token)
                                     VALUES (?, ?, ?, ?, 'confirmed', ?)"
                                );
                                $insBooking->execute([$touristUserId, $slotId, $groupSize, $totalGhs, $qrToken]); // Save confirmed group booking
                                $newBookingId = (int) $pdo->lastInsertId(); // Capture created booking ID

                                $providerRef = 'GRP-SITE-' . $newBookingId . '-' . strtoupper(bin2hex(random_bytes(3))); // Reference for pay-at-site payment record
                                $insPay = $pdo->prepare( // Save pay-at-site payment record so confirmation.php displays complete payment details
                                    "INSERT INTO payments (booking_id, method, amount_ghs, status, provider_ref)
                                     VALUES (?, 'pay_at_site', ?, 'pending', ?)"
                                );
                                $insPay->execute([$newBookingId, $totalGhs, $providerRef]); // Save payment row

                                syncSlotBookedCount($pdo, $slotId); // Keep tour_slots.booked_count 100% synced

                                $linkStmt = $pdo->prepare("UPDATE guide_inquiries SET booking_id = ?, user_id = COALESCE(user_id, ?) WHERE id = ?"); // Link inquiry to created booking
                                $linkStmt->execute([$newBookingId, $touristUserId, $inqId]); // Save booking_id on inquiry

                                $createdBookingRef = 'AK360-' . str_pad((string) $newBookingId, 6, '0', STR_PAD_LEFT); // Format readable booking reference
                            }
                        }
                    }

                    $pdo->commit(); // Commit inquiry update and auto-created booking atomically

                    if ($createdBookingRef !== '') { // Inform guide that the confirmed booking is now live in My Bookings
                        $_SESSION['guide_act_flash'] = 'Group excursion inquiry #' . $inqId . ' approved! Confirmed booking ' . $createdBookingRef . ' has been added to the tourist\'s My Bookings and your roster.'; // Detailed confirmation flash
                    } else { // Standard status update confirmation
                        $_SESSION['guide_act_flash'] = 'Group excursion inquiry #' . $inqId . ' updated (' . $newStatus . ').'; // Confirmation flash
                    }
                    $_SESSION['guide_act_flash_type'] = 'success'; // Mark success
                }
            } catch (Throwable $e) { // Roll back cleanly on any SQL error
                if ($pdo->inTransaction()) { // Check open transaction
                    $pdo->rollBack(); // Undo partial updates
                }
                error_log('Guide inquiry update error: ' . $e->getMessage()); // Log privately
                $_SESSION['guide_act_flash'] = 'Could not update the group inquiry. Please try again.'; // Friendly error
                $_SESSION['guide_act_flash_type'] = 'error'; // Mark error
            }
        }
    }

    header('Location: activities.php'); // Redirect using Post/Redirect/Get
    exit; // Stop execution immediately
}

// =====================================================
// LOAD UPCOMING SESSIONS, BOOKED ROSTER & DROPDOWN LISTS
// =====================================================

// Load active sites and all supported languages for the schedule form.
$activeSites = $pdo->query("SELECT id, name FROM sites WHERE status = 'active' ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC); // Fetch active sites
$allLanguages = $pdo->query("SELECT id, name FROM languages ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC); // Fetch supported tour languages

$upcomingSlots = []; // Holds this guide's upcoming tour slots
$guideBookings = []; // Holds reservations on this guide's slots
$groupInquiries = []; // Holds incoming large-group / school excursion advance contact requests
$totalBookedGuests = 0; // Sum of active guests booked on upcoming sessions
$completedCount = 0; // Total completed bookings led by this guide

if ($guideId > 0) { // Query schedule and roster only when guide profile exists
    // Retrieve upcoming tour slots assigned to this guide with LIVE booked seats from bookings.
    $slotsStmt = $pdo->prepare( // Prepare live upcoming slots query
        "SELECT
            ts.id,
            ts.tour_date,
            ts.start_time,
            ts.capacity,
            COALESCE(ab.booked_people, 0) AS live_booked,
            s.name AS site_name,
            l.name AS language_name
         FROM tour_slots ts
         INNER JOIN sites s ON s.id = ts.site_id
         INNER JOIN languages l ON l.id = ts.language_id
         LEFT JOIN (
             SELECT slot_id, SUM(num_people) AS booked_people
             FROM bookings
             WHERE status IN ('pending', 'confirmed', 'completed')
             GROUP BY slot_id
         ) ab ON ab.slot_id = ts.id
         WHERE ts.guide_id = ?
           AND (ts.tour_date > CURDATE()
                OR (ts.tour_date = CURDATE() AND ts.start_time > CURTIME()))
         ORDER BY ts.tour_date ASC, ts.start_time ASC"
    );
    $slotsStmt->execute([$guideId]); // Bind guide ID
    $upcomingSlots = $slotsStmt->fetchAll(PDO::FETCH_ASSOC); // Fetch upcoming sessions

    foreach ($upcomingSlots as $slotItem) { // Sum booked guests across upcoming tours
        $totalBookedGuests += (int) $slotItem['live_booked']; // Accumulate guest headcount
    }

    // Retrieve all tourist reservations made on this guide's slots.
    $rosterStmt = $pdo->prepare( // Prepare booked tourists roster query
        "SELECT
            b.id,
            b.num_people,
            b.total_ghs,
            b.status,
            b.qr_token,
            u.name AS tourist_name,
            u.email AS tourist_email,
            ts.tour_date,
            ts.start_time,
            s.name AS site_name,
            l.name AS language_name
         FROM bookings b
         INNER JOIN tour_slots ts ON ts.id = b.slot_id
         INNER JOIN users u ON u.id = b.user_id
         INNER JOIN sites s ON s.id = ts.site_id
         INNER JOIN languages l ON l.id = ts.language_id
         WHERE ts.guide_id = ?
         ORDER BY ts.tour_date DESC, ts.start_time DESC, b.id DESC"
    );
    $rosterStmt->execute([$guideId]); // Bind guide ID
    $guideBookings = $rosterStmt->fetchAll(PDO::FETCH_ASSOC); // Fetch tourist bookings roster

    foreach ($guideBookings as $bkItem) { // Count completed tours led by this guide
        if ($bkItem['status'] === 'completed') { // Increment when booking status is completed
            $completedCount++; // Track completed tours count
        }
    }

    // Retrieve incoming large-group / school excursion inquiries addressed to this guide or their destination.
    try { // Query guide_inquiries safely
        $inqListStmt = $pdo->prepare( // Load newest inquiries first
            "SELECT gi.*, s.name AS site_name
             FROM guide_inquiries gi
             INNER JOIN sites s ON s.id = gi.site_id
             WHERE gi.guide_id = ? OR (gi.guide_id IS NULL AND gi.site_id = ?)
             ORDER BY gi.created_at DESC, gi.id DESC"
        );
        $inqListStmt->execute([$guideId, (int) ($guideProfile['site_id'] ?? 0)]); // Bind guide ID & assigned site ID
        $groupInquiries = $inqListStmt->fetchAll(PDO::FETCH_ASSOC); // Fetch inquiries
    } catch (Throwable $inqErr) { // Keep empty array cleanly on error
        $groupInquiries = []; // Fallback empty
    }
}

// Load the shared website header and Calm Premium stylesheets.
require_once __DIR__ . '/../includes/header.php'; // Render shared top navigation
?>

<style>
/* Guide activities wrapper matching the warm Ghanaian editorial palette. */
.guide-subpage { padding: 12px 0 48px; } /* Set vertical page spacing */
.guide-subcontainer { width: 100%; max-width: 1180px; margin: 0 auto; } /* Center container at 1180px */
.guide-subhero { display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 20px; padding: 40px 44px; border-radius: 8px; background: linear-gradient(135deg, var(--night, #12100c) 0%, var(--night-soft, #1d1a14) 100%); color: var(--paper, #f4ede1); margin-bottom: 30px; } /* Style obsidian hero banner */
.guide-subhero h1 { margin: 0 0 10px; color: var(--white, #ffffff); font-family: var(--f-display); font-size: clamp(32px, 4.5vw, 48px); font-weight: 400; } /* Style display headline */
.guide-subhero p { margin: 0; color: #e4d9c7; max-width: 62ch; font-size: 14px; } /* Style subtitle paragraph */
.guide-subeyebrow { margin: 0 0 10px; color: var(--gold, #d9a227); font-size: 11px; font-weight: 600; letter-spacing: 0.24em; text-transform: uppercase; } /* Style gold eyebrow */
.guide-kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 18px; margin-bottom: 28px; } /* 4-column stat strip */
.guide-kpi { padding: 22px 24px; background: var(--surface, #fbf8f2); border: 1px solid var(--hairline); border-radius: 6px; box-shadow: var(--shadow-calm); } /* Style KPI surface */
.guide-kpi span { display: block; color: var(--ink-muted); font-size: 11px; font-weight: 600; letter-spacing: 0.16em; text-transform: uppercase; margin-bottom: 8px; } /* Style KPI label */
.guide-kpi strong { display: block; color: var(--ink); font-family: var(--f-display); font-size: 30px; font-weight: 500; line-height: 1.1; } /* Style KPI value */
.guide-panel { padding: 26px 28px; background: var(--surface, #fbf8f2); border: 1px solid var(--hairline); border-radius: 6px; box-shadow: var(--shadow-calm); margin-bottom: 26px; } /* Style warm ivory panel */
.guide-panel h2 { margin: 0 0 18px; font-family: var(--f-display); font-size: 28px; font-weight: 500; color: var(--ink); } /* Style panel heading */
.guide-form-grid { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 14px; align-items: end; } /* 5-column schedule slot grid */
.guide-flash { padding: 14px 18px; border-radius: 6px; margin-bottom: 22px; font-size: 14px; font-weight: 500; } /* Base flash notice */
.guide-flash.success { background: var(--forest-soft); border-left: 3px solid var(--forest); color: var(--forest); } /* Success banner colors */
.guide-flash.error { background: var(--clay-soft); border-left: 3px solid var(--clay); color: var(--clay); } /* Error banner colors */
.guide-pill { display: inline-block; padding: 4px 10px; border-radius: 3px; font-size: 10px; font-weight: 600; letter-spacing: 0.14em; text-transform: uppercase; } /* Base status badge */
.guide-pill.pending { background: var(--gold-soft); color: #7c5607; } /* Pending gold pill */
.guide-pill.confirmed { background: var(--forest-soft); color: var(--forest); } /* Confirmed green pill */
.guide-pill.completed { background: var(--forest-soft); color: var(--forest); } /* Completed green pill */
.guide-pill.cancelled { background: var(--clay-soft); color: var(--clay); } /* Cancelled clay pill */
@media (max-width: 960px) { .guide-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } .guide-form-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } } /* Collapse grids on tablet */
@media (max-width: 540px) { .guide-kpis, .guide-form-grid { grid-template-columns: 1fr; } .guide-subhero { padding: 28px 22px; } } /* Stack single column on phones */
</style>

<!-- Guide Activities main wrapper. -->
<div class="guide-subpage">
    <!-- Centered container. -->
    <div class="guide-subcontainer">

        <!-- Obsidian editorial header banner. -->
        <section class="guide-subhero">
            <!-- Title and description column. -->
            <div>
                <p class="guide-subeyebrow"><?php echo ak360_t('guide_eyebrow_activities'); // Translated eyebrow ?></p>
                <h1><?php echo ak360_t('guide_activities_title'); // Translated Guide Activities title ?></h1>
                <p><?php echo ak360_t('guide_activities_subtitle'); // Translated subtitle ?></p>
            </div>
            <!-- Return link back to Guide Dashboard. -->
            <a href="dashboard.php" class="btn btn-secondary">&larr; <?php echo ak360_t('back_to_guide_dashboard'); // Back link ?></a>
        </section>

        <?php if ($flashMessage !== ''): // Render flash notice after POST action ?>
            <div class="guide-flash <?php echo guideActEsc($flashType); ?>" role="status">
                <?php echo guideActEsc($flashMessage); // Output escaped feedback ?>
            </div>
        <?php endif; ?>

        <!-- Summary KPI cards for the guide's schedule and roster. -->
        <section class="guide-kpis">
            <article class="guide-kpi">
                <span><?php echo ak360_t('upcoming_tour_sessions'); // Upcoming Tour Sessions label ?></span>
                <strong><?php echo count($upcomingSlots); // Upcoming slot count ?></strong>
            </article>
            <article class="guide-kpi">
                <span><?php echo ak360_t('stat_booked_guests'); // Booked Guests label ?></span>
                <strong><?php echo $totalBookedGuests; // Active upcoming guest count ?></strong>
            </article>
            <article class="guide-kpi">
                <span><?php echo ak360_t('stat_completed_tours'); // Completed Tours label ?></span>
                <strong><?php echo $completedCount; // Completed booking count ?></strong>
            </article>
            <article class="guide-kpi">
                <span><?php echo ak360_t('assigned_destination'); // Assigned Destination label ?></span>
                <strong><?php echo guideActEsc($guideProfile['site_name'] ?? ak360_translate('not_specified')); // Primary assigned site ?></strong>
            </article>
        </section>

        <!-- Schedule a New Tour Session form. -->
        <section class="guide-panel">
            <h2><?php echo ak360_t('schedule_new_slot_heading'); // Schedule heading ?></h2>

            <form method="POST" action="activities.php">
                <input type="hidden" name="csrf_token" value="<?php echo guideActEsc($csrfToken); ?>">
                <input type="hidden" name="action" value="add_slot">

                <div class="guide-form-grid">
                    <!-- Destination dropdown. -->
                    <div>
                        <label for="slot-site"><?php echo ak360_t('label_site'); // Destination label ?></label>
                        <select id="slot-site" name="site_id" required>
                            <?php foreach ($activeSites as $sOpt): // List active destinations ?>
                                <option value="<?php echo (int) $sOpt['id']; ?>" <?php echo ((int) ($guideProfile['site_id'] ?? 0) === (int) $sOpt['id']) ? 'selected' : ''; ?>>
                                    <?php echo guideActEsc($sOpt['name']); // Destination name ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <!-- Tour language dropdown. -->
                    <div>
                        <label for="slot-lang"><?php echo ak360_t('label_language'); // Language label ?></label>
                        <select id="slot-lang" name="language_id" required>
                            <?php foreach ($allLanguages as $lOpt): // List all supported tour languages ?>
                                <option value="<?php echo (int) $lOpt['id']; ?>">
                                    <?php echo ak360_t_value('lang', $lOpt['name']); // Translated language name ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <!-- Tour date picker. -->
                    <div>
                        <label for="slot-date"><?php echo ak360_t('tour_date_label'); // Tour Date label ?></label>
                        <input type="date" id="slot-date" name="tour_date" min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required>
                    </div>
                    <!-- Start time picker. -->
                    <div>
                        <label for="slot-time"><?php echo ak360_t('start_time_label'); // Start Time label ?></label>
                        <input type="time" id="slot-time" name="start_time" value="10:00" required>
                    </div>
                    <!-- Maximum group capacity input. -->
                    <div>
                        <label for="slot-cap"><?php echo ak360_t('capacity_label'); // Max Capacity label ?></label>
                        <input type="number" id="slot-cap" name="capacity" min="1" max="500" value="20" required>
                    </div>
                </div>

                <div style="margin-top: 16px;">
                    <button type="submit" class="btn btn-primary"><?php echo ak360_t('add_slot_btn'); // Add Tour Session submit ?></button>
                </div>
            </form>
        </section>

        <!-- Upcoming Tour Sessions table. -->
        <section class="guide-panel">
            <h2><?php echo ak360_t('upcoming_tour_sessions'); // Upcoming sessions heading ?> (<?php echo count($upcomingSlots); ?>)</h2>

            <?php if (empty($upcomingSlots)): // Show empty state when guide has no upcoming slots ?>
                <div class="calm-empty-state">
                    <p><?php echo ak360_t('no_slots_assigned'); // Translated empty notice ?></p>
                </div>
            <?php else: // Render upcoming slots schedule table ?>
                <div class="calm-table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th><?php echo ak360_t('label_site'); // Destination column ?></th>
                                <th><?php echo ak360_t('label_date'); // Date column ?></th>
                                <th><?php echo ak360_t('label_time'); // Time column ?></th>
                                <th><?php echo ak360_t('label_language'); // Language column ?></th>
                                <th><?php echo ak360_t('col_capacity_booked'); // Booked / Capacity column ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($upcomingSlots as $slotRow): // Render each upcoming session ?>
                                <?php $freeSeats = max(0, (int) $slotRow['capacity'] - (int) $slotRow['live_booked']); // Compute live spaces left ?>
                                <tr>
                                    <td><strong><?php echo guideActEsc($slotRow['site_name']); // Site name ?></strong></td>
                                    <td><?php echo date('D j M Y', strtotime($slotRow['tour_date'])); // Friendly date ?></td>
                                    <td><?php echo date('g:i A', strtotime($slotRow['start_time'])); // Friendly time ?></td>
                                    <td><?php echo ak360_t_value('lang', $slotRow['language_name']); // Translated language ?></td>
                                    <td>
                                        <strong><?php echo (int) $slotRow['live_booked']; ?> / <?php echo (int) $slotRow['capacity']; ?></strong>
                                        <small>(<?php echo $freeSeats; ?> <?php echo ak360_t('js_spaces_left_suffix'); ?>)</small>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <!-- Incoming Large Group & School Excursion Inquiries (for groups beyond 15 visitors). -->
        <section class="guide-panel" id="group-inquiries">
            <h2><?php echo ak360_t('guide_inquiries_heading'); // Translated group inquiries heading ?> (<?php echo count($groupInquiries); ?>)</h2>
            <p style="margin: 0 0 18px; color: var(--ink-soft); font-size: 14px;">
                <?php echo ak360_t('guide_inquiries_desc'); // Translated group inquiries description ?>
            </p>

            <?php if (empty($groupInquiries)): // Show clean empty state when no group inquiries have arrived yet ?>
                <div class="calm-empty-state">
                    <p><?php echo ak360_t('no_group_inquiries'); // Translated empty inquiries notice ?></p>
                </div>
            <?php else: // Render incoming group inquiries with quick Approve / Reply forms ?>
                <div style="display: grid; gap: 16px;">
                    <?php foreach ($groupInquiries as $inq): // Render one card per inquiry ?>
                        <article style="padding: 18px 20px; border-radius: 6px; background: #ffffff; border: 1px solid var(--hairline); border-left: 4px solid #d9a227;">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 10px; margin-bottom: 10px;">
                                <div>
                                    <strong style="font-size: 17px; color: var(--ink);"><?php echo guideActEsc($inq['sender_name']); ?></strong>
                                    &middot; <span style="color: #006B3F; font-weight: 700;"><?php echo (int) $inq['group_size']; ?> <?php echo ak360_t('visitors_label'); // Translated visitors label ?> (<?php echo guideActEsc($inq['group_type']); ?>)</span><br>
                                    <small style="color: var(--ink-soft);">
                                        <?php echo guideActEsc($inq['site_name']); ?>
                                        &middot; <?php echo ak360_t('preferred_date_label'); // Translated Preferred Date label ?>: <strong><?php echo date('D j M Y', strtotime($inq['preferred_date'])); ?></strong>
                                        &middot; <?php echo guideActEsc($inq['sender_email']); ?>
                                        <?php if (!empty($inq['sender_phone'])): ?> &middot; <?php echo guideActEsc($inq['sender_phone']); ?><?php endif; ?>
                                    </small>
                                </div>
                                <span class="guide-pill <?php echo $inq['status'] === 'approved' ? 'confirmed' : ($inq['status'] === 'declined' ? 'cancelled' : 'pending'); ?>">
                                    <?php echo guideActEsc(strtoupper($inq['status'])); ?>
                                    <?php if (!empty($inq['booking_id'])): // Show generated booking ref when approved ?>
                                        &middot; AK360-<?php echo str_pad((string) $inq['booking_id'], 6, '0', STR_PAD_LEFT); // Linked booking reference ?>
                                    <?php endif; ?>
                                </span>
                            </div>
                            <p style="margin: 0 0 12px; color: var(--ink); font-size: 14px; line-height: 1.6;">
                                <?php echo nl2br(guideActEsc($inq['message'])); // Escaped group message ?>
                            </p>
                            <form method="POST" action="activities.php" style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center;">
                                <input type="hidden" name="csrf_token" value="<?php echo guideActEsc($csrfToken); ?>">
                                <input type="hidden" name="action" value="update_inquiry">
                                <input type="hidden" name="inquiry_id" value="<?php echo (int) $inq['id']; ?>">
                                <input type="text" name="guide_reply" value="<?php echo guideActEsc($inq['guide_reply'] ?? ''); ?>" placeholder="<?php echo ak360_t('guide_reply_placeholder'); // Translated reply placeholder ?>" style="flex: 1 1 260px; padding: 9px 12px; border: 1px solid var(--hairline-strong); border-radius: 4px;">
                                <button type="submit" name="inquiry_status" value="approved" class="btn btn-primary" style="margin:0; padding: 9px 14px; font-size: 10px;"><?php echo ak360_t('approve_group_btn'); // Translated Approve Group button ?></button>
                                <button type="submit" name="inquiry_status" value="replied" class="btn btn-secondary" style="margin:0; padding: 9px 14px; font-size: 10px;"><?php echo ak360_t('save_reply_btn'); // Translated Save Reply button ?></button>
                            </form>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- Booked Tourists Roster table. -->
        <section class="guide-panel">
            <h2><?php echo ak360_t('booked_tourists_heading'); // Roster heading ?> (<?php echo count($guideBookings); ?>)</h2>

            <?php if (empty($guideBookings)): // Show empty state when no reservations exist yet ?>
                <div class="calm-empty-state">
                    <p><?php echo ak360_t('no_guide_bookings'); // Translated empty roster notice ?></p>
                </div>
            <?php else: // Render booked tourist groups table ?>
                <div class="calm-table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th><?php echo ak360_t('col_booking_ref'); // Ref column ?></th>
                                <th><?php echo ak360_t('col_tourist'); // Tourist column ?></th>
                                <th><?php echo ak360_t('col_destination_tour'); // Session column ?></th>
                                <th><?php echo ak360_t('label_people'); // People column ?></th>
                                <th><?php echo ak360_t('col_status'); // Status column ?></th>
                                <th><?php echo ak360_t('col_actions'); // Actions column ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($guideBookings as $bkRow): // Render each tourist reservation ?>
                                <tr>
                                    <td><strong>AK360-<?php echo str_pad((string) $bkRow['id'], 5, '0', STR_PAD_LEFT); // Booking ref ?></strong></td>
                                    <td>
                                        <strong><?php echo guideActEsc($bkRow['tourist_name']); // Tourist name ?></strong><br>
                                        <small><?php echo guideActEsc($bkRow['tourist_email']); // Tourist email ?></small>
                                    </td>
                                    <td>
                                        <strong><?php echo guideActEsc($bkRow['site_name']); // Destination name ?></strong><br>
                                        <small>
                                            <?php echo date('D j M Y', strtotime($bkRow['tour_date'])); ?>
                                            &middot; <?php echo date('g:i A', strtotime($bkRow['start_time'])); ?>
                                            &middot; <?php echo ak360_t_value('lang', $bkRow['language_name']); ?>
                                        </small>
                                    </td>
                                    <td><?php echo (int) $bkRow['num_people']; // Party size ?></td>
                                    <td>
                                        <span class="guide-pill <?php echo guideActEsc($bkRow['status']); ?>">
                                            <?php echo ak360_t('status_' . $bkRow['status']); // Translated status ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($bkRow['status'] === 'confirmed'): // Allow guide to mark confirmed tours completed ?>
                                            <form method="POST" action="activities.php" style="margin:0;">
                                                <input type="hidden" name="csrf_token" value="<?php echo guideActEsc($csrfToken); ?>">
                                                <input type="hidden" name="action" value="complete_booking">
                                                <input type="hidden" name="booking_id" value="<?php echo (int) $bkRow['id']; ?>">
                                                <button type="submit" class="btn btn-primary" style="margin:0;padding:8px 14px;font-size:10px;">
                                                    <?php echo ak360_t('mark_completed_btn'); // Mark Completed button ?>
                                                </button>
                                            </form>
                                        <?php else: // No action needed for pending/completed/cancelled rows ?>
                                            &mdash;
                                        <?php endif; ?>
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
// Load the shared website footer.
require_once __DIR__ . '/../includes/footer.php'; // Render shared footer
?>

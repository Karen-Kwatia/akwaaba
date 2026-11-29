<?php
// =====================================================
// booking/slot_helpers.php - LIVE TOUR SLOT CAPACITY HELPERS
//
// Keeps tour_slots.booked_count permanently synchronized with
// the real active rows in the bookings table, and prevents
// stale browser caching of live availability pages/APIs.
// =====================================================

/**
 * Send HTTP headers instructing browsers and proxies never to cache
 * live tour availability pages or JSON responses.
 */
function sendNoCacheHeaders(): void // Disable browser/proxy caching for real-time slot data
{
    if (!headers_sent()) { // Only emit HTTP headers if output has not started yet
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0'); // Prevent storing or reusing stale responses
        header('Pragma: no-cache'); // Legacy HTTP/1.0 no-cache directive
        header('Expires: 0'); // Mark response as immediately expired
    }
}

/**
 * Recalculate and persist tour_slots.booked_count directly from
 * active reservations in the bookings table (pending, confirmed, completed).
 * Call inside an active transaction after inserting, moving, or cancelling a booking.
 */
function syncSlotBookedCount(PDO $pdo, int $slotId): int // Recompute booked_count from live bookings rows
{
    // Sum all seats held by non-cancelled reservations for this tour slot.
    $sumStmt = $pdo->prepare( // Prepare live seat summation query against bookings table
        "SELECT COALESCE(SUM(num_people), 0)
         FROM bookings
         WHERE slot_id = ?
           AND status IN ('pending', 'confirmed', 'completed')"
    );
    $sumStmt->execute([$slotId]); // Bind target slot ID safely
    $liveBooked = (int) $sumStmt->fetchColumn(); // Read exact integer count of booked seats

    // Write the authoritative seat count back to tour_slots.booked_count.
    $updateStmt = $pdo->prepare( // Prepare update to synchronize tour_slots.booked_count
        "UPDATE tour_slots
         SET booked_count = ?
         WHERE id = ?"
    );
    $updateStmt->execute([$liveBooked, $slotId]); // Persist synchronized booked count

    return $liveBooked; // Return the freshly computed seat count to the caller
}

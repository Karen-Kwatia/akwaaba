// =====================================================
// assets/js/booking.js - DATE AND TIME PICKER
// Owner: Yayra (booking system)
//
// Used on booking/book.php. When the tourist picks a
// language, this script asks get_slots.php for the
// available tour slots, then shows:
//   1. a button for each available date
//   2. a button for each time on the chosen date
// When a time is picked, the "Continue" button turns on.
// =====================================================

// Wait until the whole page has loaded before running,
// so all the elements we need already exist.
document.addEventListener('DOMContentLoaded', function () {

    // -------------------------------------------------
    // 1. FIND THE PARTS OF THE PAGE WE WILL CHANGE
    // -------------------------------------------------

    // The language dropdown.
    const languageSelect = document.getElementById('language');

    // The date step (hidden at first) and where its buttons go.
    const dateStep = document.getElementById('date-step');
    const dateOptions = document.getElementById('date-options');

    // The time step (hidden at first) and where its buttons go.
    const timeStep = document.getElementById('time-step');
    const timeOptions = document.getElementById('time-options');

    // The message area, the hidden slot box and the Continue button.
    const message = document.getElementById('slot-message');
    const slotIdInput = document.getElementById('slot-id');
    const continueButton = document.getElementById('continue-button');

    // If the language dropdown isn't on the page (for example,
    // the site has no tours), there is nothing to do, so stop.
    if (!languageSelect) {
        return;
    }

    // The site id, stored on the dropdown by book.php
    // (data-site-id="1"). We send it to get_slots.php.
    const siteId = languageSelect.dataset.siteId;

    // Read translated UI strings provided by book.php via data-* attributes.
    const msgLoading = languageSelect.dataset.msgLoading || 'Loading available dates...'; // Translated loading text
    const msgError = languageSelect.dataset.msgError || 'Sorry, we could not load the tour dates. Please try again.'; // Translated error text
    const msgEmpty = languageSelect.dataset.msgEmpty || 'No tours are available in this language right now.'; // Translated empty-slots text
    const labelOf = languageSelect.dataset.labelOf || 'of'; // Translated "of" preposition
    const labelLeft = languageSelect.dataset.labelLeft || 'left'; // Translated "left" capacity label
    const labelGuide = languageSelect.dataset.labelGuide || 'Guide'; // Translated "Guide" label

    // This will hold the slots we get back, grouped by date:
    // { "2026-12-05": [slot, slot], "2026-12-06": [slot] }
    let slotsByDate = {};

    // -------------------------------------------------
    // 2. SMALL HELPER FUNCTIONS
    // -------------------------------------------------

    // Clear the chosen slot and turn the Continue button off.
    // We call this whenever an earlier choice changes.
    function resetChosenSlot() {
        slotIdInput.value = '';
        continueButton.disabled = true;
    }

    // Show a message to the tourist (or clear it with '').
    function showMessage(text) {
        message.textContent = text;
    }

    // Mark one button as selected and un-mark the others
    // in the same group, so only one looks chosen.
    function selectButton(container, chosenButton) {

        // Go through every button in this group...
        container.querySelectorAll('button').forEach(function (button) {

            // ...and remove the "selected" look from each one.
            button.classList.remove('selected');

            // Tell screen readers it is not pressed.
            button.setAttribute('aria-pressed', 'false');
        });

        // Then add the "selected" look to the clicked button.
        chosenButton.classList.add('selected');
        chosenButton.setAttribute('aria-pressed', 'true');
    }

    // -------------------------------------------------
    // 3. LOAD FRESH SLOTS FOR THE CHOSEN LANGUAGE
    // -------------------------------------------------

    // Track the latest AJAX request so overlapping fetches can never duplicate date buttons.
    let activeRequestSeq = 0; // Monotonic counter identifying the newest slot lookup

    // Fetch real-time slot availability from MySQL with caching disabled.
    function loadSlotsForSelectedLanguage() { // Query get_slots.php for the currently selected language

        // Increment request sequence to discard any older in-flight response.
        const mySeq = ++activeRequestSeq; // Stamp this fetch with a unique sequence number

        // A new language means earlier date/time choices no longer apply.
        resetChosenSlot(); // Clear hidden slot_id and disable Continue
        dateOptions.innerHTML = ''; // Clear previous date buttons
        timeOptions.innerHTML = ''; // Clear previous time buttons
        dateStep.hidden = true; // Hide date picker until fresh data returns
        timeStep.hidden = true; // Hide time picker until a date is chosen

        // The chosen language's id (empty if they picked the placeholder).
        const languageId = languageSelect.value; // Read selected language_id

        // If they went back to "Choose a language", stop here.
        if (!languageId) { // Stop when no language is selected
            showMessage(''); // Clear status message
            return; // Exit early
        }

        // Let the tourist know we are fetching the slots.
        showMessage(msgLoading); // Show translated loading status

        // Build the address of get_slots.php with a cache-busting timestamp.
        const url = 'get_slots.php?site_id=' + encodeURIComponent(siteId) // Target destination ID
                  + '&language_id=' + encodeURIComponent(languageId) // Selected tour language ID
                  + '&_ts=' + Date.now(); // Unique timestamp to bypass any browser cache

        // fetch() asks the server for fresh live database data without caching.
        fetch(url, { cache: 'no-store' }) // Never serve stale cached slot counts

            // When the reply arrives, read it as JSON.
            .then(function (response) {

                // If the server reported a problem, jump to .catch below.
                if (!response.ok) {
                    throw new Error('Server error');
                }
                return response.json();
            })

            // Now we have the data: render dates only if this is still the latest request.
            .then(function (data) {
                if (mySeq !== activeRequestSeq) return; // Ignore stale overlapping fetch response
                showDates(data.slots); // Render deduplicated date buttons
            })

            // If anything went wrong (no internet, server error...).
            .catch(function () {
                if (mySeq !== activeRequestSeq) return; // Ignore errors from superseded requests
                showMessage(msgError); // Show translated network error status
            });
    }

    // Reload live slot availability whenever the tourist chooses a language.
    languageSelect.addEventListener('change', loadSlotsForSelectedLanguage); // Bind dropdown change event

    // Wire interactive language pill buttons on book.php to sync with the select and load slots immediately.
    const langPills = Array.from(document.querySelectorAll('.bk-lang-pill')); // Collect interactive language pills
    langPills.forEach(function (pill) { // Bind click handler to each language pill
        pill.addEventListener('click', function () { // Select language and fetch live dates/times
            const chosenId = pill.dataset.langId || ''; // Read clicked language ID
            langPills.forEach(function (other) { // Update active highlight across pills
                other.classList.toggle('is-selected', other === pill); // Highlight active pill
            });
            languageSelect.value = chosenId; // Sync hidden select value
            loadSlotsForSelectedLanguage(); // Immediately load fresh MySQL dates & times
        });
    });

    // On initial load, either load the preselected language or auto-select the first language pill once.
    if (languageSelect.value) { // Language was preselected via ?language_id=
        loadSlotsForSelectedLanguage(); // Fetch slots once for preselected language
    } else if (langPills.length > 0) { // No preselection: open first available language immediately
        langPills[0].click(); // Select first language pill and load its dates once
    }

    // Only refresh on Back/Forward cache restore (event.persisted) so initial page load never fires twice!
    window.addEventListener('pageshow', function (event) { // Trigger refresh only on bfcache restore
        if (event.persisted && languageSelect.value) { // Prevent duplicate fetch on initial page load
            loadSlotsForSelectedLanguage(); // Re-fetch live spaces after browser Back navigation
        }
    });

    // -------------------------------------------------
    // 4. SHOW ONE BUTTON PER AVAILABLE DATE
    // -------------------------------------------------

    function showDates(slots) {

        // Always clear date and time containers right before rendering so dates can never duplicate.
        dateOptions.innerHTML = ''; // Reset date buttons cleanly
        timeOptions.innerHTML = ''; // Reset time buttons cleanly
        timeStep.hidden = true; // Hide time step until a date is selected

        // Start with an empty grouping each time.
        slotsByDate = {};

        // Put each slot into its date's group.
        slots.forEach(function (slot) {

            // If this date has no group yet, create an empty list for it.
            if (!slotsByDate[slot.date]) {
                slotsByDate[slot.date] = [];
            }

            // Add the slot to its date's list.
            slotsByDate[slot.date].push(slot);
        });

        // Get the list of dates (already in order from the server).
        const dates = Object.keys(slotsByDate);

        // If there are no dates, tell the tourist and stop.
        if (dates.length === 0) {
            showMessage(msgEmpty); // Show translated empty-slots notice
            return;
        }

        // Clear the loading message.
        showMessage('');

        // Create one button for each date.
        dates.forEach(function (date) {

            // Make a new <button> element.
            const button = document.createElement('button');

            // type="button" stops it from submitting the form when clicked.
            button.type = 'button';
            button.className = 'option-button';

            // Show the friendly date, e.g. "Sat 5 Dec 2026".
            // textContent (not innerHTML) keeps the text safe.
            button.textContent = slotsByDate[date][0].date_label;

            // When this date is clicked, show its times.
            button.addEventListener('click', function () {
                selectButton(dateOptions, button);
                showTimes(date);
            });

            // Add the button to the page.
            dateOptions.appendChild(button);
        });

        // Reveal the date step now that it has buttons.
        dateStep.hidden = false;

        // Automatically open the first available date's time slots so available times are immediately visible!
        const firstDateBtn = dateOptions.querySelector('button'); // Find first available date button
        if (firstDateBtn) { // Expand first date's times automatically
            firstDateBtn.click(); // Select first date and render its live time slots
        }
    }

    // -------------------------------------------------
    // 5. SHOW ONE BUTTON PER TIME ON THE CHOSEN DATE
    // -------------------------------------------------

    function showTimes(date) {

        // A new date means any earlier time choice no longer applies.
        resetChosenSlot();
        timeOptions.innerHTML = '';

        // Create one button for each slot on this date.
        slotsByDate[date].forEach(function (slot) {

            // Make a new <button> element.
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'option-button time-button';

            // First line: the time, e.g. "9:00 AM".
            const time = document.createElement('strong');
            time.textContent = slot.time_label;

            // Second line: spaces left and guide in the user's active language.
            const details = document.createElement('span');
            details.textContent = slot.spaces_left + ' ' + labelOf + ' ' + slot.capacity // Format remaining spaces
                                + ' ' + labelLeft + ' · ' + labelGuide + ': ' + slot.guide_name; // Append translated guide label and name

            // Put both lines inside the button.
            button.appendChild(time);
            button.appendChild(details);

            // When this time is clicked:
            button.addEventListener('click', function () {

                // Show it as the chosen time.
                selectButton(timeOptions, button);

                // Save the slot's id in the hidden form field,
                // so it is sent to the next step.
                slotIdInput.value = slot.id;

                // Turn on the Continue button.
                continueButton.disabled = false;
            });

            // Add the button to the page.
            timeOptions.appendChild(button);
        });

        // Reveal the time step now that it has buttons.
        timeStep.hidden = false;

        // Auto-select the first available time slot so Continue activates immediately when a language/date is picked!
        const firstTimeBtn = timeOptions.querySelector('button'); // Find first open time button
        if (firstTimeBtn) { // Pre-select first open slot while letting user switch freely
            firstTimeBtn.click(); // Sets slot_id and enables the Continue button right away
        }
    }
});

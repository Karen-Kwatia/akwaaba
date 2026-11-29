<?php
/*
 * =====================================================
 * AKWAABA 360
 * EXPERIENCE VIDEO UPLOAD
 * =====================================================
 *
 * PURPOSE
 * Allows authenticated tourists to:
 * 1. Select an active tourist destination.
 * 2. Upload an existing video from their device.
 * 3. Add a caption to their experience.
 * 4. Submit the experience for administrator approval.
 *
 * The dedicated capture.php page handles camera recording.
 *
 * SECURITY
 * 1. Only authenticated tourists may access this page.
 * 2. CSRF protection prevents unauthorized submissions.
 * 3. Only active destinations may be selected.
 * 4. Actual MIME types are checked on the server.
 * 5. Random filenames prevent file overwriting.
 * 6. New posts are saved with pending approval status.
 */

// Load authentication, session information and the PDO connection.
require_once __DIR__ . '/../includes/auth.php';

// Only logged-in tourists may share experiences.
requireRole(['tourist'], '/akwaaba/auth/login.php');

// =====================================================
// HELPER FUNCTION
// =====================================================

// Safely escape values before displaying them in HTML.
function uploadEscape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// =====================================================
// INITIAL PAGE VARIABLES
// =====================================================

$message = '';
$success = false;
$caption = '';
$selectedSiteId = 0;

// Read the destination ID supplied through the URL.
if (
    isset($_GET['site_id']) &&
    ctype_digit((string) $_GET['site_id'])
) {
    $selectedSiteId = (int) $_GET['site_id'];
}

// =====================================================
// CSRF PROTECTION
// =====================================================

// Generate a security token if one does not already exist.
if (empty($_SESSION['experience_upload_csrf'])) {
    $_SESSION['experience_upload_csrf'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['experience_upload_csrf'];

// =====================================================
// RETRIEVE ACTIVE DESTINATIONS
// =====================================================

// Only active tourist destinations should appear in the dropdown.
$siteQuery = $pdo->prepare(
    "SELECT id, name
     FROM sites
     WHERE status = 'active'
     ORDER BY name ASC"
);

$siteQuery->execute();

$sites = $siteQuery->fetchAll(PDO::FETCH_ASSOC);

// =====================================================
// HANDLE VIDEO SUBMISSION
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Retrieve the submitted destination and caption.
    $selectedSiteId = (int) ($_POST['site_id'] ?? 0);
    $caption = mb_substr(trim($_POST['caption'] ?? ''), 0, 300);

    // Retrieve the submitted security token.
    $submittedToken = $_POST['csrf_token'] ?? '';

    // Accept either a camera-recorded video (from capture.php)
    // or an uploaded existing video (from upload.php or capture.php gallery).
    $cameraFile = $_FILES['camera_video'] ?? null; // Read video recorded via in-browser camera if submitted
    $uploadedFile = $_FILES['uploaded_video'] ?? null; // Read video chosen from device storage if submitted

    if ($cameraFile && isset($cameraFile['error']) && $cameraFile['error'] !== UPLOAD_ERR_NO_FILE) { // Prefer camera_video when a recording was uploaded
        $file = $cameraFile; // Use the camera-recorded video file for validation and saving
    } else { // Otherwise fall back to the standard file upload field
        $file = $uploadedFile; // Use the device-uploaded video file
    }

    // Verify the CSRF token before processing the upload.
    if (
        !is_string($submittedToken) ||
        !hash_equals($csrfToken, $submittedToken)
    ) {

        $message = 'Your form session has expired. Please refresh the page and try again.';

    } else {

        // Confirm that the selected destination is active.
        $siteCheck = $pdo->prepare(
            "SELECT id
             FROM sites
             WHERE id = ?
             AND status = 'active'
             LIMIT 1"
        );

        $siteCheck->execute([$selectedSiteId]);

        $validSite = $siteCheck->fetch(PDO::FETCH_ASSOC);

        if (!$validSite) {

            $message = 'Please choose a valid active destination.';

        } elseif (
            !$file ||
            !isset($file['error']) ||
            $file['error'] === UPLOAD_ERR_NO_FILE
        ) {

            $message = 'Please choose a video from your device.';

        } elseif ($file['error'] !== UPLOAD_ERR_OK) {

            // Handle unsuccessful file uploads.
            $message = 'Video upload failed. Please try again.';

        } elseif (
            !isset($file['size']) ||
            $file['size'] <= 0 ||
            $file['size'] > 50 * 1024 * 1024
        ) {

            // Enforce the 50 MB upload limit.
            $message = 'Video must be larger than 0 bytes and no more than 50 MB.';

        } elseif (
            empty($file['tmp_name']) ||
            !is_uploaded_file($file['tmp_name'])
        ) {

            // Confirm that PHP received a genuine uploaded file.
            $message = 'Invalid video file. Please try again.';

        } else {

            // =================================================
            // VIDEO TYPE VALIDATION
            // =================================================

            // Map accepted MIME types to safe file extensions.
            // Chromium MediaRecorder WebM blobs are sometimes detected as video/x-matroska by finfo.
            $allowedTypes = [ // Whitelist of permitted video MIME types and their safe file extensions
                'video/mp4' => 'mp4', // Standard MP4 video files
                'video/webm' => 'webm', // Standard WebM video recordings
                'video/x-matroska' => 'webm', // Chromium MediaRecorder WebM files detected as Matroska container
                'video/quicktime' => 'mov' // Apple QuickTime MOV video files
            ];

            // Inspect the actual contents of the uploaded file.
            $finfo = finfo_open(FILEINFO_MIME_TYPE);

            if ($finfo === false) {

                $message = 'Could not verify the video file. Please try again.';

            } else {

                $mimeType = finfo_file($finfo, $file['tmp_name']);

                finfo_close($finfo);

                if (!isset($allowedTypes[$mimeType])) {

                    $message = 'Only MP4, WebM and MOV videos are allowed.';

                } else {

                    // =================================================
                    // VIDEO STORAGE
                    // =================================================

                    // Define the folder where uploaded videos are stored.
                    $uploadDirectory = __DIR__ . '/../uploads/videos/';

                    // Create the folder if it does not exist.
                    if (
                        !is_dir($uploadDirectory) &&
                        !mkdir($uploadDirectory, 0755, true)
                    ) {

                        $message = 'Could not create the video upload folder.';

                    } else {

                        // Generate a random filename to prevent overwriting.
                        $fileName = bin2hex(random_bytes(16))
                            . '.'
                            . $allowedTypes[$mimeType];

                        $destinationPath = $uploadDirectory . $fileName;

                        // Move the uploaded video into permanent storage.
                        if (
                            move_uploaded_file(
                                $file['tmp_name'],
                                $destinationPath
                            )
                        ) {

                            // Store the relative path in the database.
                            $mediaPath = 'uploads/videos/' . $fileName;

                            // =================================================
                            // SAVE EXPERIENCE POST
                            // =================================================

                            try {

                                // Get the ID of the currently logged-in tourist.
                                $userId = (int) $_SESSION['user_id'];

                                // Save the experience for administrator review.
                                $insertPost = $pdo->prepare(
                                    "INSERT INTO posts
                                        (user_id, site_id, post_type, media_url, caption, status)
                                     VALUES
                                        (?, ?, 'video', ?, ?, 'pending')"
                                );

                                $insertPost->execute([
                                    $userId,
                                    $selectedSiteId,
                                    $mediaPath,
                                    $caption
                                ]);

                                // Report successful submission.
                                $success = true;

                                $message = 'Thank you! Your video has been submitted. It will appear in the Experience Feed once approved.';

                                // Clear the caption after successful submission.
                                $caption = '';

                                // Generate a fresh security token.
                                $_SESSION['experience_upload_csrf'] = bin2hex(random_bytes(32));

                                $csrfToken = $_SESSION['experience_upload_csrf'];

                            } catch (PDOException $exception) {

                                // Remove the stored video if the database insert fails.
                                if (file_exists($destinationPath)) {
                                    unlink($destinationPath);
                                }

                                // Record the technical error for debugging.
                                error_log(
                                    'Experience upload database error: ' .
                                    $exception->getMessage()
                                );

                                $message = 'Could not save your experience. Please try again.';
                            }

                        } else {

                            $message = 'Could not save the video. Please try again.';
                        }
                    }
                }
            }
        }
    }
}

// =====================================================
// SHARED WEBSITE HEADER
// =====================================================

require_once __DIR__ . '/../includes/header.php';
?>

<section class="upload-page">

    <div class="upload-card">

        <!-- Page heading and shortcut to the dedicated capture page. -->
        <div class="upload-heading">

            <div class="upload-heading-text">

                <h1><?php echo ak360_t('share_your_experience'); ?></h1>

                <p>
                    <?php echo ak360_t('upload_desc'); ?>
                </p>

            </div>

            <!-- This circular plus button opens capture.php. -->
            <a
                href="capture.php<?= $selectedSiteId > 0 ? '?site_id=' . $selectedSiteId : '' ?>"
                class="capture-plus-button"
                aria-label="Open video capture page"
                title="Record a new video"
            >
                +
            </a>

        </div>

        <!-- Display submission feedback. -->
        <?php if ($message !== ''): ?>

            <p class="msg <?= $success ? 'ok' : 'err' ?>">
                <?= uploadEscape($message) ?>
            </p>

        <?php endif; ?>

        <form
            method="POST"
            enctype="multipart/form-data"
            id="uploadForm"
        >

            <!-- CSRF security token. -->
            <input
                type="hidden"
                name="csrf_token"
                value="<?= uploadEscape($csrfToken) ?>"
            >

            <!-- Destination selection. -->
            <label for="site_id"><?php echo ak360_t('site_you_visited'); ?></label>

            <select name="site_id" id="site_id" required>

                <option value=""><?php echo ak360_t('choose_a_site'); ?></option>

                <?php foreach ($sites as $site): ?>

                    <option
                        value="<?= (int) $site['id'] ?>"
                        <?= $selectedSiteId === (int) $site['id'] ? 'selected' : '' ?>
                    >
                        <?= uploadEscape($site['name']) ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <!-- Existing video upload. -->
            <div class="recording-section">

                <h3><?php echo ak360_t('choose_existing_video'); ?></h3>

                <p>
                    <?php echo ak360_t('choose_existing_video_desc'); ?>
                </p>

                <label
                    for="uploaded_video"
                    class="camera-button upload-choice-button"
                >
                    <?php echo ak360_t('choose_video_btn'); ?>
                </label>

                <input
                    type="file"
                    name="uploaded_video"
                    id="uploaded_video"
                    accept="video/mp4,video/webm,video/quicktime"
                    class="hidden-file-input"
                >

            </div>

            <!-- Display the selected video's filename. -->
            <p id="selectedVideoName" class="selected-video-name">
                <?php echo ak360_t('no_video_selected'); ?>
            </p>

            <!-- Translated upload constraints notice. -->
            <small>
                <?php echo ak360_t('upload_max_duration'); // Output translated 60s duration limit ?>
                <?php echo ak360_t('upload_max_size'); // Output translated 50MB size limit ?>
                <?php echo ak360_t('upload_supported_formats'); // Output translated supported formats list ?>
            </small>

            <!-- Optional experience caption. -->
            <label for="caption"><?php echo ak360_t('caption_label'); ?></label>

            <textarea
                name="caption"
                id="caption"
                maxlength="300"
                rows="4"
                placeholder="<?php echo ak360_t('caption_placeholder'); ?>"
            ><?= uploadEscape($caption) ?></textarea>

            <!-- Submit the video for administrator approval. -->
            <button
                type="submit"
                id="submitExperience"
            >
                <?php echo ak360_t('share_experience_submit'); ?>
            </button>

        </form>

        <!-- Return to the relevant Experience Feed page. -->
        <?php if ($selectedSiteId > 0): ?>

            <a
                class="back"
                href="/akwaaba/feed/feed.php?site_id=<?= $selectedSiteId ?>"
            >
                &larr; <?php echo ak360_t('back_to_dest_experiences'); ?>
            </a>

        <?php else: ?>

            <a class="back" href="/akwaaba/feed/feed.php">
                &larr; <?php echo ak360_t('back_to_feed'); ?>
            </a>

        <?php endif; ?>

    </div>

</section>

<style>

/* =====================================================
   SHARE EXPERIENCE PAGE HEADING
   ===================================================== */

.upload-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 22px;
    margin-bottom: 25px;
}

.upload-heading-text {
    flex: 1;
    min-width: 0;
}

.upload-heading-text h1 {
    margin-top: 0;
}

/* =====================================================
   CIRCULAR PLUS BUTTON
   ===================================================== */

.capture-plus-button {
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;

    width: 68px;
    height: 68px;

    border-radius: 50%;
    background: var(--night, #12100c);
    color: var(--gold, #d9a227);
    border: 1px solid rgba(217, 162, 39, 0.45);

    font-family: var(--f-body, sans-serif);
    font-size: 38px;
    font-weight: 300;
    line-height: 1;

    text-decoration: none;

    box-shadow: 0 8px 22px rgba(18, 16, 12, 0.18);

    transition:
        background 0.25s ease,
        color 0.25s ease,
        transform 0.25s ease,
        box-shadow 0.25s ease;
}

.capture-plus-button:hover {
    transform: translateY(-3px);
    background: var(--gold, #d9a227);
    color: var(--night, #12100c);
    box-shadow: 0 12px 26px rgba(217, 162, 39, 0.28);
}

.capture-plus-button:focus-visible {
    outline: 3px solid var(--gold, #d9a227);
    outline-offset: 4px;
}

/* =====================================================
   VIDEO UPLOAD SECTION
   ===================================================== */

.recording-section {
    margin-top: 22px;
    padding: 22px;
    border: 1px dashed rgba(27, 24, 19, 0.22);
    border-radius: 8px;
    background: var(--paper, #f4ede1);
}

.recording-section h3 {
    margin: 0 0 8px;
    color: var(--ink, #1b1813);
    font-family: var(--f-display, Georgia, serif);
    font-size: 23px;
    font-weight: 500;
}

.recording-section p {
    color: var(--ink-soft, #5b5348);
    line-height: 1.6;
    font-size: 14px;
}

/* Upload selection button. */
.camera-button {
    display: inline-block;
    margin: 8px 5px 4px 0;
    padding: 12px 20px;

    border: 1px solid var(--gold, #d9a227);
    border-radius: 4px;

    background: var(--gold, #d9a227);
    color: var(--night, #12100c);

    font-size: 11px;
    font-weight: 600;
    letter-spacing: 0.18em;
    text-transform: uppercase;

    cursor: pointer;
    transition: background 0.2s ease, transform 0.2s ease;
}

.camera-button:hover {
    background: var(--gold-light, #edbd55);
    transform: translateY(-1px);
}

.upload-choice-button {
    background: var(--gold, #d9a227);
    color: var(--night, #12100c);
}

.upload-choice-button:hover {
    background: var(--gold-light, #edbd55);
    color: var(--night, #12100c);
}

/* Hide the native file input while keeping it functional. */
.hidden-file-input {
    display: none;
}

/* Selected video information. */
.selected-video-name {
    margin: 18px 0 8px;
    color: #1f4a35;
    font-size: 14px;
    font-weight: 600;
    overflow-wrap: anywhere;
}

/* =====================================================
   RESPONSIVE DESIGN
   ===================================================== */

@media (max-width: 520px) {

    .upload-heading {
        align-items: flex-start;
        gap: 12px;
    }

    .capture-plus-button {
        width: 62px;
        height: 62px;
        font-size: 40px;
    }
}

</style>

<script>
// =====================================================
// AKWAABA 360 VIDEO UPLOAD
// =====================================================

// Get the elements needed for video selection and submission.
const existingInput = document.getElementById('uploaded_video');
const selectedVideoName = document.getElementById('selectedVideoName');
const uploadForm = document.getElementById('uploadForm');
const submitButton = document.getElementById('submitExperience');

// Maximum permitted video size: 50 MB.
const maximumFileSize = 50 * 1024 * 1024;

// =====================================================
// DISPLAY SELECTED VIDEO
// =====================================================

// Display the name of the video selected by the tourist.
existingInput.addEventListener('change', function () {

    const file = existingInput.files[0];

    if (!file) {

        selectedVideoName.textContent = 'No video selected yet.';

        return;
    }

    selectedVideoName.textContent = 'Selected video: ' + file.name;
});

// =====================================================
// VALIDATE VIDEO DURATION
// =====================================================

// Check that the selected video does not exceed 60 seconds.
function validateVideoDuration(file) {

    return new Promise(function (resolve) {

        const temporaryVideo = document.createElement('video');
        const temporaryUrl = URL.createObjectURL(file);

        temporaryVideo.preload = 'metadata';

        temporaryVideo.onloadedmetadata = function () {

            const duration = temporaryVideo.duration;

            URL.revokeObjectURL(temporaryUrl);

            resolve(
                Number.isFinite(duration) &&
                duration > 0 &&
                duration <= 60
            );
        };

        temporaryVideo.onerror = function () {

            URL.revokeObjectURL(temporaryUrl);

            resolve(false);
        };

        temporaryVideo.src = temporaryUrl;
    });
}

// =====================================================
// FORM SUBMISSION
// =====================================================

// Validate the selected video before sending it to PHP.
uploadForm.addEventListener('submit', async function (event) {

    const file = existingInput.files[0];

    // Ensure that a video has been selected.
    if (!file) {

        event.preventDefault();

        alert('Please choose a video from your device.');

        return;
    }

    // Check that the file is within the permitted size.
    if (file.size <= 0 || file.size > maximumFileSize) {

        event.preventDefault();

        alert('Your video must be larger than 0 bytes and no more than 50 MB.');

        return;
    }

    // Prevent submission until duration validation finishes.
    event.preventDefault();

    submitButton.disabled = true;
    submitButton.textContent = 'Checking Video...';

    // Check the video's actual duration.
    const validDuration = await validateVideoDuration(file);

    if (!validDuration) {

        submitButton.disabled = false;
        submitButton.textContent = 'Share Experience';

        alert('Your video must be longer than 0 seconds and no longer than 60 seconds.');

        return;
    }

    // Submit the form to the PHP backend.
    submitButton.textContent = 'Submitting...';

    uploadForm.submit();
});

</script>

<?php
// Load the shared Akwaaba 360 footer.
require_once __DIR__ . '/../includes/footer.php';
?>

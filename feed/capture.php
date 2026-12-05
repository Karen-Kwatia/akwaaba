<?php
/*
 * =====================================================
 * AKWAABA 360
 * CAPTURE A MOMENT
 * =====================================================
 *
 * PURPOSE
 * Provides an immersive camera recording experience
 * using the shared Akwaaba 360 website layout.
 *
 * FEATURES
 * 1. Live camera preview.
 * 2. Record and stop controls.
 * 3. Front and rear camera switching.
 * 4. Recorded video playback and retaking.
 * 5. Existing video selection.
 * 6. Destination and caption selection.
 * 7. Submission to the existing upload.php backend.
 */

// Load authentication and database connection.
require_once __DIR__ . '/../includes/auth.php';

// Only authenticated tourists can capture experiences.
requireRole(['tourist'], '/akwaaba/auth/login.php');

// Retrieve active destinations.
$siteQuery = $pdo->prepare(
    "SELECT id, name
     FROM sites
     WHERE status = 'active'
     ORDER BY name ASC"
);

$siteQuery->execute();
$sites = $siteQuery->fetchAll(PDO::FETCH_ASSOC);

// Read an optional destination ID.
$selectedSiteId = 0;

if (isset($_GET['site_id']) && ctype_digit((string) $_GET['site_id'])) {
    $selectedSiteId = (int) $_GET['site_id'];
}

// Create or reuse the CSRF token expected by upload.php.
if (empty($_SESSION['experience_upload_csrf'])) {
    $_SESSION['experience_upload_csrf'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['experience_upload_csrf'];

// Read optional Cloudinary direct-upload credentials so large phone videos bypass Vercel's 4.5 MB limit.
$captureCloudName = trim((string) (getenv('CLOUDINARY_CLOUD_NAME') ?: '')); // Cloudinary cloud name
$captureCloudPreset = trim((string) (getenv('CLOUDINARY_UPLOAD_PRESET') ?: '')); // Cloudinary unsigned preset
$captureIsVercel = (bool) getenv('VERCEL'); // True on Vercel serverless

// Safely escape output.
function captureEscape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Load the shared website header.
// This creates the HTML document, navigation and opening main element.
require_once __DIR__ . '/../includes/header.php';
?>

<style>
/* =====================================================
   CAPTURE PAGE
   Creates a full-width dark capture experience.
   The shared navigation and footer remain unchanged.
   ===================================================== */

.capture-page {
    width: 100%;
    max-width: none;
    padding: 34px max(20px, calc((100vw - 1100px) / 2)) 56px;
    background: var(--night, #12100c);
    color: var(--paper, #f4ede1);
    min-height: 80vh;
    font-family: var(--f-body, 'Jost', sans-serif);
}

.capture-intro {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 26px;
}

.capture-intro h1 {
    margin: 0 0 7px;
    color: var(--white, #ffffff);
    font-family: var(--f-display, 'Cormorant Garamond', Georgia, serif);
    font-weight: 300;
    font-size: clamp(32px, 4vw, 46px);
    line-height: 1.08;
}

.capture-intro p {
    margin: 0;
    color: #cfc5b4;
    font-size: 14px;
    line-height: 1.6;
}

.capture-close {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    width: 44px;
    height: 44px;
    border: 1px solid rgba(244, 237, 225, 0.3);
    border-radius: 50%;
    background: transparent;
    color: var(--paper, #f4ede1);
    text-decoration: none;
    font-size: 24px;
    transition: all 0.2s ease;
}

.capture-close:hover {
    border-color: var(--gold, #d9a227);
    color: var(--gold, #d9a227);
}

/* =====================================================
   MAIN CAMERA AND DETAILS LAYOUT
   ===================================================== */

.capture-layout {
    width: 100%;
    display: grid;
    grid-template-columns: minmax(0, 1fr) 330px;
    gap: 30px;
    align-items: center;
}

/* =====================================================
   CAMERA FRAME
   ===================================================== */

.camera-stage {
    position: relative;
    width: 100%;
    max-width: 520px;
    aspect-ratio: 9 / 15;
    max-height: 78vh;
    margin: 0 auto;
    overflow: hidden;
    border: 1px solid #39413b;
    border-radius: 22px;
    background: #101411;
}

/* Both videos occupy the same camera frame. */
.camera-stage > video {
    position: absolute;
    inset: 0;
    z-index: 1;
    width: 100%;
    height: 100%;
    object-fit: cover;
    background: #151915;
}

.camera-stage > video[hidden] {
    display: none;
}

/* =====================================================
   INITIAL CAMERA SCREEN
   ===================================================== */

.camera-placeholder {
    position: absolute;
    inset: 0;
    z-index: 2;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    padding: 25px;
    text-align: center;
    background: radial-gradient(circle at center, #34453a, #151915 75%);
}

.camera-placeholder[hidden] {
    display: none;
}

.camera-icon {
    margin-bottom: 15px;
    font-size: 55px;
}

.camera-placeholder h2 {
    margin: 0 0 10px;
    color: #ffffff;
    font-size: 23px;
}

.camera-placeholder p {
    max-width: 270px;
    color: #c6d0c8;
    line-height: 1.6;
    font-size: 14px;
}

/* =====================================================
   CAMERA STATUS
   ===================================================== */

.camera-overlay {
    position: absolute;
    top: 16px;
    left: 16px;
    right: 16px;
    z-index: 4;
    display: flex;
    justify-content: space-between;
    align-items: center;
    pointer-events: none;
}

.camera-status {
    padding: 8px 12px;
    border-radius: 30px;
    background: rgba(0, 0, 0, 0.55);
    color: #ffffff;
    font-size: 12px;
    font-weight: 700;
}

.recording-indicator {
    display: none;
    align-items: center;
    gap: 7px;
}

.recording-indicator.active {
    display: flex;
}

.recording-dot {
    width: 9px;
    height: 9px;
    border-radius: 50%;
    background: #ff3939;
    animation: capturePulse 1s infinite;
}

@keyframes capturePulse {
    50% {
        opacity: 0.3;
    }
}

/* =====================================================
   RECORDING TIMER
   ===================================================== */

.recording-timer {
    position: absolute;
    top: 65px;
    left: 50%;
    z-index: 4;
    transform: translateX(-50%);
    padding: 7px 12px;
    border-radius: 20px;
    background: rgba(0, 0, 0, 0.65);
    color: #ffffff;
    font-size: 13px;
    font-weight: 700;
}

.recording-timer[hidden] {
    display: none;
}

/* =====================================================
   CAMERA CONTROLS
   ===================================================== */

.camera-controls {
    position: absolute;
    right: 0;
    bottom: 22px;
    left: 0;
    z-index: 5;
    display: flex;
    align-items: center;
    justify-content: space-evenly;
    padding: 0 15px;
}

.camera-controls[hidden] {
    display: none;
}

.control-button {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 6px;
    padding: 8px;
    border: 0;
    background: transparent;
    color: #ffffff;
    cursor: pointer;
    font-size: 12px;
}

.control-icon {
    width: 48px;
    height: 48px;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 1px solid rgba(255,255,255,0.7);
    border-radius: 50%;
    background: rgba(0,0,0,0.4);
    color: #ffffff;
    font-size: 20px;
}

.record-button {
    width: 76px;
    height: 76px;
    border: 5px solid rgba(255,255,255,0.85);
    border-radius: 50%;
    background: transparent;
    cursor: pointer;
}

.record-button:disabled {
    opacity: 0.4;
    cursor: not-allowed;
}

.record-button-inner {
    width: 54px;
    height: 54px;
    margin: auto;
    border-radius: 50%;
    background: #e63c3c;
    transition: all 0.2s ease;
}

.record-button.recording .record-button-inner {
    width: 25px;
    height: 25px;
    border-radius: 6px;
}

/* =====================================================
   RETAKE BUTTON
   ===================================================== */

.retake-button {
    position: absolute;
    bottom: 22px;
    left: 50%;
    z-index: 6;
    transform: translateX(-50%);
    padding: 12px 25px;
    border: 1px solid rgba(255,255,255,0.8);
    border-radius: 30px;
    background: rgba(0,0,0,0.75);
    color: #ffffff;
    font-weight: 700;
    cursor: pointer;
}

.retake-button:hover {
    background: #087F5B;
}

.retake-button[hidden] {
    display: none;
}

/* =====================================================
   EXPERIENCE DETAILS PANEL
   ===================================================== */

.capture-panel {
    padding: 28px;
    border: 1px solid rgba(217, 162, 39, 0.22);
    border-radius: 10px;
    background: var(--surface, #fbf8f2);
    color: var(--ink, #1b1813);
    box-shadow: 0 18px 40px rgba(0, 0, 0, 0.32);
}

.capture-panel h2 {
    margin: 0 0 10px;
    color: var(--ink, #1b1813);
    font-family: var(--f-display, 'Cormorant Garamond', Georgia, serif);
    font-size: 30px;
    font-weight: 500;
}

.capture-panel > p {
    margin: 0 0 24px;
    color: var(--ink-soft, #5b5348);
    font-size: 14px;
    line-height: 1.7;
}

.capture-field {
    margin-bottom: 20px;
}

.capture-field label {
    display: block;
    margin-bottom: 8px;
    color: var(--ink, #1b1813);
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 0.16em;
    text-transform: uppercase;
}

.capture-field select,
.capture-field textarea {
    width: 100%;
    padding: 13px;
    border: 1px solid rgba(27, 24, 19, 0.18);
    border-radius: 4px;
    outline: none;
    background: #ffffff;
    color: var(--ink, #1b1813);
    font-family: inherit;
}

.capture-field select:focus,
.capture-field textarea:focus {
    border-color: var(--gold, #d9a227);
    box-shadow: 0 0 0 3px rgba(217, 162, 39, 0.16);
}

.capture-field textarea {
    min-height: 105px;
    resize: vertical;
}

.post-button {
    width: 100%;
    padding: 15px;
    border: 1px solid var(--gold, #d9a227);
    border-radius: 4px;
    background: var(--gold, #d9a227);
    color: var(--night, #12100c);
    font-family: inherit;
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 0.2em;
    text-transform: uppercase;
    cursor: pointer;
    transition: background 0.2s ease, transform 0.2s ease;
}

.post-button:hover {
    background: var(--gold-light, #edbd55);
}

.post-button:disabled {
    opacity: 0.45;
    cursor: not-allowed;
}

.upload-gallery-button {
    width: 100%;
    margin-top: 12px;
    padding: 13px;
    border: 1px solid var(--night, #12100c);
    border-radius: 4px;
    background: transparent;
    color: var(--night, #12100c);
    font-family: inherit;
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 0.18em;
    text-transform: uppercase;
    cursor: pointer;
    transition: all 0.2s ease;
}

.upload-gallery-button:hover {
    background: var(--night, #12100c);
    color: var(--paper, #f4ede1);
}

.hidden-input {
    display: none;
}

.selected-file {
    margin-top: 10px;
    color: #68736c;
    font-size: 12px;
    overflow-wrap: anywhere;
}

.capture-hint {
    display: block;
    margin-top: 8px;
    color: #7b877e;
    font-size: 12px;
    line-height: 1.5;
}

/* =====================================================
   MOBILE LAYOUT
   ===================================================== */

@media (max-width: 760px) {

    .capture-page {
        padding: 20px 10px 30px;
    }

    .capture-intro {
        margin-bottom: 18px;
    }

    .capture-intro h1 {
        font-size: 24px;
    }

    .capture-layout {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .camera-stage {
        width: 100%;
        max-width: 420px;
        max-height: none;
        aspect-ratio: 9 / 14;
    }

    .capture-panel {
        width: 100%;
        max-width: 420px;
        padding: 20px;
    }
}

@media (max-width: 380px) {

    .camera-stage {
        aspect-ratio: 9 / 13;
    }

    .control-icon {
        width: 42px;
        height: 42px;
    }

    .record-button {
        width: 68px;
        height: 68px;
    }

    .record-button-inner {
        width: 48px;
        height: 48px;
    }

    .capture-panel {
        padding: 16px;
    }
}

/* Respect reduced-motion preferences. */
@media (prefers-reduced-motion: reduce) {
    .recording-dot,
    .record-button-inner,
    .post-button,
    .capture-close {
        animation: none;
        transition: none;
    }
}
</style>

<div class="capture-page">

    <!-- Page heading and close-camera link. -->
    <div class="capture-intro">

        <div>
            <h1><?php echo ak360_t('capture_title'); ?></h1>

            <p>
                <?php echo ak360_t('capture_desc'); ?>
            </p>
        </div>

        <a
            href="/akwaaba/feed/feed.php<?= $selectedSiteId > 0 ? '?site_id=' . $selectedSiteId : '' ?>"
            class="capture-close"
            aria-label="Close camera"
        >
            &times;
        </a>

    </div>

    <div class="capture-layout">

        <!-- =================================================
             CAMERA VIEWPORT
             ================================================= -->

        <section class="camera-stage">

            <!-- Live camera video. -->
            <video
                id="cameraPreview"
                autoplay
                muted
                playsinline
                hidden
            ></video>

            <!-- Recorded video playback. -->
            <video
                id="recordedPreview"
                controls
                playsinline
                preload="metadata"
                hidden
            ></video>

            <!-- Initial camera screen. -->
            <div class="camera-placeholder" id="cameraPlaceholder">

                <div class="camera-icon">📸</div>

                <!-- Translated initial camera screen title. -->
                <h2><?php echo ak360_t('capture_placeholder_title'); // Output translated camera heading ?></h2>

                <!-- Translated initial camera screen description. -->
                <p>
                    <?php echo ak360_t('capture_placeholder_desc'); // Output translated camera intro ?>
                </p>

                <button
                    type="button"
                    id="enableCamera"
                    class="post-button"
                >
                    <?php echo ak360_t('open_camera'); ?>
                </button>

            </div>

            <!-- Camera status. -->
            <div class="camera-overlay">

                <div class="camera-status">
                    AKWAABA 360
                </div>

                <div
                    class="camera-status recording-indicator"
                    id="recordingIndicator"
                >
                    <span class="recording-dot"></span>
                    REC
                </div>

            </div>

            <!-- Recording timer. -->
            <div
                class="recording-timer"
                id="recordingTimer"
                hidden
            >
                00:00
            </div>

            <!-- Gallery, Record and Flip controls. -->
            <div class="camera-controls" id="cameraControls">

                <button
                    type="button"
                    class="control-button"
                    id="galleryButton"
                >
                    <span class="control-icon">▧</span>
                    <?php echo ak360_t('capture_gallery_btn'); // Output translated Gallery label ?>
                </button>

                <button
                    type="button"
                    class="record-button"
                    id="recordButton"
                    aria-label="Start recording"
                    disabled
                >
                    <span class="record-button-inner"></span>
                </button>

                <button
                    type="button"
                    class="control-button"
                    id="switchCamera"
                    disabled
                >
                    <span class="control-icon">↻</span>
                    <?php echo ak360_t('capture_flip_btn'); // Output translated Flip label ?>
                </button>

            </div>

            <!-- Retake replaces the recording controls during preview. -->
            <button
                type="button"
                id="retakeButton"
                class="retake-button"
                hidden
            >
                ↻ <?php echo ak360_t('capture_retake_btn'); // Output translated Retake label ?>
            </button>

        </section>

        <!-- =================================================
             EXPERIENCE DETAILS
             ================================================= -->

        <section class="capture-panel">

            <h2><?php echo ak360_t('share_your_experience'); ?></h2>

            <!-- Translated capture details prompt. -->
            <p>
                <?php echo ak360_t('capture_panel_desc'); // Output translated panel prompt ?>
            </p>

            <form
                id="captureForm"
                action="/akwaaba/feed/upload.php"
                method="POST"
                enctype="multipart/form-data"
            >

                <!-- CSRF security token. -->
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= captureEscape($csrfToken) ?>"
                >

                <!-- Populated automatically when direct browser-to-Cloudinary upload is configured. -->
                <input
                    type="hidden"
                    name="cloud_video_url"
                    id="captureCloudVideoUrl"
                    value=""
                >

                <!-- Destination selection. -->
                <div class="capture-field">

                    <label for="site_id">
                        <?php echo ak360_t('capture_where_label'); // Output translated destination prompt ?>
                    </label>

                    <select name="site_id" id="site_id" required>

                        <option value=""><?php echo ak360_t('choose_destination_option'); // Output translated default option ?></option>

                        <?php foreach ($sites as $site): ?>

                            <option
                                value="<?= (int) $site['id'] ?>"
                                <?= $selectedSiteId === (int) $site['id'] ? 'selected' : '' ?>
                            >
                                <?= captureEscape($site['name']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- Caption. -->
                <div class="capture-field">

                    <!-- Translated caption field label. -->
                    <label for="caption"><?php echo ak360_t('add_caption_label'); // Output translated Add a caption label ?></label>

                    <textarea
                        name="caption"
                        id="caption"
                        maxlength="300"
                        placeholder="<?php echo ak360_t('caption_placeholder'); // Output translated placeholder ?>"
                    ></textarea>

                    <!-- Translated 300-character limit hint. -->
                    <small class="capture-hint">
                        <?php echo ak360_t('max_300_chars'); // Output translated character limit note ?>
                    </small>

                </div>

                <!-- Recorded video input. -->
                <input
                    type="file"
                    name="camera_video"
                    id="cameraFile"
                    class="hidden-input"
                    accept="video/mp4,video/webm,video/quicktime"
                >

                <!-- Existing gallery video input. -->
                <input
                    type="file"
                    name="uploaded_video"
                    id="galleryFile"
                    class="hidden-input"
                    accept="video/mp4,video/webm,video/quicktime"
                >

                <!-- Translated initial selected-file indicator. -->
                <p class="selected-file" id="selectedFile">
                    <?php echo ak360_t('no_video_selected'); // Output translated empty selection text ?>
                </p>

                <!-- Translated upload rules and moderation note. -->
                <small class="capture-hint">
                    <?php echo ak360_t('upload_max_duration'); // Output translated 60s limit ?>
                    <?php echo ak360_t('upload_max_size'); // Output translated 50MB limit ?>
                    <?php echo ak360_t('post_reviewed_note'); // Output translated review notice ?>
                </small>

                <!-- Submit experience. -->
                <button
                    type="submit"
                    class="post-button"
                    id="postButton"
                    disabled
                >
                    <?php echo ak360_t('post_experience'); ?>
                </button>

                <!-- Open device gallery. -->
                <button
                    type="button"
                    class="upload-gallery-button"
                    id="chooseGallery"
                >
                    <?php echo ak360_t('choose_existing_video'); ?>
                </button>

            </form>

        </section>

    </div>

</div>

<script>
// =====================================================
// GET PAGE ELEMENTS
// =====================================================

const cameraPreview = document.getElementById('cameraPreview');
const recordedPreview = document.getElementById('recordedPreview');
const cameraPlaceholder = document.getElementById('cameraPlaceholder');

const enableCameraButton = document.getElementById('enableCamera');
const recordButton = document.getElementById('recordButton');
const switchCameraButton = document.getElementById('switchCamera');

const cameraControls = document.getElementById('cameraControls');
const retakeButton = document.getElementById('retakeButton');

const recordingIndicator = document.getElementById('recordingIndicator');
const recordingTimer = document.getElementById('recordingTimer');

const captureForm = document.getElementById('captureForm');
const cameraFile = document.getElementById('cameraFile');
const galleryFile = document.getElementById('galleryFile');

const galleryButton = document.getElementById('galleryButton');
const chooseGalleryButton = document.getElementById('chooseGallery');

const selectedFile = document.getElementById('selectedFile');
const postButton = document.getElementById('postButton');

// =====================================================
// RECORDING SETTINGS
// =====================================================

const maximumDuration = 60;
const maximumFileSize = 50 * 1024 * 1024;
const captureCloudConfig = { // Direct Cloudinary upload config injected from server env
    cloudName: <?php echo json_encode($captureCloudName); ?>, // Cloudinary cloud name
    uploadPreset: <?php echo json_encode($captureCloudPreset); ?>, // Cloudinary unsigned preset
    isVercel: <?php echo $captureIsVercel ? 'true' : 'false'; ?> // True when running on Vercel
};
const captureCloudUrlInput = document.getElementById('captureCloudVideoUrl'); // Hidden cloud URL input

// Upload recorded/gallery video directly from phone to Cloudinary with live percentage progress.
function uploadCaptureDirectToCloudinary(file, onProgress) { // Bypass Vercel's 4.5 MB limit completely
    return new Promise(function (resolve, reject) { // Wrap XHR upload in a Promise
        const endpoint = 'https://api.cloudinary.com/v1_1/' + encodeURIComponent(captureCloudConfig.cloudName) + '/video/upload'; // Cloudinary video API URL
        const fd = new FormData(); // Multipart body for Cloudinary
        fd.append('file', file); // Attach recorded or gallery video
        fd.append('upload_preset', captureCloudConfig.uploadPreset); // Attach unsigned preset
        fd.append('folder', 'akwaaba360/experiences'); // Store inside Akwaaba 360 experiences folder
        const xhr = new XMLHttpRequest(); // XHR provides live upload progress events
        xhr.open('POST', endpoint, true); // Open async POST request
        xhr.upload.onprogress = function (evt) { // Report live upload percentage
            if (evt.lengthComputable && typeof onProgress === 'function') { // Compute percentage cleanly
                onProgress(Math.min(99, Math.round((evt.loaded / evt.total) * 100))); // Pass 0..99% progress
            }
        };
        xhr.onload = function () { // Parse Cloudinary JSON response
            try { // Safely parse JSON body
                const res = JSON.parse(xhr.responseText || '{}'); // Decode JSON
                if (xhr.status >= 200 && xhr.status < 300 && res.secure_url) { // Confirm HTTPS URL returned
                    resolve(res.secure_url); // Return permanent HTTPS video URL
                } else { // Surface Cloudinary API error
                    reject(new Error((res.error && res.error.message) ? res.error.message : 'Cloud upload failed.')); // Reject with message
                }
            } catch (e) { // Handle non-JSON reply cleanly
                reject(new Error('Unexpected response from cloud storage.')); // Reject cleanly
            }
        };
        xhr.onerror = function () { reject(new Error('Network error during video upload.')); }; // Handle network error
        xhr.send(fd); // Send video directly to Cloudinary
    });
}

// Store camera and recording information.
let cameraStream = null;
let mediaRecorder = null;
let recordedChunks = [];
let recordedFile = null;
let recordedPreviewUrl = null;

let cameraFacingMode = 'environment';
let recordingStartedAt = 0;
let recordedDurationSeconds = 0;
let recordingInterval = null;
let recordingTimeout = null;

let isRecording = false;
let isSubmitting = false;

// =====================================================
// CAMERA SUPPORT CHECK
// =====================================================

function cameraSupported() {

    return (
        navigator.mediaDevices &&
        typeof navigator.mediaDevices.getUserMedia === 'function' &&
        typeof MediaRecorder !== 'undefined'
    );
}

// =====================================================
// SHOW LIVE CAMERA CONTROLS
// =====================================================

function showCameraControls() {

    cameraControls.hidden = false;
    retakeButton.hidden = true;
}

// =====================================================
// SHOW RECORDED VIDEO PREVIEW CONTROLS
// =====================================================

function showPreviewControls() {

    cameraControls.hidden = true;
    retakeButton.hidden = false;
}

// =====================================================
// OPEN CAMERA (WITH MULTI-DEVICE FALLBACK CONSTRAINTS)
// =====================================================

async function openCamera() { // Open webcam/phone camera with progressive fallback for desktop & mobile browsers

    if (!cameraSupported()) { // Verify browser supports MediaDevices + MediaRecorder
        alert( // Explain browser requirement cleanly
            'Your browser does not support live camera recording. ' +
            'Please use Chrome, Edge, or Firefox on localhost or HTTPS, or choose an existing video.'
        );
        return false; // Abort camera open
    }

    // Stop any existing camera tracks cleanly before requesting a fresh stream.
    stopCamera(); // Release prior hardware lock if switching cameras

    // Try progressive constraints so laptops without rear cameras or microphones still open smoothly!
    const constraintAttempts = [ // Ordered list from ideal HD+audio down to video-only fallback
        { audio: true, video: { facingMode: { ideal: cameraFacingMode }, width: { ideal: 1280 }, height: { ideal: 720 } } }, // Attempt 1: HD camera + mic
        { audio: true, video: true }, // Attempt 2: Any default camera + mic
        { audio: false, video: { facingMode: { ideal: cameraFacingMode } } }, // Attempt 3: Preferred camera video-only (no mic required)
        { audio: false, video: true } // Attempt 4: Any webcam video-only fallback
    ];

    let lastError = null; // Capture last error for actionable diagnostics
    for (const constraints of constraintAttempts) { // Loop through fallback constraints until one succeeds
        try { // Attempt opening stream with current constraint set
            cameraStream = await navigator.mediaDevices.getUserMedia(constraints); // Request hardware stream
            if (cameraStream) { // Break out as soon as a live stream is granted
                break; // Stream acquired successfully
            }
        } catch (err) { // Record error and try next simpler constraint (unless user explicitly denied permission)
            lastError = err; // Remember failure reason
            if (err && (err.name === 'NotAllowedError' || err.name === 'PermissionDeniedError')) { // Stop retrying if user clicked Block
                break; // Respect browser permission denial immediately
            }
        }
    }

    if (!cameraStream) { // Explain exact camera issue cleanly when every attempt fails
        console.error('Camera access error:', lastError); // Log technical error to DevTools
        const errName = lastError && lastError.name ? lastError.name : ''; // Read DOMException name
        if (errName === 'NotAllowedError' || errName === 'PermissionDeniedError') { // Permission blocked
            alert('Camera permission was denied. Click the camera/lock icon in your browser address bar to allow camera access, then click Open Camera again.');
        } else if (errName === 'NotFoundError' || errName === 'DevicesNotFoundError') { // No camera detected
            alert('No camera was detected on this device. You can still use "Choose Existing Video" to upload a clip from your device.');
        } else if (errName === 'NotReadableError' || errName === 'TrackStartError') { // Camera in use by another app
            alert('Your camera appears to be in use by another application (such as Zoom, Teams, or Camera). Close the other app and try again.');
        } else { // Generic fallback notice
            alert('Unable to open your camera (' + (errName || 'unknown error') + '). Make sure you are on http://localhost or HTTPS and allow camera permission.');
        }
        return false; // Signal failure
    }

    try { // Reveal the <video> BEFORE calling play() so Chromium/Edge never blocks playback on hidden elements
        cameraPreview.hidden = false; // Unhide live preview first
        recordedPreview.hidden = true; // Hide recorded playback element
        cameraPlaceholder.hidden = true; // Hide initial placeholder overlay
        cameraPreview.muted = true; // Guarantee muted attribute for autoplay compliance
        cameraPreview.setAttribute('playsinline', ''); // Guarantee inline mobile playback
        cameraPreview.srcObject = cameraStream; // Attach live MediaStream

        await cameraPreview.play(); // Start live camera playback

        // Enable recording and camera-flip controls now that the live stream is playing.
        showCameraControls(); // Display Gallery, Record, and Flip controls
        recordButton.disabled = false; // Enable red record button
        switchCameraButton.disabled = false; // Enable camera flip button

        // Inform user politely if recording in video-only mode (no microphone detected).
        if (cameraStream.getAudioTracks().length === 0) { // Check if audio track was omitted
            selectedFile.textContent = 'Camera ready (video only — no microphone detected).'; // Friendly status hint
        } else { // Both camera and microphone active
            selectedFile.textContent = 'Camera ready — press the red button to record!'; // Friendly ready prompt
        }

        return true; // Camera opened cleanly
    } catch (playErr) { // Handle rare play() interruption cleanly
        console.error('Camera preview play error:', playErr); // Log playback error
        alert('Camera connected, but preview playback was blocked by the browser. Click Open Camera again to retry.'); // Helpful notice
        return false; // Signal failure
    }
}

enableCameraButton.addEventListener('click', openCamera);

// =====================================================
// STOP CAMERA STREAM
// =====================================================

function stopCamera() {

    if (cameraStream) {

        cameraStream.getTracks().forEach(function (track) {
            track.stop();
        });

        cameraStream = null;
    }

    cameraPreview.srcObject = null;
}

// =====================================================
// SWITCH BETWEEN FRONT AND REAR CAMERAS
// =====================================================

switchCameraButton.addEventListener('click', async function () {

    if (isRecording || isSubmitting) {
        return;
    }

    cameraFacingMode =
        cameraFacingMode === 'environment'
            ? 'user'
            : 'environment';

    // Stop the current camera before opening another.
    stopCamera();

    await openCamera();
});

// =====================================================
// FIND A SUPPORTED RECORDING FORMAT
// =====================================================

function supportedVideoType() {

    // Prefer universal H.264/AAC MP4 first so recorded videos include real duration metadata and play on iPhone Safari, Android, and desktop.
    const types = [ // Ordered MIME preference list from universal MP4 to WebM fallback
        'video/mp4;codecs=avc1.42E01E,mp4a.40.2', // Baseline H.264 + AAC MP4 (universal mobile & desktop)
        'video/mp4;codecs=h264,aac', // Standard H.264 + AAC MP4
        'video/mp4', // Generic MP4 container (native on Safari & modern Chrome/Edge)
        'video/webm;codecs=vp8,opus', // Widely supported WebM fallback
        'video/webm;codecs=vp9,opus', // VP9 WebM fallback
        'video/webm' // Generic WebM fallback
    ];

    for (const type of types) {

        if (MediaRecorder.isTypeSupported(type)) {
            return type;
        }
    }

    return '';
}

// =====================================================
// RESET TO LIVE CAMERA FOR A NEW RECORDING
// =====================================================

async function prepareForRecording() {

    // Remove the previous recorded video URL.
    if (recordedPreviewUrl) {

        URL.revokeObjectURL(recordedPreviewUrl);
        recordedPreviewUrl = null;
    }

    // Clear the previous video player.
    recordedPreview.pause();
    recordedPreview.removeAttribute('src');
    recordedPreview.load();

    recordedPreview.hidden = true;

    // Restore the live camera.
    if (!cameraStream) {

        const cameraOpened = await openCamera();

        if (!cameraOpened) {
            return false;
        }

    } else {

        cameraPreview.srcObject = cameraStream;
        cameraPreview.hidden = false;
        cameraPlaceholder.hidden = true;

        try {

            await cameraPreview.play();

        } catch (error) {

            console.error('Could not restart camera preview:', error);

            return false;
        }
    }

    // Clear both previous file selections.
    cameraFile.value = '';
    galleryFile.value = '';
    recordedFile = null;
    recordedDurationSeconds = 0;

    selectedFile.textContent = 'No video selected yet.';

    postButton.disabled = true;
    postButton.textContent = 'Post Experience';

    // Restore Gallery, Record and Flip controls.
    showCameraControls();

    return true;
}

// =====================================================
// RETAKE BUTTON
// =====================================================

retakeButton.addEventListener('click', async function () {

    if (isRecording || isSubmitting) {
        return;
    }

    await prepareForRecording();
});

// =====================================================
// UPDATE RECORDING TIMER
// =====================================================

function updateTimer() {

    const elapsed = Math.floor(
        (Date.now() - recordingStartedAt) / 1000
    );

    const minutes = String(Math.floor(elapsed / 60)).padStart(2, '0');
    const seconds = String(elapsed % 60).padStart(2, '0');

    recordingTimer.textContent = minutes + ':' + seconds;
}

// =====================================================
// START OR STOP RECORDING
// =====================================================

recordButton.addEventListener('click', async function () {

    if (!cameraStream || isSubmitting) {
        return;
    }

    // Clicking during recording stops the recording.
    if (isRecording) {
        stopRecording();
        return;
    }

    try {

        // Prepare the camera if a previous recording exists.
        if (recordedFile) {

            const ready = await prepareForRecording();

            if (!ready) {
                return;
            }
        }

        recordedChunks = [];

        const mimeType = supportedVideoType();

        // Use a mobile-friendly bitrate (~850 kbps video, 64 kbps audio) so 5-15s phone recordings stay crisp and lightweight (~0.6-1.8 MB).
        const options = { videoBitsPerSecond: 850000, audioBitsPerSecond: 64000 }; // Compact mobile recording bitrate
        if (mimeType) { // Include preferred MIME type when supported
            options.mimeType = mimeType; // Bind MIME container
        }

        try { // Create MediaRecorder with compact mobile bitrate
            mediaRecorder = new MediaRecorder(cameraStream, options); // Initialize optimized recorder
        } catch (optErr) { // Fall back to default bitrate if browser rejects bitrate options
            mediaRecorder = new MediaRecorder(cameraStream, mimeType ? { mimeType: mimeType } : {}); // Safe fallback recorder
        }

        // Collect video data as it is recorded.
        mediaRecorder.ondataavailable = function (event) {

            if (event.data && event.data.size > 0) {
                recordedChunks.push(event.data);
            }
        };

        // Handle the completed recording.
        mediaRecorder.onstop = function () {

            recordedDurationSeconds = Math.max(
                1,
                Math.round((Date.now() - recordingStartedAt) / 1000)
            );

            const actualType = mediaRecorder.mimeType || 'video/webm';

            const videoBlob = new Blob(
                recordedChunks,
                { type: actualType }
            );

            const extension = actualType.includes('mp4')
                ? 'mp4'
                : 'webm';

            // Convert the recorded Blob into a File.
            recordedFile = new File(
                [videoBlob],
                'akwaaba-moment.' + extension,
                { type: actualType }
            );

            // Verify that recording produced usable data.
            if (
                recordedFile.size <= 0 ||
                recordedFile.size > maximumFileSize
            ) {

                alert(
                    'The recording is empty or exceeds 50 MB. ' +
                    'Please record another video.'
                );

                recordedFile = null;

                selectedFile.textContent = 'No video selected yet.';
                postButton.disabled = true;

                // Restore the live camera and recording controls.
                cameraPreview.srcObject = cameraStream;
                cameraPreview.hidden = false;
                recordedPreview.hidden = true;

                showCameraControls();

                recordingIndicator.classList.remove('active');
                recordingTimer.hidden = true;
                recordButton.classList.remove('recording');

                clearInterval(recordingInterval);
                clearTimeout(recordingTimeout);

                isRecording = false;

                return;
            }

            // Transfer the recorded File to the PHP form input.
            const transfer = new DataTransfer();

            transfer.items.add(recordedFile);

            cameraFile.files = transfer.files;

            // Create a URL for recorded video playback.
            recordedPreviewUrl = URL.createObjectURL(recordedFile);

            // Hide the live camera.
            cameraPreview.pause();
            cameraPreview.srcObject = null;
            cameraPreview.hidden = true;

            // Display the recorded video.
            recordedPreview.src = recordedPreviewUrl;
            recordedPreview.hidden = false;
            recordedPreview.load();

            // Update the selected file information.
            selectedFile.textContent =
                'Recording ready: ' + recordedFile.name;

            postButton.disabled = false;

            // Show the separate Retake button.
            showPreviewControls();

            // Reset the recording interface.
            recordingIndicator.classList.remove('active');
            recordingTimer.hidden = true;

            recordButton.classList.remove('recording');

            clearInterval(recordingInterval);
            clearTimeout(recordingTimeout);

            isRecording = false;
        };

        // Report recording errors.
        mediaRecorder.onerror = function (event) {

            console.error('MediaRecorder error:', event.error);

            alert('An error occurred while recording your video.');

            isRecording = false;

            recordButton.classList.remove('recording');
            recordingIndicator.classList.remove('active');

            recordingTimer.hidden = true;

            clearInterval(recordingInterval);
            clearTimeout(recordingTimeout);

            showCameraControls();
        };

        // Begin recording.
        mediaRecorder.start();

        isRecording = true;
        recordingStartedAt = Date.now();

        recordButton.classList.add('recording');

        recordingIndicator.classList.add('active');

        recordingTimer.hidden = false;

        updateTimer();

        recordingInterval = setInterval(updateTimer, 250);

        // Automatically stop after 60 seconds.
        recordingTimeout = setTimeout(function () {

            if (isRecording) {
                stopRecording();
            }

        }, maximumDuration * 1000);

    } catch (error) {

        console.error('Recording start error:', error);

        alert('Could not start recording. Please try again.');
    }
});

// =====================================================
// STOP RECORDING
// =====================================================

function stopRecording() {

    if (
        mediaRecorder &&
        mediaRecorder.state === 'recording'
    ) {

        clearTimeout(recordingTimeout);
        clearInterval(recordingInterval);

        mediaRecorder.stop();
    }
}

// =====================================================
// OPEN DEVICE GALLERY
// =====================================================

function openGallery() {

    if (isRecording || isSubmitting) {

        alert('Stop recording before selecting another video.');

        return;
    }

    galleryFile.click();
}

galleryButton.addEventListener('click', openGallery);

chooseGalleryButton.addEventListener('click', openGallery);

// =====================================================
// HANDLE EXISTING VIDEO SELECTION
// =====================================================

galleryFile.addEventListener('change', function () {

    const file = galleryFile.files[0];

    if (!file) {
        return;
    }

    // Enforce the file size limit.
    if (file.size <= 0 || file.size > maximumFileSize) {

        alert('Your video must be larger than 0 bytes and no more than 50 MB.');

        galleryFile.value = '';
        postButton.disabled = true;

        return;
    }

    // Remove any previous camera recording.
    cameraFile.value = '';
    recordedFile = null;

    // Stop the camera because the gallery video will be previewed.
    stopCamera();

    cameraPreview.hidden = true;
    cameraPlaceholder.hidden = true;

    if (recordedPreviewUrl) {
        URL.revokeObjectURL(recordedPreviewUrl);
        recordedPreviewUrl = null;
    }

    // Display the selected gallery video.
    recordedPreviewUrl = URL.createObjectURL(file);

    recordedPreview.src = recordedPreviewUrl;
    recordedPreview.hidden = false;
    recordedPreview.load();

    selectedFile.textContent = 'Selected video: ' + file.name;

    postButton.disabled = false;

    // Use the same preview layout for gallery videos.
    showPreviewControls();
});

// =====================================================
// CHECK VIDEO DURATION
// =====================================================

function validateVideoDuration(file) {

    return new Promise(function (resolve) {

        const video = document.createElement('video');
        const temporaryUrl = URL.createObjectURL(file);

        video.preload = 'metadata';

        video.onloadedmetadata = function () {

            const duration = video.duration;

            URL.revokeObjectURL(temporaryUrl);

            resolve(
                Number.isFinite(duration) &&
                duration > 0 &&
                duration <= maximumDuration
            );
        };

        video.onerror = function () {

            URL.revokeObjectURL(temporaryUrl);

            resolve(false);
        };

        video.src = temporaryUrl;
    });
}

// =====================================================
// SUBMIT EXPERIENCE
// =====================================================

captureForm.addEventListener('submit', async function (event) {

    event.preventDefault();

    if (isRecording) {

        alert('Stop recording before posting your experience.');

        return;
    }

    const isCameraRecording = Boolean(cameraFile.files[0]); // Determine whether the video came from the live camera recorder
    const file = isCameraRecording // Pick whichever file input holds the video to submit
        ? cameraFile.files[0] // Use the recorded camera blob file
        : galleryFile.files[0]; // Use the video chosen from the device gallery

    if (!file) {

        alert('Please record a video or choose an existing video.');

        return;
    }

    if (file.size <= 0 || file.size > maximumFileSize) {

        alert('Your video must be larger than 0 bytes and no more than 50 MB.');

        return;
    }

    if (!document.getElementById('site_id').value) {

        alert('Please select the destination where you captured this moment.');

        return;
    }

    postButton.disabled = true;
    postButton.textContent = 'Checking video...';

    let validDuration = true; // Track whether the video passes the 60-second duration limit

    if (isCameraRecording) { // Handle live browser camera recordings separately
        // MediaRecorder WebM blobs often report Infinity duration in Chromium;
        // rely on the measured recording timer (capped at 60s).
        validDuration = // Validate duration using our tracked recording elapsed time
            recordedDurationSeconds > 0 && // Must be longer than 0 seconds
            recordedDurationSeconds <= maximumDuration; // Must not exceed the 60-second cap
    } else { // Handle pre-existing videos chosen from the gallery
        validDuration = await validateVideoDuration(file); // Inspect actual video metadata duration asynchronously
    }

    if (!validDuration) {

        postButton.disabled = false;
        postButton.textContent = 'Post Experience';

        alert('Your video must be no longer than 60 seconds.');

        return;
    }

    // Stop the camera before uploading.
    stopCamera();

    isSubmitting = true;

    // Upload directly to Cloudinary when configured (bypasses Vercel's 4.5 MB limit for up to 50 MB videos).
    if (captureCloudConfig.cloudName && captureCloudConfig.uploadPreset) { // Direct browser-to-cloud upload path
        try { // Upload directly from phone to Cloudinary with live % indicator
            postButton.textContent = 'Uploading 0%...'; // Initial progress label
            const secureUrl = await uploadCaptureDirectToCloudinary(file, function (pct) { // Live % callback
                postButton.textContent = 'Uploading ' + pct + '%...'; // Show live upload progress
            });
            if (captureCloudUrlInput) captureCloudUrlInput.value = secureUrl; // Set permanent HTTPS cloud URL
            cameraFile.value = ''; // Clear raw camera file so Vercel receives only metadata (~300 bytes)
            galleryFile.value = ''; // Clear raw gallery file so Vercel receives only metadata (~300 bytes)
            postButton.textContent = 'Saving...'; // Finalizing label
            captureForm.submit(); // Post metadata + cloud URL to upload.php
            return; // Done
        } catch (cloudErr) { // Recover cleanly on upload failure
            isSubmitting = false; // Allow retry
            postButton.disabled = false; // Re-enable button
            postButton.textContent = 'Post Experience'; // Restore label
            alert('Video upload failed: ' + (cloudErr && cloudErr.message ? cloudErr.message : 'Please try again.')); // Friendly alert
            return; // Stop submission
        }
    }

    // Guard against Vercel's 4.5 MB hard limit when Cloudinary env vars are not configured yet.
    if (captureCloudConfig.isVercel && file.size > 4 * 1024 * 1024) { // Prevent raw Vercel 413 payload error
        isSubmitting = false; // Allow retry
        postButton.disabled = false; // Re-enable button
        postButton.textContent = 'Post Experience'; // Restore label
        const mb = (file.size / (1024 * 1024)).toFixed(1); // Format size in MB
        alert('This video is ' + mb + ' MB, which exceeds Vercel\'s 4.5 MB direct upload limit. Add CLOUDINARY_CLOUD_NAME and CLOUDINARY_UPLOAD_PRESET in Vercel Environment Variables to upload videos up to 50 MB, or record a short clip right here with the in-app camera.'); // Actionable guidance
        return; // Stop submission cleanly
    }

    postButton.textContent = 'Posting your experience...';

    // Submit the form to the existing PHP upload handler.
    captureForm.submit();
});

// =====================================================
// CLEAN UP WHEN LEAVING THE PAGE
// =====================================================

window.addEventListener('pagehide', function () {

    stopCamera();

    clearInterval(recordingInterval);
    clearTimeout(recordingTimeout);

    if (recordedPreviewUrl) {
        URL.revokeObjectURL(recordedPreviewUrl);
    }
});
</script>

<?php
// Load the shared website footer.
// This closes the main element and the HTML document.
require_once __DIR__ . '/../includes/footer.php';
?>

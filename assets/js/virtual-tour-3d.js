// =====================================================
// AKWAABA 360 — PHOTOREALISTIC 3D SPATIAL WALKTHROUGH
// Matterport-style Three.js WebGL 360° 3D tour engine
// featuring photorealistic site panoramas from MySQL,
// 3D-projected clickable landmark beacons, 3D floor
// teleport portals between viewpoints, smooth walk-warp
// transitions, atmosphere grading, live compass HUD,
// guided auto-tour, keyboard navigation, and narration.
// =====================================================

(function () { // Encapsulate the entire 3D spatial walkthrough engine inside an IIFE

    const config = window.AK360_VIRTUAL_TOUR || null; // Read server-injected tour config from virtual_tour.php
    const host = document.getElementById('vt-canvas-host'); // WebGL canvas container inside the 3D stage
    const markerLayer = document.getElementById('vt-3d-markers'); // 3D-projected HTML overlay for beacons & portals
    const warpOverlay = document.getElementById('vt-warp-overlay'); // Smooth radial fade curtain during walk teleports
    const fallbackEl = document.getElementById('vt-webgl-fallback'); // Graceful notice if WebGL/Three.js is unavailable
    const cardEl = document.getElementById('vt-hotspot-card'); // Glassmorphic heritage story card
    const cardTitle = document.getElementById('vt-card-title'); // Heritage story heading element
    const cardDesc = document.getElementById('vt-card-desc'); // Heritage story body text element
    const cardClose = document.getElementById('vt-card-close'); // Button to dismiss heritage story card
    const narrateBtn = document.getElementById('vt-narrate-btn'); // Voice narration button inside story card
    const autoBtn = document.getElementById('vt-auto-btn'); // Guided Auto Tour toggle button
    const resetBtn = document.getElementById('vt-reset-btn'); // Reset camera orientation button
    const fullscreenBtn = document.getElementById('vt-fullscreen-btn'); // Fullscreen toggle button
    const compassNeedle = document.getElementById('vt-compass-needle'); // Rotating needle inside top-right compass HUD
    const compassHeading = document.getElementById('vt-compass-heading'); // Cardinal heading readout (N, NE, E...)
    const hudSceneTitle = document.getElementById('vt-hud-scene-title'); // Active viewpoint title in top-left HUD
    const hudSceneBadge = document.getElementById('vt-hud-scene-badge'); // Active viewpoint counter (e.g. 01 / 03)
    const lightBtns = Array.from(document.querySelectorAll('.vt-light-btn')); // Atmosphere lighting buttons
    const sceneBtns = Array.from(document.querySelectorAll('.vt-pano-scene-btn')); // Viewpoint thumbnail selector buttons
    const landmarkBtns = Array.from(document.querySelectorAll('.vt-viewpoint-btn')); // Landmark quick-jump story cards

    if (!config || !host) { // Exit safely when not rendered on the virtual tour page
        return; // Nothing to mount
    }

    const scenes = Array.isArray(config.scenes) ? config.scenes : []; // Database-backed photorealistic 360° viewpoints
    const landmarks = Array.isArray(config.landmarks) ? config.landmarks : []; // All 4 translated heritage landmarks for this site
    const i18n = config.i18n || {}; // Translated UI micro-labels (Go to, Viewpoint, etc.)

    if (typeof window.THREE === 'undefined' || !scenes.length) { // Show fallback if Three.js CDN failed or no scenes exist
        if (fallbackEl) fallbackEl.hidden = false; // Reveal helpful fallback overlay
        return; // Abort WebGL setup
    }

    const THREE = window.THREE; // Local reference to Three.js library

    // -------------------------------------------------
    // 1. INITIALIZE THREE.JS WEBGL 3D SPHERE RENDERER
    // -------------------------------------------------

    let renderer; // Three.js WebGL renderer instance
    try { // Protect against environments where WebGL context creation is disabled
        renderer = new THREE.WebGLRenderer({ antialias: true, powerPreference: 'high-performance' }); // Create smooth antialiased WebGL renderer
    } catch (err) { // Show fallback overlay when WebGL fails
        if (fallbackEl) fallbackEl.hidden = false; // Display graceful fallback
        return; // Abort setup
    }

    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2)); // Sharp HiDPI rendering with capped GPU budget
    renderer.setSize(host.clientWidth || 960, host.clientHeight || 560); // Fit initial stage dimensions
    host.appendChild(renderer.domElement); // Mount WebGL canvas into the 3D viewport stage

    const scene = new THREE.Scene(); // Primary 3D Three.js scene
    const camera = new THREE.PerspectiveCamera( // Center-mounted 3D perspective camera inside the photo sphere
        72, // Natural human-eye starting field-of-view (degrees)
        (host.clientWidth || 960) / (host.clientHeight || 560), // Initial aspect ratio
        0.1, // Near clipping plane
        1200 // Far clipping plane encompassing the 500-unit 3D sphere
    );
    camera.position.set(0, 0, 0); // Place camera at the exact center of the spherical 3D world

    // Build a high-segment inverted sphere so equirectangular 360° site photos render seamlessly around the viewer.
    const sphereRadius = 500; // Radius of the enclosing 3D photo sphere
    const sphereGeo = new THREE.SphereGeometry(sphereRadius, 72, 48); // High-resolution 72x48 spherical mesh
    sphereGeo.scale(-1, 1, 1); // Flip horizontally so the photo texture faces inward with correct left-to-right orientation

    const sphereMat = new THREE.MeshBasicMaterial({ color: 0xffffff }); // Unlit material tinted smoothly by atmosphere presets
    const sphereMesh = new THREE.Mesh(sphereGeo, sphereMat); // Combine geometry and panoramic material
    scene.add(sphereMesh); // Mount photorealistic environment sphere in the 3D scene

    // Subtle 3D spatial reference grid ring on the lower floor hemisphere for depth perception.
    const floorRingGeo = new THREE.RingGeometry(18, 18.6, 64); // Delicate architectural floor ring beneath the visitor
    const floorRingMat = new THREE.MeshBasicMaterial({ // Translucent Ghanaian gold floor compass ring
        color: 0xd9a227, // Warm Ghanaian gold accent
        transparent: true, // Enable gentle translucency
        opacity: 0.24, // Keep unobtrusive over real photography
        side: THREE.DoubleSide // Visible from above
    });
    const floorRing = new THREE.Mesh(floorRingGeo, floorRingMat); // Build floor compass ring mesh
    floorRing.rotation.x = Math.PI / 2; // Lay ring flat along the virtual ground plane
    floorRing.position.y = -24; // Position ring subtly beneath eye level
    scene.add(floorRing); // Add subtle ground depth cue to 3D scene

    // Texture loader with in-memory cache + max anisotropic filtering for crisp photo clarity.
    const textureLoader = new THREE.TextureLoader(); // Three.js async image loader
    const textureCache = {}; // Cache loaded textures keyed by image URL
    const maxAnisotropy = renderer.capabilities.getMaxAnisotropy ? renderer.capabilities.getMaxAnisotropy() : 4; // Query GPU anisotropy limit

    // -------------------------------------------------
    // 2. SPHERICAL CAMERA & WALK-WARP STATE
    // -------------------------------------------------

    let currentSceneIdx = 0; // Index of the currently active 360° viewpoint
    let lon = 0; // Smoothed horizontal heading in degrees
    let lat = 0; // Smoothed vertical pitch in degrees
    let targetLon = 0; // Target horizontal heading in degrees
    let targetLat = 0; // Target vertical pitch in degrees
    let fov = 72; // Current camera FOV (controls optical zoom)
    let targetFov = 72; // Target camera FOV
    let isDragging = false; // True while user drags the 3D viewport
    let dragStartX = 0; // Pointer X when drag started
    let dragStartY = 0; // Pointer Y when drag started
    let dragStartLon = 0; // Heading when drag started
    let dragStartLat = 0; // Pitch when drag started
    let isWarping = false; // True during cinematic zoom-walk transition between viewpoints
    let autoTour = false; // True when Guided Auto Tour is playing
    let autoStepIndex = 0; // Current landmark index in Guided Auto Tour
    let autoTimer = null; // Interval handle for Guided Auto Tour advancement
    let gentleDrift = true; // Subtle cinematic slow look drift before user interacts
    let activeMarkerEls = []; // Active 3D-projected DOM beacons & teleport portals for the current viewpoint
    const keysDown = {}; // Tracks held WASD / Arrow keys for smooth keyboard look-around
    const projectedVec = new THREE.Vector3(); // Reusable 3D vector to avoid per-frame allocations

    // Atmosphere tint presets that shift the photorealistic environment lighting cleanly.
    const atmospherePresets = { // Map lighting mode key to sphere color tint and CSS vignette class
        day: { tint: 0xffffff, filterClass: 'vt-atmo-day' }, // True natural daylight photography
        sunset: { tint: 0xffd7a3, filterClass: 'vt-atmo-sunset' }, // Warm Ghanaian golden-hour sunlight
        night: { tint: 0x7089bd, filterClass: 'vt-atmo-night' } // Atmospheric moonlit twilight mood
    };

    function applyAtmosphere(mode) { // Switch time-of-day color grading on the 3D photo sphere
        const preset = atmospherePresets[mode] || atmospherePresets.day; // Resolve chosen atmosphere preset
        sphereMat.color.setHex(preset.tint); // Apply color grading tint to panoramic sphere
        host.classList.remove('vt-atmo-day', 'vt-atmo-sunset', 'vt-atmo-night'); // Clear previous vignette class
        host.classList.add(preset.filterClass); // Apply matching atmospheric vignette
        lightBtns.forEach(function (btn) { // Highlight active atmosphere button
            btn.classList.toggle('is-active', btn.dataset.light === mode); // Toggle gold active state
        });
    }

    // Helper: Convert spherical (lon, lat) angles in degrees into a 3D point on the photo sphere.
    function sphericalToVector3(lonDeg, latDeg, radius) { // Compute exact 3D position on sphere wall
        const phi = THREE.MathUtils.degToRad(90 - latDeg); // Convert latitude to polar angle
        const theta = THREE.MathUtils.degToRad(lonDeg); // Convert longitude to azimuth angle
        return new THREE.Vector3( // Return Cartesian 3D point
            radius * Math.sin(phi) * Math.cos(theta), // X coordinate
            radius * Math.cos(phi), // Y coordinate
            radius * Math.sin(phi) * Math.sin(theta) // Z coordinate
        );
    }

    // Helper: Compute shortest angular delta so camera never spins the long way around 360°.
    function shortestAngleTarget(currentDeg, desiredDeg) { // Return closest equivalent angle to currentDeg
        let delta = ((desiredDeg - currentDeg + 540) % 360) - 180; // Normalize angular difference to [-180, +180]
        return currentDeg + delta; // Return shortest target heading
    }

    // -------------------------------------------------
    // 3. TEXTURE LOADING & VIEWPOINT WALK-WARP SWITCHER
    // -------------------------------------------------

    function preloadAllSceneTextures() { // Warm the texture cache in background for instant viewpoint teleports
        scenes.forEach(function (item) { // Iterate all site viewpoints from MySQL
            if (!item.src || textureCache[item.src]) return; // Skip missing or already cached URLs
            textureLoader.load(item.src, function (tex) { // Load texture asynchronously
                tex.minFilter = THREE.LinearFilter; // Smooth minification without banding
                tex.magFilter = THREE.LinearFilter; // Smooth magnification when zoomed in
                tex.anisotropy = maxAnisotropy; // Maximize crispness at oblique angles
                textureCache[item.src] = tex; // Store in cache
            });
        });
    }

    function applyTextureToSphere(url, onReady) { // Assign cached or freshly loaded 360° panorama to the 3D sphere
        if (textureCache[url]) { // Instant assignment when already cached
            sphereMat.map = textureCache[url]; // Bind cached texture
            sphereMat.needsUpdate = true; // Signal Three.js shader update
            if (onReady) onReady(); // Fire ready callback immediately
            return; // Done
        }
        textureLoader.load(url, function (tex) { // Fetch texture when not yet cached
            tex.minFilter = THREE.LinearFilter; // Smooth minification
            tex.magFilter = THREE.LinearFilter; // Smooth magnification
            tex.anisotropy = maxAnisotropy; // Crisp texture filtering
            textureCache[url] = tex; // Cache for subsequent jumps
            sphereMat.map = tex; // Bind texture to sphere
            sphereMat.needsUpdate = true; // Signal shader refresh
            if (onReady) onReady(); // Fire ready callback
        });
    }

    // Build 3D-projected floating heritage beacons and floor teleport portals for the active viewpoint.
    function render3DMarkersForScene(sceneData) { // Populate markerLayer with 3D-anchored interactive pins
        if (!markerLayer) return; // Guard overlay presence
        markerLayer.innerHTML = ''; // Clear pins from previous viewpoint
        activeMarkerEls = []; // Reset tracked 3D markers list

        // 1. Add glowing gold 3D heritage info pins inside this viewpoint.
        (sceneData.pins || []).forEach(function (pin, idx) { // Create one 3D beacon per landmark pin
            const btn = document.createElement('button'); // Interactive accessible 3D pin button
            btn.type = 'button'; // Prevent accidental form submission
            btn.className = 'vt-3d-pin vt-3d-pin-info'; // Style as pulsing gold heritage beacon
            btn.setAttribute('aria-label', pin.title || 'Landmark'); // Accessible label
            btn.innerHTML = // Pulsing beacon dot + floating editorial tooltip label
                '<span class="vt-pin-pulse"></span>' +
                '<span class="vt-pin-core">' + (idx + 1) + '</span>' +
                '<span class="vt-pin-label">' + escapeHtml(pin.title || '') + '</span>';

            btn.addEventListener('click', function (e) { // Smoothly look at beacon and open story card
                e.stopPropagation(); // Avoid triggering viewport drag
                stopAutoTour(); // Yield guided mode to visitor choice
                gentleDrift = false; // Pause idle drift
                targetLon = shortestAngleTarget(lon, pin.lon); // Pan camera smoothly toward pin longitude
                targetLat = Math.max(-65, Math.min(65, pin.lat)); // Tilt camera toward pin latitude
                targetFov = 58; // Zoom subtly closer to highlight the landmark
                showHotspotCard(pin.title, pin.desc, pin.landmarkIndex); // Reveal heritage story card
            });

            markerLayer.appendChild(btn); // Mount pin inside 3D overlay
            activeMarkerEls.push({ // Register pin with its 3D anchor vector for per-frame projection
                el: btn, // DOM element to position
                pos: sphericalToVector3(pin.lon, pin.lat, sphereRadius * 0.92) // 3D anchor coordinate inside sphere
            });
        });

        // 2. Add Matterport-style 3D floor teleport portals to walk smoothly into connected viewpoints.
        (sceneData.portals || []).forEach(function (portal) { // Create one 3D walking ring per linked viewpoint
            const targetScene = scenes[portal.targetScene]; // Look up destination viewpoint metadata
            if (!targetScene) return; // Skip invalid target indices

            const btn = document.createElement('button'); // Interactive 3D floor teleport button
            btn.type = 'button'; // Standard button behavior
            btn.className = 'vt-3d-pin vt-3d-pin-portal'; // Style as Matterport-style 3D floor chevron portal
            const goToPrefix = i18n.goTo || 'Walk to'; // Localized directional prefix
            const labelText = goToPrefix + ': ' + (targetScene.title || ''); // Full portal tooltip label
            btn.setAttribute('aria-label', labelText); // Accessible label
            btn.innerHTML = // Glowing tilted floor ring + directional arrow + destination pill
                '<span class="vt-portal-ring"><span class="vt-portal-arrow">&#8593;</span></span>' +
                '<span class="vt-pin-label vt-portal-label">' + escapeHtml(labelText) + '</span>';

            btn.addEventListener('click', function (e) { // Walk/warp smoothly into the linked 360° viewpoint
                e.stopPropagation(); // Prevent pointer drag capture
                stopAutoTour(); // Yield guided mode
                walkToScene(portal.targetScene, { aimLon: portal.lon, aimLat: portal.lat }); // Execute cinematic walk transition
            });

            markerLayer.appendChild(btn); // Mount portal inside 3D overlay
            activeMarkerEls.push({ // Register portal's 3D anchor vector for projection
                el: btn, // DOM element to position
                pos: sphericalToVector3(portal.lon, portal.lat, sphereRadius * 0.9) // 3D floor anchor coordinate
            });
        });
    }

    // Smooth Matterport-style cinematic walk/warp transition between 360° viewpoints.
    function walkToScene(nextIndex, options) { // Move visitor smoothly into another photorealistic 360° viewpoint
        const target = scenes[nextIndex]; // Resolve target viewpoint object
        if (!target) return; // Guard out-of-range index

        const opts = options || {}; // Optional transition settings
        const instant = Boolean(opts.instant); // True on initial page load
        currentSceneIdx = nextIndex; // Record active scene index

        // Sync active gold border across bottom viewpoint thumbnail cards.
        sceneBtns.forEach(function (btn) { // Update every viewpoint card
            const idx = parseInt(btn.dataset.panoIndex, 10); // Parse button's scene index
            btn.classList.toggle('is-active', idx === nextIndex); // Highlight current viewpoint
        });

        // Update top-left HUD viewpoint counter and title.
        if (hudSceneBadge) hudSceneBadge.textContent = '0' + (nextIndex + 1) + ' / 0' + scenes.length; // Update scene counter
        if (hudSceneTitle) hudSceneTitle.textContent = target.title || ''; // Update active viewpoint title

        if (instant) { // Load initial scene immediately without warp animation
            targetLon = target.startLon || 0; // Set starting heading
            targetLat = target.startLat || 0; // Set starting pitch
            lon = targetLon; // Snap initial heading
            lat = targetLat; // Snap initial pitch
            targetFov = 72; // Default comfortable FOV
            fov = 72; // Snap initial FOV
            applyTextureToSphere(target.src); // Bind initial 360° panorama photo
            render3DMarkersForScene(target); // Mount initial 3D beacons & portals
            return; // Done
        }

        // Cinematic forward zoom-walk transition (Matterport-style warp into the next 360° viewpoint).
        isWarping = true; // Lock drag slightly while stepping forward
        if (typeof opts.aimLon === 'number') { // Turn gently toward the clicked teleport direction
            targetLon = shortestAngleTarget(lon, opts.aimLon); // Aim toward portal heading
        }
        targetFov = 46; // Pull FOV inward to create physical forward walking motion
        if (warpOverlay) warpOverlay.classList.add('is-warping'); // Fade radial transition veil in

        window.setTimeout(function () { // Swap 360° texture at the peak of the forward step
            applyTextureToSphere(target.src, function () { // Bind next viewpoint's 360° photo
                const arriveLon = typeof opts.focusLon === 'number' ? opts.focusLon : (target.startLon || 0); // Arrival heading
                const arriveLat = typeof opts.focusLat === 'number' ? opts.focusLat : (target.startLat || 0); // Arrival pitch
                lon = arriveLon; // Align heading cleanly inside new viewpoint
                lat = arriveLat; // Align pitch cleanly inside new viewpoint
                targetLon = arriveLon; // Sync target heading
                targetLat = arriveLat; // Sync target pitch
                fov = 84; // Start slightly wide on arrival for smooth pull-in settle
                targetFov = typeof opts.focusFov === 'number' ? opts.focusFov : 72; // Settle to comfortable FOV
                render3DMarkersForScene(target); // Mount new viewpoint's 3D pins and portals
                if (warpOverlay) warpOverlay.classList.remove('is-warping'); // Fade veil out smoothly
                isWarping = false; // Re-enable interaction
                if (opts.openCard) { // Optionally reveal a landmark story card upon arrival
                    showHotspotCard(opts.openCard.title, opts.openCard.desc, opts.openCard.landmarkIndex); // Show story card
                } else { // Hide stale story card when simply walking to a new room/viewpoint
                    hideHotspotCard(); // Keep viewport unobstructed
                }
            });
        }, 230); // Match CSS radial fade timing for a seamless step
    }

    // -------------------------------------------------
    // 4. HERITAGE STORY CARD & VOICE NARRATION
    // -------------------------------------------------

    function showHotspotCard(title, desc, landmarkIdx) { // Display glassmorphic landmark story card
        if (cardTitle) cardTitle.textContent = title || ''; // Inject translated title
        if (cardDesc) cardDesc.textContent = desc || ''; // Inject translated story description
        if (cardEl) cardEl.hidden = false; // Reveal floating story card

        landmarkBtns.forEach(function (btn, idx) { // Sync active gold highlight on bottom landmark cards
            btn.classList.toggle('is-active', idx === landmarkIdx); // Highlight selected landmark
        });
    }

    function hideHotspotCard() { // Dismiss story card and stop any active speech narration
        if (cardEl) cardEl.hidden = true; // Hide floating story card
        landmarkBtns.forEach(function (btn) { btn.classList.remove('is-active'); }); // Clear landmark card highlights
        stopStoryAudio(); // Stop mobile/desktop narration and restore button state cleanly
    }

    // Jump straight to any of the 4 key heritage landmarks (switching viewpoints automatically if needed).
    function focusLandmark(landmarkIdx) { // Navigate to the viewpoint & 3D pin for landmarkIdx
        const lm = landmarks[landmarkIdx]; // Look up translated landmark record
        if (!lm) return; // Guard invalid index

        gentleDrift = false; // Pause idle drift
        const desiredScene = typeof lm.sceneIndex === 'number' ? lm.sceneIndex : 0; // Viewpoint hosting this landmark

        if (desiredScene !== currentSceneIdx) { // Walk smoothly into that viewpoint first
            walkToScene(desiredScene, {
                focusLon: lm.lon, // Face landmark on arrival
                focusLat: lm.lat, // Match landmark elevation
                focusFov: 58, // Zoom slightly toward landmark
                openCard: { title: lm.title, desc: lm.desc, landmarkIndex: landmarkIdx } // Open story card on arrival
            });
        } else { // Already in the right viewpoint: pan smoothly to the landmark pin
            targetLon = shortestAngleTarget(lon, lm.lon); // Shortest horizontal pan
            targetLat = Math.max(-65, Math.min(65, lm.lat)); // Smooth vertical tilt
            targetFov = 58; // Gentle zoom highlight
            showHotspotCard(lm.title, lm.desc, landmarkIdx); // Open heritage story card
        }
    }

    // Mobile-safe Web Speech narration engine (fixes iOS Safari & Android Chrome silent Listen bug).
    let activeUtterance = null; // Hold strong reference so mobile browsers never garbage-collect active speech
    let isSpeakingStory = false; // Track active playback state for Listen / Stop Audio toggle
    let speechKeepAliveTimer = null; // Prevent Chrome mobile from pausing narration after ~14 seconds
    let cachedVoices = []; // Preloaded device speech voices
    const defaultListenLabel = narrateBtn ? narrateBtn.textContent.trim() : 'Listen'; // Save original translated Listen button text

    function refreshSpeechVoices() { // Load available OS voices asynchronously on phones
        if ('speechSynthesis' in window) { // Confirm Web Speech API exists
            const list = window.speechSynthesis.getVoices(); // Query installed voices
            if (Array.isArray(list) && list.length > 0) { // Cache non-empty voice list
                cachedVoices = list; // Store voice catalog
            }
        }
    }

    if ('speechSynthesis' in window) { // Preload voices immediately and on voiceschanged event
        refreshSpeechVoices(); // Attempt immediate synchronous voice fetch
        window.speechSynthesis.onvoiceschanged = refreshSpeechVoices; // Populate once mobile OS voices finish loading
    }

    function pickBestMobileVoice(siteLang) { // Select an actually installed voice on the phone to prevent silent playback
        refreshSpeechVoices(); // Refresh voices list before selecting
        const preferredPrefixes = { // Ordered BCP-47 language prefixes per site language
            fr: ['fr-FR', 'fr'], // French voices
            es: ['es-ES', 'es-MX', 'es-US', 'es'], // Spanish voices
            tw: ['en-GB', 'en-US', 'en'], // Fallback to clear English voice since mobile OSes lack Twi TTS
            en: ['en-GB', 'en-US', 'en'] // English voices
        }[siteLang] || ['en-US', 'en-GB', 'en']; // Default to English prefixes

        for (let i = 0; i < preferredPrefixes.length; i++) { // Try each preferred locale prefix in priority order
            const pref = preferredPrefixes[i].toLowerCase(); // Lowercase prefix for matching
            const match = cachedVoices.find(function (v) { // Find installed voice matching prefix
                return v && v.lang && v.lang.toLowerCase().startsWith(pref); // Prefix match
            });
            if (match) return match; // Return matching installed mobile voice
        }
        return cachedVoices.find(function (v) { return v && v.default; }) || cachedVoices[0] || null; // Fall back to device default voice
    }

    function setNarrateButtonState(speaking) { // Update Listen button visual indicator & label
        isSpeakingStory = speaking; // Sync state flag
        if (!narrateBtn) return; // Guard missing button
        narrateBtn.classList.toggle('is-active', speaking); // Highlight gold while speaking
        narrateBtn.textContent = speaking ? ('\uD83D\uDD0A ' + (i18n.stopAudio || 'Stop Audio')) : defaultListenLabel; // Toggle label
    }

    function stopStoryAudio() { // Halt narration cleanly and clear mobile keep-alive timer
        if (speechKeepAliveTimer) { // Stop keep-alive interval if running
            window.clearInterval(speechKeepAliveTimer); // Clear timer
            speechKeepAliveTimer = null; // Reset handle
        }
        activeUtterance = null; // Release utterance reference
        setNarrateButtonState(false); // Restore Listen button label
        if ('speechSynthesis' in window && (window.speechSynthesis.speaking || window.speechSynthesis.pending)) { // Cancel only when actually active
            window.speechSynthesis.cancel(); // Stop audio cleanly
        }
    }

    function unlockMobileAudioContext() { // Wake up mobile iOS/Android audio subsystem inside tap gesture
        try { // Safely unlock Web Audio if supported
            const AudioCtx = window.AudioContext || window.webkitAudioContext; // Standard or Safari AudioContext
            if (!AudioCtx) return; // Skip if unsupported
            const ctx = new AudioCtx(); // Create transient context inside tap
            if (ctx.state === 'suspended') ctx.resume().catch(function () {}); // Resume suspended audio on iOS
            const buf = ctx.createBuffer(1, 1, 22050); // 1-sample silent unlock buffer
            const src = ctx.createBufferSource(); // Audio source node
            src.buffer = buf; // Attach silent sample
            src.connect(ctx.destination); // Connect to speaker output
            src.start(0); // Play silent sample to unlock hardware audio
            window.setTimeout(function () { ctx.close().catch(function () {}); }, 250); // Clean up context cleanly
        } catch (e) { // Ignore audio unlock failures cleanly
            // Proceed to speechSynthesis normally
        }
    }

    function speakCurrentStory() { // Read the open heritage story aloud reliably on phones & desktops
        if (!cardTitle || !cardDesc) return; // Guard missing story elements
        if (!('speechSynthesis' in window) || typeof window.SpeechSynthesisUtterance === 'undefined') { // Inform user when browser lacks TTS
            window.alert(i18n.audioUnsupported || 'Audio narration is not supported on this browser.'); // Friendly translated notice
            return; // Abort cleanly
        }

        // Toggle off cleanly if narration is already playing.
        if (isSpeakingStory) { // Second tap acts as Stop Audio
            stopStoryAudio(); // Stop playback immediately
            return; // Done
        }

        const textToSpeak = (cardTitle.textContent + '. ' + cardDesc.textContent).trim(); // Build narration script
        if (!textToSpeak) return; // Ignore empty text

        unlockMobileAudioContext(); // Unlock mobile hardware audio inside direct user tap

        const synth = window.speechSynthesis; // Local handle to speech engine
        const startSpeaking = function () { // Construct and start utterance synchronously in tap or after brief cancel
            const utterance = new SpeechSynthesisUtterance(textToSpeak); // Create new speech utterance
            const voice = pickBestMobileVoice(config.lang || 'en'); // Pick installed device voice
            if (voice) { // Assign explicit installed voice when found
                utterance.voice = voice; // Bind verified phone voice
                utterance.lang = voice.lang; // Match voice's exact locale
            } else { // Fall back to universally supported BCP-47 locales (avoid unsupported en-GH)
                const fallbackMap = { en: 'en-US', fr: 'fr-FR', es: 'es-ES', tw: 'en-US' }; // Reliable mobile locales
                utterance.lang = fallbackMap[config.lang] || 'en-US'; // Set reliable speech locale
            }
            utterance.volume = 1.0; // Full clarity volume
            utterance.pitch = 1.0; // Natural documentary pitch
            utterance.rate = 0.95; // Clear unhurried narration pace

            utterance.onstart = function () { setNarrateButtonState(true); }; // Confirm speaking state
            utterance.onend = function () { stopStoryAudio(); }; // Reset button when finished
            utterance.onerror = function () { stopStoryAudio(); }; // Reset button on error or interrupt

            activeUtterance = utterance; // Keep strong module reference against mobile GC
            setNarrateButtonState(true); // Show immediate visual feedback on tap
            synth.resume(); // Wake up paused mobile speech queues
            synth.speak(utterance); // Start speaking immediately

            // Keep Android/iOS Chrome speech synthesis alive for longer heritage stories.
            if (speechKeepAliveTimer) window.clearInterval(speechKeepAliveTimer); // Clear any previous timer
            speechKeepAliveTimer = window.setInterval(function () { // Periodic resume tick
                if (!synth.speaking && !synth.pending) { // Stop timer once finished
                    stopStoryAudio(); // Clean up state
                } else { // Nudge paused mobile queue to continue
                    synth.resume(); // Keep playback flowing
                }
            }, 4500); // Tick every 4.5 seconds
        };

        // Only cancel if something is actively queued (calling cancel() unconditionally silences iOS/Android!).
        if (synth.speaking || synth.pending) { // Flush stale speech queue before starting new story
            synth.cancel(); // Clear previous utterance
            window.setTimeout(startSpeaking, 80); // Brief 80ms gap so mobile OS does not drop the new utterance
        } else { // Queue is already idle — speak synchronously inside user tap gesture (best for iOS Safari!)
            startSpeaking(); // Launch speech directly inside tap handler
        }
    }

    // Stop speech cleanly if user navigates away or closes the browser tab.
    window.addEventListener('beforeunload', stopStoryAudio); // Prevent orphaned narration on page exit

    // -------------------------------------------------
    // 5. GUIDED AUTO TOUR (MULTI-VIEWPOINT STORY WALK)
    // -------------------------------------------------

    function stopAutoTour() { // Halt Guided Auto Tour cleanly
        autoTour = false; // Clear auto-tour flag
        if (autoTimer) { // Clear scheduled advancement timer
            window.clearInterval(autoTimer); // Stop timer
            autoTimer = null; // Reset handle
        }
        if (autoBtn) { // Restore default Play Auto Tour label
            autoBtn.classList.remove('is-active'); // Remove active gold highlight
            autoBtn.textContent = autoBtn.dataset.labelPlay || 'Auto Tour'; // Restore translated label
        }
    }

    function toggleAutoTour() { // Start or stop the multi-viewpoint Guided Auto Tour
        if (autoTour) { // Stop if currently running
            stopAutoTour(); // Halt tour
            return; // Done
        }
        if (!landmarks.length) return; // Require at least one landmark
        autoTour = true; // Mark guided tour active
        gentleDrift = true; // Keep gentle slow camera drift while admiring each landmark
        if (autoBtn) { // Update button to active Stop state
            autoBtn.classList.add('is-active'); // Highlight gold active state
            autoBtn.textContent = autoBtn.dataset.labelStop || 'Stop Tour'; // Show translated Stop label
        }
        autoStepIndex = 0; // Start at Landmark 1
        focusLandmark(autoStepIndex); // Walk to Landmark 1 immediately
        autoTimer = window.setInterval(function () { // Advance to next landmark every 6.5 seconds
            autoStepIndex = (autoStepIndex + 1) % landmarks.length; // Cycle through all landmarks and viewpoints
            focusLandmark(autoStepIndex); // Walk/pan to next landmark
        }, 6500); // Allow generous reading time per heritage stop
    }

    // -------------------------------------------------
    // 6. POINTER, WHEEL, KEYBOARD & TOOLBAR CONTROLS
    // -------------------------------------------------

    renderer.domElement.addEventListener('pointerdown', function (e) { // Begin 360° look-around drag
        if (isWarping) return; // Wait for walk transition to settle
        isDragging = true; // Mark drag active
        gentleDrift = false; // Yield idle drift to user control
        stopAutoTour(); // Yield guided tour when user drags manually
        dragStartX = e.clientX; // Save pointer start X
        dragStartY = e.clientY; // Save pointer start Y
        dragStartLon = targetLon; // Save starting longitude
        dragStartLat = targetLat; // Save starting latitude
    });

    window.addEventListener('pointermove', function (e) { // Pan 360° camera smoothly while dragging
        if (!isDragging) return; // Ignore idle cursor movement
        const sensitivity = 0.16 * (fov / 72); // Scale drag speed naturally with current zoom level
        targetLon = dragStartLon + (dragStartX - e.clientX) * sensitivity; // Horizontal 360° rotation
        targetLat = Math.max(-78, Math.min(78, dragStartLat + (e.clientY - dragStartY) * sensitivity)); // Clamped vertical pitch
    });

    window.addEventListener('pointerup', function () { // End drag state on pointer release
        isDragging = false; // Release drag lock
    });

    renderer.domElement.addEventListener('wheel', function (e) { // Smooth optical zoom on scroll wheel
        e.preventDefault(); // Prevent page scroll while zooming 3D tour
        targetFov = Math.max(36, Math.min(92, targetFov + e.deltaY * 0.04)); // Clamp crisp zoom range
    }, { passive: false }); // Enable preventDefault

    window.addEventListener('keydown', function (e) { // Support WASD / Arrow keys to pan & zoom
        if (['INPUT', 'TEXTAREA', 'SELECT'].includes((e.target && e.target.tagName) || '')) return; // Ignore typing in inputs
        keysDown[e.code] = true; // Record pressed key
        if (e.code === 'Escape') hideHotspotCard(); // Esc closes story card cleanly
    });

    window.addEventListener('keyup', function (e) { // Release keyboard look keys
        keysDown[e.code] = false; // Clear key state
    });

    // Wire Atmosphere buttons (Daylight / Golden Sunset / Starlit Night).
    lightBtns.forEach(function (btn) { // Attach click handler to each atmosphere pill
        btn.addEventListener('click', function () { // Apply chosen lighting mood
            applyAtmosphere(btn.dataset.light || 'day'); // Tint sphere and vignette
        });
    });

    // Wire Viewpoint thumbnail cards below the 3D stage.
    sceneBtns.forEach(function (btn) { // Attach click handler to each viewpoint thumbnail
        btn.addEventListener('click', function () { // Switch viewpoints or jump to Street View tab
            stopAutoTour(); // Yield guided mode
            if (btn.dataset.sceneType === 'streetview') { // Switch to Tab 2 (Live Google Street View 360°)
                if (typeof window.AK360_SWITCH_TOUR_TAB === 'function') { // Call tab switcher helper
                    window.AK360_SWITCH_TOUR_TAB('streetview'); // Open Live Street View tab
                }
                return; // Done
            }
            const idx = parseInt(btn.dataset.panoIndex, 10); // Parse viewpoint index
            if (typeof window.AK360_SWITCH_TOUR_TAB === 'function') { // Ensure 3D Spatial Walkthrough stage is visible
                window.AK360_SWITCH_TOUR_TAB('3d'); // Switch back from Street View if needed
            }
            if (!isNaN(idx) && idx !== currentSceneIdx) { // Walk smoothly to chosen viewpoint
                walkToScene(idx); // Execute cinematic walk transition
            } else if (!isNaN(idx)) { // Re-center current viewpoint smoothly
                const cur = scenes[idx]; // Active viewpoint
                targetLon = shortestAngleTarget(lon, cur.startLon || 0); // Return to hero heading
                targetLat = cur.startLat || 0; // Return to hero pitch
                targetFov = 72; // Reset zoom
            }
        });
    });

    // Wire Key Landmarks & Stories quick-jump strip.
    landmarkBtns.forEach(function (btn) { // Attach click handler to each landmark card
        btn.addEventListener('click', function () { // Fly/walk to that landmark and open its story
            stopAutoTour(); // Yield guided mode
            focusLandmark(parseInt(btn.dataset.hotspotIndex, 10)); // Jump to landmark
        });
    });

    if (cardClose) cardClose.addEventListener('click', hideHotspotCard); // Wire story card Close button
    if (narrateBtn) narrateBtn.addEventListener('click', speakCurrentStory); // Wire story card Listen button
    if (autoBtn) autoBtn.addEventListener('click', toggleAutoTour); // Wire Guided Auto Tour toggle

    if (resetBtn) { // Wire Reset View button to restore initial viewpoint orientation
        resetBtn.addEventListener('click', function () { // Reset heading, pitch, and zoom
            stopAutoTour(); // Stop auto tour if running
            const cur = scenes[currentSceneIdx] || {}; // Current viewpoint config
            targetLon = shortestAngleTarget(lon, cur.startLon || 0); // Restore initial heading
            targetLat = cur.startLat || 0; // Restore initial pitch
            targetFov = 72; // Restore default zoom
            hideHotspotCard(); // Clear story overlay
        });
    }

    if (fullscreenBtn) { // Wire Fullscreen button for the 3D spatial walkthrough stage
        fullscreenBtn.addEventListener('click', function () { // Toggle browser Fullscreen API
            const stage = document.getElementById('vt-3d-stage'); // Full 3D viewport container
            if (!document.fullscreenElement) { // Enter fullscreen when inactive
                stage?.requestFullscreen?.().catch(function () {}); // Request fullscreen safely
            } else { // Exit fullscreen when active
                document.exitFullscreen?.().catch(function () {}); // Exit fullscreen safely
            }
        });
    }

    // Helper: Escape dynamic strings safely when injecting into marker tooltips.
    function escapeHtml(str) { // Convert text to safe HTML string
        const div = document.createElement('div'); // Temporary DOM node
        div.textContent = String(str || ''); // Assign as text node
        return div.innerHTML; // Read escaped HTML output
    }

    // Helper: Convert numeric heading into a readable compass cardinal label.
    function headingToCardinal(deg) { // Map 0..360 heading into N/NE/E/SE/S/SW/W/NW
        const norm = ((deg % 360) + 360) % 360; // Normalize degrees into [0, 360)
        const dirs = ['N', 'NE', 'E', 'SE', 'S', 'SW', 'W', 'NW']; // 8 cardinal compass sectors
        return dirs[Math.round(norm / 45) % 8] + ' · ' + Math.round(norm) + '°'; // Format compass readout
    }

    // -------------------------------------------------
    // 7. RESPONSIVE RESIZE & 60 FPS RENDER LOOP
    // -------------------------------------------------

    function handleResize() { // Keep 3D WebGL canvas & aspect ratio synced on resize or tab switch
        const w = host.clientWidth || 960; // Active stage width
        const h = host.clientHeight || 560; // Active stage height
        camera.aspect = w / h; // Update perspective aspect ratio
        camera.updateProjectionMatrix(); // Recompute projection matrix
        renderer.setSize(w, h); // Resize WebGL viewport cleanly
    }

    window.addEventListener('resize', handleResize); // Resize on window change
    document.addEventListener('fullscreenchange', handleResize); // Resize on fullscreen enter/exit

    // Project every 3D beacon and floor teleport portal onto exact 2D screen coordinates each frame.
    function updateProjected3DMarkers() { // Sync HTML 3D pins with the live WebGL camera matrix
        const width = host.clientWidth || 960; // Stage width in CSS pixels
        const height = host.clientHeight || 560; // Stage height in CSS pixels

        activeMarkerEls.forEach(function (item) { // Project each 3D marker
            projectedVec.copy(item.pos).project(camera); // Transform 3D world point to NDC [-1, 1]

            // Hide markers behind the camera (z > 1) or far outside the viewport bounds.
            if (projectedVec.z > 1 || projectedVec.x < -1.15 || projectedVec.x > 1.15 || projectedVec.y < -1.15 || projectedVec.y > 1.15) {
                item.el.style.opacity = '0'; // Fade smoothly out of view
                item.el.style.pointerEvents = 'none'; // Disable clicks while behind camera
                return; // Skip transform
            }

            const screenX = (projectedVec.x * 0.5 + 0.5) * width; // Convert NDC X to stage pixel X
            const screenY = (-projectedVec.y * 0.5 + 0.5) * height; // Convert NDC Y to stage pixel Y
            const zoomScale = Math.max(0.84, Math.min(1.18, 72 / fov)); // Scale pins slightly as viewer zooms

            item.el.style.opacity = '1'; // Show visible marker
            item.el.style.pointerEvents = 'auto'; // Enable clicking
            item.el.style.transform = 'translate3d(' + screenX.toFixed(1) + 'px, ' + screenY.toFixed(1) + 'px, 0) translate(-50%, -50%) scale(' + zoomScale.toFixed(3) + ')'; // Position cleanly via GPU transform
        });
    }

    function animate() { // 60 FPS WebGL render + 3D marker projection + compass HUD loop
        requestAnimationFrame(animate); // Schedule next frame

        // Smooth keyboard look-around via WASD or Arrow keys.
        const keyPanSpeed = 1.15; // Degrees per frame for keyboard look
        if (keysDown.ArrowLeft || keysDown.KeyA) { targetLon -= keyPanSpeed; gentleDrift = false; } // Look left
        if (keysDown.ArrowRight || keysDown.KeyD) { targetLon += keyPanSpeed; gentleDrift = false; } // Look right
        if (keysDown.ArrowUp || keysDown.KeyW) { targetLat = Math.min(78, targetLat + keyPanSpeed * 0.7); gentleDrift = false; } // Look up
        if (keysDown.ArrowDown || keysDown.KeyS) { targetLat = Math.max(-78, targetLat - keyPanSpeed * 0.7); gentleDrift = false; } // Look down
        if (keysDown.Equal || keysDown.NumpadAdd) { targetFov = Math.max(36, targetFov - 0.8); } // Zoom in with +
        if (keysDown.Minus || keysDown.NumpadSubtract) { targetFov = Math.min(92, targetFov + 0.8); } // Zoom out with -

        // Gentle cinematic horizontal drift until the visitor takes manual control.
        if (gentleDrift && !isDragging && !isWarping) { // Slow ambient 360° drift
            targetLon += 0.04; // Calm gallery rotation speed
        }

        // Smooth exponential damping for silky Matterport-grade camera motion.
        lon += (targetLon - lon) * 0.1; // Ease heading
        lat += (targetLat - lat) * 0.1; // Ease pitch
        fov += (targetFov - fov) * 0.11; // Ease optical zoom

        if (Math.abs(camera.fov - fov) > 0.04) { // Update projection matrix only when FOV changes
            camera.fov = fov; // Apply smoothed FOV
            camera.updateProjectionMatrix(); // Recompute perspective matrix
        }

        // Aim 3D camera toward current spherical heading & pitch.
        const lookTarget = sphericalToVector3(lon, lat, sphereRadius); // Compute 3D look-at point
        camera.lookAt(lookTarget); // Orient camera smoothly
        camera.updateMatrixWorld(); // Ensure world matrix is current before marker projection

        // Update live top-right 3D compass HUD needle and cardinal heading text.
        if (compassNeedle) compassNeedle.style.transform = 'rotate(' + (-lon).toFixed(1) + 'deg)'; // Rotate compass needle
        if (compassHeading) compassHeading.textContent = headingToCardinal(lon); // Update heading readout

        renderer.render(scene, camera); // Render photorealistic 3D photo sphere frame
        updateProjected3DMarkers(); // Project 3D beacons & floor portals over the live render
    }

    // -------------------------------------------------
    // 8. BOOTSTRAP INITIAL VIEWPOINT & PRELOAD SCENES
    // -------------------------------------------------

    applyAtmosphere('day'); // Start in crisp natural daylight
    walkToScene(0, { instant: true }); // Mount Viewpoint 1 immediately
    preloadAllSceneTextures(); // Background-preload Viewpoints 2 & 3 for instant walk transitions
    animate(); // Start 60 FPS spatial walkthrough loop

})(); // Execute 3D spatial walkthrough setup

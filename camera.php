
<?php
session_start();

if (!isset($_SESSION['transaction']) ||
    $_SESSION['transaction']['status'] !== 'PAID') {
    header("Location: packages.php");
    exit;
}

$transaction = $_SESSION['transaction'];
$maxFrames = (int) $transaction['frames'];
$isSignature = $maxFrames >= 6;
$allowedLayouts = $isSignature ? ['2x3'] : ['1x4', '2x2'];
$defaultLayout = $isSignature ? '2x3' : '1x4';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Camera Booth | The Photo Room</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        .booth-page {
            padding: 60px 6% 100px;
        }

        .booth-header {
            text-align: center;
            margin-bottom: 45px;
        }

        .booth-header h1 {
            font-size: clamp(40px, 5vw, 65px);
            margin: 20px 0;
            letter-spacing: -2px;
        }

        .booth-header h1 span {
            font-family: 'Playfair Display', serif;
            font-style: italic;
            color: var(--brown);
        }

        .booth-layout {
            display: grid;
            grid-template-columns: 1.5fr 0.8fr;
            gap: 30px;
            max-width: 1100px;
            margin: auto;
        }

        .camera-panel {
            background: var(--dark);
            padding: 20px;
            color: var(--cream);
        }

        .camera-top {
            display: flex;
            justify-content: space-between;
            font-family: 'DM Mono', monospace;
            font-size: 10px;
            letter-spacing: 1px;
            margin-bottom: 15px;
        }

        .camera-screen {
            background: #1b1714;
            aspect-ratio: 4 / 3;
            position: relative;
            overflow: hidden;
        }

        #cameraVideo {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transform: scaleX(-1);
        }

        #cameraCanvas {
            display: none;
        }

        .camera-overlay {
            position: absolute;
            inset: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            pointer-events: none;
        }

        #countdown {
            font-size: 100px;
            color: white;
            font-weight: bold;
            text-shadow: 0 4px 20px #000;
        }

        #cameraMessage {
            position: absolute;
            bottom: 20px;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 11px;
            color: white;
            text-shadow: 0 2px 10px black;
        }

        .camera-controls {
            display: flex;
            gap: 12px;
            margin-top: 20px;
        }

        .booth-btn {
            flex: 1;
            padding: 16px;
            cursor: pointer;
            border: 1px solid var(--cream);
            background: transparent;
            color: var(--cream);
            font-family: 'DM Mono', monospace;
            font-size: 10px;
            letter-spacing: 1px;
        }

        .booth-btn.primary {
            background: var(--cream);
            color: var(--dark);
        }

        .booth-btn:hover {
            opacity: .8;
        }

        .booth-btn:disabled {
            opacity: .35;
            cursor: not-allowed;
        }

        .preview-panel {
            border: 1px solid var(--border);
            padding: 25px;
            background: var(--white);
        }

        .preview-heading {
            display: flex;
            justify-content: space-between;
            font-family: 'DM Mono', monospace;
            font-size: 10px;
            letter-spacing: 1px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--border);
        }

        .frame-list {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            margin: 20px 0;
        }

        .frame-slot {
            aspect-ratio: 3 / 4;
            background: var(--paper);
            border: 1px dashed var(--border);
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
            overflow: hidden;
            color: var(--muted);
            font-family: 'DM Mono', monospace;
            font-size: 10px;
        }

        .frame-slot img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .frame-number {
            position: absolute;
            top: 5px;
            left: 5px;
            background: var(--cream);
            padding: 4px 6px;
            color: var(--dark);
            font-size: 9px;
            z-index: 2;
        }

        .retake-btn {
            position: absolute;
            bottom: 5px;
            right: 5px;
            background: var(--dark);
            color: white;
            border: none;
            padding: 6px;
            cursor: pointer;
            font-size: 9px;
            z-index: 3;
        }

        .frame-counter {
            margin-top: 15px;
            font-size: 12px;
            color: var(--muted);
        }

        .finish-btn {
            width: 100%;
            padding: 18px;
            background: var(--dark);
            color: var(--cream);
            border: none;
            cursor: pointer;
            margin-top: 25px;
            font-family: 'DM Mono', monospace;
            font-size: 10px;
            letter-spacing: 1px;
        }

        .finish-btn:disabled {
            opacity: .35;
            cursor: not-allowed;
        }

        .booth-note {
            font-size: 10px;
            color: var(--muted);
            line-height: 1.8;
            margin-top: 15px;
        }

        @media(max-width: 800px) {
            .booth-layout {
                grid-template-columns: 1fr;
            }

            .booth-page {
                padding: 50px 5%;
            }
        }

        .layout-picker {
            max-width: 1100px;
            margin: 0 auto 28px;
            padding: 22px 24px;
            background: var(--white);
            border: 1px solid var(--border);
        }

        .layout-picker-title {
            font-family: 'DM Mono', monospace;
            font-size: 10px;
            letter-spacing: 1.5px;
            margin-bottom: 14px;
            color: var(--dark);
        }

        .layout-picker-options {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .layout-choice {
            display: flex;
            align-items: center;
            gap: 14px;
            min-height: 78px;
            padding: 14px;
            text-align: left;
            border: 1px solid var(--border);
            background: var(--cream);
            color: var(--dark);
            cursor: pointer;
        }

        .layout-choice.active {
            border: 2px solid var(--dark);
            background: var(--paper);
        }

        .layout-choice:disabled {
            opacity: .5;
            cursor: not-allowed;
        }

        .layout-icon {
            width: 44px;
            height: 52px;
            padding: 4px;
            display: grid;
            gap: 3px;
            flex: 0 0 auto;
            background: #e7d9c5;
            border: 1px solid #a58d73;
        }

        .layout-icon span {
            display: block;
            background: #725542;
            border: 1px solid rgba(255,255,255,.55);
        }

        .layout-icon.one-four { grid-template-columns: 1fr; grid-template-rows: repeat(4, 1fr); }
        .layout-icon.two-two { grid-template-columns: repeat(2, 1fr); grid-template-rows: repeat(2, 1fr); }
        .layout-icon.two-three { grid-template-columns: repeat(2, 1fr); grid-template-rows: repeat(3, 1fr); }

        .layout-choice-copy strong {
            display: block;
            font-family: 'DM Mono', monospace;
            font-size: 11px;
            margin-bottom: 5px;
        }

        .layout-choice-copy small {
            color: var(--muted);
            font-size: 10px;
            line-height: 1.5;
        }

        .layout-current-note {
            margin-top: 12px;
            color: var(--muted);
            font-size: 10px;
            line-height: 1.6;
        }

        @media(max-width: 600px) {
            .layout-picker { padding: 18px; }
            .layout-picker-options { grid-template-columns: 1fr; }
        }

    </style>
</head>

<body>

<header class="navbar">

    <a href="index.php" class="logo">
        THE PHOTO <span>ROOM.</span>
    </a>

    <nav class="nav-links">
        <a href="index.php">Home</a>
        <a href="packages.php">Collection</a>
    </nav>

    <span class="nav-button">SESSION ACTIVE</span>

</header>


<main class="booth-page">

    <div class="booth-header">
        <span class="section-label">04 — PHOTO SESSION</span>

        <h1>
            Smile, you're<br>
            <span>in the booth.</span>
        </h1>

        <p>Take your time. Make every frame count.</p>
    </div>



    <section class="layout-picker" aria-label="Pilih layout strip">
        <div class="layout-picker-title">PILIH PHOTO STRIP LAYOUT</div>
        <div class="layout-picker-options" id="layoutPickerOptions">
            <?php if (!$isSignature): ?>
                <button type="button" class="layout-choice" data-layout="1x4">
                    <span class="layout-icon one-four"><span></span><span></span><span></span><span></span></span>
                    <span class="layout-choice-copy">
                        <strong>1 × 4 · VERTICAL</strong>
                        <small>Empat foto dalam satu kolom.</small>
                    </span>
                </button>
                <button type="button" class="layout-choice" data-layout="2x2">
                    <span class="layout-icon two-two"><span></span><span></span><span></span><span></span></span>
                    <span class="layout-choice-copy">
                        <strong>2 × 2 · GRID</strong>
                        <small>Empat foto dalam dua kolom.</small>
                    </span>
                </button>
            <?php else: ?>
                <button type="button" class="layout-choice active" data-layout="2x3">
                    <span class="layout-icon two-three"><span></span><span></span><span></span><span></span><span></span><span></span></span>
                    <span class="layout-choice-copy">
                        <strong>2 × 3 · SIGNATURE</strong>
                        <small>Enam foto dalam dua kolom dan tiga baris.</small>
                    </span>
                </button>
            <?php endif; ?>
        </div>
        <p class="layout-current-note" id="layoutCurrentNote"></p>
    </section>

    <div class="booth-layout">

        <!-- CAMERA -->
        <section class="camera-panel">

            <div class="camera-top">
                <span>THE PHOTO ROOM</span>
                <span>35 MM · ANALOG</span>
            </div>

            <div class="camera-screen">

                <video id="cameraVideo" autoplay playsinline></video>

                <canvas id="cameraCanvas"></canvas>

                <div class="camera-overlay">
                    <span id="countdown"></span>
                </div>

                <div id="cameraMessage">
                    Preparing your camera...
                </div>

            </div>

            <div class="camera-controls">

                <button class="booth-btn" id="retakeLastBtn" disabled>
                    RETAKE LAST
                </button>

                <button class="booth-btn primary" id="takePhotoBtn" disabled>
                    TAKE PHOTO ↗
                </button>

            </div>

        </section>


        <!-- PHOTO PREVIEW -->
        <section class="preview-panel">

            <div class="preview-heading">
                <span>YOUR FRAMES</span>
                <span id="frameProgress">0/<?= $maxFrames ?></span>
            </div>

            <div class="frame-list" id="frameList"></div>

            <div class="frame-counter">
                <?= htmlspecialchars($transaction['name']) ?>
            </div>

            <button class="finish-btn" id="finishBtn" disabled>
                CONTINUE TO EDITOR ↗
            </button>

            <p class="booth-note">
                * You can retake any photo before continuing.
                Make sure every frame is ready.
            </p>

        </section>

    </div>

</main>


<script>
const MAX_FRAMES = <?= $maxFrames ?>;
const video = document.getElementById('cameraVideo');
const canvas = document.getElementById('cameraCanvas');
const ctx = canvas.getContext('2d');

const takeBtn = document.getElementById('takePhotoBtn');
const retakeLastBtn = document.getElementById('retakeLastBtn');
const finishBtn = document.getElementById('finishBtn');
const countdown = document.getElementById('countdown');
const cameraMessage = document.getElementById('cameraMessage');
const frameList = document.getElementById('frameList');
const frameProgress = document.getElementById('frameProgress');
const layoutButtons = document.querySelectorAll('[data-layout]');
const isSignature = <?= $isSignature ? 'true' : 'false' ?>;
const allowedLayouts = isSignature ? ['2x3'] : ['1x4', '2x2'];
const defaultLayout = isSignature ? '2x3' : '1x4';

let currentLayout = localStorage.getItem('photoboothLayout') || defaultLayout;
if (!allowedLayouts.includes(currentLayout)) {
    currentLayout = defaultLayout;
}

let photos = [];
let cameraReady = false;
let busy = false;
let retakeIndex = null;


// LAYOUT SELECTION
function applyLayout(layout) {
    if (!allowedLayouts.includes(layout)) return;

    currentLayout = layout;
    localStorage.setItem('photoboothLayout', currentLayout);

    layoutButtons.forEach(button => {
        button.classList.toggle('active', button.dataset.layout === currentLayout);
    });

    frameList.style.gridTemplateColumns =
        currentLayout === '1x4' ? '1fr' : 'repeat(2, minmax(0, 1fr))';

    const layoutLabels = {
        '1x4': 'Layout aktif: 1 × 4 (empat foto vertikal).',
        '2x2': 'Layout aktif: 2 × 2 (empat foto dalam grid).',
        '2x3': 'Layout aktif: 2 × 3 (enam foto dalam grid).'
    };

    const note = document.getElementById('layoutCurrentNote');
    if (note) note.textContent = layoutLabels[currentLayout] || '';
}

layoutButtons.forEach(button => {
    button.addEventListener('click', () => {
        if (photos.length > 0) {
            const confirmed = confirm('Mengubah layout akan mengatur ulang sesi foto. Lanjutkan?');
            if (!confirmed) return;
            photos = [];
            retakeIndex = null;
            localStorage.removeItem('photoboothPhotos');
            renderFrames();
        }
        applyLayout(button.dataset.layout);
    });
});

// OPEN CAMERA
async function startCamera() {

    try {

        const stream = await navigator.mediaDevices.getUserMedia({
            video: {
                facingMode: 'user',
                width: { ideal: 1280 },
                height: { ideal: 720 }
            },
            audio: false
        });

        video.srcObject = stream;

        await video.play();

        cameraReady = true;
        takeBtn.disabled = false;

        cameraMessage.textContent = 'Camera ready. Strike a pose!';

    } catch (error) {

        cameraMessage.textContent =
            'Camera unavailable. Please allow camera access.';

        console.error(error);
    }
}


// COUNTDOWN
function startCountdown() {

    if (busy || !cameraReady) return;

    if (retakeIndex === null && photos.length >= MAX_FRAMES) return;

    busy = true;
    takeBtn.disabled = true;
    retakeLastBtn.disabled = true;

    let count = 3;

    countdown.textContent = count;

    const timer = setInterval(() => {

        count--;

        if (count > 0) {

            countdown.textContent = count;

        } else {

            clearInterval(timer);
            countdown.textContent = '';

            capturePhoto();

        }

    }, 1000);
}


// CAPTURE PHOTO
function capturePhoto() {

    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;

    // Save the captured photo in its normal, non-mirrored orientation.
    // The live camera preview remains mirrored through the CSS on #cameraVideo.
    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

    const photoData = canvas.toDataURL('image/jpeg', 0.92);

    if (retakeIndex !== null) {

        photos[retakeIndex] = photoData;
        retakeIndex = null;

    } else {

        photos.push(photoData);

    }

    renderFrames();

    busy = false;
    takeBtn.disabled = !cameraReady || photos.length >= MAX_FRAMES;
    retakeLastBtn.disabled = photos.length === 0;
    cameraMessage.textContent = 'Beautiful! Frame captured.';
}


// RENDER FRAMES
function renderFrames() {

    frameList.innerHTML = '';

    for (let i = 0; i < MAX_FRAMES; i++) {

        const slot = document.createElement('div');
        slot.className = 'frame-slot';

        if (photos[i]) {

            const img = document.createElement('img');
            img.src = photos[i];

            const number = document.createElement('span');
            number.className = 'frame-number';
            number.textContent = '0' + (i + 1);

            const retake = document.createElement('button');
            retake.className = 'retake-btn';
            retake.textContent = 'RETAKE';

            retake.onclick = () => {
                retakeIndex = i;
                startCountdown();
            };

            slot.appendChild(img);
            slot.appendChild(number);
            slot.appendChild(retake);

        } else {

            slot.textContent = 'FRAME ' + (i + 1);

        }

        frameList.appendChild(slot);
    }

    frameProgress.textContent = photos.length + '/' + MAX_FRAMES;

    finishBtn.disabled = photos.length !== MAX_FRAMES;

    takeBtn.disabled = !cameraReady || photos.length >= MAX_FRAMES;

    retakeLastBtn.disabled = photos.length === 0;
}


// RETAKE LAST PHOTO
retakeLastBtn.onclick = () => {

    if (photos.length === 0) return;

    retakeIndex = photos.length - 1;
    startCountdown();
};


// TAKE PHOTO
takeBtn.onclick = startCountdown;


// CONTINUE TO EDITOR
finishBtn.onclick = () => {

    if (photos.length !== MAX_FRAMES) return;

    localStorage.setItem(
        'photoboothPhotos',
        JSON.stringify(photos)
    );

    localStorage.setItem('photoboothLayout', currentLayout);
    window.location.href = 'editor.php';
};


// INITIALIZE
applyLayout(currentLayout);
renderFrames();
startCamera();
</script>

</body>
</html>

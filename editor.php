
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
$packageName = $transaction['name'] ?? ($isSignature ? 'Signature Strip' : 'Classic Strip');
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Photo Editor | The Photo Room</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        .editor-page {
            padding: 60px 6% 100px;
        }

        .editor-heading {
            text-align: center;
            margin-bottom: 50px;
        }

        .editor-heading h1 {
            font-size: clamp(40px, 5vw, 65px);
            margin: 20px 0;
            letter-spacing: -2px;
        }

        .editor-heading h1 span {
            font-family: 'Playfair Display', serif;
            font-style: italic;
            color: var(--brown);
        }

        .editor-layout {
            display: grid;
            grid-template-columns: 1fr 340px;
            gap: 35px;
            max-width: 1100px;
            margin: auto;
            align-items: start;
        }

        .editor-preview {
            background: var(--paper);
            border: 1px solid var(--border);
            padding: 35px;
            display: flex;
            justify-content: center;
        }

        #stripCanvas {
            width: 100%;
            max-width: 350px;
            height: auto;
            box-shadow: 0 20px 40px rgba(45,30,20,.12);
        }

        .editor-controls {
            background: var(--white);
            border: 1px solid var(--border);
            padding: 25px;
        }

        .editor-section {
            margin-bottom: 30px;
        }

        .editor-section-title {
            font-family: 'DM Mono', monospace;
            font-size: 10px;
            letter-spacing: 2px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--border);
            margin-bottom: 15px;
        }

        .filter-options,
        .template-options,
        .color-options {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
        }

        .editor-option {
            padding: 12px;
            border: 1px solid var(--border);
            background: var(--cream);
            cursor: pointer;
            font-size: 11px;
            color: var(--dark);
        }

        .editor-option.active {
            background: var(--dark);
            color: var(--cream);
            border-color: var(--dark);
        }

        .editor-option:hover {
            opacity: .75;
        }

        .editor-actions {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .editor-action {
            width: 100%;
            padding: 17px;
            background: var(--dark);
            color: var(--cream);
            border: none;
            cursor: pointer;
            font-family: 'DM Mono', monospace;
            font-size: 10px;
            letter-spacing: 1px;
        }

        .editor-action.secondary {
            background: transparent;
            color: var(--dark);
            border: 1px solid var(--border);
        }

        .editor-note {
            font-size: 10px;
            color: var(--muted);
            line-height: 1.8;
            margin-top: 20px;
        }

        @media(max-width: 850px) {
            .editor-layout {
                grid-template-columns: 1fr;
            }

            .editor-controls {
                order: -1;
            }
        }

        .package-benefit {
            padding: 16px;
            margin-bottom: 24px;
            border: 1px solid var(--border);
            background: var(--paper);
        }

        .package-benefit strong {
            display: block;
            font-family: 'DM Mono', monospace;
            font-size: 11px;
            letter-spacing: 1px;
            margin-bottom: 8px;
            color: var(--dark);
        }

        .package-benefit p {
            margin: 0;
            color: var(--muted);
            font-size: 10px;
            line-height: 1.8;
        }

        .package-benefit .package-tag {
            display: inline-block;
            margin-bottom: 8px;
            padding: 5px 8px;
            background: var(--dark);
            color: var(--cream);
            font-family: 'DM Mono', monospace;
            font-size: 9px;
            letter-spacing: 1px;
        }

        .template-options {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .template-option {
            min-height: 94px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .template-thumb {
            width: 40px;
            height: 52px;
            display: block;
            position: relative;
            background: #f2e8d8;
            border: 3px solid #75543f;
            box-shadow: inset 0 0 0 2px #d8c2a4;
        }

        .template-thumb::before {
            content: "";
            position: absolute;
            inset: 6px 4px;
            background: repeating-linear-gradient(
                to bottom,
                rgba(117,84,63,.65) 0 1px,
                transparent 1px 8px
            );
        }

        .template-thumb.vintage {
            background: #ead7b9;
            border: 4px double #79533d;
        }

        .template-thumb.retro {
            background: #f0d7ad;
            border: 4px solid #a33d2d;
            box-shadow: inset 0 0 0 3px #e7b96d;
        }

        .template-thumb.film {
            background: #211b17;
            border: 4px solid #211b17;
            box-shadow: inset 0 0 0 2px #f3e9d8;
        }

        .template-thumb.minimal {
            background: #fbf8f1;
            border: 1px solid #b9aa96;
            box-shadow: none;
        }

        .template-thumb.polaroid {
            background: #fffdf8;
            border: 5px solid #fff;
            border-bottom-width: 13px;
            box-shadow: 0 1px 4px rgba(0,0,0,.2);
        }

        .template-thumb.floral {
            background: #f3e4d8;
            border: 3px solid #9a7861;
            box-shadow: inset 0 0 0 2px #f8eee3;
        }

        .template-thumb.midnight {
            background: #292433;
            border: 3px solid #17151d;
            box-shadow: inset 0 0 0 2px #c7a76c;
        }

        .template-label {
            font-size: 10px;
        }

        .editor-actions {
            margin-top: 8px;
        }

        #doneBtn:disabled {
            opacity: .45;
            cursor: not-allowed;
        }

        .editor-note {
            margin-top: 12px;
        }

        .layout-info {
            margin-bottom: 18px;
            padding: 10px 12px;
            border-left: 2px solid var(--brown);
            background: var(--paper);
            color: var(--muted);
            font-family: 'DM Mono', monospace;
            font-size: 10px;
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

    <span class="nav-button">PHOTO EDITOR</span>

</header>


<main class="editor-page">

    <div class="editor-heading">

        <span class="section-label">05 — PHOTO EDITING</span>

        <h1>
            Made to keep,<br>
            <span>made to remember.</span>
        </h1>

        <p>Give your memories a little vintage touch.</p>

    </div>


    <div class="editor-layout">

        <!-- PREVIEW -->
        <section class="editor-preview">

            <canvas id="stripCanvas"></canvas>

        </section>


        <!-- CONTROLS -->
        <aside class="editor-controls">

            <div class="package-benefit">
                <span class="package-tag">
                    <?= $isSignature ? 'SIGNATURE STRIP · 6 FRAMES' : 'CLASSIC STRIP · 4 FRAMES' ?>
                </span>
                <strong><?= htmlspecialchars($packageName, ENT_QUOTES, 'UTF-8') ?></strong>
                <p>
                    <?= $isSignature
                        ? 'Nikmati pilihan filter yang lebih lengkap dan seluruh koleksi frame template eksklusif.'
                        : 'Paket Classic menyediakan pilihan filter dan frame template esensial.' ?>
                </p>
            </div>

            <div class="layout-info">
                LAYOUT: <strong id="layoutLabel">Loading...</strong>
            </div>

            <div class="editor-section">
                <div class="editor-section-title">01 — PHOTO FILTER</div>
                <div class="filter-options" id="filterOptions"></div>
            </div>

            <div class="editor-section">
                <div class="editor-section-title">02 — FRAME TEMPLATE</div>
                <div class="template-options" id="frameTemplateOptions"></div>
            </div>

            <div class="editor-actions">
                <button type="button" class="editor-action" id="doneBtn">
                    DONE ↗
                </button>
            </div>

            <p class="editor-note" id="saveStatus">
                Selesaikan pengeditan, lalu tekan DONE untuk menyimpan hasil foto.
            </p>

        </aside>

    </div>

</main>


<footer class="footer">

    <div class="footer-top">
        <a href="index.php" class="logo">
            THE PHOTO <span>ROOM.</span>
        </a>

        <span>YOUR LITTLE RETRO PHOTO STUDIO.</span>
    </div>

    <div class="footer-bottom">
        <span>© 2026 THE PHOTO ROOM</span>
        <span>MADE FOR YOUR MEMORIES ✳</span>
    </div>

</footer>


<script>
'use strict';

const canvas = document.getElementById('stripCanvas');
const ctx = canvas.getContext('2d');

const maxFrames = <?= $maxFrames ?>;
const isSignature = <?= $isSignature ? 'true' : 'false' ?>;
const photos = JSON.parse(localStorage.getItem('photoboothPhotos') || '[]');

const allowedLayouts = isSignature ? ['2x3'] : ['1x4', '2x2'];
let currentLayout = localStorage.getItem('photoboothLayout') || (isSignature ? '2x3' : '1x4');

if (!allowedLayouts.includes(currentLayout)) {
    currentLayout = isSignature ? '2x3' : '1x4';
    localStorage.setItem('photoboothLayout', currentLayout);
}

const layoutLabel = document.getElementById('layoutLabel');
layoutLabel.textContent = currentLayout.replace('x', ' × ');

let currentFilter = 'original';
let currentTemplate = 'classic';

const filterOptions = isSignature
    ? [
        { id:'original', name:'Original', css:'none' },
        { id:'sepia', name:'Sepia', css:'sepia(.85) contrast(1.05)' },
        { id:'bw', name:'B&W', css:'grayscale(1) contrast(1.15)' },
        { id:'vintage', name:'Vintage', css:'sepia(.35) saturate(.8) contrast(.9) brightness(1.05)' },
        { id:'retro', name:'Retro', css:'sepia(.25) saturate(1.35) contrast(1.12)' },
        { id:'film', name:'Film', css:'contrast(.9) saturate(.75) brightness(1.08)' },
        { id:'warm', name:'Warm', css:'sepia(.18) saturate(1.25)' },
        { id:'fade', name:'Fade', css:'contrast(.82) brightness(1.12) saturate(.7)' }
    ]
    : [
        { id:'original', name:'Original', css:'none' },
        { id:'sepia', name:'Sepia', css:'sepia(.85) contrast(1.05)' },
        { id:'bw', name:'B&W', css:'grayscale(1) contrast(1.15)' },
        { id:'vintage', name:'Vintage', css:'sepia(.35) saturate(.8) contrast(.9) brightness(1.05)' }
    ];

const frameTemplates = isSignature
    ? [
        { id:'classic', name:'Classic' },
        { id:'vintage', name:'Vintage' },
        { id:'retro', name:'Retro' },
        { id:'film', name:'Film Border' },
        { id:'minimal', name:'Minimal' },
        { id:'polaroid', name:'Polaroid' },
        { id:'floral', name:'Floral' },
        { id:'midnight', name:'Midnight' }
    ]
    : [
        { id:'classic', name:'Classic' },
        { id:'vintage', name:'Vintage' },
        { id:'retro', name:'Retro' }
    ];

if (!frameTemplates.some(item => item.id === currentTemplate)) {
    currentTemplate = 'classic';
}

const images = [];

function renderOptionButtons() {
    const filterContainer = document.getElementById('filterOptions');
    const templateContainer = document.getElementById('frameTemplateOptions');

    filterContainer.innerHTML = '';
    templateContainer.innerHTML = '';

    filterOptions.forEach(item => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'editor-option' + (item.id === currentFilter ? ' active' : '');
        button.dataset.filter = item.id;
        button.textContent = item.name;
        button.addEventListener('click', () => {
            currentFilter = item.id;
            updateActiveOptions();
            renderStrip();
        });
        filterContainer.appendChild(button);
    });

    frameTemplates.forEach(item => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'editor-option template-option' + (item.id === currentTemplate ? ' active' : '');
        button.dataset.template = item.id;

        const thumb = document.createElement('span');
        thumb.className = 'template-thumb ' + item.id;

        const label = document.createElement('span');
        label.className = 'template-label';
        label.textContent = item.name;

        button.appendChild(thumb);
        button.appendChild(label);

        button.addEventListener('click', () => {
            currentTemplate = item.id;
            updateActiveOptions();
            renderStrip();
        });

        templateContainer.appendChild(button);
    });
}

function updateActiveOptions() {
    document.querySelectorAll('[data-filter]').forEach(button => {
        button.classList.toggle('active', button.dataset.filter === currentFilter);
    });
    document.querySelectorAll('[data-template]').forEach(button => {
        button.classList.toggle('active', button.dataset.template === currentTemplate);
    });
}

function getFilterCss() {
    const selected = filterOptions.find(item => item.id === currentFilter);
    return selected ? selected.css : 'none';
}

function drawCover(image, x, y, width, height) {
    const imageRatio = image.width / image.height;
    const boxRatio = width / height;
    let sourceX = 0, sourceY = 0, sourceWidth = image.width, sourceHeight = image.height;

    if (imageRatio > boxRatio) {
        sourceWidth = image.height * boxRatio;
        sourceX = (image.width - sourceWidth) / 2;
    } else {
        sourceHeight = image.width / boxRatio;
        sourceY = (image.height - sourceHeight) / 2;
    }

    ctx.drawImage(image, sourceX, sourceY, sourceWidth, sourceHeight, x, y, width, height);
}

function drawFlower(x, y, size, color) {
    ctx.save();
    ctx.fillStyle = color;
    for (let i = 0; i < 6; i++) {
        const angle = Math.PI * 2 * i / 6;
        ctx.beginPath();
        ctx.ellipse(
            x + Math.cos(angle) * size * .62,
            y + Math.sin(angle) * size * .62,
            size * .42, size * .27, angle, 0, Math.PI * 2
        );
        ctx.fill();
    }
    ctx.fillStyle = '#D6A84F';
    ctx.beginPath();
    ctx.arc(x, y, size * .22, 0, Math.PI * 2);
    ctx.fill();
    ctx.restore();
}

function drawStar(x, y, radius, color) {
    ctx.save();
    ctx.fillStyle = color;
    ctx.beginPath();
    for (let i = 0; i < 10; i++) {
        const angle = -Math.PI / 2 + i * Math.PI / 5;
        const r = i % 2 === 0 ? radius : radius * .42;
        const px = x + Math.cos(angle) * r;
        const py = y + Math.sin(angle) * r;
        if (i === 0) ctx.moveTo(px, py); else ctx.lineTo(px, py);
    }
    ctx.closePath();
    ctx.fill();
    ctx.restore();
}

function drawTemplateBackground(W, H, ink, accent) {
    const template = currentTemplate;

    const backgrounds = {
        classic:'#F3E9D8',
        vintage:'#EAD9BD',
        retro:'#F4E1C4',
        film:'#211B17',
        minimal:'#FAF8F2',
        polaroid:'#E8E3D9',
        floral:'#F4E4D9',
        midnight:'#282432'
    };

    ctx.fillStyle = backgrounds[template] || '#F3E9D8';
    ctx.fillRect(0, 0, W, H);

    // A subtle paper grain/line texture
    if (['vintage','floral','polaroid'].includes(template)) {
        ctx.save();
        ctx.strokeStyle = 'rgba(117,84,63,.09)';
        ctx.lineWidth = 1;
        for (let y = 36; y < H - 25; y += 28) {
            ctx.beginPath();
            ctx.moveTo(28, y);
            ctx.lineTo(W - 28, y);
            ctx.stroke();
        }
        ctx.restore();
    }

    if (template !== 'minimal') {
        ctx.strokeStyle = ink;
        ctx.lineWidth = template === 'vintage' ? 5 : 2;
        ctx.strokeRect(15, 15, W - 30, H - 30);
        ctx.strokeStyle = accent;
        ctx.lineWidth = 1.5;
        ctx.strokeRect(25, 25, W - 50, H - 50);
    }

    if (template === 'retro') {
        ctx.fillStyle = '#9D3B2D';
        ctx.fillRect(28, 28, W - 56, 12);
        ctx.fillRect(28, H - 40, W - 56, 12);
        for (let x = 34; x < W - 35; x += 30) {
            ctx.fillStyle = (Math.floor(x / 30) % 2) ? '#E9B96A' : '#9D3B2D';
            ctx.fillRect(x, 28, 15, 12);
            ctx.fillRect(x, H - 40, 15, 12);
        }
    }

    if (template === 'film') {
        ctx.fillStyle = '#15110F';
        ctx.fillRect(28, 28, W - 56, H - 56);
    }

    if (template === 'midnight') {
        ctx.fillStyle = '#211D29';
        ctx.fillRect(28, 28, W - 56, H - 56);
        ctx.strokeStyle = '#C7A76C';
        ctx.lineWidth = 2;
        ctx.strokeRect(40, 40, W - 80, H - 80);
    }

    if (template === 'floral') {
        drawFlower(48, 55, 18, '#C47B78');
        drawFlower(W - 48, 55, 16, '#D5A17B');
        drawFlower(48, H - 48, 16, '#D5A17B');
        drawFlower(W - 48, H - 48, 18, '#C47B78');
    }

    if (template === 'midnight') {
        drawStar(52, 55, 12, '#D5B36A');
        drawStar(W - 52, 55, 12, '#D5B36A');
        drawStar(52, H - 52, 12, '#D5B36A');
        drawStar(W - 52, H - 52, 12, '#D5B36A');
    }
}

function drawFrameMat(x, y, cellW, cellH, ink, accent, index) {
    const t = currentTemplate;

    if (t === 'polaroid') {
        ctx.fillStyle = '#FFFDF8';
        ctx.fillRect(x - 10, y - 10, cellW + 20, cellH + 44);
        ctx.strokeStyle = '#D8D0C5';
        ctx.lineWidth = 1;
        ctx.strokeRect(x - 10, y - 10, cellW + 20, cellH + 44);
        return;
    }

    if (t === 'vintage') {
        ctx.fillStyle = '#E9D7B9';
        ctx.fillRect(x - 10, y - 10, cellW + 20, cellH + 20);
        ctx.strokeStyle = '#76523D';
        ctx.lineWidth = 5;
        ctx.strokeRect(x - 10, y - 10, cellW + 20, cellH + 20);
        ctx.strokeStyle = '#C19A69';
        ctx.lineWidth = 1.5;
        ctx.strokeRect(x - 4, y - 4, cellW + 8, cellH + 8);
        return;
    }

    if (t === 'retro') {
        ctx.fillStyle = '#F5DDB6';
        ctx.fillRect(x - 10, y - 10, cellW + 20, cellH + 20);
        ctx.strokeStyle = '#A23C2D';
        ctx.lineWidth = 5;
        ctx.strokeRect(x - 10, y - 10, cellW + 20, cellH + 20);
        ctx.strokeStyle = '#D5A34D';
        ctx.lineWidth = 2;
        ctx.strokeRect(x - 4, y - 4, cellW + 8, cellH + 8);
        return;
    }

    if (t === 'film') {
        ctx.fillStyle = '#171310';
        ctx.fillRect(x - 16, y - 8, cellW + 32, cellH + 16);
        ctx.fillStyle = '#F1E7D7';
        for (let py = y - 3; py < y + cellH; py += 23) {
            ctx.fillRect(x - 12, py, 7, 12);
            ctx.fillRect(x + cellW + 5, py, 7, 12);
        }
        return;
    }

    if (t === 'floral') {
        ctx.fillStyle = '#F7EADF';
        ctx.fillRect(x - 10, y - 10, cellW + 20, cellH + 20);
        ctx.strokeStyle = '#A87970';
        ctx.lineWidth = 3;
        ctx.strokeRect(x - 10, y - 10, cellW + 20, cellH + 20);
        return;
    }

    if (t === 'midnight') {
        ctx.fillStyle = '#302B3B';
        ctx.fillRect(x - 10, y - 10, cellW + 20, cellH + 20);
        ctx.strokeStyle = '#C7A76C';
        ctx.lineWidth = 3;
        ctx.strokeRect(x - 10, y - 10, cellW + 20, cellH + 20);
        return;
    }

    if (t === 'minimal') {
        ctx.fillStyle = '#FFFFFF';
        ctx.fillRect(x - 5, y - 5, cellW + 10, cellH + 10);
        ctx.strokeStyle = '#D8D0C5';
        ctx.lineWidth = 1;
        ctx.strokeRect(x - 5, y - 5, cellW + 10, cellH + 10);
        return;
    }

    // Classic
    ctx.fillStyle = '#F8F0E3';
    ctx.fillRect(x - 7, y - 7, cellW + 14, cellH + 14);
    ctx.strokeStyle = '#76543F';
    ctx.lineWidth = 2;
    ctx.strokeRect(x - 7, y - 7, cellW + 14, cellH + 14);
    ctx.strokeStyle = '#C9AD89';
    ctx.lineWidth = 1;
    ctx.strokeRect(x - 3, y - 3, cellW + 6, cellH + 6);
}

function loadPhotos() {
    if (!Array.isArray(photos) || photos.length !== maxFrames) {
        alert('Foto belum lengkap. Silakan kembali ke Camera Booth.');
        window.location.href = 'camera.php';
        return;
    }

    photos.forEach((photo, index) => {
        const image = new Image();
        image.onload = () => {
            images[index] = image;
            if (images.filter(Boolean).length === maxFrames) {
                renderStrip();
                document.getElementById('doneBtn').disabled = false;
            }
        };
        image.onerror = () => {
            alert('Salah satu foto gagal dimuat. Silakan ulangi sesi kamera.');
            window.location.href = 'camera.php';
        };
        image.src = photo;
    });
}

function renderStrip() {
    if (images.length !== maxFrames || images.some(image => !image)) return;

    const columns = currentLayout === '1x4' ? 1 : 2;
    const rows = Math.ceil(maxFrames / columns);
    const W = currentLayout === '1x4' ? 500 : 760;
    const pad = currentLayout === '1x4' ? 48 : 54;
    const headerH = 120;
    const footerH = 100;
    const gapX = columns === 1 ? 0 : 28;
    const gapY = currentLayout === '2x3' ? 28 : 30;
    const cellW = (W - pad * 2 - gapX * (columns - 1)) / columns;
    const cellH = currentLayout === '1x4' ? 365 : (currentLayout === '2x3' ? 285 : 340);
    const rowBlockH = cellH + 34;
    const H = pad + headerH + rows * rowBlockH + (rows - 1) * gapY + footerH + pad;

    canvas.width = W;
    canvas.height = H;

    const ink = currentTemplate === 'film' || currentTemplate === 'midnight'
        ? '#F4E8D5'
        : '#75543F';
    const accent = currentTemplate === 'retro' ? '#A33D2D'
        : currentTemplate === 'midnight' ? '#C7A76C'
        : '#B18A63';

    drawTemplateBackground(W, H, ink, accent);

    // Title and subtitle
    ctx.fillStyle = currentTemplate === 'midnight' ? '#E8C98D' : ink;
    ctx.textAlign = 'center';
    ctx.font = `bold ${currentLayout === '1x4' ? 25 : 29}px Georgia`;
    ctx.fillText(currentTemplate === 'retro' ? 'GOOD TIMES' : 'THE PHOTO ROOM', W / 2, 72);
    ctx.font = 'italic 17px Georgia';
    ctx.fillText('Analog Memories · Vol. 01', W / 2, 101);

    // Templates with decorative title details
    if (currentTemplate === 'vintage') {
        ctx.font = '24px Georgia';
        ctx.fillText('❧', W / 2, 126);
    } else if (currentTemplate === 'floral') {
        drawFlower(W / 2 - 95, 91, 10, '#C47B78');
        drawFlower(W / 2 + 95, 91, 10, '#D5A17B');
    } else if (currentTemplate === 'retro') {
        drawStar(W / 2 - 125, 78, 9, '#A33D2D');
        drawStar(W / 2 + 125, 78, 9, '#A33D2D');
    }

    images.forEach((image, index) => {
        const column = index % columns;
        const row = Math.floor(index / columns);
        const x = pad + column * (cellW + gapX);
        const y = pad + headerH + row * (rowBlockH + gapY);

        ctx.save();
        ctx.shadowColor = 'rgba(35,25,18,.16)';
        ctx.shadowBlur = currentTemplate === 'polaroid' ? 9 : 3;
        ctx.shadowOffsetY = 2;
        drawFrameMat(x, y, cellW, cellH, ink, accent, index);
        ctx.restore();

        ctx.save();
        ctx.filter = getFilterCss();
        drawCover(image, x, y, cellW, cellH);
        ctx.restore();

        // Subtle photo edge
        ctx.strokeStyle = currentTemplate === 'midnight' ? '#C7A76C' : 'rgba(70,48,32,.55)';
        ctx.lineWidth = currentTemplate === 'minimal' ? 1 : 2;
        ctx.strokeRect(x, y, cellW, cellH);

        if (currentTemplate === 'floral') {
            drawFlower(x - 7, y - 7, 11, '#C47B78');
            drawFlower(x + cellW + 7, y + cellH + 7, 10, '#D5A17B');
        } else if (currentTemplate === 'midnight') {
            drawStar(x - 8, y - 8, 8, '#D5B36A');
            drawStar(x + cellW + 8, y + cellH + 8, 8, '#D5B36A');
        } else if (currentTemplate === 'retro') {
            drawStar(x + cellW / 2, y - 14, 8, '#A33D2D');
        }

        if (currentTemplate === 'polaroid') {
            ctx.fillStyle = '#65503E';
            ctx.textAlign = 'center';
            ctx.font = 'italic 14px Georgia';
            ctx.fillText('memory no. ' + String(index + 1).padStart(2, '0'), x + cellW / 2, y + cellH + 25);
        } else if (currentTemplate !== 'minimal') {
            ctx.fillStyle = currentTemplate === 'midnight' ? '#E8C98D' : ink;
            ctx.textAlign = 'left';
            ctx.font = '10px monospace';
            ctx.fillText('FRAME ' + String(index + 1).padStart(2, '0'), x, y + cellH + 19);
        }
    });

    ctx.fillStyle = currentTemplate === 'midnight' ? '#E8C98D' : ink;
    ctx.textAlign = 'center';
    ctx.font = 'italic 22px Georgia';
    ctx.fillText('Memories never fade.', W / 2, H - 61);
    ctx.font = '10px monospace';
    ctx.fillText('35 MM · THE PHOTO ROOM · 2026', W / 2, H - 32);

    document.getElementById('doneBtn').disabled = false;
}

const doneBtn = document.getElementById('doneBtn');
const saveStatus = document.getElementById('saveStatus');

doneBtn.disabled = true;
doneBtn.addEventListener('click', async () => {
    if (!canvas.width || !canvas.height) {
        saveStatus.textContent = 'Photostrip belum siap. Tunggu semua foto selesai dimuat.';
        return;
    }

    try {
        doneBtn.disabled = true;
        doneBtn.textContent = 'SAVING...';
        saveStatus.textContent = 'Menyimpan hasil foto...';

        const payload = {
            image: canvas.toDataURL('image/png'),
            filter: currentFilter,
            template: currentTemplate,
            frame_color: 'cream',
            layout: currentLayout
        };

        const response = await fetch('save_photo.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });

        const responseText = await response.text();
        let result;

        try {
            result = JSON.parse(responseText);
        } catch (parseError) {
            console.error('Server response:', responseText);
            throw new Error('Server mengembalikan respons yang tidak valid. Periksa error PHP.');
        }

        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Gagal menyimpan foto.');
        }

        sessionStorage.setItem('photoSessionCode', result.session_code);
        window.location.href = 'result.php?session=' + encodeURIComponent(result.session_code);
    } catch (error) {
        console.error(error);
        saveStatus.textContent = 'Gagal menyimpan: ' + error.message;
        doneBtn.disabled = false;
        doneBtn.textContent = 'DONE ↗';
    }
});

renderOptionButtons();
loadPhotos();
</script>

</body>
</html>

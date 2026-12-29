<?php
session_start();

require_once __DIR__ . '/config/database.php';

/*
|--------------------------------------------------------------------------
| VALIDASI KODE SESI
|--------------------------------------------------------------------------
| Kode sesi dibuat oleh save_photo.php dalam format 32 karakter hex.
*/
$sessionCode = $_GET['session'] ?? '';

if (!is_string($sessionCode) || !preg_match('/\A[a-f0-9]{32}\z/i', $sessionCode)) {
    http_response_code(400);
    $pageError = 'Kode sesi tidak valid.';
    $photo = null;
} else {
    try {
        $stmt = $pdo->prepare("
            SELECT
                id,
                session_code,
                package_name,
                frame_count,
                filter_name,
                template_name,
                frame_color,
                layout_name,
                photo_path,
                created_at
            FROM photo_sessions
            WHERE session_code = :session_code
            LIMIT 1
        ");

        $stmt->execute([
            ':session_code' => strtolower($sessionCode)
        ]);

        $photo = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$photo) {
            http_response_code(404);
            $pageError = 'Data foto tidak ditemukan. Pastikan kode sesi yang digunakan benar.';
        } else {
            /*
            |--------------------------------------------------------------------------
            | VALIDASI LOKASI FILE
            |--------------------------------------------------------------------------
            | save_photo.php menyimpan hasil di storage/photos/{session_code}.png.
            | Path dibatasi agar tidak bisa membaca file di luar folder foto.
            */
            $expectedFileName = strtolower($sessionCode) . '.png';
            $expectedRelativePath = 'storage/photos/' . $expectedFileName;

            if ($photo['photo_path'] !== $expectedRelativePath) {
                http_response_code(404);
                $pageError = 'Lokasi file foto tidak sesuai dengan data sesi.';
                $photo = null;
            } else {
                $absolutePhotoPath = __DIR__ . DIRECTORY_SEPARATOR
                    . 'storage' . DIRECTORY_SEPARATOR
                    . 'photos' . DIRECTORY_SEPARATOR
                    . $expectedFileName;

                if (!is_file($absolutePhotoPath)) {
                    http_response_code(404);
                    $pageError = 'File foto tidak ditemukan di folder penyimpanan server.';
                    $photo = null;
                } else {
                    $photoUrl = $expectedRelativePath;
                }
            }
        }
    } catch (PDOException $e) {
        error_log('Result page database error: ' . $e->getMessage());
        http_response_code(500);
        $pageError = 'Terjadi gangguan saat mengambil data foto. Silakan coba lagi.';
        $photo = null;
    }
}

function h($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Your Memories | THE PHOTO ROOM</title>

    <!-- Sesuaikan dengan lokasi stylesheet utama project -->
    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        .result-page {
            min-height: 100vh;
            padding: 60px 20px;
            background: var(--cream, #eee4d3);
            color: var(--dark, #30241d);
            text-align: center;
        }

        .result-container {
            width: 100%;
            max-width: 850px;
            margin: 0 auto;
        }

        .result-eyebrow {
            font-family: 'DM Mono', monospace;
            font-size: 10px;
            letter-spacing: 2px;
            color: var(--muted, #8b7b6c);
        }

        .result-title {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: clamp(30px, 5vw, 46px);
            margin: 16px 0 12px;
        }

        .result-subtitle {
            margin: 0 0 35px;
            color: #76675b;
            line-height: 1.7;
        }

        .result-photo-wrap {
            display: inline-block;
            max-width: 100%;
            padding: 14px;
            background: var(--paper, #f7f0e5);
            border: 1px solid var(--border, #d9cbb8);
            box-shadow: 0 15px 40px rgba(0,0,0,.13);
            margin-bottom: 28px;
        }

        .result-photo {
            display: block;
            width: 100%;
            max-width: 480px;
            max-height: 72vh;
            object-fit: contain;
        }

        .result-actions {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 12px;
        }

        .result-button {
            display: inline-block;
            min-width: 190px;
            padding: 15px 24px;
            text-decoration: none;
            border: 1px solid var(--dark, #39291f);
            background: var(--dark, #39291f);
            color: var(--cream, #f5ead8);
            cursor: pointer;
            font-family: 'DM Mono', monospace;
            font-size: 10px;
            letter-spacing: 1px;
            transition: .2s ease;
        }

        .result-button:hover {
            opacity: .82;
            transform: translateY(-1px);
        }

        .result-button.secondary {
            background: transparent;
            color: var(--dark, #39291f);
        }

        .result-details {
            margin: 28px auto 0;
            max-width: 480px;
            padding: 18px;
            border: 1px solid var(--border, #d9cbb8);
            color: #76675b;
            font-size: 11px;
            line-height: 1.9;
            text-align: left;
        }

        .result-details strong {
            color: var(--dark, #39291f);
        }

        .result-session-code {
            margin-top: 12px;
            overflow-wrap: anywhere;
            font-family: 'DM Mono', monospace;
            font-size: 10px;
        }

        .result-error {
            max-width: 600px;
            margin: 35px auto;
            padding: 24px;
            background: #fffaf3;
            border: 1px solid #d7b9a3;
            color: #6c392e;
            line-height: 1.7;
        }

        .result-error a {
            color: inherit;
        }

        @media (max-width: 600px) {
            .result-page {
                padding: 40px 15px;
            }

            .result-photo-wrap {
                padding: 8px;
            }

            .result-button {
                width: 100%;
            }

            .result-details {
                padding: 14px;
            }
        }

        .result-actions {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            max-width: 760px;
            margin: 0 auto;
        }

        .result-button {
            display: flex;
            align-items: center;
            justify-content: center;
            min-width: 0;
            min-height: 56px;
            width: 100%;
        }

        .result-button.secondary {
            background: transparent;
            color: var(--dark, #39291f);
        }

        body.delivery-modal-open { overflow: hidden; }

        .delivery-modal {
            position: fixed;
            inset: 0;
            z-index: 9999;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 22px;
            background: rgba(28, 21, 16, .76);
            backdrop-filter: blur(5px);
            -webkit-backdrop-filter: blur(5px);
        }

        .delivery-modal.is-open {
            display: flex;
            animation: deliveryOverlayIn .24s ease both;
        }

        .delivery-dialog {
            box-sizing: border-box;
            width: 100%;
            max-width: 460px;
            padding: 34px 34px 30px;
            background: #f4ead8;
            border: 1px solid #d6c5aa;
            box-shadow: 0 28px 90px rgba(0,0,0,.30);
            text-align: left;
            animation: deliveryCardIn .34s cubic-bezier(.2,.8,.2,1) both;
        }

        .delivery-dialog h2 {
            margin: 0 0 9px;
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 29px;
            font-weight: 500;
            color: var(--dark, #39291f);
        }

        .delivery-dialog > p {
            margin: 0 0 22px;
            color: #76675b;
            font-size: 12px;
            line-height: 1.8;
        }

        .delivery-dialog label {
            display: block;
            margin-bottom: 8px;
            color: var(--dark, #39291f);
            font-family: 'DM Mono', monospace;
            font-size: 9px;
            letter-spacing: 1.2px;
        }

        .delivery-dialog input {
            box-sizing: border-box;
            width: 100%;
            min-height: 48px;
            padding: 13px 14px;
            border: 1px solid #d6c5aa;
            background: #fffdf8;
            color: var(--dark, #39291f);
            outline: none;
            font-size: 14px;
            transition: border-color .2s ease, box-shadow .2s ease;
        }

        .delivery-dialog input:focus {
            border-color: #9b755c;
            box-shadow: 0 0 0 3px rgba(155,117,92,.12);
        }

        .delivery-help {
            margin: 9px 0 0 !important;
            font-size: 10px !important;
            line-height: 1.6 !important;
        }

        .delivery-modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 23px;
        }

        .delivery-modal-actions button {
            min-width: 112px;
            min-height: 46px;
            padding: 12px 17px;
            border: 1px solid var(--dark, #39291f);
            background: var(--dark, #39291f);
            color: var(--cream, #f5ead8);
            cursor: pointer;
            font-family: 'DM Mono', monospace;
            font-size: 9px;
            letter-spacing: .8px;
            transition: background .2s ease, transform .2s ease;
        }

        .delivery-modal-actions button:hover:not(:disabled) {
            background: #624832;
            transform: translateY(-1px);
        }

        .delivery-modal-actions button.cancel {
            background: transparent;
            color: var(--dark, #39291f);
        }

        .delivery-modal-actions button:disabled {
            opacity: .55;
            cursor: wait;
        }

        .delivery-status {
            min-height: 18px;
            margin: 12px 0 0 !important;
            color: #8a3d30 !important;
            font-size: 11px !important;
            line-height: 1.6 !important;
        }

        .email-suggestion-button {
            display: none;
            margin-top: 9px;
            padding: 8px 11px;
            border: 1px solid #9b755c;
            background: #ede0ca;
            color: #39291f;
            cursor: pointer;
            font-family: 'DM Mono', monospace;
            font-size: 9px;
            letter-spacing: .4px;
        }

        .email-suggestion-button.is-visible { display: inline-flex; }

        .delivery-notice {
            position: fixed;
            inset: 0;
            z-index: 10000;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 22px;
            background: rgba(28, 21, 16, .76);
            backdrop-filter: blur(5px);
            -webkit-backdrop-filter: blur(5px);
        }

        .delivery-notice.is-open {
            display: flex;
            animation: deliveryOverlayIn .24s ease both;
        }

        .delivery-notice-card {
            position: relative;
            box-sizing: border-box;
            width: 100%;
            max-width: 460px;
            padding: 42px 38px 36px;
            overflow: hidden;
            background: #f4ead8;
            border: 1px solid #d6c5aa;
            box-shadow: 0 28px 90px rgba(0,0,0,.30);
            text-align: center;
            animation: deliveryCardIn .34s cubic-bezier(.2,.8,.2,1) both;
        }

        .delivery-notice-card::before,
        .delivery-notice-card::after {
            content: '';
            position: absolute;
            left: 18px;
            right: 18px;
            height: 1px;
            background: #d8c7ad;
        }
        .delivery-notice-card::before { top: 12px; }
        .delivery-notice-card::after { bottom: 12px; }

        .delivery-notice-mark {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 66px;
            height: 66px;
            margin: 0 auto 19px;
            border: 1px solid #9d8467;
            border-radius: 50%;
            color: #594331;
            font-family: Georgia, serif;
            font-size: 31px;
            line-height: 1;
        }

        .delivery-notice-eyebrow {
            margin: 0 0 9px !important;
            color: #8b7863 !important;
            font-family: 'DM Mono', monospace;
            font-size: 9px !important;
            letter-spacing: 2px;
        }

        .delivery-notice-card h3 {
            margin: 0 0 13px;
            font-family: 'Playfair Display', Georgia, serif;
            font-size: clamp(29px, 6vw, 36px);
            font-weight: 500;
            line-height: 1.2;
            color: var(--dark, #39291f);
        }

        .delivery-notice-divider {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            margin: 0 auto 15px;
            color: #a18a6b;
            font-size: 10px;
        }
        .delivery-notice-divider::before,
        .delivery-notice-divider::after {
            content: '';
            width: 36px;
            height: 1px;
            background: #d5c3a8;
        }

        .delivery-notice-card p.delivery-notice-message {
            max-width: 340px;
            margin: 0 auto 24px;
            color: #76675b;
            font-size: 13px;
            line-height: 1.85;
            overflow-wrap: anywhere;
        }

        .delivery-notice-card button {
            min-width: 190px;
            min-height: 52px;
            padding: 14px 22px;
            border: 1px solid var(--dark, #39291f);
            background: var(--dark, #39291f);
            color: var(--cream, #f5ead8);
            cursor: pointer;
            font-family: 'DM Mono', monospace;
            font-size: 9px;
            letter-spacing: 1px;
            transition: background .2s ease, transform .2s ease;
        }
        .delivery-notice-card button:hover {
            background: #624832;
            transform: translateY(-2px);
        }

        @keyframes deliveryOverlayIn { from { opacity: 0; } to { opacity: 1; } }
        @keyframes deliveryCardIn {
            from { opacity: 0; transform: translateY(12px) scale(.985); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        @media (max-width: 650px) {
            .result-actions { grid-template-columns: 1fr; }
            .delivery-dialog { padding: 27px 22px 24px; }
            .delivery-notice-card { padding: 38px 23px 32px; }
            .delivery-notice-card p.delivery-notice-message { font-size: 12px; }
            .delivery-notice-card button { width: 100%; }
            .delivery-modal-actions { flex-direction: column-reverse; }
            .delivery-modal-actions button { width: 100%; }
        }

    </style>
</head>

<body>

<main class="result-page">
    <div class="result-container">

        <?php if (!empty($pageError)): ?>

            <span class="result-eyebrow">THE PHOTO ROOM · PHOTO RESULT</span>
            <h1 class="result-title">Photo not available</h1>

            <div class="result-error">
                <?= h($pageError) ?>
                <p>
                    <a href="index.php">Kembali ke halaman utama</a>
                </p>
            </div>

        <?php else: ?>

            <span class="result-eyebrow">THE PHOTO ROOM · YOUR LITTLE RETRO PHOTO STUDIO</span>

            <h1 class="result-title">Your Memories</h1>

            <p class="result-subtitle">
                Thank you for capturing your moments with THE PHOTO ROOM.
            </p>

            <div class="result-photo-wrap">
                <img
                    src="<?= h($photoUrl) ?>"
                    alt="Hasil photobooth THE PHOTO ROOM"
                    class="result-photo"
                >
            </div>

            <div class="result-actions">
                <a
                    href="download_photo.php?session=<?= rawurlencode($photo['session_code']) ?>"
                    class="result-button"
                >
                    DOWNLOAD PHOTO
                </a>

                <button type="button" class="result-button secondary" id="openEmailModal">
                    SEND TO EMAIL
                </button>

            </div>

            <div style="max-width:360px; margin:12px auto 0;">
                <a
                    href="survey.php?session=<?= rawurlencode($photo['session_code']) ?>"
                    class="result-button secondary"
                >
                    FILL OUT THE SURVEY
                </a>
            </div>

            <p class="result-subtitle" style="margin-top:20px; margin-bottom:0;">
                Your edited photostrip is ready. Download your photo or send a copy to your email.
            </p>

            <div class="result-details">
                <div><strong>Package:</strong> <?= h($photo['package_name']) ?></div>
                <div><strong>Number of frames:</strong> <?= h($photo['frame_count']) ?></div>
                <div><strong>Filter:</strong> <?= h($photo['filter_name']) ?></div>
                <div><strong>Frame template:</strong> <?= h($photo['template_name']) ?></div>
                <div><strong>Layout:</strong> <?= h($photo['layout_name']) ?></div>
                <div class="result-session-code">
                    <strong>SESSION CODE:</strong><br>
                    <?= h($photo['session_code']) ?>
                </div>
            </div>

            <div style="margin-top:24px;">
                <a href="index.php" class="result-button secondary" style="max-width:240px; margin:auto;">
                    BACK TO HOME
                </a>
            </div>

            <!-- Email modal -->
            <div class="delivery-modal" id="emailModal" aria-hidden="true">
                <div class="delivery-dialog" role="dialog" aria-modal="true" aria-labelledby="emailModalTitle">
                    <p class="delivery-notice-eyebrow">THE PHOTO ROOM · PHOTO DELIVERY</p>
                    <h2 id="emailModalTitle">Send Your Memories</h2>
                    <p>Masukkan alamat email dengan benar. Hasil photostrip akan dikirim ke alamat tersebut.</p>
                    <form id="emailDeliveryForm" novalidate>
                        <label for="recipientEmail">EMAIL ADDRESS</label>
                        <input type="email" id="recipientEmail" name="email" placeholder="nama@email.com" required autocomplete="email" inputmode="email" spellcheck="false">
                        <p class="delivery-help">Periksa kembali ejaan nama dan domain email sebelum mengirim.</p>
                        <p class="delivery-status" id="emailDeliveryStatus" aria-live="polite"></p>
                        <button type="button" class="email-suggestion-button" id="applyEmailSuggestion">GUNAKAN SARAN EMAIL</button>
                        <div class="delivery-modal-actions">
                            <button type="button" class="cancel" data-close-modal="emailModal">BATAL</button>
                            <button type="submit" id="sendEmailBtn">KIRIM</button>
                        </div>
                    </form>
                </div>
            </div>


            <!-- Confirmation / error notice -->
            <div class="delivery-notice" id="deliveryNotice" aria-hidden="true">
                <div class="delivery-notice-card" role="alertdialog" aria-modal="true" aria-labelledby="deliveryNoticeTitle" aria-describedby="deliveryNoticeText">
                    <div class="delivery-notice-mark" id="deliveryNoticeIcon" aria-hidden="true">✓</div>
                    <p class="delivery-notice-eyebrow" id="deliveryNoticeEyebrow">THE PHOTO ROOM · EMAIL SENT</p>
                    <h3 id="deliveryNoticeTitle">Your Memories Are On Their Way</h3>
                    <div class="delivery-notice-divider" aria-hidden="true">✦</div>
                    <p class="delivery-notice-message" id="deliveryNoticeText"></p>
                    <button type="button" id="closeDeliveryNotice">KEMBALI KE HASIL FOTO</button>
                </div>
            </div>

        <?php endif; ?>

    </div>
</main>


<?php if (empty($pageError)): ?>
<script>
(function () {
    const sessionCode = <?= json_encode($photo['session_code']) ?>;

    const emailModal = document.getElementById('emailModal');
    const emailInput = document.getElementById('recipientEmail');
    const notice = document.getElementById('deliveryNotice');
    const noticeTitle = document.getElementById('deliveryNoticeTitle');
    const noticeText = document.getElementById('deliveryNoticeText');
    const noticeIcon = document.getElementById('deliveryNoticeIcon');
    const noticeEyebrow = document.getElementById('deliveryNoticeEyebrow');
    const statusElement = document.getElementById('emailDeliveryStatus');
    const suggestionButton = document.getElementById('applyEmailSuggestion');

    let pendingEmailSuggestion = '';

    // Common domain misspellings. A suggestion is shown for confirmation;
    // the site never silently changes the address entered by the visitor.
    const domainSuggestions = {
        'gmial.com': 'gmail.com',
        'gmai.com': 'gmail.com',
        'gmal.com': 'gmail.com',
        'gamil.com': 'gmail.com',
        'gmail.con': 'gmail.com',
        'gmail.cmo': 'gmail.com',
        'hotmial.com': 'hotmail.com',
        'hotmai.com': 'hotmail.com',
        'hotmal.com': 'hotmail.com',
        'hotmail.con': 'hotmail.com',
        'yaho.com': 'yahoo.com',
        'yahooo.com': 'yahoo.com',
        'yahho.com': 'yahoo.com',
        'yahoo.con': 'yahoo.com',
        'outlok.com': 'outlook.com',
        'outllok.com': 'outlook.com',
        'outlook.con': 'outlook.com',
        'iclould.com': 'icloud.com',
        'icloud.con': 'icloud.com'
    };

    function openModal(modal) {
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('delivery-modal-open');
        setTimeout(() => emailInput.focus(), 50);
    }

    function closeModal(modal) {
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('delivery-modal-open');
    }

    function showNotice(title, message, success) {
        noticeTitle.textContent = title;
        noticeText.textContent = message;
        noticeIcon.textContent = success ? '✓' : '!';
        noticeEyebrow.textContent = success
            ? 'THE PHOTO ROOM · EMAIL SENT'
            : 'THE PHOTO ROOM · DELIVERY NOTICE';
        notice.classList.add('is-open');
        notice.setAttribute('aria-hidden', 'false');
        document.body.classList.add('delivery-modal-open');
        document.getElementById('closeDeliveryNotice').focus();
    }

    function hideNotice() {
        notice.classList.remove('is-open');
        notice.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('delivery-modal-open');
    }

    function resetEmailWarning() {
        statusElement.textContent = '';
        pendingEmailSuggestion = '';
        suggestionButton.classList.remove('is-visible');
        suggestionButton.textContent = 'GUNAKAN SARAN EMAIL';
    }

    function getEmailSuggestion(email) {
        const atIndex = email.lastIndexOf('@');
        if (atIndex <= 0) return '';
        const localPart = email.slice(0, atIndex);
        const domain = email.slice(atIndex + 1).toLowerCase();
        const correctedDomain = domainSuggestions[domain];
        return correctedDomain ? localPart + '@' + correctedDomain : '';
    }

    function showEmailSuggestion(suggestion) {
        pendingEmailSuggestion = suggestion;
        statusElement.textContent = 'Kemungkinan ada salah ketik. Apakah maksud kamu ' + suggestion + '?';
        suggestionButton.textContent = 'GUNAKAN ' + suggestion;
        suggestionButton.classList.add('is-visible');
        emailInput.focus();
    }

    function validateEmailBeforeSend(email) {
        if (!email) {
            statusElement.textContent = 'Alamat email wajib diisi.';
            emailInput.focus();
            return false;
        }

        if (!emailInput.checkValidity()) {
            statusElement.textContent = 'Format alamat email belum benar. Periksa kembali, misalnya nama@email.com.';
            emailInput.focus();
            return false;
        }

        const suggestion = getEmailSuggestion(email);
        if (suggestion) {
            showEmailSuggestion(suggestion);
            return false;
        }

        return true;
    }

    document.getElementById('openEmailModal').addEventListener('click', () => openModal(emailModal));

    document.querySelectorAll('[data-close-modal]').forEach(button => {
        button.addEventListener('click', () => {
            const modal = document.getElementById(button.dataset.closeModal);
            closeModal(modal);
        });
    });

    emailModal.addEventListener('click', event => {
        if (event.target === emailModal) closeModal(emailModal);
    });

    emailInput.addEventListener('input', resetEmailWarning);

    suggestionButton.addEventListener('click', () => {
        if (!pendingEmailSuggestion) return;
        emailInput.value = pendingEmailSuggestion;
        resetEmailWarning();
        emailInput.focus();
    });

    document.getElementById('closeDeliveryNotice').addEventListener('click', hideNotice);

    async function submitDelivery(recipient, button) {
        button.disabled = true;
        const originalText = button.textContent;
        button.textContent = 'MENGIRIM...';
        statusElement.textContent = 'Mengirim photostrip ke alamat email kamu...';
        suggestionButton.classList.remove('is-visible');

        try {
            const response = await fetch('send_result.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    session_code: sessionCode,
                    method: 'email',
                    recipient: recipient
                })
            });

            const responseText = await response.text();
            let data;

            try {
                data = JSON.parse(responseText);
            } catch (error) {
                console.error('Delivery endpoint response:', responseText);
                throw new Error('Respons server tidak valid. Periksa konfigurasi backend.');
            }

            if (!response.ok || !data.success) {
                if (data.suggestion) {
                    showEmailSuggestion(data.suggestion);
                    return;
                }
                throw new Error(data.message || 'Pengiriman belum berhasil.');
            }

            closeModal(emailModal);
            statusElement.textContent = '';
            showNotice(
                'Your Memories Are On Their Way',
                'Photostrip sudah berhasil dikirim ke ' + recipient + '. Silakan periksa inbox dan folder spam apabila email belum terlihat.',
                true
            );

        } catch (error) {
            console.error(error);
            showNotice('Email Belum Berhasil Dikirim', error.message, false);
        } finally {
            button.disabled = false;
            button.textContent = originalText;
        }
    }


    document.getElementById('emailDeliveryForm').addEventListener('submit', event => {
        event.preventDefault();
        const email = emailInput.value.trim();
        resetEmailWarning();
        if (!validateEmailBeforeSend(email)) return;
        submitDelivery(email, document.getElementById('sendEmailBtn'));
    });

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            if (emailModal.classList.contains('is-open')) closeModal(emailModal);
            // The result notice can only be dismissed with its explicit button.
            if (notice.classList.contains('is-open')) event.preventDefault();
        }
    });
})();
</script>
<?php endif; ?>

</body>
</html>

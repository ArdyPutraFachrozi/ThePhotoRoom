<?php
session_start();
require_once __DIR__ . '/config/database.php';

$sessionCode = $_GET['session'] ?? '';
$pageError = '';

if (!is_string($sessionCode) || !preg_match('/\A[a-f0-9]{32}\z/i', $sessionCode)) {
    http_response_code(400);
    $pageError = 'Kode sesi tidak valid. Silakan kembali ke halaman hasil foto.';
} else {
    try {
        $stmt = $pdo->prepare('SELECT session_code FROM photo_sessions WHERE session_code = :session_code LIMIT 1');
        $stmt->execute([':session_code' => strtolower($sessionCode)]);
        $photoSession = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$photoSession) {
            http_response_code(404);
            $pageError = 'Sesi foto tidak ditemukan. Silakan kembali ke halaman hasil foto.';
        } else {
            $sessionCode = $photoSession['session_code'];
        }
    } catch (PDOException $e) {
        error_log('Survey page database error: ' . $e->getMessage());
        http_response_code(500);
        $pageError = 'Terjadi gangguan saat memuat survei. Silakan coba lagi.';
    }
}

function h($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$questions = [
    1  => 'Saya merasa akan sering menggunakan website THE PHOTO ROOM.',
    2  => 'Saya merasa website THE PHOTO ROOM terlalu rumit untuk digunakan.',
    3  => 'Saya merasa website THE PHOTO ROOM mudah digunakan.',
    4  => 'Saya membutuhkan bantuan orang lain untuk dapat menggunakan website THE PHOTO ROOM.',
    5  => 'Saya merasa berbagai fitur pada website THE PHOTO ROOM terintegrasi dengan baik.',
    6  => 'Saya merasa terdapat banyak hal yang tidak konsisten pada website THE PHOTO ROOM.',
    7  => 'Saya merasa kebanyakan orang akan mudah mempelajari penggunaan website THE PHOTO ROOM dengan cepat.',
    8  => 'Saya merasa website THE PHOTO ROOM sulit dan merepotkan untuk digunakan.',
    9  => 'Saya merasa percaya diri saat menggunakan website THE PHOTO ROOM.',
    10 => 'Saya perlu mempelajari banyak hal terlebih dahulu sebelum dapat menggunakan website THE PHOTO ROOM.'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Survey | THE PHOTO ROOM</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .survey-page {
            min-height: 100vh;
            padding: 54px 18px 70px;
            background: var(--cream, #eee4d3);
            color: var(--dark, #30241d);
        }
        .survey-container { width: 100%; max-width: 820px; margin: 0 auto; }
        .survey-eyebrow {
            font-family: 'DM Mono', monospace; font-size: 10px;
            letter-spacing: 2px; color: var(--muted, #8b7b6c);
        }
        .survey-title {
            margin: 14px 0 10px; text-align: center;
            font-family: 'Playfair Display', Georgia, serif;
            font-size: clamp(30px, 5vw, 44px);
        }
        .survey-intro {
            max-width: 640px; margin: 0 auto 30px; text-align: center;
            color: #76675b; font-size: 13px; line-height: 1.8;
        }
        .survey-scale {
            display: grid; grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 8px; margin: 0 0 18px; padding: 14px 16px;
            background: var(--paper, #f7f0e5); border: 1px solid var(--border, #d9cbb8);
            font-size: 11px; line-height: 1.5; text-align: center;
        }
        .survey-scale strong { display: block; margin-bottom: 3px; font-family: 'DM Mono', monospace; }
        .survey-question {
            box-sizing: border-box;
            width: 100%;
            min-width: 0;
            margin: 0 0 13px;
            padding: 20px 20px 18px;
            background: var(--paper, #f7f0e5);
            border: 1px solid var(--border, #d9cbb8);
        }
        /* Header diletakkan sebagai konten biasa, bukan legend yang memotong border fieldset. */
        .survey-question-heading {
            display: flex;
            align-items: flex-start;
            gap: 11px;
            width: 100%;
            margin: 0 0 18px;
            padding: 0;
        }
        .survey-question-text {
            display: block;
            min-width: 0;
            padding-top: 3px;
            font-size: 13px;
            line-height: 1.65;
            font-weight: 600;
        }
        .survey-number {
            display: inline-flex;
            flex: 0 0 29px;
            align-items: center;
            justify-content: center;
            width: 29px;
            height: 29px;
            margin: 0;
            border: 1px solid var(--border, #d9cbb8);
            border-radius: 50%;
            box-sizing: border-box;
            font-family: 'DM Mono', monospace;
            font-size: 10px;
            line-height: 1;
        }
        .survey-options { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 8px; }
        .survey-option { display: block; cursor: pointer; text-align: center; }
        .survey-option input { position: absolute; opacity: 0; pointer-events: none; }
        .survey-option span {
            display: flex; align-items: center; justify-content: center;
            min-height: 42px; border: 1px solid var(--border, #d9cbb8);
            background: #fffdf8; color: var(--dark, #39291f);
            font-family: 'DM Mono', monospace; font-size: 13px; transition: .15s ease;
        }
        .survey-option input:checked + span {
            background: var(--dark, #39291f); color: var(--cream, #f5ead8);
            border-color: var(--dark, #39291f);
        }
        .survey-option input:focus-visible + span { outline: 2px solid #9b755c; outline-offset: 2px; }
        .survey-option small { display: block; margin-top: 5px; color: #76675b; font-size: 9px; }
        .survey-actions { display: flex; justify-content: space-between; gap: 12px; margin-top: 24px; }
        .survey-button {
            display: inline-flex; align-items: center; justify-content: center;
            min-width: 150px; min-height: 52px; padding: 12px 22px;
            border: 1px solid var(--dark, #39291f); background: var(--dark, #39291f);
            color: var(--cream, #f5ead8); text-decoration: none; cursor: pointer;
            font-family: 'DM Mono', monospace; font-size: 10px; letter-spacing: 1px;
        }
        .survey-button.secondary { background: transparent; color: var(--dark, #39291f); }
        .survey-button:disabled { opacity: .55; cursor: wait; }
        .survey-status { min-height: 20px; margin-top: 15px; color: #8a3d30; text-align: center; font-size: 12px; }
        .survey-error {
            max-width: 600px; margin: 30px auto; padding: 22px;
            background: #fffaf3; border: 1px solid #d7b9a3; color: #6c392e; line-height: 1.7;
        }
        .survey-error a { color: inherit; }
        body.survey-modal-open { overflow: hidden; }
        .survey-thanks {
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
        .survey-thanks.is-open {
            display: flex;
            animation: surveyOverlayIn .24s ease both;
        }
        .survey-thanks-card {
            position: relative;
            box-sizing: border-box;
            width: 100%;
            max-width: 460px;
            padding: 42px 38px 36px;
            overflow: hidden;
            background: #f4ead8;
            border: 1px solid #d6c5aa;
            box-shadow: 0 28px 90px rgba(0, 0, 0, .30);
            text-align: center;
            animation: surveyCardIn .34s cubic-bezier(.2,.8,.2,1) both;
        }
        .survey-thanks-card::before,
        .survey-thanks-card::after {
            content: '';
            position: absolute;
            left: 18px;
            right: 18px;
            height: 1px;
            background: #d8c7ad;
        }
        .survey-thanks-card::before { top: 12px; }
        .survey-thanks-card::after { bottom: 12px; }
        .survey-thanks-mark {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 66px;
            height: 66px;
            margin: 0 auto 20px;
            border: 1px solid #9d8467;
            border-radius: 50%;
            color: #594331;
            font-family: Georgia, serif;
            font-size: 31px;
            line-height: 1;
        }
        .survey-thanks-eyebrow {
            margin: 0 0 9px;
            color: #8b7863;
            font-family: 'DM Mono', monospace;
            font-size: 9px;
            letter-spacing: 2px;
        }
        .survey-thanks-card h2 {
            margin: 0 0 13px;
            color: var(--dark, #39291f);
            font-family: 'Playfair Display', Georgia, serif;
            font-size: clamp(30px, 6vw, 36px);
            font-weight: 500;
            line-height: 1.15;
        }
        .survey-thanks-divider {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            margin: 0 auto 15px;
            color: #a18a6b;
            font-size: 10px;
        }
        .survey-thanks-divider::before,
        .survey-thanks-divider::after {
            content: '';
            width: 36px;
            height: 1px;
            background: #d5c3a8;
        }
        .survey-thanks-card p {
            max-width: 330px;
            margin: 0 auto 25px;
            color: #76675b;
            font-size: 13px;
            line-height: 1.85;
        }
        .survey-thanks-card .survey-button {
            min-width: 225px;
            min-height: 54px;
            padding: 15px 22px;
            font-size: 10px;
            letter-spacing: 1.1px;
            transition: background .2s ease, color .2s ease, transform .2s ease;
        }
        .survey-thanks-card .survey-button:hover {
            background: #624832;
            border-color: #624832;
            transform: translateY(-2px);
        }
        @keyframes surveyOverlayIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        @keyframes surveyCardIn {
            from { opacity: 0; transform: translateY(12px) scale(.985); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        @media (max-width: 600px) {
            .survey-thanks-card { padding: 38px 23px 32px; }
            .survey-thanks-card p { font-size: 12px; }
            .survey-thanks-card .survey-button { width: 100%; min-width: 0; }
        }
        @media (max-width: 600px) {
            .survey-page { padding: 38px 13px 50px; }
            .survey-scale { gap: 3px; padding: 12px 6px; font-size: 9px; }
            .survey-question { padding: 17px 13px 15px; }
            .survey-question-heading { gap: 9px; margin-bottom: 16px; }
            .survey-question-text { padding-top: 2px; font-size: 12px; }
            .survey-number { flex-basis: 27px; width: 27px; height: 27px; }
            .survey-options { gap: 5px; }
            .survey-option span { min-height: 40px; }
            .survey-option small { font-size: 8px; }
            .survey-actions { flex-direction: column-reverse; }
            .survey-button { width: 100%; }
        }
    </style>
</head>
<body>
<main class="survey-page">
    <div class="survey-container">
        <div style="text-align:center;">
            <span class="survey-eyebrow">THE PHOTO ROOM · USER EXPERIENCE SURVEY</span>
            <h1 class="survey-title">We Value Your Feedback</h1>
            <p class="survey-intro">
                Bantu kami meningkatkan pengalaman menggunakan THE PHOTO ROOM.
                Pilih satu jawaban untuk setiap pernyataan berdasarkan pengalaman kamu.
                Seluruh 10 pernyataan wajib dijawab.
            </p>
        </div>

        <?php if ($pageError !== ''): ?>
            <div class="survey-error">
                <?= h($pageError) ?>
                <p><a href="index.php">Kembali ke halaman utama</a></p>
            </div>
        <?php else: ?>
            <form id="surveyForm" novalidate>
                <input type="hidden" name="session_code" value="<?= h($sessionCode) ?>">

                <div class="survey-scale" aria-label="Skala jawaban">
                    <div><strong>1</strong>Sangat tidak setuju</div>
                    <div><strong>2</strong>Tidak setuju</div>
                    <div><strong>3</strong>Netral</div>
                    <div><strong>4</strong>Setuju</div>
                    <div><strong>5</strong>Sangat setuju</div>
                </div>

                <?php foreach ($questions as $number => $question): ?>
                    <fieldset class="survey-question" aria-labelledby="survey-question-<?= (int)$number ?>">
                        <div class="survey-question-heading">
                            <span class="survey-number" aria-hidden="true"><?= (int)$number ?></span>
                            <span class="survey-question-text" id="survey-question-<?= (int)$number ?>"><?= h($question) ?></span>
                        </div>
                        <div class="survey-options">
                            <?php for ($value = 1; $value <= 5; $value++): ?>
                                <label class="survey-option">
                                    <input type="radio" name="q<?= (int)$number ?>" value="<?= $value ?>" required>
                                    <span><?= $value ?></span>
                                    <small><?= $value === 1 ? 'STS' : ($value === 2 ? 'TS' : ($value === 3 ? 'N' : ($value === 4 ? 'S' : 'SS'))) ?></small>
                                </label>
                            <?php endfor; ?>
                        </div>
                    </fieldset>
                <?php endforeach; ?>

                <div class="survey-actions">
                    <a class="survey-button secondary" href="result.php?session=<?= rawurlencode($sessionCode) ?>">KEMBALI</a>
                    <button class="survey-button" type="submit" id="submitSurveyButton">DONE / KIRIM</button>
                </div>
                <p class="survey-status" id="surveyStatus" role="status" aria-live="polite"></p>
            </form>

            <div class="survey-thanks" id="surveyThanks" aria-hidden="true">
                <div class="survey-thanks-card" role="dialog" aria-modal="true" aria-labelledby="surveyThanksTitle" aria-describedby="surveyThanksDescription">
                    <div class="survey-thanks-mark" aria-hidden="true">✓</div>
                    <p class="survey-thanks-eyebrow">THE PHOTO ROOM · SURVEY COMPLETED</p>
                    <h2 id="surveyThanksTitle">Thank You!</h2>
                    <div class="survey-thanks-divider" aria-hidden="true">✦</div>
                    <p id="surveyThanksDescription">Terima kasih sudah meluangkan waktu untuk berbagi pengalaman. Jawaban kamu berhasil kami terima dan akan membantu THE PHOTO ROOM menjadi lebih baik.</p>
                    <a class="survey-button" id="returnToResultButton" href="result.php?session=<?= rawurlencode($sessionCode) ?>">KEMBALI KE HASIL FOTO</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php if ($pageError === ''): ?>
<script>
(function () {
    const form = document.getElementById('surveyForm');
    const button = document.getElementById('submitSurveyButton');
    const status = document.getElementById('surveyStatus');
    const thanks = document.getElementById('surveyThanks');

    // Modal sengaja tidak dapat ditutup melalui klik backdrop atau tombol Escape.
    // Satu-satunya jalan keluar adalah tombol KEMBALI KE HASIL FOTO.
    thanks.addEventListener('click', function (event) {
        if (event.target === thanks) event.preventDefault();
    });
    document.addEventListener('keydown', function (event) {
        if (thanks.classList.contains('is-open') && event.key === 'Escape') {
            event.preventDefault();
        }
    });

    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        status.textContent = '';

        const formData = new FormData(form);
        const payload = { session_code: formData.get('session_code') };
        for (let i = 1; i <= 10; i++) {
            const answer = formData.get('q' + i);
            if (!answer) {
                status.textContent = 'Mohon jawab seluruh 10 pernyataan sebelum mengirim.';
                const missing = form.querySelector('input[name="q' + i + '"]');
                if (missing) missing.focus();
                return;
            }
            payload['q' + i] = Number(answer);
        }

        button.disabled = true;
        button.textContent = 'MENGIRIM...';

        try {
            const response = await fetch('submit_survey.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const responseText = await response.text();
            let data;
            try {
                data = JSON.parse(responseText);
            } catch (parseError) {
                console.error('Survey endpoint response:', responseText);
                throw new Error('Respons server tidak valid. Silakan coba lagi.');
            }
            if (!response.ok || !data.success) {
                throw new Error(data.message || 'Jawaban survei belum berhasil dikirim.');
            }

            thanks.classList.add('is-open');
            thanks.setAttribute('aria-hidden', 'false');
            document.body.classList.add('survey-modal-open');
            form.reset();
            const returnButton = document.getElementById('returnToResultButton');
            if (returnButton) returnButton.focus();
        } catch (error) {
            console.error(error);
            status.textContent = error.message;
            button.disabled = false;
            button.textContent = 'DONE / KIRIM';
        }
    });
})();
</script>
<?php endif; ?>
</body>
</html>

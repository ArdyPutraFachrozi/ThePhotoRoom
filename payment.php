
<?php
session_start();

$packages = [
    'classic' => [
        'name' => 'Classic Strip',
        'price' => 15000,
        'frames' => 4,
        'strips' => 1
    ],
    'signature' => [
        'name' => 'Signature Strip',
        'price' => 25000,
        'frames' => 6,
        'strips' => 2
    ]
];

$packageKey = $_GET['package'] ?? 'classic';

if (!isset($packages[$packageKey])) {
    header("Location: packages.php");
    exit;
}

$package = $packages[$packageKey];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $transactionId = 'TRX-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));

    $_SESSION['transaction'] = [
        'id' => $transactionId,
        'package' => $packageKey,
        'package_name' => $package['name'],
        'name' => $package['name'],
        'price' => $package['price'],
        'frames' => $package['frames'],
        'strips' => $package['strips'],
        'status' => 'PAID',
        'created_at' => date('Y-m-d H:i:s')
    ];

    header("Location: camera.php");
    exit;
}

$pageTitle = "Payment | The Photo Room";
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= $pageTitle ?></title>

    <link rel="stylesheet" href="assets/css/style.css">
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

    <a href="packages.php" class="nav-button">
        ← BACK
    </a>

</header>


<section class="payment-page">

    <div class="payment-heading">
        <span class="section-label">03 — CHECKOUT</span>

        <h1>
            Almost time<br>
            <span>to make memories.</span>
        </h1>

        <p>Complete your demo payment to enter the booth.</p>
    </div>


    <div class="payment-container">

        <!-- ORDER SUMMARY -->
        <div class="order-card">

            <span class="payment-label">YOUR ORDER</span>

            <div class="order-product">
                <div class="order-thumbnail">✳</div>

                <div>
                    <h2><?= htmlspecialchars($package['name']) ?></h2>
                    <p><?= $package['frames'] ?> photos · <?= $package['strips'] ?> strip(s)</p>
                </div>
            </div>

            <div class="order-line">
                <span>Session</span>
                <span>Rp <?= number_format($package['price'], 0, ',', '.') ?></span>
            </div>

            <div class="order-line">
                <span>Additional fee</span>
                <span>Rp 0</span>
            </div>

            <div class="order-total">
                <span>Total payment</span>
                <strong>Rp <?= number_format($package['price'], 0, ',', '.') ?></strong>
            </div>

        </div>


        <!-- PAYMENT -->
        <div class="payment-card">

            <span class="payment-label">PAYMENT METHOD</span>

            <div class="qris-title">
                <div class="qris-logo">QRIS</div>
                <span>Quick Response Code Indonesian Standard</span>
            </div>

            <div class="fake-qr">

                <div class="qr-corner top-left"></div>
                <div class="qr-corner top-right"></div>
                <div class="qr-corner bottom-left"></div>

                <div class="qr-center">
                    <span>QRIS</span>
                </div>

            </div>

            <div class="demo-notice">
                <span>✳</span>
                <div>
                    <strong>DEMO QRIS</strong>
                    <p>This QR is for visual simulation only.</p>
                </div>
            </div>

            <form method="POST">

                <button type="submit" class="payment-button">
                    SIMULATE SUCCESSFUL PAYMENT ↗
                </button>

            </form>

            <a href="packages.php" class="payment-back">
                Cancel and return to packages
            </a>

        </div>

    </div>

    <div class="payment-footer-note">
        FOR ACADEMIC PROJECT PURPOSES · NO REAL PAYMENT
    </div>

</section>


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

</body>
</html>

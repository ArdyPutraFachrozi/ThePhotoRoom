
<?php
$pageTitle = "Choose Your Experience | The Photo Room";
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

    <!-- NAVBAR -->
    <header class="navbar">

        <a href="index.php" class="logo">
            THE PHOTO <span>ROOM.</span>
        </a>

        <nav class="nav-links">
            <a href="index.php">Home</a>
            <a href="index.php#gallery">Collection</a>
            <a href="index.php#about">About</a>
        </nav>

        <a href="index.php" class="nav-button">
            ← BACK HOME
        </a>

    </header>


    <!-- PACKAGE HERO -->
    <section class="package-hero">

        <span class="section-label">01 — YOUR PHOTO EXPERIENCE</span>

        <h1>
            Choose your<br>
            <span>little moment.</span>
        </h1>

        <p>
            A few poses, a little laughter,
            and memories worth keeping.
        </p>

    </section>


    <!-- PACKAGES -->
    <section class="packages-section">

        <div class="packages-grid">

            <!-- PACKAGE 1 -->
            <article class="package-card">

                <div class="package-top">
                    <span>THE CLASSIC</span>
                    <span>01</span>
                </div>

                <div class="package-visual classic-visual">
                    <div class="mini-strip">
                        <div>YOUR</div>
                        <div>PHOTO</div>
                        <div>HERE</div>
                    </div>
                </div>

                <h2>Classic Strip</h2>

                <p>
                    A timeless photobooth experience
                    for your everyday memories.
                </p>

                <div class="package-price">
                    <span>SESSION PRICE</span>
                    <strong>Rp 15.000</strong>
                </div>

                <ul class="package-features">
                    <li>✳ Up to 4 photos</li>
                    <li>✳ 1 photo strip</li>
                    <li>✳ Vintage filter</li>
            </ul>

                <a href="payment.php?package=classic" class="package-button">
                    SELECT THIS PACKAGE ↗
                </a>

            </article>


            <!-- PACKAGE 2 -->
            <article class="package-card featured">

                <div class="package-top">
                    <span>THE SIGNATURE</span>
                    <span>02</span>
                </div>

                <div class="package-visual signature-visual">
                    <div class="mini-strip signature-strip">
                        <div>YOUR</div>
                        <div>PHOTO</div>
                        <div>HERE</div>
                    </div>
                </div>

                <h2>Signature Strip</h2>

                <p>
                    More frames, more expressions,
                    more moments to remember.
                </p>

                <div class="package-price">
                    <span>SESSION PRICE</span>
                    <strong>Rp 25.000</strong>
                </div>

                <ul class="package-features">
                    <li>✳ Up to 6 photos</li>
                    <li>✳ 2 photo strips</li>
                    <li>✳ Vintage & retro filters</li>
                    <li>✳ Custom photo layout</li>
                </ul>

                <a href="payment.php?package=signature" class="package-button dark-button">
                    SELECT THIS PACKAGE ↗
                </a>

            </article>

        </div>

        <div class="package-note">
            ✳ DEMO PRICING — FOR ACADEMIC PROJECT PURPOSES
        </div>

    </section>


    <!-- FOOTER -->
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

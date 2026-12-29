
<?php
$pageTitle = "The Photo Room | Vintage Photobooth";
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

    <!-- NAVIGATION -->
    <header class="navbar">

        <a href="index.php" class="logo">
            THE PHOTO <span>ROOM.</span>
        </a>

        <nav class="nav-links">
            <a href="#home">Home</a>
            <a href="#gallery">Collection</a>
            <a href="#about">About</a>
        </nav>

        <a href="packages.php" class="nav-button">
            ENTER THE BOOTH <span>↗</span>
        </a>

    </header>


    <!-- HERO SECTION -->
    <main>

        <section class="hero" id="home">

            <div class="hero-content">

                <div class="hero-label">
                    <span class="label-line"></span>
                    ANALOG MEMORIES · DIGITAL EXPERIENCE
                </div>

                <h1>
                    Your memories,<br>
                    <span>captured in time.</span>
                </h1>

                <p class="hero-description">
                    Step into our little retro photo studio.
                    Capture your favorite moments and turn them
                    into timeless photostrips.
                </p>

                <div class="hero-actions">

                    <a href="packages.php" class="primary-button">
                        ENTER THE BOOTH <span>↗</span>
                    </a>

                    <a href="#gallery" class="secondary-button">
                        VIEW COLLECTION
                    </a>

                </div>

                <div class="hero-meta">
                    <span>✳ SELF-SERVICE PHOTO STUDIO</span>
                    <span>EST. 2026</span>
                </div>

            </div>


            <!-- HERO VISUAL -->
            <div class="hero-visual">

                <div class="decorative-circle"></div>

                <div class="photo-frame">

                    <div class="frame-top">
                        <span>THE PHOTO ROOM</span>
                        <span>VOL. 01</span>
                    </div>

                    <div class="film-photo">
                        <div class="film-overlay">
                            <span>MEMORIES</span>
                            <span>NEVER FADE.</span>
                        </div>
                    </div>

                    <div class="frame-bottom">
                        <span>ANALOG FEELING</span>
                        <span>35 MM</span>
                    </div>

                </div>

                <div class="floating-stamp">
                    <span>GOOD</span>
                    <span>OLD</span>
                    <span>MEMORIES</span>
                    <small>✳ EST. 2026 ✳</small>
                </div>

                <div class="floating-note">
                    KEEP THIS MOMENT.
                </div>

            </div>

        </section>


        <!-- MARQUEE -->
        <div class="marquee">

            <div class="marquee-track">
                <span>CAPTURE THE MOMENT ✳ KEEP THE MEMORY ✳</span>
                <span>CAPTURE THE MOMENT ✳ KEEP THE MEMORY ✳</span>
                <span>CAPTURE THE MOMENT ✳ KEEP THE MEMORY ✳</span>
            </div>

        </div>


        <!-- COLLECTION -->
        <section class="gallery-section" id="gallery">

            <div class="section-header">

                <div>
                    <span class="section-label">01 — THE COLLECTION</span>

                    <h2>
                        A little piece<br>
                        <span>of nostalgia.</span>
                    </h2>
                </div>

                <p>
                    Every photo tells a story.
                    Choose your favorite style
                    and make it yours.
                </p>

            </div>


            <div class="gallery-grid">

                <article class="gallery-card">

                    <div class="gallery-image image-one">
                        <span class="gallery-number">NO. 01</span>
                        <span class="gallery-title">CLASSIC FILM</span>
                    </div>

                    <div class="gallery-caption">
                        <h3>Classic Film</h3>
                        <span>01 / 03</span>
                    </div>

                </article>


                <article class="gallery-card">

                    <div class="gallery-image image-two">
                        <span class="gallery-number">NO. 02</span>
                        <span class="gallery-title">RETRO MOMENTS</span>
                    </div>

                    <div class="gallery-caption">
                        <h3>Retro Moments</h3>
                        <span>02 / 03</span>
                    </div>

                </article>


                <article class="gallery-card">

                    <div class="gallery-image image-three">
                        <span class="gallery-number">NO. 03</span>
                        <span class="gallery-title">VINTAGE MOOD</span>
                    </div>

                    <div class="gallery-caption">
                        <h3>Vintage Mood</h3>
                        <span>03 / 03</span>
                    </div>

                </article>

            </div>


            <div class="gallery-footer">
                <span>THREE DIFFERENT MOODS. ONE BEAUTIFUL MEMORY.</span>
                <a href="packages.php">CREATE YOUR PHOTO ↗</a>
            </div>

        </section>


        <!-- ABOUT -->
        <section class="about-section" id="about">

            <div class="about-left">
                <span class="section-label">02 — OUR LITTLE STUDIO</span>

                <h2>
                    Not just a photo.<br>
                    <span>A memory.</span>
                </h2>
            </div>

            <div class="about-right">

                <p>
                    We believe the best memories deserve
                    more than just a picture on your phone.
                    A little nostalgia, a little fun,
                    and a moment worth keeping.
                </p>

                <a href="packages.php" class="primary-button">
                    MAKE YOUR MEMORIES ↗
                </a>

            </div>

        </section>


    </main>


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

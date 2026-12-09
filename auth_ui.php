<?php
function authImages() {
    $files = glob(__DIR__ . '/slides/*.{jpg,jpeg,png,webp,JPG,JPEG,PNG,WEBP}', GLOB_BRACE) ?: [];
    sort($files);
    return $files;
}

function authLogo() {
    foreach (['logo.png', 'logo.jpg', 'logo.jpeg', 'logo.webp'] as $f) {
        if (file_exists(__DIR__ . '/' . $f)) return $f;
    }
    return null;
}

function renderAuthStyles() {
    $n = count(authImages());
    $per = 6; // seconds each picture stays on screen
    $total = max($n, 1) * $per;
    $slice = $n > 0 ? 100 / $n : 100;
    $fade = min(5, $slice / 2);
    $logo = authLogo();
    ?>
<style>
body { background: #0f172a; }

.auth-page {
    position: relative;
    min-height: 100vh;
    display: flex;
}

/* Full-screen sliding photos */
.auth-slider {
    position: fixed;
    inset: 0;
    z-index: 0;
    overflow: hidden;
    background: linear-gradient(135deg, #0f172a, #2563eb);
}
.slide {
    position: absolute;
    inset: 0;
    background-size: cover;
    background-position: center;
    opacity: 0;
    animation: slideFade <?php echo $total; ?>s linear infinite;
}
<?php if ($n === 1): ?>
.slide { opacity: 1; animation: none; }
<?php endif; ?>
@keyframes slideFade {
    0% { opacity: 0; }
    <?php echo $fade; ?>% { opacity: 1; }
    <?php echo round($slice, 2); ?>% { opacity: 1; }
    <?php echo round($slice + $fade, 2); ?>% { opacity: 0; }
    100% { opacity: 0; }
}
.auth-overlay {
    position: absolute;
    left: 0; right: 0; bottom: 0;
    padding: 60px 40px 36px;
    background: linear-gradient(180deg, rgba(15,23,42,0) 0%, rgba(15,23,42,0.7) 100%);
    color: #fff;
}
.auth-overlay h1 { font-size: 28px; font-weight: 700; text-shadow: 0 2px 8px rgba(0,0,0,0.6); }
.auth-overlay p { font-size: 15px; color: #e2e8f0; text-shadow: 0 2px 8px rgba(0,0,0,0.6); }

/* Right side: bright see-through card */
.auth-form-side {
    position: relative;
    z-index: 1;
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: flex-end;
    padding: 28px 8vw 28px 20px;
}
.auth-form-side .box {
    width: 100%;
    max-width: 400px;
    margin-bottom: 0;
    padding: 26px;
    border-radius: 14px;
    background: rgba(255, 255, 255, 0.88);
    border: 1px solid rgba(255, 255, 255, 0.9);
    box-shadow: 0 8px 30px rgba(0,0,0,0.3);
}
.auth-form-side input {
    background: #ffffff;
}
<?php if ($logo): ?>
.auth-form-side .box::before {
    content: "";
    display: block;
    height: 64px;
    margin-bottom: 12px;
    background: url('<?php echo $logo; ?>') center / contain no-repeat;
}
<?php endif; ?>

@media (max-width: 850px) {
    .auth-form-side { justify-content: center; padding: 20px 14px; }
    .auth-overlay { display: none; }
}
</style>
    <?php
}

function renderAuthSlider() {
    $per = 6; // keep the same value as in renderAuthStyles()
    echo '<div class="auth-slider">';
    foreach (authImages() as $i => $path) {
        $url = 'slides/' . rawurlencode(basename($path));
        echo '<div class="slide" style="background-image:url(\'' . htmlspecialchars($url, ENT_QUOTES) . '\'); animation-delay:' . ($i * $per) . 's;"></div>';
    }
    echo '<div class="auth-overlay"><h1>EWU Lost &amp; Found</h1><p>Report what you lost. Return what you found.</p></div>';
    echo '</div>';
}
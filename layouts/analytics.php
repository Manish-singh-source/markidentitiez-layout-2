<?php
// Google Analytics 4 (Markidentitiez - GA4). Loaded only on the live domain, never on localhost or the blog admin.
$miAnalyticsHost = strtolower($_SERVER['HTTP_HOST'] ?? '');
$miAnalyticsIsLive = in_array($miAnalyticsHost, ['markidentitiez.com', 'www.markidentitiez.com'], true);
$miAnalyticsIsAdmin = strpos($_SERVER['SCRIPT_NAME'] ?? '', '/blog/admin.php') !== false;

if ($miAnalyticsIsLive && !$miAnalyticsIsAdmin) : ?>
    <!-- Google tag (gtag.js) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-TS1F209CL9"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', 'G-TS1F209CL9');
    </script>
<?php endif; ?>

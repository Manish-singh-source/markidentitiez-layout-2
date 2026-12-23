<?php
$title = "Logo & Brand Management";
$pageMetaDescription ="Strengthen your market presence with logo design and brand management services that improve recognition, consistency";
include("layouts/header.php"); ?>

<style>
    /* .bi-hero-title {
        font-size: clamp(70px, 12vw, 120px);
        line-height: .94;
        letter-spacing: 0;
    } */

    .bi-kicker,
    .bi-eyebrow {
        color: #fff669;
        text-transform: uppercase;
        letter-spacing: 1.8px;
        font-size: 14px;
        font-weight: 600;
    }

    .bi-copy {
        color: rgba(255, 255, 255, .74);
        font-size: 18px;
        line-height: 1.65;
    }

    .bi-hero-copy {
        color: rgba(255, 255, 255, .78);
        font-size: 20px;
        line-height: 1.45;
        max-width: 620px;
    }

    .bi-hero-img,
    .bi-image-card,
    .bi-wide-img {
        border-radius: 8px;
        overflow: hidden;
        background: #111;
    }

    .bi-hero-img {
        min-height: 540px;
    }

    .bi-image-card {
        min-height: 420px;
    }

    .bi-hero-img img,
    .bi-image-card img,
    .bi-wide-img img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .bi-hero-img img {
        height: 660px;
    }

    .bi-stat {
        border-top: 1px solid rgba(255, 255, 255, .16);
        padding-top: 24px;
    }

    .bi-stat .bi-stat-num {
        font-family: var(--tp-ff-heading);
        font-weight: 500;
        margin-top: 0;
        color: #fff;
        font-size: clamp(42px, 5vw, 84px);
        line-height: .9;
        margin-bottom: 8px;
    }

    .bi-stat span {
        color: rgba(255, 255, 255, .68);
    }

    .bi-section-title {
        color: #fff;
        font-size: clamp(42px, 8vw, 67px);
        line-height: .9;
        letter-spacing: 1;
    }

    .bi-pill-list {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
    }

    .bi-pill-list span {
        border: 1px solid rgba(255, 255, 255, .18);
        border-radius: 999px;
        color: #fff;
        padding: 10px 18px;
        line-height: 1;
    }

    .bi-system-item {
        border-top: 1px solid rgba(255, 255, 255, .14);
        padding: 34px 0;
    }

    .bi-system-item span {
        color: #fff669;
        display: inline-block;
        margin-bottom: 14px;
    }

    .bi-system-item h4 {
        color: #fff;
        font-size: clamp(28px, 3vw, 44px);
        margin-bottom: 0;
    }

    .bi-system-item p {
        color: rgba(255, 255, 255, .7);
        margin-bottom: 0;
    }

    .bi-process-card {
        border: 1px solid rgba(255, 255, 255, .12);
        border-radius: 8px;
        padding: 34px 28px;
        height: 100%;
        background: rgba(255, 255, 255, .03);
    }

    .bi-process-card span {
        color: #fff669;
        display: inline-block;
        font-size: 18px;
        margin-bottom: 44px;
    }

    .bi-process-card h4 {
        color: #fff;
        font-size: 30px;
        margin-bottom: 16px;
    }

    .bi-process-card p {
        color: rgba(255, 255, 255, .68);
        margin-bottom: 0;
    }

    .bi-wide-img {
        height: min(58vw, 680px);
        min-height: 360px;
    }

    .bi-cta {
        border-top: 1px solid rgba(255, 255, 255, .14);
        border-bottom: 1px solid rgba(255, 255, 255, .14);
    }

    .bi-cta .ar-about-us-4-text-title {
        font-family: var(--tp-ff-heading);
        line-height: 1.2;
        margin-top: 0;
        margin-bottom: .5rem;
        color: #fff;
    }

    @media (max-width: 767px) {

        .bi-hero-img,
        .bi-image-card {
            min-height: 320px;
        }

        .bi-system-item {
            padding: 26px 0;
        }
    }

    .bi-gallery-area,
    .bi-banner-area {
        background-color: #fff;
    }

    .bi-banner-area {
        padding-top: 120px;
    }

    .bi-hero-break {
        display: none;
    }

    @media (max-width: 1599px) {
        .bi-hero-img {
            min-height: 0;
        }

        .bi-hero-img img {
            height: auto;
        }
    }

    /* laptop: compact stats so the column matches the full-height hero image */
    @media (min-width: 992px) and (max-width: 1599px) {
        .bi-hero-stats {
            display: flex;
            flex-direction: column;
            flex-wrap: nowrap;
            justify-content: space-between;
            height: calc(100% - 30px) !important;
        }

        .bi-hero-stats .bi-stat {
            margin-bottom: 0 !important;
            padding-top: 12px;
        }

        .bi-hero-stats .bi-stat .bi-stat-num {
            font-size: clamp(30px, 3vw, 46px);
            margin-bottom: 4px;
        }

        .bi-hero-stats .bi-stat > span {
            font-size: 14px;
            line-height: 1.4;
            display: block;
        }
    }

    @media (min-width: 1200px) and (max-width: 1399px) {
        .bi-hero-stats .bi-stat {
            padding-top: 8px;
        }

        .bi-hero-stats .bi-stat .bi-stat-num {
            font-size: 34px;
            margin-bottom: 2px;
        }

        .bi-hero-stats .bi-stat > span {
            font-size: 13px;
            line-height: 1.35;
        }
    }

    @media (min-width: 992px) and (max-width: 1199px) {
        .bi-hero-stats .bi-stat {
            padding-top: 8px;
        }

        .bi-hero-stats .bi-stat .bi-stat-num {
            font-size: 28px;
            margin-bottom: 2px;
        }

        .bi-hero-stats .bi-stat > span {
            font-size: 12px;
            line-height: 1.35;
        }
    }

    @media (min-width: 1400px) {
        .bi-hero-break {
            display: inline;
        }
    }

    @media (min-width: 1400px) {
        .bi-hero-title {
            font-size: clamp(70px, 12vw, 85px);
            line-height: .94;
            letter-spacing: 0;
        }

        .bi-image-card {
            min-height: 360px;
        }
    }

    @media (min-width: 1200px) and (max-width: 1399px) {
        .bi-hero-title {
            font-size: clamp(60px, 12vw, 60px);
            line-height: .94;
            letter-spacing: 0;
        }

        .bi-hero-copy {
            color: rgba(255, 255, 255, .78);
            font-size: 15px;
            line-height: 1.45;
            max-width: 620px;
        }

        .bi-section-title {
            color: #fff;
            font-size: clamp(42px, 8vw, 52px);
            line-height: .9;
            letter-spacing: 1;
        }

        .bi-copy {
            color: rgba(255, 255, 255, .74);
            font-size: 14px;
            line-height: 1.65;
        }

        .bi-image-card {
            min-height: 260px;
        }
    }

    @media (min-width: 992px) and (max-width: 1199px) {
        .bi-hero-title {
            font-size: clamp(52px, 12vw, 52px);
            line-height: .94;
            letter-spacing: 0;
        }

        .bi-hero-copy {
            color: rgba(255, 255, 255, .78);
            font-size: 13px;
            line-height: 1.45;
            max-width: 620px;
        }

        .bi-section-title {
            color: #fff;
            font-size: clamp(42px, 8vw, 45px);
            line-height: .9;
            letter-spacing: 1;
        }

        .bi-copy {
            color: rgba(255, 255, 255, .74);
            font-size: 12px;
            line-height: 1.65;
        }

        .bi-image-card {
            min-height: 160px;
        }
    }

    @media (min-width: 768px) and (max-width: 991px) {
        .bi-hero-title {
            font-size: clamp(50px, 12vw, 50px);
            line-height: .94;
            letter-spacing: 0;
            margin-bottom: 15px;
        }

        .bi-section-title {
            color: #fff;
            font-size: clamp(42px, 8vw, 50px);
            line-height: .9;
            letter-spacing: 1;
        }
    }

    @media (min-width: 576px) and (max-width: 767px) {
        .bi-hero-title {
            font-size: clamp(50px, 12vw, 50px);
            line-height: .94;
            letter-spacing: 0;
            margin-bottom: 15px;
        }
    }

    @media (max-width: 575px) {
        .bi-hero-title {
            font-size: clamp(28px, 12vw, 31px);
            line-height: .94;
            letter-spacing: 1;
            margin-bottom: 15px;
        }

        .bi-section-title {
            color: #fff;
            font-size: 26px;
            line-height: 1;
            letter-spacing: 1;
        }

        .bi-image-card {
            min-height: 160px;
        }

        .bi-banner-area {
            padding-top: 35px;
            padding-bottom: 35px;
        }
    }
</style>

<main>

    <!-- hero area start -->
    <section class="bi-hero-area pt-150 pb-80 pt-lg-180 pb-lg-120 p-relative fix">
        <div class="container container-1750">
            <div class="row align-items-end mb-70">
                <div class="col-xl-8 col-lg-8">
                    <span class="bi-kicker d-inline-block mb-25">Logo & Brand Management</span>
                    <h1 class="bi-hero-title text-white tp-char-animation">Logo Design Agency in Mumbai: design a logo system your brand can <br class="bi-hero-break">grow with.</h1>
                </div>
                <div class="col-xl-4 col-lg-4">
                    <p class="bi-hero-copy mb-35">
                        We design meaningful logos and manage brand assets so your brand stays clear, professional, and consistent everywhere. Our professional logo designers in Mumbai plan every mark for the places your customers will see it, from a phone screen to a shop sign.
                    </p>
                    <a class="tp-btn-white-border tp-btn-transparent" href="mailto:info@markidentitiez.com">
                        <span>Create your logo system</span>
                    </a>
                </div>
            </div>
            <div class="row gx-30 align-items-stretch">
                <div class="col-lg-8">
                    <div class="bi-hero-img tp_img_reveal mb-30">
                        <img src="assets/img/new-images/logo-design-brand-management1.png" alt="Premium logo design and brand management workspace">
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="row h-100 bi-hero-stats">
                        <div class="bi-stat mb-35">
                            <div class="bi-stat-num"><span class="purecounter" data-purecounter-duration="1" data-purecounter-end="5">0</span></div>
                            <span>Core logo focus: concept, clarity, recall, scalability, and usability.</span>
                        </div>

                        <div class="bi-stat mb-35">
                            <div class="bi-stat-num"><span class="purecounter" data-purecounter-duration="1" data-purecounter-end="360">0</span>°</div>
                            <span>Logo system prepared for digital, print, signage, social media, and business use.</span>
                        </div>

                        <div class="bi-stat mb-35">
                            <div class="bi-stat-num"><span class="purecounter" data-purecounter-duration="1" data-purecounter-end="1">0</span></div>
                            <span>One controlled logo system with primary, secondary, icon, and monochrome versions.</span>
                        </div>
                        <div class="bi-stat">
                            <div class="bi-stat-num"><span class="purecounter" data-purecounter-duration="1" data-purecounter-end="100">0</span>%</div>
                            <span>Organized brand assets and usage rules for long-term brand consistency.</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- hero area end -->

    <!-- identity overview area start -->
    <section class="bi-overview-area pt-70 pb-70 pt-lg-100 pb-lg-110" data-bg-color="#111113">
        <div class="container container-1430">
            <div class="row align-items-center">
                <div class="col-lg-5">
                    <span class="bi-eyebrow d-inline-block mb-25">Logo system & brand control</span>
                    <h2 class="bi-section-title mb-40">A strong logo creates recognition. Brand management keeps it consistent.</h2>
                </div>
                <div class="col-lg-7">
                    <p class="bi-copy mb-20">
                        Logo & Brand Management helps your business build a recognizable visual mark and use it correctly across every platform.
                    </p>
                    <p class="bi-copy mb-35">
                        As a logo design agency in Mumbai, we handle the logo and what comes after it. You also get a brand management agency in Mumbai that keeps your files, colors and usage rules in order as your business grows.
                    </p>
                    <div class="bi-pill-list">
                        <span>Logo concept</span>
                        <span>Logo variations</span>
                        <span>Usage guidelines</span>
                        <span>Brand asset files</span>
                        <span>Consistency check</span>
                        <span>Brand management</span>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- identity overview area end -->

    <!-- gallery area start -->
    <section class="bi-gallery-area pt-60 pb-60 pt-lg-120 pb-lg-90">
        <div class="container container-1750">
            <div class="row gx-30">
                <div class="col-lg-4">
                    <div class="bi-image-card tp--hover-item mb-30">
                        <div class="tp--hover-img" data-displacement="assets/img/webgl/1.jpg" data-intensity="0.6" data-speedin="1" data-speedout="1">
                            <img src="assets/img/new-images/logo-design-brand-management2.png" alt="Logo concept development and variation exploration">
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="bi-image-card tp--hover-item mb-30">
                        <div class="tp--hover-img" data-displacement="assets/img/webgl/1.jpg" data-intensity="0.6" data-speedin="1" data-speedout="1">
                            <img src="assets/img/new-images/logo-design-brand-management3.png" alt="Consistency check and naming strategy board">
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="bi-image-card tp--hover-item mb-30">
                        <div class="tp--hover-img" data-displacement="assets/img/webgl/1.jpg" data-intensity="0.6" data-speedin="1" data-speedout="1">
                            <img src="assets/img/new-images/logo-design-brand-management4.png" alt="Brand management system across digital and print applications">
                        </div>
                    </div>
                </div>
                <div class="col-lg-12">
                    <div class="bi-image-card tp--hover-item mb-30">
                        <div class="tp--hover-img" data-displacement="assets/img/webgl/1.jpg" data-intensity="0.6" data-speedin="1" data-speedout="1">
                            <img src="assets/img/new-images/logo-desgin.png" alt="Brand management system across digital and print applications">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- gallery area end -->

    <!-- system area start -->
    <section class="bi-system-area pt-70 pb-70 pt-lg-70 pb-lg-100">
        <div class="container container-1430">
            <div class="row mb-60">
                <div class="col-lg-7">
                    <span class="bi-eyebrow d-inline-block mb-25">What you get</span>
                    <h2 class="bi-section-title">Logo and brand identity design that looks professional and stays consistent everywhere.</h2>
                </div>
            </div>
            <div class="bi-system-item">
                <div class="row align-items-center">
                    <div class="col-lg-1"><span>01</span></div>
                    <div class="col-lg-4">
                        <h4>Logo Concept Development</h4>
                    </div>
                    <div class="col-lg-7">
                        <p>We create meaningful logo concepts based on your business, category, audience, and visual direction. You work with professional logo designers in Mumbai who explain the thinking behind each concept.</p>
                    </div>
                </div>
            </div>
            <div class="bi-system-item">
                <div class="row align-items-center">
                    <div class="col-lg-1"><span>02</span></div>
                    <div class="col-lg-4">
                        <h4>Logo Variation <br>System</h4>
                    </div>
                    <div class="col-lg-7">
                        <p>We prepare primary logo, secondary logo, icon mark, horizontal, vertical, and monochrome versions.</p>
                    </div>
                </div>
            </div>
            <div class="bi-system-item">
                <div class="row align-items-center">
                    <div class="col-lg-1"><span>03</span></div>
                    <div class="col-lg-4">
                        <h4>Logo Usage Guidelines</h4>
                    </div>
                    <div class="col-lg-7">
                        <p>We define logo spacing, minimum size, background use, color use, and incorrect usage rules.</p>
                    </div>
                </div>
            </div>
            <div class="bi-system-item">
                <div class="row align-items-center">
                    <div class="col-lg-1"><span>04</span></div>
                    <div class="col-lg-4">
                        <h4>Brand Asset Management</h4>
                    </div>
                    <div class="col-lg-7">
                        <p>We organize logo files, color codes, fonts, templates, and brand assets for easy and correct use. With one brand management agency in Mumbai looking after them, your team and vendors always work from the right files.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- system area end -->

    <!-- banner area start -->
    <section class="bi-banner-area pb-120">
        <div class="container container-1750">
            <div class="bi-wide-img">
                <img data-speed=".8" src="assets/img/new-images/logo-design-brand-management5.png" alt="Premium logo design and brand management final showcase banner">
            </div>
        </div>
    </section>
    <!-- banner area end -->

    <!-- process area start -->
    <section class="bi-process-area pt-70 pb-70 pt-lg-120 pb-lg-120" data-bg-color="#1b1b1d">
        <div class="container container-1430">
            <div class="row align-items-end mb-70">
                <div class="col-lg-7">
                    <span class="bi-eyebrow d-inline-block mb-25">Working process</span>
                    <h2 class="bi-section-title">From first logo idea to a managed brand system.</h2>
                </div>
                <!-- <div class="col-lg-5">
                    <p class="bi-copy mb-0">We turn logo ideas into a complete, usable, and controlled brand asset system for everyday business use.</p>
                </div> -->
            </div>
            <div class="row gx-30">
                <div class="col-lg-3 col-md-6 mb-30">
                    <div class="bi-process-card">
                        <span>01</span>
                        <h4>Understand Brand Need</h4>
                        <p>We study your business, industry, audience, competitors, and where the logo will be used.</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-30">
                    <div class="bi-process-card">
                        <span>02</span>
                        <h4>Develop Concepts</h4>
                        <p>We explore logo concepts, symbols, typography, proportions, and visual balance.</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-30">
                    <div class="bi-process-card">
                        <span>03</span>
                        <h4>Build Logo System</h4>
                        <p>We finalize logo variations, color versions, lockups, icon marks, and required file formats. This is where logo and brand identity design come together as one set.</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-30">
                    <div class="bi-process-card">
                        <span>04</span>
                        <h4>Manage Brand Use</h4>
                        <p>We create usage rules and asset guidance so your logo stays consistent across all platforms.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- process area end -->

    <!-- text slider area start -->
    <section class="ar-about-us-4-text-area bi-cta">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <div class="ar-about-us-4-text-warp">
                        <div class="swiper-container tp-brand-active">
                            <div class="swiper-wrapper slide-transtion">
                                <div class="swiper-slide">
                                    <div class="ar-about-us-4-text-title">CREATE A LOGO PEOPLE RECOGNIZE</div>
                                </div>
                                <div class="swiper-slide">
                                    <div class="ar-about-us-4-text-title">MANAGE YOUR BRAND CONSISTENTLY</div>
                                </div>
                                <div class="swiper-slide">
                                    <div class="ar-about-us-4-text-title">BUILD A COMPLETE LOGO SYSTEM</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- text slider area end -->

</main>

<?php include("layouts/footer.php"); ?>
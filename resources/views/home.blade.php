@php
    $hasTwoNames = $shopName !== $urduName;
    $pageTitle = $hasTwoNames ? $urduName.' | '.$shopName : $shopName;
    $pageDescription = 'ملتان میں ٹی وی، فریج، اے سی، واشنگ مشین اور گھر کے دیگر الیکٹرونکس۔ خریداری اور اقساط کی معلومات کے لیے رابطہ کریں۔';
    $contactUrl = $whatsappUrl ?? '#contact';

    $links = [
        'home' => 'ہوم',
        'products' => 'ہماری مصنوعات',
        'installments' => 'اقساط کی سہولت',
        'about' => 'ہمارے بارے میں',
        'contact' => 'رابطہ کریں',
    ];

    $products = [
        ['art' => 'tv', 'box' => '340 219', 'wide' => true, 'title' => 'ایل ای ڈی ٹی وی', 'text' => 'گھر، دفتر یا دکان کے لیے اپنی جگہ کے مطابق سائز کا انتخاب کریں۔'],
        ['art' => 'fridge', 'box' => '168 370', 'wide' => false, 'title' => 'فریج', 'text' => 'گھرانے کی ضرورت کے مطابق ریفریجریٹر۔'],
        ['art' => 'washer', 'box' => '180 210', 'wide' => false, 'title' => 'واشنگ مشین', 'text' => 'روزمرہ کی دھلائی آسان بنائیں۔'],
        ['art' => 'oven', 'box' => '220 130', 'wide' => false, 'title' => 'کچن کا سامان', 'text' => 'مائیکروویو اوون اور کچن کے آلات۔'],
        ['art' => 'fan', 'box' => '170 290', 'wide' => false, 'title' => 'دیگر الیکٹرونکس', 'text' => 'پنکھے اور گھر کا دوسرا سامان۔'],
        ['art' => 'ac', 'box' => '300 92', 'wide' => true, 'title' => 'ایئر کنڈیشنر', 'text' => 'کمرے کے سائز کے مطابق مناسب اے سی کے بارے میں ہم سے پوچھیں۔'],
    ];

    $steps = [
        'اپنی مطلوبہ الیکٹرونکس منتخب کریں۔',
        'اقساط اور ادائیگی کی شرائط کے بارے میں معلومات حاصل کریں۔',
        'معاہدے اور ادائیگی کے شیڈول کے مطابق خریداری مکمل کریں۔',
    ];

    $reasons = [
        ['icon' => 'wallet', 'title' => 'اقساط پر خریداری کی سہولت', 'text' => 'پوری رقم ایک ساتھ دینے کے بجائے قسطوں میں ادائیگی۔'],
        ['icon' => 'calendar', 'title' => 'اقساط کا باقاعدہ شیڈول', 'text' => 'ہر قسط کی تاریخ اور رقم پہلے سے لکھی ہوتی ہے۔'],
        ['icon' => 'receipt', 'title' => 'ادائیگی کی رسید', 'text' => 'ہر ادائیگی پر رسید، جس میں باقی رقم بھی درج ہوتی ہے۔'],
        ['icon' => 'document', 'title' => 'تحریری معاہدہ', 'text' => 'خریداری کی تمام شرائط تحریری صورت میں۔'],
        ['icon' => 'customers', 'title' => 'کسٹمر ریکارڈ کا منظم نظام', 'text' => 'آپ کے کھاتے کا حساب ایک جگہ محفوظ۔'],
    ];
@endphp
<!DOCTYPE html>
<html lang="ur" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDescription }}">
    <meta name="theme-color" content="#101d35">
    <link rel="canonical" href="{{ route('home') }}">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="ur_PK">
    <meta property="og:site_name" content="{{ $shopName }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:url" content="{{ route('home') }}">
    <meta property="og:image" content="{{ asset('images/home/share.jpg') }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="preload" href="{{ asset('fonts/home/noto-nastaliq-urdu-arabic-400-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/home/noto-nastaliq-urdu-arabic-700-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.rtl.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/theme.css') }}">
    <link rel="stylesheet" href="{{ asset('css/home.css') }}">
    <script type="application/ld+json">{!! json_encode($structuredData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    <script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}" defer></script>
    <script src="{{ asset('js/home.js') }}" defer></script>
</head>
<body id="home">
<a class="skip-link" href="#main">مواد پر جائیں</a>
@include('home._art')

<div class="notice">
    <div class="container">
        <span class="notice-place"><x-icon name="pin" :size="16" /> <b><bdi>{{ $shopName }}</bdi>، ملتان</b></span>
        <span class="notice-welcome">خوش آمدید! الیکٹرونکس اور اقساط کی معلومات یہاں حاصل کریں۔</span>
        @if ($phones->isNotEmpty())
            <a class="notice-phone" href="{{ $phones[0]['tel'] }}"><x-icon name="phone" :size="16" /> <span class="latin" dir="ltr">{{ $phones[0]['display'] }}</span></a>
        @endif
    </div>
</div>

<header class="site-header" id="siteHeader">
    <nav class="navbar navbar-expand-xl" aria-label="مرکزی مینو">
        <div class="container">
            <a class="brand" href="#home">
                @if ($shopLogoUrl)
                    <img src="{{ $shopLogoUrl }}" alt="" class="brand-logo" width="52" height="52">
                @else
                    <svg class="brand-logo" viewBox="0 0 52 52" aria-hidden="true"><rect width="52" height="52" rx="13" fill="#101d35"/><path d="M18.500 15.500a14 14 0 1 0 15 0" fill="none" stroke="#fff" stroke-width="4.500" stroke-linecap="round"/><path d="M26 10v14" stroke="#f2aa35" stroke-width="4.500" stroke-linecap="round"/><path d="m32 33 8 8" stroke="#18b6c9" stroke-width="4.500" stroke-linecap="round"/></svg>
                @endif
                <span class="brand-text">
                    <bdi class="brand-main">{{ $shopName }}</bdi>
                    @if ($hasTwoNames)
                        <span class="brand-urdu">{{ $urduName }}</span>
                    @endif
                </span>
            </a>

            <div class="header-actions">
                @if ($whatsappUrl)
                    <a class="btn-aq btn-soft header-whatsapp" aria-label="واٹس ایپ" href="{{ $whatsappUrl }}" target="_blank" rel="noopener"><x-icon name="whatsapp" /> <span>واٹس ایپ</span></a>
                @endif
                @auth
                    <a class="btn-aq btn-navy" href="{{ route('dashboard') }}"><x-icon name="dashboard" /> ڈیش بورڈ</a>
                @else
                    <a class="btn-aq btn-navy" href="{{ route('login') }}"><x-icon name="login" /> لاگ اِن</a>
                @endauth
                <button class="menu-button" type="button" data-bs-toggle="collapse" data-bs-target="#siteMenu" aria-controls="siteMenu" aria-expanded="false" aria-label="مینو کھولیں یا بند کریں">
                    <span></span><span></span><span></span>
                </button>
            </div>

            <div class="collapse navbar-collapse" id="siteMenu">
                <ul class="menu">
                    @foreach ($links as $id => $label)
                        <li><a href="#{{ $id }}" @class(['active' => $loop->first])>{{ $label }}</a></li>
                    @endforeach
                </ul>
            </div>
        </div>
    </nav>
</header>

<main id="main">
    <section class="hero" aria-labelledby="heroTitle">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-5 order-lg-2 hero-copy">
                    <h1 id="heroTitle">
                        {{ $urduName }}
                        @if ($hasTwoNames)
                            <bdi class="hero-latin">{{ $shopName }}</bdi>
                        @endif
                    </h1>
                    <p class="hero-line">الیکٹرونکس کی خریداری، اب اقساط کی سہولت کے ساتھ</p>
                    <p class="hero-text">ملتان میں الیکٹرونکس کی خریداری اور اقساط کی سہولت سے متعلق معلومات کے لیے ہم سے رابطہ کریں۔</p>
                    <div class="actions">
                        <a class="btn-aq btn-gold" href="#contact">ہم سے رابطہ کریں</a>
                        <a class="btn-aq btn-line" href="#installments">اقساط کی معلومات حاصل کریں</a>
                    </div>
                    <ul class="hero-facts">
                        <li><x-icon name="document" /> تحریری معاہدہ</li>
                        <li><x-icon name="calendar" /> باقاعدہ شیڈول</li>
                        <li><x-icon name="receipt" /> ہر ادائیگی کی رسید</li>
                    </ul>
                </div>
                <div class="col-lg-7 order-lg-1 hero-visual">
                    <svg viewBox="0 0 760 640" role="img" aria-label="شوروم میں ٹی وی، فریج، اے سی، واشنگ مشین اور مائیکروویو اوون">
                        <defs>
                            <radialGradient id="h-halo"><stop offset="0" stop-color="#2463eb" stop-opacity=".75"/><stop offset=".6" stop-color="#2463eb" stop-opacity=".2"/><stop offset="1" stop-color="#2463eb" stop-opacity="0"/></radialGradient>
                            <radialGradient id="h-floor"><stop offset="0" stop-color="#18b6c9" stop-opacity=".45"/><stop offset="1" stop-color="#18b6c9" stop-opacity="0"/></radialGradient>
                            <linearGradient id="h-block" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#2a4478"/><stop offset="1" stop-color="#142443"/></linearGradient>
                            <linearGradient id="h-air" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#8be9f3" stop-opacity=".9"/><stop offset="1" stop-color="#8be9f3" stop-opacity="0"/></linearGradient>
                            <linearGradient id="h-fade" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fff" stop-opacity=".32"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></linearGradient>
                            <mask id="h-mask"><rect y="540" width="760" height="85" fill="url(#h-fade)"/></mask>
                        </defs>
                        <circle cx="390" cy="290" r="345" fill="url(#h-halo)"/>
                        <path d="M130 540V300a255 255 0 0 1 510 0v240" fill="none" stroke="#f2aa35" stroke-width="3" opacity=".85"/>
                        <path d="M152 540V300a233 233 0 0 1 466 0v240z" fill="#1a3263" opacity=".6"/>
                        <ellipse cx="385" cy="548" rx="375" ry="62" fill="url(#h-floor)"/>
                        <g id="h-row">
                            <path d="M205 329h360v211H205z" fill="url(#h-block)"/><path d="M205 329h360v7H205z" fill="#f2aa35"/>
                            <use href="#art-tv" x="215" y="110" width="340" height="219"/>
                            <path d="M296 498h204v42H296z" fill="#eef3f9"/><path d="M296 498h204v6H296z" fill="#18b6c9"/>
                            <use href="#art-oven" x="308" y="388" width="186" height="110"/>
                            <use href="#art-washer" x="86" y="320" width="188" height="220"/>
                            <use href="#art-fridge" x="546" y="166" width="170" height="374"/>
                        </g>
                        <g mask="url(#h-mask)"><use href="#h-row" transform="translate(0 1080) scale(1 -1)"/></g>
                        <use href="#art-ac" x="0" y="150" width="204" height="63"/>
                        <g class="air" fill="none" stroke="url(#h-air)" stroke-width="5" stroke-linecap="round"><path d="M42 224q-13 24 1 46t0 40"/><path d="M86 224q-13 24 1 46t0 30"/><path d="M130 224q-13 24 1 46t0 30"/><path d="M174 224q-13 24 1 46t0 40"/></g>
                    </svg>
                </div>
            </div>
        </div>
    </section>

    <section class="band products" id="products" aria-labelledby="productsTitle">
        <div class="container">
            <div class="section-head">
                <h2 id="productsTitle">ہماری مصنوعات</h2>
                <p>الیکٹرونکس کی مختلف اقسام کے بارے میں معلومات حاصل کریں۔</p>
            </div>
            <div class="row g-3 g-lg-4">
                @foreach ($products as $product)
                    <div @class(['reveal', 'col-12 col-lg-6' => $product['wide'], 'col-6 col-lg-3' => ! $product['wide']])>
                        <article @class(['product', 'product-wide' => $product['wide'], 'product-'.$product['art']])>
                            <div class="product-stage">
                                <svg viewBox="0 0 {{ $product['box'] }}" aria-hidden="true"><use href="#art-{{ $product['art'] }}"/></svg>
                            </div>
                            <div class="product-body">
                                <h3>{{ $product['title'] }}</h3>
                                <p>{{ $product['text'] }}</p>
                                <a href="{{ $contactUrl }}" @if ($whatsappUrl) target="_blank" rel="noopener" @endif>معلومات حاصل کریں<span class="visually-hidden">: {{ $product['title'] }}</span></a>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
            <p class="fine-print">دستیاب ماڈل اور قیمت دکان سے معلوم کریں۔</p>
        </div>
    </section>

    <section class="band installments" id="installments" aria-labelledby="installmentsTitle">
        <div class="container">
            <div class="row align-items-center gy-5">
                <div class="col-lg-7">
                    <div class="section-head">
                        <h2 id="installmentsTitle">آسان اقساط کی سہولت</h2>
                        <p>الیکٹرونکس اقساط پر خریدنا چاہتے ہیں؟ دکان سے رابطہ کریں، ہم آپ کو طریقہ اور شرائط سمجھا دیں گے۔</p>
                    </div>
                    <ol class="steps">
                        @foreach ($steps as $step)
                            <li class="reveal"><span class="latin" aria-hidden="true">{{ $loop->iteration }}</span><p>{{ $step }}</p></li>
                        @endforeach
                    </ol>
                    <a class="btn-aq btn-gold" href="{{ $contactUrl }}" @if ($whatsappUrl) target="_blank" rel="noopener" @endif>اقساط کی تفصیلات کے لیے رابطہ کریں</a>
                </div>
                <div class="col-lg-5">
                    <div class="plan reveal" aria-hidden="true">
                        <div class="plan-top"><x-icon name="calendar" :size="26" /> اقساط کا شیڈول</div>
                        <ul>
                            <li class="paid"><i></i><b></b><span><x-icon name="check" :size="18" /></span></li>
                            <li class="paid"><i></i><b></b><span><x-icon name="check" :size="18" /></span></li>
                            <li class="next"><i></i><b></b><span></span></li>
                            <li><i></i><b></b><span></span></li>
                        </ul>
                        <p>رقم، مدت اور تاریخیں دکان پر طے ہوتی ہیں۔</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="band reasons" aria-labelledby="reasonsTitle">
        <div class="container">
            <div class="row g-3 g-lg-4">
                <div class="col-md-6 col-lg-4">
                    <div class="section-head reasons-head">
                        <h2 id="reasonsTitle">القیوم الیکٹرونکس ہی کیوں؟</h2>
                        <p>خریداری سے آخری قسط تک، ہر بات صاف اور لکھی ہوئی۔</p>
                    </div>
                </div>
                @foreach ($reasons as $reason)
                    <div class="col-md-6 col-lg-4 reveal">
                        <article class="reason">
                            <span class="reason-icon"><x-icon :name="$reason['icon']" :size="28" /></span>
                            <h3>{{ $reason['title'] }}</h3>
                            <p>{{ $reason['text'] }}</p>
                        </article>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="band about" id="about" aria-labelledby="aboutTitle">
        <div class="container">
            <div class="row align-items-center gy-5">
                <div class="col-lg-6">
                    <div class="shopfront reveal" aria-hidden="true">
                        <div class="shop-sign">
                            <strong>{{ $urduName }}</strong>
                            @if ($hasTwoNames)
                                <bdi>{{ $shopName }}</bdi>
                            @endif
                        </div>
                        <div class="shop-awning"></div>
                        <svg viewBox="0 0 560 270">
                            <rect width="560" height="270" fill="#22375f"/><rect x="16" y="0" width="348" height="236" fill="#fff1d6"/><rect x="384" y="0" width="160" height="270" fill="#fff1d6"/>
                            <path d="M16 206h348v30H16z" fill="#e2bd80"/><path d="M384 236h160v34H384z" fill="#e2bd80"/>
                            <use href="#art-fridge" x="36" y="26" width="86" height="190"/><use href="#art-tv" x="140" y="42" width="134" height="86"/><path d="M134 128h146v8H134z" fill="#8a6230"/><use href="#art-washer" x="150" y="142" width="64" height="75"/><use href="#art-oven" x="226" y="172" width="76" height="45"/><use href="#art-fan" x="298" y="116" width="58" height="99"/>
                            <path d="M464 0v270" stroke="#22375f" stroke-width="8"/><path d="M452 120v50M476 120v50" stroke="#f2aa35" stroke-width="6" stroke-linecap="round"/>
                            <path d="M90 0h60L70 236H16v-20zM420 0h30l-66 200v-90z" fill="#fff" opacity=".35"/>
                        </svg>
                    </div>
                </div>
                <div class="col-lg-6 about-copy">
                    <h2 id="aboutTitle">ہمارے بارے میں</h2>
                    <p class="about-lead"><bdi>{{ $shopName }}</bdi> ملتان، پاکستان میں الیکٹرونکس کی دکان ہے۔</p>
                    <p>یہاں گھر کی ضرورت کا الیکٹرونکس سامان ملتا ہے، اور جو گاہک پوری رقم ایک ساتھ ادا نہیں کرنا چاہتے، ان کے لیے اقساط پر خریداری کی سہولت موجود ہے۔</p>
                    <p>ہم چاہتے ہیں کہ آپ خریدنے سے پہلے ہر شرط سمجھ لیں۔ اس لیے معاہدہ تحریری ہوتا ہے، قسطوں کی تاریخیں پہلے سے طے ہوتی ہیں، اور ہر ادائیگی کی رسید دی جاتی ہے۔</p>
                    <a class="btn-aq btn-navy" href="#contact">ہم سے رابطہ کریں</a>
                </div>
            </div>
        </div>
    </section>

    <section class="contact" id="contact" aria-labelledby="contactTitle">
        <div class="container">
            <div class="contact-panel">
                <div class="contact-copy">
                    <h2 id="contactTitle">الیکٹرونکس کی خریداری کے لیے آج ہی رابطہ کریں</h2>
                    <p>مصنوعات اور اقساط کی مزید معلومات کے لیے <bdi>{{ $shopName }}</bdi> سے رابطہ کریں۔</p>
                    @if ($phones->isNotEmpty() || $mapUrl)
                        <div class="actions">
                            @if ($phones->isNotEmpty())
                                <a class="btn-aq btn-gold" href="{{ $phones[0]['tel'] }}"><x-icon name="phone" /> کال کریں</a>
                            @endif
                            @if ($whatsappUrl)
                                <a class="btn-aq btn-white" href="{{ $whatsappUrl }}" target="_blank" rel="noopener"><x-icon name="whatsapp" /> واٹس ایپ</a>
                            @endif
                            @if ($mapUrl)
                                <a class="btn-aq btn-line" href="{{ $mapUrl }}" target="_blank" rel="noopener"><x-icon name="pin" /> دکان کا پتا دیکھیں</a>
                            @endif
                        </div>
                    @endif
                    @if ($phones->isEmpty())
                        <p class="contact-visit">تفصیلات کے لیے دکان پر تشریف لائیں۔</p>
                    @endif
                    @if ($phones->isNotEmpty())
                        <ul class="contact-phones" aria-label="رابطہ نمبر">
                            @foreach ($phones as $phone)
                                <li><a href="{{ $phone['tel'] }}"><x-icon name="phone" :size="22" /> <span class="latin" dir="ltr">{{ $phone['display'] }}</span></a></li>
                            @endforeach
                        </ul>
                    @endif
                    @if ($shopAddress !== '')
                        <address class="contact-address"><x-icon name="pin" :size="24" /> <bdi>{{ $shopAddress }}</bdi></address>
                    @endif
                </div>
                <svg class="contact-art" viewBox="0 0 400 300" aria-hidden="true"><use href="#art-fan" x="20" y="70" width="118" height="201"/><use href="#art-fridge" x="262" y="16" width="118" height="260"/><use href="#art-washer" x="132" y="126" width="126" height="147"/></svg>
            </div>
        </div>
    </section>
</main>

<footer @class(['site-footer', 'has-whatsapp' => $whatsappUrl])>
    <div class="container">
        <div class="row gy-5">
            <div class="col-lg-4">
                <div class="footer-name">
                    @if ($shopLogoUrl)
                        <img src="{{ $shopLogoUrl }}" alt="" class="brand-logo" width="52" height="52">
                    @else
                        <svg class="brand-logo" viewBox="0 0 52 52" aria-hidden="true"><rect width="52" height="52" rx="13" fill="#1b3a7a"/><path d="M18.500 15.500a14 14 0 1 0 15 0" fill="none" stroke="#fff" stroke-width="4.500" stroke-linecap="round"/><path d="M26 10v14" stroke="#f2aa35" stroke-width="4.500" stroke-linecap="round"/><path d="m32 33 8 8" stroke="#18b6c9" stroke-width="4.500" stroke-linecap="round"/></svg>
                    @endif
                    <div>
                        <bdi class="footer-brand">{{ $shopName }}</bdi>
                        @if ($hasTwoNames)
                            <span class="footer-urdu">{{ $urduName }}</span>
                        @endif
                    </div>
                </div>
                <p>ملتان میں گھر کے الیکٹرونکس کی دکان، جہاں اقساط پر خریداری کی سہولت بھی موجود ہے۔</p>
            </div>
            <div class="col-md-7 col-lg-5">
                <h2>رابطے کی معلومات</h2>
                @if ($shopAddress !== '')
                    <p class="footer-address"><x-icon name="pin" /> <bdi>{{ $shopAddress }}</bdi></p>
                @endif
                @if ($phones)
                    <ul class="footer-phones">
                        @foreach ($phones as $phone)
                            <li><a class="latin" dir="ltr" href="{{ $phone['tel'] }}"><x-icon name="phone" :size="17" /> <span>{{ $phone['display'] }}</span></a></li>
                        @endforeach
                    </ul>
                @endif
            </div>
            <div class="col-md-5 col-lg-3">
                <h2>کاروباری معلومات</h2>
                <ul class="footer-facts">
                    <li><x-icon name="check" :size="17" /> ملتان، پاکستان</li>
                    <li><x-icon name="check" :size="17" /> گھریلو الیکٹرونکس</li>
                    <li><x-icon name="check" :size="17" /> اقساط پر خریداری</li>
                </ul>
            </div>
        </div>
        <div class="footer-end">
            <p dir="ltr" class="latin">Copyright &copy; {{ now()->year }} <bdi>{{ $shopName }}</bdi>. All Rights Reserved.</p>
            <a href="#home" class="to-top"><x-icon name="arrow-up" :size="18" /> اوپر جائیں</a>
        </div>
    </div>
</footer>

@if ($whatsappUrl)
    <a class="whatsapp-float" href="{{ $whatsappUrl }}" target="_blank" rel="noopener" aria-label="Chat with us on WhatsApp">
        <svg viewBox="0 0 16 16" width="32" height="32" fill="currentColor" aria-hidden="true"><path d="M13.601 2.326A7.85 7.85 0 0 0 7.994 0C3.627 0 .068 3.558.064 7.926c0 1.399.366 2.76 1.057 3.965L0 16l4.204-1.102a7.9 7.9 0 0 0 3.79.965h.004c4.368 0 7.926-3.558 7.93-7.93A7.9 7.9 0 0 0 13.6 2.326zM7.994 14.521a6.6 6.6 0 0 1-3.356-.92l-.24-.144-2.494.654.666-2.433-.156-.251a6.56 6.56 0 0 1-1.007-3.505c0-3.626 2.957-6.584 6.591-6.584a6.56 6.56 0 0 1 4.66 1.931 6.56 6.56 0 0 1 1.928 4.66c-.004 3.639-2.961 6.592-6.592 6.592m3.615-4.934c-.197-.099-1.17-.578-1.353-.646-.182-.065-.315-.099-.445.099-.133.197-.513.646-.627.775-.114.133-.232.148-.43.05-.197-.1-.836-.308-1.592-.985-.59-.525-.985-1.175-1.103-1.372-.114-.198-.011-.304.088-.403.087-.088.197-.232.296-.346.1-.114.133-.198.198-.33.065-.134.034-.248-.015-.347-.05-.099-.445-1.076-.612-1.47-.16-.389-.323-.335-.445-.34-.114-.007-.247-.007-.38-.007a.73.73 0 0 0-.529.247c-.182.198-.691.677-.691 1.654s.71 1.916.81 2.049c.098.133 1.394 2.132 3.383 2.992.47.205.84.326 1.129.418.475.152.904.129 1.246.08.38-.058 1.171-.48 1.338-.943.164-.464.164-.86.114-.943-.049-.084-.182-.133-.38-.232"/></svg>
        <span class="whatsapp-tip" dir="ltr" aria-hidden="true">Chat with us on WhatsApp</span>
    </a>
@endif
</body>
</html>

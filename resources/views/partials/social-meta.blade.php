@php
    $shareTitle = trim((string) config('app.company_name', 'شركة إمداد'));
    $shareDescription = trim((string) config('app.company_tagline', 'شركة الإمداد المستمر للتجهيزات العامة'));
    $host = request()->getHost();
    $scheme = request()->secure() || $host === 'ims-v2.asas-estates.com' ? 'https' : request()->getScheme();
    $shareBase = $scheme . '://' . $host;
    $shareUrl = $shareBase . '/';
    $shareImage = $shareBase . '/img/emdad-logo.png';
@endphp
<meta name="description" content="{{ $shareTitle }} — {{ $shareDescription }}">
<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ $shareTitle }}">
<meta property="og:title" content="{{ $shareTitle }}">
<meta property="og:description" content="{{ $shareDescription }}">
<meta property="og:url" content="{{ $shareUrl }}">
<meta property="og:locale" content="ar_AR">
<meta property="og:image" content="{{ $shareImage }}">
<meta property="og:image:secure_url" content="{{ $shareImage }}">
<meta property="og:image:type" content="image/png">
<meta property="og:image:width" content="1376">
<meta property="og:image:height" content="768">
<meta property="og:image:alt" content="{{ $shareTitle }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $shareTitle }}">
<meta name="twitter:description" content="{{ $shareDescription }}">
<meta name="twitter:image" content="{{ $shareImage }}">
<link rel="image_src" href="{{ $shareImage }}">

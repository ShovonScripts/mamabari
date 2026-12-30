@php
    $seoService = app(\App\Services\SeoManagerService::class);
    $seo = $seoService->getSettings();
    $siteTitle = (string) ($seo['seo_site_title'] ?? config('app.name', 'Mamabari'));
    $defaultDesc = (string) ($seo['seo_default_description'] ?? '');
    $defaultOgImage = trim((string) ($seo['seo_default_og_image'] ?? ''));
    $ogImageUrl = $defaultOgImage !== '' && ! str_starts_with($defaultOgImage, 'http')
        ? url($defaultOgImage)
        : $defaultOgImage;
    $googleVerify = trim((string) ($seo['seo_google_verification'] ?? ''));
    $bingVerify = trim((string) ($seo['seo_bing_verification'] ?? ''));
    $twitterHandle = trim((string) ($seo['seo_twitter_handle'] ?? ''));
    $noindex = (bool) ($seo['seo_noindex_site'] ?? false);
    $orgName = (string) ($seo['seo_organization_name'] ?? 'Mamabari');
    $orgLogo = trim((string) ($seo['seo_organization_logo'] ?? ''));
    $orgLogoUrl = $orgLogo !== '' && ! str_starts_with($orgLogo, 'http')
        ? url($orgLogo)
        : $orgLogo;
    $orgSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        'name' => $orgName,
        'url' => rtrim((string) config('app.url'), '/'),
    ];
    if ($orgLogoUrl !== '') {
        $orgSchema['logo'] = $orgLogoUrl;
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <meta name="csrf-token" content="{{ csrf_token() }}" />
        <link rel="icon" type="image/svg+xml" href="/favicon.svg" />
        <link rel="icon" href="/favicon.ico" sizes="any" />
        <link rel="canonical" href="{{ url()->current() }}" />
        @if ($noindex)
            <meta name="robots" content="noindex, nofollow" />
        @else
            <meta name="robots" content="index, follow" />
        @endif
        @if ($defaultDesc !== '')
            <meta inertia="description" head-key="description" name="description" content="{{ $defaultDesc }}" />
            <meta property="og:description" content="{{ $defaultDesc }}" />
            <meta name="twitter:description" content="{{ $defaultDesc }}" />
        @endif
        <meta property="og:site_name" content="{{ $orgName }}" />
        <meta property="og:type" content="website" />
        <meta property="og:title" content="{{ $siteTitle }}" />
        @if ($ogImageUrl !== '')
            <meta property="og:image" content="{{ $ogImageUrl }}" />
            <meta name="twitter:image" content="{{ $ogImageUrl }}" />
        @endif
        <meta name="twitter:card" content="summary_large_image" />
        @if ($twitterHandle !== '')
            <meta name="twitter:site" content="{{ $twitterHandle }}" />
        @endif
        @if ($googleVerify !== '')
            <meta name="google-site-verification" content="{{ $googleVerify }}" />
        @endif
        @if ($bingVerify !== '')
            <meta name="msvalidate.01" content="{{ $bingVerify }}" />
        @endif
        <script type="application/ld+json">{!! json_encode($orgSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>

        <title inertia>{{ $siteTitle }}</title>

        @routes
        @vite(['resources/css/app.css', 'resources/js/app.ts'])
        @inertiaHead
    </head>
    <body class="bg-sand text-ink font-sans antialiased">
        @inertia
    </body>
</html>

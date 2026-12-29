<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>TalentHub</title>
    <link rel="stylesheet" href="{{ asset('css/talenthub.css') }}">
    @vite('resources/js/app.ts')
    @inertiaHead
</head>
<body>
    <span data-needs-tz hidden></span>
    @inertia
    <script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>

{{-- FEATURE: LANDING-PAGE (not counted) | OWNER: Adiyat Shaik --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'SkillBridge — Skill-Based Freelance Matching' }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700&family=Unbounded:wght@700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-landing-bg text-landing-navy min-h-screen flex flex-col font-sans antialiased overflow-x-hidden relative">
    {{-- Soft blurred pink and lavender corner glows --}}
    <div aria-hidden="true" class="pointer-events-none fixed inset-0 overflow-hidden -z-10">
        <div class="absolute -top-28 -left-24 w-96 h-96 rounded-full bg-landing-glow-pink/60 blur-3xl"></div>
        <div class="absolute -bottom-28 -right-24 w-[28rem] h-[28rem] rounded-full bg-landing-glow-lavender/70 blur-3xl"></div>
    </div>

    {{ $slot }}
</body>
</html>

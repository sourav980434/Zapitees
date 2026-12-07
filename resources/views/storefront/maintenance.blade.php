<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ zp_setting('brand.name', 'ZAPITEES') }} — Maintenance</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-[#0B285E] text-white flex items-center justify-center p-6 font-sans">
    <main class="max-w-lg w-full text-center space-y-5 bg-white/10 backdrop-blur-md rounded-2xl p-8 border border-white/15 shadow-2xl">
        <p class="text-xs tracking-[0.3em] uppercase text-[#E5A93C] font-semibold">
            {{ zp_setting('brand.tagline', 'TELL YOUR STORY') }}
        </p>
        <h1 class="text-3xl font-extrabold uppercase tracking-tight">
            {{ $headline }}
        </h1>
        <p class="text-sm text-white/85 leading-relaxed">
            {{ $message }}
        </p>
        <div class="pt-2 text-xs text-white/70">
            Support: {{ zp_setting('brand.email', 'helpdesk@zapitees.com') }} &bull; {{ zp_setting('brand.phone', '+91 98043 49061') }}
        </div>
    </main>
</body>
</html>

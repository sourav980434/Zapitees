<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Zapitees — Core &amp; Module Status (Phase 0 + 1A)</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F4F5F7] text-slate-900 antialiased p-6 md:p-10">
    <div class="max-w-5xl mx-auto space-y-6">
        <header class="bg-[#0B285E] text-white rounded-2xl p-6 md:p-8 shadow-md flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs tracking-[0.28em] uppercase text-[#E5A93C] font-semibold">Zapitees Streetwear Platform</p>
                <h1 class="text-2xl md:text-3xl font-extrabold uppercase tracking-tight mt-1">
                    Modular Core Ready (No Node.js on Server)
                </h1>
                <p class="text-sm text-white/80 mt-1">
                    Laravel 12 + Blade + Alpine.js + Tailwind CSS + Filament Admin + MySQL
                </p>
            </div>
            <a href="{{ url('/admin/module-manager') }}"
               class="px-5 py-2.5 rounded-full bg-[#E5A93C] text-[#0B285E] font-bold text-sm hover:opacity-90 transition shadow">
                Open Module Switchboard (/admin)
            </a>
        </header>

        <section class="grid grid-cols-1 md:grid-cols-3 gap-4" x-data="{ filter: 'all' }">
            <div class="md:col-span-3 flex flex-wrap items-center justify-between gap-3 bg-white rounded-xl p-4 border border-slate-200">
                <div class="text-sm font-semibold text-slate-700">Live Configurable Module Flags</div>
                <div class="flex flex-wrap gap-2 text-xs">
                    <button @click="filter='all'" :class="filter==='all' ? 'bg-[#0B285E] text-white' : 'bg-slate-100 text-slate-700'" class="px-3 py-1.5 rounded-lg font-semibold">All</button>
                    <button @click="filter='on'" :class="filter==='on' ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-700'" class="px-3 py-1.5 rounded-lg font-semibold">ON</button>
                    <button @click="filter='off'" :class="filter==='off' ? 'bg-slate-700 text-white' : 'bg-slate-100 text-slate-700'" class="px-3 py-1.5 rounded-lg font-semibold">OFF</button>
                </div>
            </div>

            @foreach (config('zapitees_modules.modules', []) as $key => $meta)
                @php $enabled = zp_module($key); @endphp
                <div x-show="filter === 'all' || (filter === 'on' && {{ $enabled ? 'true' : 'false' }}) || (filter === 'off' && {{ $enabled ? 'false' : 'true' }})"
                     class="bg-white rounded-xl p-4 border border-slate-200 shadow-sm flex flex-col justify-between gap-2">
                    <div class="flex items-start justify-between gap-2">
                        <h2 class="font-bold text-sm text-slate-900">{{ $meta['name'] }}</h2>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $enabled ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                            {{ $enabled ? 'ON' : 'OFF' }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-500">{{ $meta['description'] }}</p>
                </div>
            @endforeach
        </section>
    </div>
</body>
</html>

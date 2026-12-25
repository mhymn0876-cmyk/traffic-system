{{-- عرض موقع البلاغ على الخريطة (للقراءة فقط) مع رابط خرائط Google --}}
@props(['report'])
@if ($report->hasCoordinates())
    @include('partials.leaflet')
    <div class="mt-4" x-data="{ failed: false }"
         x-init="whenLeaflet(ok => { if (! ok) { failed = true; return; }
                 const m = L.map($refs.map, { scrollWheelZoom: false }).setView([{{ $report->latitude }}, {{ $report->longitude }}], 16);
                 L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(m);
                 L.marker([{{ $report->latitude }}, {{ $report->longitude }}], { icon: trafficPin() }).addTo(m); })">
        <div x-ref="map" dir="ltr" class="relative isolate z-0 h-56 sm:h-64 w-full rounded-xl ring-1 ring-slate-200 bg-slate-100" x-show="! failed"></div>
        <p x-show="failed" x-cloak class="rounded-xl bg-slate-50 p-4 text-sm text-slate-500 ring-1 ring-slate-200">تعذّر تحميل الخريطة. تحقق من الاتصال بالإنترنت، أو افتح الموقع في خرائط Google.</p>
        <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
            <span dir="ltr" class="font-mono">{{ number_format($report->latitude, 6) }}, {{ number_format($report->longitude, 6) }}</span>
            <a href="{{ $report->mapUrl() }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3 py-1.5 font-bold text-white hover:bg-slate-700 transition">
                <x-icon name="pin" class="w-4 h-4" /> فتح في خرائط Google
            </a>
        </div>
    </div>
@endif

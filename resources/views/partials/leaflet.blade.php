{{-- مكتبة الخرائط Leaflet مع OpenStreetMap (مجانية وبدون مفتاح). تُحمَّل مرة وحدة في الصفحة --}}
@once
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script>
        // ينتظر تحميل المكتبة (لو ما فيش إنترنت يرجع false بعد 5 ثواني)
        window.whenLeaflet = function (cb) {
            let tries = 0;
            (function wait() {
                if (window.L) return cb(true);
                if (++tries > 50) return cb(false);
                setTimeout(wait, 100);
            })();
        };
        window.trafficPin = function () {
            return L.divIcon({ className: '', iconSize: [28, 40], iconAnchor: [14, 40],
                html: '<svg viewBox="0 0 24 34" width="28" height="40"><path d="M12 0C5.4 0 0 5.3 0 11.9 0 20.8 12 34 12 34s12-13.2 12-22.1C24 5.3 18.6 0 12 0z" fill="#dc2626"/><circle cx="12" cy="12" r="4.5" fill="#fff"/></svg>' });
        };
    </script>
@endonce

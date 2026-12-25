<x-app-layout>
    <x-slot name="header">بلاغ جديد</x-slot>

    <form method="POST" action="{{ route('citizen.reports.store') }}" enctype="multipart/form-data"
          x-data="reportForm(@js(old('type')))" @submit="busy = true" class="grid grid-cols-1 lg:grid-cols-3 gap-4 items-start">
        @csrf

        <div class="lg:col-span-2 space-y-4">
            {{-- نوع البلاغ --}}
            <x-card title="ما نوع المشكلة؟" icon="warning">
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    @foreach (config('traffic.report_types') as $key => $label)
                        @php [$icon, $cls] = \App\Support\Labels::REPORT_TYPE_STYLE[$key]; @endphp
                        <label class="group relative flex cursor-pointer flex-col items-center gap-2 rounded-2xl p-4 text-center ring-1 ring-slate-200 transition hover:shadow-md has-[:checked]:ring-2 has-[:checked]:ring-blue-600 has-[:checked]:bg-blue-50/60">
                            <input type="radio" name="type" value="{{ $key }}" x-model="type" class="sr-only">
                            <span class="flex w-12 h-12 items-center justify-center rounded-xl ring-1 ring-inset {{ $cls }} transition"><x-icon :name="$icon" /></span>
                            <span class="text-sm font-bold text-slate-700">{{ $label }}</span>
                            <span x-show="type === '{{ $key }}'" x-cloak class="absolute top-2 end-2 text-blue-600"><x-icon name="check" class="w-5 h-5" /></span>
                        </label>
                    @endforeach
                </div>
                <x-input-error :messages="$errors->get('type')" />
            </x-card>

            {{-- المكان والوقت --}}
            <x-card title="أين ومتى؟" icon="map">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="area" value="المنطقة" required />
                        <x-select id="area" name="area" :options="config('traffic.areas')" :selected="old('area')" placeholder="اختر المنطقة" required />
                        <x-input-error :messages="$errors->get('area')" />
                    </div>
                    <div>
                        <x-input-label for="occurred_at" value="وقت الحادثة" required />
                        <x-text-input id="occurred_at" name="occurred_at" type="datetime-local" :value="old('occurred_at', now()->format('Y-m-d\TH:i'))" :max="now()->format('Y-m-d\TH:i')" required />
                        <x-input-error :messages="$errors->get('occurred_at')" />
                    </div>
                    {{-- الموقع على الخريطة: GPS الجوال أو تحريك الدبوس --}}
                    <div class="sm:col-span-2" x-data="locationPicker(@js(old('latitude')), @js(old('longitude')))">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <x-input-label value="الموقع على الخريطة" />
                            <button type="button" @click="locate()" :disabled="locating" id="locate-btn"
                                    class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2 text-sm font-bold text-white hover:bg-blue-500 transition disabled:opacity-60">
                                <x-icon name="pin" class="w-5 h-5" />
                                <span x-text="locating ? 'جارٍ تحديد الموقع…' : 'تحديد موقعي الحالي'">تحديد موقعي الحالي</span>
                            </button>
                        </div>
                        <input type="hidden" name="latitude" :value="lat ?? ''">
                        <input type="hidden" name="longitude" :value="lng ?? ''">
                        <div x-ref="map" dir="ltr" x-show="! failed" class="relative isolate z-0 mt-2 h-60 sm:h-72 w-full rounded-xl ring-1 ring-slate-200 bg-slate-100"></div>
                        <p x-show="failed" x-cloak class="mt-2 rounded-xl bg-slate-50 p-3 text-xs text-slate-500 ring-1 ring-slate-200">تعذّر تحميل الخريطة، ويمكنك مع ذلك استخدام زر «تحديد موقعي الحالي» أو كتابة وصف المكان.</p>
                        <p class="mt-1 text-xs" :class="msg ? 'text-red-600' : 'text-slate-500'">
                            <span x-show="msg" x-text="msg"></span>
                            <span x-show="! msg && lat !== null">تم تحديد الموقع: <span dir="ltr" class="font-mono" x-text="Number(lat).toFixed(6) + ', ' + Number(lng).toFixed(6)"></span>. يمكنك تحريك الدبوس لتصحيحه.</span>
                            <span x-show="! msg && lat === null">اضغط على الزر، أو اضغط على الخريطة لوضع الدبوس في مكان الحادثة.</span>
                        </p>
                        <x-input-error :messages="array_merge($errors->get('latitude'), $errors->get('longitude'))" />
                    </div>
                    <div class="sm:col-span-2">
                        <x-input-label for="location" value="وصف المكان" />
                        <x-text-input id="location" name="location" :value="old('location')" placeholder="مثال: شارع عمر المختار، قرب الجامع (مطلوب إذا لم تحدد الموقع على الخريطة)" />
                        <x-input-error :messages="$errors->get('location')" />
                    </div>
                </div>
            </x-card>

            {{-- الوصف --}}
            <x-card title="صف المشكلة" icon="document">
                <x-textarea id="description" name="description" rows="4" x-model="desc" maxlength="2000"
                            placeholder="اكتب وصفًا واضحًا يساعد على التعامل مع البلاغ بسرعة.">{{ old('description') }}</x-textarea>
                <div class="mt-1 flex justify-between text-xs">
                    <x-input-error :messages="$errors->get('description')" />
                    <span class="ms-auto tabular-nums" :class="desc.length < 10 ? 'text-slate-400' : 'text-emerald-600'"><span x-text="desc.length"></span> / 2000</span>
                </div>
            </x-card>

            {{-- الصور --}}
            <x-card title="صور (اختياري)" subtitle="حتى 5 صور، وحجم كل صورة 5 ميغابايت كحد أقصى." icon="photo">
                <label @dragover.prevent="drag = true" @dragleave.prevent="drag = false" @drop.prevent="drag = false; add($event.dataTransfer.files)"
                       :class="drag ? 'border-blue-500 bg-blue-50' : 'border-slate-300 hover:border-slate-400 hover:bg-slate-50'"
                       class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed p-6 text-center transition">
                    <span class="flex w-12 h-12 items-center justify-center rounded-full bg-slate-100 text-slate-500"><x-icon name="photo" /></span>
                    <span class="text-sm font-semibold text-slate-700">اسحب الصور هنا أو اضغط للاختيار</span>
                    <span class="text-xs text-slate-500">JPG أو PNG أو WEBP</span>
                    <input type="file" accept="image/jpeg,image/png,image/webp" multiple class="sr-only" x-ref="picker" @change="add($event.target.files); $event.target.value = ''">
                </label>
                <input type="file" name="attachments[]" multiple class="hidden" x-ref="files">
                <p x-show="error" x-text="error" x-cloak class="mt-2 text-sm text-red-600"></p>
                <x-input-error :messages="array_merge($errors->get('attachments'), $errors->get('attachments.*') ? array_merge(...array_values($errors->get('attachments.*'))) : [])" />

                <div x-show="previews.length" x-cloak class="mt-4 grid grid-cols-3 sm:grid-cols-5 gap-3">
                    <template x-for="(p, i) in previews" :key="p.url">
                        <div class="group relative aspect-square overflow-hidden rounded-xl ring-1 ring-slate-200">
                            <img :src="p.url" class="h-full w-full object-cover" alt="">
                            <button type="button" @click="remove(i)" class="absolute top-1 end-1 flex w-7 h-7 items-center justify-center rounded-full bg-black/60 text-white opacity-90 hover:bg-red-600 transition" aria-label="حذف الصورة">
                                <x-icon name="close" class="w-4 h-4" />
                            </button>
                        </div>
                    </template>
                </div>
            </x-card>
        </div>

        {{-- ملخص وإرسال --}}
        <div class="space-y-4 lg:sticky lg:top-20">
            <x-card title="قبل الإرسال" icon="check">
                <ul class="space-y-2 text-sm">
                    <li class="flex items-center gap-2" :class="type ? 'text-emerald-700' : 'text-slate-500'"><x-icon name="check" class="w-5 h-5" /> نوع المشكلة</li>
                    <li class="flex items-center gap-2" :class="desc.length >= 10 ? 'text-emerald-700' : 'text-slate-500'"><x-icon name="check" class="w-5 h-5" /> وصف لا يقل عن 10 أحرف</li>
                    <li class="flex items-center gap-2" :class="previews.length ? 'text-emerald-700' : 'text-slate-400'"><x-icon name="photo" class="w-5 h-5" /> <span x-text="previews.length ? previews.length + ' صورة مرفقة' : 'دون صور'"></span></li>
                </ul>
                <button class="mt-5 w-full inline-flex items-center justify-center gap-2 rounded-xl bg-blue-700 px-5 py-3 font-bold text-white shadow-lg shadow-blue-700/20 hover:bg-blue-600 transition disabled:opacity-50"
                        :disabled="busy || !type || desc.length < 10">
                    <x-icon name="send" class="w-5 h-5 rtl:-scale-x-100" x-show="!busy" />
                    <span x-text="busy ? 'جارٍ الإرسال...' : 'إرسال البلاغ'">إرسال البلاغ</span>
                </button>
                <p class="mt-3 text-xs text-slate-500 leading-relaxed">يُرسل البلاغ إلى مدراء النظام، وسيصلك تنبيه عند كل تحديث على حالته.</p>
            </x-card>
        </div>
    </form>

    @include('partials.leaflet')
    <script>
        // اختيار الموقع: GPS من المتصفح (يحتاج HTTPS أو localhost) أو الضغط على الخريطة وتحريك الدبوس
        function locationPicker(lat, lng) {
            return {
                lat: lat !== null && lat !== '' ? Number(lat) : null,
                lng: lng !== null && lng !== '' ? Number(lng) : null,
                locating: false, failed: false, msg: '', map: null, pin: null,
                init() {
                    whenLeaflet(ok => {
                        if (! ok) { this.failed = true; return; }
                        const start = this.lat !== null ? [this.lat, this.lng] : [32.8872, 13.1913]; // طرابلس
                        this.map = L.map(this.$refs.map).setView(start, this.lat !== null ? 16 : 12);
                        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(this.map);
                        this.map.on('click', e => this.set(e.latlng.lat, e.latlng.lng, false));
                        if (this.lat !== null) this.set(this.lat, this.lng, false);
                    });
                },
                set(lat, lng, fly) {
                    this.lat = Math.round(lat * 1e7) / 1e7; this.lng = Math.round(lng * 1e7) / 1e7; this.msg = '';
                    if (! this.map) return;
                    if (! this.pin) {
                        this.pin = L.marker([lat, lng], { draggable: true, icon: trafficPin() }).addTo(this.map);
                        this.pin.on('dragend', () => { const p = this.pin.getLatLng(); this.lat = Math.round(p.lat * 1e7) / 1e7; this.lng = Math.round(p.lng * 1e7) / 1e7; });
                    } else {
                        this.pin.setLatLng([lat, lng]);
                    }
                    if (fly) this.map.setView([lat, lng], 17);
                },
                locate() {
                    if (! navigator.geolocation) { this.msg = 'المتصفح لا يدعم تحديد الموقع.'; return; }
                    this.locating = true; this.msg = '';
                    navigator.geolocation.getCurrentPosition(
                        p => { this.locating = false; this.set(p.coords.latitude, p.coords.longitude, true); },
                        e => { this.locating = false; this.msg = e.code === 1 ? 'لم تسمح بالوصول إلى موقعك. اضغط على الخريطة لتحديده يدويًا.' : 'تعذّر تحديد موقعك. اضغط على الخريطة لتحديده يدويًا.'; },
                        { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
                    );
                },
            };
        }

        // اختيار الصور ومعاينتها وحذفها قبل الإرسال
        function reportForm(type) {
            return {
                type: type, desc: document.getElementById('description')?.value ?? '', busy: false, drag: false, error: '',
                files: [], previews: [],
                init() { this.desc = this.$el.querySelector('#description').value; },
                add(list) {
                    this.error = '';
                    for (const f of list) {
                        if (this.files.length >= 5) { this.error = 'يمكن إرفاق 5 صور كحد أقصى.'; break; }
                        if (!['image/jpeg', 'image/png', 'image/webp'].includes(f.type)) { this.error = 'الصور المقبولة: JPG أو PNG أو WEBP.'; continue; }
                        if (f.size > 5 * 1024 * 1024) { this.error = 'حجم الصورة يجب ألا يتجاوز 5 ميغابايت.'; continue; }
                        this.files.push(f); this.previews.push({ url: URL.createObjectURL(f) });
                    }
                    this.sync();
                },
                remove(i) { URL.revokeObjectURL(this.previews[i].url); this.files.splice(i, 1); this.previews.splice(i, 1); this.sync(); },
                sync() { const dt = new DataTransfer(); this.files.forEach(f => dt.items.add(f)); this.$refs.files.files = dt.files; },
            };
        }
    </script>
</x-app-layout>

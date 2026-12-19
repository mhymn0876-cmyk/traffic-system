<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\PoliceOfficer;
use App\Models\User;
use App\Rules\LibyanPhone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

// FR-03: إدارة الحسابات (مدير النظام فقط — محمية بـ type:admin في routes/web.php)
class UserController extends Controller
{
    // قائمة الحسابات مع بحث وتصفية
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));

        $users = User::query()
            ->with(['policeOfficer', 'admin', 'citizen.driver'])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                      ->orWhere('email', 'like', "%{$q}%")
                      ->orWhere('phone', 'like', "%{$q}%")
                      ->orWhereHas('policeOfficer', fn ($p) => $p->where('badge_number', 'like', "%{$q}%"))
                      ->orWhereHas('admin', fn ($a) => $a->where('employee_number', 'like', "%{$q}%"));
                });
            })
            ->when(in_array($request->query('type'), ['citizen', 'police', 'admin'], true),
                fn ($query) => $query->where('type', $request->query('type')))
            ->when($request->query('status') === 'active', fn ($query) => $query->where('is_active', true))
            ->when($request->query('status') === 'inactive', fn ($query) => $query->where('is_active', false))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $counts = User::selectRaw('type, count(*) as total')->groupBy('type')->pluck('total', 'type');

        return view('admin.users.index', compact('users', 'counts'));
    }

    public function create(Request $request): View
    {
        $type = $request->query('type') === 'admin' ? 'admin' : 'police';

        return view('admin.users.create', compact('type'));
    }

    // إنشاء حساب شرطي أو مدير (المواطنين يسجّلوا بروحهم)
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type'            => ['required', Rule::in(['police', 'admin'])],
            'name'            => ['required', 'string', 'max:255'],
            'email'           => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'phone'           => ['nullable', new LibyanPhone],
            'password'        => ['required', 'confirmed', Password::defaults()],
            'badge_number'    => ['required_if:type,police', 'nullable', 'string', 'max:30', 'unique:police_officers,badge_number'],
            'rank'            => ['required_if:type,police', 'nullable', Rule::in(config('traffic.police_ranks'))],
            'station'         => ['required_if:type,police', 'nullable', Rule::in(config('traffic.areas'))],
            'employee_number' => ['required_if:type,admin', 'nullable', 'string', 'max:30', 'unique:admins,employee_number'],
        ]);

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name'     => $data['name'],
                'email'    => $data['email'],
                'phone'    => LibyanPhone::normalize($data['phone'] ?? null),
                'password' => $data['password'],
                'type'     => $data['type'],
            ]);

            if ($data['type'] === 'police') {
                PoliceOfficer::create([
                    'user_id'      => $user->id,
                    'badge_number' => $data['badge_number'],
                    'rank'         => $data['rank'],
                    'station'      => $data['station'],
                ]);
            } else {
                Admin::create(['user_id' => $user->id, 'employee_number' => $data['employee_number']]);
            }

            AuditLog::record('user_created', $user, null, collect($data)->except(['password', 'password_confirmation'])->filter()->all());

            return $user;
        });

        $label = $user->isPolice() ? 'الشرطي' : 'المدير';

        return redirect()->route('admin.users.index')->with('success', "تم إنشاء حساب {$label} «{$user->name}» بنجاح.");
    }

    public function edit(User $user): View
    {
        $user->load(['policeOfficer', 'admin', 'citizen.driver']);

        $logs = AuditLog::with('user')
            ->where('entity_type', 'User')->where('entity_id', $user->id)
            ->latest('created_at')->take(10)->get();

        return view('admin.users.edit', compact('user', 'logs'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $rules = [
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone'    => ['nullable', new LibyanPhone],
            'password' => ['nullable', 'confirmed', Password::defaults()], // فاضي = دون تغيير
        ];

        if ($user->isPolice()) {
            $rules += [
                'badge_number' => ['required', 'string', 'max:30', Rule::unique('police_officers', 'badge_number')->ignore($user->id, 'user_id')],
                'rank'         => ['required', Rule::in(config('traffic.police_ranks'))],
                'station'      => ['required', Rule::in(config('traffic.areas'))],
            ];
        } elseif ($user->isAdmin()) {
            $rules['employee_number'] = ['required', 'string', 'max:30', Rule::unique('admins', 'employee_number')->ignore($user->id, 'user_id')];
        } else {
            $rules['city'] = ['nullable', 'string', 'max:100'];
        }

        $data = $request->validate($rules);
        $data['phone'] = LibyanPhone::normalize($data['phone'] ?? null);

        DB::transaction(function () use ($user, $data) {
            $old = [];
            $new = [];

            $track = function ($model, array $fields) use ($data, &$old, &$new) {
                foreach ($fields as $field) {
                    if (array_key_exists($field, $data) && $model->{$field} != $data[$field]) {
                        $old[$field] = $model->{$field};
                        $new[$field] = $data[$field];
                        $model->{$field} = $data[$field];
                    }
                }
                $model->save();
            };

            $track($user, ['name', 'email', 'phone']);

            if (! empty($data['password'])) {
                $user->update(['password' => $data['password']]);
                $new['password'] = 'تم تغييرها';
            }

            match (true) {
                $user->isPolice() => $track($user->policeOfficer, ['badge_number', 'rank', 'station']),
                $user->isAdmin()  => $track($user->admin, ['employee_number']),
                default           => $user->citizen ? $track($user->citizen, ['city']) : null,
            };

            if ($new) {
                AuditLog::record('user_updated', $user, $old ?: null, $new);
            }
        });

        return redirect()->route('admin.users.edit', $user)->with('success', 'تم حفظ التعديلات.');
    }

    // إيقاف / تفعيل الحساب
    public function toggle(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'لا يمكنك إيقاف حسابك.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        if (! $user->is_active) {
            // يطلع من كل الأجهزة على طول
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        AuditLog::record($user->is_active ? 'user_activated' : 'user_deactivated', $user,
            ['is_active' => ! $user->is_active], ['is_active' => $user->is_active]);

        return back()->with('success', $user->is_active
            ? "تم تفعيل حساب «{$user->name}»."
            : "تم إيقاف حساب «{$user->name}»، ولن يتمكن من الدخول إلى النظام حتى يُعاد تفعيله.");
    }
}

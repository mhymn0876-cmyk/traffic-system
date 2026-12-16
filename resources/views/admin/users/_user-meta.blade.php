{{-- سطر صغير تحت اسم المستخدم حسب نوعه --}}
@if ($user->isPolice())
    {{ $user->policeOfficer?->rank }} · <span dir="ltr">{{ $user->policeOfficer?->badge_number }}</span> · {{ $user->policeOfficer?->station }}
@elseif ($user->isAdmin())
    الرقم الوظيفي <span dir="ltr">{{ $user->admin?->employee_number }}</span>
@elseif ($user->citizen?->driver)
    سائق · الرقم الوطني <span dir="ltr">{{ $user->citizen->driver->national_id }}</span>
@else
    مواطن{{ $user->citizen?->city ? ' · '.$user->citizen->city : '' }}
@endif

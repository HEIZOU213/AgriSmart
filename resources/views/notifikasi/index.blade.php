@if($user->role === 'admin')
    <x-admin-layout>
        @include('notifikasi._content')
    </x-admin-layout>
@elseif($user->role === 'pekebun')
    <x-portal-selection-layout title="Notifikasi">
        <div class="py-8 px-4 sm:px-6 lg:px-8">
            @include('notifikasi._content')
        </div>
    </x-portal-selection-layout>
@else
    <x-konsumen-layout>
        <div class="py-8 px-4 sm:px-6 lg:px-8">
            @include('notifikasi._content')
        </div>
    </x-konsumen-layout>
@endif

@extends('layouts.app')
@php($navigation = \App\Support\AuthenticatedNavigation::make(request()->user(), request()))
@section('topbar')
    <x-navigation.topbar :name="$navigation['name']" :role-label="$navigation['roleLabel']" :show-search="false" :notification-url="$navigation['notificationUrl']" :notification-count="$navigation['notificationCount']" :logout-url="$navigation['logoutUrl']" :mobile-drawer="true" />
@endsection
@section('sidebar')
    <x-navigation.sidebar :name="$navigation['name']" :role-label="$navigation['roleLabel']" :items="$navigation['items']" :notification="$navigation['notification']" />
@endsection
@section('mobile-sidebar')
    <x-navigation.sidebar :name="$navigation['name']" :role-label="$navigation['roleLabel']" :items="$navigation['items']" :notification="$navigation['notification']" />
@endsection
@section('content')
    <div class="space-y-5">
        @if (session('status'))
            <x-feedback.alert tone="success">{{ session('status') }}</x-feedback.alert>
        @endif
        @if ($errors->any())
            <x-feedback.alert tone="danger" title="Periksa kembali input">
                <x-forms.input-error :messages="$errors->all()" />
            </x-feedback.alert>
        @endif
        @yield('management')
    </div>
@endsection

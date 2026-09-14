<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        @include('partials.head')
        @stack('admin-head')
    </head>
    <body class="admin-app h-full min-h-screen w-full flex bg-app text-primary overflow-hidden font-sans antialiased" style="--admin-nav-width:263px;--admin-rail-width:clamp(320px,22vw,420px)">
        @include('partials.admin-nav')
        <livewire:admin.command-palette />
        <x-toast-region />
        <div class="cms-workspace flex-1 flex min-w-0 min-h-0 overflow-hidden" data-flux-main>
            <div class="flex-1 min-w-0 min-h-0 flex flex-col">
                <header class="cms-global-topbar" aria-label="Application toolbar">
                    <nav class="cms-breadcrumbs" aria-label="Breadcrumb"><a href="{{ route('admin.dashboard') }}" wire:navigate>Pilot CMS</a><x-pilot-events::icon name="chevron-right" size="xs" /><span aria-current="page">Events</span></nav>
                    <div class="cms-global-actions">
                        <button type="button" x-data x-on:click="$dispatch('open-command-palette')" class="cms-iconbtn" aria-label="Search" title="Search (⌘K)"><x-pilot-events::icon name="search" size="sm" /></button>
                        <button type="button" class="cms-iconbtn" x-data="{ dark: document.documentElement.classList.contains('dark') }" x-on:click="$flux.appearance = dark ? 'light' : 'dark'" x-on:pilot-theme-changed.window="dark = $event.detail.isDark" x-on:livewire:navigated.window="dark = document.documentElement.classList.contains('dark')" x-bind:aria-label="dark ? 'Switch to light mode' : 'Switch to dark mode'" title="Change appearance"><span x-show="dark"><x-pilot-events::icon name="sun" size="sm" /></span><span x-show="!dark"><x-pilot-events::icon name="moon" size="sm" /></span></button>
                    </div>
                </header>
                {{ $slot }}
            </div>
        </div>
        @fluxScripts
    </body>
</html>

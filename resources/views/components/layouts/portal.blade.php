@props(['role' => 'student', 'active' => null, 'title' => 'Portal'])
@php
    // [label, short label (mobile tab), url, icon, show in mobile tabs]
    $navs = [
        'student' => [
            'dashboard' => ['Dashboard', 'Home', '/student/dashboard', 'dashboard', true],
            'application' => ['ID application', 'Apply', '/student/application', 'file', true],
            'status' => ['My application', 'Status', '/student/status', 'clipboard', false],
            'schedule' => ['Claiming schedule', 'Schedule', '/student/schedule', 'calendar', true],
            'notifications' => ['Notifications', 'Updates', '/student/notifications', 'bell', true],
            'messages' => ['Messages', 'Messages', '/student/messages', 'mail', false],
            'profile' => ['Profile', 'Profile', '/student/profile', 'user', false],
        ],
        'registrar' => [
            'overview' => ['Overview', 'Overview', '/registrar', 'dashboard', false],
            'verification' => ['First verification', 'Verify', '/registrar/verification', 'file', false],
            'claiming' => ['Claiming day', 'Claiming', '/registrar/claiming', 'shield', false],
            'claiming_calendar' => ['Claiming calendar', 'Calendar', '/registrar/claiming-calendar', 'calendar', false],
            'noshows' => ['No-shows & reschedules', 'No-shows', '/registrar/no-shows', 'user-x', false],
            'records' => ['Records', 'Records', '/registrar/records', 'folder', false],
            'messages' => ['Messages', 'Messages', '/registrar/messages', 'mail', false],
        ],
        'admin' => [
            'dashboard' => ['Dashboard', 'Home', '/admin', 'dashboard', false],
            'users' => ['User accounts', 'Users', '/admin/users', 'users', false],
            'roles' => ['Roles & permissions', 'Roles', '/admin/roles', 'lock', false],
            'reports' => ['Reports & exports', 'Reports', '/admin/reports', 'chart', false],
            'notifications' => ['Email delivery', 'Delivery', '/admin/notifications', 'bell', true],
            'messages' => ['Messages', 'Messages', '/admin/messages', 'mail', false],
            'privacy_requests' => ['Privacy requests', 'Privacy', '/admin/privacy-requests', 'shield', false],
            'activity' => ['Activity log', 'Activity', '/admin/activity', 'clock', false],
            'settings' => ['Settings', 'Settings', '/admin/settings', 'settings', false],
        ],
    ];
    $authUser = auth()->user();
    $people = [
        'student' => [$authUser?->name ?? 'Student', 'Student · ' . ($authUser?->student_number ?? '—'), '/student/profile'],
        'registrar' => [$authUser?->name ?? 'Registrar Staff', 'Registrar / ID Personnel', '/registrar'],
        'admin' => [$authUser?->name ?? 'Administrator', 'System administrator', '/admin/settings'],
    ];
    $workspaces = ['student' => 'Student workspace', 'registrar' => 'Registrar workspace', 'admin' => 'System administration'];
    $nav = $navs[$role];
    $person = $people[$role];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} | CvSU Student ID Portal</title>
    <link rel="icon" href="{{ asset('images/cvsu-logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-cvsu-bg font-sans text-cvsu-ink antialiased">
<a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-3 focus:top-3 focus:z-50 focus:rounded-md focus:bg-white focus:px-3 focus:py-2">Skip to content</a>
<div class="min-h-screen md:flex"
     x-data="{ open: false, collapsed: (() => { try { return localStorage.getItem('cvsu-sidebar') === '1' } catch (e) { return false } })() }"
     x-init="$watch('collapsed', v => { try { localStorage.setItem('cvsu-sidebar', v ? '1' : '0') } catch (e) {} })">

    <div x-show="open" x-cloak x-on:click="open = false" class="fixed inset-0 z-30 bg-slate-900/50 md:hidden" x-transition.opacity></div>

    {{-- Sidebar: Clean white logo header + Dark Green 30% navigation + Gold 10% accents --}}
    <aside class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-cvsu-green-dark text-white transition-all duration-200 md:sticky md:top-0 md:h-screen md:translate-x-0"
           :class="[open ? 'translate-x-0' : '-translate-x-full', collapsed ? 'md:w-[72px]' : 'md:w-64']">
        {{-- White logo header matching topbar h-14 for a seamless gold divider --}}
        <div class="flex h-14 items-center gap-3 border-b-2 border-cvsu-gold/70 bg-white px-4 text-cvsu-ink" :class="collapsed && 'md:justify-center'">
            <x-ui.logo class="h-10 w-10" />
            <div class="min-w-0 leading-tight" :class="collapsed && 'md:hidden'">
                <p class="truncate text-sm font-bold text-cvsu-ink">Cavite State University</p>
                <p class="text-[11px] font-semibold text-cvsu-green">Student ID Portal</p>
            </div>
        </div>

        <nav class="flex-1 space-y-0.5 overflow-y-auto px-3 py-4 text-sm" aria-label="Main">
            @foreach($nav as $key => [$label, $short, $href, $icon, $tab])
                <a href="{{ url($href) }}" title="{{ $label }}" @if($active === $key) aria-current="page" @endif
                   @class([
                       'relative flex items-center gap-3 rounded-lg px-3 py-2.5 transition',
                       'bg-white/15 font-semibold text-white' => $active === $key,
                       'text-white/80 hover:bg-white/10 hover:text-white' => $active !== $key,
                       'pl-7 text-[13px]' => $key === 'claiming_calendar',
                   ]) :class="collapsed && 'md:justify-center md:px-0'">
                    @if($active === $key)<span class="absolute left-0 top-2 h-6 w-1 rounded-r bg-cvsu-gold"></span>@endif
                    <x-ui.icon :name="$icon" class="h-[18px] w-[18px] {{ $active === $key ? 'text-cvsu-gold' : '' }}" />
                    <span class="flex-1" :class="collapsed && 'md:hidden'">{{ $label }}</span>
                    @if($role === 'student' && $key === 'notifications')
                        @php
                            $studentUnreadNav = once(fn () => auth()->user()?->unreadNotifications()->count() ?? 0);
                        @endphp
                        @if($studentUnreadNav > 0)
                            <span :class="collapsed && 'md:hidden'" class="rounded-full bg-cvsu-gold px-2 py-0.5 text-[11px] font-bold text-cvsu-green-dark">{{ $studentUnreadNav }}</span>
                        @endif
                    @endif
                    @if($key === 'messages')
                        @php
                            $unreadMessagesNav = once(fn () => \App\Models\MessageRecipient::query()->where('user_id', auth()->id())->whereNull('read_at')->count());
                        @endphp
                        @if($unreadMessagesNav > 0)
                            <span :class="collapsed && 'md:hidden'" class="rounded-full bg-cvsu-gold px-2 py-0.5 text-[11px] font-bold text-cvsu-green-dark">{{ $unreadMessagesNav }}</span>
                        @endif
                    @endif
                </a>
            @endforeach
        </nav>

        <div class="border-t border-white/10 p-3 text-xs" :class="collapsed && 'md:hidden'">
            <p class="px-1 font-medium text-cvsu-gold">Need assistance?</p>
            <p class="px-1 text-white/75">registrar@cvsu.edu.ph · Indang, Cavite</p>
        </div>
        <div class="border-t border-white/10 p-3">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" title="Sign out" class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm text-white/85 transition hover:bg-white/10 hover:text-white" :class="collapsed && 'md:justify-center md:px-0'">
                    <x-ui.icon name="logout" class="h-[18px] w-[18px]" /><span :class="collapsed && 'md:hidden'">Sign out</span>
                </button>
            </form>
        </div>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="sticky top-0 z-20 flex h-14 items-center gap-2 border-b-2 border-cvsu-gold/70 bg-white px-3 md:px-6">
            <button type="button" class="rounded-lg p-2 text-gray-600 hover:bg-gray-100 md:hidden" x-on:click="open = true" aria-label="Open menu"><x-ui.icon name="menu" class="h-5 w-5" /></button>
            <button type="button" class="hidden rounded-lg p-2 text-gray-500 hover:bg-gray-100 md:block" x-on:click="collapsed = !collapsed" aria-label="Collapse sidebar"><x-ui.icon name="panel" class="h-5 w-5" /></button>
            <p class="truncate text-sm text-gray-500"><span class="hidden sm:inline">CvSU / </span><span class="font-medium text-cvsu-ink">{{ $workspaces[$role] }}</span></p>

            <div class="ml-auto flex items-center gap-1 sm:gap-2">
                <span class="hidden rounded-full bg-cvsu-green-50 px-3 py-1 text-xs font-medium text-cvsu-green lg:inline">Academic year 2026-2027</span>

                {{-- Notifications --}}
                @php
                    $studentUnread = $role === 'student' ? once(fn () => auth()->user()?->unreadNotifications()->count() ?? 0) : 0;
                    $studentRecent = $role === 'student' ? once(fn () => auth()->user()?->notifications()->latest()->limit(5)->get() ?? collect()) : collect();
                @endphp
                <div class="relative" x-data="{ o: false }" x-on:click.outside="o = false" x-on:keydown.escape.window="o = false">
                    <button type="button" class="relative rounded-lg p-2 text-gray-600 hover:bg-gray-100" x-on:click="o = !o" aria-label="Notifications" :aria-expanded="o">
                        <x-ui.icon name="bell" class="h-5 w-5" />
                        @if($role !== 'student' || $studentUnread > 0)
                            <span class="absolute right-1.5 top-1.5 h-2 w-2 rounded-full bg-cvsu-gold ring-2 ring-white"></span>
                        @endif
                    </button>
                    <div x-show="o" x-cloak x-transition class="absolute right-0 mt-2 w-80 max-w-[calc(100vw-1.5rem)] overflow-hidden rounded-xl border border-gray-200 bg-white shadow-lg">
                        <p class="flex items-center justify-between border-b border-gray-100 px-4 py-3 text-sm font-semibold">
                            <span>Notifications</span>
                            @if($role === 'student' && $studentUnread > 0)
                                <span class="rounded-full bg-cvsu-green-50 px-2 py-0.5 text-[11px] font-semibold text-cvsu-green-dark">{{ $studentUnread }} unread</span>
                            @endif
                        </p>
                        @if($role === 'student')
                            <ul class="divide-y divide-gray-100 text-sm">
                                @forelse($studentRecent as $item)
                                    <li class="px-4 py-3 {{ $item->read_at === null ? 'bg-cvsu-green-50/40' : '' }}">
                                        <p class="font-medium text-cvsu-ink">{{ $item->data['title'] ?? 'Update' }}</p>
                                        <p class="text-xs text-gray-500">{{ $item->created_at?->diffForHumans() }}</p>
                                    </li>
                                @empty
                                    <li class="px-4 py-4 text-center text-xs text-gray-500">No notifications yet.</li>
                                @endforelse
                            </ul>
                        @else
                            <ul class="divide-y divide-gray-100 text-sm">
                                <li class="px-4 py-3 text-xs text-gray-500">Check workspace queues for active items.</li>
                            </ul>
                        @endif
                        <a href="{{ url($role === 'student' ? '/student/notifications' : ($role === 'registrar' ? '/registrar/claiming' : '/admin/activity')) }}" class="block border-t border-gray-100 px-4 py-2.5 text-center text-xs font-semibold text-cvsu-green hover:bg-gray-50">View all</a>
                    </div>
                </div>

                {{-- Profile --}}
                <div class="relative" x-data="{ o: false }" x-on:click.outside="o = false" x-on:keydown.escape.window="o = false">
                    <button type="button" class="flex items-center gap-2 rounded-lg p-1.5 hover:bg-gray-100" x-on:click="o = !o" :aria-expanded="o">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-cvsu-green text-xs font-semibold text-white">{{ strtoupper(substr($person[0], 0, 1)) }}</span>
                        <span class="hidden text-left text-xs leading-tight sm:block"><span class="block font-semibold">{{ $person[0] }}</span><span class="text-gray-500">{{ $person[1] }}</span></span>
                        <x-ui.icon name="chevron-down" class="hidden h-3.5 w-3.5 text-gray-400 sm:block" />
                    </button>
                    <div x-show="o" x-cloak x-transition class="absolute right-0 mt-2 w-52 overflow-hidden rounded-xl border border-gray-200 bg-white py-1 text-sm shadow-lg">
                        <a href="{{ url($person[2]) }}" class="block px-4 py-2 hover:bg-gray-50">{{ $role === 'student' ? 'Profile' : 'My workspace' }}</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="block w-full px-4 py-2 text-left text-red-700 hover:bg-red-50">Sign out</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main id="main" @class(['cvsu-page-enter mx-auto w-full max-w-6xl flex-1 px-4 py-6 md:px-6 md:py-8', 'pb-24 md:pb-8' => $role === 'student'])>
            {{ $slot }}
        </main>
        <footer class="border-t border-gray-200 bg-white px-6 py-3 text-center text-[11px] text-gray-400 @if($role === 'student') mb-14 md:mb-0 @endif">
            <div class="space-y-1.5">
                <x-legal.footer-links />
                <p>&copy; {{ date('Y') }} Cavite State University · Student ID Application &amp; Verification System</p>
            </div>
        </footer>
    </div>

    @if($role === 'student')
        <nav class="fixed inset-x-0 bottom-0 z-20 grid grid-cols-4 border-t border-gray-200 bg-white md:hidden" aria-label="Quick navigation">
            @foreach(array_filter($nav, fn ($n) => $n[4]) as $key => [$label, $short, $href, $icon, $tab])
                <a href="{{ url($href) }}" @class(['flex flex-col items-center gap-1 py-2.5 text-[11px]', 'font-semibold text-cvsu-green' => $active === $key, 'text-gray-500' => $active !== $key])>
                    <x-ui.icon :name="$icon" class="h-5 w-5" />{{ $short }}
                </a>
            @endforeach
        </nav>
    @endif
</div>
<x-legal.cookie-notice />
<x-ui.toasts />
</body>
</html>

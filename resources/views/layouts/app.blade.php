<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', config('app.name', 'LocalHub'))</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet" />

    <script>
        (function () {
            try {
                var stored = localStorage.getItem('lh-theme');
                var theme = stored === 'dark' || stored === 'light'
                    ? stored
                    : (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
                document.documentElement.dataset.theme = theme;
                document.documentElement.style.colorScheme = theme;
            } catch (error) {
                document.documentElement.dataset.theme = 'light';
            }
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased">
    <header class="lh-header sticky top-0 z-40">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-3 px-4 sm:px-6">
            <a href="{{ url('/') }}" class="flex min-w-0 items-center gap-2.5">
                <span class="lh-brand-mark" aria-hidden="true">LH</span>
                <span class="min-w-0 leading-tight">
                    <span class="lh-brand block truncate text-base text-slate-900 sm:text-lg">
                        {{ config('app.name', 'LocalHub') }}
                    </span>
                    <span class="hidden truncate text-[11px] lh-muted sm:block">
                        {{ __('interface.tagline') }}
                    </span>
                </span>
            </a>

            <div class="flex items-center gap-1 sm:gap-2">
                <form method="post" action="{{ route('locale.update') }}"
                      class="lh-seg hidden sm:inline-flex" aria-label="{{ __('interface.language') }}">
                    @csrf
                    <button type="submit" name="locale" value="fr"
                            @class(['lh-seg-btn', 'lh-seg-btn-active' => app()->getLocale() === 'fr'])
                            aria-pressed="{{ app()->getLocale() === 'fr' ? 'true' : 'false' }}">FR</button>
                    <button type="submit" name="locale" value="en"
                            @class(['lh-seg-btn', 'lh-seg-btn-active' => app()->getLocale() === 'en'])
                            aria-pressed="{{ app()->getLocale() === 'en' ? 'true' : 'false' }}">EN</button>
                </form>

                <button type="button" data-theme-toggle
                        class="lh-icon-btn"
                        aria-pressed="false"
                        aria-label="{{ __('interface.theme_switch_to_dark') }}"
                        title="{{ __('interface.theme_switch_to_dark') }}"
                        data-label-dark="{{ __('interface.theme_switch_to_dark') }}"
                        data-label-light="{{ __('interface.theme_switch_to_light') }}">
                    <svg class="theme-icon-moon h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M20.2 14.6A8.4 8.4 0 0 1 9.4 3.8 8.4 8.4 0 1 0 20.2 14.6Z" />
                    </svg>
                    <svg class="theme-icon-sun h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="4" />
                        <path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4" />
                    </svg>
                </button>

                @auth
                    <a href="{{ route('notifications.index') }}"
                       class="lh-icon-btn relative"
                       aria-label="{{ __('interface.notifications') }}"
                       title="{{ __('interface.notifications') }}">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                             stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M18 8a6 6 0 1 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9" />
                            <path d="M10.3 21a2 2 0 0 0 3.4 0" />
                        </svg>
                        @php($nonLues = auth()->user()->unreadNotifications()->count())
                        @if ($nonLues > 0)
                            <span class="lh-pulse absolute -right-0.5 -top-0.5 inline-flex min-w-4 items-center justify-center rounded-full bg-rose-600 px-1 text-[10px] font-semibold text-white">
                                {{ $nonLues }}
                            </span>
                        @endif
                    </a>

                    <a href="{{ route('account.show') }}"
                       class="flex items-center gap-2 rounded-lg px-1 py-1 transition hover:bg-slate-100">
                        <span class="lh-avatar" aria-hidden="true">
                            {{ mb_substr(auth()->user()->prenom ?? auth()->user()->nom ?? '?', 0, 1) }}
                        </span>
                        <span class="hidden text-left text-xs font-semibold leading-tight text-slate-800 md:block">
                            {{ auth()->user()->prenom ?? auth()->user()->nom }}
                            <span class="block text-[10px] font-normal lh-muted">
                                {{ __('interface.nav_account') }}
                            </span>
                        </span>
                    </a>
                @else
                    <a href="{{ route('login') }}" class="lh-nav-link px-2 text-sm sm:px-3">
                        {{ __('interface.nav_login') }}
                    </a>
                    <a href="{{ route('register') }}" class="lh-btn lh-btn-sm">
                        {{ __('interface.nav_register') }}
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <div class="mx-auto w-full max-w-7xl px-4 sm:px-6 lg:grid lg:grid-cols-[240px_minmax(0,1fr)] lg:items-start lg:gap-8">
        <aside class="lg:sticky lg:top-20 lg:self-start lg:py-8">
            <div class="flex items-center justify-between gap-2 pt-3 lg:pt-0">
                <p class="hidden text-[11px] font-bold uppercase tracking-wider lh-faint lg:block">
                    {{ __('interface.navigation') }}
                </p>
                <form method="post" action="{{ route('locale.update') }}"
                      class="lh-seg sm:hidden" aria-label="{{ __('interface.language') }}">
                    @csrf
                    <button type="submit" name="locale" value="fr"
                            @class(['lh-seg-btn', 'lh-seg-btn-active' => app()->getLocale() === 'fr'])
                            aria-pressed="{{ app()->getLocale() === 'fr' ? 'true' : 'false' }}">FR</button>
                    <button type="submit" name="locale" value="en"
                            @class(['lh-seg-btn', 'lh-seg-btn-active' => app()->getLocale() === 'en'])
                            aria-pressed="{{ app()->getLocale() === 'en' ? 'true' : 'false' }}">EN</button>
                </form>
            </div>

            <nav class="mt-3 flex gap-2 overflow-x-auto pb-2 lg:mt-2 lg:flex-col lg:gap-1 lg:overflow-visible lg:pb-0"
                 aria-label="{{ __('interface.navigation') }}">
                <a href="{{ url('/') }}"
                   @class(['lh-nav-link', 'lh-nav-link-active' => request()->routeIs('home')])>
                    <span class="lh-nav-icon" aria-hidden="true">🏠</span>
                    {{ __('interface.feed') }}
                </a>
                <a href="{{ route('publications.index') }}"
                   @class(['lh-nav-link', 'lh-nav-link-active' => request()->routeIs('publications.*')])>
                    <span class="lh-nav-icon" aria-hidden="true">📰</span>
                    {{ __('interface.nav_publications') }}
                </a>
                @if (Route::has('outils.index'))
                    <a href="{{ route('outils.index') }}"
                       @class(['lh-nav-link', 'lh-nav-link-active' => request()->routeIs('outils.*')])>
                        <span class="lh-nav-icon" aria-hidden="true">🛠️</span>
                        {{ __('interface.nav_tools') }}
                    </a>
                @endif
                <a href="{{ route('demandes-aide.index') }}"
                   @class(['lh-nav-link', 'lh-nav-link-active' => request()->routeIs('demandes-aide.*')])>
                    <span class="lh-nav-icon" aria-hidden="true">🤝</span>
                    {{ __('interface.nav_help') }}
                </a>
                <a href="{{ route('annonces.index') }}"
                   @class(['lh-nav-link', 'lh-nav-link-active' => request()->routeIs('annonces.*')])>
                    <span class="lh-nav-icon" aria-hidden="true">🛒</span>
                    {{ __('interface.nav_market') }}
                </a>
                <a href="{{ route('evenements.index') }}"
                   @class(['lh-nav-link', 'lh-nav-link-active' => request()->routeIs('evenements.*')])>
                    <span class="lh-nav-icon" aria-hidden="true">📅</span>
                    {{ __('interface.nav_events') }}
                </a>
                <a href="{{ route('rencontres.index') }}"
                   @class(['lh-nav-link', 'lh-nav-link-active' => request()->routeIs('rencontres.*')])>
                    <span class="lh-nav-icon" aria-hidden="true">🫂</span>
                    {{ __('interface.nav_meetups') }}
                </a>

                @auth
                    <a href="{{ route('prets.index') }}"
                       @class(['lh-nav-link', 'lh-nav-link-active' => request()->routeIs('prets.*')])>
                        <span class="lh-nav-icon" aria-hidden="true">🔁</span>
                        {{ __('interface.my_loans') }}
                    </a>
                    <a href="{{ route('conversations.index') }}"
                       @class(['lh-nav-link', 'lh-nav-link-active' => request()->routeIs('conversations.*')])>
                        <span class="lh-nav-icon" aria-hidden="true">💬</span>
                        {{ __('interface.nav_messages') }}
                    </a>

                    @if (auth()->user()?->role === \App\Models\User::ROLE_MANAGER)
                        <div class="hidden lg:my-2 lg:block lg:border-t lg:border-slate-200"></div>
                        <a href="{{ route('moderation.index') }}"
                           @class(['lh-nav-link', 'lh-nav-link-active' => request()->routeIs('moderation.*')])>
                            <span class="lh-nav-icon" aria-hidden="true">🛡️</span>
                            {{ __('interface.nav_moderation') }}
                        </a>
                        <a href="{{ route('admin.index') }}"
                           @class(['lh-nav-link', 'lh-nav-link-active' => request()->routeIs('admin.*')])>
                            <span class="lh-nav-icon" aria-hidden="true">⚙️</span>
                            {{ __('interface.nav_admin') }}
                        </a>
                    @endif

                    <a href="{{ route('account.show') }}"
                       @class(['lh-nav-link', 'lh-nav-link-active' => request()->routeIs('account.*')])>
                        <span class="lh-nav-icon" aria-hidden="true">👤</span>
                        {{ __('interface.nav_account') }}
                    </a>
                    <form method="post" action="{{ route('logout') }}" class="lg:mt-2 lg:border-t lg:border-slate-200 lg:pt-2">
                        @csrf
                        <button type="submit" class="lh-nav-link lg:w-full lg:justify-start">
                            <span class="lh-nav-icon" aria-hidden="true">↩</span>
                            {{ __('interface.nav_logout') }}
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}"
                       @class(['lh-nav-link', 'lh-nav-link-active' => request()->routeIs('login')])>
                        <span class="lh-nav-icon" aria-hidden="true">🔐</span>
                        {{ __('interface.nav_login') }}
                    </a>
                    <a href="{{ route('register') }}"
                       @class(['lh-nav-link', 'lh-nav-link-active' => request()->routeIs('register')])>
                        <span class="lh-nav-icon" aria-hidden="true">✨</span>
                        {{ __('interface.nav_register') }}
                    </a>
                @endauth
            </nav>
        </aside>

        <main class="min-w-0 py-6 lg:py-8">
            @if (session('status'))
                <div class="lh-alert lh-alert-success mb-6">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="lh-alert lh-alert-danger mb-6">
                    <ul class="list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    @stack('scripts')
</body>
</html>

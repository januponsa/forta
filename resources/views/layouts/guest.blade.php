<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'FORTA - Form & Registrasi Terpadu Pradita')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white font-sans antialiased text-slate-800 min-h-screen flex flex-col selection:bg-teal-600 selection:text-white"
      x-data="{
          mobileMenuOpen: false,
          isHomePage: {{ request()->routeIs('home') ? 'true' : 'false' }},
          activeTab: '{{ request()->routeIs('home') ? 'beranda' : '' }}',
          syncFromHash() {
              if (!this.isHomePage) {
                  this.activeTab = '';
                  return;
              }
              const h = window.location.hash;
              if (h === '#form-akademik') {
                  this.activeTab = 'form-akademik';
              } else if (h === '#kalender-akademik') {
                  this.activeTab = 'kalender-akademik';
              } else {
                  this.activeTab = 'beranda';
              }
          },
          syncFromScroll() {
              if (!this.isHomePage) return;
              const calEl = document.getElementById('kalender-akademik');
              const formEl = document.getElementById('form-akademik');
              const scrollPos = window.scrollY + 140;
              if (formEl && calEl) {
                  const sections = [
                      { id: 'kalender-akademik', top: calEl.offsetTop },
                      { id: 'form-akademik', top: formEl.offsetTop },
                  ].sort((a, b) => a.top - b.top);
                  let current = 'beranda';
                  for (const sec of sections) {
                      if (scrollPos >= sec.top) {
                          current = sec.id;
                      }
                  }
                  this.activeTab = current;
              }
          }
      }"
      x-init="
          syncFromHash();
          window.addEventListener('hashchange', () => syncFromHash());
          window.addEventListener('popstate', () => syncFromHash());
          let scrollTick = false;
          window.addEventListener('scroll', () => {
              if (!scrollTick) {
                  window.requestAnimationFrame(() => {
                      syncFromScroll();
                      scrollTick = false;
                  });
                  scrollTick = true;
              }
          }, { passive: true });
      ">
    
    <!-- Header -->
    <header class="bg-white border-b border-slate-200 sticky top-0 z-50 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-20">
                <!-- Logo -->
                <a href="{{ route('home') }}" @click="if (isHomePage) activeTab = 'beranda'" class="flex items-center gap-3 focus:outline-none focus:ring-2 focus:ring-teal-500 rounded-md">
                    <img src="{{ asset('images/logo-pradita.png') }}"
                         alt="Logo Universitas Pradita - FORTA"
                         class="h-10 w-auto object-contain"
                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                    <div style="display: none;" class="h-10 w-10 rounded-lg bg-teal-600 text-white font-extrabold text-sm items-center justify-center tracking-tight">
                        FT
                    </div>
                    <div class="hidden sm:block border-l border-slate-300 pl-3">
                        <h1 class="text-xl font-bold text-slate-900 leading-none">FORTA</h1>
                        <p class="text-[10px] uppercase font-semibold tracking-wider text-slate-500 mt-0.5">Form & Registrasi Terpadu</p>
                    </div>
                </a>

                <!-- Desktop Navigation -->
                <nav class="hidden md:flex items-center space-x-8" aria-label="Navigasi Utama">
                    <a href="{{ route('home') }}"
                       @click="if (isHomePage) { activeTab = 'beranda'; if (window.location.hash) { history.pushState(null, '', window.location.pathname); } window.scrollTo({ top: 0, behavior: 'smooth' }); $event.preventDefault(); }"
                       :aria-current="activeTab === 'beranda' ? 'page' : null"
                       :class="activeTab === 'beranda' ? 'text-teal-700 border-teal-600' : 'text-slate-600 border-transparent hover:text-teal-600 hover:border-teal-300'"
                       class="text-sm font-medium border-b-2 py-7 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-500">
                        Beranda
                    </a>
                    <a href="{{ request()->routeIs('home') ? '#form-akademik' : route('home') . '#form-akademik' }}"
                       @click="if (isHomePage) { activeTab = 'form-akademik'; }"
                       :aria-current="activeTab === 'form-akademik' ? 'page' : null"
                       :class="activeTab === 'form-akademik' ? 'text-teal-700 border-teal-600' : 'text-slate-600 border-transparent hover:text-teal-600 hover:border-teal-300'"
                       class="text-sm font-medium border-b-2 py-7 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-500">
                        Form Akademik
                    </a>
                    <a href="{{ request()->routeIs('home') ? '#kalender-akademik' : route('home') . '#kalender-akademik' }}"
                       @click="if (isHomePage) { activeTab = 'kalender-akademik'; }"
                       :aria-current="activeTab === 'kalender-akademik' ? 'page' : null"
                       :class="activeTab === 'kalender-akademik' ? 'text-teal-700 border-teal-600' : 'text-slate-600 border-transparent hover:text-teal-600 hover:border-teal-300'"
                       class="text-sm font-medium border-b-2 py-7 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-500">
                        Kalender Akademik
                    </a>
                </nav>

                <!-- Auth Buttons Desktop -->
                <div class="hidden md:flex items-center space-x-4">
                    @if(Auth::guard('student')->check())
                        <a href="{{ route('student.dashboard') }}" class="inline-flex items-center justify-center px-5 py-2 text-sm font-semibold text-white transition-colors bg-teal-600 rounded-md hover:bg-teal-700 shadow-sm">
                            Dashboard Mahasiswa
                        </a>
                    @elseif(Auth::guard('web')->check())
                        <a href="{{ in_array(Auth::guard('web')->user()->role, ['dosen', 'lecturer']) ? route('lecturer.defenses.internship.my-defenses') : route('admin.dashboard') }}" class="inline-flex items-center justify-center px-5 py-2 text-sm font-semibold text-white transition-colors bg-teal-600 rounded-md hover:bg-teal-700 shadow-sm">
                            Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="inline-flex items-center justify-center px-5 py-2 text-sm font-semibold text-white transition-colors bg-teal-600 rounded-md hover:bg-teal-700 shadow-sm">
                            Masuk
                        </a>
                    @endif
                </div>

                <!-- Mobile Menu Button -->
                <div class="flex items-center md:hidden">
                    <button @click="mobileMenuOpen = !mobileMenuOpen" type="button" class="text-slate-600 hover:text-slate-900 focus:outline-none p-2 rounded-md hover:bg-slate-100" aria-label="Toggle menu">
                        <svg x-show="!mobileMenuOpen" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                        <svg x-show="mobileMenuOpen" style="display: none;" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile Drawer -->
        <div x-show="mobileMenuOpen" style="display: none;" @click.away="mobileMenuOpen = false" class="md:hidden absolute top-20 left-0 w-full bg-white border-b border-slate-200 shadow-lg z-40">
            <div class="px-4 pt-2 pb-6 space-y-1">
                <a href="{{ route('home') }}"
                   @click="mobileMenuOpen = false; if (isHomePage) { activeTab = 'beranda'; if (window.location.hash) { history.pushState(null, '', window.location.pathname); } window.scrollTo({ top: 0, behavior: 'smooth' }); $event.preventDefault(); }"
                   :aria-current="activeTab === 'beranda' ? 'page' : null"
                   :class="activeTab === 'beranda' ? 'text-teal-700 bg-teal-50 border-l-4 border-teal-600' : 'text-slate-700 hover:bg-slate-50 hover:text-teal-600'"
                   class="block px-3 py-3 rounded-md text-base font-medium transition-colors">Beranda</a>
                <a href="{{ request()->routeIs('home') ? '#form-akademik' : route('home') . '#form-akademik' }}"
                   @click="mobileMenuOpen = false; if (isHomePage) { activeTab = 'form-akademik'; }"
                   :aria-current="activeTab === 'form-akademik' ? 'page' : null"
                   :class="activeTab === 'form-akademik' ? 'text-teal-700 bg-teal-50 border-l-4 border-teal-600' : 'text-slate-700 hover:bg-slate-50 hover:text-teal-600'"
                   class="block px-3 py-3 rounded-md text-base font-medium transition-colors">Form Akademik</a>
                <a href="{{ request()->routeIs('home') ? '#kalender-akademik' : route('home') . '#kalender-akademik' }}"
                   @click="mobileMenuOpen = false; if (isHomePage) { activeTab = 'kalender-akademik'; }"
                   :aria-current="activeTab === 'kalender-akademik' ? 'page' : null"
                   :class="activeTab === 'kalender-akademik' ? 'text-teal-700 bg-teal-50 border-l-4 border-teal-600' : 'text-slate-700 hover:bg-slate-50 hover:text-teal-600'"
                   class="block px-3 py-3 rounded-md text-base font-medium transition-colors">Kalender Akademik</a>
                
                <div class="mt-4 pt-4 border-t border-slate-200 flex flex-col gap-3">
                    <a href="{{ route('login') }}" class="w-full inline-flex items-center justify-center px-4 py-2.5 text-base font-semibold text-white bg-teal-600 rounded-md hover:bg-teal-700">Masuk</a>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-grow flex flex-col">
        @yield('content')
    </main>
    
    <!-- Footer -->
    <footer class="bg-slate-900 border-t border-slate-800 mt-auto text-slate-400">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                <div class="md:col-span-2">
                    <div class="flex items-center gap-3 mb-4">
                        <img src="{{ asset('images/logo-pradita.png') }}"
                             alt="Logo Universitas Pradita - FORTA"
                             class="h-10 w-auto object-contain brightness-0 invert"
                             onerror="this.style.display='none';">
                        <div class="border-l border-slate-600 pl-3">
                            <h2 class="text-xl font-bold text-white leading-none">FORTA</h2>
                        </div>
                    </div>
                    <p class="text-sm leading-relaxed mb-4 text-slate-400 max-w-sm">
                        Sistem Form & Registrasi Terpadu Pradita.<br>
                        Program Studi S1 Informatika,<br>Universitas Pradita.
                    </p>
                </div>
                
                <div>
                    <h3 class="text-sm font-semibold text-white tracking-wider uppercase mb-4">Tautan Cepat</h3>
                    <ul class="space-y-3 text-sm">
                        <li><a href="#form-akademik" class="hover:text-teal-400 transition-colors">Form Akademik Aktif</a></li>
                        <li><a href="#kalender-akademik" class="hover:text-teal-400 transition-colors">Kalender Akademik</a></li>
                        <li><a href="#cara-menggunakan" class="hover:text-teal-400 transition-colors">Cara Menggunakan</a></li>
                    </ul>
                </div>
                
                <div>
                    <h3 class="text-sm font-semibold text-white tracking-wider uppercase mb-4">Akses Sistem</h3>
                    <ul class="space-y-3 text-sm">
                        <li><a href="{{ route('login') }}" class="hover:text-teal-400 transition-colors">Masuk Sistem (Mahasiswa / Dosen / Admin)</a></li>
                    </ul>
                </div>
            </div>
            <div class="mt-12 pt-8 border-t border-slate-800 text-sm text-center md:text-left flex flex-col md:flex-row justify-between items-center gap-4">
                <p>&copy; {{ date('Y') }} S1 Informatika Universitas Pradita. All rights reserved.</p>
            </div>
        </div>
    </footer>
</body>
</html>

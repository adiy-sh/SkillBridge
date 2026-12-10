{{-- FEATURE: LANDING-PAGE (not counted) | OWNER: Adiyat Shaik --}}
<x-landing-layout title="SkillBridge — Hire for skills, not guesswork">
    {{-- Top Bar --}}
    <header class="w-full border-b border-landing-border/90 bg-landing-bg/80 backdrop-blur-sm">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            {{-- Logo --}}
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5 text-landing-navy font-bold text-lg tracking-tight shrink-0">
                <svg class="w-6 h-6 text-landing-navy" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M4 17V9a8 8 0 0 1 16 0v8" />
                    <path d="M2 17h20" />
                    <circle cx="8" cy="13" r="1.25" fill="currentColor" stroke="none" />
                    <circle cx="16" cy="13" r="1.25" fill="currentColor" stroke="none" />
                </svg>
                <span>SkillBridge</span>
            </a>

            {{-- Auth Links --}}
            <nav class="flex items-center gap-4 sm:gap-6 shrink-0">
                @auth
                    <a href="{{ route('dashboard') }}"
                       class="text-xs font-semibold uppercase tracking-widest text-landing-navy border border-landing-navy/30 rounded-full px-4 py-1.5 hover:bg-landing-navy hover:text-white transition">
                        Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="text-xs font-semibold uppercase tracking-widest text-landing-navy/80 hover:text-landing-navy transition">
                        Login
                    </a>
                    <a href="{{ route('register') }}"
                       class="text-xs font-semibold uppercase tracking-widest text-landing-navy border border-landing-navy/35 rounded-full px-4 py-1.5 hover:bg-landing-navy hover:text-white transition">
                        Register
                    </a>
                @endauth
            </nav>
        </div>
    </header>

    {{-- Single-Screen Split Hero --}}
    <main class="flex-1 flex items-center">
        <div class="max-w-6xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-10 lg:py-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 items-center gap-12 lg:gap-8">

                {{-- Left Column: Copy --}}
                <div class="lg:col-span-6 space-y-5">
                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-landing-eyebrow">
                        SKILL-BASED MATCHING
                    </p>

                    <h1 class="font-display font-extrabold text-3xl sm:text-4xl lg:text-[2.75rem] leading-[1.12] tracking-tight text-landing-navy">
                        Hire for skills,<br>not guesswork.
                    </h1>

                    <p class="text-sm sm:text-base text-landing-muted leading-relaxed max-w-lg">
                        SkillBridge connects clients with freelancers through transparent skill matching, verified portfolios and instant project alerts. Post a project or find your next job in minutes.
                    </p>
                </div>

                {{-- Right Column: Overlapping Cards + Soft Lavender Circle --}}
                <div class="lg:col-span-6 flex items-center justify-center">
                    <div class="relative w-full max-w-[440px] h-[340px] sm:h-[380px] flex items-center justify-center">

                        {{-- Big soft light-lavender circle --}}
                        <div aria-hidden="true" class="w-72 h-72 sm:w-80 sm:h-80 rounded-full bg-landing-lavender"></div>

                        {{-- Dark Navy Card (behind, right, slightly lower) --}}
                        <div class="absolute right-0 sm:right-2 bottom-4 sm:bottom-6 w-56 sm:w-64 rounded-2xl bg-landing-navy text-white p-5 shadow-2xl border border-white/10">
                            <div class="flex items-center justify-between text-[11px] uppercase tracking-wider text-slate-300 mb-3">
                                <span>New project</span>
                                <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                            </div>

                            <p class="font-semibold text-base leading-snug">E-commerce website</p>
                            <p class="mt-1.5 text-lg font-bold text-white">৳45,000</p>

                            <div class="mt-3 flex flex-wrap gap-1.5">
                                <span class="text-[11px] bg-white/10 text-slate-200 px-2.5 py-0.5 rounded-full">Remote</span>
                                <span class="text-[11px] bg-white/10 text-slate-200 px-2.5 py-0.5 rounded-full">Mid-level</span>
                            </div>

                            <div class="mt-4 pt-3 border-t border-white/10 flex items-center gap-2 text-xs text-slate-200">
                                <svg class="w-4 h-4 text-indigo-300 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9" />
                                    <path d="M13.73 21a2 2 0 0 1-3.46 0" />
                                </svg>
                                <span>3 new matches</span>
                            </div>
                        </div>

                        {{-- Light Card (front, left) --}}
                        <div class="absolute left-0 sm:left-2 top-5 sm:top-7 w-56 sm:w-64 rounded-2xl bg-white p-5 shadow-xl border border-landing-border">
                            <div class="flex items-center justify-between mb-3">
                                <span class="text-[11px] font-semibold uppercase tracking-wider text-landing-muted">Match score</span>
                                <span class="text-xs font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full">92%</span>
                            </div>

                            <div class="flex items-center gap-3 mb-3">
                                <div class="w-10 h-10 rounded-full bg-landing-lavender text-landing-navy font-bold text-xs flex items-center justify-center shrink-0">
                                    FS
                                </div>
                                <div>
                                    <p class="text-sm font-semibold text-landing-navy">Web developer</p>
                                    <p class="text-xs text-landing-muted">Verified profile</p>
                                </div>
                            </div>

                            {{-- Progress bar --}}
                            <div class="w-full bg-slate-100 rounded-full h-1.5 mb-3.5">
                                <div class="bg-landing-navy h-1.5 rounded-full" style="width: 92%"></div>
                            </div>

                            {{-- Skill chips --}}
                            <div class="flex flex-wrap gap-1.5">
                                <span class="text-[11px] font-medium bg-landing-bg text-landing-navy px-2.5 py-0.5 rounded-full border border-landing-border">Laravel</span>
                                <span class="text-[11px] font-medium bg-landing-bg text-landing-navy px-2.5 py-0.5 rounded-full border border-landing-border">Tailwind</span>
                                <span class="text-[11px] font-medium bg-landing-bg text-landing-navy px-2.5 py-0.5 rounded-full border border-landing-border">MySQL</span>
                            </div>
                        </div>

                        {{-- Floating White Circle 1: Shield Check (Verified) --}}
                        <div aria-hidden="true" class="hidden sm:flex absolute -top-1 right-16 w-11 h-11 rounded-full bg-white shadow-lg border border-landing-border items-center justify-center text-emerald-600">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                                <path d="m9 12 2 2 4-4" />
                            </svg>
                        </div>

                        {{-- Floating White Circle 2: Star (Rating) --}}
                        <div aria-hidden="true" class="hidden sm:flex absolute bottom-10 left-6 w-10 h-10 rounded-full bg-white shadow-lg border border-landing-border items-center justify-center text-amber-500">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M12 2l2.9 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l7.1-1.01L12 2z" />
                            </svg>
                        </div>

                        {{-- Floating White Circle 3: Taka (৳) --}}
                        <div aria-hidden="true" class="hidden sm:flex absolute top-24 -right-2 w-10 h-10 rounded-full bg-white shadow-lg border border-landing-border items-center justify-center text-landing-navy font-bold text-base">
                            ৳
                        </div>

                    </div>
                </div>

            </div>
        </div>
    </main>

    {{-- Tiny Footer --}}
    <footer class="w-full py-4 text-center text-xs text-landing-muted">
        &copy; 2026 SkillBridge
    </footer>
</x-landing-layout>

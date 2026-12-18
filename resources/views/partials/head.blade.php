<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link crossorigin="anonymous" href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,500;9..144,600&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
{{-- Demo build uses the Tailwind Play CDN so no npm step is needed. For production, move this config into Vite. --}}
<script src="https://cdn.tailwindcss.com?plugins=forms"></script>
<script>
    tailwind.config = {
        theme: {
            extend: {
                fontFamily: {
                    sans: ['Manrope', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                    display: ['Fraunces', 'Georgia', 'serif'],
                },
                colors: {
                    ink: '#0f2a3f',
                    brand: { 50: '#f1f8ff', 100: '#e2f0fd', 200: '#bfe0fb', 300: '#8ccbf8', 400: '#4fb0f1', 500: '#2496e0', 600: '#1478bf', 700: '#12609b', 800: '#145280', 900: '#16446a' },
                    accent: { 50: '#fffdf2', 100: '#fff7d6', 200: '#ffeda8', 300: '#ffe06e', 400: '#ffd23f', 500: '#f5bd0f', 600: '#d39a05', 700: '#a87208', 800: '#7d540c', 900: '#5c3e0d' },
                },
                boxShadow: { soft: '0 1px 2px rgba(15,42,63,.04), 0 8px 24px -12px rgba(15,42,63,.12)' },
            },
        },
    };
</script>
<style type="text/tailwindcss">
    @layer components {
        .input { @apply block w-full rounded-xl border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-sm placeholder:text-slate-400 focus:border-brand-400 focus:ring-4 focus:ring-brand-100; }
        .label { @apply mb-1.5 block text-[13px] font-semibold text-slate-600; }
        .btn { @apply inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-xl px-4 py-2.5 text-sm font-semibold transition focus:outline-none focus:ring-4 disabled:cursor-not-allowed disabled:opacity-50; }
        .btn-primary { @apply bg-brand-600 text-white shadow-sm hover:bg-brand-700 focus:ring-brand-200; }
        .btn-accent { @apply bg-accent-300 text-ink shadow-sm hover:bg-accent-400 focus:ring-accent-200; }
        .btn-ghost { @apply border border-slate-200 bg-white text-slate-700 hover:border-brand-200 hover:bg-brand-50 focus:ring-brand-100; }
        .btn-danger { @apply border border-rose-100 bg-rose-50 text-rose-700 hover:bg-rose-100 focus:ring-rose-100; }
        .btn-sm { @apply rounded-lg px-3 py-1.5 text-xs; }
        .card { @apply rounded-2xl border border-slate-200/80 bg-white shadow-soft; }
        .chip { @apply inline-flex items-center gap-1 whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset; }
        .th { @apply px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400; }
        .td { @apply px-4 py-3.5 text-sm text-slate-600; }
        .eyebrow { @apply text-xs font-bold uppercase tracking-[0.16em] text-brand-600; }
    }
    [x-cloak] { display: none !important; }
</style>
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>

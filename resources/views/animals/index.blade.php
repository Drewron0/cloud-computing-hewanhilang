@extends('layouts.app')

@section('content')


<!-- Flash Success Notification -->
@if (session('success'))
    <div class="mt-4 flex items-center justify-between gap-3 rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-3 text-emerald-900 shadow-sm">
        <div class="flex items-center gap-3">
            <svg class="h-5 w-5 shrink-0 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" stroke-linecap="round" stroke-linejoin="round"/>
                <polyline points="22 4 12 14.01 9 11.01" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <p class="text-xs sm:text-sm font-normal text-emerald-900">{{ session('success') }}
                <span id="receipt-status" data-url="{{ route('animals.receipt-status') }}" role="status" class="block mt-1">Email tanda terima sedang diproses.</span>
            </p>
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="text-emerald-700 hover:text-emerald-950 font-medium" aria-label="Tutup notifikasi">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M18 6 6 18M6 6l12 12" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </button>
    </div>
@endif

<!-- ==================== VIEW: JELAJAH SATWA HILANG ==================== -->
<section id="view-marketplace" class="relative">

    <!-- Sticky Hero Header (Ketimpa mulus saat discroll) -->
    <div class="sticky top-[62px] z-0 pb-6 pt-4 sm:pt-6 bg-satwa-bg">
        @include('animals.partials.hero')
    </div>

    <!-- Sliding Sheet Content (Warna latar menyatu tanpa batas aneh) -->
    <div class="relative z-10 bg-satwa-bg pt-3 space-y-4 min-h-[70vh]">

        <!-- Filter Component -->
        @include('animals.partials.filters')

        <!-- Dedicated Row for Result Count -->
        <div class="flex items-center px-1 pt-1 pb-1">
            <div class="flex items-center gap-2">
                <span class="h-2 w-2 rounded-full bg-satwa-forest"></span>
                <span id="result-count" class="text-xs font-medium text-satwa-forest">
                    Menampilkan 0 laporan satwa hilang
                </span>
            </div>
        </div>

        <!-- 2-Column Responsive Animal Cards Grid with Identical Heights -->
        <div id="cards-container" class="grid grid-cols-1 md:grid-cols-2 gap-4 items-stretch">
            @include('animals.partials.cards')

            <!-- Empty State -->
            <div id="empty-state" class="col-span-full panel hidden px-5 py-12 text-center">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-satwa-sand text-satwa-forest">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <circle cx="11" cy="11" r="7"/>
                        <path d="m16 16 4 4" stroke-linecap="round"/>
                    </svg>
                </div>
                <h3 class="mt-4 font-heading text-base font-semibold text-satwa-forest">Tidak ada satwa yang cocok</h3>
                <p class="mt-1.5 text-xs text-satwa-muted">Coba ubah kata kunci atau sesuaikan filter lokasi.</p>
                <button onclick="resetFilters()" class="secondary-btn mt-4">Reset Pencarian</button>
            </div>
        </div>

    </div>

</section>

<!-- ==================== VIEW: FORM BUAT LAPORAN ==================== -->
@include('animals.partials.report-form')

@include('supabase.partials.auth-modal')
<script type="module" src="{{ asset('js/report-feed.js') }}?v={{ filemtime(public_path('js/report-feed.js')) }}"></script>
@endsection

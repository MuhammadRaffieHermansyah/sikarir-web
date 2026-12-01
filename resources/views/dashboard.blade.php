@extends('layouts.app')

@section('title', 'Dashboard Utama - SIKARIR')

@section('content')
  <x-ui.card class="relative overflow-hidden border-primary/30 bg-gradient-to-r from-primary via-[#0d4335] to-[#0a2f26] text-primary-foreground">
    <div class="relative z-10 flex flex-col items-start gap-6 md:flex-row md:items-center md:justify-between">
      <div class="max-w-2xl space-y-3">
        <x-ui.badge class="gap-2 border-primary-foreground/20 bg-primary-foreground/10 text-primary-foreground">
          <span class="size-2 animate-pulse rounded-full bg-sikarir-lime"></span>
          SIKARIR BLK
        </x-ui.badge>
        <h1 class="text-2xl font-black tracking-tight text-white md:text-3xl">Selamat Datang di SIKARIR</h1>
        <p class="text-sm leading-relaxed text-primary-foreground/75">
          Sistem Informasi Karir & Pelatihan Vokasi Balai Latihan Kerja. Monitor operasional pelatihan hingga penerbitan sertifikasi kompetensi.
        </p>
      </div>
    </div>

    <div class="pointer-events-none absolute -bottom-16 -right-16 size-64 rounded-full bg-sikarir-lime/10 blur-3xl"></div>
  </x-ui.card>

  @if (auth()->user()->role === 'mitra' && ! auth()->user()->mitra?->is_verified && ! auth()->user()->mitra?->ditolak_at)
    <x-ui.alert tone="info" class="mt-6">
      <x-lucide-clock-3 />
      <x-ui.alert-title>Verifikasi mitra masih diproses</x-ui.alert-title>
      <x-ui.alert-description>Dokumen perusahaan Anda sedang ditinjau admin. Akses untuk mengelola lowongan akan aktif setelah akun diverifikasi.</x-ui.alert-description>
    </x-ui.alert>
  @endif

  @if (auth()->user()->role === 'admin_blk' && View::exists('components.stat-cards'))
    <x-stat-cards :stats="$stats" />
  @endif

  @if (auth()->user()->role === 'admin_blk')
    @php
      $totalTindakan = collect($perluTindakan)->sum('total');
    @endphp

    <x-ui.page-header
      as="h2"
      title="Perlu Tindakan"
      description="Hal yang menunggu admin agar alur pelatihan dan kemitraan tidak tertahan."
    />

    @if ($totalTindakan === 0)
      <x-ui.card class="flex items-center gap-3 border-dashed">
        <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-primary/10 text-primary">
          <x-lucide-circle-check class="size-4" />
        </span>
        <div>
          <div class="text-sm font-bold text-foreground">Semua beres</div>
          <p class="text-xs text-muted-foreground">Tidak ada yang menunggu tindakan admin saat ini.</p>
        </div>
      </x-ui.card>
    @else
      <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
        @foreach ($perluTindakan as $grup)
          @continue($grup['total'] === 0)
          <x-ui.card class="flex flex-col gap-3" data-tindakan="{{ $grup['kunci'] }}">
            <div class="flex items-start justify-between gap-3">
              <div class="flex items-start gap-3">
                <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-muted text-muted-foreground">
                  <x-dynamic-component :component="'lucide-'.$grup['ikon']" class="size-4" />
                </span>
                <div>
                  <div class="text-sm font-bold text-foreground">{{ $grup['judul'] }}</div>
                  <p class="mt-0.5 text-xs leading-relaxed text-muted-foreground">{{ $grup['deskripsi'] }}</p>
                </div>
              </div>
              <x-ui.badge tone="warning">{{ $grup['total'] }}</x-ui.badge>
            </div>

            <ul class="divide-y divide-border rounded-lg border border-border">
              @foreach ($grup['baris'] as $baris)
                <li class="flex items-center justify-between gap-3 px-3 py-2.5">
                  <div class="min-w-0">
                    <div class="truncate text-sm font-medium text-foreground">{{ $baris['label'] }}</div>
                    <div class="truncate text-xs text-muted-foreground">{{ $baris['keterangan'] }}</div>
                  </div>
                  <x-ui.button :href="$baris['url']" variant="outline" size="sm">{{ $baris['aksi'] }}</x-ui.button>
                </li>
              @endforeach
            </ul>

            @if ($grup['total'] > count($grup['baris']))
              <div class="text-xs text-muted-foreground">
                @if ($grup['semua_url'])
                  <a href="{{ $grup['semua_url'] }}" class="font-semibold text-primary hover:underline">Lihat semua {{ $grup['total'] }}</a>
                @else
                  Dan {{ $grup['total'] - count($grup['baris']) }} lainnya.
                @endif
              </div>
            @endif
          </x-ui.card>
        @endforeach
      </div>
    @endif
  @endif
@endsection

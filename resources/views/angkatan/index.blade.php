@extends('layouts.app')

@section('title', 'Angkatan - SiKarir BLK')

@section('content')
  <x-ui.page-header
    title="Master Angkatan"
    description="Kelola angkatan pelatihan. Setiap jadwal masuk ke satu angkatan, dan peserta di kelas jadwal itu ikut angkatannya."
  >
    <x-slot:breadcrumb>
      <x-ui.breadcrumb>
        <x-ui.breadcrumb-list>
          <x-ui.breadcrumb-item>
            <x-ui.breadcrumb-link href="{{ route('admin-blk.index') }}">Beranda</x-ui.breadcrumb-link>
          </x-ui.breadcrumb-item>
          <x-ui.breadcrumb-separator />
          <x-ui.breadcrumb-item>
            <x-ui.breadcrumb-page>Angkatan</x-ui.breadcrumb-page>
          </x-ui.breadcrumb-item>
        </x-ui.breadcrumb-list>
      </x-ui.breadcrumb>
    </x-slot:breadcrumb>

    <x-slot:actions>
      <x-ui.button href="{{ route('angkatan.create') }}" class="bg-sikarir-lime font-bold text-sikarir-ink hover:bg-[#e5ff83]">
        <x-lucide-plus-circle />
        Tambah Angkatan
      </x-ui.button>
    </x-slot:actions>
  </x-ui.page-header>

  @if (session('success'))
    <x-ui.alert tone="success">
      <x-lucide-circle-check-big />
      <x-ui.alert-description>{{ session('success') }}</x-ui.alert-description>
    </x-ui.alert>
  @endif

  @if (session('error'))
    <x-ui.alert tone="danger">
      <x-lucide-circle-alert />
      <x-ui.alert-description>{{ session('error') }}</x-ui.alert-description>
    </x-ui.alert>
  @endif

  <x-ui.card variant="sectioned" class="gap-0 overflow-hidden">
    <x-ui.card-header class="border-b pb-5">
      <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div class="space-y-1">
          <div class="flex flex-wrap items-center gap-2.5">
            <x-ui.card-title class="text-lg font-bold">Daftar Angkatan</x-ui.card-title>
            <x-ui.badge variant="secondary">{{ $angkatans->total() }} Data</x-ui.badge>
          </div>
          <x-ui.card-description>Angkatan menjadi pilihan saat membuat jadwal dan filter pada rekap absensi.</x-ui.card-description>
        </div>

        <x-search-filter :action="route('angkatan.index')" search-placeholder="Cari nama atau tahun..." />
      </div>
    </x-ui.card-header>

    <x-ui.card-content class="px-0">
      <x-ui.table>
        <x-ui.table-header>
          <x-ui.table-row class="bg-muted/50 hover:bg-muted/50">
            <x-ui.table-head class="px-4 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Angkatan</x-ui.table-head>
            <x-ui.table-head class="px-4 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Tahun</x-ui.table-head>
            <x-ui.table-head class="px-4 text-center text-xs font-semibold uppercase tracking-wide text-muted-foreground">Jadwal</x-ui.table-head>
            <x-ui.table-head class="px-4 text-center text-xs font-semibold uppercase tracking-wide text-muted-foreground">Peserta</x-ui.table-head>
            <x-ui.table-head class="px-4 text-end text-xs font-semibold uppercase tracking-wide text-muted-foreground">Aksi</x-ui.table-head>
          </x-ui.table-row>
        </x-ui.table-header>

        <x-ui.table-body>
          @forelse ($angkatans as $angkatan)
            <x-ui.table-row>
              <x-ui.table-cell class="px-4 py-3 font-bold text-foreground">{{ $angkatan->nama }}</x-ui.table-cell>
              <x-ui.table-cell class="px-4 py-3 text-muted-foreground">{{ $angkatan->tahun }}</x-ui.table-cell>
              <x-ui.table-cell class="px-4 py-3 text-center">
                <a href="{{ route('jadwal-pelatihan.index', ['id_angkatan' => $angkatan->id_angkatan]) }}">
                  <x-ui.badge variant="secondary">{{ $angkatan->jadwal_count }} Jadwal</x-ui.badge>
                </a>
              </x-ui.table-cell>
              <x-ui.table-cell class="px-4 py-3 text-center">
                <x-ui.badge tone="success">{{ $angkatan->kelas_count }} Peserta</x-ui.badge>
              </x-ui.table-cell>
              <x-ui.table-cell class="px-4 py-3">
                <div class="flex items-center justify-end gap-1">
                  <x-ui.button href="{{ route('angkatan.edit', $angkatan->id_angkatan) }}" variant="ghost" size="icon-sm" title="Edit" aria-label="Edit {{ $angkatan->nama }}">
                    <x-lucide-pencil />
                  </x-ui.button>

                  <form
                    action="{{ route('angkatan.destroy', $angkatan->id_angkatan) }}"
                    method="POST"
                    class="inline"
                    onsubmit="return confirm('Apakah Anda yakin ingin menghapus angkatan ini?')"
                  >
                    @csrf
                    @method('DELETE')
                    <x-ui.button
                      type="submit"
                      variant="ghost"
                      size="icon-sm"
                      class="text-muted-foreground hover:bg-destructive/10 hover:text-destructive"
                      title="Hapus"
                      aria-label="Hapus {{ $angkatan->nama }}"
                    >
                      <x-lucide-trash-2 />
                    </x-ui.button>
                  </form>
                </div>
              </x-ui.table-cell>
            </x-ui.table-row>
          @empty
            <x-ui.table-row class="hover:bg-transparent">
              <x-ui.table-cell colspan="5" class="p-0">
                <x-ui.empty class="border-0">
                  <x-ui.empty-header>
                    <x-ui.empty-media variant="icon">
                      <x-lucide-users />
                    </x-ui.empty-media>
                    <x-ui.empty-title class="text-base">Belum Ada Angkatan</x-ui.empty-title>
                    <x-ui.empty-description>Tambahkan angkatan sebelum membuat jadwal pelatihan.</x-ui.empty-description>
                  </x-ui.empty-header>
                  @if (request('search'))
                    <x-ui.button href="{{ route('angkatan.index') }}" variant="outline" size="sm">
                      <x-lucide-rotate-ccw />
                      Reset Pencarian
                    </x-ui.button>
                  @endif
                </x-ui.empty>
              </x-ui.table-cell>
            </x-ui.table-row>
          @endforelse
        </x-ui.table-body>
      </x-ui.table>
    </x-ui.card-content>

    @if ($angkatans->hasPages())
      <div class="border-t border-border px-6 pt-5">
        {{ $angkatans->links('components.pagination') }}
      </div>
    @endif
  </x-ui.card>
@endsection

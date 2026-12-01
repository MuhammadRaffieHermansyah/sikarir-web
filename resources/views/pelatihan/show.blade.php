@extends('layouts.app')

@section('title', 'Detail Program Pelatihan - ' . $pelatihan->nama_pelatihan)

@section('content')
  <x-ui.page-header
    title="{{ $pelatihan->nama_pelatihan }}"
    description="Spesifikasi kompetensi vokasi, silabus pembelajaran, kapasitas kuota, dan jadwal batch pelaksanaan kelas."
  >
    <x-slot:actions>
      <x-ui.badge variant="secondary" class="gap-1.5 uppercase tracking-wide">
        <span class="size-1.5 animate-pulse rounded-full bg-sikarir-lime"></span>
        Rincian Kurikulum & Kelas
      </x-ui.badge>

      <x-ui.button href="{{ route('pelatihan.index') }}" variant="outline">
        <x-lucide-arrow-left />
        Kembali
      </x-ui.button>

      @if (auth()->user()?->role === 'admin_blk')
      <x-ui.button href="{{ route('pelatihan.edit', $pelatihan->id_pelatihan) }}" class="bg-sikarir-lime font-bold text-sikarir-ink hover:bg-[#e5ff83]">
        <x-lucide-pencil />
        Edit Kurikulum
      </x-ui.button>
      @endif
    </x-slot:actions>
  </x-ui.page-header>

  @if ($pelatihan->gambar_url)
    <x-ui.card class="overflow-hidden p-0">
      <img
        src="{{ $pelatihan->gambar_url }}"
        alt="Poster {{ $pelatihan->nama_pelatihan }}"
        class="max-h-96 w-full object-cover"
      >
    </x-ui.card>
  @endif

  <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
    <x-ui.stat
      label="Total Batch Jadwal"
      :value="count($pelatihan->jadwal ?? []) . ' Batch'"
      icon="calendar"
    />

    <x-ui.stat
      label="Kapasitas / Angkatan"
      :value="$pelatihan->kuota . ' Peserta'"
      icon="users"
    />

    <x-ui.stat label="Standar Sertifikasi" value="BNSP & SKKNI" icon="award" />
  </div>

  <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
    <div class="space-y-6 lg:col-span-2">
      <x-ui.card variant="sectioned">
        <x-ui.card-header class="border-b">
          <div class="flex items-center gap-3">
            <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-accent text-accent-foreground">
              <x-lucide-file-text class="size-4" />
            </span>
            <div>
              <x-ui.card-title class="text-base font-bold">Deskripsi Silabus & Output Kejuruan</x-ui.card-title>
              <x-ui.card-description>Materi dan keahlian kerja yang dipelajari selama pelatihan vokasi.</x-ui.card-description>
            </div>
          </div>
        </x-ui.card-header>

        <x-ui.card-content>
          <div class="whitespace-pre-line rounded-xl border border-border bg-muted/40 p-5 text-sm leading-relaxed text-foreground">
            {{ $pelatihan->deskripsi_pelatihan ?: 'Belum ada silabus / deskripsi pelatihan yang ditambahkan untuk kejuruan ini.' }}
          </div>
        </x-ui.card-content>
      </x-ui.card>

      <x-ui.card variant="sectioned" class="gap-0 overflow-hidden">
        <x-ui.card-header class="border-b pb-5">
          <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
              <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-accent text-accent-foreground">
                <x-lucide-calendar-check class="size-4" />
              </span>
              <div>
                <x-ui.card-title class="text-base font-bold">Batch & Jadwal Kelas</x-ui.card-title>
                <x-ui.card-description>Jadwal yang dibuka untuk program kejuruan ini.</x-ui.card-description>
              </div>
            </div>

            @if (auth()->user()?->role === 'admin_blk')
            <x-ui.button href="{{ route('jadwal-pelatihan.create') }}" variant="outline" size="sm">
              <x-lucide-plus />
              Buka Batch Baru
            </x-ui.button>
            @endif
          </div>
        </x-ui.card-header>

        <x-ui.card-content class="px-0">
          <x-ui.table>
            <x-ui.table-header>
              <x-ui.table-row class="bg-muted/50 hover:bg-muted/50">
                <x-ui.table-head class="px-4 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Angkatan</x-ui.table-head>
                <x-ui.table-head class="px-4 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Ruangan</x-ui.table-head>
                <x-ui.table-head class="px-4 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Hari & Jam</x-ui.table-head>
                <x-ui.table-head class="px-4 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Peserta Terdaftar</x-ui.table-head>
                <x-ui.table-head class="px-4 text-end text-xs font-semibold uppercase tracking-wide text-muted-foreground">Aksi</x-ui.table-head>
              </x-ui.table-row>
            </x-ui.table-header>

            <x-ui.table-body>
              @forelse ($pelatihan->jadwal ?? [] as $jadwal)
                @php
                  $ruangan = $jadwal->ruanganWorkshop;
                  $namaRuangan = is_object($ruangan)
                      ? ($ruangan->nama_ruangan ?? $ruangan->nama ?? '-')
                      : ($ruangan ?: '-');
                @endphp
                <x-ui.table-row>
                  <x-ui.table-cell class="px-4 py-3 font-semibold text-foreground">{{ $jadwal->angkatan->nama ?? '-' }}</x-ui.table-cell>
                  <x-ui.table-cell class="px-4 py-3 font-medium text-muted-foreground">{{ $namaRuangan }}</x-ui.table-cell>
                  <x-ui.table-cell class="px-4 py-3 font-medium text-muted-foreground">
                    {{ $jadwal->hari ?? '-' }} <span class="text-muted-foreground/70">({{ $jadwal->jam ?? '-' }})</span>
                  </x-ui.table-cell>
                  <x-ui.table-cell class="px-4 py-3">
                    <x-ui.badge tone="success" class="gap-1.5">
                      <x-lucide-users class="size-3.5" />
                      {{ count($jadwal->kelas ?? []) }} Siswa
                    </x-ui.badge>
                  </x-ui.table-cell>
                  <x-ui.table-cell class="px-4 py-3">
                    <div class="flex justify-end">
                      <x-ui.button href="{{ route('jadwal-pelatihan.show', $jadwal->id_jadwal) }}" variant="link" size="sm">
                        Rincian
                        <x-lucide-chevron-right />
                      </x-ui.button>
                    </div>
                  </x-ui.table-cell>
                </x-ui.table-row>
              @empty
                <x-ui.table-row class="hover:bg-transparent">
                  <x-ui.table-cell colspan="5" class="p-0">
                    <x-ui.empty class="border-0">
                      <x-ui.empty-header>
                        <x-ui.empty-media variant="icon">
                          <x-lucide-calendar />
                        </x-ui.empty-media>
                        <x-ui.empty-title class="text-base">Belum Ada Batch Jadwal</x-ui.empty-title>
                        <x-ui.empty-description>
                          Belum ada batch jadwal kelas yang dibuat untuk program ini.
                        </x-ui.empty-description>
                      </x-ui.empty-header>
                    </x-ui.empty>
                  </x-ui.table-cell>
                </x-ui.table-row>
              @endforelse
            </x-ui.table-body>
          </x-ui.table>
        </x-ui.card-content>
      </x-ui.card>

      @isset($rekapPeserta)
      <x-ui.card variant="sectioned" class="gap-0 overflow-hidden" id="rekap-absensi">
        <x-ui.card-header class="border-b pb-5">
          <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex items-center gap-3">
              <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-accent text-accent-foreground">
                <x-lucide-clipboard-list class="size-4" />
              </span>
              <div>
                <x-ui.card-title class="text-base font-bold">Rekap Absensi Program</x-ui.card-title>
                <x-ui.card-description>
                  {{ $rekapPeserta->count() }} peserta &middot; tingkat hadir {{ $persenHadir }}% &middot; syarat lulus 80%.
                </x-ui.card-description>
              </div>
            </div>

            @php
              $parameterRekap = array_filter(['id_pelatihan' => $pelatihan->id_pelatihan, 'id_angkatan' => request('id_angkatan')]);
            @endphp

            <div class="flex flex-wrap items-center gap-2">
              <form method="GET" action="{{ route('pelatihan.show', $pelatihan->id_pelatihan) }}#rekap-absensi" class="flex items-center gap-2">
                <x-ui.select name="id_angkatan" native class="w-full sm:w-48" aria-label="Filter angkatan" onchange="this.form.submit()">
                  <option value="">Semua Angkatan</option>
                  @foreach ($angkatanProgram as $angkatan)
                    <option value="{{ $angkatan->id_angkatan }}" @selected((string) request('id_angkatan') === (string) $angkatan->id_angkatan)>{{ $angkatan->nama }}</option>
                  @endforeach
                </x-ui.select>
                <noscript><x-ui.button type="submit" size="sm">Terapkan</x-ui.button></noscript>
              </form>

              <x-ui.button href="{{ route('absen.export', $parameterRekap) }}" variant="outline" size="sm">
                <x-lucide-download />
                Excel
              </x-ui.button>
              <x-ui.button href="{{ route('absen.cetak', $parameterRekap) }}" target="_blank" variant="outline" size="sm">
                <x-lucide-printer />
                Cetak
              </x-ui.button>
            </div>
          </div>
        </x-ui.card-header>

        <x-ui.card-content class="px-0">
          <x-ui.table>
            <x-ui.table-header>
              <x-ui.table-row class="bg-muted/50 hover:bg-muted/50">
                <x-ui.table-head class="px-4 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Peserta</x-ui.table-head>
                <x-ui.table-head class="px-4 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Angkatan</x-ui.table-head>
                <x-ui.table-head class="px-2 text-center text-xs font-semibold uppercase tracking-wide text-muted-foreground">Hadir</x-ui.table-head>
                <x-ui.table-head class="px-2 text-center text-xs font-semibold uppercase tracking-wide text-muted-foreground">Izin</x-ui.table-head>
                <x-ui.table-head class="px-2 text-center text-xs font-semibold uppercase tracking-wide text-muted-foreground">Sakit</x-ui.table-head>
                <x-ui.table-head class="px-2 text-center text-xs font-semibold uppercase tracking-wide text-muted-foreground">Alpha</x-ui.table-head>
                <x-ui.table-head class="px-2 text-center text-xs font-semibold uppercase tracking-wide text-muted-foreground">Sesi</x-ui.table-head>
                <x-ui.table-head class="px-4 text-center text-xs font-semibold uppercase tracking-wide text-muted-foreground">% Hadir</x-ui.table-head>
              </x-ui.table-row>
            </x-ui.table-header>

            <x-ui.table-body>
              @forelse ($rekapPeserta as $rp)
                <x-ui.table-row>
                  <x-ui.table-cell class="px-4 py-3">
                    <span class="block text-xs font-bold text-foreground">{{ $rp->peserta->nama ?? '-' }}</span>
                    <span class="text-xs text-muted-foreground">{{ $rp->peserta->nomor_peserta ?? '-' }}</span>
                  </x-ui.table-cell>
                  <x-ui.table-cell class="px-4 py-3 text-xs text-muted-foreground">{{ $rp->jadwal->angkatan->nama ?? '-' }}</x-ui.table-cell>
                  <x-ui.table-cell class="px-2 py-3 text-center font-bold text-primary">{{ $rp->hadir }}</x-ui.table-cell>
                  <x-ui.table-cell class="px-2 py-3 text-center text-amber-600">{{ $rp->izin }}</x-ui.table-cell>
                  <x-ui.table-cell class="px-2 py-3 text-center text-sky-600">{{ $rp->sakit }}</x-ui.table-cell>
                  <x-ui.table-cell class="px-2 py-3 text-center text-destructive">{{ $rp->alpha }}</x-ui.table-cell>
                  <x-ui.table-cell class="px-2 py-3 text-center font-semibold">{{ $rp->total }}</x-ui.table-cell>
                  <x-ui.table-cell class="px-4 py-3 text-center">
                    <x-ui.badge :tone="$rp->persentase >= 80 ? 'success' : 'warning'">{{ $rp->persentase }}%</x-ui.badge>
                  </x-ui.table-cell>
                </x-ui.table-row>
              @empty
                <x-ui.table-row class="hover:bg-transparent">
                  <x-ui.table-cell colspan="8" class="p-0">
                    <x-ui.empty class="border-0">
                      <x-ui.empty-header>
                        <x-ui.empty-media variant="icon">
                          <x-lucide-inbox />
                        </x-ui.empty-media>
                        <x-ui.empty-title class="text-base">Belum Ada Data Absensi</x-ui.empty-title>
                        <x-ui.empty-description>Belum ada presensi peserta yang tercatat untuk filter ini.</x-ui.empty-description>
                      </x-ui.empty-header>
                    </x-ui.empty>
                  </x-ui.table-cell>
                </x-ui.table-row>
              @endforelse
            </x-ui.table-body>
          </x-ui.table>
        </x-ui.card-content>
      </x-ui.card>
      @endisset
    </div>

    <div class="space-y-6">
      <x-ui.card variant="sectioned">
        <x-ui.card-header class="border-b">
          <x-ui.card-title class="flex items-center gap-2 text-sm font-bold uppercase tracking-wide text-muted-foreground">
            <x-lucide-info class="size-4 text-primary" />
            Metadata Pelatihan
          </x-ui.card-title>
        </x-ui.card-header>

        <x-ui.card-content class="space-y-3 text-xs">
          <div class="flex items-center justify-between gap-3">
            <span class="text-muted-foreground">Durasi Pelatihan:</span>
            <span class="font-bold text-foreground">{{ $pelatihan->durasi_label ?? '-' }}</span>
          </div>
          <div class="flex items-center justify-between gap-3">
            <span class="text-muted-foreground">Target Kuota Siswa:</span>
            <x-ui.badge tone="success">{{ $pelatihan->kuota }} Siswa / Batch</x-ui.badge>
          </div>
          <div class="flex items-center justify-between gap-3">
            <span class="text-muted-foreground">Terdaftar Pada:</span>
            <span class="font-bold text-foreground">
              {{ $pelatihan->created_at ? $pelatihan->created_at->translatedFormat('d M Y') : '-' }}
            </span>
          </div>
          <div class="flex items-center justify-between gap-3">
            <span class="text-muted-foreground">Terakhir Diperbarui:</span>
            <span class="font-bold text-foreground">
              {{ $pelatihan->updated_at ? $pelatihan->updated_at->translatedFormat('d M Y') : '-' }}
            </span>
          </div>
        </x-ui.card-content>
      </x-ui.card>

      @if (auth()->user()?->role === 'admin_blk')
      <x-ui.card variant="sectioned">
        <x-ui.card-header class="border-b">
          <x-ui.card-title class="flex items-center gap-2 text-sm font-bold uppercase tracking-wide text-muted-foreground">
            <x-lucide-sliders-horizontal class="size-4 text-primary" />
            Aksi Administratif
          </x-ui.card-title>
        </x-ui.card-header>

        <x-ui.card-content class="space-y-2.5">
          <x-ui.button href="{{ route('pelatihan.edit', $pelatihan->id_pelatihan) }}" class="w-full bg-sikarir-lime font-bold text-sikarir-ink hover:bg-[#e5ff83]">
            <x-lucide-pencil />
            Edit Kurikulum
          </x-ui.button>

          <x-ui.button href="{{ route('jadwal-pelatihan.create') }}" variant="outline" class="w-full">
            <x-lucide-calendar-plus />
            Buat Jadwal Baru
          </x-ui.button>

          <form
            action="{{ route('pelatihan.destroy', $pelatihan->id_pelatihan) }}"
            method="POST"
            onsubmit="return confirm('Apakah Anda yakin ingin menghapus program kejuruan ini?')"
          >
            @csrf
            @method('DELETE')

            <x-ui.button type="submit" variant="destructive" class="w-full">
              <x-lucide-trash-2 />
              Hapus Program
            </x-ui.button>
          </form>
        </x-ui.card-content>
      </x-ui.card>
      @endif
    </div>
  </div>
@endsection

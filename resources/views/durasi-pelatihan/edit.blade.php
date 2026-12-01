@extends('layouts.app')

@section('title', 'Edit Durasi Pelatihan - SiKarir BLK')

@section('content')
  <x-ui.page-header
    title="Perbarui Durasi Pelatihan"
    description="Ubah kombinasi jumlah hari dan jam pelaksanaan program pelatihan."
  >
    <x-slot:breadcrumb>
      <x-ui.breadcrumb>
        <x-ui.breadcrumb-list>
          <x-ui.breadcrumb-item>
            <x-ui.breadcrumb-link href="{{ route('admin-blk.index') }}">Beranda</x-ui.breadcrumb-link>
          </x-ui.breadcrumb-item>
          <x-ui.breadcrumb-separator />
          <x-ui.breadcrumb-item>
            <x-ui.breadcrumb-link href="{{ route('durasi-pelatihan.index') }}">Durasi Pelatihan</x-ui.breadcrumb-link>
          </x-ui.breadcrumb-item>
          <x-ui.breadcrumb-separator />
          <x-ui.breadcrumb-item>
            <x-ui.breadcrumb-page>Edit Durasi</x-ui.breadcrumb-page>
          </x-ui.breadcrumb-item>
        </x-ui.breadcrumb-list>
      </x-ui.breadcrumb>
    </x-slot:breadcrumb>

    <x-slot:actions>
      <x-ui.button href="{{ route('durasi-pelatihan.show', $durasi->id_durasi) }}" variant="outline">
        <x-lucide-eye />
        Lihat Detail
      </x-ui.button>

      <x-ui.button href="{{ route('durasi-pelatihan.index') }}" variant="outline">
        <x-lucide-arrow-left />
        Kembali
      </x-ui.button>
    </x-slot:actions>
  </x-ui.page-header>

  @if ($errors->any())
    <x-ui.alert tone="danger">
      <x-lucide-circle-alert />
      <x-ui.alert-title>Mohon perbaiki beberapa kesalahan berikut:</x-ui.alert-title>
      <x-ui.alert-description>
        <ul class="list-inside list-disc space-y-1">
          @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      </x-ui.alert-description>
    </x-ui.alert>
  @endif

  <form action="{{ route('durasi-pelatihan.update', $durasi->id_durasi) }}" method="POST" class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
    @csrf
    @method('PUT')

    <div class="space-y-6 lg:col-span-2">
      <x-ui.card variant="sectioned">
        <x-ui.card-header class="border-b">
          <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
              <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-accent text-accent-foreground">
                <x-lucide-timer class="size-4" />
              </span>
              <x-ui.card-title class="text-base font-bold">Informasi Durasi</x-ui.card-title>
            </div>

            <x-ui.badge variant="secondary" class="font-mono">
              ID: #DUR-{{ str_pad((string) $durasi->id_durasi, 3, '0', STR_PAD_LEFT) }}
            </x-ui.badge>
          </div>
        </x-ui.card-header>

        <x-ui.card-content>
          <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <x-ui.field data-invalid="{{ $errors->has('hari') ? 'true' : 'false' }}">
              <x-ui.field-label for="hari">Jumlah Hari <span class="text-destructive">*</span></x-ui.field-label>
              <div class="relative">
                <x-ui.input
                  id="hari"
                  name="hari"
                  type="number"
                  :value="old('hari', $durasi->hari)"
                  min="1"
                  max="265"
                  class="pr-16"
                  required
                />
                <span class="pointer-events-none absolute inset-y-0 end-0 flex items-center pe-3 text-xs font-semibold text-muted-foreground">
                  Hari
                </span>
              </div>
              <x-ui.field-error :messages="$errors->get('hari')" />
            </x-ui.field>

            <x-ui.field data-invalid="{{ $errors->has('jam') ? 'true' : 'false' }}">
              <x-ui.field-label for="jam">Jumlah Jam <span class="text-destructive">*</span></x-ui.field-label>
              <div class="relative">
                <x-ui.input
                  id="jam"
                  name="jam"
                  type="number"
                  :value="old('jam', $durasi->jam)"
                  min="1"
                  max="2120"
                  class="pr-16"
                  required
                />
                <span class="pointer-events-none absolute inset-y-0 end-0 flex items-center pe-3 text-xs font-semibold text-muted-foreground">
                  Jam
                </span>
              </div>
                           <x-ui.field-description>Total jam pelajaran (JP) kurikulum. Otomatis 8 jam per hari.</x-ui.field-description>
              <p id="jam-info" class="hidden text-xs font-medium text-primary"></p>
              <x-ui.field-error :messages="$errors->get('jam')" />
            </x-ui.field>
          </div>
        </x-ui.card-content>
      </x-ui.card>
    </div>

    <div class="space-y-6">
      <x-ui.card variant="sectioned">
        <x-ui.card-header class="border-b">
          <x-ui.card-title class="flex items-center gap-2 text-sm font-bold uppercase tracking-wide text-muted-foreground">
            <x-lucide-save class="size-4 text-primary" />
            Aksi Pembaruan
          </x-ui.card-title>
        </x-ui.card-header>

        <x-ui.card-content class="space-y-4">
          <div class="space-y-2 rounded-xl border border-border bg-muted/40 p-3.5 text-xs text-muted-foreground">
            <div class="flex items-center justify-between gap-3">
              <span>Dibuat pada:</span>
              <span class="font-bold text-foreground">
                {{ $durasi->created_at ? $durasi->created_at->translatedFormat('d M Y') : '-' }}
              </span>
            </div>
            <div class="flex items-center justify-between gap-3">
              <span>Terakhir diubah:</span>
              <span class="font-bold text-foreground">
                {{ $durasi->updated_at ? $durasi->updated_at->translatedFormat('d M Y') : '-' }}
              </span>
            </div>
          </div>

          <x-ui.button type="submit" size="lg" class="w-full bg-sikarir-lime font-bold text-sikarir-ink hover:bg-[#e5ff83]">
            <x-lucide-check />
            Simpan Perubahan
          </x-ui.button>

          <x-ui.button href="{{ route('durasi-pelatihan.index') }}" variant="outline" size="lg" class="w-full">
            Batal
          </x-ui.button>
        </x-ui.card-content>
      </x-ui.card>
    </div>
  </form>

  </form>

     <script>
    document.addEventListener('DOMContentLoaded', function () {
      const JAM_PER_HARI = 8;
      const MAX_HARI = 265;
      const hari = document.getElementById('hari');
      const jam = document.getElementById('jam');
      const info = document.getElementById('jam-info');

      // Auto-fill aktif hanya jika data awal memang mengikuti aturan 8 jam/hari
      let jamManual = parseInt(jam.value, 10) !== parseInt(hari.value, 10) * JAM_PER_HARI;

      function tampilInfo(h) {
        if (h > 0) {
          info.textContent = 'Jam terisi otomatis: ' + h + ' hari × ' + JAM_PER_HARI + ' jam = ' + (h * JAM_PER_HARI) + ' jam. Kamu masih bisa mengubahnya manual.';
          info.classList.remove('hidden');
        } else {
          info.classList.add('hidden');
        }
      }

      // Blok karakter non-angka yang masih diizinkan input type=number
      hari.addEventListener('keydown', function (e) {
        if (['e', 'E', '+', '-', '.', ','].includes(e.key)) e.preventDefault();
      });

      hari.addEventListener('input', function () {
        // Hanya angka, maksimal 3 digit, dan tertahan di 265
        hari.value = hari.value.replace(/\D/g, '').slice(0, 3);
        if (parseInt(hari.value, 10) > MAX_HARI) hari.value = String(MAX_HARI);

        if (jamManual) return;
        const h = parseInt(hari.value, 10);
        jam.value = h > 0 ? h * JAM_PER_HARI : '';
        tampilInfo(h);
      });

      jam.addEventListener('input', function () {
        const h = parseInt(hari.value, 10) || 0;
        jamManual = parseInt(jam.value, 10) !== h * JAM_PER_HARI;
        if (jamManual) info.classList.add('hidden');
        else tampilInfo(h);
      });
    });
  </script>
@endsection

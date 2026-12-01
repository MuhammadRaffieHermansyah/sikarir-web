@php
  $angkatan = $angkatan ?? null;
@endphp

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

<form
  action="{{ $angkatan ? route('angkatan.update', $angkatan->id_angkatan) : route('angkatan.store') }}"
  method="POST"
  class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3"
>
  @csrf
  @if ($angkatan)
    @method('PUT')
  @endif

  <div class="lg:col-span-2">
    <x-ui.card variant="sectioned">
      <x-ui.card-header class="border-b">
        <div class="flex items-center gap-3">
          <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-accent text-accent-foreground">
            <x-lucide-users class="size-4" />
          </span>
          <x-ui.card-title class="text-base font-bold">Informasi Angkatan</x-ui.card-title>
        </div>
      </x-ui.card-header>

      <x-ui.card-content class="grid grid-cols-1 gap-5 sm:grid-cols-3">
        <x-ui.field class="sm:col-span-2" data-invalid="{{ $errors->has('nama') ? 'true' : 'false' }}">
          <x-ui.field-label for="nama">Nama Angkatan <span class="text-destructive">*</span></x-ui.field-label>
          <x-ui.input id="nama" name="nama" type="text" :value="old('nama', $angkatan?->nama)" maxlength="50" placeholder="Contoh: Angkatan I 2026" />
          <x-ui.field-description>Maksimal 50 karakter, tidak boleh sama dengan angkatan lain.</x-ui.field-description>
          <x-ui.field-error :messages="$errors->get('nama')" />
        </x-ui.field>

        <x-ui.field data-invalid="{{ $errors->has('tahun') ? 'true' : 'false' }}">
          <x-ui.field-label for="tahun">Tahun <span class="text-destructive">*</span></x-ui.field-label>
          <x-ui.input id="tahun" name="tahun" type="number" min="2000" max="2100" :value="old('tahun', $angkatan?->tahun ?? now()->year)" />
          <x-ui.field-error :messages="$errors->get('tahun')" />
        </x-ui.field>
      </x-ui.card-content>
    </x-ui.card>
  </div>

  <x-ui.card variant="sectioned">
    <x-ui.card-header class="border-b">
      <x-ui.card-title class="flex items-center gap-2 text-sm font-bold uppercase tracking-wide text-muted-foreground">
        <x-lucide-info class="size-4 text-primary" />
        Keterangan
      </x-ui.card-title>
    </x-ui.card-header>

    <x-ui.card-content class="space-y-4">
      <p class="text-xs leading-relaxed text-muted-foreground">
        @if ($angkatan)
          Angkatan ini dipakai {{ $angkatan->jadwal_count }} jadwal dengan {{ $angkatan->kelas_count }} peserta.
        @else
          Angkatan menjadi pilihan wajib pada form <strong class="text-foreground">Jadwal &amp; Kelas</strong>.
        @endif
      </p>

      <div class="space-y-2">
        <x-ui.button type="submit" class="w-full bg-sikarir-lime font-bold text-sikarir-ink hover:bg-[#e5ff83]">
          <x-lucide-save />
          {{ $angkatan ? 'Simpan Perubahan' : 'Simpan Angkatan' }}
        </x-ui.button>
        <x-ui.button href="{{ route('angkatan.index') }}" variant="secondary" class="w-full">Batal</x-ui.button>
      </div>
    </x-ui.card-content>
  </x-ui.card>
</form>

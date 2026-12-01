{{-- Tiga pilihan bidang keahlian instruktur: bidang 1 wajib, bidang 2 dan 3 opsional. --}}
@php
  $terpilih = old('bidang_keahlian', $terpilih ?? []);
  $adaError = $errors->has('bidang_keahlian') || $errors->has('bidang_keahlian.*');
@endphp

<div class="sm:col-span-2" data-invalid="{{ $adaError ? 'true' : 'false' }}">
  <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
    @foreach (range(0, \App\Models\Instruktur::MAKS_BIDANG - 1) as $indeks)
      <x-ui.field data-invalid="{{ $errors->has('bidang_keahlian.'.$indeks) ? 'true' : 'false' }}">
        <x-ui.field-label for="bidang_keahlian_{{ $indeks }}">
          Bidang Keahlian {{ $indeks + 1 }}
          @if ($indeks === 0)
            <span class="text-destructive">*</span>
          @endif
        </x-ui.field-label>
        <x-ui.select
          name="bidang_keahlian[{{ $indeks }}]"
          id="bidang_keahlian_{{ $indeks }}"
          native
          class="w-full"
          :required="$indeks === 0"
        >
          <option value="">{{ $indeks === 0 ? '-- Pilih Bidang Keahlian --' : '-- Tidak ada --' }}</option>
          @foreach ($bidangKeahlians as $bidang)
            <option value="{{ $bidang->id }}" @selected((string) ($terpilih[$indeks] ?? '') === (string) $bidang->id)>{{ $bidang->nama }}</option>
          @endforeach
        </x-ui.select>
        <x-ui.field-description>{{ $indeks === 0 ? 'Keahlian utama' : 'Opsional' }}</x-ui.field-description>
        <x-ui.field-error :messages="$errors->get('bidang_keahlian.'.$indeks)" />
      </x-ui.field>
    @endforeach
  </div>

  <x-ui.field-error class="mt-2" :messages="$errors->get('bidang_keahlian')" />
  <p class="mt-2 text-sm text-muted-foreground">
    Bidang yang sama tidak boleh dipilih dua kali. Belum ada di daftar?
    <a href="{{ route('bidang-keahlian.create', ['from' => 'instruktur']) }}" class="font-semibold text-primary hover:underline">Tambah bidang keahlian baru</a>
  </p>
</div>

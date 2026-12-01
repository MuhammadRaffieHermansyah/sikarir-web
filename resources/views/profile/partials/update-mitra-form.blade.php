@php
  $isLocked = ! $isMitraVerified;
  $textFields = [
      ['bidang_usaha', 'Bidang Usaha', 'text', 'Contoh: Teknologi Informasi'],
      ['jabatan_pic', 'Jabatan PIC', 'text', 'Contoh: Manager HRD'],
      ['no_telp', 'Nomor Telepon', 'tel', '08xxxxxxxxxx'],
      ['no_izin', 'Nomor Izin Usaha / NIB', 'text', 'Contoh: 1234567890123'],
      ['provinsi', 'Provinsi', 'text', 'Contoh: Jawa Timur'],
      ['kota', 'Kota / Kabupaten', 'text', 'Contoh: Jember'],
  ];
@endphp

<section id="data-perusahaan">
  <x-ui.card variant="sectioned">
    <x-ui.card-header class="border-b">
      <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
          <x-ui.card-title class="flex items-center gap-2 text-base font-bold">
            Data Perusahaan
            @if ($isLocked)
              <x-lucide-lock class="size-4 text-muted-foreground" />
            @endif
          </x-ui.card-title>
          <x-ui.card-description>
            {{ $isLocked
                ? 'Data lengkap perusahaan dapat diisi setelah akun Anda diverifikasi admin BLK.'
                : 'Lengkapi data perusahaan agar informasi lowongan Anda lebih dipercaya pencari kerja.' }}
          </x-ui.card-description>
        </div>
        @if (! $isLocked)
          @if ($kolomKosong === [])
            <x-ui.badge tone="success" class="gap-1.5"><x-lucide-circle-check-big class="size-3.5" /> Data lengkap</x-ui.badge>
          @else
            <x-ui.badge tone="warning" class="gap-1.5"><x-lucide-circle-alert class="size-3.5" /> {{ count($kolomKosong) }} data belum diisi</x-ui.badge>
          @endif
        @endif
      </div>
    </x-ui.card-header>

    <x-ui.card-content>
      @if ($isLocked)
        <x-ui.alert tone="warning" class="mb-6">
          <x-lucide-shield-alert />
          <x-ui.alert-title>Akun sedang menunggu verifikasi</x-ui.alert-title>
          <x-ui.alert-description>
            Sementara ini Anda hanya dapat mengubah nama dan email. Kolom di bawah akan terbuka otomatis setelah admin BLK memverifikasi dokumen perusahaan Anda.
          </x-ui.alert-description>
        </x-ui.alert>
      @endif

      <form
        method="post"
        action="{{ route('profile.mitra.update') }}"
        enctype="multipart/form-data"
        class="space-y-5"
        @if ($isLocked) onsubmit="return false" aria-disabled="true" @endif
      >
        @csrf
        @method('patch')

        <fieldset @disabled($isLocked) class="space-y-5 disabled:opacity-60">
          <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
            <x-ui.field class="md:col-span-2" data-invalid="{{ $errors->has('nama_perusahaan') ? 'true' : 'false' }}">
              <x-ui.field-label for="nama_perusahaan">Nama Perusahaan</x-ui.field-label>
              <x-ui.input id="nama_perusahaan" name="nama_perusahaan" type="text" :value="old('nama_perusahaan', $mitra->nama_perusahaan)" required>
                <x-slot:leading><x-lucide-building-2 /></x-slot:leading>
              </x-ui.input>
              <x-ui.field-error :messages="$errors->get('nama_perusahaan')" />
            </x-ui.field>

            <x-ui.field data-invalid="{{ $errors->has('jenis_mitra') ? 'true' : 'false' }}">
              <x-ui.field-label for="jenis_mitra">
                Jenis Kemitraan
                @if (! $isLocked && isset($kolomKosong['jenis_mitra']))<span class="text-xs font-normal text-warning">· belum diisi</span>@endif
              </x-ui.field-label>
              <x-ui.select name="jenis_mitra" id="jenis_mitra" native class="w-full">
                <option value="">-- Pilih jenis kemitraan --</option>
                @foreach ($jenisMitraOptions as $option)
                  <option value="{{ $option }}" @selected(old('jenis_mitra', $mitra->jenis_mitra) === $option)>{{ $option }}</option>
                @endforeach
              </x-ui.select>
              <x-ui.field-error :messages="$errors->get('jenis_mitra')" />
            </x-ui.field>

            @foreach ($textFields as [$kolom, $label, $type, $placeholder])
              <x-ui.field data-invalid="{{ $errors->has($kolom) ? 'true' : 'false' }}">
                <x-ui.field-label :for="$kolom">
                  {{ $label }}
                  @if (! $isLocked && isset($kolomKosong[$kolom]))<span class="text-xs font-normal text-warning">· belum diisi</span>@endif
                </x-ui.field-label>
                <x-ui.input :id="$kolom" :name="$kolom" :type="$type" :value="old($kolom, $mitra->{$kolom})" :placeholder="$placeholder" />
                @if ($kolom === 'no_telp')
                  <p class="text-[11px] text-muted-foreground">Masukkan 10–13 digit angka (contoh: 081234567890).</p>
                @endif
                <x-ui.field-error :messages="$errors->get($kolom)" />
              </x-ui.field>
            @endforeach

            <x-ui.field class="md:col-span-2" data-invalid="{{ $errors->has('alamat') ? 'true' : 'false' }}">
              <x-ui.field-label for="alamat">
                Alamat Lengkap
                @if (! $isLocked && isset($kolomKosong['alamat']))<span class="text-xs font-normal text-warning">· belum diisi</span>@endif
              </x-ui.field-label>
              <x-ui.textarea id="alamat" name="alamat" rows="3" placeholder="Nama jalan, nomor, kecamatan">{{ old('alamat', $mitra->alamat) }}</x-ui.textarea>
              <x-ui.field-error :messages="$errors->get('alamat')" />
            </x-ui.field>

            <x-ui.field class="md:col-span-2" data-invalid="{{ $errors->has('logo_perusahaan') ? 'true' : 'false' }}">
              <x-ui.field-label for="logo_perusahaan">
                Logo Perusahaan
                @if (! $isLocked && isset($kolomKosong['logo_perusahaan']))<span class="text-xs font-normal text-warning">· belum diisi</span>@endif
              </x-ui.field-label>
              <div class="flex items-center gap-4">
                <div class="grid size-14 shrink-0 place-items-center overflow-hidden rounded-lg border border-border bg-muted/40">
                  <img
                    id="logo-preview"
                    src="{{ $mitra->logo_perusahaan ? Storage::url($mitra->logo_perusahaan) : '' }}"
                    alt="Logo {{ $mitra->nama_perusahaan }}"
                    class="{{ $mitra->logo_perusahaan ? '' : 'hidden' }} size-full object-contain"
                  >
                  <x-lucide-image id="logo-placeholder" class="{{ $mitra->logo_perusahaan ? 'hidden' : '' }} size-5 text-muted-foreground" />
                </div>
                <div class="min-w-0 flex-1 space-y-1">
                  <div class="flex flex-wrap items-center gap-2">
                    <x-ui.input id="logo_perusahaan" name="logo_perusahaan" type="file" accept="image/jpeg,image/png,image/webp" class="flex-1" />
                    <input type="hidden" name="hapus_logo" id="hapus_logo" value="0">
                    @unless ($isLocked)
                      <button
                        type="button"
                        id="remove-logo"
                        class="{{ $mitra->logo_perusahaan ? '' : 'hidden' }} shrink-0 rounded-lg bg-destructive/10 px-3 py-2 text-xs font-semibold text-destructive transition hover:bg-destructive/15"
                      >
                        Hapus logo
                      </button>
                    @endunless
                  </div>
                  <p class="text-xs text-muted-foreground">PNG, JPG, atau WEBP · maks. 2MB{{ $mitra->logo_perusahaan ? ' · kosongkan jika tidak diganti' : '' }}</p>
                </div>
              </div>
              <x-ui.field-error :messages="$errors->get('logo_perusahaan')" />
            </x-ui.field>
          </div>
        </fieldset>

        @unless ($isLocked)
          <div class="flex flex-wrap items-center gap-3 border-t border-border pt-5">
            <x-ui.button type="submit">
              <x-lucide-save />
              Simpan Data Perusahaan
            </x-ui.button>

            @if (session('status') === 'mitra-profile-updated')
              <p
                x-data="{ show: true }"
                x-show="show"
                x-transition
                x-init="setTimeout(() => show = false, 2500)"
                class="inline-flex items-center gap-1.5 text-xs font-semibold text-success"
              >
                <x-lucide-circle-check-big class="size-3.5" />
                Data perusahaan tersimpan.
              </p>
            @endif
          </div>
        @endunless
      </form>
    </x-ui.card-content>
  </x-ui.card>
</section>

@unless ($isLocked)
  @push('scripts')
    <script>
      (() => {
        const logoInput = document.getElementById('logo_perusahaan');
        const logoPreview = document.getElementById('logo-preview');
        const logoPlaceholder = document.getElementById('logo-placeholder');
        const logoRemove = document.getElementById('remove-logo');
        const logoHapus = document.getElementById('hapus_logo');
        if (!logoInput || !logoPreview || !logoPlaceholder || !logoHapus) return;

        let objectUrl;
        logoInput.addEventListener('change', () => {
          const file = logoInput.files[0];
          if (!file) return;
          if (file.size > 2 * 1024 * 1024) {
            alert('Ukuran file logo maksimal 2MB.');
            logoInput.value = '';
            return;
          }
          if (objectUrl) URL.revokeObjectURL(objectUrl);
          objectUrl = URL.createObjectURL(file);
          logoPreview.src = objectUrl;
          logoPreview.classList.remove('hidden');
          logoPlaceholder.classList.add('hidden');
          logoRemove?.classList.remove('hidden');
          logoHapus.value = '0';
        });

        logoRemove?.addEventListener('click', () => {
          if (objectUrl) URL.revokeObjectURL(objectUrl);
          logoInput.value = '';
          logoPreview.src = '';
          logoPreview.classList.add('hidden');
          logoPlaceholder.classList.remove('hidden');
          logoRemove.classList.add('hidden');
          logoHapus.value = '1';
        });
      })();
    </script>
  @endpush
@endunless

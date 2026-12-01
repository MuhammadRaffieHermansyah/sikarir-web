@props(['mitra'])

@switch($mitra->statusVerifikasi())
  @case(\App\Models\Mitra::STATUS_TERVERIFIKASI)
    <x-ui.badge tone="success" {{ $attributes->class('gap-1') }}>
      <x-lucide-badge-check class="size-3" />
      Terverifikasi
    </x-ui.badge>
    @break
  @case(\App\Models\Mitra::STATUS_DITOLAK)
    <x-ui.badge tone="danger" {{ $attributes->class('gap-1') }}>
      <x-lucide-circle-x class="size-3" />
      Ditolak
    </x-ui.badge>
    @break
  @default
    <x-ui.badge tone="warning" {{ $attributes->class('gap-1') }}>
      <x-lucide-clock-3 class="size-3" />
      Pending
    </x-ui.badge>
@endswitch

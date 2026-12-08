{{-- Jeden załącznik sekcji. Dane: $attachment (SectionAttachment), $attachmentUrl (Closure), $editable (bool). --}}
<li class="flex items-center gap-3 rounded-lg border border-ink-150 bg-white px-3 py-2" data-attachment="{{ $attachment->uuid }}">
  <span class="flex size-9 shrink-0 items-center justify-center rounded-md bg-ink-100 text-xs font-semibold uppercase text-ink-600" aria-hidden="true">{{ \Illuminate\Support\Str::limit($attachment->extension, 4, '') }}</span>
  <div class="min-w-0 flex-1">
    <a href="{{ $attachmentUrl($attachment) }}" class="block truncate text-sm font-medium text-ink-950 hover:underline" download>{{ $attachment->original_name }}</a>
    <p class="truncate text-xs text-ink-500">
      {{ $attachment->readableSize() }} · {{ $attachment->uploaderLabel() }} · {{ $attachment->created_at?->format('d.m.Y H:i') }}@if ($attachment->note) · {{ $attachment->note }}@endif
    </p>
  </div>
  <a href="{{ $attachmentUrl($attachment) }}" download class="inline-flex size-8 shrink-0 items-center justify-center rounded-md text-ink-500 transition hover:bg-ink-100 hover:text-ink-950 focus:ring-focus" title="Pobierz" aria-label="Pobierz: {{ $attachment->original_name }}">
    @include('fillmein.partials.icon', ['name' => 'download', 'class' => 'size-4'])
  </a>
  @if ($editable)
    <button type="button" x-on:click="remove('{{ $attachment->uuid }}', @js($attachment->original_name))" class="inline-flex size-8 shrink-0 items-center justify-center rounded-md text-ink-500 transition hover:bg-danger-50 hover:text-danger-700 focus:ring-focus" title="Usuń plik" aria-label="Usuń plik: {{ $attachment->original_name }}">
      @include('fillmein.partials.icon', ['name' => 'trash', 'class' => 'size-4'])
    </button>
  @endif
</li>

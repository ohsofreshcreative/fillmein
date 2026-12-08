{{--
  Załączniki sekcji (dowolne pliki: zdjęcia, PDF, dokumenty). Dane: $section, $files (kolekcja SectionAttachment),
  $attachmentUrl (Closure), $editable (bool). Pliki zapisują się od razu po wybraniu, każdy osobnym żądaniem.
--}}
@php($inputId = 'zalaczniki-' . $section->id)
<div
  class="flex flex-col gap-2"
  data-section-attachments
  x-data="clientAttachments({ section: {{ $section->id }}, count: {{ $files->count() }} })"
>
  <div class="flex flex-wrap items-center justify-between gap-2">
    <p class="text-sm font-medium text-ink-800">Pliki do tej sekcji <span class="font-normal text-ink-500" x-show="count > 0" x-text="'(' + count + ')'"></span></p>
  </div>

  <ul class="flex flex-col gap-2" role="list" x-ref="list" x-show="count > 0" @if ($files->isEmpty()) x-cloak @endif>
    @foreach ($files as $attachment)
      @include('fillmein.client.partials.section-attachment', ['attachment' => $attachment, 'editable' => $editable])
    @endforeach
  </ul>

  @if ($editable)
    <label
      for="{{ $inputId }}"
      x-on:dragover.prevent="dragging = true"
      x-on:dragleave.prevent="dragging = false"
      x-on:drop.prevent="dragging = false; send($event.dataTransfer.files)"
      x-bind:class="dragging ? 'border-fresh-500 bg-fresh-50' : 'border-ink-200 bg-white hover:border-ink-300'"
      class="flex cursor-pointer flex-col items-center gap-1 rounded-xl border border-dashed px-4 py-4 text-center transition"
    >
      <span class="text-sm font-medium text-ink-800">
        <span aria-hidden="true" class="mr-1 inline-flex size-6 items-center justify-center rounded-full border border-ink-300 text-base leading-none">+</span>
        Dodaj pliki — przeciągnij tutaj albo kliknij
      </span>
      <span class="text-xs text-ink-500">Zdjęcia, PDF, dokumenty, ZIP i inne · do {{ (int) floor(config('fillmein.attachments.max_size_kb') / 1024) }} MB na plik</span>
      <input id="{{ $inputId }}" type="file" multiple class="sr-only" x-on:change="send($event.target.files); $event.target.value = ''">
    </label>

    <ul class="flex flex-col gap-1" x-show="queue.length > 0" x-cloak aria-live="polite">
      <template x-for="item in queue" :key="item.id">
        <li class="flex items-center justify-between gap-3 text-xs">
          <span class="min-w-0 truncate text-ink-700" x-text="item.name"></span>
          <span class="shrink-0" x-bind:class="item.error ? 'text-danger-700' : 'text-ink-500'" x-text="item.error || (item.progress + '%')"></span>
        </li>
      </template>
    </ul>
  @endif

  <p class="text-sm" aria-live="polite" x-show="message" x-cloak x-bind:class="error ? 'text-danger-700' : 'text-success-800'" x-text="message"></p>
</div>

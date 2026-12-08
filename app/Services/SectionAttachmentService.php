<?php

namespace App\Services;

use App\Models\Project;
use App\Models\Section;
use App\Models\SectionAttachment;
use App\Support\Actor;
use finfo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;

/**
 * Załączniki sekcji: przyjęcie, usunięcie (miękkie) i pobranie z prywatnego dysku `fmi`.
 *
 * Plik jest zawsze serwowany do pobrania jako `application/octet-stream` z `nosniff`, więc nawet SVG czy dokument
 * z aktywną treścią nie wykona się w kontekście aplikacji. Rozszerzenie pochodzi z zamkniętej listy, a nazwa na dysku
 * to UUID — oryginalna nazwa służy tylko do opisu i nagłówka pobrania.
 */
class SectionAttachmentService
{
	private const DISK = 'fmi';

	public function __construct(private AssetService $assets, private ActivityLogger $activity)
	{
	}

	/**
	 * Sekcja dostępna do załączników: w zakresie projektu, nieusunięta, na nieusuniętej podstronie, dla klienta widoczna.
	 */
	public function section(Project $project, int $sectionId, bool $includeHidden = false): Section
	{
		$section = Section::query()->where('project_id', $project->id)->find($sectionId);

		abort_unless($section !== null, 404);
		abort_unless(! $section->isArchived() && ($includeHidden || ! $section->is_hidden) && ! $section->page->isArchived(), 403);

		return $section;
	}

	public function find(Project $project, string $uuid): SectionAttachment
	{
		return SectionAttachment::query()->where('project_id', $project->id)->where('uuid', $uuid)->firstOrFail();
	}

	/**
	 * @return Collection<int, Collection<int, SectionAttachment>> klucz: ID sekcji
	 */
	public function forSections(iterable $sectionIds): Collection
	{
		$ids = collect($sectionIds)->values();

		return $ids->isEmpty()
			? collect()
			: SectionAttachment::query()->whereIn('section_id', $ids)->orderBy('id')->get()->groupBy('section_id');
	}

	public function store(Section $section, ?UploadedFile $file, ?string $note, Actor $actor): SectionAttachment
	{
		[$extension, $mime] = $this->inspect($file);

		$limit = (int) config('fillmein.attachments.max_per_section', 30);

		if (SectionAttachment::query()->where('section_id', $section->id)->count() >= $limit) {
			throw $this->rejected("Do jednej sekcji można dodać najwyżej {$limit} plików.");
		}

		$this->assets->protectStorage();

		$uuid = (string) Str::uuid();
		$directory = sprintf('projects/%s/attachments/%s', $section->project->uuid, $uuid);
		$path = Storage::disk(self::DISK)->putFileAs($directory, $file, 'file.' . $extension);

		$attachment = DB::transaction(function () use ($section, $file, $note, $actor, $uuid, $path, $extension, $mime) {
			$attachment = new SectionAttachment([
				'project_id' => $section->project_id,
				'section_id' => $section->id,
				'disk' => self::DISK,
				'path' => $path,
				'original_name' => $this->safeName($file->getClientOriginalName(), $extension),
				'mime_type' => $mime,
				'extension' => $extension,
				'size' => $file->getSize(),
				'checksum' => hash_file('sha256', $file->getRealPath()),
				'note' => filled($note) ? Str::limit(trim(strip_tags($note)), 500, '') : null,
				'uploaded_by_type' => $actor->type->value,
				'uploaded_by_user_id' => $actor->userId,
				'uploaded_by_access_id' => $actor->clientAccessId,
			]);

			$attachment->uuid = $uuid;
			$attachment->save();

			return $attachment;
		});

		$this->activity->log('content.attachment_added', $actor, $section->project, $section, [
			'page_name' => $section->page->name,
			'file_name' => $attachment->original_name,
		]);

		return $attachment;
	}

	public function remove(SectionAttachment $attachment, Actor $actor): void
	{
		$attachment->delete();

		$this->activity->log('content.attachment_removed', $actor, $attachment->project, $attachment->section, [
			'page_name' => $attachment->section->page->name,
			'file_name' => $attachment->original_name,
		]);
	}

	public function respond(SectionAttachment $attachment): BinaryFileResponse
	{
		$disk = Storage::disk($attachment->disk);

		abort_unless($disk->exists($attachment->path), 404);

		$response = new BinaryFileResponse($disk->path($attachment->path), 200, [
			'Content-Type' => 'application/octet-stream',
			'X-Content-Type-Options' => 'nosniff',
			'Cache-Control' => 'private, no-store',
		]);

		$fallback = preg_replace('/[^A-Za-z0-9._-]/', '-', Str::ascii($attachment->original_name)) ?: 'plik.' . $attachment->extension;
		$response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $attachment->original_name, $fallback);

		return $response;
	}

	/**
	 * Ścieżka pliku w paczce eksportu: `zalaczniki/<podstrona>/<sekcja>/<nazwa>`.
	 */
	public static function exportPath(SectionAttachment $attachment, string $pageSlug, string $sectionName): string
	{
		$section = Str::slug($sectionName) ?: 'sekcja';
		$name = preg_replace('/[^A-Za-z0-9._-]/', '-', Str::ascii($attachment->original_name)) ?: 'plik.' . $attachment->extension;

		return sprintf('zalaczniki/%s/%s/%s-%s', $pageSlug ?: 'podstrona', $section, substr($attachment->uuid, 0, 8), $name);
	}

	/**
	 * @return array{0: string, 1: ?string} rozszerzenie z listy i typ MIME rozpoznany po zawartości (tylko informacyjnie)
	 */
	private function inspect(?UploadedFile $file): array
	{
		if (! $file || ! $file->isValid()) {
			throw $this->rejected('Nie udało się przesłać pliku. Sprawdź, czy nie jest większy niż ' . $this->limitMb() . ' MB.');
		}

		if ($file->getSize() > $this->limitMb() * 1024 * 1024) {
			throw $this->rejected('Plik może mieć najwyżej ' . $this->limitMb() . ' MB.');
		}

		$extension = strtolower((string) pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION));

		if (! in_array($extension, (array) config('fillmein.attachments.extensions', []), true)) {
			throw $this->rejected('Ten typ pliku nie jest obsługiwany. Dozwolone są m.in. zdjęcia, PDF, dokumenty Office, pliki ZIP i wideo.');
		}

		$mime = (new finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath()) ?: null;

		return [$extension, $mime];
	}

	private function limitMb(): int
	{
		return (int) floor((int) config('fillmein.attachments.max_size_kb', 25 * 1024) / 1024);
	}

	private function safeName(string $name, string $extension): string
	{
		$base = Str::limit(sanitize_file_name(pathinfo($name, PATHINFO_FILENAME)), 180, '');

		return ($base !== '' ? $base : 'plik') . '.' . $extension;
	}

	private function rejected(string $message): ValidationException
	{
		return ValidationException::withMessages(['file' => $message]);
	}
}

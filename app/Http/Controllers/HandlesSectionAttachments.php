<?php

namespace App\Http\Controllers;

use App\Http\Requests\SectionAttachmentRequest;
use App\Models\Project;
use App\Models\SectionAttachment;
use App\Services\SectionAttachmentService;
use App\Support\Actor;
use Closure;
use Illuminate\Http\JsonResponse;

/**
 * Wspólne endpointy załączników sekcji dla edytora klienta i panelu. Zawsze JSON (w edytorze klienta
 * przekierowanie zawierałoby token).
 */
trait HandlesSectionAttachments
{
	abstract protected function attachmentActor(SectionAttachmentRequest $request): Actor;

	abstract protected function attachmentProject(SectionAttachmentRequest $request): Project;

	abstract protected function forStaff(): bool;

	/**
	 * Adres pobrania: w edytorze klienta sam parametr, bo pełny adres zawierałby token.
	 */
	abstract protected function attachmentLink(): Closure;

	protected function writeAttachment(SectionAttachmentRequest $request, int $section): JsonResponse
	{
		$attachments = app(SectionAttachmentService::class);
		$target = $attachments->section($this->attachmentProject($request), $section, $this->forStaff());
		$attachment = $attachments->store($target, $request->file('file'), $request->validated('note'), $this->attachmentActor($request));

		return response()->json([
			'message' => 'Dodano plik: ' . $attachment->original_name,
			'html' => view('fillmein.client.partials.section-attachment', [
				'attachment' => $attachment,
				'attachmentUrl' => $this->attachmentLink(),
				'editable' => true,
			])->render(),
		], 201);
	}

	protected function writeAttachmentRemoval(SectionAttachmentRequest $request, string $attachment): JsonResponse
	{
		$attachments = app(SectionAttachmentService::class);
		$model = $attachments->find($this->attachmentProject($request), $attachment);

		// Sekcja musi być nadal dostępna dla tej osoby (np. klient nie usuwa plików z sekcji ukrytej).
		$attachments->section($this->attachmentProject($request), $model->section_id, $this->forStaff());
		$attachments->remove($model, $this->attachmentActor($request));

		return response()->json(['message' => 'Usunięto plik: ' . $model->original_name]);
	}

	/**
	 * Lista załączników do widoku, pogrupowana po sekcji.
	 */
	protected function sectionAttachments(iterable $sectionIds): \Illuminate\Support\Collection
	{
		return app(SectionAttachmentService::class)->forSections($sectionIds);
	}

	protected function attachmentFor(Project $project, string $uuid): SectionAttachment
	{
		return app(SectionAttachmentService::class)->find($project, $uuid);
	}
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Dodanie lub usunięcie załącznika sekcji przez klienta. Autoryzację daje ważny token (middleware `fmi.client`);
 * przynależność sekcji i pliku do projektu oraz typ i rozmiar pliku sprawdza SectionAttachmentService.
 */
class SectionAttachmentRequest extends FormRequest
{
	public function authorize(): bool
	{
		return true;
	}

	public function rules(): array
	{
		return [
			'file' => ['sometimes', 'file'],
			'note' => ['nullable', 'string', 'max:500'],
		];
	}

	public function attributes(): array
	{
		return ['file' => 'plik', 'note' => 'opis'];
	}
}

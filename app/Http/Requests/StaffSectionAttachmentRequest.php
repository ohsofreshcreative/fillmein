<?php

namespace App\Http\Requests;

use Illuminate\Support\Facades\Gate;

/**
 * Załączniki sekcji w panelu. Autoryzacja: ProjectPolicy@editContent. Reguły jak u klienta.
 */
class StaffSectionAttachmentRequest extends SectionAttachmentRequest
{
	public function authorize(): bool
	{
		Gate::authorize('editContent', $this->route('project'));

		return true;
	}
}

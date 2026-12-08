<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Plik dołączony do sekcji (dowolny dozwolony typ). Przechowywany na prywatnym dysku `fmi`;
 * `path` to ścieżka wewnętrzna — nigdy nie jest publikowana jako URL.
 */
class SectionAttachment extends Model
{
	use HasUuids;
	use SoftDeletes;

	protected $table = 'fmi_section_attachments';

	protected $fillable = [
		'project_id',
		'section_id',
		'disk',
		'path',
		'original_name',
		'mime_type',
		'extension',
		'size',
		'checksum',
		'note',
		'uploaded_by_type',
		'uploaded_by_user_id',
		'uploaded_by_access_id',
	];

	protected $hidden = [
		'disk',
		'path',
	];

	protected function casts(): array
	{
		return [
			'size' => 'integer',
			'uploaded_by_user_id' => 'integer',
			'uploaded_by_access_id' => 'integer',
		];
	}

	public function uniqueIds(): array
	{
		return ['uuid'];
	}

	public function project(): BelongsTo
	{
		return $this->belongsTo(Project::class);
	}

	public function section(): BelongsTo
	{
		return $this->belongsTo(Section::class);
	}

	public function isImage(): bool
	{
		return in_array($this->extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
	}

	/**
	 * Rozmiar do wyświetlenia, np. „2,4 MB”.
	 */
	public function readableSize(): string
	{
		$size = (int) $this->size;

		return match (true) {
			$size >= 1048576 => number_format($size / 1048576, 1, ',', ' ') . ' MB',
			$size >= 1024 => number_format($size / 1024, 0, ',', ' ') . ' KB',
			default => $size . ' B',
		};
	}

	/**
	 * Nazwa autora do listy: klient (link) albo pracownik.
	 */
	public function uploaderLabel(): string
	{
		if ($this->uploaded_by_type === 'user' && $this->uploaded_by_user_id) {
			$user = get_userdata($this->uploaded_by_user_id);

			return $user ? \App\Support\Staff::fullName($user) : 'Zespół';
		}

		return 'Klient';
	}
}

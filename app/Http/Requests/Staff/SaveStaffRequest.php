<?php

declare(strict_types=1);

namespace App\Http\Requests\Staff;

use App\Domain\Schedule\ShiftHours;
use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Staff fields of Layanan → Staf; service ownership and the plan limit are checked by SaveStaff. */
class SaveStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Days that are switched off keep their hidden times in the form; they are not hours to check. */
    protected function prepareForValidation(): void
    {
        $hours = $this->input('hours');
        if (! $this->boolean('custom_hours') || ! is_array($hours)) {
            $this->merge(['hours' => []]);

            return;
        }
        $working = array_filter($hours, fn (mixed $day): bool => is_array($day) && ($day['on'] ?? false));
        $this->merge(['hours' => array_map(fn (array $day): array => is_string($day['start'] ?? null) && is_string($day['end'] ?? null)
            ? ['start' => ShiftHours::time($day['start']), 'end' => ShiftHours::closing($day['end'], $day['start'])] + $day
            : $day, $working)]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'image_asset_id' => ['nullable', 'integer', Rule::exists('assets', 'id')->where('idtenant', app(TenantContext::class)->getTenantId())],
            'is_active' => ['required', 'boolean'],
            'service_ids' => ['nullable', 'array'],
            'service_ids.*' => ['integer'],
            'custom_hours' => ['required', 'boolean'],
            'hours' => ['array:1,2,3,4,5,6,7'],
            'hours.*.start' => ['required', 'date_format:H:i'],
            'hours.*.end' => ['required', 'string', 'regex:'.ShiftHours::CLOSING_PATTERN, 'different:hours.*.start'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama staf wajib diisi.',
            'image_asset_id.exists' => 'Pilih gambar dari galeri bisnis Anda.',
            'hours.*.start.required' => 'Isi jam mulai untuk setiap hari kerja.',
            'hours.*.end.required' => 'Isi jam selesai untuk setiap hari kerja.',
            'hours.*.start.date_format' => 'Isi jam mulai dengan benar, misalnya 08.00.',
            'hours.*.end.regex' => 'Isi jam selesai dengan benar, misalnya 17.00 atau 24.00.',
            'hours.*.end.different' => 'Jam selesai tidak boleh sama dengan jam mulai.',
        ];
    }

    /** @return array{name: string, image_asset_id: ?int, is_active: bool, service_ids: list<int>, working_hours: ?array<int, array{start: string, end: string}>} */
    public function staffData(): array
    {
        $data = $this->validated();
        $hours = null;
        if ((bool) $data['custom_hours']) {
            $hours = [];
            foreach ($data['hours'] as $day => $row) {
                $hours[(int) $day] = ['start' => (string) $row['start'], 'end' => (string) $row['end']];
            }
        }

        return [
            'name' => $data['name'],
            'image_asset_id' => isset($data['image_asset_id']) ? (int) $data['image_asset_id'] : null,
            'is_active' => (bool) $data['is_active'],
            'service_ids' => array_values(array_unique(array_map('intval', $data['service_ids'] ?? []))),
            'working_hours' => $hours,
        ];
    }
}

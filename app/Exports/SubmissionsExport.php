<?php

namespace App\Exports;

use App\Models\FormField;
use App\Models\Submission;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SubmissionsExport implements FromCollection, WithHeadings, WithMapping, WithColumnFormatting, WithStyles, ShouldAutoSize
{
    protected $formId;
    protected $statusFilter;
    protected $search;

    /** @var Collection<int, Submission> */
    protected Collection $submissions;

    /**
     * Ordered semantic columns extracted from form fields & answer keys.
     * Each entry: ['key' => string, 'label' => string, 'field_ids' => int[], 'field_names' => string[]]
     *
     * @var array<int, array{key: string, label: string, field_ids: array<int, int>, field_names: array<int, string>}>
     */
    protected array $dynamicColumns = [];

    protected const KNOWN_KEY_LABELS = [
        'INTDEF_report_title' => 'Judul Laporan',
        'INTDEF_company_name' => 'Nama Perusahaan',
        'INTDEF_company_address' => 'Alamat Perusahaan',
        'INTDEF_mentor_name' => 'Nama Mentor Lapangan',
        'INTDEF_mentor_email' => 'Email Mentor Lapangan',
        'INTDEF_mentor_phone' => 'No. HP Mentor Lapangan',
        'INTDEF_supervisor_name' => 'Dosen Pembimbing',
        'INTDEF_start_date' => 'Tanggal Mulai KP',
        'INTDEF_end_date' => 'Tanggal Selesai KP',
        'report_title' => 'Judul Laporan',
        'company_name' => 'Nama Perusahaan',
        'catatan' => 'Catatan',
        'notes' => 'Catatan',
    ];

    protected const STATUS_LABELS = [
        'submitted' => 'Menunggu Review',
        'approved' => 'Disetujui',
        'revision' => 'Perlu Revisi',
        'rejected' => 'Ditolak',
    ];

    public function __construct($formId = null, $statusFilter = null, $search = null)
    {
        $this->formId = $formId ?: null;
        $this->statusFilter = $statusFilter ?: null;
        $this->search = $search ?: null;

        $this->submissions = $this->loadSubmissions();
        $this->buildDynamicColumns();
    }

    protected function loadSubmissions(): Collection
    {
        $query = Submission::with(['form.fields' => function ($q) {
            $q->orderBy('order');
        }]);

        if ($this->formId) {
            $query->where('form_id', $this->formId);
        }

        if ($this->statusFilter) {
            $query->where('status', $this->statusFilter);
        }

        if ($this->search) {
            $search = $this->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                    ->orWhere('nim', 'like', '%' . $search . '%')
                    ->orWhere('email', 'like', '%' . $search . '%');
            });
        }

        return $query->latest('submitted_at')->latest('id')->get();
    }

    protected function buildDynamicColumns(): void
    {
        $columnsBySlug = [];
        $mappedFieldIds = [];
        $mappedFieldNames = [];

        $fieldsQuery = FormField::query()->where('type', '!=', 'file')->orderBy('order');
        if ($this->formId) {
            $fieldsQuery->where('form_id', $this->formId);
        } else {
            $formIds = $this->submissions->pluck('form_id')->filter()->unique()->values();
            if ($formIds->isNotEmpty()) {
                $fieldsQuery->whereIn('form_id', $formIds);
            } else {
                $fieldsQuery->whereRaw('1 = 0');
            }
        }

        foreach ($fieldsQuery->get() as $field) {
            $label = trim((string) $field->label);
            if ($label === '') {
                $label = $this->humanizeKey((string) ($field->name ?: 'Field ' . $field->id));
            }
            $colKey = Str::slug($label, '_') ?: ('field_' . $field->id);

            if (!isset($columnsBySlug[$colKey])) {
                $columnsBySlug[$colKey] = [
                    'key' => $colKey,
                    'label' => $label,
                    'field_ids' => [],
                    'field_names' => [],
                ];
            }

            $columnsBySlug[$colKey]['field_ids'][] = (int) $field->id;
            $mappedFieldIds[(int) $field->id] = true;

            if (!empty($field->name)) {
                $columnsBySlug[$colKey]['field_names'][] = (string) $field->name;
                $mappedFieldNames[(string) $field->name] = true;
            }
        }

        // Also capture any structured answer keys not covered by FormField definitions (e.g. INTDEF_*, catatan)
        foreach ($this->submissions as $submission) {
            $answers = $this->decodeAnswers($submission->answers);
            foreach (array_keys($answers) as $rawKey) {
                $keyStr = (string) $rawKey;
                if (is_numeric($rawKey) && isset($mappedFieldIds[(int) $rawKey])) {
                    continue;
                }
                if (isset($mappedFieldNames[$keyStr])) {
                    continue;
                }
                // Skip sensitive/internal keys if any ever exist
                if (preg_match('/(password|token|secret|signature_path|session)/i', $keyStr)) {
                    continue;
                }

                $label = $this->humanizeKey($keyStr);
                $colKey = Str::slug($label, '_') ?: ('extra_' . $keyStr);

                if (!isset($columnsBySlug[$colKey])) {
                    $columnsBySlug[$colKey] = [
                        'key' => $colKey,
                        'label' => $label,
                        'field_ids' => [],
                        'field_names' => [$keyStr],
                    ];
                } elseif (!in_array($keyStr, $columnsBySlug[$colKey]['field_names'], true)) {
                    $columnsBySlug[$colKey]['field_names'][] = $keyStr;
                }
            }
        }

        $this->dynamicColumns = array_values($columnsBySlug);
    }

    protected function decodeAnswers($answers): array
    {
        if (is_array($answers)) {
            return $answers;
        }
        if (is_string($answers) && trim($answers) !== '') {
            $decoded = json_decode($answers, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }
        }
        return [];
    }

    protected function humanizeKey(string $key): string
    {
        if (isset(self::KNOWN_KEY_LABELS[$key])) {
            return self::KNOWN_KEY_LABELS[$key];
        }

        $cleaned = preg_replace('/^[A-Z0-9]+_/', '', $key);
        $cleaned = str_replace(['_', '-'], ' ', (string) $cleaned);
        return Str::title(trim($cleaned)) ?: $key;
    }

    protected function sanitizeSpreadsheetValue($value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }

        if (is_array($value)) {
            $flat = [];
            array_walk_recursive($value, function ($v) use (&$flat) {
                if ($v !== null && $v !== '') {
                    $flat[] = is_bool($v) ? ($v ? 'Ya' : 'Tidak') : (string) $v;
                }
            });
            $str = implode(', ', $flat);
        } else {
            $str = (string) $value;
        }

        $str = trim($str);
        if ($str === '') {
            return '-';
        }

        // Prevent CSV/Excel formula injection
        if (preg_match('/^[=+\-@\t\r]/', $str)) {
            return "'" . $str;
        }

        return $str;
    }

    public function collection()
    {
        return $this->submissions;
    }

    public function headings(): array
    {
        $headings = [
            'ID Pengajuan',
            'Formulir',
            'Nama Mahasiswa',
            'NIM',
            'Email',
            'Status',
            'Tanggal Pengajuan',
        ];

        foreach ($this->dynamicColumns as $col) {
            $headings[] = $col['label'];
        }

        $headings[] = 'Catatan Review Admin';

        return $headings;
    }

    public function map($submission): array
    {
        $answers = $this->decodeAnswers($submission->answers);
        $statusKey = strtolower((string) $submission->status);
        $statusLabel = self::STATUS_LABELS[$statusKey] ?? ucfirst((string) $submission->status);

        $row = [
            $submission->id,
            $this->sanitizeSpreadsheetValue($submission->form?->title ?? '-'),
            $this->sanitizeSpreadsheetValue($submission->name),
            (string) ($submission->nim ?? '-'),
            $this->sanitizeSpreadsheetValue($submission->email),
            $statusLabel,
            $submission->submitted_at ? $submission->submitted_at->format('d/m/Y H:i') : '-',
        ];

        foreach ($this->dynamicColumns as $col) {
            $value = null;

            foreach ($col['field_ids'] as $fid) {
                if (array_key_exists($fid, $answers) && $answers[$fid] !== '' && $answers[$fid] !== null) {
                    $value = $answers[$fid];
                    break;
                }
                if (array_key_exists((string) $fid, $answers) && $answers[(string) $fid] !== '' && $answers[(string) $fid] !== null) {
                    $value = $answers[(string) $fid];
                    break;
                }
            }

            if ($value === null) {
                foreach ($col['field_names'] as $fname) {
                    if (array_key_exists($fname, $answers) && $answers[$fname] !== '' && $answers[$fname] !== null) {
                        $value = $answers[$fname];
                        break;
                    }
                }
            }

            $row[] = $this->sanitizeSpreadsheetValue($value);
        }

        $row[] = $this->sanitizeSpreadsheetValue($submission->review_note);

        return $row;
    }

    public function columnFormats(): array
    {
        return [
            'D' => NumberFormat::FORMAT_TEXT, // Keep NIM as text so leading zeros are preserved
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}

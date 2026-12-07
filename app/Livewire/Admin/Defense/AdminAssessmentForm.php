<?php

namespace App\Livewire\Admin\Defense;

use Livewire\Component;
use App\Models\DefenseCase;
use App\Models\Assessment;
use App\Models\AssessmentScore;
use App\Models\RubricVersion;
use App\Models\DefenseAssignment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Livewire\WithFileUploads;
use App\Models\Lecturer;
use App\Services\DefenseCalculationService;

class AdminAssessmentForm extends Component
{
    use WithFileUploads;
    public $caseId;
    public $defenseCase;
    public $role;
    public $lecturerId;
    public $studentName;
    public $lecturerName;
    
    public $scores = [];
    public $rubricSections = [];
    public $rubricVersionId = null;
    
    public $totalScore = 0;
    public $maxTotalScore = 100;
    public $isFinal = false;

    public $hasInvalidScores = false;
    public $showValidationPopup = false;
    public $validationPopupErrors = [];
    public $firstInvalidItemId = null;

    // For examiner: Originality
    public $originality = null;
    
    // For signature upload
    public $signature;
    public $existingSignaturePath;
    
    public function mount($caseId, $role)
    {
        $this->caseId = $caseId;
        $this->role = $role;
        $this->defenseCase = DefenseCase::with(['student', 'assignments.lecturer'])->findOrFail($caseId);
        $this->studentName = $this->defenseCase->student->name ?? 'Unknown';
        
        $assignment = $this->defenseCase->assignments->where('role', $this->role)->first();
        if (!$assignment) {
            abort(404, 'Dosen penilai belum ditugaskan.');
        }
        
        $this->lecturerId = $assignment->lecturer_id;
        $this->lecturerName = $assignment->lecturer->name ?? 'Unknown';
        $this->existingSignaturePath = $assignment->lecturer->signature_path ?? null;
        
        $rubric = RubricVersion::where('role', $this->role)->where('is_active', true)->with('sections.items')->first();
        if ($rubric) {
            $this->rubricVersionId = $rubric->id;
            $this->rubricSections = $rubric->sections;
            $computedMax = 0;
            foreach ($this->rubricSections as $section) {
                foreach ($section->items as $item) {
                    $this->scores[$item->id] = '';
                    $computedMax += (float) $item->max_score;
                }
            }
            if ($computedMax > 0) {
                $this->maxTotalScore = $computedMax;
            }
        }
        
        $assessment = Assessment::where('defense_case_id', $this->caseId)
                                ->where('assessor_id', $this->lecturerId)
                                ->where('assessor_role', $this->role)
                                ->with('scores')
                                ->first();
                                
        if ($assessment) {
            foreach ($assessment->scores as $score) {
                $this->scores[$score->rubric_item_id] = $score->score;
            }
            $this->totalScore = (float) $assessment->total_score;
            $this->isFinal = $assessment->status === 'final';
            $this->originality = $assessment->notes;
        }
    }

    public function updatedScores()
    {
        $this->resetValidation();
        $result = $this->validateScoreInputs(false);
        $this->hasInvalidScores = !$result['valid'];
        if ($result['valid']) {
            $this->totalScore = $result['total'];
            $this->showValidationPopup = false;
            $this->validationPopupErrors = [];
        }
    }

    public function closeValidationPopup()
    {
        $this->showValidationPopup = false;
        if ($this->firstInvalidItemId) {
            $this->dispatch('focus-invalid-score', itemId: $this->firstInvalidItemId);
        }
    }

    private function validateScoreInputs(bool $requireAll): array
    {
        $errors = [];
        $validatedScores = [];
        $validItemIds = [];
        $grandTotal = 0.0;
        $firstInvalidItemId = null;

        foreach ($this->rubricSections as $section) {
            $sectionSubtotal = 0.0;
            foreach ($section->items as $item) {
                $itemId = $item->id;
                $validItemIds[$itemId] = true;
                $itemName = trim((string) ($item->name ?: $item->description));
                $maxScore = (float) $item->max_score;
                $raw = $this->scores[$itemId] ?? '';

                if (is_array($raw) || is_object($raw)) {
                    $msg = "Nilai {$itemName} tidak valid.";
                    $errors['scores.' . $itemId] = $msg;
                    $this->addError('scores.' . $itemId, $msg);
                    $firstInvalidItemId ??= $itemId;
                    continue;
                }

                $trimmed = trim((string) $raw);
                if ($trimmed === '') {
                    if ($requireAll) {
                        $msg = "Nilai {$itemName} wajib diisi (antara 0 dan {$maxScore}).";
                        $errors['scores.' . $itemId] = $msg;
                        $this->addError('scores.' . $itemId, $msg);
                        $firstInvalidItemId ??= $itemId;
                    }
                    continue;
                }

                if (!is_numeric($trimmed) || !preg_match('/^-?\d+(\.\d{1,2})?$/', $trimmed)) {
                    $msg = "Nilai {$itemName} harus berupa angka valid (maksimal 2 angka di belakang koma).";
                    $errors['scores.' . $itemId] = $msg;
                    $this->addError('scores.' . $itemId, $msg);
                    $firstInvalidItemId ??= $itemId;
                    continue;
                }

                $numericVal = (float) $trimmed;
                if (!is_finite($numericVal) || $numericVal < 0 || $numericVal > $maxScore) {
                    $msg = "Nilai {$itemName} harus berada antara 0 dan {$maxScore}.";
                    $errors['scores.' . $itemId] = $msg;
                    $this->addError('scores.' . $itemId, $msg);
                    $firstInvalidItemId ??= $itemId;
                    continue;
                }

                $roundedVal = round($numericVal, 2);
                $validatedScores[$itemId] = $roundedVal;
                $sectionSubtotal += $roundedVal;
                $grandTotal += $roundedVal;
            }

            if ($section->max_score !== null && round($sectionSubtotal, 2) > (float) $section->max_score) {
                $msg = "Subtotal {$section->name} ({$sectionSubtotal}) melebihi batas maksimum ({$section->max_score}).";
                $errors['section.' . $section->id] = $msg;
            }
        }

        foreach (array_keys($this->scores) as $submittedKey) {
            if (!isset($validItemIds[$submittedKey])) {
                $errors['scores.foreign'] = 'Terdapat kriteria penilaian yang tidak dikenali pada rubrik aktif.';
                break;
            }
        }

        $grandTotal = round($grandTotal, 2);
        if ($grandTotal > (float) $this->maxTotalScore) {
            $errors['total'] = "Total nilai ({$grandTotal}) melebihi batas maksimum ({$this->maxTotalScore}).";
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'validatedScores' => $validatedScores,
            'total' => $grandTotal,
            'firstInvalidItemId' => $firstInvalidItemId,
        ];
    }

    public function saveDraft()
    {
        if ($this->saveAssessment('draft')) {
            session()->flash('message', 'Draft penilaian berhasil disimpan (Mode Admin).');
        }
    }

    public function finalize()
    {
        if ($this->role === 'examiner' && empty($this->originality)) {
            $this->validationPopupErrors = ['Penilaian originalitas wajib diisi oleh penguji sebelum finalisasi.'];
            $this->showValidationPopup = true;
            session()->flash('error', 'Penilaian originalitas wajib diisi oleh penguji.');
            return;
        }
        
        if ($this->saveAssessment('final')) {
            $this->isFinal = true;
            session()->flash('message', 'Penilaian berhasil difinalisasi (Mode Admin).');
        }
    }

    public function unfinalize()
    {
        $assessment = Assessment::where('defense_case_id', $this->caseId)
                                ->where('assessor_id', $this->lecturerId)
                                ->where('assessor_role', $this->role)
                                ->first();
        if ($assessment) {
            $assessment->status = 'draft';
            $assessment->save();
            $this->isFinal = false;
            session()->flash('message', 'Status penilaian dikembalikan ke draft.');
        }
    }

    private function saveAssessment(string $status): bool
    {
        $this->resetValidation();
        $result = $this->validateScoreInputs($status === 'final');

        if (!$result['valid']) {
            $this->hasInvalidScores = true;
            $this->validationPopupErrors = array_values($result['errors']);
            $this->showValidationPopup = true;
            $this->firstInvalidItemId = $result['firstInvalidItemId'];
            session()->flash('error', 'Periksa kembali nilai yang ditandai sebelum menyimpan.');
            if ($this->firstInvalidItemId) {
                $this->dispatch('focus-invalid-score', itemId: $this->firstInvalidItemId);
            }
            return false;
        }

        if ($this->signature) {
            $this->validate([
                'signature' => 'file|mimes:png|mimetypes:image/png|max:2048',
            ], [
                'signature.mimes' => 'Format tanda tangan harus berupa file PNG (.png).',
                'signature.mimetypes' => 'File yang diunggah bukan gambar PNG yang valid.',
                'signature.max' => 'Ukuran file tanda tangan maksimal 2 MB.',
            ]);
        }

        $this->hasInvalidScores = false;
        $this->showValidationPopup = false;
        $this->validationPopupErrors = [];
        $this->totalScore = $result['total'];

        $newSignaturePath = null;
        $oldSignaturePath = null;

        DB::beginTransaction();
        try {
            $assessment = Assessment::updateOrCreate(
                [
                    'defense_case_id' => $this->caseId,
                    'assessor_role' => $this->role,
                    'assessor_id' => $this->lecturerId,
                ],
                [
                    'rubric_version_id' => $this->rubricVersionId,
                    'assessor_type' => 'lecturer',
                    'status' => $status,
                    'total_score' => $this->totalScore,
                    'notes' => $this->originality,
                    'finalized_at' => $status === 'final' ? now() : null,
                ]
            );

            // Handle signature upload if present
            if ($this->signature) {
                $lecturer = Lecturer::find($this->lecturerId);
                if ($lecturer) {
                    $oldSignaturePath = $lecturer->signature_path;
                    $newSignaturePath = $this->signature->store('document-assets/signatures', 'public');
                    $lecturer->update(['signature_path' => $newSignaturePath]);
                }
            }

            foreach ($result['validatedScores'] as $itemId => $val) {
                AssessmentScore::updateOrCreate(
                    [
                        'assessment_id' => $assessment->id,
                        'rubric_item_id' => $itemId,
                    ],
                    [
                        'score' => $val,
                    ]
                );
            }

            if ($status === 'final') {
                $service = new DefenseCalculationService();
                $service->calculateFinalDefenseScore($this->defenseCase);
            }

            DB::commit();

            if ($newSignaturePath) {
                if ($oldSignaturePath && $oldSignaturePath !== $newSignaturePath) {
                    Storage::disk('public')->delete($oldSignaturePath);
                }
                $this->existingSignaturePath = $newSignaturePath;
                $this->signature = null;
            }

            return true;
        } catch (\Throwable $e) {
            DB::rollBack();
            if ($newSignaturePath) {
                Storage::disk('public')->delete($newSignaturePath);
            }
            Log::error('Gagal menyimpan penilaian sidang (Admin Mode).', [
                'defense_case_id' => $this->caseId,
                'role' => $this->role,
                'status' => $status,
                'exception' => $e->getMessage(),
            ]);
            session()->flash('error', 'Terjadi kesalahan saat menyimpan penilaian. Silakan periksa kembali input Anda dan coba lagi.');
            return false;
        }
    }

    public function render()
    {
        return view('livewire.admin.defense.admin-assessment-form')
               ->layout('layouts.admin');
    }
}

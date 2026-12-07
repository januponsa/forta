<?php

namespace App\Livewire\Lecturer\Defense;

use Livewire\Component;
use App\Models\DefenseCase;
use App\Models\Assessment;
use App\Models\AssessmentScore;
use App\Models\RubricVersion;
use App\Models\DefenseAssignment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Services\DefenseCalculationService;
use Illuminate\Support\Facades\Auth;

class AssessmentForm extends Component
{
    public $caseId;
    public $defenseCase;
    public $role;
    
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
    
    public function mount($defenseCase)
    {
        $this->caseId = $defenseCase;
        $this->defenseCase = DefenseCase::with(['student', 'submission.files', 'latestSchedule'])->findOrFail($defenseCase);
        
        $lecturerId = Auth::user()?->lecturer?->id;
        if (!$lecturerId) {
            abort(403, 'Akun Anda tidak terhubung dengan profil dosen.');
        }

        $assignment = DefenseAssignment::where('defense_case_id', $this->caseId)
                                       ->where('lecturer_id', $lecturerId)
                                       ->firstOrFail();
                                       
        $this->role = $assignment->role;
        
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
                                ->where('assessor_id', $lecturerId)
                                ->where('assessor_role', $this->role)
                                ->with('scores')
                                ->first();
                                
        if ($assessment) {
            foreach ($assessment->scores as $score) {
                $this->scores[$score->rubric_item_id] = $score->score;
            }
            $this->totalScore = (float) $assessment->total_score;
            $this->isFinal = $assessment->status === 'final';
            $this->originality = $assessment->notes; // We store originality in notes for simplicity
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

        // Reject any foreign/manipulated rubric item keys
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
        if ($this->isFinal) {
            session()->flash('error', 'Penilaian sudah difinalisasi dan tidak dapat diubah.');
            return;
        }

        if ($this->saveAssessment('draft')) {
            session()->flash('message', 'Draft penilaian berhasil disimpan.');
        }
    }

    public function finalize()
    {
        if ($this->isFinal) {
            session()->flash('error', 'Penilaian sudah difinalisasi dan tidak dapat diubah.');
            return;
        }

        if ($this->role === 'examiner' && empty($this->originality)) {
            $this->validationPopupErrors = ['Penilaian originalitas wajib diisi oleh penguji sebelum finalisasi.'];
            $this->showValidationPopup = true;
            session()->flash('error', 'Penilaian originalitas wajib diisi oleh penguji.');
            return;
        }
        
        if ($this->saveAssessment('final')) {
            $this->isFinal = true;
            session()->flash('message', 'Penilaian berhasil difinalisasi.');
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

        $lecturerId = Auth::user()?->lecturer?->id;
        if (!$lecturerId) {
            abort(403, 'Akun Anda tidak terhubung dengan profil dosen.');
        }

        // Verify assignment ownership on server before write
        $isAssigned = DefenseAssignment::where('defense_case_id', $this->caseId)
            ->where('lecturer_id', $lecturerId)
            ->where('role', $this->role)
            ->exists();

        if (!$isAssigned) {
            abort(403, 'Anda tidak memiliki penugasan untuk menilai sidang ini.');
        }

        $this->hasInvalidScores = false;
        $this->showValidationPopup = false;
        $this->validationPopupErrors = [];
        $this->totalScore = $result['total'];

        DB::beginTransaction();
        try {
            $existing = Assessment::where('defense_case_id', $this->caseId)
                ->where('assessor_role', $this->role)
                ->where('assessor_id', $lecturerId)
                ->lockForUpdate()
                ->first();

            if ($existing && $existing->status === 'final') {
                DB::rollBack();
                $this->isFinal = true;
                session()->flash('error', 'Penilaian sudah difinalisasi dan tidak dapat diubah.');
                return false;
            }

            $assessment = Assessment::updateOrCreate(
                [
                    'defense_case_id' => $this->caseId,
                    'assessor_role' => $this->role,
                    'assessor_id' => $lecturerId,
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
            return true;
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Gagal menyimpan penilaian sidang dosen.', [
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
        return view('livewire.lecturer.defense.assessment-form')
               ->layout('layouts.admin');
    }
}

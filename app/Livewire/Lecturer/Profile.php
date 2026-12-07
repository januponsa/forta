<?php

namespace App\Livewire\Lecturer;

use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use App\Models\Lecturer;

class Profile extends Component
{
    use WithFileUploads;

    public $lecturerId = null;
    public $signature;
    public $existingSignaturePath;
    public $existingSignatureExists = false;
    public $signatureVersion = 1;
    public $signaturePreviewDataUrl = null;
    public $selectedFileName = null;
    public $selectedFileSizeKb = null;

    protected function signatureRules(): array
    {
        return [
            'signature' => 'required|file|mimes:png|mimetypes:image/png|max:2048',
        ];
    }

    protected function signatureMessages(): array
    {
        return [
            'signature.required' => 'Silakan pilih file tanda tangan terlebih dahulu.',
            'signature.file' => 'File tanda tangan tidak valid.',
            'signature.mimes' => 'Format file harus PNG (.png).',
            'signature.mimetypes' => 'Isi file bukan gambar PNG yang valid.',
            'signature.max' => 'Ukuran file tanda tangan maksimal 2 MB.',
        ];
    }

    public function mount()
    {
        $lecturer = Lecturer::where('user_id', Auth::id())->first();
        if ($lecturer) {
            $this->lecturerId = $lecturer->id;
            $this->syncExistingSignatureState($lecturer->signature_path);
        }
    }

    private function syncExistingSignatureState(?string $path): void
    {
        $this->existingSignaturePath = $path;
        if (!$path) {
            $this->existingSignatureExists = false;
            return;
        }

        $normalized = ltrim($path, '/');
        $exists = Storage::disk('public')->exists($normalized) || Storage::disk('private')->exists($normalized);
        $this->existingSignatureExists = $exists;

        if (!$exists) {
            Log::warning('File tanda tangan dosen tidak ditemukan di penyimpanan.', [
                'lecturer_id' => $this->lecturerId,
            ]);
        }
    }

    public function updatedSignature()
    {
        $this->signaturePreviewDataUrl = null;
        $this->selectedFileName = null;
        $this->selectedFileSizeKb = null;
        $this->resetValidation('signature');

        if (!$this->signature) {
            return;
        }

        try {
            $this->validate($this->signatureRules(), $this->signatureMessages());

            $realPath = $this->signature->getRealPath();
            if ($realPath && is_readable($realPath)) {
                $imageInfo = @getimagesize($realPath);
                if (!$imageInfo || ($imageInfo['mime'] ?? '') !== 'image/png') {
                    $this->addError('signature', 'File yang dipilih bukan gambar PNG yang valid atau file rusak.');
                    $this->signature = null;
                    return;
                }

                $contents = @file_get_contents($realPath);
                if ($contents !== false) {
                    $this->signaturePreviewDataUrl = 'data:image/png;base64,' . base64_encode($contents);
                    $this->selectedFileName = $this->signature->getClientOriginalName();
                    $this->selectedFileSizeKb = round($this->signature->getSize() / 1024, 1);
                }
            }
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->signature = null;
            throw $e;
        }
    }

    public function clearSignature()
    {
        $this->signature = null;
        $this->signaturePreviewDataUrl = null;
        $this->selectedFileName = null;
        $this->selectedFileSizeKb = null;
        $this->resetValidation('signature');
    }

    public function saveSignature()
    {
        $this->validate($this->signatureRules(), $this->signatureMessages());

        $lecturer = Lecturer::where('user_id', Auth::id())->first();

        if (!$lecturer) {
            session()->flash('error', 'Profil Dosen tidak ditemukan.');
            return;
        }

        $realPath = $this->signature?->getRealPath();
        $imageInfo = $realPath ? @getimagesize($realPath) : false;
        if (!$imageInfo || ($imageInfo['mime'] ?? '') !== 'image/png') {
            $this->addError('signature', 'File yang dipilih bukan gambar PNG yang valid atau file rusak.');
            return;
        }

        $oldPath = $lecturer->signature_path;
        $newPath = null;

        try {
            $newPath = $this->signature->store('document-assets/signatures', 'public');
            if (!$newPath) {
                throw new \RuntimeException('Gagal menyimpan file tanda tangan ke storage.');
            }

            DB::transaction(function () use ($lecturer, $newPath) {
                $lecturer->update([
                    'signature_path' => $newPath,
                ]);
            });

            if ($oldPath && $oldPath !== $newPath) {
                Storage::disk('public')->delete(ltrim($oldPath, '/'));
            }

            $this->lecturerId = $lecturer->id;
            $this->syncExistingSignatureState($newPath);
            $this->signatureVersion++;
            $this->clearSignature();

            session()->flash('message', 'Tanda tangan berhasil diperbarui.');
        } catch (\Throwable $e) {
            if ($newPath) {
                Storage::disk('public')->delete(ltrim($newPath, '/'));
            }
            Log::error('Gagal menyimpan tanda tangan dosen.', [
                'lecturer_id' => $lecturer->id,
                'exception' => $e->getMessage(),
            ]);
            session()->flash('error', 'Gagal menyimpan tanda tangan. Tanda tangan lama tetap dipertahankan, silakan coba lagi.');
        }
    }

    public function render()
    {
        return view('livewire.lecturer.profile')
            ->layout('layouts.admin'); // Use existing layout
    }
}

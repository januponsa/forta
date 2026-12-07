<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use App\Models\Lecturer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class LecturerManager extends Component
{
    use WithPagination;
    use WithFileUploads;

    public $search = '';
    public $isOpen = false;
    
    public $lecturerId;
    public $nip;
    public $name;
    public $email;
    public $password;
    public $is_active = true;
    
    public $position;
    
    // For signature upload
    public $signature;
    public $existingSignaturePath;
    public $existingSignatureExists = false;
    public $signaturePreviewDataUrl = null;
    public $selectedSignatureName = null;
    public $assetVersion = 1;
    
    // For structural roles / stamps
    public $stamp;
    public $existingStampPath;
    public $existingStampExists = false;
    public $stampPreviewDataUrl = null;
    public $selectedStampName = null;
    
    // Configs
    public $include_name = true;
    public $include_position = false;
    public $include_date = false;

    public function updatingSearch()
    {
        $this->resetPage();
    }

    protected function rules()
    {
        return [
            'nip' => ['nullable', 'string', 'max:255', Rule::unique('lecturers', 'nip')->ignore($this->lecturerId)],
            'name' => 'required|string|max:255',
            'email' => ['nullable', 'email', 'max:255', Rule::unique('lecturers', 'email')->ignore($this->lecturerId)],
            'password' => 'nullable|string|min:6',
            'position' => 'nullable|string|max:255',
            'is_active' => 'boolean',
            'include_name' => 'boolean',
            'include_position' => 'boolean',
            'include_date' => 'boolean',
            'signature' => 'nullable|file|mimes:png|mimetypes:image/png|max:2048',
            'stamp' => 'nullable|file|mimes:png|mimetypes:image/png|max:2048',
        ];
    }

    protected function messages()
    {
        return [
            'name.required' => 'Nama lengkap dosen wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Email tersebut sudah terdaftar pada dosen lain.',
            'nip.unique' => 'NIP tersebut sudah terdaftar pada dosen lain.',
            'password.min' => 'Password minimal 6 karakter.',
            'signature.file' => 'File tanda tangan tidak valid.',
            'signature.mimes' => 'Format tanda tangan harus berupa PNG (.png).',
            'signature.mimetypes' => 'File tanda tangan bukan gambar PNG yang valid.',
            'signature.max' => 'Ukuran file tanda tangan maksimal 2 MB.',
            'stamp.file' => 'File stempel tidak valid.',
            'stamp.mimes' => 'Format cap stempel harus berupa PNG (.png).',
            'stamp.mimetypes' => 'File cap stempel bukan gambar PNG yang valid.',
            'stamp.max' => 'Ukuran file cap stempel maksimal 2 MB.',
        ];
    }

    public function updatedSignature()
    {
        $this->signaturePreviewDataUrl = null;
        $this->selectedSignatureName = null;
        $this->resetValidation('signature');

        if (!$this->signature) {
            return;
        }

        try {
            $this->validateOnly('signature');
            $realPath = $this->signature->getRealPath();
            $imageInfo = $realPath ? @getimagesize($realPath) : false;
            if (!$imageInfo || ($imageInfo['mime'] ?? '') !== 'image/png') {
                $this->addError('signature', 'File tanda tangan bukan gambar PNG yang valid atau file rusak.');
                $this->signature = null;
                return;
            }

            $contents = @file_get_contents($realPath);
            if ($contents !== false) {
                $this->signaturePreviewDataUrl = 'data:image/png;base64,' . base64_encode($contents);
                $this->selectedSignatureName = $this->signature->getClientOriginalName();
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
        $this->selectedSignatureName = null;
        $this->resetValidation('signature');
    }

    public function updatedStamp()
    {
        $this->stampPreviewDataUrl = null;
        $this->selectedStampName = null;
        $this->resetValidation('stamp');

        if (!$this->stamp) {
            return;
        }

        try {
            $this->validateOnly('stamp');
            $realPath = $this->stamp->getRealPath();
            $imageInfo = $realPath ? @getimagesize($realPath) : false;
            if (!$imageInfo || ($imageInfo['mime'] ?? '') !== 'image/png') {
                $this->addError('stamp', 'File cap stempel bukan gambar PNG yang valid atau file rusak.');
                $this->stamp = null;
                return;
            }

            $contents = @file_get_contents($realPath);
            if ($contents !== false) {
                $this->stampPreviewDataUrl = 'data:image/png;base64,' . base64_encode($contents);
                $this->selectedStampName = $this->stamp->getClientOriginalName();
            }
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->stamp = null;
            throw $e;
        }
    }

    public function clearStamp()
    {
        $this->stamp = null;
        $this->stampPreviewDataUrl = null;
        $this->selectedStampName = null;
        $this->resetValidation('stamp');
    }

    private function assetFileExists(?string $path): bool
    {
        if (!$path) {
            return false;
        }
        $normalized = ltrim($path, '/');
        return Storage::disk('public')->exists($normalized) || Storage::disk('private')->exists($normalized);
    }

    public function render()
    {
        $lecturers = Lecturer::where(function($q) {
                $q->where('name', 'like', '%' . $this->search . '%')
                  ->orWhere('nip', 'like', '%' . $this->search . '%')
                  ->orWhere('email', 'like', '%' . $this->search . '%');
            })
            ->orderBy('name')
            ->paginate(10);

        return view('livewire.admin.lecturer-manager', [
            'lecturers' => $lecturers
        ])->layout('layouts.admin');
    }

    public function create()
    {
        $this->resetInputFields();
        $this->openModal();
    }

    public function openModal()
    {
        $this->isOpen = true;
        $this->resetValidation();
    }

    public function closeModal()
    {
        $this->isOpen = false;
    }

    private function resetInputFields()
    {
        $this->lecturerId = null;
        $this->nip = '';
        $this->name = '';
        $this->email = '';
        $this->password = '';
        $this->is_active = true;
        
        $this->position = null;
        $this->include_name = true;
        $this->include_position = false;
        $this->include_date = false;

        $this->signature = null;
        $this->existingSignaturePath = null;
        $this->existingSignatureExists = false;
        $this->signaturePreviewDataUrl = null;
        $this->selectedSignatureName = null;
        
        $this->stamp = null;
        $this->existingStampPath = null;
        $this->existingStampExists = false;
        $this->stampPreviewDataUrl = null;
        $this->selectedStampName = null;
    }

    public function store()
    {
        // Normalize empty strings to null before unique/email validation
        $this->nip = trim((string) $this->nip) !== '' ? trim((string) $this->nip) : null;
        $this->email = trim((string) $this->email) !== '' ? strtolower(trim((string) $this->email)) : null;
        $this->password = trim((string) $this->password) !== '' ? $this->password : null;
        $this->position = trim((string) $this->position) !== '' ? trim((string) $this->position) : null;

        $this->validate();

        // Additional binary PNG verification
        if ($this->signature) {
            $realPath = $this->signature->getRealPath();
            $imageInfo = $realPath ? @getimagesize($realPath) : false;
            if (!$imageInfo || ($imageInfo['mime'] ?? '') !== 'image/png') {
                $this->addError('signature', 'File tanda tangan bukan gambar PNG yang valid atau file rusak.');
                return;
            }
        }
        if ($this->stamp) {
            $realPath = $this->stamp->getRealPath();
            $imageInfo = $realPath ? @getimagesize($realPath) : false;
            if (!$imageInfo || ($imageInfo['mime'] ?? '') !== 'image/png') {
                $this->addError('stamp', 'File cap stempel bukan gambar PNG yang valid atau file rusak.');
                return;
            }
        }

        $normalizedEmail = $this->email;

        $data = [
            'nip' => $this->nip,
            'name' => trim((string) $this->name),
            'email' => $normalizedEmail,
            'position' => $this->position,
            'is_active' => (bool) $this->is_active,
            'include_name' => (bool) $this->include_name,
            'include_position' => (bool) $this->include_position,
            'include_date' => (bool) $this->include_date,
        ];

        $lecturer = $this->lecturerId ? Lecturer::findOrFail($this->lecturerId) : null;
        $oldSignaturePath = $lecturer?->signature_path;
        $oldStampPath = $lecturer?->stamp_path;
        $newSignaturePath = null;
        $newStampPath = null;

        try {
            if ($this->signature) {
                $newSignaturePath = $this->signature->store('document-assets/signatures', 'public');
                if (!$newSignaturePath) {
                    throw new \RuntimeException('Gagal menyimpan file tanda tangan.');
                }
                $data['signature_path'] = $newSignaturePath;
            }

            if ($this->stamp) {
                $newStampPath = $this->stamp->store('document-assets/stamps', 'public');
                if (!$newStampPath) {
                    throw new \RuntimeException('Gagal menyimpan file cap stempel.');
                }
                $data['stamp_path'] = $newStampPath;
            }

            DB::transaction(function () use ($lecturer, $normalizedEmail, &$data) {
                // Sync or create User account so the Lecturer can log in directly
                if ($normalizedEmail || $this->nip) {
                    $user = null;
                    if ($lecturer && $lecturer->user_id) {
                        $user = User::find($lecturer->user_id);
                    }
                    if (!$user && $normalizedEmail) {
                        $user = User::where('normalized_email', $normalizedEmail)
                            ->orWhere('email', $normalizedEmail)
                            ->first();
                    }

                    $userEmail = $normalizedEmail ?: (strtolower(trim($this->nip)) . '@' . config('auth.admin_domain', 'pradita.ac.id'));
                    $baseUsername = $this->nip ? strtolower(trim($this->nip)) : explode('@', $userEmail)[0];

                    if ($user) {
                        $user->name = $data['name'];
                        $emailTaken = User::where('id', '!=', $user->id)
                            ->where(function ($q) use ($userEmail) {
                                $q->where('email', $userEmail)->orWhere('normalized_email', $userEmail);
                            })
                            ->exists();
                        if (!$emailTaken) {
                            $user->email = $userEmail;
                            $user->normalized_email = $userEmail;
                        }
                        $user->is_active = $data['is_active'];
                        if ($this->password) {
                            $user->password = Hash::make($this->password);
                        }
                        $user->save();
                    } else {
                        $username = $baseUsername;
                        $counter = 1;
                        while (User::where('username', $username)->exists()) {
                            $username = $baseUsername . $counter++;
                        }

                        $defaultPassword = $this->password ?: ($this->nip ?: 'dosen123');
                        $user = User::create([
                            'name' => $data['name'],
                            'username' => $username,
                            'email' => $userEmail,
                            'normalized_email' => $userEmail,
                            'password' => Hash::make($defaultPassword),
                            'role' => 'dosen',
                            'is_active' => $data['is_active'],
                        ]);
                    }

                    $data['user_id'] = $user->id;
                }

                Lecturer::updateOrCreate(['id' => $this->lecturerId], $data);
            });

            // Only delete old files after DB commit succeeds
            if ($newSignaturePath && $oldSignaturePath && $oldSignaturePath !== $newSignaturePath) {
                Storage::disk('public')->delete(ltrim($oldSignaturePath, '/'));
            }
            if ($newStampPath && $oldStampPath && $oldStampPath !== $newStampPath) {
                Storage::disk('public')->delete(ltrim($oldStampPath, '/'));
            }

            $this->assetVersion++;
            session()->flash('message', $this->lecturerId ? 'Data dosen dan tanda tangan berhasil diperbarui.' : 'Dosen berhasil ditambahkan.');

            $this->closeModal();
            $this->resetInputFields();
        } catch (\Throwable $e) {
            if ($newSignaturePath) {
                Storage::disk('public')->delete(ltrim($newSignaturePath, '/'));
            }
            if ($newStampPath) {
                Storage::disk('public')->delete(ltrim($newStampPath, '/'));
            }
            Log::error('Gagal menyimpan data dosen / tanda tangan.', [
                'lecturer_id' => $this->lecturerId,
                'exception' => $e->getMessage(),
            ]);
            session()->flash('error', 'Gagal menyimpan data dosen. File lama tetap aman, silakan periksa input Anda dan coba lagi.');
        }
    }

    public function edit($id)
    {
        $lecturer = Lecturer::findOrFail($id);
        $this->lecturerId = $lecturer->id;
        $this->nip = $lecturer->nip ?? '';
        $this->name = $lecturer->name;
        $this->email = $lecturer->email ?? '';
        $this->password = '';
        $this->position = $lecturer->position;
        $this->is_active = (bool) $lecturer->is_active;
        $this->include_name = (bool) $lecturer->include_name;
        $this->include_position = (bool) $lecturer->include_position;
        $this->include_date = (bool) $lecturer->include_date;
        
        $this->existingSignaturePath = $lecturer->signature_path;
        $this->existingSignatureExists = $this->assetFileExists($lecturer->signature_path);
        $this->signature = null;
        $this->signaturePreviewDataUrl = null;
        $this->selectedSignatureName = null;
        
        $this->existingStampPath = $lecturer->stamp_path;
        $this->existingStampExists = $this->assetFileExists($lecturer->stamp_path);
        $this->stamp = null;
        $this->stampPreviewDataUrl = null;
        $this->selectedStampName = null;
        
        $this->openModal();
    }

    public function delete($id)
    {
        $lecturer = Lecturer::findOrFail($id);
        
        if ($lecturer->signature_path) {
            Storage::disk('public')->delete($lecturer->signature_path);
        }

        $lecturer->delete();
        session()->flash('message', 'Dosen berhasil dihapus.');
    }
}

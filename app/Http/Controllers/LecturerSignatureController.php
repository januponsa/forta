<?php

namespace App\Http\Controllers;

use App\Models\Lecturer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class LecturerSignatureController extends Controller
{
    public function show(Request $request, Lecturer $lecturer)
    {
        return $this->serveAsset($lecturer, 'signature');
    }

    public function showStamp(Request $request, Lecturer $lecturer)
    {
        return $this->serveAsset($lecturer, 'stamp');
    }

    private function serveAsset(Lecturer $lecturer, string $type)
    {
        $user = Auth::guard('web')->user();
        if (!$user || !$user->is_active) {
            abort(403, 'Akses ditolak.');
        }

        $isAdmin = in_array($user->role, ['superadmin', 'admin_forta'], true);
        $isOwner = $lecturer->user_id !== null && (int) $lecturer->user_id === (int) $user->id;

        if (!$isAdmin && !$isOwner) {
            abort(403, 'Anda tidak memiliki izin mengakses aset ini.');
        }

        $path = $type === 'stamp' ? $lecturer->stamp_path : $lecturer->signature_path;
        if (!is_string($path) || $path === '' || str_contains($path, '..')) {
            abort(404, 'File tidak ditemukan.');
        }

        $normalizedPath = ltrim($path, '/');
        $disk = null;

        if (Storage::disk('public')->exists($normalizedPath)) {
            $disk = 'public';
        } elseif (Storage::disk('private')->exists($normalizedPath)) {
            $disk = 'private';
        } else {
            abort(404, 'File tidak ditemukan di penyimpanan.');
        }

        $mime = Storage::disk($disk)->mimeType($normalizedPath) ?: 'image/png';

        return Storage::disk($disk)->response($normalizedPath, basename($normalizedPath), [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, no-cache, must-revalidate',
        ]);
    }
}

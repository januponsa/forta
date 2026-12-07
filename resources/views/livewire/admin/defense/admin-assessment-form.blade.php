<div>
    <div class="px-4 py-5 sm:px-6 bg-white border-b border-gray-200 flex justify-between items-center">
        <div>
            <h3 class="text-lg leading-6 font-medium text-gray-900">
                Input Nilai {{ ucfirst($role == 'supervisor' ? 'Pembimbing' : 'Penguji') }} (Admin Mode)
            </h3>
            <p class="mt-1 text-sm text-gray-500">
                Mahasiswa: {{ $studentName }} | Dosen: {{ $lecturerName }}
            </p>
        </div>
        <a href="{{ route('admin.defenses.internship.recap') }}" class="text-gray-400 hover:text-gray-500">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
        </a>
    </div>

    <div class="p-6">
        @if (session()->has('message'))
            <div class="mb-4 bg-green-50 border-l-4 border-green-400 p-4">
                <p class="text-sm text-green-700">{{ session('message') }}</p>
            </div>
        @endif
        @if (session()->has('error'))
            <div class="mb-4 bg-red-50 border-l-4 border-red-400 p-4">
                <p class="text-sm text-red-700">{{ session('error') }}</p>
            </div>
        @endif
        
        <div class="p-4 rounded-lg flex flex-col sm:flex-row sm:justify-between sm:items-center gap-2 mb-6 {{ $hasInvalidScores ? 'bg-red-50 border border-red-300' : 'bg-blue-50' }}">
            <div>
                <span class="font-semibold {{ $hasInvalidScores ? 'text-red-800' : 'text-blue-800' }}">Total Nilai {{ ucfirst($role == 'supervisor' ? 'Pembimbing' : 'Penguji') }}</span>
                @if($hasInvalidScores)
                    <p class="text-xs text-red-700 mt-0.5">Terdapat nilai yang melampaui batas atau tidak valid. Periksa kolom bertanda merah.</p>
                @endif
            </div>
            <div class="text-right">
                @if($hasInvalidScores)
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-800">Nilai Tidak Valid</span>
                    <div class="text-xs text-red-600 mt-1">Total valid terakhir: {{ number_format((float) $totalScore, 2) }} / {{ $maxTotalScore }}</div>
                @else
                    <span class="text-2xl font-bold text-blue-900">{{ rtrim(rtrim(number_format((float) $totalScore, 2, '.', ''), '0'), '.') }} <span class="text-sm font-normal text-blue-600">/ {{ $maxTotalScore }}</span></span>
                @endif
            </div>
        </div>

        <form>
            @foreach($rubricSections as $section)
            <div class="mb-8">
                <h4 class="font-bold text-gray-800 border-b pb-2 mb-4">{{ $section->name }} @if($section->max_score)(Maks {{ $section->max_score }})@endif</h4>
                
                @foreach($section->items as $item)
                @php($hasItemError = $errors->has('scores.' . $item->id))
                <div class="mb-4 flex flex-col sm:flex-row sm:justify-between sm:items-center p-4 shadow-sm rounded-lg border {{ $hasItemError ? 'bg-red-50/60 border-red-300' : 'bg-white border-gray-200' }}">
                    <div class="flex-1 sm:pr-4">
                        <label for="score-item-{{ $item->id }}" class="block text-sm font-medium {{ $hasItemError ? 'text-red-800' : 'text-gray-700' }} mb-1">{{ $item->name ?: $item->description }}</label>
                        @if($item->name && $item->description)
                            <p class="text-xs text-gray-500 mb-1">{{ $item->description }}</p>
                        @endif
                        <p class="text-xs {{ $hasItemError ? 'text-red-600 font-medium' : 'text-gray-500' }}">Rentang Skor: 0 &ndash; {{ $item->max_score }}</p>
                    </div>
                    <div class="mt-2 sm:mt-0 sm:w-1/4">
                        <input id="score-item-{{ $item->id }}"
                               type="number" step="0.01" min="0" max="{{ $item->max_score }}" 
                               wire:model.live.debounce.300ms="scores.{{ $item->id }}" 
                               @if($isFinal) disabled @endif
                               placeholder="0 - {{ $item->max_score }}"
                               class="w-full rounded-md shadow-sm sm:text-sm text-right {{ $isFinal ? 'bg-gray-100 border-gray-300' : ($hasItemError ? 'border-red-500 bg-white text-red-900 focus:border-red-500 focus:ring-red-500' : 'border-gray-300 focus:border-indigo-500 focus:ring-indigo-500') }}">
                        @error('scores.'.$item->id)
                            <span class="text-xs text-red-600 mt-1 block font-medium">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
                @endforeach
            </div>
            @endforeach

            @if($role === 'examiner')
            <div class="mb-8">
                <h4 class="font-bold text-gray-800 border-b pb-2 mb-4">Penilaian Originalitas (Wajib Penguji)</h4>
                <div class="bg-white p-4 shadow-sm rounded-lg border">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Pilih Status Originalitas</label>
                    <div class="flex items-center space-x-4">
                        <label class="inline-flex items-center">
                            <input type="radio" wire:model="originality" value="Sangat Baik (Bebas Plagiasi)" class="form-radio text-indigo-600" @if($isFinal) disabled @endif>
                            <span class="ml-2 text-sm text-gray-700">Sangat Baik (Bebas Plagiasi)</span>
                        </label>
                        <label class="inline-flex items-center">
                            <input type="radio" wire:model="originality" value="Cukup (Plagiasi Ringan)" class="form-radio text-indigo-600" @if($isFinal) disabled @endif>
                            <span class="ml-2 text-sm text-gray-700">Cukup (Plagiasi Ringan)</span>
                        </label>
                        <label class="inline-flex items-center">
                            <input type="radio" wire:model="originality" value="Buruk (Plagiasi Berat)" class="form-radio text-indigo-600" @if($isFinal) disabled @endif>
                            <span class="ml-2 text-sm text-gray-700">Buruk (Plagiasi Berat)</span>
                        </label>
                    </div>
                </div>
            </div>
            @endif

            <div class="mb-8">
                <h4 class="font-bold text-gray-800 border-b pb-2 mb-4">Tanda Tangan Dosen</h4>
                <div class="bg-white p-4 shadow-sm rounded-lg border">
                    @if($existingSignaturePath && (\Illuminate\Support\Facades\Storage::disk('public')->exists(ltrim($existingSignaturePath, '/')) || \Illuminate\Support\Facades\Storage::disk('private')->exists(ltrim($existingSignaturePath, '/'))))
                    <div class="mb-4 p-3 bg-gray-50 border border-gray-200 rounded inline-block">
                        <p class="text-xs text-gray-500 mb-2 font-medium uppercase">Tanda Tangan Saat Ini:</p>
                        <img src="{{ route('lecturers.signature.show', ['lecturer' => $lecturerId]) }}" alt="TTD" class="max-h-16 object-contain">
                    </div>
                    @elseif($existingSignaturePath)
                    <div class="mb-4 p-3 bg-amber-50 border border-amber-200 rounded inline-block text-sm text-amber-700">
                        File tanda tangan dosen tidak ditemukan di penyimpanan. Silakan unggah ulang.
                    </div>
                    @else
                    <div class="mb-4 p-3 bg-yellow-50 border border-yellow-200 rounded inline-block text-sm text-yellow-700">
                        Dosen ini belum memiliki tanda tangan di sistem.
                    </div>
                    @endif

                    @if(!$isFinal)
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Upload/Ubah Tanda Tangan (.png transparan maks 2MB)</label>
                        <input type="file" wire:model="signature" class="block w-full text-sm text-gray-500
                            file:mr-4 file:py-2 file:px-4
                            file:rounded-md file:border-0
                            file:text-sm file:font-semibold
                            file:bg-indigo-50 file:text-indigo-700
                            hover:file:bg-indigo-100
                        "/>
                        @error('signature') <span class="text-sm text-red-600 mt-1 block">{{ $message }}</span> @enderror
                        <div wire:loading wire:target="signature" class="mt-1 text-xs text-indigo-600">Mengunggah...</div>
                        <p class="text-xs text-gray-500 mt-2">Catatan: Mengunggah tanda tangan di sini akan memperbarui profil dosen secara permanen di seluruh sistem.</p>
                    </div>
                    @endif
                </div>
            </div>

            <div class="flex justify-end space-x-3 mt-6">
                @if(!$isFinal)
                <button type="button" wire:click="saveDraft" class="px-4 py-2 border border-gray-300 shadow-sm text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                    Simpan Draft
                </button>
                <button type="button" wire:click="finalize" class="px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700">
                    Submit Final
                </button>
                @else
                <button type="button" wire:click="unfinalize" class="px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-red-600 hover:bg-red-700">
                    Buka Kunci (Unfinalize)
                </button>
                @endif
            </div>
        </form>
    </div>

    @if($showValidationPopup && count($validationPopupErrors) > 0)
        <div class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:p-0">
                <div class="fixed inset-0 bg-gray-900/50 transition-opacity" wire:click="closeValidationPopup"></div>
                <div class="relative inline-block bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:max-w-lg sm:w-full border border-red-200">
                    <div class="bg-red-50 px-5 py-4 border-b border-red-200 flex items-center gap-3">
                        <div class="shrink-0 flex items-center justify-center h-10 w-10 rounded-full bg-red-100">
                            <svg class="h-6 w-6 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-base font-semibold text-red-900">Nilai Melebihi Batas atau Tidak Valid</h3>
                            <p class="text-xs text-red-700 mt-0.5">Periksa kembali nilai yang ditandai sebelum menyimpan.</p>
                        </div>
                    </div>
                    <div class="px-5 py-4 max-h-72 overflow-y-auto">
                        <ul class="list-disc pl-5 space-y-1.5 text-sm text-gray-700">
                            @foreach($validationPopupErrors as $errMsg)
                                <li>{{ $errMsg }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="bg-gray-50 px-5 py-3 flex justify-end border-t border-gray-200">
                        <button type="button" wire:click="closeValidationPopup" class="inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-red-600 text-sm font-medium text-white hover:bg-red-700">
                            Periksa & Perbaiki
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <script>
        document.addEventListener('livewire:init', () => {
            Livewire.on('focus-invalid-score', ({ itemId }) => {
                setTimeout(() => {
                    const el = document.getElementById('score-item-' + itemId);
                    if (el) {
                        el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        el.focus();
                    }
                }, 80);
            });
        });
    </script>
</div>

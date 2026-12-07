<div>
    @section('title', 'Penilaian Sidang')
    
    <div class="px-4 py-5 sm:px-6 bg-white border-b border-gray-200 flex justify-between items-center">
        <h3 class="text-lg leading-6 font-medium text-gray-900">
            Form Penilaian: {{ $role === 'supervisor' ? 'Dosen Pembimbing (F3)' : 'Dosen Penguji (F4)' }}
        </h3>
        <div>
            <a href="{{ route('lecturer.defenses.internship.my-defenses') }}" class="text-sm text-indigo-600 hover:text-indigo-900">
                &larr; Kembali
            </a>
        </div>
    </div>
    
    <div class="p-6 bg-gray-50 flex space-x-6">
        <!-- Kiri: Info & Dokumen -->
        <div class="w-1/3 space-y-6">
            <div class="bg-white shadow rounded-lg p-4">
                <h4 class="font-medium text-gray-900 mb-3 border-b pb-2">Informasi Mahasiswa</h4>
                <div class="text-sm text-gray-600 space-y-2">
                    <p><span class="font-semibold text-gray-800">Nama:</span> {{ $defenseCase->student->name }}</p>
                    <p><span class="font-semibold text-gray-800">NIM:</span> {{ $defenseCase->student->nim }}</p>
                    <p><span class="font-semibold text-gray-800">Judul:</span> {{ $defenseCase->metadata['report_title'] ?? '-' }}</p>
                    <p><span class="font-semibold text-gray-800">Perusahaan:</span> {{ $defenseCase->metadata['company_name'] ?? '-' }}</p>
                </div>
            </div>
            
            <div class="bg-white shadow rounded-lg p-4">
                <h4 class="font-medium text-gray-900 mb-3 border-b pb-2">Dokumen Mahasiswa</h4>
                <ul class="text-sm space-y-2">
                    @foreach($defenseCase->submission->files as $file)
                        <li>
                            <a href="/storage/{{ $file->path }}" target="_blank" class="text-indigo-600 hover:underline flex items-center">
                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"></path></svg>
                                {{ str_replace('_', ' ', Str::title($file->key)) }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
        
        <!-- Kanan: Form Nilai -->
        <div class="w-2/3 bg-white shadow rounded-lg p-6">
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
            
            @if($isFinal)
                <div class="mb-4 bg-blue-50 border-l-4 border-blue-400 p-4 flex items-center">
                    <svg class="h-5 w-5 text-blue-400 mr-2" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                    <p class="text-sm text-blue-700">Penilaian telah difinalisasi dan dikunci.</p>
                </div>
            @endif

            <div class="p-4 rounded-md mb-6 flex flex-col sm:flex-row sm:justify-between sm:items-center gap-2 {{ $hasInvalidScores ? 'bg-red-50 border border-red-300' : 'bg-indigo-50' }}">
                <div>
                    <span class="font-semibold {{ $hasInvalidScores ? 'text-red-800' : 'text-indigo-800' }}">Total Nilai</span>
                    @if($hasInvalidScores)
                        <p class="text-xs text-red-700 mt-0.5">Terdapat nilai yang melampaui batas atau tidak valid. Periksa kolom bertanda merah.</p>
                    @endif
                </div>
                <div class="text-right">
                    @if($hasInvalidScores)
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-800">
                            Nilai Tidak Valid
                        </span>
                        <div class="text-xs text-red-600 mt-1">Total valid terakhir: {{ number_format((float) $totalScore, 2) }} / {{ $maxTotalScore }}</div>
                    @else
                        <span class="text-2xl font-bold text-indigo-900">{{ rtrim(rtrim(number_format((float) $totalScore, 2, '.', ''), '0'), '.') }} <span class="text-sm font-normal text-indigo-600">/ {{ $maxTotalScore }}</span></span>
                    @endif
                </div>
            </div>
            
            <form>
                @foreach($rubricSections as $section)
                    <div class="mb-6">
                        <h4 class="font-bold text-gray-800 bg-gray-100 px-3 py-2 rounded">{{ $section->name }} (Maks {{ $section->max_score }})</h4>
                        <div class="mt-3 space-y-4 px-3">
                            @foreach($section->items as $item)
                                @php($hasItemError = $errors->has('scores.' . $item->id))
                                <div class="flex flex-col sm:flex-row sm:justify-between sm:items-start pb-3 border-b border-gray-50 last:border-0 gap-2 {{ $hasItemError ? 'bg-red-50/60 -mx-2 px-2 py-2 rounded-md border border-red-200' : '' }}">
                                    <div class="sm:w-3/4 sm:pr-4">
                                        <label for="score-item-{{ $item->id }}" class="block text-sm font-medium {{ $hasItemError ? 'text-red-800' : 'text-gray-700' }}">
                                            {{ $item->name ?: $item->description }}
                                        </label>
                                        @if($item->name && $item->description)
                                            <p class="text-xs text-gray-500 mt-1">{{ $item->description }}</p>
                                        @endif
                                        <p class="text-xs {{ $hasItemError ? 'text-red-600 font-medium' : 'text-gray-400' }} mt-1">Rentang nilai: 0 &ndash; {{ $item->max_score }}</p>
                                    </div>
                                    <div class="sm:w-1/4 flex flex-col sm:items-end">
                                        <input id="score-item-{{ $item->id }}"
                                               type="number"
                                               step="0.01"
                                               wire:model.live.debounce.300ms="scores.{{ $item->id }}"
                                               min="0"
                                               max="{{ $item->max_score }}"
                                               @if($isFinal) disabled @endif
                                               class="block w-24 rounded-md shadow-sm sm:text-sm text-right {{ $isFinal ? 'bg-gray-100 border-gray-300' : ($hasItemError ? 'border-red-500 bg-white text-red-900 focus:border-red-500 focus:ring-red-500' : 'border-gray-300 focus:border-indigo-500 focus:ring-indigo-500') }}"
                                               placeholder="0 - {{ $item->max_score }}">
                                        @error('scores.'.$item->id)
                                            <span class="text-red-600 text-xs mt-1 sm:text-right font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
                
                @if($role === 'examiner')
                    <div class="mb-6 border-t pt-4">
                        <h4 class="font-bold text-gray-800 mb-2">Originalitas (Wajib)</h4>
                        <select wire:model.live="originality" @if($isFinal) disabled @endif class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm @if($isFinal) bg-gray-100 @endif">
                            <option value="">-- Pilih Indikasi --</option>
                            <option value="Tidak Ada Indikasi Pelanggaran">Tidak Ada Indikasi Pelanggaran</option>
                            <option value="Perlu Pemeriksaan">Perlu Pemeriksaan</option>
                            <option value="Terbukti Plagiarisme">Terbukti Plagiarisme</option>
                        </select>
                        @if($originality === 'Terbukti Plagiarisme')
                            <p class="text-xs text-red-600 mt-2 font-semibold">PERINGATAN: Memilih "Terbukti Plagiarisme" akan mengakibatkan mahasiswa otomatis berstatus TIDAK LULUS berapapun nilai angkanya.</p>
                        @endif
                    </div>
                @endif
                
                @if(!$isFinal)
                <div class="mt-8 pt-4 border-t border-gray-200 flex justify-end space-x-3">
                    <button type="button"
                            wire:click="saveDraft"
                            wire:loading.attr="disabled"
                            wire:target="saveDraft,finalize"
                            class="inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:text-sm disabled:opacity-50">
                        <span wire:loading.remove wire:target="saveDraft">Simpan Draft</span>
                        <span wire:loading wire:target="saveDraft">Menyimpan...</span>
                    </button>
                    <button type="button"
                            wire:click="finalize"
                            wire:loading.attr="disabled"
                            wire:target="saveDraft,finalize"
                            class="inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-indigo-600 text-base font-medium text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:text-sm disabled:opacity-50"
                            onclick="confirm('Yakin ingin memfinalisasi? Nilai tidak dapat diubah setelah final. Tanda tangan elektronik Anda akan otomatis ditambahkan.') || event.stopImmediatePropagation()">
                        <span wire:loading.remove wire:target="finalize">Finalisasi & Tanda Tangani</span>
                        <span wire:loading wire:target="finalize">Memproses...</span>
                    </button>
                </div>
                @endif
            </form>
        </div>
    </div>

    {{-- Popup Peringatan Validasi Nilai --}}
    @if($showValidationPopup && count($validationPopupErrors) > 0)
        <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="validation-modal-title" role="dialog" aria-modal="true">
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
                            <h3 class="text-base font-semibold text-red-900" id="validation-modal-title">Nilai Melebihi Batas atau Tidak Valid</h3>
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
                        <button type="button"
                                wire:click="closeValidationPopup"
                                class="inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-red-600 text-sm font-medium text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500">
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

<div class="max-w-4xl mx-auto py-10 sm:px-6 lg:px-8">
    <div class="md:grid md:grid-cols-3 md:gap-6">
        <div class="md:col-span-1">
            <div class="px-4 sm:px-0">
                <h3 class="text-lg font-medium leading-6 text-gray-900">Profil & Tanda Tangan</h3>
                <p class="mt-1 text-sm text-gray-600">
                    Perbarui pengaturan profil dan tanda tangan digital Anda di sini. Tanda tangan ini akan digunakan untuk pengesahan dokumen sidang secara otomatis.
                </p>
            </div>
        </div>
        <div class="mt-5 md:mt-0 md:col-span-2">
            <div class="shadow sm:rounded-md sm:overflow-hidden">
                <div class="px-4 py-5 bg-white space-y-6 sm:p-6">
                    
                    @if (session()->has('message'))
                        <div class="p-4 mb-4 text-sm text-green-700 bg-green-100 rounded-lg dark:bg-green-200 dark:text-green-800" role="alert">
                            {{ session('message') }}
                        </div>
                    @endif
                    @if (session()->has('error'))
                        <div class="p-4 mb-4 text-sm text-red-700 bg-red-100 rounded-lg dark:bg-red-200 dark:text-red-800" role="alert">
                            {{ session('error') }}
                        </div>
                    @endif

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Tanda Tangan Saat Ini</label>
                        <div class="mt-2 flex items-center justify-center px-6 pt-5 pb-6 border-2 border-gray-300 border-dashed rounded-md bg-gray-50 min-h-48 relative">
                            @if($existingSignaturePath && $existingSignatureExists && $lecturerId)
                                <img src="{{ route('lecturers.signature.show', ['lecturer' => $lecturerId, 'v' => $signatureVersion]) }}"
                                     alt="Tanda Tangan Saat Ini"
                                     class="max-h-36 max-w-full object-contain">
                            @elseif($existingSignaturePath && !$existingSignatureExists)
                                <div class="text-center text-amber-700 bg-amber-50 border border-amber-200 rounded-md px-4 py-3 max-w-md">
                                    <svg class="mx-auto h-8 w-8 text-amber-500 mb-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                    </svg>
                                    <p class="text-sm font-medium">File tanda tangan tidak ditemukan di penyimpanan.</p>
                                    <p class="text-xs text-amber-600 mt-1">Silakan unggah ulang file tanda tangan (PNG) melalui formulir di bawah ini.</p>
                                </div>
                            @else
                                <div class="text-center text-gray-400">
                                    <svg class="mx-auto h-12 w-12 text-gray-300" stroke="currentColor" fill="none" viewBox="0 0 48 48" aria-hidden="true">
                                        <path d="M24 8l16 16-16 16M8 24h32" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                    <p class="mt-1 text-sm">Belum ada tanda tangan.</p>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div>
                        <label for="signature-upload-{{ $signatureVersion }}" class="block text-sm font-medium text-gray-700">Unggah Tanda Tangan Baru</label>
                        <div class="mt-1 flex items-center">
                            <input type="file"
                                   wire:model="signature"
                                   id="signature-upload-{{ $signatureVersion }}"
                                   accept=".png,image/png"
                                   class="block w-full text-sm text-gray-500
                                file:mr-4 file:py-2 file:px-4
                                file:rounded-md file:border-0
                                file:text-sm file:font-semibold
                                file:bg-indigo-50 file:text-indigo-700
                                hover:file:bg-indigo-100
                            "/>
                        </div>
                        <p class="mt-2 text-xs text-gray-500">Gunakan gambar dengan background transparan (PNG) untuk hasil terbaik. Maksimal 2MB.</p>
                        @error('signature') <span class="text-sm text-red-600 mt-1 block font-medium">{{ $message }}</span> @enderror
                        
                        <div wire:loading wire:target="signature" class="mt-2 text-sm text-indigo-600 flex items-center gap-2">
                            <svg class="animate-spin h-4 w-4 text-indigo-600" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span>Sedang memuat preview tanda tangan...</span>
                        </div>

                        @if($signaturePreviewDataUrl)
                            <div class="mt-4 p-4 border-2 border-indigo-200 bg-indigo-50/40 rounded-md">
                                <div class="flex items-center justify-between mb-2">
                                    <div>
                                        <span class="text-sm font-semibold text-indigo-900">Preview Tanda Tangan Baru</span>
                                        <p class="text-xs text-gray-600">{{ $selectedFileName }} ({{ $selectedFileSizeKb }} KB) &mdash; Belum disimpan</p>
                                    </div>
                                    <button type="button"
                                            wire:click="clearSignature"
                                            class="inline-flex items-center px-2.5 py-1 rounded text-xs font-medium text-red-700 bg-red-50 border border-red-200 hover:bg-red-100">
                                        Batal Pilihan
                                    </button>
                                </div>
                                <div class="flex items-center justify-center p-4 bg-white border border-gray-200 rounded min-h-36">
                                    <img src="{{ $signaturePreviewDataUrl }}" alt="Preview Tanda Tangan Baru" class="max-h-32 max-w-full object-contain">
                                </div>
                            </div>
                        @endif
                    </div>

                </div>
                <div class="px-4 py-3 bg-gray-50 text-right sm:px-6">
                    <button type="button"
                            wire:click="saveSignature"
                            wire:loading.attr="disabled"
                            wire:target="signature,saveSignature"
                            @if(!$signaturePreviewDataUrl) disabled @endif
                            class="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 disabled:opacity-50 disabled:cursor-not-allowed">
                        <span wire:loading.remove wire:target="saveSignature">Simpan Tanda Tangan</span>
                        <span wire:loading wire:target="saveSignature">Menyimpan...</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

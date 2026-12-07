<div>
    @section('title', 'Manajemen Pengajuan')

    <div class="mb-4 flex flex-col md:flex-row justify-between md:items-center gap-4">
        <h2 class="text-xl font-bold text-gray-800">Daftar Pengajuan Form</h2>
        
        <div class="flex flex-wrap gap-2">
            <button wire:click="export" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded text-sm shadow">
                Export Excel
            </button>
            <input type="text" wire:model.live="search" placeholder="Cari Nama/NIM..." class="shadow border rounded py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline text-sm">
            
            <select wire:model.live="formFilter" class="shadow border rounded py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline text-sm">
                <option value="">Semua Formulir</option>
                @foreach($forms as $f)
                    <option value="{{ $f->id }}">{{ $f->title }}</option>
                @endforeach
            </select>

            <select wire:model.live="statusFilter" class="shadow border rounded py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline text-sm">
                <option value="">Semua Status</option>
                <option value="submitted">Submitted</option>
                <option value="revision">Revision</option>
                <option value="approved">Approved</option>
                <option value="rejected">Rejected</option>
            </select>
        </div>
    </div>

    @if (session()->has('message'))
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4">
            {{ session('message') }}
        </div>
    @endif

    <div class="bg-white shadow overflow-hidden sm:rounded-lg">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Mahasiswa</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Formulir</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($submissions as $sub)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                {{ $sub->name }}<br>
                                <span class="text-gray-500 font-normal text-xs">{{ $sub->nim }}</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $sub->form->title }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $sub->submitted_at->format('d M Y H:i') }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full 
                                    {{ $sub->status == 'approved' ? 'bg-green-100 text-green-800' : 
                                      ($sub->status == 'rejected' ? 'bg-red-100 text-red-800' : 
                                      ($sub->status == 'revision' ? 'bg-yellow-100 text-yellow-800' : 'bg-blue-100 text-blue-800')) }}">
                                    {{ ucfirst($sub->status) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <x-admin.action-button
                                        variant="info"
                                        icon="eye"
                                        label="Detail"
                                        :href="route('admin.submissions.show', $sub->id)"
                                        title="Lihat Detail Pengajuan" />

                                    @if($sub->status !== 'approved')
                                        <x-admin.action-button
                                            variant="success"
                                            icon="check"
                                            label="Approve"
                                            wire:click="updateStatus({{ $sub->id }}, 'approved')"
                                            wire:target="updateStatus({{ $sub->id }}, 'approved')"
                                            title="Setujui Pengajuan" />
                                    @endif

                                    @if($sub->status !== 'revision')
                                        <x-admin.action-button
                                            variant="warning"
                                            icon="revision"
                                            label="Revisi"
                                            wire:click="updateStatus({{ $sub->id }}, 'revision')"
                                            wire:target="updateStatus({{ $sub->id }}, 'revision')"
                                            title="Minta Revisi Pengajuan" />
                                    @endif

                                    @if($sub->status !== 'rejected')
                                        <x-admin.action-button
                                            variant="danger"
                                            icon="x"
                                            label="Reject"
                                            wire:click="updateStatus({{ $sub->id }}, 'rejected')"
                                            wire:target="updateStatus({{ $sub->id }}, 'rejected')"
                                            wire:confirm="Apakah Anda yakin ingin menolak pengajuan dari {{ $sub->name }}?"
                                            title="Tolak Pengajuan" />
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-4 text-center text-sm text-gray-500">Tidak ada pengajuan ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">
        {{ $submissions->links() }}
    </div>
</div>

@php
    $selectedUsers = array_map('intval', $selectedUsers ?? []);
    $isOpen = ($defaultOpen ?? false) || $errors->has('user_ids');
@endphp

<div class="form-group mb-0" style="grid-column: 1 / -1;">
    <div style="border: 1px solid #e2e8f0; border-radius: 12px; background: #f8fafc; overflow: hidden;">
        <div style="padding: 0.75rem 1rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem; background: #ffffff; border-bottom: {{ $isOpen ? '1px solid #e2e8f0' : '0' }};" id="pesertaKhususHeader">
            <div style="display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap;">
                <i class="ri-user-add-line" style="color: #0284c7; font-size: 1.1rem;"></i>
                <div>
                    <div style="font-weight: 700; font-size: 0.88rem; color: #1e293b;">
                        Peserta Perorangan / Ujian Susulan (Opsional)
                    </div>
                    <div class="text-xs text-muted">
                        Pilih mahasiswa satu per satu jika ujian ini khusus susulan atau menambah peserta di luar kelas terpilih.
                    </div>
                </div>
            </div>
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <span id="pesertaKhususCount" class="badge {{ count($selectedUsers) > 0 ? 'badge-blue' : '' }}" style="{{ count($selectedUsers) > 0 ? '' : 'background: #e2e8f0; color: #475569;' }}">
                    {{ count($selectedUsers) }} Mahasiswa Dipilih
                </span>
                <button type="button" class="btn btn-sm btn-outline" id="btnTogglePesertaKhusus" onclick="togglePesertaKhususPanel()">
                    <i class="{{ $isOpen ? 'ri-arrow-up-s-line' : 'ri-arrow-down-s-line' }}"></i>
                    <span>{{ $isOpen ? 'Tutup' : 'Buka Daftar Mahasiswa' }}</span>
                </button>
            </div>
        </div>

        <div id="pesertaKhususPanel" style="display: {{ $isOpen ? 'block' : 'none' }}; padding: 1rem;">
            <div style="display: flex; gap: 0.6rem; flex-wrap: wrap; align-items: center; margin-bottom: 0.75rem;">
                <select id="filterKelasPicker" class="form-select" style="width: 190px; min-height: 36px; font-size: 0.83rem;" onchange="filterPesertaPicker()">
                    <option value="">-- Semua Kelas --</option>
                    @foreach($kelasList as $k)
                        <option value="{{ $k->id }}">Kelas {{ $k->nama }}</option>
                    @endforeach
                </select>
                <div style="position: relative; flex: 1; min-width: 200px;">
                    <input type="text" id="searchPesertaPicker" class="form-control" placeholder="Cari NIM atau nama mahasiswa..." oninput="filterPesertaPicker()" style="min-height: 36px; padding-left: 2rem; font-size: 0.83rem;">
                    <i class="ri-search-line" style="position: absolute; left: 0.65rem; top: 50%; transform: translateY(-50%); color: #94a3b8;"></i>
                </div>
                <button type="button" class="btn btn-sm btn-outline" onclick="pilihSemuaPesertaTampil()">
                    <i class="ri-checkbox-multiple-line"></i> Pilih yang Tampil
                </button>
                <button type="button" class="btn btn-sm btn-outline" style="color: #dc2626; border-color: #fecaca;" onclick="hapusSemuaPesertaPicker()">
                    <i class="ri-close-circle-line"></i> Hapus Pilihan
                </button>
            </div>

            <div id="listPesertaPicker" style="max-height: 240px; overflow-y: auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.5rem; display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 0.4rem;">
                @forelse($mahasiswaList as $m)
                    <label class="picker-item"
                           data-kelas-id="{{ $m->kelas_id }}"
                           data-search="{{ strtolower($m->username . ' ' . $m->name . ' ' . ($m->kelas?->nama ?? '')) }}"
                           style="display: flex; align-items: center; gap: 0.55rem; padding: 0.45rem 0.6rem; border: 1px solid #e2e8f0; border-radius: 8px; cursor: pointer; background: #ffffff; font-size: 0.82rem;">
                        <input type="checkbox" name="user_ids[]" value="{{ $m->id }}"
                               class="picker-checkbox"
                               onchange="updatePesertaKhususCount()"
                               {{ in_array((int) $m->id, $selectedUsers, true) ? 'checked' : '' }}>
                        <div style="min-width: 0; flex: 1;">
                            <div style="font-weight: 600; color: #1e293b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $m->name }}</div>
                            <div class="text-xs text-muted">
                                <span class="mono">{{ $m->username }}</span>
                                @if($m->kelas)
                                    &bull; <span style="font-weight: 600; color: #475569;">{{ $m->kelas->nama }}</span>
                                @endif
                            </div>
                        </div>
                    </label>
                @empty
                    <div class="text-xs text-muted" style="grid-column: 1 / -1; text-align: center; padding: 1rem;">
                        Belum ada data mahasiswa terdaftar.
                    </div>
                @endforelse
            </div>

            @error('user_ids')
                <div class="invalid" style="margin-top: 0.5rem;">{{ $message }}</div>
            @enderror
        </div>
    </div>
</div>

<script>
    function togglePesertaKhususPanel() {
        const panel = document.getElementById('pesertaKhususPanel');
        const header = document.getElementById('pesertaKhususHeader');
        const btn = document.getElementById('btnTogglePesertaKhusus');
        const isHidden = panel.style.display === 'none';

        panel.style.display = isHidden ? 'block' : 'none';
        header.style.borderBottom = isHidden ? '1px solid #e2e8f0' : '0';
        btn.innerHTML = isHidden
            ? '<i class="ri-arrow-up-s-line"></i> <span>Tutup</span>'
            : '<i class="ri-arrow-down-s-line"></i> <span>Buka Daftar Mahasiswa</span>';
    }

    function filterPesertaPicker() {
        const kelasId = document.getElementById('filterKelasPicker').value;
        const q = document.getElementById('searchPesertaPicker').value.toLowerCase().trim();
        document.querySelectorAll('#listPesertaPicker .picker-item').forEach(item => {
            const matchKelas = !kelasId || item.getAttribute('data-kelas-id') === kelasId;
            const matchSearch = !q || item.getAttribute('data-search').includes(q);
            item.style.display = (matchKelas && matchSearch) ? 'flex' : 'none';
        });
    }

    function updatePesertaKhususCount() {
        const count = document.querySelectorAll('#listPesertaPicker .picker-checkbox:checked').length;
        const badge = document.getElementById('pesertaKhususCount');
        badge.textContent = `${count} Mahasiswa Dipilih`;
        if (count > 0) {
            badge.classList.add('badge-blue');
            badge.style.background = '';
            badge.style.color = '';
        } else {
            badge.classList.remove('badge-blue');
            badge.style.background = '#e2e8f0';
            badge.style.color = '#475569';
        }
    }

    function pilihSemuaPesertaTampil() {
        document.querySelectorAll('#listPesertaPicker .picker-item').forEach(item => {
            if (item.style.display !== 'none') {
                const cb = item.querySelector('.picker-checkbox');
                if (cb) cb.checked = true;
            }
        });
        updatePesertaKhususCount();
    }

    function hapusSemuaPesertaPicker() {
        document.querySelectorAll('#listPesertaPicker .picker-checkbox').forEach(cb => {
            cb.checked = false;
        });
        updatePesertaKhususCount();
    }
</script>

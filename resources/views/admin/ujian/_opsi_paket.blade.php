{{-- Pengaturan khusus ujian CPNS/kepemiluan. $ujian = null saat membuat ujian baru. --}}
<div class="form-group mb-0">
    <label for="nilai_minimum" class="form-label">Nilai Minimum Total (Opsional)</label>
    <input type="number" step="0.01" min="0" name="nilai_minimum" id="nilai_minimum"
           class="form-control @error('nilai_minimum') is-invalid @enderror"
           value="{{ old('nilai_minimum', $ujian?->nilai_minimum) }}" placeholder="Kosongkan jika tidak dipakai">
    <div class="form-hint">CPNS: jumlah skor seluruh subtes. Kepemiluan: skala 0-100.</div>
    @error('nilai_minimum') <div class="invalid">{{ $message }}</div> @enderror
    <label class="check" style="margin-top: 0.6rem;">
        <input type="checkbox" name="tampilkan_pembahasan" value="1" {{ old('tampilkan_pembahasan', $ujian?->tampilkan_pembahasan) ? 'checked' : '' }}>
        <span>Buka kunci & pembahasan setelah jadwal ujian berakhir</span>
    </label>
    <label class="check" style="margin-top: 0.45rem;">
        <input type="checkbox" name="terbuka_mahasiswa" value="1" {{ old('terbuka_mahasiswa', $ujian ? $ujian->terbuka_mahasiswa : false) ? 'checked' : '' }}>
        <span>Tampilkan juga di menu "Latihan Lainnya" untuk semua Mahasiswa kampus</span>
    </label>
</div>
@if($ujian)
    <div class="form-group mb-0" style="grid-column: 1 / -1;">
        <label class="form-label">Aturan Subtes / Topik untuk Ujian Ini</label>
        @include('admin.paket._aturan', ['aturan' => old('aturan', $ujian->aturan ?? []), 'pakaiAmbang' => $ujian->isCpns()])
        <div class="form-hint">Mengubah ambang batas akan menghitung ulang status peserta yang sudah selesai.</div>
    </div>
@endif

{{-- Tabel aturan subtes: nama, jumlah soal, ambang batas --}}
<div class="table-wrap" style="border: 1px solid #e2e8f0; border-radius: 10px;">
    <table class="table" id="tabelAturan" style="margin: 0;">
        <thead>
            <tr>
                <th>NAMA SUBTES / TOPIK</th>
                <th style="width: 130px;">JUMLAH SOAL</th>
                <th style="width: 140px;" class="kolom-ambang">AMBANG SKOR</th>
                <th style="width: 50px;"></th>
            </tr>
        </thead>
        <tbody>
            @foreach(array_values($aturan ?: [['nama' => '', 'jumlah' => 10, 'ambang' => null]]) as $i => $a)
                <tr>
                    <td><input type="text" name="aturan[{{ $i }}][nama]" class="form-control" maxlength="60" required value="{{ $a['nama'] ?? '' }}" aria-label="Nama subtes"></td>
                    <td><input type="number" name="aturan[{{ $i }}][jumlah]" class="form-control" min="0" max="300" required value="{{ $a['jumlah'] ?? 0 }}" aria-label="Jumlah soal"></td>
                    <td class="kolom-ambang"><input type="number" step="0.01" min="0" name="aturan[{{ $i }}][ambang]" class="form-control" value="{{ $a['ambang'] ?? '' }}" placeholder="Tidak ada" aria-label="Ambang skor"></td>
                    <td><button type="button" class="btn-icon danger" title="Hapus baris" onclick="hapusAturan(this)"><i class="ri-delete-bin-line"></i></button></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<button type="button" class="btn btn-sm btn-outline" style="margin-top: 0.5rem;" onclick="tambahAturan()"><i class="ri-add-line"></i> Tambah subtes/topik</button>
@foreach($errors->get('aturan*') as $pesan)
    <div class="invalid">{{ $pesan[0] }}</div>
@endforeach
<style>.tanpa-ambang .kolom-ambang { display: none; }</style>
<script>
    let nomorAturan = 1000;
    function tambahAturan() {
        const tbody = document.querySelector('#tabelAturan tbody');
        const baris = tbody.lastElementChild.cloneNode(true);
        baris.querySelectorAll('input').forEach(el => {
            el.name = el.name.replace(/aturan\[\d+\]/, `aturan[${nomorAturan}]`);
            el.value = el.name.includes('[jumlah]') ? 10 : '';
        });
        nomorAturan++;
        tbody.appendChild(baris);
        baris.querySelector('input').focus();
    }
    function hapusAturan(btn) {
        const tbody = document.querySelector('#tabelAturan tbody');
        if (tbody.children.length > 1) btn.closest('tr').remove();
    }
    function aturAmbang(pakai) {
        document.getElementById('tabelAturan').classList.toggle('tanpa-ambang', !pakai);
    }
    aturAmbang({{ $pakaiAmbang ? 'true' : 'false' }});
</script>

<?php

namespace App\Models;

use App\Support\JenisTes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class Ujian extends Model
{
    protected $table = 'ujian';

    protected $fillable = [
        'kode', 'judul', 'mata_kuliah_id', 'jenis', 'cpmk_ke', 'durasi',
        'waktu_mulai', 'waktu_selesai', 'is_active', 'acak_soal',
        'tampilkan_nilai', 'max_pelanggaran', 'keterangan',
        'aturan', 'nilai_minimum', 'tampilkan_pembahasan', 'terbuka_mahasiswa',
    ];

    protected function casts(): array
    {
        return [
            'waktu_mulai' => 'datetime',
            'waktu_selesai' => 'datetime',
            'is_active' => 'boolean',
            'acak_soal' => 'boolean',
            'tampilkan_nilai' => 'boolean',
            'tampilkan_pembahasan' => 'boolean',
            'terbuka_mahasiswa' => 'boolean',
            'aturan' => 'array',
            'nilai_minimum' => 'float',
        ];
    }

    public function mataKuliah(): BelongsTo
    {
        return $this->belongsTo(MataKuliah::class);
    }

    public function kelas(): BelongsToMany
    {
        return $this->belongsToMany(Kelas::class, 'ujian_kelas');
    }

    public function pesertaKhusus(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'ujian_user');
    }

    private static ?bool $cachePunyaKolomHalaman = null;

    public static function punyaKolomHalaman(): bool
    {
        if (self::$cachePunyaKolomHalaman !== null) {
            return self::$cachePunyaKolomHalaman;
        }

        try {
            return self::$cachePunyaKolomHalaman = Schema::hasColumn('ujian_soal', 'halaman');
        } catch (\Throwable) {
            return self::$cachePunyaKolomHalaman = false;
        }
    }

    public static function resetCacheKolomHalaman(): void
    {
        self::$cachePunyaKolomHalaman = null;
    }

    public function soal(): BelongsToMany
    {
        $pivotCols = self::punyaKolomHalaman() ? ['urutan', 'halaman'] : ['urutan'];

        return $this->belongsToMany(Soal::class, 'ujian_soal')
            ->withPivot($pivotCols)
            ->orderBy('ujian_soal.urutan')
            ->orderBy('ujian_soal.id');
    }

    public function peserta(): HasMany
    {
        return $this->hasMany(UjianPeserta::class);
    }

    public function getKategoriAttribute(): string
    {
        return $this->mataKuliah?->kategori ?? JenisTes::KULIAH;
    }

    public function isPaket(): bool
    {
        return $this->kategori !== JenisTes::KULIAH;
    }

    public function isCpns(): bool
    {
        return JenisTes::isSkdCpns($this->kategori);
    }

    public function scopeKategori(Builder $query, string $kategori): Builder
    {
        return $query->whereHas('mataKuliah', fn ($q) => $q->where('kategori', $kategori));
    }

    /** Urutan subtes sesuai aturan; subtes di luar aturan diletakkan di akhir. */
    public function posisiSubtes(?string $subtes): int
    {
        $i = array_search($subtes, array_column($this->aturan ?? [], 'nama'), true);

        return $i === false ? 999 : $i;
    }

    /** Urutan soal untuk satu peserta:
     * - Tes CAT ASN / SKD: tetap mengikuti aturan lama (diacak, lalu dikelompokkan per subtes).
     * - Non-CAT ASN: bila diacak, blok soal yang digabung 1 halaman tetap berdampingan.
     */
    public function susunUrutanSoal(): array
    {
        $soal = $this->soal()->get(['soal.id', 'soal.subtes']);

        if ($this->isCpns()) {
            if ($this->acak_soal) {
                $soal = $soal->shuffle();
            }

            return $soal->sortBy(fn ($s) => $this->posisiSubtes($s->subtes))
                ->pluck('id')->values()->all();
        }

        if ($this->isPaket()) {
            if ($this->acak_soal) {
                $ids = self::acakDenganGrupHalaman($soal);
                $map = $soal->keyBy('id');
                $soal = collect($ids)->map(fn ($id) => $map->get($id))->filter()->values();
            }

            return $soal->sortBy(fn ($s) => $this->posisiSubtes($s->subtes))
                ->pluck('id')->values()->all();
        }

        if ($this->acak_soal) {
            return self::acakDenganGrupHalaman($soal);
        }

        return $soal->pluck('id')->values()->all();
    }

    /** Kelompokkan soal ke halaman tampilan (soal dengan nomor `halaman` sama secara berurutan tampil 1 halaman). */
    public static function kelompokkanHalaman(Collection $soalList): array
    {
        $pages = [];
        $map = [];
        $punyaKolom = self::punyaKolomHalaman();
        $grupSebelumnya = null;

        foreach ($soalList->values() as $idx => $s) {
            $grup = $punyaKolom ? ($s->pivot?->halaman ?? null) : null;
            $grupId = $grup !== null ? (int) $grup : null;

            $gabungKeSebelumnya = $grupId !== null
                && $grupSebelumnya !== null
                && $grupId === $grupSebelumnya
                && ! empty($pages);

            if (! $gabungKeSebelumnya) {
                $pages[] = ['grup' => $grupId, 'items' => []];
            }

            $pageIdx = count($pages) - 1;
            $pages[$pageIdx]['items'][] = [
                'idx' => $idx,
                'nomor' => $idx + 1,
                'soal' => $s,
            ];
            $map[$idx] = $pageIdx;
            $grupSebelumnya = $grupId;
        }

        return [
            'halaman' => $pages,
            'soal_ke_halaman' => $map,
        ];
    }

    /** Acak urutan antar blok halaman sehingga soal yang digabung 1 halaman tetap berdampingan. */
    public static function acakDenganGrupHalaman(Collection $soalList): array
    {
        $halaman = self::kelompokkanHalaman($soalList)['halaman'];
        shuffle($halaman);

        $ids = [];
        foreach ($halaman as $blok) {
            foreach ($blok['items'] as $it) {
                $ids[] = (int) $it['soal']->id;
            }
        }

        return $ids;
    }

    /** Perbandingan jumlah soal terpasang dengan aturan paket. */
    public function komposisi(): array
    {
        $ada = $this->soal->countBy(fn ($s) => $s->subtes ?? '');

        return array_map(fn ($a) => $a + ['terpasang' => $ada[$a['nama']] ?? 0], $this->aturan ?? []);
    }

    public function komposisiSesuai(): bool
    {
        $k = $this->komposisi();

        return collect($k)->every(fn ($a) => $a['terpasang'] === (int) $a['jumlah'])
            && $this->soal->count() === array_sum(array_column($k, 'jumlah'));
    }

    public function pembahasanTerbuka(): bool
    {
        return $this->tampilkan_pembahasan && now()->gt($this->waktu_selesai);
    }

    /** Label untuk kolom legger, mis. "CPMK 1", "UTS", "UAS". */
    public function getLabelAttribute(): string
    {
        if ($this->jenis === 'SIMULASI') {
            return 'Simulasi ' . (JenisTes::LABEL[$this->kategori] ?? JenisTes::label($this->kategori));
        }

        return $this->jenis === 'CPMK' ? 'CPMK ' . ($this->cpmk_ke ?: 1) : $this->jenis;
    }

    /** Urutan kolom legger: CPMK (berdasar nomor) -> UTS -> UAS */
    public function getSortKeyAttribute(): int
    {
        return match ($this->jenis) {
            'CPMK' => (int) $this->cpmk_ke,
            'UTS' => 500,
            'UAS' => 900,
            default => 999,
        };
    }

    /** Status jadwal: belum, berlangsung, selesai, nonaktif. */
    public function getStatusJadwalAttribute(): string
    {
        if (! $this->is_active) {
            return 'nonaktif';
        }
        $now = now();
        if ($now->lt($this->waktu_mulai)) {
            return 'belum';
        }
        if ($now->gt($this->waktu_selesai)) {
            return 'selesai';
        }

        return 'berlangsung';
    }

    public function bisaDikerjakan(): bool
    {
        return $this->status_jadwal === 'berlangsung';
    }

    public function scopeUntukMahasiswa(Builder $query, User $user): Builder
    {
        if ($user->isPesertaUmum()) {
            $slugs = $user->kategoriAksesSlugs();
            if (empty($slugs)) {
                return $query->whereRaw('1 = 0');
            }

            return $query
                ->whereHas('mataKuliah', fn ($m) => $m->whereIn('kategori', $slugs))
                ->where(function ($q) use ($user) {
                    if ($user->kelas_id) {
                        $q->whereHas('kelas', fn ($k) => $k->where('kelas.id', $user->kelas_id));
                    }
                    $q->orWhereHas('pesertaKhusus', fn ($u) => $u->where('users.id', $user->id));
                });
        }

        $terbukaSlugs = JenisTes::aktifUntukMahasiswa()->pluck('slug')->all();

        return $query->where(function ($q) use ($user, $terbukaSlugs) {
            if ($user->kelas_id) {
                $q->whereHas('kelas', fn ($k) => $k->where('kelas.id', $user->kelas_id));
            }
            $q->orWhereHas('pesertaKhusus', fn ($u) => $u->where('users.id', $user->id));
            if (! empty($terbukaSlugs)) {
                $q->orWhere(function ($lat) use ($terbukaSlugs) {
                    $lat->where('terbuka_mahasiswa', true)
                        ->whereHas('mataKuliah', fn ($m) => $m->whereIn('kategori', $terbukaSlugs));
                });
            }
        });
    }

    public function bolehDiaksesOleh(User $user): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $this->loadMissing('mataKuliah');
        $inTarget = ($user->kelas_id && $this->kelas()->where('kelas.id', $user->kelas_id)->exists())
            || $this->pesertaKhusus()->where('users.id', $user->id)->exists();

        if ($user->isPesertaUmum()) {
            return $inTarget && in_array($this->kategori, $user->kategoriAksesSlugs(), true);
        }

        if ($inTarget) {
            return true;
        }

        if ($this->terbuka_mahasiswa && $this->isPaket()) {
            return JenisTes::aktifUntukMahasiswa()->contains('slug', $this->kategori);
        }

        return false;
    }

    public function hasTargetPeserta(): bool
    {
        return $this->kelas()->exists()
            || $this->pesertaKhusus()->exists()
            || ($this->isPaket() && $this->terbuka_mahasiswa);
    }

    public function targetMahasiswaQuery(?array $filterKelasIds = null): Builder
    {
        $kelasIds = $this->relationLoaded('kelas')
            ? $this->kelas->pluck('id')->all()
            : $this->kelas()->pluck('kelas.id')->all();

        $userIds = $this->relationLoaded('pesertaKhusus')
            ? $this->pesertaKhusus->pluck('id')->all()
            : $this->pesertaKhusus()->pluck('users.id')->all();

        $query = User::mahasiswa()->with('kelas');

        if (empty($kelasIds) && empty($userIds)) {
            return $query->whereRaw('1 = 0');
        }

        $query->where(function ($q) use ($kelasIds, $userIds) {
            if (! empty($kelasIds)) {
                $q->whereIn('kelas_id', $kelasIds);
            }
            if (! empty($userIds)) {
                $q->orWhereIn('id', $userIds);
            }
        });

        if ($filterKelasIds !== null) {
            $query->whereIn('kelas_id', $filterKelasIds);
        }

        return $query->orderBy('kelas_id')->orderBy('username');
    }

    public function targetKelasList(): Collection
    {
        $kelasIds = $this->kelas()->pluck('kelas.id')->all();
        $khususKelasIds = $this->pesertaKhusus()
            ->whereNotNull('kelas_id')
            ->distinct()
            ->pluck('kelas_id')
            ->all();

        $allIds = array_values(array_unique(array_merge($kelasIds, $khususKelasIds)));
        if (empty($allIds)) {
            return collect();
        }

        return Kelas::whereIn('id', $allIds)->orderBy('nama')->get();
    }
}

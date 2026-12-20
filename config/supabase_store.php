<?php
/**
 * Adapter penyimpanan data berbasis Supabase PostgreSQL (melalui PostgREST).
 * Mengimplementasikan seluruh antarmuka yang sama persis dengan LocalStore
 * sehingga seluruh halaman dan modul berjalan tanpa perubahan logika bisnis.
 */
class SupabaseStore
{
    private SupabaseClient $client;
    private ?array $desaRowsCache = null;
    private ?array $userRowsCache = null;
    private ?array $kaderRowsCache = null;
    private ?array $galeriRowsCache = null;
    private ?array $settingsCache = null;

    public function __construct(SupabaseClient $client)
    {
        $this->client = $client;
    }

    private function invalidateCache(?string $key = null): void
    {
        if ($key === null || $key === 'desa') {
            $this->desaRowsCache = null;
        }
        if ($key === null || $key === 'users') {
            $this->userRowsCache = null;
        }
        if ($key === null || $key === 'kader') {
            $this->kaderRowsCache = null;
        }
        if ($key === null || $key === 'galeri') {
            $this->galeriRowsCache = null;
        }
        if ($key === null || $key === 'settings') {
            $this->settingsCache = null;
        }
    }

    private function strContainsInsensitive(string $haystack, string $needle): bool
    {
        if ($needle === '') {
            return true;
        }
        if (function_exists('mb_stripos')) {
            return mb_stripos($haystack, $needle, 0, 'UTF-8') !== false;
        }
        return stripos($haystack, $needle) !== false;
    }

    private function formatLocalTimestamp(?string $iso): ?string
    {
        if ($iso === null || trim($iso) === '') {
            return null;
        }
        $ts = strtotime($iso);
        if ($ts === false) {
            return $iso;
        }
        return date('Y-m-d H:i:s', $ts);
    }

    private function fetchDesaRows(): array
    {
        if ($this->desaRowsCache !== null) {
            return $this->desaRowsCache;
        }
        $res = $this->client->selectAll('desa', [
            'select' => 'id_desa,nama_desa',
            'order'  => 'nama_desa.asc',
        ]);
        $rows = ($res['ok'] && is_array($res['data'])) ? $res['data'] : [];
        foreach ($rows as &$r) {
            $r['id_desa']   = (int)$r['id_desa'];
            $r['nama_desa'] = (string)$r['nama_desa'];
        }
        unset($r);
        $this->desaRowsCache = $rows;
        return $rows;
    }

    private function fetchUserRows(): array
    {
        if ($this->userRowsCache !== null) {
            return $this->userRowsCache;
        }
        $res = $this->client->selectAll('users', [
            'select' => 'id_user,username,password,nama_lengkap,role,id_desa,created_at',
            'order'  => 'id_user.asc',
        ]);
        $rows = ($res['ok'] && is_array($res['data'])) ? $res['data'] : [];
        foreach ($rows as &$u) {
            $u['id_user']    = (int)$u['id_user'];
            $u['id_desa']    = isset($u['id_desa']) && $u['id_desa'] !== null ? (int)$u['id_desa'] : null;
            $u['created_at'] = $this->formatLocalTimestamp($u['created_at'] ?? null);
        }
        unset($u);
        $this->userRowsCache = $rows;
        return $rows;
    }

    private function fetchKaderRows(): array
    {
        if ($this->kaderRowsCache !== null) {
            return $this->kaderRowsCache;
        }
        $res = $this->client->selectAll('kader', [
            'select' => '*',
            'order'  => 'created_at.desc,id_kader.desc',
        ]);
        $rows = ($res['ok'] && is_array($res['data'])) ? $res['data'] : [];
        foreach ($rows as &$k) {
            $k['id_kader']         = (int)$k['id_kader'];
            $k['id_desa']          = (int)$k['id_desa'];
            $k['tahun_kaderisasi'] = isset($k['tahun_kaderisasi']) && $k['tahun_kaderisasi'] !== null ? (int)$k['tahun_kaderisasi'] : null;
            $k['diinput_oleh']     = isset($k['diinput_oleh']) && $k['diinput_oleh'] !== null ? (int)$k['diinput_oleh'] : 0;
            $k['created_at']       = $this->formatLocalTimestamp($k['created_at'] ?? null) ?? date('Y-m-d H:i:s');
            if (!empty($k['updated_at'])) {
                $k['updated_at'] = $this->formatLocalTimestamp($k['updated_at']);
            }
        }
        unset($k);
        $this->kaderRowsCache = $rows;
        return $rows;
    }

    private function fetchGaleriRows(): array
    {
        if ($this->galeriRowsCache !== null) {
            return $this->galeriRowsCache;
        }
        $res = $this->client->selectAll('galeri', [
            'select' => '*',
            'order'  => 'tahun.desc,tanggal_kegiatan.desc.nullslast,id_galeri.desc',
        ]);
        $rows = ($res['ok'] && is_array($res['data'])) ? $res['data'] : [];
        foreach ($rows as &$g) {
            $g['id_galeri']        = (int)$g['id_galeri'];
            $g['tahun']            = (int)$g['tahun'];
            $g['tampil_slideshow'] = (bool)($g['tampil_slideshow'] ?? false);
            $g['diunggah_oleh']    = isset($g['diunggah_oleh']) && $g['diunggah_oleh'] !== null ? (int)$g['diunggah_oleh'] : 0;
            $g['created_at']       = $this->formatLocalTimestamp($g['created_at'] ?? null) ?? date('Y-m-d H:i:s');
            if (!empty($g['updated_at'])) {
                $g['updated_at'] = $this->formatLocalTimestamp($g['updated_at']);
            }
        }
        unset($g);
        $this->galeriRowsCache = $rows;
        return $rows;
    }

    private function normalizePublikasiRow(array $p, array $userMap = []): array
    {
        $p['id_berita']       = (int)$p['id_berita'];
        $p['penulis_id']      = isset($p['penulis_id']) && $p['penulis_id'] !== null ? (int)$p['penulis_id'] : 0;
        $p['tanggal_publish'] = $this->formatLocalTimestamp($p['tanggal_publish'] ?? null) ?? date('Y-m-d H:i:s');
        if (!empty($p['updated_at'])) {
            $p['updated_at'] = $this->formatLocalTimestamp($p['updated_at']);
        }
        if (!empty($userMap)) {
            $p['penulis'] = $userMap[$p['penulis_id']] ?? 'Admin PAC';
        }
        return $p;
    }

    // ==================== DESA ====================

    public function getAllDesa(): array
    {
        $rows = $this->fetchDesaRows();
        usort($rows, static function (array $a, array $b): int {
            return strcasecmp((string)($a['nama_desa'] ?? ''), (string)($b['nama_desa'] ?? ''));
        });
        return $rows;
    }

    public function getDesaMap(): array
    {
        $map = [];
        foreach ($this->fetchDesaRows() as $d) {
            $map[(int)$d['id_desa']] = (string)$d['nama_desa'];
        }
        return $map;
    }

    public function countDesa(): int
    {
        return count($this->fetchDesaRows());
    }

    // ==================== USERS ====================

    public function findUserByUsername(string $username): ?array
    {
        $desaMap = $this->getDesaMap();
        foreach ($this->fetchUserRows() as $u) {
            if (strcasecmp((string)($u['username'] ?? ''), $username) === 0) {
                $idDesa         = $u['id_desa'];
                $u['nama_desa'] = $idDesa !== null ? ($desaMap[$idDesa] ?? null) : null;
                return $u;
            }
        }
        return null;
    }

    public function findUserById(int $idUser, ?string $requiredRole = null): ?array
    {
        $desaMap = $this->getDesaMap();
        foreach ($this->fetchUserRows() as $u) {
            if ((int)$u['id_user'] === $idUser) {
                if ($requiredRole !== null && ($u['role'] ?? '') !== $requiredRole) {
                    return null;
                }
                $idDesa         = $u['id_desa'];
                $u['nama_desa'] = $idDesa !== null ? ($desaMap[$idDesa] ?? null) : null;
                return $u;
            }
        }
        return null;
    }

    public function getUserMap(): array
    {
        $map = [];
        foreach ($this->fetchUserRows() as $u) {
            $map[(int)$u['id_user']] = (string)($u['nama_lengkap'] ?? 'Admin PAC');
        }
        return $map;
    }

    public function getRantingUsersWithStats(): array
    {
        $desaMap      = $this->getDesaMap();
        $kaderPerDesa = [];
        foreach ($this->fetchKaderRows() as $k) {
            $dId = (int)($k['id_desa'] ?? 0);
            $kaderPerDesa[$dId] = ($kaderPerDesa[$dId] ?? 0) + 1;
        }

        $result = [];
        foreach ($this->fetchUserRows() as $u) {
            if (($u['role'] ?? '') !== 'ranting') {
                continue;
            }
            $idDesa   = $u['id_desa'];
            $result[] = [
                'id_user'      => (int)$u['id_user'],
                'username'     => (string)$u['username'],
                'nama_lengkap' => (string)$u['nama_lengkap'],
                'id_desa'      => $idDesa,
                'nama_desa'    => $idDesa !== null ? ($desaMap[$idDesa] ?? '-') : '-',
                'total_kader'  => $idDesa !== null ? (int)($kaderPerDesa[$idDesa] ?? 0) : 0,
            ];
        }

        usort($result, static function (array $a, array $b): int {
            return strcasecmp($a['nama_desa'], $b['nama_desa']);
        });

        return $result;
    }

    public function updateUserPassword(int $idUser, string $passwordHash, ?string $requiredRole = null): bool
    {
        $filters = ['id_user' => 'eq.' . $idUser];
        if ($requiredRole !== null) {
            $filters['role'] = 'eq.' . $requiredRole;
        }
        $res = $this->client->update('users', $filters, ['password' => $passwordHash]);
        $this->invalidateCache('users');
        return $res['ok'] && is_array($res['data']) && count($res['data']) > 0;
    }

    // ==================== KADER ====================

    public function getKaderStats(?int $idDesa = null, bool $onlyActive = false): array
    {
        $stats = [
            'total_kader'  => 0,
            'total_aktif'  => 0,
            'total_ansor'  => 0,
            'total_banser' => 0,
            'total_mds'    => 0,
        ];

        foreach ($this->fetchKaderRows() as $k) {
            if ($idDesa !== null && (int)($k['id_desa'] ?? 0) !== $idDesa) {
                continue;
            }
            $isActive = ($k['status_aktif'] ?? 'Aktif') === 'Aktif';
            if ($onlyActive && !$isActive) {
                continue;
            }

            $stats['total_kader']++;
            if ($isActive) {
                $stats['total_aktif']++;
            }

            $satuan = $k['satuan'] ?? '';
            if ($satuan === 'Ansor') {
                $stats['total_ansor']++;
            } elseif ($satuan === 'Banser') {
                $stats['total_banser']++;
            } elseif ($satuan === 'MDS Rijalul Ansor') {
                $stats['total_mds']++;
            }
        }

        return $stats;
    }

    public function getKaderSebaranDesa(bool $onlyActive = true): array
    {
        $desaList = $this->getAllDesa();
        $map      = [];
        foreach ($desaList as $d) {
            $id       = (int)$d['id_desa'];
            $map[$id] = [
                'id_desa'       => $id,
                'nama_desa'     => (string)$d['nama_desa'],
                'total'         => 0,
                'aktif'         => 0,
                'ansor'         => 0,
                'banser'        => 0,
                'mds'           => 0,
                'terkaderisasi' => 0,
            ];
        }

        foreach ($this->fetchKaderRows() as $k) {
            $idDesa   = (int)($k['id_desa'] ?? 0);
            $isActive = ($k['status_aktif'] ?? 'Aktif') === 'Aktif';
            if ($onlyActive && !$isActive) {
                continue;
            }
            if (!isset($map[$idDesa])) {
                continue;
            }

            $map[$idDesa]['total']++;
            if ($isActive) {
                $map[$idDesa]['aktif']++;
            }

            $satuan = (string)($k['satuan'] ?? '');
            if ($satuan === 'Ansor') {
                $map[$idDesa]['ansor']++;
            } elseif ($satuan === 'Banser') {
                $map[$idDesa]['banser']++;
            } elseif ($satuan === 'MDS Rijalul Ansor') {
                $map[$idDesa]['mds']++;
            }

            $jenjang = (string)($k['jenjang_kaderisasi'] ?? 'Belum Kaderisasi');
            if ($jenjang !== '' && $jenjang !== 'Belum Kaderisasi') {
                $map[$idDesa]['terkaderisasi']++;
            }
        }

        return array_values($map);
    }

    public function getKaderJenjangStats(?int $idDesa = null, bool $onlyActive = true): array
    {
        $counts = [
            'PKD'              => 0,
            'Diklatsar'        => 0,
            'PKL'              => 0,
            'Susbalan'         => 0,
            'PKN'              => 0,
            'Susbanpim'        => 0,
            'Belum Kaderisasi' => 0,
        ];
        $totalTerkaderisasi = 0;

        foreach ($this->fetchKaderRows() as $k) {
            if ($idDesa !== null && (int)($k['id_desa'] ?? 0) !== $idDesa) {
                continue;
            }
            $isActive = ($k['status_aktif'] ?? 'Aktif') === 'Aktif';
            if ($onlyActive && !$isActive) {
                continue;
            }

            $j = (string)($k['jenjang_kaderisasi'] ?? 'Belum Kaderisasi');
            if (array_key_exists($j, $counts)) {
                $counts[$j]++;
            } else {
                $counts['Belum Kaderisasi']++;
            }

            if ($j !== '' && $j !== 'Belum Kaderisasi') {
                $totalTerkaderisasi++;
            }
        }

        return [
            'jenjang'             => $counts,
            'total_terkaderisasi' => $totalTerkaderisasi,
        ];
    }

    public function getAllKaderForExport(array $filters = []): array
    {
        $res = $this->searchKader($filters, 1, 100000);
        return $res['rows'];
    }

    public function searchKader(array $filters, int $page = 1, int $perPage = 20): array
    {
        $desaMap        = $this->getDesaMap();
        $filterDesa     = (int)($filters['id_desa'] ?? 0);
        $filterSat      = (string)($filters['satuan'] ?? '');
        $filterJenjang  = (string)($filters['jenjang'] ?? '');
        $filterTahunRaw = trim((string)($filters['tahun_kaderisasi'] ?? ''));
        $filterTempat   = trim((string)($filters['tempat_kaderisasi'] ?? ''));
        $hanyaTerkader  = !empty($filters['hanya_terkaderisasi']);
        $cari           = trim((string)($filters['cari'] ?? ''));

        $matched = [];
        foreach ($this->fetchKaderRows() as $k) {
            if ($filterDesa > 0 && (int)($k['id_desa'] ?? 0) !== $filterDesa) {
                continue;
            }
            if ($filterSat !== '' && ($k['satuan'] ?? '') !== $filterSat) {
                continue;
            }
            $jenjangRow = (string)($k['jenjang_kaderisasi'] ?? 'Belum Kaderisasi');
            if ($hanyaTerkader && ($jenjangRow === '' || $jenjangRow === 'Belum Kaderisasi')) {
                continue;
            }
            if ($filterJenjang !== '' && $jenjangRow !== $filterJenjang) {
                continue;
            }
            if ($filterTahunRaw !== '') {
                $tahunRow = isset($k['tahun_kaderisasi']) && $k['tahun_kaderisasi'] !== null && $k['tahun_kaderisasi'] !== ''
                    ? (int)$k['tahun_kaderisasi']
                    : 0;
                if ($filterTahunRaw === 'empty') {
                    if ($tahunRow !== 0) {
                        continue;
                    }
                } elseif ((int)$filterTahunRaw !== $tahunRow) {
                    continue;
                }
            }
            $tempatRow = trim((string)($k['tempat_kaderisasi'] ?? ''));
            if ($filterTempat !== '') {
                if ($filterTempat === '__empty__') {
                    if ($tempatRow !== '') {
                        continue;
                    }
                } elseif (!$this->strContainsInsensitive($tempatRow, $filterTempat)) {
                    continue;
                }
            }
            if ($cari !== '') {
                $hit = $this->strContainsInsensitive((string)($k['nama_lengkap'] ?? ''), $cari)
                    || $this->strContainsInsensitive((string)($k['nik'] ?? ''), $cari)
                    || $this->strContainsInsensitive((string)($k['nia'] ?? ''), $cari)
                    || $this->strContainsInsensitive($tempatRow, $cari);
                if (!$hit) {
                    continue;
                }
            }

            $k['nama_desa']         = $desaMap[(int)($k['id_desa'] ?? 0)] ?? '-';
            $k['tempat_kaderisasi'] = $tempatRow;
            $matched[]              = $k;
        }

        usort($matched, static function (array $a, array $b): int {
            $cmp = strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? ''));
            if ($cmp !== 0) {
                return $cmp;
            }
            return (int)($b['id_kader'] ?? 0) <=> (int)($a['id_kader'] ?? 0);
        });

        $total      = count($matched);
        $totalPages = max(1, (int)ceil($total / $perPage));
        $page       = max(1, min($page, $totalPages));
        $offset     = ($page - 1) * $perPage;

        return [
            'rows'        => array_slice($matched, $offset, $perPage),
            'total'       => $total,
            'page'        => $page,
            'total_pages' => $totalPages,
            'offset'      => $offset,
        ];
    }

    public function getKaderisasiYears(?int $idDesa = null, ?string $satuan = null): array
    {
        $years = [];
        foreach ($this->fetchKaderRows() as $k) {
            if ($idDesa !== null && (int)($k['id_desa'] ?? 0) !== $idDesa) {
                continue;
            }
            if ($satuan !== null && $satuan !== '' && ($k['satuan'] ?? '') !== $satuan) {
                continue;
            }
            $tahun = isset($k['tahun_kaderisasi']) ? (int)$k['tahun_kaderisasi'] : 0;
            if ($tahun > 0) {
                $years[$tahun] = $tahun;
            }
        }
        $list = array_values($years);
        rsort($list, SORT_NUMERIC);
        return $list;
    }

    public function getKaderisasiPlaces(?int $idDesa = null, ?string $satuan = null): array
    {
        $places = [];
        foreach ($this->fetchKaderRows() as $k) {
            if ($idDesa !== null && (int)($k['id_desa'] ?? 0) !== $idDesa) {
                continue;
            }
            if ($satuan !== null && $satuan !== '' && ($k['satuan'] ?? '') !== $satuan) {
                continue;
            }
            $tempat = trim((string)($k['tempat_kaderisasi'] ?? ''));
            if ($tempat !== '') {
                $key = strtolower($tempat);
                if (!isset($places[$key])) {
                    $places[$key] = $tempat;
                }
            }
        }
        $list = array_values($places);
        usort($list, 'strcasecmp');
        return $list;
    }

    public function getKaderisasiGroups(?int $idDesa = null, ?string $satuan = null): array
    {
        $groups = [];
        foreach ($this->fetchKaderRows() as $k) {
            if ($idDesa !== null && (int)($k['id_desa'] ?? 0) !== $idDesa) {
                continue;
            }
            if ($satuan !== null && $satuan !== '' && ($k['satuan'] ?? '') !== $satuan) {
                continue;
            }
            $jenjang = (string)($k['jenjang_kaderisasi'] ?? 'Belum Kaderisasi');
            if ($jenjang === '' || $jenjang === 'Belum Kaderisasi') {
                continue;
            }

            $tahun  = isset($k['tahun_kaderisasi']) && $k['tahun_kaderisasi'] !== null && $k['tahun_kaderisasi'] !== ''
                ? (int)$k['tahun_kaderisasi']
                : 0;
            $tempat = trim((string)($k['tempat_kaderisasi'] ?? ''));
            $key    = $tahun . '|' . $jenjang . '|' . strtolower($tempat);

            if (!isset($groups[$key])) {
                $groups[$key] = [
                    'tahun'   => $tahun,
                    'jenjang' => $jenjang,
                    'tempat'  => $tempat,
                    'total'   => 0,
                    'ansor'   => 0,
                    'banser'  => 0,
                    'mds'     => 0,
                ];
            }

            $groups[$key]['total']++;
            $sat = (string)($k['satuan'] ?? '');
            if ($sat === 'Ansor') {
                $groups[$key]['ansor']++;
            } elseif ($sat === 'Banser') {
                $groups[$key]['banser']++;
            } elseif ($sat === 'MDS Rijalul Ansor') {
                $groups[$key]['mds']++;
            }
        }

        $list = array_values($groups);
        usort($list, static function (array $a, array $b): int {
            if ($a['tahun'] !== $b['tahun']) {
                return $b['tahun'] <=> $a['tahun'];
            }
            if ($a['total'] !== $b['total']) {
                return $b['total'] <=> $a['total'];
            }
            return strcasecmp($a['jenjang'] . $a['tempat'], $b['jenjang'] . $b['tempat']);
        });

        return $list;
    }

    public function findKaderById(int $idKader): ?array
    {
        $res = $this->client->select('kader', [
            'select'   => '*',
            'id_kader' => 'eq.' . $idKader,
            'limit'    => 1,
        ]);
        if (!$res['ok'] || !is_array($res['data']) || empty($res['data'][0])) {
            return null;
        }
        $k                     = $res['data'][0];
        $k['id_kader']         = (int)$k['id_kader'];
        $k['id_desa']          = (int)$k['id_desa'];
        $k['tahun_kaderisasi'] = isset($k['tahun_kaderisasi']) && $k['tahun_kaderisasi'] !== null ? (int)$k['tahun_kaderisasi'] : null;
        $k['diinput_oleh']     = isset($k['diinput_oleh']) && $k['diinput_oleh'] !== null ? (int)$k['diinput_oleh'] : 0;
        $k['created_at']       = $this->formatLocalTimestamp($k['created_at'] ?? null) ?? date('Y-m-d H:i:s');
        return $k;
    }

    public function insertKader(array $payload): array
    {
        $nik = trim((string)($payload['nik'] ?? ''));
        $nia = ($payload['nia'] !== null && trim((string)$payload['nia']) !== '') ? trim((string)$payload['nia']) : null;
        $tgl = trim((string)($payload['tanggal_lahir'] ?? ''));

        $row = [
            'nia'                 => $nia,
            'nik'                 => $nik,
            'nama_lengkap'        => (string)$payload['nama_lengkap'],
            'tempat_lahir'        => (string)$payload['tempat_lahir'],
            'tanggal_lahir'       => $tgl !== '' ? $tgl : null,
            'no_wa'               => (string)$payload['no_wa'],
            'dusun_alamat'        => (string)$payload['dusun_alamat'],
            'pendidikan_terakhir' => (string)$payload['pendidikan_terakhir'],
            'pekerjaan'           => (string)$payload['pekerjaan'],
            'id_desa'             => (int)$payload['id_desa'],
            'satuan'              => (string)$payload['satuan'],
            'jenjang_kaderisasi'  => (string)$payload['jenjang_kaderisasi'],
            'tahun_kaderisasi'    => $payload['tahun_kaderisasi'] !== null ? (int)$payload['tahun_kaderisasi'] : null,
            'tempat_kaderisasi'   => trim((string)($payload['tempat_kaderisasi'] ?? '')),
            'status_aktif'        => (string)($payload['status_aktif'] ?? 'Aktif'),
            'diinput_oleh'        => !empty($payload['diinput_oleh']) ? (int)$payload['diinput_oleh'] : null,
            'created_at'          => gmdate('c'),
        ];

        $res = $this->client->insert('kader', $row);
        $this->invalidateCache('kader');

        if ($res['ok'] && is_array($res['data']) && !empty($res['data'][0]['id_kader'])) {
            return ['ok' => true, 'id' => (int)$res['data'][0]['id_kader'], 'error' => null];
        }

        if ($res['error_code'] === '23505') {
            $detail = strtolower((string)($res['error_detail'] ?? $res['error'] ?? ''));
            if (strpos($detail, 'nia') !== false) {
                return ['ok' => false, 'code' => 'duplicate', 'error' => 'NIA tersebut sudah terdaftar di sistem.'];
            }
            return ['ok' => false, 'code' => 'duplicate', 'error' => 'NIK tersebut sudah terdaftar di sistem.'];
        }

        return ['ok' => false, 'code' => 'io', 'error' => 'Gagal menyimpan data kader ke database Supabase.'];
    }

    public function updateKader(int $idKader, array $payload, ?int $restrictDesaId = null): array
    {
        $existing = $this->findKaderById($idKader);
        if (!$existing) {
            return ['ok' => false, 'code' => 'not_found', 'error' => 'Data kader tidak ditemukan.'];
        }
        if ($restrictDesaId !== null && (int)$existing['id_desa'] !== $restrictDesaId) {
            return ['ok' => false, 'code' => 'forbidden', 'error' => 'Anda tidak memiliki akses ke data kader ini.'];
        }

        $nik = trim((string)($payload['nik'] ?? ''));
        $nia = ($payload['nia'] !== null && trim((string)$payload['nia']) !== '') ? trim((string)$payload['nia']) : null;
        $tgl = trim((string)($payload['tanggal_lahir'] ?? ''));

        $patch = [
            'nia'                 => $nia,
            'nik'                 => $nik,
            'nama_lengkap'        => (string)$payload['nama_lengkap'],
            'tempat_lahir'        => (string)$payload['tempat_lahir'],
            'tanggal_lahir'       => $tgl !== '' ? $tgl : null,
            'no_wa'               => (string)$payload['no_wa'],
            'dusun_alamat'        => (string)$payload['dusun_alamat'],
            'pendidikan_terakhir' => (string)$payload['pendidikan_terakhir'],
            'pekerjaan'           => (string)$payload['pekerjaan'],
            'id_desa'             => (int)$payload['id_desa'],
            'satuan'              => (string)$payload['satuan'],
            'jenjang_kaderisasi'  => (string)$payload['jenjang_kaderisasi'],
            'tahun_kaderisasi'    => $payload['tahun_kaderisasi'] !== null ? (int)$payload['tahun_kaderisasi'] : null,
            'tempat_kaderisasi'   => trim((string)($payload['tempat_kaderisasi'] ?? '')),
            'status_aktif'        => (string)$payload['status_aktif'],
            'updated_at'          => gmdate('c'),
        ];

        $filters = ['id_kader' => 'eq.' . $idKader];
        if ($restrictDesaId !== null) {
            $filters['id_desa'] = 'eq.' . $restrictDesaId;
        }

        $res = $this->client->update('kader', $filters, $patch);
        $this->invalidateCache('kader');

        if ($res['ok']) {
            return ['ok' => true, 'error' => null];
        }

        if ($res['error_code'] === '23505') {
            $detail = strtolower((string)($res['error_detail'] ?? $res['error'] ?? ''));
            if (strpos($detail, 'nia') !== false) {
                return ['ok' => false, 'code' => 'duplicate', 'error' => 'NIA tersebut sudah digunakan oleh kader lain.'];
            }
            return ['ok' => false, 'code' => 'duplicate', 'error' => 'NIK tersebut sudah digunakan oleh kader lain.'];
        }

        return ['ok' => false, 'code' => 'io', 'error' => 'Gagal memperbarui data kader.'];
    }

    public function deleteKader(int $idKader, ?int $restrictDesaId = null): bool
    {
        $filters = ['id_kader' => 'eq.' . $idKader];
        if ($restrictDesaId !== null) {
            $filters['id_desa'] = 'eq.' . $restrictDesaId;
        }
        $res = $this->client->delete('kader', $filters);
        $this->invalidateCache('kader');
        return $res['ok'] && is_array($res['data']) && count($res['data']) > 0;
    }

    // ==================== PUBLIKASI ====================

    private function fetchAllPublikasi(): array
    {
        $userMap = $this->getUserMap();
        $res     = $this->client->selectAll('publikasi', [
            'select' => '*',
            'order'  => 'tanggal_publish.desc,id_berita.desc',
        ]);
        $rows = ($res['ok'] && is_array($res['data'])) ? $res['data'] : [];
        $out  = [];
        foreach ($rows as $row) {
            $out[] = $this->normalizePublikasiRow($row, $userMap);
        }
        return $out;
    }

    public function getPublikasiList(int $page = 1, int $perPage = 15): array
    {
        $rows       = $this->fetchAllPublikasi();
        $total      = count($rows);
        $totalPages = max(1, (int)ceil($total / $perPage));
        $page       = max(1, min($page, $totalPages));
        $offset     = ($page - 1) * $perPage;

        return [
            'rows'        => array_slice($rows, $offset, $perPage),
            'total'       => $total,
            'page'        => $page,
            'total_pages' => $totalPages,
            'offset'      => $offset,
        ];
    }

    public function searchPublikasi(array $filters = [], int $page = 1, int $perPage = 9): array
    {
        $kategori = trim((string)($filters['kategori'] ?? ''));
        $cari     = trim((string)($filters['cari'] ?? ''));

        $matched = [];
        foreach ($this->fetchAllPublikasi() as $row) {
            if ($kategori !== '' && (string)($row['kategori'] ?? '') !== $kategori) {
                continue;
            }
            if ($cari !== '') {
                $hit = $this->strContainsInsensitive((string)($row['judul'] ?? ''), $cari)
                    || $this->strContainsInsensitive((string)($row['isi_berita'] ?? ''), $cari)
                    || $this->strContainsInsensitive((string)($row['kategori'] ?? ''), $cari);
                if (!$hit) {
                    continue;
                }
            }
            $matched[] = $row;
        }

        $total      = count($matched);
        $totalPages = max(1, (int)ceil($total / $perPage));
        $page       = max(1, min($page, $totalPages));
        $offset     = ($page - 1) * $perPage;

        return [
            'rows'        => array_slice($matched, $offset, $perPage),
            'total'       => $total,
            'page'        => $page,
            'total_pages' => $totalPages,
            'offset'      => $offset,
        ];
    }

    public function getRelatedPublikasi(int $excludeId, ?string $preferKategori = null, int $limit = 3): array
    {
        $rows    = $this->fetchAllPublikasi();
        $sameCat = [];
        $others  = [];
        foreach ($rows as $row) {
            if ((int)$row['id_berita'] === $excludeId) {
                continue;
            }
            if ($preferKategori !== null && (string)($row['kategori'] ?? '') === $preferKategori) {
                $sameCat[] = $row;
            } else {
                $others[] = $row;
            }
        }
        return array_slice(array_merge($sameCat, $others), 0, max(1, $limit));
    }

    public function findPublikasiBySlug(string $slug): ?array
    {
        $res = $this->client->select('publikasi', [
            'select' => '*',
            'slug'   => 'eq.' . $slug,
            'limit'  => 1,
        ]);
        if (!$res['ok'] || !is_array($res['data']) || empty($res['data'][0])) {
            return null;
        }
        return $this->normalizePublikasiRow($res['data'][0], $this->getUserMap());
    }

    public function findPublikasiById(int $idBerita): ?array
    {
        $res = $this->client->select('publikasi', [
            'select'    => '*',
            'id_berita' => 'eq.' . $idBerita,
            'limit'     => 1,
        ]);
        if (!$res['ok'] || !is_array($res['data']) || empty($res['data'][0])) {
            return null;
        }
        return $this->normalizePublikasiRow($res['data'][0]);
    }

    public function insertPublikasi(array $payload): array
    {
        $row = [
            'judul'           => (string)$payload['judul'],
            'slug'            => (string)$payload['slug'],
            'isi_berita'      => (string)$payload['isi_berita'],
            'gambar'          => $payload['gambar'] !== null && $payload['gambar'] !== '' ? (string)$payload['gambar'] : null,
            'drive_file_id'   => !empty($payload['drive_file_id']) ? (string)$payload['drive_file_id'] : null,
            'drive_url'       => !empty($payload['drive_url']) ? (string)$payload['drive_url'] : null,
            'kategori'        => (string)$payload['kategori'],
            'penulis_id'      => !empty($payload['penulis_id']) ? (int)$payload['penulis_id'] : null,
            'tanggal_publish' => gmdate('c'),
        ];

        $res = $this->client->insert('publikasi', $row);
        if ($res['ok'] && is_array($res['data']) && !empty($res['data'][0]['id_berita'])) {
            return ['ok' => true, 'id' => (int)$res['data'][0]['id_berita']];
        }
        return ['ok' => false, 'id' => null];
    }

    public function updatePublikasi(int $idBerita, array $payload): bool
    {
        $patch = [
            'judul'      => (string)$payload['judul'],
            'isi_berita' => (string)$payload['isi_berita'],
            'gambar'     => $payload['gambar'] !== null && $payload['gambar'] !== '' ? (string)$payload['gambar'] : null,
            'kategori'   => (string)$payload['kategori'],
            'updated_at' => gmdate('c'),
        ];
        if (array_key_exists('drive_file_id', $payload)) {
            $patch['drive_file_id'] = !empty($payload['drive_file_id']) ? (string)$payload['drive_file_id'] : null;
        }
        if (array_key_exists('drive_url', $payload)) {
            $patch['drive_url'] = !empty($payload['drive_url']) ? (string)$payload['drive_url'] : null;
        }

        $res = $this->client->update('publikasi', ['id_berita' => 'eq.' . $idBerita], $patch);
        return $res['ok'] && is_array($res['data']) && count($res['data']) > 0;
    }

    public function deletePublikasi(int $idBerita): array
    {
        $res = $this->client->delete('publikasi', ['id_berita' => 'eq.' . $idBerita]);
        if ($res['ok'] && is_array($res['data']) && !empty($res['data'][0])) {
            return [
                'deleted' => true,
                'gambar'  => $res['data'][0]['gambar'] ?? null,
            ];
        }
        return ['deleted' => false, 'gambar' => null];
    }

    // ==================== GALERI KEGIATAN MASA KE MASA ====================

    public function countGaleri(bool $onlySlideshow = false): int
    {
        $rows = $this->fetchGaleriRows();
        if (!$onlySlideshow) {
            return count($rows);
        }
        $count = 0;
        foreach ($rows as $g) {
            if (!empty($g['tampil_slideshow'])) {
                $count++;
            }
        }
        return $count;
    }

    public function getGaleriYears(bool $onlySlideshow = false): array
    {
        $years = [];
        foreach ($this->fetchGaleriRows() as $g) {
            if ($onlySlideshow && empty($g['tampil_slideshow'])) {
                continue;
            }
            $tahun = (int)($g['tahun'] ?? 0);
            if ($tahun > 0) {
                $years[$tahun] = $tahun;
            }
        }
        $list = array_values($years);
        rsort($list, SORT_NUMERIC);
        return $list;
    }

    private function sortGaleriRows(array &$rows, string $direction = 'desc'): void
    {
        $asc = strtolower($direction) === 'asc';
        usort($rows, static function (array $a, array $b) use ($asc): int {
            $tahunA = (int)($a['tahun'] ?? 0);
            $tahunB = (int)($b['tahun'] ?? 0);
            if ($tahunA !== $tahunB) {
                return $asc ? ($tahunA <=> $tahunB) : ($tahunB <=> $tahunA);
            }

            $tglA = (string)($a['tanggal_kegiatan'] ?? '');
            $tglB = (string)($b['tanggal_kegiatan'] ?? '');
            if ($tglA !== $tglB) {
                return $asc ? strcmp($tglA, $tglB) : strcmp($tglB, $tglA);
            }

            $idA = (int)($a['id_galeri'] ?? 0);
            $idB = (int)($b['id_galeri'] ?? 0);
            return $asc ? ($idA <=> $idB) : ($idB <=> $idA);
        });
    }

    public function getGaleriList(array $filters = [], int $page = 1, int $perPage = 12): array
    {
        $userMap        = $this->getUserMap();
        $filterTahun    = (int)($filters['tahun'] ?? 0);
        $filterKategori = trim((string)($filters['kategori'] ?? ''));
        $cari           = trim((string)($filters['cari'] ?? ''));
        $onlySlideshow  = !empty($filters['only_slideshow']);
        $direction      = (string)($filters['sort'] ?? 'desc');

        $matched = [];
        foreach ($this->fetchGaleriRows() as $g) {
            if ($onlySlideshow && empty($g['tampil_slideshow'])) {
                continue;
            }
            if ($filterTahun > 0 && (int)($g['tahun'] ?? 0) !== $filterTahun) {
                continue;
            }
            if ($filterKategori !== '' && (string)($g['kategori'] ?? '') !== $filterKategori) {
                continue;
            }
            if ($cari !== '') {
                $hit = $this->strContainsInsensitive((string)($g['judul'] ?? ''), $cari)
                    || $this->strContainsInsensitive((string)($g['keterangan'] ?? ''), $cari)
                    || $this->strContainsInsensitive((string)($g['lokasi'] ?? ''), $cari)
                    || $this->strContainsInsensitive((string)($g['tahun'] ?? ''), $cari);
                if (!$hit) {
                    continue;
                }
            }

            $g['pengunggah'] = $userMap[(int)($g['diunggah_oleh'] ?? 0)] ?? 'Admin PAC';
            $matched[]       = $g;
        }

        $this->sortGaleriRows($matched, $direction);

        $total      = count($matched);
        $totalPages = max(1, (int)ceil($total / $perPage));
        $page       = max(1, min($page, $totalPages));
        $offset     = ($page - 1) * $perPage;

        return [
            'rows'        => array_slice($matched, $offset, $perPage),
            'total'       => $total,
            'page'        => $page,
            'total_pages' => $totalPages,
            'offset'      => $offset,
        ];
    }

    public function getGaleriSlideshow(?int $tahun = null, int $limit = 40): array
    {
        $res = $this->getGaleriList([
            'tahun'          => $tahun ?? 0,
            'only_slideshow' => true,
            'sort'           => 'desc',
        ], 1, max(1, $limit));

        return $res['rows'];
    }

    public function getGaleriGroupedByYear(array $filters = []): array
    {
        $res     = $this->getGaleriList($filters, 1, 10000);
        $grouped = [];
        foreach ($res['rows'] as $row) {
            $tahun = (int)($row['tahun'] ?? 0);
            if ($tahun <= 0) {
                $tahun = (int)date('Y');
            }
            if (!isset($grouped[$tahun])) {
                $grouped[$tahun] = [];
            }
            $grouped[$tahun][] = $row;
        }
        return $grouped;
    }

    public function findGaleriById(int $idGaleri): ?array
    {
        $res = $this->client->select('galeri', [
            'select'    => '*',
            'id_galeri' => 'eq.' . $idGaleri,
            'limit'     => 1,
        ]);
        if (!$res['ok'] || !is_array($res['data']) || empty($res['data'][0])) {
            return null;
        }
        $g                     = $res['data'][0];
        $g['id_galeri']        = (int)$g['id_galeri'];
        $g['tahun']            = (int)$g['tahun'];
        $g['tampil_slideshow'] = (bool)($g['tampil_slideshow'] ?? false);
        $g['diunggah_oleh']    = isset($g['diunggah_oleh']) && $g['diunggah_oleh'] !== null ? (int)$g['diunggah_oleh'] : 0;
        $g['created_at']       = $this->formatLocalTimestamp($g['created_at'] ?? null) ?? date('Y-m-d H:i:s');
        return $g;
    }

    public function insertGaleri(array $payload): array
    {
        $tgl = trim((string)($payload['tanggal_kegiatan'] ?? ''));
        $row = [
            'judul'            => (string)$payload['judul'],
            'tahun'            => (int)$payload['tahun'],
            'tanggal_kegiatan' => $tgl !== '' ? $tgl : null,
            'lokasi'           => trim((string)($payload['lokasi'] ?? '')),
            'kategori'         => (string)$payload['kategori'],
            'keterangan'       => trim((string)($payload['keterangan'] ?? '')),
            'gambar'           => (string)$payload['gambar'],
            'drive_file_id'    => !empty($payload['drive_file_id']) ? (string)$payload['drive_file_id'] : null,
            'drive_url'        => !empty($payload['drive_url']) ? (string)$payload['drive_url'] : null,
            'tampil_slideshow' => !empty($payload['tampil_slideshow']),
            'diunggah_oleh'    => !empty($payload['diunggah_oleh']) ? (int)$payload['diunggah_oleh'] : null,
            'created_at'       => gmdate('c'),
        ];

        $res = $this->client->insert('galeri', $row);
        $this->invalidateCache('galeri');

        if ($res['ok'] && is_array($res['data']) && !empty($res['data'][0]['id_galeri'])) {
            return ['ok' => true, 'id' => (int)$res['data'][0]['id_galeri']];
        }
        return ['ok' => false, 'id' => null];
    }

    public function updateGaleri(int $idGaleri, array $payload): bool
    {
        $tgl   = trim((string)($payload['tanggal_kegiatan'] ?? ''));
        $patch = [
            'judul'            => (string)$payload['judul'],
            'tahun'            => (int)$payload['tahun'],
            'tanggal_kegiatan' => $tgl !== '' ? $tgl : null,
            'lokasi'           => trim((string)($payload['lokasi'] ?? '')),
            'kategori'         => (string)$payload['kategori'],
            'keterangan'       => trim((string)($payload['keterangan'] ?? '')),
            'gambar'           => (string)$payload['gambar'],
            'tampil_slideshow' => !empty($payload['tampil_slideshow']),
            'updated_at'       => gmdate('c'),
        ];
        if (array_key_exists('drive_file_id', $payload)) {
            $patch['drive_file_id'] = !empty($payload['drive_file_id']) ? (string)$payload['drive_file_id'] : null;
        }
        if (array_key_exists('drive_url', $payload)) {
            $patch['drive_url'] = !empty($payload['drive_url']) ? (string)$payload['drive_url'] : null;
        }

        $res = $this->client->update('galeri', ['id_galeri' => 'eq.' . $idGaleri], $patch);
        $this->invalidateCache('galeri');
        return $res['ok'] && is_array($res['data']) && count($res['data']) > 0;
    }

    public function toggleGaleriSlideshow(int $idGaleri): ?bool
    {
        $existing = $this->findGaleriById($idGaleri);
        if (!$existing) {
            return null;
        }
        $newState = empty($existing['tampil_slideshow']);
        $res      = $this->client->update('galeri', ['id_galeri' => 'eq.' . $idGaleri], [
            'tampil_slideshow' => $newState,
            'updated_at'       => gmdate('c'),
        ]);
        $this->invalidateCache('galeri');
        return ($res['ok'] && is_array($res['data']) && count($res['data']) > 0) ? $newState : null;
    }

    public function deleteGaleri(int $idGaleri): array
    {
        $res = $this->client->delete('galeri', ['id_galeri' => 'eq.' . $idGaleri]);
        $this->invalidateCache('galeri');
        if ($res['ok'] && is_array($res['data']) && !empty($res['data'][0])) {
            return [
                'deleted' => true,
                'gambar'  => $res['data'][0]['gambar'] ?? null,
            ];
        }
        return ['deleted' => false, 'gambar' => null];
    }

    public function updateGaleriDriveInfo(int $idGaleri, string $fileId, string $driveUrl): bool
    {
        $res = $this->client->update('galeri', ['id_galeri' => 'eq.' . $idGaleri], [
            'drive_file_id' => $fileId,
            'drive_url'     => $driveUrl,
            'updated_at'    => gmdate('c'),
        ]);
        $this->invalidateCache('galeri');
        return $res['ok'] && is_array($res['data']) && count($res['data']) > 0;
    }

    public function updatePublikasiDriveInfo(int $idBerita, string $fileId, string $driveUrl): bool
    {
        $res = $this->client->update('publikasi', ['id_berita' => 'eq.' . $idBerita], [
            'drive_file_id' => $fileId,
            'drive_url'     => $driveUrl,
            'updated_at'    => gmdate('c'),
        ]);
        return $res['ok'] && is_array($res['data']) && count($res['data']) > 0;
    }

    public function getUnsyncedMedia(int $limit = 10): array
    {
        $pending = [];
        foreach ($this->fetchGaleriRows() as $g) {
            if (!empty($g['gambar']) && empty($g['drive_file_id'])) {
                $pending[] = [
                    'type'      => 'galeri',
                    'id'        => (int)$g['id_galeri'],
                    'judul'     => (string)($g['judul'] ?? ''),
                    'gambar'    => (string)$g['gambar'],
                    'subfolder' => 'galeri/' . (int)($g['tahun'] ?? date('Y')),
                ];
            }
        }
        foreach ($this->fetchAllPublikasi() as $p) {
            if (!empty($p['gambar']) && empty($p['drive_file_id'])) {
                $pending[] = [
                    'type'      => 'publikasi',
                    'id'        => (int)$p['id_berita'],
                    'judul'     => (string)($p['judul'] ?? ''),
                    'gambar'    => (string)$p['gambar'],
                    'subfolder' => 'publikasi',
                ];
            }
        }
        return [
            'total_pending' => count($pending),
            'items'         => array_slice($pending, 0, max(1, $limit)),
        ];
    }

    // ==================== PENGATURAN PENYIMPANAN & GOOGLE DRIVE ====================

    public function defaultSettings(): array
    {
        return [
            'compress_enabled'   => true,
            'compress_max_width' => 1400,
            'compress_quality'   => 82,
            'drive_enabled'      => false,
            'drive_webapp_url'   => '',
            'drive_secret_token' => '',
            'drive_folder_id'    => '',
            'updated_at'         => null,
        ];
    }

    public function getSettings(): array
    {
        if ($this->settingsCache !== null) {
            return $this->settingsCache;
        }

        $defaults = $this->defaultSettings();
        $res      = $this->client->select('settings', [
            'select' => '*',
            'order'  => 'id_setting.asc',
            'limit'  => 1,
        ]);

        $stored = ($res['ok'] && is_array($res['data']) && !empty($res['data'][0])) ? $res['data'][0] : [];
        if (!empty($stored['updated_at'])) {
            $stored['updated_at'] = $this->formatLocalTimestamp($stored['updated_at']);
        }
        $merged = array_merge($defaults, $stored);
        $merged['compress_enabled']   = (bool)$merged['compress_enabled'];
        $merged['compress_max_width'] = (int)$merged['compress_max_width'];
        $merged['compress_quality']   = (int)$merged['compress_quality'];
        $merged['drive_enabled']      = (bool)$merged['drive_enabled'];

        $this->settingsCache = $merged;
        return $merged;
    }

    public function saveSettings(array $payload): bool
    {
        $current = $this->getSettings();
        $maxW    = max(600, min(2400, (int)($payload['compress_max_width'] ?? $current['compress_max_width'])));
        $qual    = max(55, min(95, (int)($payload['compress_quality'] ?? $current['compress_quality'])));

        $row = [
            'id_setting'         => 1,
            'compress_enabled'   => !empty($payload['compress_enabled']),
            'compress_max_width' => $maxW,
            'compress_quality'   => $qual,
            'drive_enabled'      => !empty($payload['drive_enabled']),
            'drive_webapp_url'   => trim((string)($payload['drive_webapp_url'] ?? '')),
            'drive_secret_token' => trim((string)($payload['drive_secret_token'] ?? '')),
            'drive_folder_id'    => trim((string)($payload['drive_folder_id'] ?? '')),
            'updated_at'         => gmdate('c'),
        ];

        $res = $this->client->insert('settings', $row, true, 'id_setting');
        $this->invalidateCache('settings');
        return $res['ok'];
    }
}

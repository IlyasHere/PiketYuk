<?php

namespace App\Services;

use App\Exceptions\StorageConflictException;
use Closure;
use DateTimeImmutable;
use DateTimeZone;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use JsonException;
use OutOfBoundsException;
use RuntimeException;
use stdClass;
use Throwable;

class JsonStorageService
{
    private const EMPTY_EVIDENCE = [
        'bukti_foto' => null,
        'submitted_at' => null,
        'verified_at' => null,
        'verified_by' => null,
        'catatan_verifikasi' => null,
    ];

    // Urutan ini menempatkan file yang dirujuk sebelum file yang merujuknya.
    private const FIELDS = [
        'penghuni' => [
            'id_penghuni' => 'int', 'nama_penghuni' => 'string',
            'nomor_kamar' => 'string', 'nomor_telepon' => 'string',
        ],
        'tugas' => [
            'id_tugas' => 'int', 'nama_tugas' => 'string',
            'deskripsi_tugas' => 'string', 'lokasi_tugas' => 'string',
        ],
        'users' => [
            'id_user' => 'int', 'id_penghuni' => 'int|null', 'nama' => 'string',
            'email' => 'string', 'password' => 'string', 'role' => 'string',
        ],
        'jadwal' => [
            'id_jadwal' => 'int', 'id_penghuni' => 'int', 'id_tugas' => 'int',
            'created_by' => 'int', 'tanggal_piket' => 'string', 'status_pengerjaan' => 'string',
            'bukti_foto' => 'string|null', 'submitted_at' => 'string|null',
            'verified_at' => 'string|null', 'verified_by' => 'int|null', 'catatan_verifikasi' => 'string|null',
        ],
    ];

    private readonly string $directory;
    private readonly bool $postgres;
    private ?array $requestDocuments = null;

    public function __construct(?string $directory = null)
    {
        $this->directory = $directory ?? storage_path('app/data');
        $this->postgres = $directory === null && config('piketyuk.storage_driver') === 'pgsql';
    }

    public function all(string $entity): array
    {
        return $this->snapshot($entity)[$entity];
    }

    public function snapshot(string ...$entities): array
    {
        return array_map(static fn (array $document) => $document['records'], $this->documents(...$entities));
    }

    /** Snapshot hanya selama GET terautentikasi; transaksi tulis selalu membaca ulang. */
    public function withReadSnapshot(array $entities, Closure $operation): mixed
    {
        if (! $this->postgres) {
            return $operation();
        }

        $previous = $this->requestDocuments;
        $this->requestDocuments = $this->readPostgresDocuments(array_values(array_unique($entities)));
        try {
            return $operation();
        } finally {
            $this->requestDocuments = $previous;
        }
    }

    public function documents(string ...$entities): array
    {
        if ($this->postgres) {
            if ($this->requestDocuments !== null && array_diff($entities, array_keys($this->requestDocuments)) === []) {
                return array_replace(array_fill_keys($entities, []), array_intersect_key($this->requestDocuments, array_flip($entities)));
            }
            // Satu SELECT PostgreSQL membaca snapshot konsisten tanpa menunggu kunci penulis.
            return $this->readPostgresDocuments($entities);
        }

        return $this->withLock(LOCK_SH, function () use ($entities): array {
            $documents = [];
            foreach ($entities as $entity) {
                $this->idField($entity);
                $documents[$entity] = $this->read($this->directory, $entity);
            }

            return $documents;
        });
    }

    public function find(string $entity, int $id): ?array
    {
        $idField = $this->idField($entity);
        $records = $this->all($entity);
        $index = $this->recordIndex($records, $idField, $id);

        return $index === null ? null : $records[$index];
    }

    /** Callback atribut menerima snapshot dan dapat mengubah metadata file yang sedang dibuat record-nya. */
    public function create(string $entity, array|Closure $attributes, ?Closure $present = null): array
    {
        $idField = $this->idField($entity);

        return $this->change($entity, function (array &$document, array $documents) use ($entity, $attributes, $idField): array {
            if ($document['next_id'] === PHP_INT_MAX) {
                throw new RuntimeException("Kapasitas ID {$entity} habis.");
            }

            $values = $attributes instanceof Closure ? $attributes($documents, $document) : $attributes;
            $now = Carbon::now('UTC')->toIso8601ZuluString();
            $record = array_replace($values, [
                $idField => $document['next_id']++,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            if ($entity === 'jadwal') {
                $record = array_replace($record, self::EMPTY_EVIDENCE);
                $record['status_pengerjaan'] = StatusPiket::BELUM_DIKERJAKAN;
                $this->validateScheduleWeek($record, $document['records']);
            }

            $record = $this->normalize($entity, $record);
            $document['records'][] = $record;

            return $record;
        }, $present);
    }

    /**
     * Callback menerima record terkini dan snapshot. Kembalikan null untuk membatasi akses.
     */
    public function update(string $entity, int $id, array|Closure $attributes, ?Closure $present = null): ?array
    {
        $idField = $this->idField($entity);

        return $this->change($entity, function (array &$document, array &$documents) use ($entity, $id, $attributes, $idField): ?array {
            $index = $this->recordIndex($document['records'], $idField, $id);
            if ($index === null) {
                return null;
            }

            $record = $document['records'][$index];
            $values = $attributes instanceof Closure ? $attributes($record, $documents) : $attributes;
            if ($values === null) {
                return null;
            }

            $managed = [
                $idField => $id,
                'created_at' => $record['created_at'],
                'updated_at' => Carbon::now('UTC')->toIso8601ZuluString(),
            ];

            if ($entity === 'jadwal') {
                $managed['created_by'] = $record['created_by'];
                $values += ['status_pengerjaan' => StatusPiket::dariJadwal($record)];
            }

            $updated = $this->normalize($entity, array_replace($record, $values, $managed));
            if ($entity === 'jadwal') {
                if ($updated['status_pengerjaan'] === StatusPiket::SELESAI && $record['status_pengerjaan'] !== StatusPiket::SELESAI
                    && ($record['status_pengerjaan'] !== StatusPiket::MENUNGGU_VERIFIKASI || $updated['verified_by'] === null)) {
                    throw new StorageConflictException('Jadwal hanya dapat diselesaikan setelah bukti disetujui.');
                }
                if (array_intersect_key($values, array_flip(['id_penghuni', 'id_tugas', 'tanggal_piket'])) !== []) {
                    $this->validateScheduleWeek($updated, $document['records']);
                }
            }
            if ($entity === 'penghuni') {
                $this->syncResidentName($documents['users']['records'], $updated);
            }

            $document['records'][$index] = $updated;

            return $updated;
        }, $present);
    }

    public function delete(string $entity, int $id, ?Closure $beforeDelete = null): bool
    {
        $idField = $this->idField($entity);

        return $this->change($entity, function (array &$document, array $documents) use ($entity, $id, $idField, $beforeDelete): bool {
            $index = $this->recordIndex($document['records'], $idField, $id);
            if ($index === null) {
                return false;
            }

            if ($entity === 'penghuni' && in_array($id, array_column($documents['users']['records'], 'id_penghuni'), true)) {
                throw new StorageConflictException('Penghuni masih terhubung dengan akun.');
            }
            if (in_array($entity, ['penghuni', 'tugas'], true)
                && in_array($id, array_column($documents['jadwal']['records'], $idField), true)) {
                throw new StorageConflictException("Data {$entity} masih digunakan dalam jadwal piket.");
            }

            $beforeDelete?->__invoke($document['records'][$index]);
            array_splice($document['records'], $index, 1);
            if ($entity === 'penghuni' && isset($document['registration_invites'])) {
                $invites = (array) $document['registration_invites'];
                unset($invites[$id]);
                $document['registration_invites'] = (object) $invites;
            }

            return true;
        });
    }

    public function storeRegistrationInvite(int $idPenghuni, int $expiresAt): string
    {
        return $this->change('penghuni', function (array &$document, array $documents) use ($idPenghuni, $expiresAt): string {
            if ($this->recordIndex($document['records'], 'id_penghuni', $idPenghuni) === null) {
                throw new OutOfBoundsException('Penghuni tidak ditemukan.');
            }

            if (in_array($idPenghuni, array_column($documents['users']['records'], 'id_penghuni'), true)) {
                throw new DomainException('Penghuni sudah memiliki akun.');
            }

            $issued = (array) ($document['issued_invite_hashes'] ?? []);
            for ($attempt = 0; $attempt < 64; $attempt++) {
                $code = RegistrationCode::generate();
                $hash = RegistrationCode::hash($code);
                if (isset($issued[$hash])) {
                    continue;
                }

                $issued[$hash] = true;
                $invites = (array) ($document['registration_invites'] ?? []);
                $invites[$idPenghuni] = ['format' => RegistrationCode::FORMAT, 'hash' => $hash, 'expires_at' => $expiresAt];
                $document['issued_invite_hashes'] = (object) $issued;
                $document['registration_invites'] = (object) $invites;

                return $code;
            }

            throw new StorageConflictException('Kode unik belum dapat dibuat. Silakan coba lagi.');
        });
    }

    public function initializeFromSeeds(string $seedDirectory, Closure $hashPassword): array
    {
        if (! $this->postgres && ! is_dir($this->directory) && ! @mkdir($this->directory, 0700, true) && ! is_dir($this->directory)) {
            throw new RuntimeException('Direktori data aktif tidak dapat dibuat.');
        }

        return $this->withLock(LOCK_EX, function () use ($seedDirectory, $hashPassword): array {
            $documents = [];
            $missing = [];
            foreach (array_keys(self::FIELDS) as $entity) {
                $path = $this->path($this->directory, $entity);
                $exists = $this->postgres
                    ? DB::table('piket_documents')->where('entity', $entity)->exists()
                    : file_exists($path) || is_link($path);
                $documents[$entity] = $this->read($exists ? $this->directory : $seedDirectory, $entity);
                if (! $exists) {
                    $missing[] = $entity;
                }
            }

            $this->validateRelations($documents);
            if (in_array('users', $missing, true)) {
                foreach ($documents['users']['records'] as &$user) {
                    $user['password'] = $hashPassword($user['email']);
                }
                unset($user);
                $this->validateRelations($documents);
            }

            foreach ($missing as $entity) {
                $this->write($entity, $documents[$entity]);
            }

            return $missing;
        });
    }

    /** Impor hanya ke database kosong; validasi dokumen dan relasi sebelum menulis. */
    public function importFromDirectory(string $source, ?string $photoRoot = null): void
    {
        if (! $this->postgres) {
            throw new RuntimeException('Impor PostgreSQL memerlukan PIKET_STORAGE_DRIVER=pgsql.');
        }

        $this->withLock(LOCK_EX, function () use ($source, $photoRoot): void {
            if (DB::table('piket_documents')->exists()) {
                throw new RuntimeException('Database sudah berisi dokumen. Impor dibatalkan.');
            }
            if (DB::table('piket_evidence')->exists()) {
                throw new RuntimeException('Database sudah berisi foto. Impor dibatalkan.');
            }

            $documents = [];
            foreach (array_keys(self::FIELDS) as $entity) {
                $documents[$entity] = $this->read($source, $entity);
            }
            $this->validateRelations($documents);
            foreach ($documents as $entity => $document) {
                $this->write($entity, $document);
            }
            foreach ($documents['jadwal']['records'] as $jadwal) {
                $path = $jadwal['bukti_foto'];
                if ($path !== null) {
                    $this->importPhoto($jadwal['id_jadwal'], $path, $photoRoot);
                }
            }
        });
    }

    private function importPhoto(int $idJadwal, string $path, ?string $photoRoot): void
    {
        if ($photoRoot === null || ! preg_match("#\Abukti-piket/{$idJadwal}/[0-9a-f]{32}\.(jpg|png)\z#", $path, $match)) {
            throw new RuntimeException("Foto jadwal {$idJadwal} tidak dapat diimpor. Berikan --photo-root yang sesuai.");
        }
        $file = rtrim($photoRoot, '/\\').DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $path);
        $size = @filesize($file);
        $image = @getimagesize($file);
        $expectedType = $match[1] === 'jpg' ? IMAGETYPE_JPEG : IMAGETYPE_PNG;
        if ($size === false || $size < 1 || $size > 2097152 || ($image[2] ?? null) !== $expectedType) {
            throw new RuntimeException("Foto jadwal {$idJadwal} tidak valid atau tidak tersedia.");
        }
        $contents = @file_get_contents($file);
        if ($contents === false) {
            throw new RuntimeException("Foto jadwal {$idJadwal} tidak dapat dibaca.");
        }
        DB::insert("INSERT INTO piket_evidence (path, photo) VALUES (?, decode(?, 'hex'))", [$path, bin2hex($contents)]);
    }

    private function change(string $entity, Closure $operation, ?Closure $present = null): mixed
    {
        return $this->withLock(LOCK_EX, function () use ($entity, $operation, $present): mixed {
            if ($this->postgres) {
                $documents = $this->readPostgresDocuments(array_keys(self::FIELDS));
            } else {
                $documents = [];
                foreach (array_keys(self::FIELDS) as $table) {
                    $documents[$table] = $this->read($this->directory, $table);
                }
            }

            $original = $documents;
            $document = $documents[$entity];
            $result = $operation($document, $documents);
            $documents[$entity] = $document;
            $changed = [];
            foreach ($documents as $table => $data) {
                if ($data !== $original[$table]) {
                    $this->validateDocument($table, $data);
                    $changed[$table] = $data;
                }
            }

            if ($changed !== []) {
                $this->validateRelations($documents);
            }

            if ($present !== null && $result !== null) {
                $result = $present($result, array_map(fn (array $data) => $data['records'], $documents));
            }

            $this->writeChanges($changed, $original);

            return $result;
        });
    }

    private function writeChanges(array $changed, array $original): void
    {
        if ($this->postgres) {
            foreach ($changed as $entity => $document) {
                $this->write($entity, $document);
            }
            if (isset($changed['jadwal'])) {
                $before = array_filter(array_column($original['jadwal']['records'], 'bukti_foto'));
                $after = array_filter(array_column($changed['jadwal']['records'], 'bukti_foto'));
                foreach (array_diff($before, $after) as $path) {
                    DB::table('piket_evidence')->where('path', $path)->delete();
                }
            }

            return;
        }

        $written = [];
        try {
            foreach ($changed as $entity => $document) {
                $this->write($entity, $document);
                $written[] = $entity;
            }
        } catch (Throwable $exception) {
            // Perubahan nama dapat melibatkan dua file. Pulihkan file yang sudah ditulis.
            foreach (array_reverse($written) as $entity) {
                $this->write($entity, $original[$entity]);
            }

            throw $exception;
        }
    }

    private function withLock(int $mode, Closure $operation): mixed
    {
        if ($this->postgres) {
            // Semua penulisan memakai kunci eksklusif sampai transaksi selesai.
            return DB::transaction(function () use ($operation): mixed {
                if (DB::table('piket_storage_lock')->where('id', 1)->lockForUpdate()->first() === null) {
                    throw new RuntimeException('Skema PostgreSQL belum diinisialisasi.');
                }

                return $operation();
            });
        }

        if (! is_dir($this->directory)) {
            throw new RuntimeException('Direktori data aktif belum tersedia. Jalankan php artisan piketyuk:initialize-data.');
        }

        $lock = @fopen($this->directory.'/.storage.lock', 'c');
        if ($lock === false) {
            throw new RuntimeException('File pengunci penyimpanan tidak dapat dibuka.');
        }

        try {
            if (! flock($lock, $mode)) {
                throw new RuntimeException('Penyimpanan JSON tidak dapat dikunci.');
            }

            return $operation();
        } finally {
            fclose($lock);
        }
    }

    private function readPostgresDocuments(array $entities): array
    {
        if ($entities === []) {
            return [];
        }

        foreach ($entities as $entity) {
            $this->idField($entity);
        }
        $placeholders = implode(', ', array_fill(0, count($entities), '?'));
        $rows = DB::select("SELECT entity, document::text AS document FROM piket_documents WHERE entity IN ({$placeholders})", $entities);
        $byEntity = [];
        foreach ($rows as $row) {
            $byEntity[$row->entity] = $row->document;
        }

        $documents = [];
        foreach ($entities as $entity) {
            if (! isset($byEntity[$entity])) {
                throw new RuntimeException("Dokumen PostgreSQL tidak ditemukan: {$entity}.");
            }
            $documents[$entity] = $this->decodeDocument($entity, $byEntity[$entity], "PostgreSQL/{$entity}");
        }

        return $documents;
    }

    private function read(string $directory, string $entity): array
    {
        $path = $this->path($directory, $entity);
        $databaseRead = $this->postgres && $directory === $this->directory;
        $databaseDocument = $databaseRead
            ? DB::selectOne('SELECT document::text AS document FROM piket_documents WHERE entity = ?', [$entity])
            : null;
        if (($databaseRead && $databaseDocument === null) || (! $databaseRead && ! is_file($path))) {
            throw new RuntimeException("File JSON tidak ditemukan: {$path}");
        }

        $contents = $databaseRead ? $databaseDocument->document : @file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException("File JSON tidak dapat dibaca: {$path}");
        }

        return $this->decodeDocument($entity, $contents, $path);
    }

    private function decodeDocument(string $entity, string $contents, string $location): array
    {
        try {
            $decoded = json_decode($contents, flags: JSON_THROW_ON_ERROR);
            if (! $decoded instanceof stdClass || ! is_array($decoded->records ?? null)) {
                throw new InvalidArgumentException("Struktur penyimpanan {$entity} tidak valid.");
            }

            $document = (array) $decoded;
            $document['records'] = array_map(
                static function (mixed $record) use ($entity): mixed {
                    if (! $record instanceof stdClass) {
                        return $record;
                    }

                    return (array) $record + ($entity === 'jadwal' ? self::EMPTY_EVIDENCE : []);
                },
                $document['records'],
            );
            $this->validateDocument($entity, $document);
        } catch (JsonException|InvalidArgumentException $exception) {
            $label = str_starts_with($location, 'PostgreSQL/') ? 'Dokumen PostgreSQL tidak valid' : 'File JSON tidak valid';
            throw new RuntimeException("{$label}: {$location}. {$exception->getMessage()}", 0, $exception);
        }

        return $document;
    }

    private function write(string $entity, array $document): void
    {
        $contents = json_encode($document, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n";
        if ($this->postgres) {
            DB::statement(
                'INSERT INTO piket_documents (entity, document) VALUES (?, CAST(? AS jsonb)) ON CONFLICT (entity) DO UPDATE SET document = EXCLUDED.document',
                [$entity, $contents],
            );

            return;
        }

        $temporary = @tempnam($this->directory, '.json-');
        if ($temporary === false) {
            throw new RuntimeException('File JSON sementara tidak dapat dibuat.');
        }

        try {
            // Rename atomik memerlukan file sementara pada filesystem yang sama.
            if (dirname($temporary) !== realpath($this->directory)
                || @file_put_contents($temporary, $contents) !== strlen($contents)
                || ! @rename($temporary, $this->path($this->directory, $entity))) {
                throw new RuntimeException("File {$entity}.json tidak dapat disimpan.");
            }
        } finally {
            if (is_file($temporary)) {
                unlink($temporary);
            }
        }
    }

    private function validateDocument(string $entity, mixed $document): void
    {
        if (! is_array($document) || ! is_int($document['next_id'] ?? null)
            || $document['next_id'] < 1 || ! is_array($document['records'] ?? null)
            || ! array_is_list($document['records'])) {
            throw new InvalidArgumentException("Struktur penyimpanan {$entity} tidak valid.");
        }

        $fields = self::FIELDS[$entity] + ['created_at' => 'string', 'updated_at' => 'string'];
        $idField = $this->idField($entity);
        $ids = [];
        foreach ($document['records'] as $record) {
            if (! is_array($record) || count($record) !== count($fields)) {
                throw new InvalidArgumentException("Atribut record {$entity} tidak sesuai.");
            }

            foreach ($fields as $field => $types) {
                if (! array_key_exists($field, $record) || ! in_array(get_debug_type($record[$field]), explode('|', $types), true)) {
                    throw new InvalidArgumentException("Atribut {$field} pada {$entity} tidak valid.");
                }
            }

            $id = $record[$idField];
            if ($id < 1 || $id >= $document['next_id'] || isset($ids[$id])) {
                throw new InvalidArgumentException("ID atau next_id {$entity} tidak valid.");
            }
            $ids[$id] = true;
        }
    }

    private function validateRelations(array $documents): void
    {
        $penghuniIds = array_column($documents['penghuni']['records'], null, 'id_penghuni');
        $tugasIds = array_column($documents['tugas']['records'], null, 'id_tugas');
        $pengelolaIds = [];
        $emails = [];
        $linkedPenghuni = [];

        foreach ($documents['users']['records'] as $user) {
            $email = $user['email'];
            if ($email === '' || $email !== strtolower(trim($email)) || isset($emails[$email])) {
                throw new InvalidArgumentException('Email akun harus terisi, dinormalisasi, dan unik.');
            }
            $emails[$email] = true;

            if (! is_string($user['password']) || password_get_info($user['password'])['algo'] === null) {
                throw new InvalidArgumentException('Kata sandi akun harus berupa hash yang valid.');
            }

            $idPenghuni = $user['id_penghuni'];
            if ($user['role'] === 'pengelola' && $idPenghuni === null) {
                $pengelolaIds[$user['id_user']] = true;
            } elseif ($user['role'] === 'penghuni' && isset($penghuniIds[$idPenghuni]) && ! isset($linkedPenghuni[$idPenghuni])) {
                $linkedPenghuni[$idPenghuni] = true;
            } else {
                throw new InvalidArgumentException('Relasi akun dengan penghuni tidak valid atau masih digunakan.');
            }
        }

        foreach ($documents['jadwal']['records'] as $jadwal) {
            if (! isset($penghuniIds[$jadwal['id_penghuni']], $tugasIds[$jadwal['id_tugas']], $pengelolaIds[$jadwal['created_by']])) {
                throw new InvalidArgumentException('Relasi jadwal dengan penghuni, tugas, atau pengelola tidak valid atau masih digunakan.');
            }

            $this->validateEvidence($jadwal, $pengelolaIds);
        }
    }

    private function validateEvidence(array $jadwal, array $pengelolaIds): void
    {
        $status = $jadwal['status_pengerjaan'];
        $metadata = array_replace(self::EMPTY_EVIDENCE, array_intersect_key($jadwal, self::EMPTY_EVIDENCE));
        $submitted = $jadwal['bukti_foto'] !== null && $jadwal['submitted_at'] !== null;
        $reviewEmpty = $jadwal['verified_by'] === null && $jadwal['verified_at'] === null && $jadwal['catatan_verifikasi'] === null;
        $reviewed = isset($pengelolaIds[$jadwal['verified_by']]) && $jadwal['verified_at'] !== null;
        // Validasi juga menjaga metadata lama agar foto dan status historis tetap dapat dibaca.
        $valid = match ($status) {
            StatusPiket::BELUM_DIKERJAKAN, 'sedang_dikerjakan' => $metadata === self::EMPTY_EVIDENCE,
            StatusPiket::SELESAI => $metadata === self::EMPTY_EVIDENCE || ($submitted && ($reviewEmpty || $reviewed)),
            StatusPiket::MENUNGGU_VERIFIKASI => $submitted && $reviewEmpty,
            StatusPiket::DITOLAK => $submitted && $reviewed && trim($jadwal['catatan_verifikasi'] ?? '') !== '',
            default => false,
        };

        if (! $valid) {
            throw new InvalidArgumentException('Status atau data bukti piket tidak valid.');
        }
    }

    private function validateScheduleWeek(array $schedule, array $records): void
    {
        $timezone = new DateTimeZone('Asia/Jakarta');
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $schedule['tanggal_piket'] ?? '', $timezone);
        if ($date === false || $date->format('Y-m-d') !== $schedule['tanggal_piket']) {
            throw new InvalidArgumentException('Tanggal piket tidak valid.');
        }

        $week = $date->format('o-W'); // Tahun dan minggu ISO, dengan Senin sebagai hari pertama.
        foreach ($records as $existing) {
            if ($existing['id_jadwal'] === $schedule['id_jadwal'] || $existing['id_penghuni'] !== $schedule['id_penghuni']) {
                continue;
            }

            $existingDate = DateTimeImmutable::createFromFormat('!Y-m-d', $existing['tanggal_piket'], $timezone);
            if ($existingDate !== false && $existingDate->format('o-W') === $week) {
                throw new StorageConflictException($existing['id_tugas'] === $schedule['id_tugas']
                    ? 'Jadwal untuk penghuni, tugas, dan periode tersebut sudah ada.'
                    : 'Penghuni sudah memiliki jadwal piket pada minggu tersebut (Senin–Minggu).');
            }
        }
    }

    private function syncResidentName(array &$users, array $resident): void
    {
        foreach ($users as &$user) {
            if ($user['id_penghuni'] === $resident['id_penghuni'] && $user['nama'] !== $resident['nama_penghuni']) {
                $user['nama'] = $resident['nama_penghuni'];
                $user['updated_at'] = $resident['updated_at'];
                return;
            }
        }
    }

    private function normalize(string $entity, array $record): array
    {
        if ($entity === 'users' && is_string($record['email'] ?? null)) {
            $record['email'] = strtolower(trim($record['email']));
        }

        return $record;
    }

    private function recordIndex(array $records, string $idField, int $id): ?int
    {
        foreach ($records as $index => $record) {
            if ($record[$idField] === $id) {
                return $index;
            }
        }

        return null;
    }

    private function idField(string $entity): string
    {
        if (! isset(self::FIELDS[$entity])) {
            throw new InvalidArgumentException("Entitas JSON tidak dikenal: {$entity}");
        }

        return array_key_first(self::FIELDS[$entity]);
    }

    private function path(string $directory, string $entity): string
    {
        return "{$directory}/{$entity}.json";
    }
}

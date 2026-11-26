<?php

namespace App\Services;

use App\Exceptions\StorageConflictException;
use Closure;
use DateTimeImmutable;
use DateTimeZone;
use DomainException;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use JsonException;
use OutOfBoundsException;
use RuntimeException;
use stdClass;
use Throwable;

class JsonStorageService
{
    public const WORK_STATUSES = ['belum_dikerjakan', 'sedang_dikerjakan'];

    public const SCHEDULE_STATUSES = [...self::WORK_STATUSES, 'menunggu_verifikasi', 'selesai', 'ditolak'];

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

    public function __construct(?string $directory = null)
    {
        $this->directory = $directory ?? storage_path('app/data');
    }

    public function all(string $entity): array
    {
        return $this->snapshot($entity)[$entity];
    }

    public function snapshot(string ...$entities): array
    {
        return array_map(static fn (array $document) => $document['records'], $this->documents(...$entities));
    }

    public function documents(string ...$entities): array
    {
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
                $record['status_pengerjaan'] = 'belum_dikerjakan';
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
            }

            $updated = $this->normalize($entity, array_replace($record, $values, $managed));
            if ($entity === 'jadwal') {
                if ($updated['status_pengerjaan'] === 'selesai' && $record['status_pengerjaan'] !== 'selesai'
                    && ($record['status_pengerjaan'] !== 'menunggu_verifikasi' || $updated['verified_by'] === null)) {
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
        if (! is_dir($this->directory) && ! @mkdir($this->directory, 0700, true) && ! is_dir($this->directory)) {
            throw new RuntimeException('Direktori data aktif tidak dapat dibuat.');
        }

        return $this->withLock(LOCK_EX, function () use ($seedDirectory, $hashPassword): array {
            $documents = [];
            $missing = [];
            foreach (array_keys(self::FIELDS) as $entity) {
                $path = $this->path($this->directory, $entity);
                $exists = file_exists($path) || is_link($path);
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

    private function change(string $entity, Closure $operation, ?Closure $present = null): mixed
    {
        return $this->withLock(LOCK_EX, function () use ($entity, $operation, $present): mixed {
            $documents = [];
            foreach (array_keys(self::FIELDS) as $table) {
                $documents[$table] = $this->read($this->directory, $table);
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

    private function read(string $directory, string $entity): array
    {
        $path = $this->path($directory, $entity);
        if (! is_file($path)) {
            throw new RuntimeException("File JSON tidak ditemukan: {$path}");
        }

        $contents = @file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException("File JSON tidak dapat dibaca: {$path}");
        }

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
            throw new RuntimeException("File JSON tidak valid: {$path}. {$exception->getMessage()}", 0, $exception);
        }

        return $document;
    }

    private function write(string $entity, array $document): void
    {
        $contents = json_encode($document, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n";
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

            if (! in_array($jadwal['status_pengerjaan'], self::SCHEDULE_STATUSES, true)) {
                throw new InvalidArgumentException('Status pengerjaan jadwal tidak valid.');
            }

            $this->validateEvidence($jadwal, $pengelolaIds);
        }
    }

    private function validateEvidence(array $jadwal, array $pengelolaIds): void
    {
        $status = $jadwal['status_pengerjaan'];
        $metadata = array_replace(self::EMPTY_EVIDENCE, array_intersect_key($jadwal, self::EMPTY_EVIDENCE));
        if ($metadata === self::EMPTY_EVIDENCE && in_array($status, [...self::WORK_STATUSES, 'selesai'], true)) {
            return; // Jadwal selesai dari versi lama tetap dapat dibaca.
        }

        $submitted = $jadwal['bukti_foto'] !== null && $jadwal['submitted_at'] !== null;
        $reviewed = isset($pengelolaIds[$jadwal['verified_by']]) && $jadwal['verified_at'] !== null;
        $valid = match ($status) {
            'menunggu_verifikasi' => $submitted && $jadwal['verified_by'] === null
                && $jadwal['verified_at'] === null && $jadwal['catatan_verifikasi'] === null,
            'selesai' => $submitted && $reviewed,
            'ditolak' => $submitted && $reviewed && trim($jadwal['catatan_verifikasi'] ?? '') !== '',
            default => false,
        };

        if (! $valid) {
            throw new InvalidArgumentException('Data verifikasi bukti piket tidak valid.');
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

            if ($existing['id_tugas'] === $schedule['id_tugas'] && $existing['tanggal_piket'] === $schedule['tanggal_piket']) {
                throw new StorageConflictException('Jadwal untuk penghuni, tugas, dan tanggal tersebut sudah ada.');
            }

            $existingDate = DateTimeImmutable::createFromFormat('!Y-m-d', $existing['tanggal_piket'], $timezone);
            if ($existingDate !== false && $existingDate->format('o-W') === $week) {
                throw new StorageConflictException('Penghuni sudah memiliki jadwal piket pada minggu tersebut (Senin–Minggu).');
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

<?php

namespace App\Services;

use Closure;
use DomainException;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use OutOfBoundsException;

class AuthService
{
    private const SESSION_USER_ID = 'piket_user_id';

    public function __construct(private readonly JsonStorageService $storage) {}

    public function withReadSnapshot(Session $session, array $entities, Closure $operation): mixed
    {
        if (! is_int($session->get(self::SESSION_USER_ID))) {
            return $operation();
        }

        return $this->storage->withReadSnapshot(['users', 'penghuni', ...$entities], $operation);
    }

    public function currentUser(Session $session): ?array
    {
        $id = $session->get(self::SESSION_USER_ID);
        if (! is_int($id)) {
            return null;
        }

        $snapshot = $this->storage->snapshot('users', 'penghuni');
        $user = null;
        foreach ($snapshot['users'] as $account) {
            if ($account['id_user'] === $id) {
                $user = $account;
                break;
            }
        }

        return $this->isValidAccount($user, $snapshot['penghuni']) ? $this->publicUser($user) : null;
    }

    public function login(Session $session, string $email, string $password): array
    {
        $user = null;
        $email = strtolower(trim($email));
        $accounts = $this->storage->all('users');
        foreach ($accounts as $account) {
            if ($account['email'] === $email) {
                $user = $account;
                break;
            }
        }

        // Tetap lakukan pemeriksaan hash saat email tidak dikenal.
        $hash = $user['password'] ?? $accounts[0]['password'] ?? null;
        $passwordMatches = $hash !== null && Hash::check($password, $hash);
        abort_unless($passwordMatches && $this->isValidAccount($user), 401, 'Email atau kata sandi salah.');

        $session->regenerate(true);
        $session->put(self::SESSION_USER_ID, $user['id_user']);

        return $this->publicUser($user);
    }

    public function logout(Session $session): void
    {
        $session->invalidate();
        $session->regenerateToken();
    }

    public function register(string $email, string $password, string $code): array
    {
        $email = strtolower(trim($email));
        $passwordHash = Hash::make($password);
        $codeHash = RegistrationCode::hash($code);

        $user = $this->storage->create('users', function (array $documents, array &$usersDocument) use ($email, $passwordHash, $codeHash): array {
            $usedHashes = (array) ($usersDocument['used_invite_hashes'] ?? []);
            $idPenghuni = $this->invitedResident($documents['penghuni'], $usedHashes, $codeHash);
            $users = $documents['users']['records'];
            $names = array_column($documents['penghuni']['records'], 'nama_penghuni', 'id_penghuni');

            if (! isset($names[$idPenghuni]) || in_array($idPenghuni, array_column($users, 'id_penghuni'), true)) {
                throw ValidationException::withMessages(['kode_registrasi' => 'Kode registrasi tidak valid.']);
            }

            if (in_array($email, array_column($users, 'email'), true)) {
                throw ValidationException::withMessages(['email' => 'Email sudah digunakan.']);
            }

            $usedHashes[$codeHash] = true;
            $usersDocument['used_invite_hashes'] = (object) $usedHashes;

            return [
                'id_penghuni' => $idPenghuni,
                'nama' => $names[$idPenghuni],
                'email' => $email,
                'password' => $passwordHash,
                'role' => 'penghuni',
            ];
        });

        return $this->publicUser($user);
    }

    public function issueRegistrationCode(int $idPenghuni): array
    {
        $expiresAt = Carbon::now('UTC')->addDays(7);
        try {
            $code = $this->storage->storeRegistrationInvite($idPenghuni, $expiresAt->getTimestamp());
        } catch (OutOfBoundsException $exception) {
            abort(404, $exception->getMessage());
        } catch (DomainException $exception) {
            abort(409, $exception->getMessage());
        }

        return [
            'kode_registrasi' => $code,
            'kedaluwarsa_pada' => $expiresAt->toIso8601ZuluString(),
        ];
    }

    private function invitedResident(array $penghuni, array $usedHashes, string $codeHash): int
    {
        $now = Carbon::now()->getTimestamp();
        foreach ((array) ($penghuni['registration_invites'] ?? []) as $id => $entry) {
            $invite = (array) $entry;
            if (is_int($id) && RegistrationCode::isActive($invite, $usedHashes, $now) && hash_equals($invite['hash'], $codeHash)) {
                return $id;
            }
        }

        throw ValidationException::withMessages(['kode_registrasi' => 'Kode registrasi tidak valid.']);
    }

    private function isValidAccount(?array $user, ?array $residents = null): bool
    {
        return match ($user['role'] ?? null) {
            'pengelola' => $user['id_penghuni'] === null,
            'penghuni' => is_int($user['id_penghuni']) && ($residents === null
                ? $this->storage->find('penghuni', $user['id_penghuni']) !== null
                : in_array($user['id_penghuni'], array_column($residents, 'id_penghuni'), true)),
            default => false,
        };
    }

    private function publicUser(array $user): array
    {
        return Arr::only($user, ['id_user', 'id_penghuni', 'nama', 'email', 'role', 'created_at', 'updated_at']);
    }
}

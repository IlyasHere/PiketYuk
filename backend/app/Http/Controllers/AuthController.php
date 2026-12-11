<?php

namespace App\Http\Controllers;

use App\Services\AuthService;
use App\Services\RegistrationCode;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController
{
    public function __construct(private readonly AuthService $auth) {}

    public function csrfToken(): JsonResponse
    {
        return $this->respond('Cookie CSRF disiapkan.');
    }

    public function register(Request $request): JsonResponse
    {
        $this->requireGuest($request);
        $data = $this->validate($request, [
            'email' => ['required', 'string', 'max:254', 'email'],
            'password' => ['bail', 'required', 'string', 'min:8', 'confirmed', $this->passwordSize()],
            'kode_registrasi' => ['required', 'string', 'regex:'.RegistrationCode::PATTERN],
            'role' => ['missing'],
            'id_penghuni' => ['missing'],
        ]);

        $user = $this->auth->register($data['email'], $data['password'], $data['kode_registrasi']);

        return $this->respond('Registrasi berhasil. Silakan masuk.', $user, 201);
    }

    public function login(Request $request): JsonResponse
    {
        $this->requireGuest($request);
        $data = $this->validate($request, [
            'email' => ['required', 'string', 'max:254', 'email'],
            'password' => ['bail', 'required', 'string', $this->passwordSize()],
        ]);

        $user = $this->auth->login($request->session(), $data['email'], $data['password']);

        return $this->respond('Berhasil masuk.', $user);
    }

    public function logout(Request $request): JsonResponse
    {
        $this->auth->logout($request->session());

        return $this->respond('Berhasil keluar.');
    }

    public function me(Request $request): JsonResponse
    {
        return $this->respond('Data akun aktif.', $request->attributes->get('piket_user'));
    }

    public function issueRegistrationCode(string $id): JsonResponse
    {
        $idPenghuni = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_if($idPenghuni === false, 404, 'Penghuni tidak ditemukan.');

        return $this->respond('Kode registrasi dibuat.', $this->auth->issueRegistrationCode($idPenghuni));
    }

    private function requireGuest(Request $request): void
    {
        abort_if($this->auth->currentUser($request->session()) !== null, 409, 'Anda sudah masuk.');
    }

    private function validate(Request $request, array $rules): array
    {
        $body = $request->getContent();
        abort_if($request->isJson() && $body !== '' && ! json_validate($body), 400, 'Body JSON tidak valid.');

        return $request->validate($rules, [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal :max karakter.',
            'password.min' => 'Kata sandi minimal :min karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'kode_registrasi.regex' => 'Kode registrasi tidak valid.',
            'missing' => ':attribute ditentukan oleh sistem.',
        ], [
            'email' => 'Email',
            'password' => 'Kata sandi',
            'kode_registrasi' => 'Kode registrasi',
            'role' => 'Role',
            'id_penghuni' => 'ID penghuni',
        ]);
    }

    private function passwordSize(): Closure
    {
        return static function (string $attribute, string $value, Closure $fail): void {
            if (strlen($value) > 72 || str_contains($value, "\0")) {
                $fail('Kata sandi maksimal 72 byte dan tidak boleh mengandung karakter null.');
            }
        };
    }

    private function respond(string $message, ?array $data = null, int $status = 200): JsonResponse
    {
        return response()->json(['message' => $message, 'data' => $data], $status)
            ->header('Cache-Control', 'no-store');
    }
}

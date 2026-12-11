<?php

namespace Tests\Feature;

use App\Services\JsonStorageService;
use App\Services\RegistrationCode;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    private string $temporary;
    private string $password;
    private JsonStorageService $storage;

    protected function setUp(): void
    {
        parent::setUp();

        $this->temporary = sys_get_temp_dir().'/piketyuk-auth-'.bin2hex(random_bytes(8));
        mkdir($this->temporary.'/sessions', 0700, true);
        config([
            'session.driver' => 'file',
            'session.files' => $this->temporary.'/sessions',
            'hashing.bcrypt.rounds' => 4,
        ]);
        // Laravel melewati verifikasi CSRF ketika environment bernilai testing.
        $this->app->instance('env', 'local');

        $this->password = bin2hex(random_bytes(12));
        $this->storage = new JsonStorageService($this->temporary.'/data');
        $this->storage->initializeFromSeeds(storage_path('app/seeds'), fn () => Hash::make($this->password));
        $this->app->instance(JsonStorageService::class, $this->storage);
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->temporary);

        parent::tearDown();
    }

    public static function accounts(): array
    {
        return [
            'pengelola' => ['  PENGELOLA@EXAMPLE.TEST  ', 'pengelola', null],
            'penghuni' => ['rani@example.test', 'penghuni', 1],
        ];
    }

    #[DataProvider('accounts')]
    public function test_login_and_me_use_a_regenerated_file_session(string $email, string $role, ?int $idPenghuni): void
    {
        $cookies = [];
        $bootstrap = $this->send($cookies, 'GET', '/api/csrf-token')->assertOk()->assertJsonPath('data', null);
        $sessionName = config('session.cookie');
        $sessionCookie = $bootstrap->getCookie($sessionName);
        $this->assertTrue($sessionCookie->isHttpOnly());
        $this->assertSame('lax', $sessionCookie->getSameSite());
        $this->assertFalse($bootstrap->getCookie('XSRF-TOKEN')->isHttpOnly());
        $oldSessionId = $sessionCookie->getValue();
        $this->assertFileExists($this->temporary.'/sessions/'.$oldSessionId);

        $login = $this->send($cookies, 'POST', '/api/login', ['email' => $email, 'password' => $this->password])
            ->assertOk()
            ->assertJsonPath('data.role', $role)
            ->assertJsonPath('data.id_penghuni', $idPenghuni)
            ->assertJsonMissingPath('data.password');

        $this->assertNotSame($oldSessionId, $login->getCookie($sessionName)->getValue());
        $this->assertFileDoesNotExist($this->temporary.'/sessions/'.$oldSessionId);

        $this->send($cookies, 'GET', '/api/me')
            ->assertOk()->assertJsonPath('data.email', strtolower(trim($email)))->assertJsonMissingPath('data.password');

        $this->send($cookies, 'POST', '/api/login', ['email' => $email, 'password' => $this->password])
            ->assertStatus(409);
    }

    public function test_incorrect_password_and_guests_are_rejected(): void
    {
        $cookies = [];
        $this->send($cookies, 'GET', '/api/me')->assertUnauthorized();
        $this->send($cookies, 'GET', '/api/csrf-token')->assertOk();

        foreach (['rani@example.test', 'pengelola@example.test'] as $email) {
            $this->send($cookies, 'POST', '/api/login', ['email' => $email, 'password' => 'keliru'])
                ->assertUnauthorized()->assertJsonPath('message', 'Email atau kata sandi salah.');
        }
        $this->send($cookies, 'GET', '/api/me')->assertUnauthorized();
        $this->send($cookies, 'POST', '/api/logout')->assertUnauthorized();
    }

    public function test_resident_cannot_issue_invites(): void
    {
        $cookies = [];
        $this->login($cookies, 'rani@example.test');

        $this->send($cookies, 'POST', '/api/penghuni/2/kode-registrasi')
            ->assertForbidden()->assertJsonPath('message', 'Anda tidak memiliki hak akses.');
    }

    public function test_register_requires_an_invite_and_sets_the_resident_role(): void
    {
        $code = $this->issueCode();

        $cookies = [];
        $this->send($cookies, 'GET', '/api/csrf-token')->assertOk();
        $this->send($cookies, 'POST', '/api/register', $this->registration($code))
            ->assertCreated()->assertJsonPath('data.role', 'penghuni')->assertJsonPath('data.id_penghuni', 2)
            ->assertJsonPath('data.nama', 'Dimas Contoh')->assertJsonMissingPath('data.password');
        $this->send($cookies, 'GET', '/api/me')->assertUnauthorized();

        $account = $this->storage->find('users', 3);
        $this->assertNotSame($this->password, $account['password']);
        $this->assertTrue(Hash::check($this->password, $account['password']));
        $this->send($cookies, 'POST', '/api/register', $this->registration($code, 'akun-kedua@example.test'))
            ->assertUnprocessable()->assertJsonValidationErrors('kode_registrasi');
        $this->send($cookies, 'POST', '/api/login', ['email' => 'dimas@example.test', 'password' => $this->password])
            ->assertOk()->assertJsonPath('data.id_penghuni', 2);
    }

    public function test_register_rejects_duplicate_email_and_account_fields(): void
    {
        $code = $this->issueCode();
        $cookies = [];
        $this->send($cookies, 'GET', '/api/csrf-token')->assertOk();

        $this->send($cookies, 'POST', '/api/register', $this->registration($code, ' RANI@EXAMPLE.TEST '))
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->send($cookies, 'POST', '/api/register', $this->registration($code) + ['role' => 'pengelola'])
            ->assertUnprocessable()->assertJsonValidationErrors('role');
        $this->send($cookies, 'POST', '/api/register', $this->registration($code) + ['id_penghuni' => 1])
            ->assertUnprocessable()->assertJsonValidationErrors('id_penghuni');
        $this->assertCount(2, $this->storage->all('users'));

        $this->send($cookies, 'POST', '/api/register', $this->registration($code))->assertCreated();
    }

    public function test_invites_are_hashed_and_old_expired_or_unknown_codes_fail(): void
    {
        $cookies = [];
        $this->login($cookies, 'pengelola@example.test');
        $url = '/api/penghuni/2/kode-registrasi';
        $first = $this->send($cookies, 'POST', $url)->assertOk()->json('data.kode_registrasi');
        $second = $this->send($cookies, 'POST', $url)->assertOk()->json('data.kode_registrasi');
        $this->assertMatchesRegularExpression('/^PY[ABCDEFGHJKMNPQRSTUVWXYZ2-9]{4}$/', $second);
        $this->send($cookies, 'POST', '/api/penghuni/1/kode-registrasi')->assertStatus(409);
        $this->send($cookies, 'POST', '/api/penghuni/999/kode-registrasi')->assertNotFound();

        $document = file_get_contents($this->temporary.'/data/penghuni.json');
        $this->assertStringContainsString(RegistrationCode::hash($second), $document);
        $this->assertStringNotContainsString(hash('sha256', $second), $document);
        $this->assertStringNotContainsString($first, $document);
        $this->assertStringNotContainsString($second, $document);
        $this->assertNotSame($first, $second);
        $this->send($cookies, 'GET', '/api/penghuni')->assertOk()
            ->assertJsonPath('data.0.status_akun', 'aktif')
            ->assertJsonPath('data.1.status_akun', 'belum_terdaftar')
            ->assertJsonPath('data.1.kode_registrasi_aktif', true)
            ->assertJsonMissingPath('data.1.kode_registrasi')
            ->assertJsonMissingPath('data.1.hash');

        $guest = [];
        $this->send($guest, 'GET', '/api/csrf-token')->assertOk();
        foreach ([$first, $second === 'PY2222' ? 'PY3333' : 'PY2222', bin2hex(random_bytes(32)), 'PYO12L'] as $code) {
            $this->send($guest, 'POST', '/api/register', $this->registration($code))
                ->assertUnprocessable()->assertJsonValidationErrors('kode_registrasi');
        }

        config(['session.lifetime' => 60 * 24 * 9]);
        $this->travel(7)->days();
        $this->send($guest, 'GET', '/api/csrf-token')->assertOk();
        $this->send($guest, 'POST', '/api/register', $this->registration($second))
            ->assertUnprocessable()->assertJsonValidationErrors('kode_registrasi');
        $this->assertCount(2, $this->storage->all('users'));
        $this->send($cookies, 'GET', '/api/penghuni/2')->assertOk()
            ->assertJsonPath('data.kode_registrasi_aktif', false)
            ->assertJsonPath('data.kode_kedaluwarsa_pada', null);
    }

    public function test_code_last_seven_days_and_cannot_be_reused_after_account_removal(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-25 08:00:00', 'UTC'));
        $manager = [];
        $this->login($manager, 'pengelola@example.test');
        $response = $this->send($manager, 'POST', '/api/penghuni/2/kode-registrasi')->assertOk()
            ->assertJsonPath('data.kedaluwarsa_pada', '2026-12-02T08:00:00Z');
        $code = $response->json('data.kode_registrasi');
        $guest = [];
        $this->send($guest, 'GET', '/api/csrf-token')->assertOk();
        $this->send($guest, 'POST', '/api/register', $this->registration(strtolower($code)))->assertCreated();
        $this->send($manager, 'GET', '/api/penghuni/2')->assertOk()
            ->assertJsonPath('data.status_akun', 'aktif')->assertJsonPath('data.kode_registrasi_aktif', false);
        $this->assertTrue($this->storage->delete('users', 3));
        $this->send($guest, 'POST', '/api/register', $this->registration($code, 'baru@example.test'))
            ->assertUnprocessable()->assertJsonValidationErrors('kode_registrasi');
    }

    public function test_invite_issuance_is_rate_limited(): void
    {
        $cookies = [];
        $this->login($cookies, 'pengelola@example.test');
        $codes = [];
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $codes[] = $this->send($cookies, 'POST', '/api/penghuni/2/kode-registrasi')->assertOk()->json('data.kode_registrasi');
        }
        $this->assertCount(10, array_unique($codes));
        $this->send($cookies, 'POST', '/api/penghuni/2/kode-registrasi')->assertStatus(429)->assertHeader('Retry-After');
    }

    public function test_one_invite_only_creates_one_account_across_processes(): void
    {
        $code = $this->issueCode();
        $register = <<<'SCRIPT'
            require 'vendor/autoload.php';
            $app = require 'bootstrap/app.php';
            $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
            config(['hashing.bcrypt.rounds' => 4]);
            $auth = new App\Services\AuthService(new App\Services\JsonStorageService($argv[1]));
            try {
                $auth->register($argv[2], bin2hex(random_bytes(12)), $argv[3]);
                echo 'registered';
            } catch (Illuminate\Validation\ValidationException $exception) {
                echo array_key_first($exception->errors());
            }
            SCRIPT;
        $args = [PHP_BINARY, '-r', $register, $this->temporary.'/data'];
        $env = ['APP_KEY' => config('app.key')];
        $first = new Process([...$args, 'satu@example.test', $code], base_path(), $env);
        $second = new Process([...$args, 'dua@example.test', $code], base_path(), $env);
        $results = [];

        try {
            $first->start();
            $second->start();
            foreach ([$first, $second] as $process) {
                $this->assertSame(0, $process->wait(), $process->getErrorOutput());
                $results[] = $process->getOutput();
            }
        } finally {
            $first->stop();
            $second->stop();
        }

        $this->assertEqualsCanonicalizing(['registered', 'kode_registrasi'], $results);
        $this->assertCount(3, $this->storage->all('users'));
    }

    public function test_csrf_failure_and_logout_prevent_session_reuse(): void
    {
        $cookies = [];
        $this->send($cookies, 'GET', '/api/csrf-token')->assertOk();
        $body = ['email' => 'pengelola@example.test', 'password' => $this->password];
        $this->send($cookies, 'POST', '/api/login', $body, sendToken: false)
            ->assertStatus(419)->assertJsonPath('message', 'Token CSRF tidak valid atau telah kedaluwarsa.');
        $login = $this->send($cookies, 'POST', '/api/login', $body)->assertOk();

        $oldCookies = $cookies;
        $sessionName = config('session.cookie');
        $oldSessionId = $login->getCookie($sessionName)->getValue();
        $this->send($cookies, 'POST', '/api/logout', sendToken: false)->assertStatus(419);
        $this->send($cookies, 'GET', '/api/me')->assertOk();

        $logout = $this->send($cookies, 'POST', '/api/logout')->assertOk()->assertJsonPath('data', null);
        $this->assertNotSame($oldSessionId, $logout->getCookie($sessionName)->getValue());
        $this->assertNotSame($login->getCookie('XSRF-TOKEN')->getValue(), $logout->getCookie('XSRF-TOKEN')->getValue());
        $this->assertFileDoesNotExist($this->temporary.'/sessions/'.$oldSessionId);
        $this->send($cookies, 'GET', '/api/me')->assertUnauthorized();
        $this->send($oldCookies, 'GET', '/api/me')->assertUnauthorized();
    }

    public function test_login_and_registration_have_separate_rate_limits(): void
    {
        $cookies = [];
        $this->send($cookies, 'GET', '/api/csrf-token')->assertOk();

        $login = ['email' => 'rani@example.test', 'password' => 'keliru'];
        $registration = $this->registration('PY2345');
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->send($cookies, 'POST', '/api/login', $login)->assertUnauthorized();
            $this->send($cookies, 'POST', '/api/register', $registration)->assertUnprocessable();
        }

        $this->send($cookies, 'POST', '/api/login', $login)->assertStatus(429)->assertHeader('Retry-After');
        $this->send($cookies, 'POST', '/api/register', $registration)->assertStatus(429)->assertHeader('Retry-After');
    }

    public function test_registration_rate_limits_apply_across_ips(): void
    {
        $this->freezeTime();
        $cookies = [];
        $this->send($cookies, 'GET', '/api/csrf-token')->assertOk();
        $registration = $this->registration('PY2345');

        for ($minute = 0; $minute < 10; $minute++) {
            for ($host = 1; $host <= 6; $host++) {
                $this->withServerVariables(['REMOTE_ADDR' => "192.0.2.{$host}"]);
                for ($attempt = 0; $attempt < 5; $attempt++) {
                    $this->send($cookies, 'POST', '/api/register', $registration)->assertUnprocessable();
                }
            }

            $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.7']);
            $this->send($cookies, 'POST', '/api/register', $registration)
                ->assertStatus(429)->assertHeader('Retry-After', '60');
            $this->travel(1)->minute();
        }

        $this->send($cookies, 'POST', '/api/register', $registration)
            ->assertStatus(429)->assertHeader('Retry-After', (string) (24 * 60 * 60 - 10 * 60));
    }

    private function issueCode(): string
    {
        $cookies = [];
        $this->login($cookies, 'pengelola@example.test');

        return $this->send($cookies, 'POST', '/api/penghuni/2/kode-registrasi')
            ->assertOk()->assertHeader('Cache-Control', 'no-store, private')->json('data.kode_registrasi');
    }

    private function login(array &$cookies, string $email): void
    {
        $this->send($cookies, 'GET', '/api/csrf-token')->assertOk();
        $this->send($cookies, 'POST', '/api/login', ['email' => $email, 'password' => $this->password])->assertOk();
    }

    private function registration(string $code, string $email = 'dimas@example.test'): array
    {
        return [
            'email' => $email,
            'password' => $this->password,
            'password_confirmation' => $this->password,
            'kode_registrasi' => $code,
        ];
    }

    private function send(array &$cookies, string $method, string $url, array $body = [], bool $sendToken = true): TestResponse
    {
        // Setiap request membaca ulang sesi dari file, seperti pada proses HTTP terpisah.
        $this->app->make('session')->forgetDrivers();
        $this->app->forgetInstance('session.store');

        $headers = ['HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'application/json'];
        if ($sendToken && isset($cookies['XSRF-TOKEN'])) {
            $headers['HTTP_X_XSRF_TOKEN'] = $cookies['XSRF-TOKEN'];
        }

        $response = $this->call($method, $url, [], $cookies, [], $headers, json_encode($body, JSON_THROW_ON_ERROR));
        foreach ($response->headers->getCookies() as $cookie) {
            $cookies[$cookie->getName()] = $cookie->getValue();
        }

        return $response;
    }
}

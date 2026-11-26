<?php

namespace App\Http\Controllers;

use App\Services\JsonStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TugasController extends ApiController
{
    public function __construct(private readonly JsonStorageService $storage) {}

    public function index(): JsonResponse
    {
        return $this->respond('Daftar tugas piket.', $this->storage->all('tugas'));
    }

    public function show(string $id): JsonResponse
    {
        $tugas = $this->storage->find('tugas', $this->recordId($id));
        abort_if($tugas === null, 404);

        return $this->respond('Detail tugas piket.', $tugas);
    }

    public function store(Request $request): JsonResponse
    {
        $tugas = $this->storage->create('tugas', $this->attributes($request));

        return $this->respond('Tugas piket berhasil ditambahkan.', $tugas, 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $tugas = $this->storage->update('tugas', $this->recordId($id), fn () => $this->attributes($request));
        abort_if($tugas === null, 404);

        return $this->respond('Tugas piket berhasil diperbarui.', $tugas);
    }

    public function destroy(string $id): JsonResponse
    {
        abort_unless($this->storage->delete('tugas', $this->recordId($id)), 404);

        return $this->respond('Tugas piket berhasil dihapus.');
    }

    private function attributes(Request $request): array
    {
        return $this->payload($request, [
            'nama_tugas' => ['required', 'string', 'max:100'],
            'deskripsi_tugas' => ['required', 'string', 'max:1000'],
            'lokasi_tugas' => ['required', 'string', 'max:100'],
        ], [
            'nama_tugas' => 'Nama tugas',
            'deskripsi_tugas' => 'Deskripsi tugas',
            'lokasi_tugas' => 'Lokasi tugas',
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

abstract class ApiController
{
    protected function payload(Request $request, array $rules, array $labels, bool $strict = false): array
    {
        $body = $request->getContent();
        abort_if($request->isJson() && $body !== '' && ! json_validate($body), 400, 'Body JSON tidak valid.');

        $input = $request->isJson() ? $request->json()->all() : $request->request->all();
        $unknown = array_diff_key($input, $rules);
        if ($strict && $unknown !== []) {
            throw ValidationException::withMessages(array_fill_keys(array_keys($unknown), 'Atribut ini tidak diizinkan.'));
        }

        return Validator::make($input, $rules, [
            'required' => ':attribute wajib diisi.',
            'required_if' => ':attribute wajib diisi untuk keputusan tersebut.',
            'string' => ':attribute harus berupa teks.',
            'max.string' => ':attribute maksimal :max karakter.',
            'integer' => ':attribute harus berupa bilangan bulat.',
            'min.numeric' => ':attribute minimal :min.',
            'regex' => 'Format :attribute tidak valid.',
            'date_format' => ':attribute harus tanggal yang valid dengan format YYYY-MM-DD.',
            'in' => ':attribute tidak valid.',
        ], $labels)->validate();
    }

    protected function recordId(string $id): int
    {
        $value = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_if($value === false, 404);

        return $value;
    }

    protected function respond(string $message, ?array $data = null, int $status = 200): JsonResponse
    {
        return response()->json(['message' => $message, 'data' => $data], $status)
            ->header('Cache-Control', 'no-store');
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanSettingRequest;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class SettingController extends Controller
{
    private const KETERANGAN = [
        'periode_aktif' => 'Periode (tahun) penilaian aktif',
        'kuartal_aktif' => 'Kuartal aktif',
    ];

    public function index(): View
    {
        return view('master-data.setting');
    }

    public function data(): JsonResponse
    {
        $data = Setting::orderBy('key')->get()->map(fn (Setting $s) => [
            'id' => $s->id,
            'key' => $s->key,
            'keterangan' => self::KETERANGAN[$s->key] ?? $s->key,
            'value' => $s->value,
        ]);

        return response()->json(['pesan' => 'berhasil', 'data' => $data]);
    }

    public function update(SimpanSettingRequest $request, Setting $setting): JsonResponse
    {
        $setting->update($request->validated());

        return response()->json(['pesan' => 'berhasil', 'id' => $setting->id]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class AbsensiController extends Controller
{
    public function index(): JsonResponse
    {
        $user = auth()->user();
        $absensis = Absensi::where('user_id', $user->id)
            ->orderBy('tanggal', 'desc')
            ->paginate(10);

        return response()->json([
            'success' => true,
            'data' => [
                'absensis' => $absensis,
                'user' => $user
            ],
            'message' => 'Data absensi berhasil diambil'
        ]);
    }

    public function checkIn(Request $request): JsonResponse
    {
        $user = auth()->user();
        $today = now()->format('Y-m-d');

        $absensi = Absensi::firstOrCreate(
            ['user_id' => $user->id, 'tanggal' => $today],
            ['status' => 'hadir']
        );

        if ($absensi->check_in) {
            return response()->json([
                'success' => false,
                'message' => 'Anda sudah check in hari ini!'
            ], 400);
        }

        $checkInTime = now();
        $absensi->check_in = $checkInTime->format('H:i:s');

        if ($checkInTime->format('H:i') > '09:00') {
            $absensi->status = 'terlambat';
        }

        $absensi->save();

        return response()->json([
            'success' => true,
            'data' => $absensi,
            'message' => 'Check in berhasil!'
        ]);
    }

    public function checkOut(Request $request): JsonResponse
    {
        $user = auth()->user();
        $today = now()->format('Y-m-d');

        $absensi = Absensi::where('user_id', $user->id)
            ->where('tanggal', $today)
            ->first();

        if (!$absensi || !$absensi->check_in) {
            return response()->json([
                'success' => false,
                'message' => 'Anda belum check in hari ini!'
            ], 400);
        }

        if ($absensi->check_out) {
            return response()->json([
                'success' => false,
                'message' => 'Anda sudah check out hari ini!'
            ], 400);
        }

        $absensi->check_out = now()->format('H:i:s');
        $absensi->save();

        return response()->json([
            'success' => true,
            'data' => $absensi,
            'message' => 'Check out berhasil!'
        ]);
    }

    public function create(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Form create absensi',
            'data' => [
                'status_options' => ['hadir', 'terlambat', 'izin', 'sakit', 'alpha']
            ]
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = validator($request->all(), [
            'user_id' => 'required|exists:users,id',
            'tanggal' => 'required|date',
            'check_in' => 'nullable|date_format:H:i',
            'check_out' => 'nullable|date_format:H:i|after:check_in',
            'status' => 'required|in:hadir,terlambat,izin,sakit,alpha',
            'keterangan' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        $absensi = Absensi::create($request->all());

        return response()->json([
            'success' => true,
            'data' => $absensi,
            'message' => 'Data absensi berhasil ditambahkan!'
        ], 201);
    }

    public function edit(Absensi $absensi): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'absensi' => $absensi,
                'status_options' => ['hadir', 'terlambat', 'izin', 'sakit', 'alpha']
            ],
            'message' => 'Data absensi untuk edit'
        ]);
    }

    public function update(Request $request, Absensi $absensi): JsonResponse
    {
        $validator = validator($request->all(), [
            'check_in' => 'nullable|date_format:H:i',
            'check_out' => 'nullable|date_format:H:i|after:check_in',
            'status' => 'required|in:hadir,terlambat,izin,sakit,alpha',
            'keterangan' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        $absensi->update($request->all());

        return response()->json([
            'success' => true,
            'data' => $absensi,
            'message' => 'Data absensi berhasil diperbarui!'
        ]);
    }

    public function destroy(Absensi $absensi): JsonResponse
    {
        $absensi->delete();

        return response()->json([
            'success' => true,
            'message' => 'Data absensi berhasil dihapus!'
        ]);
    }
}
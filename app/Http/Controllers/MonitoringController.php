<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class MonitoringController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Absensi::with('user');

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('tanggal_mulai')) {
            $query->where('tanggal', '>=', $request->tanggal_mulai);
        }

        if ($request->filled('tanggal_selesai')) {
            $query->where('tanggal', '<=', $request->tanggal_selesai);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $absensis = $query->orderBy('tanggal', 'desc')->paginate(20);
        $users = User::all();
        $statusList = Absensi::getStatusList();

        return response()->json([
            'success' => true,
            'data' => [
                'absensis' => $absensis,
                'users' => $users,
                'status_list' => $statusList,
                'filters' => $request->only(['user_id', 'tanggal_mulai', 'tanggal_selesai', 'status'])
            ],
            'message' => 'Data monitoring berhasil diambil'
        ]);
    }

    public function report(Request $request): JsonResponse
    {
        $query = Absensi::with('user');

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('bulan')) {
            $query->whereMonth('tanggal', $request->bulan);
        }

        if ($request->filled('tahun')) {
            $query->whereYear('tanggal', $request->tahun);
        }

        $absensis = $query->orderBy('tanggal', 'desc')->get();
        $users = User::all();

        $reports = [];
        foreach ($users as $user) {
            $userAbsensis = $absensis->where('user_id', $user->id);
            
            $reports[$user->id] = [
                'user' => $user,
                'total_hari' => $userAbsensis->count(),
                'hadir' => $userAbsensis->where('status', 'hadir')->count(),
                'terlambat' => $userAbsensis->where('status', 'terlambat')->count(),
                'izin' => $userAbsensis->where('status', 'izin')->count(),
                'sakit' => $userAbsensis->where('status', 'sakit')->count(),
                'alpha' => $userAbsensis->where('status', 'alpha')->count(),
            ];
        }

        return response()->json([
            'success' => true,
            'data' => [
                'reports' => array_values($reports),
                'users' => $users,
                'filters' => $request->only(['user_id', 'bulan', 'tahun'])
            ],
            'message' => 'Laporan monitoring berhasil diambil'
        ]);
    }

    public function export(Request $request): JsonResponse
    {
        $query = Absensi::with('user');

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('tanggal_mulai')) {
            $query->where('tanggal', '>=', $request->tanggal_mulai);
        }

        if ($request->filled('tanggal_selesai')) {
            $query->where('tanggal', '<=', $request->tanggal_selesai);
        }

        $absensis = $query->orderBy('tanggal', 'desc')->get();

        $exportData = [];
        foreach ($absensis as $absensi) {
            $exportData[] = [
                'nama' => $absensi->user->name,
                'tanggal' => $absensi->tanggal->format('d/m/Y'),
                'check_in' => $absensi->check_in ? $absensi->check_in->format('H:i') : '-',
                'check_out' => $absensi->check_out ? $absensi->check_out->format('H:i') : '-',
                'status' => ucfirst($absensi->status),
                'keterangan' => $absensi->keterangan ?: '-',
            ];
        }

        return response()->json([
            'success' => true,
            'data' => [
                'export_data' => $exportData,
                'total_records' => count($exportData),
                'filters' => $request->only(['user_id', 'tanggal_mulai', 'tanggal_selesai'])
            ],
            'message' => 'Data export berhasil diambil'
        ]);
    }
}
<?php

namespace App\Http\Controllers;

use App\Models\Payroll;
use App\Models\Absensi;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class PayrollController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role:hr,admin')->only(['index', 'daftarAbsensi', 'generate', 'show', 'print']);
    }

    public function index(Request $request): JsonResponse
    {
        $query = Payroll::with('user')->orderBy('periode', 'desc');

        if ($request->filled('periode')) {
            $query->where('periode', $request->periode);
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        $payrolls = $query->paginate(20);
        $users = User::where('role', 'karyawan')->orderBy('name')->get();
        $periods = Payroll::select('periode')->distinct()->orderBy('periode', 'desc')->pluck('periode');

        return response()->json([
            'success' => true,
            'data' => [
                'payrolls' => $payrolls,
                'users' => $users,
                'periods' => $periods,
                'filters' => $request->only(['periode', 'user_id'])
            ],
            'message' => 'Data payroll berhasil diambil'
        ]);
    }

    public function daftarAbsensi(Request $request): JsonResponse
    {
        $query = Absensi::with('user');

        if ($request->filled('periode')) {
            $query->whereRaw("DATE_FORMAT(tanggal, '%Y-%m') = ?", [$request->periode]);
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        $absensis = $query->orderBy('tanggal', 'desc')->paginate(20);
        $users = User::where('role', 'karyawan')->orderBy('name')->get();
        $periods = Absensi::selectRaw("DATE_FORMAT(tanggal, '%Y-%m') as periode")
            ->distinct()
            ->orderBy('periode', 'desc')
            ->pluck('periode');

        return response()->json([
            'success' => true,
            'data' => [
                'absensis' => $absensis,
                'users' => $users,
                'periods' => $periods,
                'filters' => $request->only(['periode', 'user_id'])
            ],
            'message' => 'Daftar absensi untuk payroll berhasil diambil'
        ]);
    }

    public function generate(Request $request): JsonResponse
    {
        if ($request->isMethod('post')) {
            $validator = validator($request->all(), [
                'periode' => 'required|string|regex:/^\d{4}-\d{2}$/',
                'user_ids' => 'required|array|min:1',
                'user_ids.*' => 'exists:users,id'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $validator->errors()
                ], 422);
            }

            $generatedCount = 0;
            $skippedCount = 0;
            $generatedPayrolls = [];

            foreach ($request->user_ids as $userId) {
                $existingPayroll = Payroll::where('user_id', $userId)
                    ->where('periode', $request->periode)
                    ->first();

                if ($existingPayroll) {
                    $skippedCount++;
                    continue;
                }

                $payrollData = Payroll::generatePayrollData($userId, $request->periode);
                $payrollData['user_id'] = $userId;

                $payroll = Payroll::create($payrollData);
                $generatedPayrolls[] = $payroll;
                $generatedCount++;
            }

            $message = "Berhasil generate {$generatedCount} payroll";
            if ($skippedCount > 0) {
                $message .= ". {$skippedCount} payroll sudah ada dan dilewati.";
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'generated_payrolls' => $generatedPayrolls,
                    'generated_count' => $generatedCount,
                    'skipped_count' => $skippedCount
                ],
                'message' => $message
            ]);
        }

        $users = User::where('role', 'karyawan')->orderBy('name')->get();
        $periods = Absensi::selectRaw("DATE_FORMAT(tanggal, '%Y-%m') as periode")
            ->distinct()
            ->orderBy('periode', 'desc')
            ->pluck('periode');

        return response()->json([
            'success' => true,
            'data' => [
                'users' => $users,
                'periods' => $periods
            ],
            'message' => 'Form generate payroll'
        ]);
    }

    public function show(Payroll $payroll): JsonResponse
    {
        $payroll->load('user');
        return response()->json([
            'success' => true,
            'data' => [
                'payroll' => $payroll
            ],
            'message' => 'Detail payroll berhasil diambil'
        ]);
    }

    public function print(Payroll $payroll): JsonResponse
    {
        $payroll->load('user');
        return response()->json([
            'success' => true,
            'data' => [
                'payroll' => $payroll,
                'print_format' => 'slip_gaji'
            ],
            'message' => 'Data payroll untuk print berhasil diambil'
        ]);
    }

    public function destroy(Payroll $payroll): JsonResponse
    {
        $payroll->delete();
        return response()->json([
            'success' => true,
            'message' => 'Payroll berhasil dihapus'
        ]);
    }
}
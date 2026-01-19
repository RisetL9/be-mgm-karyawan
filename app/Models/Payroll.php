<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Payroll extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'periode',
        'hari_kerja',
        'hadir',
        'terlambat',
        'izin',
        'sakit',
        'alpha',
        'gaji_pokok',
        'tunjangan',
        'potongan_terlambat',
        'potongan_alpha',
        'gaji_bersih',
        'keterangan',
    ];

    protected $casts = [
        'gaji_pokok' => 'decimal:2',
        'tunjangan' => 'decimal:2',
        'potongan_terlambat' => 'decimal:2',
        'potongan_alpha' => 'decimal:2',
        'gaji_bersih' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getPeriodeFormattedAttribute()
    {
        $date = \DateTime::createFromFormat('Y-m', $this->periode);
        return $date ? $date->format('F Y') : $this->periode;
    }

    public static function generatePayrollData($userId, $periode)
    {
        $attendanceData = Absensi::where('user_id', $userId)
            ->whereRaw("DATE_FORMAT(tanggal, '%Y-%m') = ?", [$periode])
            ->get();

        $hariKerja = $attendanceData->count();
        $hadir = $attendanceData->where('status', 'hadir')->count();
        $terlambat = $attendanceData->where('status', 'terlambat')->count();
        $izin = $attendanceData->where('status', 'izin')->count();
        $sakit = $attendanceData->where('status', 'sakit')->count();
        $alpha = $attendanceData->where('status', 'alpha')->count();

        // Default salary values (can be moved to user settings or company settings)
        $gajiPokok = 3000000; // Rp 3.000.000
        $tunjangan = 500000;   // Rp 500.000
        $potonganTerlambat = $terlambat * 50000; // Rp 50.000 per late
        $potonganAlpha = $alpha * 100000;         // Rp 100.000 per alpha

        $gajiBersih = $gajiPokok + $tunjangan - $potonganTerlambat - $potonganAlpha;

        return [
            'periode' => $periode,
            'hari_kerja' => $hariKerja,
            'hadir' => $hadir,
            'terlambat' => $terlambat,
            'izin' => $izin,
            'sakit' => $sakit,
            'alpha' => $alpha,
            'gaji_pokok' => $gajiPokok,
            'tunjangan' => $tunjangan,
            'potongan_terlambat' => $potonganTerlambat,
            'potongan_alpha' => $potonganAlpha,
            'gaji_bersih' => $gajiBersih,
        ];
    }

    public static function calculateNetSalary($gajiPokok, $tunjangan, $potonganTerlambat, $potonganAlpha)
    {
        return $gajiPokok + $tunjangan - $potonganTerlambat - $potonganAlpha;
    }
}
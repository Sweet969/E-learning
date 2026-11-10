<?php

namespace App\Services;

use App\Models\JadwalPertemuan;
use App\Models\PolaJadwal;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class JadwalService
{
    /**
     * Map nama hari Bahasa Indonesia ke Carbon dayOfWeek (1 = Monday, ..., 6 = Saturday).
     */
    protected static array $dayMap = [
        'senin'  => Carbon::MONDAY,
        'selasa' => Carbon::TUESDAY,
        'rabu'   => Carbon::WEDNESDAY,
        'kamis'  => Carbon::THURSDAY,
        'jumat'  => Carbon::FRIDAY,
        'sabtu'  => Carbon::SATURDAY,
    ];

    /**
     * Generate jadwal pertemuan berulang mingguan dari sebuah pola jadwal.
     *
     * @param PolaJadwal $pola
     * @return int Jumlah pertemuan yang berhasil digenerate
     */
    public function generateFromPola(PolaJadwal $pola): int
    {
        $targetDay = self::$dayMap[strtolower($pola->hari)] ?? null;
        if ($targetDay === null) {
            return 0;
        }

        $startDate = Carbon::parse($pola->tanggal_mulai);
        $endDate   = Carbon::parse($pola->tanggal_selesai);

        // Cari tanggal pertama yang cocok dengan hari pola
        $currentDate = $startDate->copy();
        if ($currentDate->dayOfWeek !== $targetDay) {
            $currentDate->next($targetDay);
        }

        // Cari nomor pertemuan terakhir untuk pengajaran ini
        $lastPertemuan = JadwalPertemuan::where('pengajaran_id', $pola->pengajaran_id)->max('pertemuan_ke') ?? 0;
        $counter = $lastPertemuan;
        $createdCount = 0;

        DB::transaction(function () use ($pola, $currentDate, $endDate, &$counter, &$createdCount) {
            while ($currentDate->lessThanOrEqualTo($endDate)) {
                $tanggalStr = $currentDate->format('Y-m-d');

                // Cek apakah sudah ada jadwal di tanggal dan pengajaran yang sama
                $exists = JadwalPertemuan::where('pengajaran_id', $pola->pengajaran_id)
                    ->whereDate('tanggal', $tanggalStr)
                    ->exists();

                if (!$exists) {
                    $counter++;
                    JadwalPertemuan::create([
                        'pengajaran_id' => $pola->pengajaran_id,
                        'pertemuan_ke'  => $counter,
                        'tanggal'       => $tanggalStr,
                        'jam_mulai'     => $pola->jam_mulai,
                        'jam_selesai'   => $pola->jam_selesai,
                        'topik'         => "Pertemuan {$counter}",
                        'is_generated'  => true,
                    ]);
                    $createdCount++;
                }

                // Maju 1 minggu
                $currentDate->addWeek();
            }
        });

        return $createdCount;
    }
}

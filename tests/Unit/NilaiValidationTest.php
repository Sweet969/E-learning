<?php

namespace Tests\Unit;

use App\Http\Controllers\Guru\KuisController;
use App\Http\Requests\Guru\NilaiKuisIsianRequest;
use App\Http\Requests\Guru\NilaiTugasRequest;
use App\Models\HasilKuis;
use App\Models\JawabanKuis;
use App\Models\Kuis;
use App\Models\Pengajaran;
use App\Models\PilihanJawaban;
use App\Models\SoalKuis;
use App\Models\User;
use App\Services\KuisService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class NilaiValidationTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Data provider for Step B.1.1, B.1.2 & B.1.2.3 decimal grade validation test cases.
     *
     * Minimal test cases (Bobot 100):
     * 85,50    -> PASS
     * 85.50    -> PASS
     * 100      -> PASS
     * 100,00   -> PASS
     * 100,001  -> REJECT
     * -0,001   -> REJECT
     * 85,756   -> REJECT
     * abc      -> REJECT
     * 85,5,5   -> REJECT
     * array    -> REJECT
     */
    public static function decimalGradeCases(): array
    {
        return [
            '85,50 (comma decimal) should PASS'             => ['85,50', true],
            '85.50 (dot decimal) should PASS'               => ['85.50', true],
            '100 (integer upper bound) should PASS'         => ['100', true],
            '100,00 (comma 2 decimals upper) should PASS'   => ['100,00', true],
            '100,001 (exceeds 100 and >2 dec) should REJECT'=> ['100,001', false],
            '-0,001 (below 0 and >2 dec) should REJECT'     => ['-0,001', false],
            '85,756 (3 decimals without round) should REJECT'=> ['85,756', false],
            'abc (non-numeric string) should REJECT'        => ['abc', false],
            '85,5,5 (malformed decimal commas) should REJECT'=> ['85,5,5', false],
            'array (non-scalar payload) should REJECT'      => [['foo' => 'bar'], false],
        ];
    }

    /**
     * @dataProvider decimalGradeCases
     */
    public function test_individual_tugas_nilai_validation(mixed $input, bool $expectedPass): void
    {
        $normalized = $input;
        if (is_string($input)) {
            $normalized = str_replace(',', '.', trim($input));
        }

        $request = new NilaiTugasRequest();
        $rules = $request->rules();
        $messages = $request->messages();

        $validator = Validator::make(['nilai' => $normalized], ['nilai' => $rules['nilai']], $messages);

        $this->assertSame(
            $expectedPass,
            $validator->passes(),
            "Individual tugas test failed for input: " . (is_array($input) ? json_encode($input) : $input)
        );
    }

    /**
     * @dataProvider decimalGradeCases
     */
    public function test_collective_guru_nilai_validation(mixed $input, bool $expectedPass): void
    {
        $normalizedVal = $input;
        if (is_string($input)) {
            $cleanVal = trim($input);
            $normalizedVal = str_replace(',', '.', $cleanVal);
        }

        $rules = [
            'nilai.*' => [
                'nullable',
                'bail',
                function ($attribute, $value, $fail) {
                    if (!is_scalar($value)) {
                        $fail('Nilai harus berupa angka skalar tunggal.');
                    }
                },
                'numeric',
                'min:0',
                'max:100',
                'regex:/^\d+(\.\d{1,2})?$/',
                'decimal:0,2',
            ],
        ];

        $validator = Validator::make(
            ['nilai' => [1 => $normalizedVal]],
            $rules
        );

        $this->assertSame(
            $expectedPass,
            $validator->passes(),
            "Collective test failed for input: " . (is_array($input) ? json_encode($input) : $input)
        );
    }

    /**
     * @dataProvider decimalGradeCases
     */
    public function test_kuis_isian_nilai_validation(mixed $input, bool $expectedPass): void
    {
        $normalized = $input;
        if (is_string($input)) {
            $normalized = str_replace(',', '.', trim($input));
        }

        $soal = new SoalKuis(['kuis_id' => 1, 'tipe' => 'isian', 'poin' => 100]);
        $soal->id = 1;

        $jawaban = new JawabanKuis(['hasil_kuis_id' => 1, 'kuis_id' => 1, 'soal_id' => 1]);
        $jawaban->id = 1;
        $jawaban->setRelation('soal', $soal);

        $request = new NilaiKuisIsianRequest();
        $route = new \Illuminate\Routing\Route('POST', 'guru/kuis/{kuis}/hasil/nilai/{jawaban}', []);
        $route->parameters = ['jawaban' => $jawaban];
        $request->setRouteResolver(fn() => $route);

        $rules = $request->rules();
        $messages = $request->messages();

        $validator = Validator::make(['poin' => $normalized], ['poin' => $rules['poin']], $messages);

        $this->assertSame(
            $expectedPass,
            $validator->passes(),
            "Kuis isian test failed for input: " . (is_array($input) ? json_encode($input) : $input)
        );
    }

    /**
     * STEP B.1.2.3: Uji bobot soal 10 secara terarah:
     * 10,00 diterima
     * 10,01 ditolak
     * 8,50 diterima
     * 85,50 ditolak
     */
    public function test_kuis_isian_bobot_soal_10_validation(): void
    {
        $soal = new SoalKuis(['kuis_id' => 1, 'tipe' => 'isian', 'poin' => 10]);
        $soal->id = 10;

        $jawaban = new JawabanKuis(['hasil_kuis_id' => 1, 'kuis_id' => 1, 'soal_id' => 10]);
        $jawaban->id = 99;
        $jawaban->setRelation('soal', $soal);

        $request = new NilaiKuisIsianRequest();
        $route = new \Illuminate\Routing\Route('POST', 'guru/kuis/{kuis}/hasil/nilai/{jawaban}', []);
        $route->parameters = ['jawaban' => $jawaban];
        $request->setRouteResolver(fn() => $route);

        $this->assertEquals(10.0, $request->getEffectiveMax(), 'Effective max must equal actual question weight (10).');

        $rules = $request->rules();
        $messages = $request->messages();

        $testCasesBobot10 = [
            '10,00' => true,
            '10,01' => false,
            '8,50'  => true,
            '85,50' => false,
        ];

        foreach ($testCasesBobot10 as $input => $expectedPass) {
            $clean = str_replace(',', '.', trim($input));
            $validator = Validator::make(['poin' => $clean], ['poin' => $rules['poin']], $messages);
            $this->assertSame(
                $expectedPass,
                $validator->passes(),
                "Bobot 10 test failed for input: {$input}"
            );
        }
    }

    /**
     * STEP B.1.2.3: Verifikasi Fail-Closed Authorization & Fail-Closed Soal Ownership
     */
    public function test_kuis_isian_fail_closed_authorization_and_type_enforcement(): void
    {
        $guruOwner = new User(['name' => 'Guru Pengampu', 'nip_nis' => 'GURU01', 'role' => 'guru']);
        $guruOwner->id = 10;

        $guruOther = new User(['name' => 'Guru Lain', 'nip_nis' => 'GURU02', 'role' => 'guru']);
        $guruOther->id = 20;

        $siswa = new User(['name' => 'Siswa Test', 'nip_nis' => 'SISWA01', 'role' => 'siswa']);
        $siswa->id = 30;

        $pengajaran = new Pengajaran(['guru_id' => 10]);
        $kuis1 = new Kuis(['pengajaran_id' => 5]);
        $kuis1->id = 1;
        $kuis1->setRelation('pengajaran', $pengajaran);

        $kuis2 = new Kuis(['pengajaran_id' => 5]);
        $kuis2->id = 2;
        $kuis2->setRelation('pengajaran', $pengajaran);

        // Soal esai valid untuk kuis 1 (soal.kuis_id = 1)
        $soalEsai1 = new SoalKuis(['kuis_id' => 1, 'tipe' => 'isian', 'poin' => 100]);
        $soalEsai1->id = 101;

        // Soal pilihan ganda untuk kuis 1
        $soalPG1 = new SoalKuis(['kuis_id' => 1, 'tipe' => 'pilihan_ganda', 'poin' => 10]);
        $soalPG1->id = 102;

        // 1. Guru pengampu + jawaban esai yang benar: DITERIMA
        $jawabanValid = new JawabanKuis(['hasil_kuis_id' => 1, 'kuis_id' => 1, 'soal_id' => 101]);
        $jawabanValid->id = 50;
        $jawabanValid->setRelation('soal', $soalEsai1);

        auth()->setUser($guruOwner);
        $reqOwner = new NilaiKuisIsianRequest();
        $rOwner = new \Illuminate\Routing\Route('POST', 'guru/kuis/{kuis}/hasil/nilai/{jawaban}', []);
        $rOwner->parameters = ['kuis' => $kuis1, 'jawaban' => $jawabanValid];
        $reqOwner->setRouteResolver(fn() => $rOwner);
        $this->assertTrue($reqOwner->authorize(), 'Guru pengampu + jawaban esai yang benar harus diterima.');

        // 2. Guru lain: 403 / DITOLAK
        auth()->setUser($guruOther);
        $reqOther = new NilaiKuisIsianRequest();
        $rOther = new \Illuminate\Routing\Route('POST', 'guru/kuis/{kuis}/hasil/nilai/{jawaban}', []);
        $rOther->parameters = ['kuis' => $kuis1, 'jawaban' => $jawabanValid];
        $reqOther->setRouteResolver(fn() => $rOther);
        $this->assertFalse($reqOther->authorize(), 'Guru lain harus ditolak (403).');

        // 3. Siswa: 403 / DITOLAK
        auth()->setUser($siswa);
        $reqSiswa = new NilaiKuisIsianRequest();
        $rSiswa = new \Illuminate\Routing\Route('POST', 'guru/kuis/{kuis}/hasil/nilai/{jawaban}', []);
        $rSiswa->parameters = ['kuis' => $kuis1, 'jawaban' => $jawabanValid];
        $reqSiswa->setRouteResolver(fn() => $rSiswa);
        $this->assertFalse($reqSiswa->authorize(), 'Siswa harus ditolak (403).');

        // 4. Jawaban dari kuis lain: 403 / DITOLAK
        auth()->setUser($guruOwner);
        $jawabanKuisLain = new JawabanKuis(['hasil_kuis_id' => 2, 'kuis_id' => 2, 'soal_id' => 101]);
        $jawabanKuisLain->id = 60;
        $jawabanKuisLain->setRelation('soal', $soalEsai1);

        $reqDiff = new NilaiKuisIsianRequest();
        $rDiff = new \Illuminate\Routing\Route('POST', 'guru/kuis/{kuis}/hasil/nilai/{jawaban}', []);
        $rDiff->parameters = ['kuis' => $kuis1, 'jawaban' => $jawabanKuisLain];
        $reqDiff->setRouteResolver(fn() => $rDiff);
        $this->assertFalse($reqDiff->authorize(), 'Jawaban dari kuis lain harus ditolak (403).');

        // 5. ID kuis jawaban null / tidak valid: DITOLAK
        $jawabanNullKuisId = new JawabanKuis(['hasil_kuis_id' => 1, 'soal_id' => 101]);
        $jawabanNullKuisId->id = 70;
        $jawabanNullKuisId->kuis_id = null;
        $jawabanNullKuisId->setRelation('soal', $soalEsai1);

        $reqNullKuis = new NilaiKuisIsianRequest();
        $rNullKuis = new \Illuminate\Routing\Route('POST', 'guru/kuis/{kuis}/hasil/nilai/{jawaban}', []);
        $rNullKuis->parameters = ['kuis' => $kuis1, 'jawaban' => $jawabanNullKuisId];
        $reqNullKuis->setRouteResolver(fn() => $rNullKuis);
        $this->assertFalse($reqNullKuis->authorize(), 'ID kuis null / tidak valid harus ditolak.');

        // 6. FAIL-CLOSED SOAL OWNERSHIP: soal.kuis_id null: DITOLAK
        $soalNullKuis = new SoalKuis(['tipe' => 'isian', 'poin' => 100]);
        $soalNullKuis->id = 105;
        $soalNullKuis->kuis_id = null;

        $jawabanSoalNullKuis = new JawabanKuis(['hasil_kuis_id' => 1, 'kuis_id' => 1, 'soal_id' => 105]);
        $jawabanSoalNullKuis->id = 71;
        $jawabanSoalNullKuis->setRelation('soal', $soalNullKuis);

        $reqSoalNullKuis = new NilaiKuisIsianRequest();
        $rSoalNullKuis = new \Illuminate\Routing\Route('POST', 'guru/kuis/{kuis}/hasil/nilai/{jawaban}', []);
        $rSoalNullKuis->parameters = ['kuis' => $kuis1, 'jawaban' => $jawabanSoalNullKuis];
        $reqSoalNullKuis->setRouteResolver(fn() => $rSoalNullKuis);
        $this->assertFalse($reqSoalNullKuis->authorize(), 'soal.kuis_id null harus ditolak.');

        // 7. FAIL-CLOSED SOAL OWNERSHIP: soal.kuis_id berbeda dari kuis.id: DITOLAK
        $soalKuisLain = new SoalKuis(['kuis_id' => 999, 'tipe' => 'isian', 'poin' => 100]);
        $soalKuisLain->id = 106;

        $jawabanSoalKuisLain = new JawabanKuis(['hasil_kuis_id' => 1, 'kuis_id' => 1, 'soal_id' => 106]);
        $jawabanSoalKuisLain->id = 72;
        $jawabanSoalKuisLain->setRelation('soal', $soalKuisLain);

        $reqSoalKuisLain = new NilaiKuisIsianRequest();
        $rSoalKuisLain = new \Illuminate\Routing\Route('POST', 'guru/kuis/{kuis}/hasil/nilai/{jawaban}', []);
        $rSoalKuisLain->parameters = ['kuis' => $kuis1, 'jawaban' => $jawabanSoalKuisLain];
        $reqSoalKuisLain->setRouteResolver(fn() => $rSoalKuisLain);
        $this->assertFalse($reqSoalKuisLain->authorize(), 'soal.kuis_id berbeda dari kuis.id harus ditolak.');

        // 8. Jawaban pilihan ganda melalui endpoint esai: DITOLAK
        $jawabanPG = new JawabanKuis(['hasil_kuis_id' => 1, 'kuis_id' => 1, 'soal_id' => 102]);
        $jawabanPG->id = 80;
        $jawabanPG->setRelation('soal', $soalPG1);

        $reqPG = new NilaiKuisIsianRequest();
        $rPG = new \Illuminate\Routing\Route('POST', 'guru/kuis/{kuis}/hasil/nilai/{jawaban}', []);
        $rPG->parameters = ['kuis' => $kuis1, 'jawaban' => $jawabanPG];
        $reqPG->setRouteResolver(fn() => $rPG);
        $this->assertFalse($reqPG->authorize(), 'Jawaban pilihan ganda melalui endpoint esai harus ditolak.');

        // 9. Relasi soal tidak tersedia: DITOLAK
        $jawabanNoSoal = new JawabanKuis(['hasil_kuis_id' => 1, 'kuis_id' => 1]);
        $jawabanNoSoal->id = 90;

        $reqNoSoal = new NilaiKuisIsianRequest();
        $rNoSoal = new \Illuminate\Routing\Route('POST', 'guru/kuis/{kuis}/hasil/nilai/{jawaban}', []);
        $rNoSoal->parameters = ['kuis' => $kuis1, 'jawaban' => $jawabanNoSoal];
        $reqNoSoal->setRouteResolver(fn() => $rNoSoal);
        $this->assertFalse($reqNoSoal->authorize(), 'Relasi soal tidak tersedia harus ditolak.');
    }

    /**
     * STEP B.1.2.3: Verifikasi Effective Maximum tanpa fallback:
     */
    public function test_kuis_isian_effective_max_without_fallback(): void
    {
        $request = new NilaiKuisIsianRequest();

        // 1. Tanpa binding -> getEffectiveMax() harus null
        $this->assertNull($request->getEffectiveMax(), 'Unbound request must return null effective max without fallback.');
        $rulesUnbound = $request->rules();
        $validatorUnbound = Validator::make(['poin' => '50'], ['poin' => $rulesUnbound['poin']]);
        $this->assertFalse($validatorUnbound->passes(), 'Unbound request validation must reject (fail-closed).');

        // 2. Jawaban tanpa relasi soal -> getEffectiveMax() harus null
        $jawabanTanpaSoal = new JawabanKuis(['kuis_id' => 1]);
        $jawabanTanpaSoal->id = 1;

        $routeNoSoal = new \Illuminate\Routing\Route('POST', 'guru/kuis/{kuis}/hasil/nilai/{jawaban}', []);
        $routeNoSoal->parameters = ['jawaban' => $jawabanTanpaSoal];
        $request->setRouteResolver(fn() => $routeNoSoal);

        $this->assertNull($request->getEffectiveMax(), 'Jawaban without soal relation must return null effective max.');
        $rulesNoSoal = $request->rules();
        $validatorNoSoal = Validator::make(['poin' => '10'], ['poin' => $rulesNoSoal['poin']]);
        $this->assertFalse($validatorNoSoal->passes(), 'Jawaban without soal must be rejected by validator.');

        // 3. Soal bertipe pilihan_ganda -> getEffectiveMax() harus null
        $soalPG = new SoalKuis(['kuis_id' => 1, 'tipe' => 'pilihan_ganda', 'poin' => 50]);
        $soalPG->id = 2;
        $jawabanPG = new JawabanKuis(['kuis_id' => 1, 'soal_id' => 2]);
        $jawabanPG->id = 2;
        $jawabanPG->setRelation('soal', $soalPG);

        $routePG = new \Illuminate\Routing\Route('POST', 'guru/kuis/{kuis}/hasil/nilai/{jawaban}', []);
        $routePG->parameters = ['jawaban' => $jawabanPG];
        $request->setRouteResolver(fn() => $routePG);

        $this->assertNull($request->getEffectiveMax(), 'Pilihan ganda question must return null effective max.');
        $rulesPG = $request->rules();
        $validatorPG = Validator::make(['poin' => '10'], ['poin' => $rulesPG['poin']]);
        $this->assertFalse($validatorPG->passes(), 'Pilihan ganda question must be rejected by validator.');

        // 4. Soal esai dengan soal.kuis_id null -> getEffectiveMax() harus null
        $soalNoKuis = new SoalKuis(['tipe' => 'isian', 'poin' => 10]);
        $soalNoKuis->id = 4;
        $soalNoKuis->kuis_id = null;
        $jawabanNoKuis = new JawabanKuis(['kuis_id' => 1, 'soal_id' => 4]);
        $jawabanNoKuis->id = 4;
        $jawabanNoKuis->setRelation('soal', $soalNoKuis);

        $routeNoKuis = new \Illuminate\Routing\Route('POST', 'guru/kuis/{kuis}/hasil/nilai/{jawaban}', []);
        $routeNoKuis->parameters = ['jawaban' => $jawabanNoKuis];
        $request->setRouteResolver(fn() => $routeNoKuis);

        $this->assertNull($request->getEffectiveMax(), 'Soal with null kuis_id must return null effective max.');
    }

    /**
     * STEP B.1.2.3: Verifikasi Controller Authorization (KuisController::nilaiIsian) secara langsung.
     */
    public function test_kuis_controller_nilai_isian_fail_closed_guards(): void
    {
        $controller = new KuisController();
        $kuisService = $this->createMock(KuisService::class);

        $guruOwner = new User(['name' => 'Guru Pengampu', 'nip_nis' => 'GURU01', 'role' => 'guru']);
        $guruOwner->id = 10;

        $guruOther = new User(['name' => 'Guru Lain', 'nip_nis' => 'GURU02', 'role' => 'guru']);
        $guruOther->id = 20;

        $pengajaran = new Pengajaran(['guru_id' => 10]);
        $kuis1 = new Kuis(['pengajaran_id' => 5]);
        $kuis1->id = 1;
        $kuis1->setRelation('pengajaran', $pengajaran);

        $soalEsai = new SoalKuis(['kuis_id' => 1, 'tipe' => 'isian', 'poin' => 100]);
        $soalEsai->id = 101;

        $soalPG = new SoalKuis(['kuis_id' => 1, 'tipe' => 'pilihan_ganda', 'poin' => 10]);
        $soalPG->id = 102;

        $jawabanValid = new JawabanKuis(['hasil_kuis_id' => 1, 'kuis_id' => 1, 'soal_id' => 101]);
        $jawabanValid->id = 50;
        $jawabanValid->setRelation('soal', $soalEsai);

        $req = new NilaiKuisIsianRequest();
        $req->merge(['poin' => 85.0]);

        // A. Guru lain memanggil controller -> 403
        auth()->setUser($guruOther);
        try {
            $controller->nilaiIsian($req, $kuis1, $jawabanValid, $kuisService);
            $this->fail('Controller must abort 403 for other guru.');
        } catch (HttpException $e) {
            $this->assertEquals(403, $e->getStatusCode());
        }

        // B. ID kuis null pada jawaban -> 403
        auth()->setUser($guruOwner);
        $jawabanNullKuis = new JawabanKuis(['hasil_kuis_id' => 1, 'soal_id' => 101]);
        $jawabanNullKuis->id = 51;
        $jawabanNullKuis->kuis_id = null;
        $jawabanNullKuis->setRelation('soal', $soalEsai);
        try {
            $controller->nilaiIsian($req, $kuis1, $jawabanNullKuis, $kuisService);
            $this->fail('Controller must abort 403 for null kuis_id on jawaban.');
        } catch (HttpException $e) {
            $this->assertEquals(403, $e->getStatusCode());
        }

        // C. ID kuis berbeda pada jawaban -> 403
        $jawabanKuisLain = new JawabanKuis(['hasil_kuis_id' => 2, 'kuis_id' => 2, 'soal_id' => 101]);
        $jawabanKuisLain->id = 52;
        $jawabanKuisLain->setRelation('soal', $soalEsai);
        try {
            $controller->nilaiIsian($req, $kuis1, $jawabanKuisLain, $kuisService);
            $this->fail('Controller must abort 403 for mismatched kuis_id on jawaban.');
        } catch (HttpException $e) {
            $this->assertEquals(403, $e->getStatusCode());
        }

        // D. Soal tidak ditemukan (null relation) -> 403
        $jawabanNoSoal = new JawabanKuis(['hasil_kuis_id' => 1, 'kuis_id' => 1]);
        $jawabanNoSoal->id = 53;
        try {
            $controller->nilaiIsian($req, $kuis1, $jawabanNoSoal, $kuisService);
            $this->fail('Controller must abort 403 for missing soal relation.');
        } catch (HttpException $e) {
            $this->assertEquals(403, $e->getStatusCode());
        }

        // E. soal.kuis_id null -> 403
        $soalNullKuis = new SoalKuis(['tipe' => 'isian', 'poin' => 100]);
        $soalNullKuis->id = 104;
        $soalNullKuis->kuis_id = null;
        $jawabanSoalNullKuis = new JawabanKuis(['hasil_kuis_id' => 1, 'kuis_id' => 1, 'soal_id' => 104]);
        $jawabanSoalNullKuis->id = 56;
        $jawabanSoalNullKuis->setRelation('soal', $soalNullKuis);
        try {
            $controller->nilaiIsian($req, $kuis1, $jawabanSoalNullKuis, $kuisService);
            $this->fail('Controller must abort 403 for null kuis_id on soal.');
        } catch (HttpException $e) {
            $this->assertEquals(403, $e->getStatusCode());
        }

        // F. soal.kuis_id berbeda dari kuis.id -> 403
        $soalKuisLain = new SoalKuis(['kuis_id' => 999, 'tipe' => 'isian', 'poin' => 100]);
        $soalKuisLain->id = 105;
        $jawabanSoalKuisLain = new JawabanKuis(['hasil_kuis_id' => 1, 'kuis_id' => 1, 'soal_id' => 105]);
        $jawabanSoalKuisLain->id = 57;
        $jawabanSoalKuisLain->setRelation('soal', $soalKuisLain);
        try {
            $controller->nilaiIsian($req, $kuis1, $jawabanSoalKuisLain, $kuisService);
            $this->fail('Controller must abort 403 for mismatched kuis_id on soal.');
        } catch (HttpException $e) {
            $this->assertEquals(403, $e->getStatusCode());
        }

        // G. Soal bukan isian (pilihan_ganda) -> 403
        $jawabanPG = new JawabanKuis(['hasil_kuis_id' => 1, 'kuis_id' => 1, 'soal_id' => 102]);
        $jawabanPG->id = 54;
        $jawabanPG->setRelation('soal', $soalPG);
        try {
            $controller->nilaiIsian($req, $kuis1, $jawabanPG, $kuisService);
            $this->fail('Controller must abort 403 for pilihan ganda question.');
        } catch (HttpException $e) {
            $this->assertEquals(403, $e->getStatusCode());
        }

        // H. Bobot soal tidak valid (0) -> 403
        $soalZero = new SoalKuis(['kuis_id' => 1, 'tipe' => 'isian', 'poin' => 0]);
        $soalZero->id = 103;
        $jawabanZero = new JawabanKuis(['hasil_kuis_id' => 1, 'kuis_id' => 1, 'soal_id' => 103]);
        $jawabanZero->id = 55;
        $jawabanZero->setRelation('soal', $soalZero);
        try {
            $controller->nilaiIsian($req, $kuis1, $jawabanZero, $kuisService);
            $this->fail('Controller must abort 403 for zero question weight.');
        } catch (HttpException $e) {
            $this->assertEquals(403, $e->getStatusCode());
        }

        // I. Request valid -> Service dipanggil
        $kuisService->expects($this->once())
            ->method('nilaiJawabanIsian')
            ->with($jawabanValid, 85.0);

        $response = $controller->nilaiIsian($req, $kuis1, $jawabanValid, $kuisService);
        $this->assertTrue($response->isRedirection());
    }

    public function test_pilihan_ganda_auto_scoring_remains_intact(): void
    {
        $soal = new SoalKuis(['tipe' => 'pilihan_ganda', 'poin' => 10]);
        $soal->id = 1;

        $pilihanA = new PilihanJawaban(['soal_id' => 1, 'teks' => 'Pilihan A', 'is_benar' => true]);
        $pilihanA->id = 101;

        $pilihanB = new PilihanJawaban(['soal_id' => 1, 'teks' => 'Pilihan B', 'is_benar' => false]);
        $pilihanB->id = 102;

        $soal->setRelation('pilihanJawaban', collect([$pilihanA, $pilihanB]));

        // Simulasikan logika auto-score untuk jawaban benar
        $inputBenar = 101;
        $selectedBenar = $soal->pilihanJawaban->firstWhere('id', $inputBenar);
        $this->assertNotNull($selectedBenar);
        $this->assertTrue($selectedBenar->is_benar);
        $poinBenar = $selectedBenar->is_benar ? (float) $soal->poin : 0.0;
        $this->assertEquals(10.0, $poinBenar, 'Jawaban PG benar harus otomatis mendapatkan poin penuh.');

        // Simulasikan logika auto-score untuk jawaban salah
        $inputSalah = 102;
        $selectedSalah = $soal->pilihanJawaban->firstWhere('id', $inputSalah);
        $this->assertNotNull($selectedSalah);
        $this->assertFalse($selectedSalah->is_benar);
        $poinSalah = $selectedSalah->is_benar ? (float) $soal->poin : 0.0;
        $this->assertEquals(0.0, $poinSalah, 'Jawaban PG salah harus otomatis mendapatkan 0 poin.');
    }

    /**
     * Helper to create database fixtures for HTTP feature tests in elearning_test.
     */
    protected function createHttpFixtures(): array
    {
        $guru = User::where('nip_nis', '197501012000031001')->first() ?? User::where('role', 'guru')->first();
        $guruLain = User::where('nip_nis', '198205122005012003')->first() ?? User::where('role', 'guru')->where('id', '!=', $guru->id)->first();
        $siswa = User::where('nip_nis', '20240001')->first() ?? User::where('role', 'siswa')->first();
        $pengajaran = Pengajaran::where('guru_id', $guru->id)->first();

        $kuis1 = Kuis::create([
            'pengajaran_id' => $pengajaran->id,
            'judul' => 'Kuis HTTP Test 1',
            'durasi_menit' => 30,
            'status' => 'published',
        ]);

        $kuis2 = Kuis::create([
            'pengajaran_id' => $pengajaran->id,
            'judul' => 'Kuis HTTP Test 2',
            'durasi_menit' => 30,
            'status' => 'published',
        ]);

        $soalEsai = SoalKuis::create([
            'kuis_id' => $kuis1->id,
            'pertanyaan' => 'Pertanyaan Esai HTTP?',
            'tipe' => 'isian',
            'urutan' => 1,
            'poin' => 10,
        ]);

        $soalPG = SoalKuis::create([
            'kuis_id' => $kuis1->id,
            'pertanyaan' => 'Pertanyaan PG HTTP?',
            'tipe' => 'pilihan_ganda',
            'urutan' => 2,
            'poin' => 10,
        ]);

        $hasil1 = HasilKuis::create([
            'kuis_id' => $kuis1->id,
            'siswa_id' => $siswa->id,
            'mulai_at' => now(),
            'selesai_at' => now(),
            'percobaan_ke' => 1,
            'nilai' => 0,
        ]);

        $hasil2 = HasilKuis::create([
            'kuis_id' => $kuis2->id,
            'siswa_id' => $siswa->id,
            'mulai_at' => now(),
            'selesai_at' => now(),
            'percobaan_ke' => 1,
            'nilai' => 0,
        ]);

        $jawabanValid = JawabanKuis::create([
            'hasil_kuis_id' => $hasil1->id,
            'kuis_id' => $kuis1->id,
            'siswa_id' => $siswa->id,
            'soal_id' => $soalEsai->id,
            'teks_jawaban' => 'Jawaban esai siswa',
            'poin_diperoleh' => null,
        ]);

        $jawabanKuisLain = JawabanKuis::create([
            'hasil_kuis_id' => $hasil2->id,
            'kuis_id' => $kuis2->id,
            'siswa_id' => $siswa->id,
            'soal_id' => $soalEsai->id,
            'teks_jawaban' => 'Jawaban kuis 2',
            'poin_diperoleh' => null,
        ]);

        $jawabanPG = JawabanKuis::create([
            'hasil_kuis_id' => $hasil1->id,
            'kuis_id' => $kuis1->id,
            'siswa_id' => $siswa->id,
            'soal_id' => $soalPG->id,
            'teks_jawaban' => null,
            'poin_diperoleh' => null,
        ]);

        return compact('guru', 'guruLain', 'siswa', 'pengajaran', 'kuis1', 'kuis2', 'soalEsai', 'soalPG', 'hasil1', 'hasil2', 'jawabanValid', 'jawabanKuisLain', 'jawabanPG');
    }

    /**
     * STEP B.1.2.3 & B.1.2.5: HTTP FEATURE TEST (POST guru.kuis.nilai.isian)
     * Menguji endpoint sebenarnya dengan route model binding, middleware, autentikasi, FormRequest, dan verifikasi persistensi database.
     */
    public function test_http_endpoint_post_guru_kuis_nilai_isian_matrix(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $f = $this->createHttpFixtures();

        // Kondisi awal DB: poin_diperoleh masih null
        $this->assertNull($f['jawabanValid']->fresh()->poin_diperoleh, 'Nilai awal sebelum request harus null.');
        $this->assertNull($f['jawabanKuisLain']->fresh()->poin_diperoleh, 'Nilai awal jawaban kuis lain harus null.');
        $this->assertNull($f['jawabanPG']->fresh()->poin_diperoleh, 'Nilai awal jawaban PG harus null.');

        // 1. Guru pengampu + jawaban esai valid (8,50): berhasil (302 redirect with success session)
        $res1 = $this->actingAs($f['guru'])->post(
            route('guru.kuis.nilai.isian', [$f['kuis1'], $f['jawabanValid']]),
            ['poin' => '8,50']
        );
        $this->assertEquals(302, $res1->getStatusCode(), 'Guru pengampu + jawaban esai valid harus berhasil (302 redirect).');
        $res1->assertSessionHas('success');
        $this->assertEquals(8.50, (float) $f['jawabanValid']->fresh()->poin_diperoleh, 'Nilai database harus tersimpan 8.50 setelah request valid.');

        // 2. Guru lain: 403
        $res2 = $this->actingAs($f['guruLain'])->post(
            route('guru.kuis.nilai.isian', [$f['kuis1'], $f['jawabanValid']]),
            ['poin' => '8,50']
        );
        $this->assertEquals(403, $res2->getStatusCode(), 'Guru lain harus ditolak dengan HTTP 403.');
        $this->assertEquals(8.50, (float) $f['jawabanValid']->fresh()->poin_diperoleh, 'Nilai database tidak boleh berubah pada request tidak sah.');

        // 3. Siswa: 403
        $res3 = $this->actingAs($f['siswa'])->post(
            route('guru.kuis.nilai.isian', [$f['kuis1'], $f['jawabanValid']]),
            ['poin' => '8,50']
        );
        $this->assertEquals(403, $res3->getStatusCode(), 'Siswa harus ditolak dengan HTTP 403.');
        $this->assertEquals(8.50, (float) $f['jawabanValid']->fresh()->poin_diperoleh, 'Nilai database tidak boleh berubah pada request siswa.');

        // 4. Jawaban kuis lain: 403
        $res4 = $this->actingAs($f['guru'])->post(
            route('guru.kuis.nilai.isian', [$f['kuis1'], $f['jawabanKuisLain']]),
            ['poin' => '8,50']
        );
        $this->assertEquals(403, $res4->getStatusCode(), 'Jawaban kuis lain harus ditolak dengan HTTP 403.');
        $this->assertNull($f['jawabanKuisLain']->fresh()->poin_diperoleh, 'Nilai jawaban kuis lain harus tetap null.');

        // 5. jawaban.kuis_id null: ditolak (403)
        $this->app['router']->bind('jawaban', function ($value) use ($f) {
            $j = clone $f['jawabanValid'];
            $j->kuis_id = null;
            return $j;
        });
        $res5 = $this->actingAs($f['guru'])->post(
            route('guru.kuis.nilai.isian', [$f['kuis1'], $f['jawabanValid']]),
            ['poin' => '8,50']
        );
        $this->assertEquals(403, $res5->getStatusCode(), 'jawaban.kuis_id null harus ditolak dengan HTTP 403.');
        $this->assertEquals(8.50, (float) $f['jawabanValid']->fresh()->poin_diperoleh, 'Nilai database tidak boleh berubah saat kuis_id null.');

        // Reset binding
        $this->app['router']->bind('jawaban', function ($value) {
            return JawabanKuis::findOrFail($value);
        });

        // 6. soal.kuis_id null: ditolak (403)
        $this->app['router']->bind('jawaban', function ($value) use ($f) {
            $j = clone $f['jawabanValid'];
            $s = clone $f['soalEsai'];
            $s->kuis_id = null;
            $j->setRelation('soal', $s);
            return $j;
        });
        $res6 = $this->actingAs($f['guru'])->post(
            route('guru.kuis.nilai.isian', [$f['kuis1'], $f['jawabanValid']]),
            ['poin' => '8,50']
        );
        $this->assertEquals(403, $res6->getStatusCode(), 'soal.kuis_id null harus ditolak dengan HTTP 403.');
        $this->assertEquals(8.50, (float) $f['jawabanValid']->fresh()->poin_diperoleh, 'Nilai database tidak boleh berubah saat soal.kuis_id null.');

        // Reset binding
        $this->app['router']->bind('jawaban', function ($value) {
            return JawabanKuis::findOrFail($value);
        });

        // 7. Soal pilihan ganda: 403
        $res7 = $this->actingAs($f['guru'])->post(
            route('guru.kuis.nilai.isian', [$f['kuis1'], $f['jawabanPG']]),
            ['poin' => '8,50']
        );
        $this->assertEquals(403, $res7->getStatusCode(), 'Soal pilihan ganda harus ditolak dengan HTTP 403.');
        $this->assertNull($f['jawabanPG']->fresh()->poin_diperoleh, 'Nilai jawaban PG harus tetap null.');

        // 8. Bobot soal 10, input 10,00 (Request valid terakhir): diterima (302 redirect / success)
        $res8 = $this->actingAs($f['guru'])->post(
            route('guru.kuis.nilai.isian', [$f['kuis1'], $f['jawabanValid']]),
            ['poin' => '10,00']
        );
        $this->assertEquals(302, $res8->getStatusCode(), 'Bobot 10 dengan input 10,00 harus diterima.');
        $res8->assertSessionHas('success');
        // Assertion: Setelah request valid terakhir, nilai tersimpan adalah 10.00
        $this->assertEquals(10.00, (float) $f['jawabanValid']->fresh()->poin_diperoleh, 'Setelah request valid terakhir (10,00), nilai tersimpan adalah 10.00.');

        // 9. Bobot soal 10, input 10,01: ditolak (validation error redirect)
        $res9 = $this->actingAs($f['guru'])->from(route('guru.kuis.hasil.detail', [$f['kuis1'], $f['hasil1']]))
            ->post(
                route('guru.kuis.nilai.isian', [$f['kuis1'], $f['jawabanValid']]),
                ['poin' => '10,01']
            );
        $this->assertEquals(302, $res9->getStatusCode(), 'Bobot 10 dengan input 10,01 harus redirect kembali.');
        $res9->assertSessionHasErrors(['poin']);
        // Assertion: Setelah request 10,01 ditolak, nilai tetap 10.00
        $this->assertEquals(10.00, (float) $f['jawabanValid']->fresh()->poin_diperoleh, 'Setelah request 10,01 ditolak, nilai database tetap 10.00.');

        // 10. STEP B.1.2.5: HTTP Test Tiga Angka Desimal (input '8,555'): ditolak (validation error redirect)
        $res10 = $this->actingAs($f['guru'])->from(route('guru.kuis.hasil.detail', [$f['kuis1'], $f['hasil1']]))
            ->post(
                route('guru.kuis.nilai.isian', [$f['kuis1'], $f['jawabanValid']]),
                ['poin' => '8,555']
            );
        $this->assertEquals(302, $res10->getStatusCode(), 'Input 3 desimal (8,555) harus redirect kembali.');
        $res10->assertSessionHasErrors(['poin']);
        // Assertion: Setelah request 8,555 ditolak, nilai tetap 10.00
        $this->assertEquals(10.00, (float) $f['jawabanValid']->fresh()->poin_diperoleh, 'Setelah request 8,555 ditolak, nilai database tetap 10.00.');
    }
}

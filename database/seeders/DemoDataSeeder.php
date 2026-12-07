<?php

namespace Database\Seeders;

use App\Models\Achievement;
use App\Models\Announcement;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Aspiration;
use App\Models\Budget;
use App\Models\ContactMessage;
use App\Models\Department;
use App\Models\Division;
use App\Models\Document;
use App\Models\Event;
use App\Models\EventAttendance;
use App\Models\EventRegistration;
use App\Models\FinanceCategory;
use App\Models\FinanceTransaction;
use App\Models\GalleryAlbum;
use App\Models\GalleryPhoto;
use App\Models\IncomingLetter;
use App\Models\InventoryItem;
use App\Models\InventoryLoan;
use App\Models\LetterCategory;
use App\Models\ManagementPeriod;
use App\Models\Meeting;
use App\Models\MeetingMinute;
use App\Models\MeetingParticipant;
use App\Models\Member;
use App\Models\MemberDue;
use App\Models\OrganizationMilestone;
use App\Models\OrganizationStatement;
use App\Models\OutgoingLetter;
use App\Models\Position;
use App\Models\PositionAssignment;
use App\Models\Program;
use App\Models\ProgramDocument;
use App\Models\ProgramReport;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Representative placeholder data so every screen can be exercised immediately.
 * Every generated name carries "Contoh" and the site copy is marked as placeholder,
 * so nothing is mistaken for verified official HMIF information.
 */
class DemoDataSeeder extends Seeder
{
    private array $members = [];

    private ManagementPeriod $current;

    private ManagementPeriod $previous;

    public function run(): void
    {
        $this->seedPeriods();
        $this->seedMembers();
        $this->seedStructure();
        $this->seedOrganizationContent();
        $this->seedPrograms();
        $this->seedProgramFiles();
        $this->seedEvents();
        $this->seedTasks();
        $this->seedFinance();
        $this->seedInventory();
        $this->seedLetters();
        $this->seedMeetings();
        $this->seedContent();
        $this->seedAspirations();
        $this->seedAnnouncements();
        $this->seedDocuments();
        $this->seedAccounts();
    }

    // ------------------------------------------------------------------ periods

    private function seedPeriods(): void
    {
        $year = (int) date('Y');

        $this->previous = ManagementPeriod::firstOrCreate(
            ['code' => 'PER-' . ($year - 1) . 'A'],
            [
                'name' => 'Kepengurusan Contoh ' . ($year - 1),
                'year_start' => $year - 1,
                'year_end' => $year,
                'start_date' => ($year - 1) . '-01-01',
                'end_date' => ($year - 1) . '-12-31',
                'status' => 'archived',
                'description' => 'Periode arsip contoh. Data historis tetap tersimpan dan dapat dilihat pada halaman Arsip Kepengurusan.',
            ]
        );

        $this->current = ManagementPeriod::firstOrCreate(
            ['code' => 'PER-' . $year . 'A'],
            [
                'name' => 'Kepengurusan Contoh ' . $year . '/' . ($year + 1),
                'year_start' => $year,
                'year_end' => $year + 1,
                'start_date' => $year . '-01-01',
                'end_date' => ($year + 1) . '-12-31',
                'status' => 'active',
                'description' => 'Periode aktif contoh. Ganti melalui menu Kepengurusan → Periode.',
            ]
        );
    }

    // ------------------------------------------------------------------ members

    private function seedMembers(): void
    {
        if ($this->members) {
            return;
        }

        $names = [
            'Andi Pratama', 'Bunga Lestari', 'Citra Ayu Widari', 'Dimas Saputra', 'Eka Nurhayati',
            'Fajar Ramadhan', 'Gita Puspita', 'Hendra Kusuma', 'Indah Permatasari', 'Joko Susilo',
            'Kirana Melati', 'Lukman Hakim', 'Maya Anggraini', 'Naufal Abdillah', 'Oktaviani Putri',
            'Panji Wicaksono', 'Qori Amelia', 'Rangga Aditya', 'Salsabila Zahra', 'Teguh Prasetyo',
            'Umi Kholifah', 'Vino Sebastian', 'Wulan Suci', 'Xaverius Damar', 'Yusuf Maulana',
            'Zahra Nabila', 'Arif Budiman', 'Bela Nusantara', 'Calvin Tanaka', 'Dewi Fortuna',
        ];

        foreach ($names as $i => $name) {
            $batch = 2022 + ($i % 4);
            $nim = sprintf('%d%s%03d', $batch, 'TI', $i + 1);

            $this->members[] = Member::firstOrCreate(
                ['nim' => $nim],
                [
                    'full_name' => $name,
                    'study_program' => 'Teknik Informatika',
                    'batch' => $batch,
                    'email' => Str::slug($name, '.') . '@contoh-mahasiswa.ac.id',
                    'phone' => '08' . str_pad((string) (123456700 + $i * 137), 9, '0', STR_PAD_LEFT),
                    'address' => 'Alamat contoh data ke-' . ($i + 1),
                    'status' => $batch <= 2022 ? 'alumni' : 'aktif',
                    'gender' => $i % 3 === 1 ? 'P' : 'L',
                    'joined_at' => date("{$batch}-09-01"),
                    'notes' => 'Data contoh untuk pengujian.',
                ]
            );
        }
    }

    // ------------------------------------------------------------------ structure

    private function seedStructure(): void
    {
        $departmentBlueprints = [
            ['PDIC', 'Pengembangan Diri & Kompetensi', 'Pelatihan, studi banding, dan peningkatan hard skill anggota.', 1],
            ['KDO', 'Kajian & Digital Innovation', 'Kajian teknologi, riset kecil, dan inovasi digital.', 2],
            ['HUPMAS', 'Hubungan Masyarakat & Media', 'Dokumentasi, media sosial, dan relasi eksternal.', 3],
            ['SPK', 'Sport, Art & Creativity', 'Unit kegiatan mahasiswa, olahraga, dan seni.', 4],
            ['FINUM', 'Danai & Umum', 'Pendanaan, sekretariat, dan logistik organisasi.', 5],
        ];

        foreach ([$this->current, $this->previous] as $period) {
            $isCurrent = $period->is($this->current);

            foreach ($departmentBlueprints as [$code, $name, $desc, $order]) {
                $department = Department::firstOrCreate(
                    ['slug' => Str::slug($name) . '-' . strtolower($period->code)],
                    [
                        'management_period_id' => $period->id,
                        'name' => $name,
                        'code' => $code,
                        'description' => $desc . ' (Data contoh.)',
                        'sort_order' => $order,
                        'is_published' => true,
                    ]
                );

                $divisions = [
                    ['DIV-' . $code . '-1', 'Divisi Contoh A', 'Fokus kerja contoh A.'],
                    ['DIV-' . $code . '-2', 'Divisi Contoh B', 'Fokus kerja contoh B.'],
                ];

                foreach ($divisions as $dIndex => [$dcode, $dname, $ddesc]) {
                    $division = Division::firstOrCreate(
                        ['department_id' => $department->id, 'code' => $dcode],
                        [
                            'management_period_id' => $period->id,
                            'name' => $dname,
                            'description' => $ddesc,
                            'sort_order' => $dIndex + 1,
                        ]
                    );

                    $this->ensurePosition($period, 'Kepala Divisi ' . $dname, 'KD-' . $dcode, 'kepala_divisi', $department, $division, 20 + $dIndex, $isCurrent);
                }

                $this->ensurePosition($period, 'Kepala Departemen ' . $name, 'KA-' . $code, 'kepala_departemen', $department, null, 10, $isCurrent);

                foreach ($divisions as $dIndex => [$dcode, $dname, $ddesc]) {
                    $division = Division::where('department_id', $department->id)->where('code', $dcode)->first();
                    $this->ensurePosition($period, 'Staff ' . $dname, 'ST-' . $dcode, 'pengurus', $department, $division, 30 + $dIndex, $isCurrent);
                }
            }

            foreach ([
                ['PKT', 'Ketua Umum', 'ketua', 1],
                ['PWK', 'Wakil Ketua', 'wakil_ketua', 2],
                ['PSK', 'Sekretaris', 'sekretaris', 3],
                ['PBN', 'Bendahara', 'bendahara', 4],
            ] as [$code, $name, $tier, $order]) {
                $this->ensurePosition($period, $name . ' (Contoh)', $code, $tier, null, null, $order, $isCurrent);
            }

            // Ketua Umum sudah ada, jadi jabatan departemen bisa ditautkan ke induknya.
            $chair = Position::where('management_period_id', $period->id)->where('code', 'PKT')->first();
            if ($chair) {
                Position::where('management_period_id', $period->id)
                    ->where('tier', 'kepala_departemen')
                    ->update(['parent_id' => $chair->id]);
            }
        }

        // Assign heads so the org chart and department pages have people.
        // Periode aktif: ended_at dibiarkan null (masih menjabat). Periode lama: rentang
        // waktunya ditutup, supaya halaman arsip punya sejarah tanpa membuat papan aktif kosong.
        $pool = collect($this->members)->where('status', 'aktif')->values();

        foreach ([$this->current, $this->previous] as $period) {
            $positions = Position::where('management_period_id', $period->id)->get();

            foreach ($positions as $index => $position) {
                $member = $pool[$index % $pool->count()];

                PositionAssignment::firstOrCreate(
                    ['position_id' => $position->id, 'member_id' => $member->id, 'management_period_id' => $period->id],
                    [
                        'started_at' => $period->start_date,
                        'ended_at' => $period->id === $this->current->id ? null : $period->end_date,
                    ]
                );

                if ($position->tier === 'kepala_departemen' && $position->department_id) {
                    Department::where('id', $position->department_id)->update(['head_member_id' => $member->id]);
                }

                if ($position->tier === 'kepala_divisi' && $position->division_id) {
                    Division::where('id', $position->division_id)->update(['head_member_id' => $member->id]);
                }
            }
        }
    }

    private function ensurePosition(
        ManagementPeriod $period,
        string $name,
        string $code,
        string $tier,
        ?Department $department,
        ?Division $division,
        int $order,
        bool $isCurrent
    ): Position {
        return Position::firstOrCreate(
            ['management_period_id' => $period->id, 'code' => $code],
            [
                'name' => $name,
                'tier' => $tier,
                'department_id' => $department?->id,
                'division_id' => $division?->id,
                'sort_order' => $order,
                'is_published' => true,
            ]
        );
    }

    // ------------------------------------------------------------------ profile content

    private function seedOrganizationContent(): void
    {
        $statements = [
            ['visi', 'Visi Contoh', 'Menjadi himpunan yang mendorong mahasiswa Teknik Informatika unggul secara akademik, organisasi, dan karakter. (Teks placeholder.)', 'bi-eye'],
            ['misi', 'Misi 1', 'Menyelenggarakan program pengembangan kompetensi yang relevan dengan industri.', 'bi-graph-up'],
            ['misi', 'Misi 2', 'Membangun budaya kolaboratif dan kekeluargaan antarangkatan.', 'bi-people'],
            ['misi', 'Misi 3', 'Menghubungkan mahasiswa dengan praktisi dan dunia profesional.', 'bi-briefcase'],
            ['tujuan', 'Tujuan 1', 'Mewadahi aspirasi mahasiswa Teknik Informatika.', 'bi-bullseye'],
            ['nilai', 'Integritas', 'Jujur dalam berorganisasi dan bertanggung jawab atas amanah.', 'bi-shield-check'],
            ['nilai', 'Inovasi', 'Selalu mencari cara baru yang lebih efektif.', 'bi-lightbulb'],
            ['nilai', 'Kolaborasi', 'Bekerja lintas departemen dan lintas angkatan.', 'bi-people'],
        ];

        foreach ($statements as $i => [$type, $title, $content, $icon]) {
            OrganizationStatement::firstOrCreate(
                ['type' => $type, 'title' => $title],
                ['content' => $content, 'icon' => $icon, 'sort_order' => $i, 'is_published' => true]
            );
        }

        $base = (int) date('Y');
        foreach ([
            [$base - 8, 'Embrio Organisasi', 'Sekumpulan mahasiswa memulai diskusi pembentukan himpunan. (Cerita contoh.)'],
            [$base - 6, 'Legalisasi Himpunan', 'Organisasi diakui resmi oleh program studi sebagai placeholder sejarah.'],
            [$base - 3, 'Digitalisasi Layanan', 'Sistem informasi organisasi dibangun untuk mempercepat administrasi.'],
            [$base - 1, 'Ekspansi Program', 'Program kerja kolaborasi industri pertama dijalankan.'],
            [$base, 'Penguatan Kompetensi', 'Fokus pada sertifikasi, riset terapan, dan komunitas belajar.'],
        ] as $index => [$year, $title, $description]) {
            OrganizationMilestone::firstOrCreate(
                ['year' => $year, 'title' => $title],
                ['description' => $description, 'sort_order' => $index, 'is_published' => true]
            );
        }
    }

    // ------------------------------------------------------------------ programs

    private function seedPrograms(): void
    {
        $departments = Department::where('management_period_id', $this->current->id)->get();

        $blueprints = [
            ['PK-01', 'Pelatihan Web Development', 'running', 7_500_000, 4_200_000, 65, 'Program contoh berupa kelas pengembangan web selama dua bulan.'],
            ['PK-02', 'Studi Banding Industri', 'planned', 12_000_000, 0, 10, 'Kunjungan contoh ke perusahaan teknologi untuk pembelajaran langsung.'],
            ['PK-03', 'Sertifikasi Cloud', 'running', 9_000_000, 3_500_000, 40, 'Pendampingan sertifikasi cloud computing untuk anggota.'],
            ['PK-04', 'Kompetisi Internal', 'finished', 4_000_000, 4_000_000, 100, 'Kompetisi pemrograman antarangkatan sebagai contoh program selesai.'],
            ['PK-05', 'Bakti Sosial Digital', 'postponed', 6_000_000, 1_000_000, 25, 'Pelatihan literasi digital untuk masyarakat sekitar (contoh).'],
            ['PK-06', 'Riset Terapan Mahasiswa', 'running', 8_500_000, 2_000_000, 35, 'Kelompok riset kecil dengan output publikasi internal.'],
        ];

        foreach ($blueprints as $i => [$code, $name, $status, $budget, $realization, $progress, $description]) {
            $department = $departments[$i % $departments->count()];

            Program::firstOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'code' => $code,
                    'name' => $name,
                    'management_period_id' => $this->current->id,
                    'department_id' => $department->id,
                    'pic_member_id' => $this->members[$i]['id'] ?? null,
                    'description' => $description . ' Data contoh.',
                    'targets' => 'Terlaksananya kegiatan dengan partisipasi minimal 60 anggota.',
                    'budget' => $budget,
                    'realization' => $realization,
                    'status' => $status,
                    'progress' => $progress,
                    'start_date' => date('Y-m-01', strtotime('first day of -' . $i . ' month')),
                    'end_date' => date('Y-m-t', strtotime('last day of +' . (2 + $i) . ' month')),
                    'is_published' => true,
                ]
            );
        }
    }

    // ------------------------------------------------------------------ program files

    /**
     * Dokumen kerja dan laporan akhir per program, ditulis ke disk private (local)
     * supaya rute unduhan terjaga punya berkas contoh yang bisa diuji langsung.
     */
    private function seedProgramFiles(): void
    {
        $adminId = User::where('email', SuperAdminSeeder::DEFAULT_EMAIL)->value('id');

        foreach (Program::orderBy('id')->get() as $program) {
            $docName = 'Proposal ' . $program->name . ' (contoh)';

            if (! ProgramDocument::where('program_id', $program->id)->where('name', $docName)->exists()) {
                $path = 'program-documents/contoh-' . $program->id . '-' . Str::random(12) . '.pdf';
                $bytes = $this->placeholderPdf($docName);
                Storage::disk('local')->put($path, $bytes);

                ProgramDocument::create([
                    'program_id' => $program->id,
                    'name' => $docName,
                    'file_path' => $path,
                    'mime_type' => 'application/pdf',
                    'size' => strlen($bytes),
                    'uploaded_by' => $adminId,
                ]);
            }

            if (! in_array($program->status, ['finished', 'running'], true)) {
                continue;
            }

            $title = 'Laporan ' . ($program->status === 'finished' ? 'Akhir ' : 'Perkembangan ') . $program->name . ' (contoh)';

            if (ProgramReport::where('program_id', $program->id)->where('title', $title)->exists()) {
                continue;
            }

            $path = 'program-reports/contoh-' . $program->id . '-' . Str::random(12) . '.pdf';
            $bytes = $this->placeholderPdf($title);
            Storage::disk('local')->put($path, $bytes);

            ProgramReport::create([
                'program_id' => $program->id,
                'title' => $title,
                'content' => 'Ringkasan pelaksanaan, kendala, dan tindak lanjut. Isi contoh, silakan diganti dengan laporan resmi.',
                'file_path' => $path,
                'created_by' => $adminId,
            ]);
        }
    }

    // ------------------------------------------------------------------ events

    private function seedEvents(): void
    {
        $departments = Department::where('management_period_id', $this->current->id)->get();

        $blueprints = [
            ['Workshop AI untuk Mahasiswa', 'upcoming', '+45 days', 'Aula Fakultas (tempat contoh)', 120],
            ['Bootcamp Mobile Development', 'ongoing', '-1 days', 'Lab Komputer 2', 60],
            ['Semnas Teknologi Informasi', 'finished', '-60 days', 'Auditorium Universitas', 200],
            ['Code Review Night', 'upcoming', '+15 days', 'Secretariat HMIF', 40],
            ['Karir Fair & Networking', 'upcoming', '+90 days', 'Gedung Serbaguna', 300],
            ['Turnamen E-Sports Antarkelas', 'finished', '-120 days', 'Kampus Area', 100],
        ];

        foreach ($blueprints as $i => [$title, $status, $modifier, $location, $capacity]) {
            $start = date('Y-m-d H:i:s', strtotime($modifier . ' 09:00'));

            $event = Event::firstOrCreate(
                ['slug' => Str::slug($title)],
                [
                    'title' => $title,
                    'department_id' => $departments[$i % $departments->count()]->id,
                    'management_period_id' => $this->current->id,
                    'description' => 'Deskripsi contoh kegiatan. Informasi resmi dapat diubah melalui menu Kegiatan.',
                    'location' => $location,
                    'start_at' => $start,
                    'end_at' => date('Y-m-d H:i:s', strtotime($modifier . ' 17:00')),
                    'capacity' => $capacity,
                    'status' => $status,
                    'registration_open' => in_array($status, ['upcoming', 'ongoing'], true),
                    'registration_deadline' => date('Y-m-d H:i:s', strtotime($modifier . ' -1 day')),
                    'qr_secret' => Str::random(24),
                    'is_published' => true,
                ]
            );

            $participants = collect($this->members)->random(min(12, count($this->members)));

            foreach ($participants as $p => $member) {
                $registration = EventRegistration::firstOrCreate(
                    ['event_id' => $event->id, 'email' => $member->email],
                    [
                        'name' => $member->full_name,
                        'phone' => $member->phone,
                        'nim' => $member->nim,
                        'member_id' => $member->id,
                        'code' => strtoupper($event->id . '-' . Str::random(6)),
                        'status' => $status === 'finished' ? 'attended' : ($p % 4 === 0 ? 'pending' : 'confirmed'),
                    ]
                );

                if ($status === 'finished') {
                    EventAttendance::firstOrCreate(
                        ['event_id' => $event->id, 'member_id' => $member->id],
                        [
                            'event_registration_id' => $registration->id,
                            'method' => $p % 2 ? 'qr' : 'manual',
                            'checked_in_at' => $event->start_at,
                        ]
                    );
                }
            }
        }
    }

    // ------------------------------------------------------------------ tasks

    private function seedTasks(): void
    {
        $programs = Program::query()->limit(4)->get();
        $admin = User::where('email', SuperAdminSeeder::DEFAULT_EMAIL)->first() ?? User::first();

        $columns = ['todo', 'todo', 'in_progress', 'in_progress', 'review', 'done', 'done'];
        $titles = [
            'Susun jadwal pelatihan', 'Hubungi pemateri', 'Desain poster kegiatan', 'Siapkan dokumen pendaftaran',
            'Revisi proposal', 'Publikasi di media sosial', 'Input dokumentasi',
        ];

        foreach ($titles as $i => $title) {
            Task::firstOrCreate(
                ['title' => $title],
                [
                    'program_id' => $programs[$i % $programs->count()]->id ?? null,
                    'management_period_id' => $this->current->id,
                    'description' => 'Rincian tugas contoh. ' . $title,
                    'column' => $columns[$i],
                    'priority' => ['low', 'medium', 'high', 'urgent'][$i % 4],
                    'assigned_to' => $this->members[$i]['id'] ?? null,
                    'created_by' => $admin?->id,
                    'due_date' => date('Y-m-d', strtotime('+' . ($i + 2) . ' days')),
                    'sort_order' => $i,
                    'completed_at' => $columns[$i] === 'done' ? now() : null,
                ]
            );
        }
    }

    // ------------------------------------------------------------------ finance

    private function seedFinance(): void
    {
        $categories = [
            ['Iuran Anggota', 'income', 'IUR'],
            ['Dukungan Fakultas', 'income', 'FAK'],
            ['Sponsorship', 'income', 'SPN'],
            ['Operasional Kegiatan', 'expense', 'OPE'],
            ['Konsumsi & Perlengkapan', 'expense', 'KON'],
            ['Transportasi & Akomodasi', 'expense', 'TRA'],
        ];

        $categoryIds = [];
        foreach ($categories as [$name, $type, $code]) {
            $categoryIds[$code] = FinanceCategory::firstOrCreate(['code' => $code], ['name' => $name, 'type' => $type])->id;
        }

        $programs = Program::query()->get();

        $transactions = [
            ['income', 'IUR', 3_500_000, 'Iuran anggota bulan berjalan (contoh)'],
            ['income', 'FAK', 10_000_000, 'Bantuan operasional fakultas (contoh)'],
            ['income', 'SPN', 5_000_000, 'Sponsorship kegiatan seminar (contoh)'],
            ['expense', 'OPE', 2_400_000, 'Sewa aula workshop (contoh)'],
            ['expense', 'KON', 1_250_000, 'Konsumsi pelatihan (contoh)'],
            ['expense', 'TRA', 800_000, 'Transport studi banding (contoh)'],
            ['expense', 'KON', 450_000, 'Dokumentasi dan cetak banner (contoh)'],
        ];

        foreach ($transactions as $i => [$type, $code, $amount, $description]) {
            FinanceTransaction::firstOrCreate(
                ['code' => sprintf('TRX-%s-%04d', date('Ym'), $i + 1)],
                [
                    'management_period_id' => $this->current->id,
                    'type' => $type,
                    'finance_category_id' => $categoryIds[$code],
                    'program_id' => $programs[$i % $programs->count()]->id ?? null,
                    'transaction_date' => date('Y-m-d', strtotime('-' . ($i * 7) . ' days')),
                    'amount' => $amount,
                    'description' => $description,
                    'status' => $i % 5 === 0 ? 'pending' : 'approved',
                    'approved_at' => $i % 5 === 0 ? null : now(),
                ]
            );
        }

        foreach ($programs->take(3) as $program) {
            Budget::firstOrCreate(
                ['program_id' => $program->id, 'name' => 'Anggaran ' . $program->name],
                ['management_period_id' => $this->current->id, 'amount' => $program->budget, 'allocated_at' => now()]
            );
        }

        $activeMembers = collect($this->members)->where('status', 'aktif')->take(12);
        foreach ($activeMembers as $i => $member) {
            $status = ['unpaid', 'partial', 'paid'][$i % 3];
            MemberDue::firstOrCreate(
                ['member_id' => $member['id'], 'management_period_id' => $this->current->id, 'due_for' => date('Y-m-01')],
                [
                    'amount' => 50_000,
                    'paid_amount' => match ($status) {
                        'paid' => 50_000, 'partial' => 25_000, default => 0
                    },
                    'status' => $status,
                    'method' => $status === 'unpaid' ? null : 'cash',
                    'paid_at' => $status === 'unpaid' ? null : date('Y-m-d'),
                ]
            );
        }
    }

    // ------------------------------------------------------------------ inventory

    private function seedInventory(): void
    {
        $items = [
            ['BRNG-001', 'Kursi Lipat', 'perlengkapan', 40, 'unit', 'baik', 'Gudang Sekretariat'],
            ['BRNG-002', 'Tenda Roda', 'perlengkapan', 4, 'unit', 'baik', 'Gudang Sekretariat'],
            ['BRNG-003', 'Sound System Portable', 'elektronik', 2, 'set', 'rusak_ringan', 'Lab 2'],
            ['BRNG-004', 'Proyektor', 'elektronik', 3, 'unit', 'baik', 'Sekretariat'],
            ['BRNG-005', 'Spanduk Kegiatan', 'dokumentasi', 12, 'pcs', 'baik', 'Kabinet Arsip'],
            ['BRNG-006', 'Laptop Cadangan', 'elektronik', 2, 'unit', 'baik', 'Brankas Sekretariat'],
        ];

        foreach ($items as [$code, $name, $category, $quantity, $unit, $condition, $location]) {
            InventoryItem::firstOrCreate(
                ['code' => $code],
                ['name' => $name, 'category' => $category, 'quantity' => $quantity, 'unit' => $unit, 'condition' => $condition, 'location' => $location]
            );
        }

        $first = InventoryItem::where('code', 'BRNG-004')->first();
        $second = InventoryItem::where('code', 'BRNG-003')->first();

        if ($first) {
            InventoryLoan::firstOrCreate(
                ['inventory_item_id' => $first->id, 'borrower_name' => 'Panitia Workshop Contoh'],
                [
                    'member_id' => $this->members[2]['id'] ?? null,
                    'quantity' => 1,
                    'borrowed_at' => date('Y-m-d', strtotime('-4 days')),
                    'due_at' => date('Y-m-d', strtotime('+3 days')),
                    'status' => 'borrowed',
                    'purpose' => 'Kegiatan pelatihan bulanan',
                ]
            );
        }

        if ($second) {
            InventoryLoan::firstOrCreate(
                ['inventory_item_id' => $second->id, 'borrower_name' => 'Divisi Acara Contoh'],
                [
                    'member_id' => $this->members[5]['id'] ?? null,
                    'quantity' => 1,
                    'borrowed_at' => date('Y-m-d', strtotime('-30 days')),
                    'due_at' => date('Y-m-d', strtotime('-16 days')),
                    'returned_at' => date('Y-m-d', strtotime('-14 days')),
                    'status' => 'returned',
                    'purpose' => 'Seminar nasional',
                    'condition_note' => 'Dikembalikan dalam kondisi tidak sempurna.',
                ]
            );
        }
    }

    // ------------------------------------------------------------------ letters

    private function seedLetters(): void
    {
        foreach ([
            ['UND', 'Undangan'], ['PRP', 'Proposal'], ['SKT', 'Surat Keterangan'], ['KRS', 'Kerjasama'], ['UMU', 'Umum'],
        ] as [$code, $name]) {
            LetterCategory::firstOrCreate(['code' => $code], ['name' => $name]);
        }

        $incoming = [
            ['BEM Universitas', 'Undangan rapat koordinasi lembaga', 'UND'],
            ['Fakultas Teknik', 'Pemberitahuan bantuan kegiatan', 'SKT'],
            ['PT Teknologi Maju', 'Penawaran kerjasama magang', 'KRS'],
        ];

        foreach ($incoming as $i => [$sender, $subject, $category]) {
            IncomingLetter::firstOrCreate(
                ['subject' => $subject],
                [
                    'letter_number' => sprintf('%03d/IN/HMIF/%s', $i + 1, date('m-Y')),
                    'reference_number' => sprintf('%d/SET/%s/%s', $i + 10, $category, date('Y')),
                    'letter_category_id' => LetterCategory::where('code', $category)->value('id'),
                    'sender' => $sender,
                    'letter_date' => date('Y-m-d', strtotime('-' . ($i + 2) . ' days')),
                    'received_date' => date('Y-m-d', strtotime('-' . ($i + 1) . ' days')),
                    'description' => 'Ringkasan isi surat contoh untuk pengujian arsip digital.',
                    'status' => $i === 0 ? 'disposed' : 'new',
                ]
            );
        }

        $outgoing = [
            ['Dinas Pendidikan Daerah', 'Permohonan narasumber workshop', 'PRP'],
            ['PT Teknologi Maju', 'Balasan kerjasama program magang', 'KRS'],
        ];

        foreach ($outgoing as $i => [$recipient, $subject, $category]) {
            OutgoingLetter::firstOrCreate(
                ['subject' => $subject],
                [
                    'letter_number' => sprintf('%03d/KEL/HMIF/%s', $i + 1, date('m-Y')),
                    'letter_category_id' => LetterCategory::where('code', $category)->value('id'),
                    'recipient' => $recipient,
                    'letter_date' => date('Y-m-d', strtotime('-' . $i . ' days')),
                    'body' => 'Isi surat contoh. Ganti dengan surat resmi melalui menu Surat Keluar.',
                    'status' => $i === 0 ? 'sent' : 'approved',
                    'signed_by' => $this->members[0]['id'] ?? null,
                ]
            );
        }
    }

    // ------------------------------------------------------------------ meetings

    private function seedMeetings(): void
    {
        $titles = ['Rapat Pleno Pengurus Contoh', 'Koordinasi Divisi Acara', 'Evaluasi Program Bulanan'];

        foreach ($titles as $i => $title) {
            $meeting = Meeting::firstOrCreate(
                ['title' => $title],
                [
                    'agenda' => '1. Pembukaan 2. Laporan program 3. Diskusi 4. Rencana tindak lanjut',
                    'management_period_id' => $this->current->id,
                    'scheduled_at' => date('Y-m-d H:i:s', strtotime(($i === 0 ? '+' : '-') . ($i + 2) . ' days 19:00')),
                    'location' => 'Sekretariat HMIF (contoh)',
                    'status' => $i === 0 ? 'planned' : 'done',
                ]
            );

            foreach (collect($this->members)->random(8) as $member) {
                MeetingParticipant::firstOrCreate(
                    ['meeting_id' => $meeting->id, 'member_id' => $member['id']],
                    ['status' => $i === 0 ? 'invited' : 'attended', 'checked_in_at' => $i === 0 ? null : $meeting->scheduled_at]
                );
            }

            if ($i !== 0) {
                MeetingMinute::firstOrCreate(
                    ['meeting_id' => $meeting->id],
                    [
                        'content' => 'Notulen contoh: rapat membahas progres program kerja dan menyepakati jadwal tindak lanjut.',
                        'decisions' => '1. Jadwal pelatihan dimajukan. 2. Divisi media menyiapkan materi publikasi.',
                        'note_taker' => $this->members[3]['id'] ?? null,
                        'approved_at' => now(),
                    ]
                );
            }
        }
    }

    // ------------------------------------------------------------------ public content

    private function seedContent(): void
    {
        $categories = [['Kabar Organisasi', 'organisasi'], ['Pengumuman', 'pengumuman'], ['Wawasan Teknologi', 'teknologi'], ['Cerita Anggota', 'cerita']];

        $categoryIds = [];
        foreach ($categories as [$name, $slug]) {
            $categoryIds[$slug] = ArticleCategory::firstOrCreate(['slug' => $slug], ['name' => $name])->id;
        }

        $admin = User::where('email', SuperAdminSeeder::DEFAULT_EMAIL)->first() ?? User::first();

        $articles = [
            ['HMIF Membuka Pendaftaran Pengurus Baru', 'pengumuman', 'pengumuman', 'Pengumuman contoh: pendaftaran dibuka untuk seluruh mahasiswa aktif.'],
            ['Ringkasan Pelatihan Web Development Batch 1', 'organisasi', 'berita', 'Artikel contoh merangkum jalannya pelatihan yang telah diselenggarakan.'],
            ['Mengenal Trend AI Agent di Industri', 'teknologi', 'artikel', 'Tulisan contoh mengenai arah teknologi yang relevan bagi mahasiswa.'],
            ['Dari Anggota Jadi Lead: Cerita Naufal', 'cerita', 'artikel', 'Wawancara contoh dengan salah satu pengurus himpunan.'],
            ['Hasil Semnas Teknologi Informasi', 'organisasi', 'berita', 'Dokumentasi hasil seminar nasional sebagai data contoh.'],
            ['Kolaborasi HMIF dengan Komunitas Lokal', 'organisasi', 'berita', 'Kerjasama contoh untuk memperluas dampak program.'],
        ];

        foreach ($articles as $i => [$title, $slug, $type, $excerpt]) {
            Article::firstOrCreate(
                ['slug' => Str::slug($title)],
                [
                    'title' => $title,
                    'excerpt' => $excerpt,
                    'content' => "<p>{$excerpt}</p><p>Paragraf contoh ini menandakan bahwa konten masih berupa placeholder dan dapat diganti melalui menu Konten → Berita & Artikel.</p><p>Seluruh informasi resmi organisasi sebaiknya dimasukkan oleh pengurus yang berwenang.</p>",
                    'article_category_id' => $categoryIds[$slug] ?? null,
                    'author_id' => $admin?->id,
                    'type' => $type,
                    'status' => 'published',
                    'published_at' => date('Y-m-d H:i:s', strtotime('-' . ($i * 3) . ' days')),
                    'views' => 40 + $i * 17,
                    'is_featured' => $i < 2,
                ]
            );
        }

        $albumBlueprints = [
            ['Pelatihan Web Development', 'kegiatan'],
            ['Seminar Nasional', 'kegiatan'],
            ['Outbound Anggota', 'pengembangan diri'],
            ['Kompetisi Internal', 'prestasi'],
        ];

        foreach ($albumBlueprints as $a => [$title, $category]) {
            $album = GalleryAlbum::firstOrCreate(
                ['slug' => Str::slug($title)],
                [
                    'title' => $title,
                    'description' => 'Album dokumentasi contoh untuk kategori ' . $category . '.',
                    'category' => $category,
                    'is_published' => true,
                    'created_by' => $admin?->id,
                ]
            );

            $this->seedAlbumPhotos($album, $a);
        }

        $achievements = [
            ['Juara 1 Competitive Programming tingkat Nasional', 'nasional', 'kompetisi'],
            ['Finalis Gemastik Bidang TI', 'nasional', 'kompetisi'],
            ['Best Paper Mahasiswa pada Konferensi Daerah', 'lokal', 'publikasi'],
            ['Juara 2 Festival Karya Tulis Ilmiah', 'nasional', 'kreativitas'],
        ];

        foreach ($achievements as $i => [$title, $level, $category]) {
            Achievement::firstOrCreate(
                ['title' => $title],
                [
                    'description' => 'Pencapaian contoh untuk mengisi halaman prestasi.',
                    'organizer' => 'Panitia Contoh Tingkat ' . ucfirst($level),
                    'level' => $level,
                    'category' => $category,
                    'achieved_at' => date('Y-m-d', strtotime('-' . ($i + 1) * 60 . ' days')),
                    'member_id' => $this->members[$i]['id'] ?? null,
                    'is_published' => true,
                ]
            );
        }
    }

    private function seedAlbumPhotos(GalleryAlbum $album, int $albumIndex): void
    {
        if ($album->photos()->exists()) {
            return;
        }

        $palettes = [['#122250', '#2f81fd'], ['#16307c', '#38bdf8'], ['#0b1533', '#4f8cff'], ['#1e1b4b', '#38bdf8']];
        [$from, $to] = $palettes[$albumIndex % count($palettes)];

        for ($i = 1; $i <= 6; $i++) {
            $path = "demo/{$album->id}-{$i}.svg";

            Storage::disk('public')->put($path, $this->placeholderSvg($album->title, $i, $from, $to));

            GalleryPhoto::create([
                'gallery_album_id' => $album->id,
                'image_path' => $path,
                'caption' => "Foto contoh {$i} dari album {$album->title}",
                'sort_order' => $i,
            ]);
        }

        $album->update(['cover' => "demo/{$album->id}-1.svg"]);
    }

    private function placeholderSvg(string $title, int $index, string $from, string $to): string
    {
        $label = e(Str::limit($title, 26));

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="800" height="600" viewBox="0 0 800 600" role="img" aria-label="Foto contoh {$label}">
  <defs>
    <linearGradient id="g" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0" stop-color="{$from}"/><stop offset="1" stop-color="{$to}"/>
    </linearGradient>
  </defs>
  <rect width="800" height="600" fill="url(#g)"/>
  <g opacity="0.16" stroke="#ffffff" stroke-width="1">
    <path d="M0 100h800M0 250h800M0 400h800M0 550h800M120 0v600M300 0v600M480 0v600M660 0v600"/>
  </g>
  <circle cx="640" cy="140" r="110" fill="#ffffff" opacity="0.12"/>
  <text x="60" y="500" font-family="Segoe UI, Arial" font-size="30" font-weight="700" fill="#ffffff">{$label}</text>
  <text x="60" y="540" font-family="Segoe UI, Arial" font-size="17" letter-spacing="3" fill="#dbeafe">FOTO CONTOH #{$index}</text>
</svg>
SVG;
    }

    // ------------------------------------------------------------------ aspirations & messages

    private function seedAspirations(): void
    {
        $rows = [
            ['Ingin ada kelas persiapan sertifikasi', 'saran', false, 'Dewi Fortuna', 'responded'],
            ['Fasilitas lab kurang memadai', 'kritik', true, null, 'responded'],
            ['Penyaluran info lowongan magang', 'aspirasi', false, 'Arif Budiman', 'in_progress'],
            ['Transparansi dana kegiatan', 'pengaduan', true, null, 'new'],
        ];

        foreach ($rows as $i => [$title, $category, $anonymous, $name, $status]) {
            $aspiration = Aspiration::firstOrCreate(
                ['title' => $title],
                [
                    'content' => 'Isi aspirasi contoh untuk pengujian alur tindak lanjut pengurus.',
                    'category' => $category,
                    'is_anonymous' => $anonymous,
                    'name' => $name,
                    'email' => $anonymous ? null : 'contoh-' . $i . '@mahasiswa.ac.id',
                    'status' => $status,
                ]
            );

            if ($status === 'responded') {
                $aspiration->responses()->firstOrCreate(
                    ['user_id' => User::where('email', SuperAdminSeeder::DEFAULT_EMAIL)->value('id')],
                    ['body' => 'Tanggapan contoh dari pengurus: usulan sudah kami catat untuk program berikutnya.']
                );
            }
        }

        $messages = [
            ['Calon Mahasiswa Baru', 'Ingin tahu syarat jadi anggota'],
            ['Alumni 2020', 'Ajakan kolaborasi webinar'],
            ['MIT Media Contoh', 'Permintaan wawancara'],
        ];

        foreach ($messages as $i => [$name, $subject]) {
            ContactMessage::firstOrCreate(
                ['subject' => $subject],
                [
                    'name' => $name,
                    'email' => 'contoh.' . $i . '@email.test',
                    'phone' => '0812' . str_pad((string) $i, 8, '0'),
                    'message' => 'Isi pesan contoh dari formulir kontak publik.',
                    'status' => $i === 0 ? 'new' : 'read',
                ]
            );
        }
    }

    private function seedAnnouncements(): void
    {
        $admin = User::where('email', SuperAdminSeeder::DEFAULT_EMAIL)->first() ?? User::first();

        $departemen = Department::where('management_period_id', $this->current->id)->orderBy('sort_order')->value('id');
        $angkatan = (int) date('Y') - 2;

        $rows = [
            ['Rapat pleno pekan depan', 'important', 'pengurus', null, null],
            ['Jadwal iuran bulan berjalan', 'normal', 'all', null, null],
            ['Pembukaan divisi media', 'normal', 'departemen', $departemen, null],
            ['Pengumuman untuk angkatan ' . ($angkatan - 1), 'normal', 'angkatan', null, $angkatan - 1],
        ];

        foreach ($rows as $i => [$title, $priority, $audience, $departmentId, $batch]) {
            Announcement::firstOrCreate(
                ['title' => $title],
                [
                    'content' => 'Isi pengumuman contoh. Pengurus dapat membuat pengumuman baru melalui menu Pengumuman.',
                    'priority' => $priority,
                    'audience' => $audience,
                    'department_id' => $departmentId,
                    'batch' => $batch,
                    'published_at' => date('Y-m-d H:i:s', strtotime('-' . $i . ' days')),
                    'expires_at' => date('Y-m-d H:i:s', strtotime('+30 days')),
                    'created_by' => $admin?->id,
                ]
            );
        }
    }

    /**
     * Arsip digital: beberapa dokumen contoh ditaruh di disk private sehingga
     * rute unduhan terjaga bisa langsung diuji tanpa unggah manual.
     */
    private function seedDocuments(): void
    {
        $rows = [
            ['Panduan Organisasi (contoh)', 'panduan', false],
            ['Format Proposal Kegiatan (contoh)', 'formulir', false],
            ['Notula Rapat Pleno (contoh)', 'notula', false],
            ['Lembar Identitas Organisasi (contoh)', 'umum', true],
        ];

        foreach ($rows as $i => [$name, $category, $isPublic]) {
            $existing = Document::where('name', $name)->first();
            if ($existing) {
                continue;
            }

            $path = 'dokumen/contoh-' . Str::slug($category) . '-' . $i . '.pdf';
            Storage::disk('local')->put($path, $this->placeholderPdf($name));

            Document::create([
                'name' => $name,
                'category' => $category,
                'management_period_id' => $this->current->id,
                'is_public' => $isPublic,
                'file_path' => $path,
                'mime_type' => 'application/pdf',
                'size' => strlen($this->placeholderPdf($name)),
                'uploaded_by' => User::where('email', SuperAdminSeeder::DEFAULT_EMAIL)->value('id'),
            ]);
        }
    }

    /** PDF satu halaman berisi teks placeholder — cukup untuk menguji alur unduhan. */
    private function placeholderPdf(string $text): string
    {
        $stream = "BT /F1 12 Tf 40 720 Td (" . str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text) . ") Tj ET";

        $objects = [
            '1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj',
            '2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj',
            '3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 595 842]/Contents 4 0 R/Resources<</Font<</F1 5 0 R>>>>>>endobj',
            '4 0 obj<</Length ' . strlen($stream) . '>>stream' . "\n" . $stream . "\nendstream endobj",
            '5 0 obj<</Type/Font/Subtype/Type1/BaseFont/Helvetica>>endobj',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $index => $object) {
            $offsets[$index + 1] = strlen($pdf);
            $pdf .= $object . "\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        $pdf .= "trailer<</Size " . (count($objects) + 1) . "/Root 1 0 R>>\nstartxref\n" . $xref . "\n%%EOF";

        return $pdf;
    }

    /** Demo accounts per role so RBAC can be tested immediately. */
    private function seedAccounts(): void
    {
        $roles = [
            'ketua-umum' => ['Ketua Umum Contoh', 'ketua@hmif.local'],
            'wakil-ketua' => ['Wakil Ketua Contoh', 'wakil@hmif.local'],
            'sekretaris' => ['Sekretaris Contoh', 'sekretaris@hmif.local'],
            'bendahara' => ['Bendahara Contoh', 'bendahara@hmif.local'],
            'kepala-departemen' => ['Kepala Departemen Contoh', 'kadep@hmif.local'],
            'kepala-divisi' => ['Kepala Divisi Contoh', 'kadiv@hmif.local'],
            'pengurus' => ['Pengurus Contoh', 'pengurus@hmif.local'],
            'anggota' => ['Anggota Contoh', 'anggota@hmif.local'],
            'alumni' => ['Alumni Contoh', 'alumni@hmif.local'],
        ];

        $pool = collect($this->members)->where('status', 'aktif')->values();
        $index = 0;

        foreach ($roles as $code => [$label, $email]) {
            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => $label,
                    'password' => Hash::make('password'),
                ]
            );

            if ($user->wasRecentlyCreated) {
                $user->forceFill([
                    'is_active' => true,
                    'email_verified_at' => now(),
                ])->save();
            }

            $user->roles()->syncWithoutDetaching([Role::where('code', $code)->value('id')]);

            $member = $pool[$index++ % $pool->count()] ?? null;
            if ($member && ! $member->user_id) {
                Member::where('id', $member['id'])->update(['user_id' => $user->id]);
            }
        }

        Setting::flush();
    }
}

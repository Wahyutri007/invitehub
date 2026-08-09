<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('weddings', function (Blueprint $table): void {
            if (!Schema::hasColumn('weddings', 'invitation_type')) {
                $table->string('invitation_type', 40)->default('wedding')->after('title')->index('idx_weddings_invitation_type');
            }
            if (!Schema::hasColumn('weddings', 'invitation_meta')) {
                $table->longText('invitation_meta')->nullable()->after('invitation_type');
            }
        });

        Schema::table('wedding_templates', function (Blueprint $table): void {
            if (!Schema::hasColumn('wedding_templates', 'event_type')) {
                $table->string('event_type', 40)->default('general')->after('category')->index('idx_templates_event_type');
            }
        });

        if (!Schema::hasTable('builder_components')) {
            Schema::create('builder_components', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->integer('created_by')->nullable();
                $table->string('component_key', 60)->unique();
                $table->string('name', 140);
                $table->string('category', 40)->default('general');
                $table->string('renderer', 30)->default('content');
                $table->string('icon', 8)->default('EL');
                $table->text('description')->nullable();
                $table->json('default_content_json');
                $table->json('default_style_json');
                $table->boolean('is_premium')->default(false);
                $table->string('status', 20)->default('active');
                $table->integer('sort_order')->default(0);
                $table->timestamps();

                $table->index(['status', 'sort_order'], 'idx_builder_components_status');
                $table->index(['category', 'status'], 'idx_builder_components_category');
                $table->foreign('created_by', 'fk_builder_components_creator')->references('id')->on('users')->nullOnDelete();
            });
        }

        DB::table('themes')->insertOrIgnore([
            ['name' => 'Celebration Coral', 'slug' => 'celebration-coral', 'description' => 'Tema hangat untuk ulang tahun, syukuran, dan perayaan keluarga.', 'primary_color' => '#b5443a', 'secondary_color' => '#fff4e9', 'is_premium' => 0, 'status' => 'active', 'created_at' => now()],
            ['name' => 'Academic Blue', 'slug' => 'academic-blue', 'description' => 'Tema rapi untuk wisuda, seminar, dan acara pendidikan.', 'primary_color' => '#185fa5', 'secondary_color' => '#eef6fb', 'is_premium' => 0, 'status' => 'active', 'created_at' => now()],
            ['name' => 'Playful Citrus', 'slug' => 'playful-citrus', 'description' => 'Tema cerah untuk aqiqah, ulang tahun, dan acara anak.', 'primary_color' => '#336b45', 'secondary_color' => '#fff5d6', 'is_premium' => 1, 'status' => 'active', 'created_at' => now()],
            ['name' => 'Corporate Clean', 'slug' => 'corporate-clean', 'description' => 'Tema profesional untuk peluncuran, gathering, dan agenda perusahaan.', 'primary_color' => '#245b78', 'secondary_color' => '#f2f5f7', 'is_premium' => 1, 'status' => 'active', 'created_at' => now()],
        ]);
        // MySQL DDL is not transactional. This also repairs a previous run that
        // stopped after CREATE TABLE but before indexes/foreign keys were added.
        DB::statement('ALTER TABLE builder_components MODIFY created_by INT NULL');
        $componentKeyIndex = DB::selectOne("SELECT COUNT(*) AS total FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='builder_components' AND INDEX_NAME='builder_components_component_key_unique'");
        if ((int)($componentKeyIndex->total ?? 0) === 0) {
            DB::statement('ALTER TABLE builder_components ADD UNIQUE KEY builder_components_component_key_unique (component_key)');
        }
        $creatorConstraint = DB::selectOne("SELECT COUNT(*) AS total FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='builder_components' AND CONSTRAINT_NAME='fk_builder_components_creator'");
        if ((int)($creatorConstraint->total ?? 0) === 0) {
            DB::statement('ALTER TABLE builder_components ADD CONSTRAINT fk_builder_components_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL');
        }

        $this->seedStarterComponents();
    }

    public function down(): void
    {
        Schema::dropIfExists('builder_components');

        Schema::table('wedding_templates', function (Blueprint $table): void {
            if (Schema::hasColumn('wedding_templates', 'event_type')) {
                $table->dropIndex('idx_templates_event_type');
                $table->dropColumn('event_type');
            }
        });

        Schema::table('weddings', function (Blueprint $table): void {
            if (Schema::hasColumn('weddings', 'invitation_type')) {
                $table->dropIndex('idx_weddings_invitation_type');
            }
            $columns = array_values(array_filter(['invitation_type', 'invitation_meta'], static fn (string $column): bool => Schema::hasColumn('weddings', $column)));
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }

    private function seedStarterComponents(): void
    {
        $baseStyle = [
            'backgroundColor' => '#ffffff',
            'textColor' => '#2f251d',
            'accentColor' => '#b68b2d',
            'alignment' => 'center',
            'animation' => 'fade-up',
            'borderStyle' => 'none',
            'borderColor' => '#b68b2d',
            'borderWidth' => 2,
            'borderRadius' => 0,
            'borderAnimation' => 'none',
            'borderInset' => 18,
        ];
        $rows = [
            ['custom-headline-event', 'Headline Acara', 'general', 'callout', 'HD', 'Judul visual besar untuk pembuka agenda.', ['title' => 'Nama Acara', 'subtitle' => 'Hari, tanggal, dan tema acara', 'body' => 'Tulis ringkasan singkat acara di sini.', 'button_label' => 'Lihat Detail', 'button_url' => '']],
            ['custom-event-agenda', 'Susunan Acara', 'general', 'agenda', 'AG', 'Agenda bertahap untuk semua jenis undangan.', ['title' => 'Susunan Acara', 'subtitle' => 'Rangkaian kegiatan', 'body' => "08.00|Registrasi\n09.00|Acara utama\n11.00|Penutup", 'button_label' => '', 'button_url' => '']],
            ['custom-speaker-profile', 'Profil Narasumber', 'corporate', 'profile', 'SP', 'Profil pembicara, pengisi acara, atau wisudawan.', ['title' => 'Nama Narasumber', 'subtitle' => 'Peran atau jabatan', 'body' => 'Tulis profil singkat dan informasi penting.', 'button_label' => '', 'button_url' => '']],
            ['custom-dress-code', 'Dress Code', 'general', 'badges', 'DC', 'Panduan pakaian dan warna untuk tamu.', ['title' => 'Dress Code', 'subtitle' => 'Panduan untuk tamu', 'body' => "Formal\nWarna netral\nNyaman", 'button_label' => '', 'button_url' => '']],
            ['custom-aqiqah-prayer', 'Doa & Harapan Aqiqah', 'aqiqah', 'callout', 'AQ', 'Section doa dan harapan untuk buah hati.', ['title' => 'Doa & Harapan', 'subtitle' => 'Untuk buah hati kami', 'body' => 'Semoga tumbuh menjadi pribadi yang sehat, saleh, dan membawa kebaikan.', 'button_label' => '', 'button_url' => '']],
            ['custom-graduation-message', 'Pesan Wisuda', 'graduation', 'callout', 'GR', 'Pesan pencapaian dan langkah baru.', ['title' => 'A New Chapter Begins', 'subtitle' => 'Terima kasih atas dukungan Anda', 'body' => 'Mari merayakan perjalanan, pencapaian, dan awal yang baru.', 'button_label' => '', 'button_url' => '']],
            ['custom-sponsor-strip', 'Partner & Sponsor', 'corporate', 'badges', 'PR', 'Daftar partner, sponsor, atau pendukung acara.', ['title' => 'Partner Acara', 'subtitle' => 'Didukung oleh', 'body' => "Partner Satu\nPartner Dua\nPartner Tiga", 'button_label' => '', 'button_url' => '']],
            ['custom-contact-person', 'Kontak Person', 'general', 'contacts', 'CP', 'Daftar kontak yang dapat dihubungi tamu.', ['title' => 'Kontak Person', 'subtitle' => 'Butuh bantuan?', 'body' => "Panitia|0812 0000 0000\nInformasi|0813 0000 0000", 'button_label' => 'Hubungi', 'button_url' => '']],
        ];

        foreach ($rows as $index => $row) {
            DB::table('builder_components')->insertOrIgnore([
                'component_key' => $row[0],
                'name' => $row[1],
                'category' => $row[2],
                'renderer' => $row[3],
                'icon' => $row[4],
                'description' => $row[5],
                'default_content_json' => json_encode($row[6], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'default_style_json' => json_encode($baseStyle, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'is_premium' => false,
                'status' => 'active',
                'sort_order' => 200 + ($index * 10),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
};

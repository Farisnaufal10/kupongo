<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const LEGACY_ENUM = ['tersedia', 'terisi', 'tidak_aktif'];
    private const TARGET_ENUM = ['aktif', 'tidak_aktif'];

    /**
     * Menyederhanakan enum meja.status dari ('tersedia', 'terisi', 'tidak_aktif')
     * menjadi ('aktif', 'tidak_aktif') secara state-aware dan aman terhadap
     * kegagalan di tengah proses DDL tanpa menghapus kolom/tabel berisi data.
     *
     * Catatan: JANGAN dijalankan langsung di TiDB Cloud Production sebelum ditinjau
     * dan mendapat persetujuan (serta diuji pada TiDB Cloud Branch terpisah).
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            $this->migrateSqlite(
                allowedStatuses: self::TARGET_ENUM,
                defaultStatus: 'aktif',
                statusMapSql: "CASE WHEN status IN ('tersedia', 'terisi', 'aktif') THEN 'aktif' ELSE 'tidak_aktif' END"
            );

            return;
        }

        $this->migrateMysqlFamily(
            sourceStatuses: self::LEGACY_ENUM,
            targetStatuses: self::TARGET_ENUM,
            targetDefault: 'aktif',
            updateCaseSql: "CASE WHEN `status` IN ('tersedia', 'terisi', 'aktif') THEN 'aktif' ELSE 'tidak_aktif' END",
            corruptedMismatchSql: "(`status` IN ('tersedia', 'terisi', 'aktif') AND `status_tmp` = 'tidak_aktif')",
            pendingMismatchSql: "((`status` IN ('tersedia', 'terisi', 'aktif') AND `status_tmp` != 'aktif') OR (`status` = 'tidak_aktif' AND `status_tmp` != 'tidak_aktif'))"
        );
    }

    /**
     * Mengembalikan enum meja.status ke ('tersedia', 'terisi', 'tidak_aktif')
     * dengan mekanisme pemulihan state-aware yang sama.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            $this->migrateSqlite(
                allowedStatuses: self::LEGACY_ENUM,
                defaultStatus: 'tersedia',
                statusMapSql: "CASE WHEN status = 'tidak_aktif' THEN 'tidak_aktif' ELSE 'tersedia' END"
            );

            return;
        }

        $this->migrateMysqlFamily(
            sourceStatuses: self::TARGET_ENUM,
            targetStatuses: self::LEGACY_ENUM,
            targetDefault: 'tersedia',
            updateCaseSql: "CASE WHEN `status` = 'tidak_aktif' THEN 'tidak_aktif' ELSE 'tersedia' END",
            corruptedMismatchSql: "((`status` = 'aktif' AND `status_tmp` = 'tidak_aktif') OR (`status` = 'tidak_aktif' AND `status_tmp` IN ('tersedia', 'terisi')))",
            pendingMismatchSql: "((`status` = 'tidak_aktif' AND `status_tmp` != 'tidak_aktif') OR (`status` != 'tidak_aktif' AND `status_tmp` != 'tersedia'))"
        );
    }

    /**
     * Eksekusi dan pemulihan aman untuk MySQL / MariaDB / TiDB.
     *
     * @param  list<string>  $sourceStatuses
     * @param  list<string>  $targetStatuses
     */
    private function migrateMysqlFamily(
        array $sourceStatuses,
        array $targetStatuses,
        string $targetDefault,
        string $updateCaseSql,
        string $corruptedMismatchSql,
        string $pendingMismatchSql
    ): void {
        $columns = $this->getMysqlColumns();
        $statusCol = $columns['status'] ?? null;
        $tmpCol = $columns['status_tmp'] ?? null;

        $expectedSourceType = $this->enumSignature($sourceStatuses);
        $expectedTargetType = $this->enumSignature($targetStatuses);

        // Kondisi 6: Kedua kolom tidak ditemukan -> hentikan tanpa menghapus apa pun
        if ($statusCol === null && $tmpCol === null) {
            throw new \RuntimeException(
                'Struktur tabel meja tidak valid: kolom `status` maupun `status_tmp` tidak ditemukan.'
            );
        }

        // Kondisi 4: Hanya `status_tmp` tersedia (gagal setelah DROP `status`, sebelum CHANGE/RENAME)
        if ($statusCol === null && $tmpCol !== null) {
            $tmpType = $this->normalizeType((string) $tmpCol->Type);
            if ($tmpType !== $expectedTargetType) {
                throw new \RuntimeException(
                    "Kolom `status_tmp` bertipe `{$tmpCol->Type}` tidak sesuai target `{$expectedTargetType}`; proses dihentikan demi menjaga data."
                );
            }

            $invalidCount = $this->countInvalidValues('status_tmp', $targetStatuses);
            if ($invalidCount > 0) {
                throw new \RuntimeException(
                    "Ditemukan {$invalidCount} baris bernilai tidak valid atau NULL pada `status_tmp`; rename dibatalkan."
                );
            }

            DB::statement(
                "ALTER TABLE `meja` CHANGE COLUMN `status_tmp` `status` {$this->enumSql($targetStatuses)} NOT NULL DEFAULT '{$targetDefault}'"
            );

            return;
        }

        // Kondisi 5: Hanya `status` tersedia -> proses normal (atau sudah selesai)
        if ($statusCol !== null && $tmpCol === null) {
            $statusType = $this->normalizeType((string) $statusCol->Type);

            if ($statusType === $expectedTargetType && (string) ($statusCol->Null ?? '') === 'NO' && (string) ($statusCol->Default ?? '') === $targetDefault) {
                return;
            }

            if ($statusType !== $expectedSourceType) {
                throw new \RuntimeException(
                    "Tipe kolom `meja.status` (`{$statusCol->Type}`) tidak dikenali (diharapkan `{$expectedSourceType}` atau `{$expectedTargetType}`); migrasi dihentikan."
                );
            }

            DB::statement(
                "ALTER TABLE `meja` ADD COLUMN `status_tmp` {$this->enumSql($targetStatuses)} NOT NULL DEFAULT '{$targetDefault}' AFTER `kapasitas`"
            );

            DB::statement("UPDATE `meja` SET `status_tmp` = {$updateCaseSql}");

            $this->assertNoPendingMismatch($pendingMismatchSql);

            DB::statement('ALTER TABLE `meja` DROP COLUMN `status`');

            DB::statement(
                "ALTER TABLE `meja` CHANGE COLUMN `status_tmp` `status` {$this->enumSql($targetStatuses)} NOT NULL DEFAULT '{$targetDefault}'"
            );

            return;
        }

        // Kondisi 3: `status` dan `status_tmp` sama-sama tersedia -> validasi tipe & konsistensi
        $statusType = $this->normalizeType((string) $statusCol->Type);
        $tmpType = $this->normalizeType((string) $tmpCol->Type);

        if ($statusType !== $expectedSourceType || $tmpType !== $expectedTargetType) {
            throw new \RuntimeException(
                "Struktur transisi `meja` tidak sesuai: `status`=`{$statusCol->Type}` (diharapkan `{$expectedSourceType}`), `status_tmp`=`{$tmpCol->Type}` (diharapkan `{$expectedTargetType}`). Migrasi dihentikan tanpa menghapus data."
            );
        }

        $corruptedCount = (int) (DB::selectOne("SELECT COUNT(*) AS cnt FROM `meja` WHERE {$corruptedMismatchSql}")->cnt ?? 0);
        if ($corruptedCount > 0) {
            throw new \RuntimeException(
                "Ditemukan {$corruptedCount} baris tidak konsisten antara `status` dan `status_tmp`; migrasi dihentikan tanpa menghapus data."
            );
        }

        $pendingCount = (int) (DB::selectOne("SELECT COUNT(*) AS cnt FROM `meja` WHERE {$pendingMismatchSql}")->cnt ?? 0);
        if ($pendingCount > 0) {
            DB::statement("UPDATE `meja` SET `status_tmp` = {$updateCaseSql}");
            $this->assertNoPendingMismatch($pendingMismatchSql);
        }

        DB::statement('ALTER TABLE `meja` DROP COLUMN `status`');

        DB::statement(
            "ALTER TABLE `meja` CHANGE COLUMN `status_tmp` `status` {$this->enumSql($targetStatuses)} NOT NULL DEFAULT '{$targetDefault}'"
        );
    }

    private function assertNoPendingMismatch(string $pendingMismatchSql): void
    {
        $remaining = (int) (DB::selectOne("SELECT COUNT(*) AS cnt FROM `meja` WHERE {$pendingMismatchSql}")->cnt ?? 0);

        if ($remaining > 0) {
            throw new \RuntimeException(
                "Konversi data ke `status_tmp` belum konsisten pada {$remaining} baris; `DROP COLUMN status` dibatalkan."
            );
        }
    }

    /**
     * @param  list<string>  $allowedValues
     */
    private function countInvalidValues(string $column, array $allowedValues): int
    {
        $quoted = implode(', ', array_map(fn (string $v) => "'{$v}'", $allowedValues));

        return (int) (DB::selectOne(
            "SELECT COUNT(*) AS cnt FROM `meja` WHERE `{$column}` IS NULL OR `{$column}` NOT IN ({$quoted})"
        )->cnt ?? 0);
    }

    /**
     * @return array<string, object>
     */
    private function getMysqlColumns(): array
    {
        $rows = DB::select('SHOW COLUMNS FROM `meja`');
        $map = [];

        foreach ($rows as $row) {
            if (isset($row->Field)) {
                $map[(string) $row->Field] = $row;
            }
        }

        return $map;
    }

    /**
     * @param  list<string>  $statuses
     */
    private function enumSignature(array $statuses): string
    {
        return 'enum(' . implode(',', array_map(fn (string $s) => "'{$s}'", $statuses)) . ')';
    }

    /**
     * @param  list<string>  $statuses
     */
    private function enumSql(array $statuses): string
    {
        return 'ENUM(' . implode(', ', array_map(fn (string $s) => "'{$s}'", $statuses)) . ')';
    }

    private function normalizeType(string $type): string
    {
        return strtolower((string) preg_replace('/\s+/', '', $type));
    }

    /**
     * Rebuild tabel meja pada SQLite secara state-aware agar constraint CHECK enum
     * terbarui sambil menjaga nama unique index `meja_nomor_meja_unique`,
     * seluruh data meja, serta relasi orders.id_meja.
     *
     * @param  list<string>  $allowedStatuses
     */
    private function migrateSqlite(array $allowedStatuses, string $defaultStatus, string $statusMapSql): void
    {
        $hasMeja = Schema::hasTable('meja');
        $hasTmp = Schema::hasTable('meja_status_tmp');

        if (! $hasMeja && ! $hasTmp) {
            throw new \RuntimeException('Struktur tabel SQLite tidak valid: `meja` maupun `meja_status_tmp` tidak ditemukan.');
        }

        Schema::disableForeignKeyConstraints();

        try {
            // Pemulihan jika gagal setelah DROP `meja` tetapi sebelum RENAME `meja_status_tmp`
            if (! $hasMeja && $hasTmp) {
                $this->validateSqliteTableColumns('meja_status_tmp');
                Schema::rename('meja_status_tmp', 'meja');
                $this->ensureSqliteUniqueIndex();

                return;
            }

            // Jika `meja` dan `meja_status_tmp` sama-sama ada: tolak jika `meja_status_tmp` berisi data berbeda
            if ($hasMeja && $hasTmp) {
                $tmpCount = (int) DB::table('meja_status_tmp')->count();
                if ($tmpCount > 0) {
                    throw new \RuntimeException(
                        'Tabel `meja` dan `meja_status_tmp` sama-sama ada dan `meja_status_tmp` tidak kosong; migrasi dihentikan demi keamanan data.'
                    );
                }

                Schema::drop('meja_status_tmp');
            }

            $this->validateSqliteTableColumns('meja');

            Schema::create('meja_status_tmp', function (Blueprint $table) use ($allowedStatuses, $defaultStatus) {
                $table->id('id_meja');
                $table->string('nomor_meja', 20);
                $table->string('qr_code_path', 255)->nullable();
                $table->unsignedInteger('kapasitas')->nullable();
                $table->enum('status', $allowedStatuses)->default($defaultStatus);
                $table->timestamps();
            });

            DB::statement(
                "INSERT INTO `meja_status_tmp` (`id_meja`, `nomor_meja`, `qr_code_path`, `kapasitas`, `status`, `created_at`, `updated_at`)
                 SELECT `id_meja`, `nomor_meja`, `qr_code_path`, `kapasitas`, {$statusMapSql}, `created_at`, `updated_at`
                 FROM `meja`"
            );

            Schema::drop('meja');
            Schema::rename('meja_status_tmp', 'meja');
            $this->ensureSqliteUniqueIndex();
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    private function validateSqliteTableColumns(string $tableName): void
    {
        $cols = collect(DB::select("PRAGMA table_info(`{$tableName}`)"))->pluck('name')->all();
        $required = ['id_meja', 'nomor_meja', 'qr_code_path', 'kapasitas', 'status', 'created_at', 'updated_at'];

        foreach ($required as $col) {
            if (! in_array($col, $cols, true)) {
                throw new \RuntimeException("Struktur tabel `{$tableName}` tidak lengkap: kolom `{$col}` tidak ditemukan.");
            }
        }
    }

    private function ensureSqliteUniqueIndex(): void
    {
        $indexes = collect(DB::select("PRAGMA index_list('meja')"))->pluck('name')->all();

        if (! in_array('meja_nomor_meja_unique', $indexes, true)) {
            Schema::table('meja', function (Blueprint $table) {
                $table->unique('nomor_meja', 'meja_nomor_meja_unique');
            });
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kolom data pribadi investor. Semua nullable agar data lama tetap valid.
     *
     * @var array<string, array{type: string, length?: int}>
     */
    private const COLUMNS = [
        'tempat_lahir' => ['type' => 'string', 'length' => 100],
        'tanggal_lahir' => ['type' => 'date'],
        'jenis_kelamin' => ['type' => 'string', 'length' => 20],
        'kewarganegaraan' => ['type' => 'string', 'length' => 50],
        'provinsi' => ['type' => 'string', 'length' => 100],
        'kota' => ['type' => 'string', 'length' => 100],
        'kecamatan' => ['type' => 'string', 'length' => 100],
        'kelurahan' => ['type' => 'string', 'length' => 100],
        'kode_pos' => ['type' => 'string', 'length' => 10],
        'alamat_lengkap' => ['type' => 'text'],
        'sumber_dana' => ['type' => 'string', 'length' => 100],
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('investor_profiles', function (Blueprint $table): void {
            foreach (self::COLUMNS as $name => $definition) {
                if (Schema::hasColumn('investor_profiles', $name)) {
                    continue;
                }

                match ($definition['type']) {
                    'date' => $table->date($name)->nullable(),
                    'text' => $table->text($name)->nullable(),
                    default => $table->string($name, $definition['length'])->nullable(),
                };
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('investor_profiles', function (Blueprint $table): void {
            $existing = array_values(array_filter(
                array_keys(self::COLUMNS),
                fn (string $name): bool => Schema::hasColumn('investor_profiles', $name),
            ));

            if ($existing !== []) {
                $table->dropColumn($existing);
            }
        });
    }
};

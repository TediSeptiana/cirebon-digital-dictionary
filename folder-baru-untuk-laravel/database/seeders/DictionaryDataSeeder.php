<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use UnexpectedValueException;

class DictionaryDataSeeder extends Seeder
{
    public function run(): void
    {
        $contents = file_get_contents(database_path('seeders/data/dictionary.json'));

        if ($contents === false) {
            throw new RuntimeException('Unable to read the dictionary seed data.');
        }

        /**
         * @var array{
         *     tema: list<array{id_tema: int, nama_tema: string}>,
         *     kosakata: list<array{
         *         id_kandidat: string,
         *         id_tema: int|null,
         *         konsep_indonesia: string|null,
         *         lema_cirebon: string|null,
         *         makna: string|null,
         *         headword_asal: string|null,
         *         relation: string|null,
         *         catatan: string|null,
         *         audio_path: string|null,
         *         kelas_kata: string|null,
         *         tingkat_tutur: string|null
         *     }>,
         *     contoh: list<array{
         *         id_contoh: int,
         *         id_kandidat: string|null,
         *         contoh_cirebon: string|null,
         *         terjemahan_contoh: string|null,
         *         status_contoh: string|null
         *     }>
         * } $dataset
         */
        $dataset = json_decode($contents, true, flags: JSON_THROW_ON_ERROR);

        if (! is_array($dataset) || ! isset($dataset['tema'], $dataset['kosakata'], $dataset['contoh'])) {
            throw new UnexpectedValueException('The dictionary seed data has an invalid structure.');
        }

        DB::transaction(function () use ($dataset): void {
            $themes = array_map(
                static fn (array $theme): array => ['nama_tema' => $theme['nama_tema']],
                $dataset['tema']
            );

            DB::table('tema')->upsert($themes, ['nama_tema'], ['nama_tema']);

            $themeIdsByName = DB::table('tema')
                ->whereIn('nama_tema', array_column($dataset['tema'], 'nama_tema'))
                ->pluck('id_tema', 'nama_tema')
                ->all();

            $themeNamesBySourceId = [];

            foreach ($dataset['tema'] as $theme) {
                $themeNamesBySourceId[$theme['id_tema']] = $theme['nama_tema'];
            }

            $words = [];

            foreach ($dataset['kosakata'] as $word) {
                if ($word['id_tema'] !== null) {
                    $themeName = $themeNamesBySourceId[$word['id_tema']] ?? null;

                    if ($themeName === null || ! isset($themeIdsByName[$themeName])) {
                        throw new UnexpectedValueException(
                            "The dictionary seed data references an unknown theme for {$word['id_kandidat']}."
                        );
                    }

                    $word['id_tema'] = $themeIdsByName[$themeName];
                }

                $words[] = $word;
            }

            $wordColumnsToUpdate = [
                'id_tema',
                'konsep_indonesia',
                'lema_cirebon',
                'makna',
                'headword_asal',
                'relation',
                'catatan',
                'audio_path',
                'kelas_kata',
                'tingkat_tutur',
            ];

            foreach (array_chunk($words, 100) as $wordChunk) {
                DB::table('kosakata')->upsert($wordChunk, ['id_kandidat'], $wordColumnsToUpdate);
            }

            $wordIds = array_column($words, 'id_kandidat');
            $examples = array_map(
                static function (array $example): array {
                    if ($example['id_kandidat'] === null) {
                        throw new UnexpectedValueException('Dictionary examples must reference a word.');
                    }

                    unset($example['id_contoh']);

                    return $example;
                },
                $dataset['contoh']
            );

            DB::table('contoh')->whereIn('id_kandidat', $wordIds)->delete();

            foreach (array_chunk($examples, 100) as $exampleChunk) {
                DB::table('contoh')->insert($exampleChunk);
            }
        });
    }
}

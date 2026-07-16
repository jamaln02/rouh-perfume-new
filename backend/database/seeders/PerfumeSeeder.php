<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PerfumeSeeder extends Seeder
{
    private function decodeTsString(string $value): string
    {
        $decoded = json_decode('"' . addcslashes($value, "\"\\") . '"', true);
        return is_string($decoded) ? $decoded : $value;
    }

    private function parsePerfumesFromFrontend(): array
    {
        $file = base_path('../src/data/perfumes.ts');
        if (!is_file($file)) {
            return [];
        }

        $content = file_get_contents($file);
        if ($content === false) {
            return [];
        }

        $pattern = '/\{\s*name:\s*"(?P<name>(?:\\.|[^"])*)",\s*nameAr:\s*"(?P<name_ar>(?:\\.|[^"])*)",\s*description:\s*"(?P<description>(?:\\.|[^"])*)",\s*descriptionAr:\s*"(?P<description_ar>(?:\\.|[^"])*)",\s*category:\s*"(?P<category>men|women|unisex)",\s*personality:\s*\[(?P<personality>[^\]]*)\]/ms';

        preg_match_all($pattern, $content, $matches, PREG_SET_ORDER);

        $rows = [];
        foreach ($matches as $match) {
            $personalities = [];
            preg_match_all('/"((?:\\.|[^"])*)"/', (string) $match['personality'], $pMatches);
            foreach (($pMatches[1] ?? []) as $item) {
                $personalities[] = $this->decodeTsString((string) $item);
            }

            $rows[] = [
                'name' => $this->decodeTsString((string) $match['name']),
                'name_ar' => $this->decodeTsString((string) $match['name_ar']),
                'description' => $this->decodeTsString((string) $match['description']),
                'description_ar' => $this->decodeTsString((string) $match['description_ar']),
                'category' => (string) $match['category'],
                'personality' => json_encode($personalities),
            ];
        }

        return $rows;
    }

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = now();
        $perfumes = $this->parsePerfumesFromFrontend();

        foreach ($perfumes as $perfume) {
            DB::table('perfumes')->updateOrInsert(
                ['name' => $perfume['name']],
                [
                    'name_ar' => $perfume['name_ar'],
                    'description' => $perfume['description'],
                    'description_ar' => $perfume['description_ar'],
                    'category' => $perfume['category'],
                    'personality' => $perfume['personality'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }
}

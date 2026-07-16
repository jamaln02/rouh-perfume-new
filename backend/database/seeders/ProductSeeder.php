<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    private array $imageCache = [];

    private function fetchJson(string $url): ?array
    {
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => 8,
                'header' => "User-Agent: RouhSeeder/1.0\r\n",
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);

        $json = @file_get_contents($url, false, $context);
        if (!is_string($json) || $json === '') {
            return null;
        }

        $decoded = json_decode($json, true);
        return is_array($decoded) ? $decoded : null;
    }

    private function wikidataImageMeta(string $query): ?array
    {
        $cacheKey = mb_strtolower(trim($query));
        if (isset($this->imageCache[$cacheKey])) {
            return $this->imageCache[$cacheKey];
        }

        $searchUrl = 'https://www.wikidata.org/w/api.php?action=wbsearchentities&format=json&language=en&type=item&limit=5&search=' . urlencode($query . ' perfume');
        $search = $this->fetchJson($searchUrl);
        $entities = $search['search'] ?? null;
        if (!is_array($entities) || $entities === []) {
            $this->imageCache[$cacheKey] = null;
            return null;
        }

        foreach ($entities as $entity) {
            if (!is_array($entity) || !isset($entity['id']) || !is_string($entity['id'])) {
                continue;
            }

            $entityId = $entity['id'];
            $entityUrl = 'https://www.wikidata.org/wiki/Special:EntityData/' . rawurlencode($entityId) . '.json';
            $entityData = $this->fetchJson($entityUrl);
            if (!is_array($entityData)) {
                continue;
            }

            $claims = $entityData['entities'][$entityId]['claims']['P18'][0]['mainsnak']['datavalue']['value'] ?? null;
            if (!is_string($claims) || trim($claims) === '') {
                continue;
            }

            $result = [
                'image_url' => 'https://commons.wikimedia.org/wiki/Special:FilePath/' . rawurlencode($claims) . '?width=800',
                'image_source_url' => 'https://www.wikidata.org/wiki/' . rawurlencode($entityId),
            ];
            $this->imageCache[$cacheKey] = $result;
            return $result;
        }

        $this->imageCache[$cacheKey] = null;
        return null;
    }

    private function extractBrand(string $name): string
    {
        $normalized = strtolower(trim($name));
        $brandPatterns = [
            'maison francis kurkdjian' => 'maison francis kurkdjian',
            'yves saint laurent' => 'yves saint laurent',
            'jean paul gaultier' => 'jean paul gaultier',
            'victoria\'s secret' => 'victoria\'s secret',
            'dolce & gabbana' => 'dolce & gabbana',
            'paco rabanne' => 'paco rabanne',
            'emporio armani' => 'emporio armani',
            'giorgio armani' => 'giorgio armani',
            'hugo boss' => 'hugo boss',
            'tom ford' => 'tom ford',
            'viktor & rolf' => 'viktor & rolf',
            'carolina herrera' => 'carolina herrera',
            'roberto cavalli' => 'roberto cavalli',
            'burberry' => 'burberry',
            'chanel' => 'chanel',
            'dior' => 'dior',
            'gucci' => 'gucci',
            'versace' => 'versace',
            'lacoste' => 'lacoste',
            'escada' => 'escada',
            'bvlgari' => 'bvlgari',
            'cartier' => 'cartier',
            'montblanc' => 'montblanc',
            'givenchy' => 'givenchy',
            'lancome' => 'lancome',
            'calvin klein' => 'calvin klein',
        ];

        foreach ($brandPatterns as $needle => $brand) {
            if (str_contains($normalized, $needle)) {
                return $brand;
            }
        }

        return trim(Str::before($name, ' '));
    }

    private function officialDomainForBrand(string $brand): string
    {
        $map = [
            'dior' => 'dior.com',
            'paco rabanne' => 'rabanne.com',
            'emporio armani' => 'armani.com',
            'giorgio armani' => 'armani.com',
            'maison francis kurkdjian' => 'maisonfranciskurkdjian.com',
            'dolce & gabbana' => 'dolcegabbana.com',
            'viktor & rolf' => 'viktor-rolf.com',
            'chanel' => 'chanel.com',
            'lacoste' => 'lacoste.com',
            'hugo boss' => 'hugoboss.com',
            'yves saint laurent' => 'yslbeauty.com',
            'jean paul gaultier' => 'jeanpaulgaultier.com',
            'victoria\'s secret' => 'victoriassecret.com',
            'escada' => 'escada.com',
            'gucci' => 'gucci.com',
            'versace' => 'versace.com',
            'tom ford' => 'tomford.com',
            'carolina herrera' => 'carolinaherrera.com',
            'roberto cavalli' => 'robertocavalli.com',
            'burberry' => 'burberry.com',
            'bvlgari' => 'bulgari.com',
            'cartier' => 'cartier.com',
            'montblanc' => 'montblanc.com',
            'givenchy' => 'givenchybeauty.com',
            'lancome' => 'lancome.com',
            'calvin klein' => 'calvinklein.com',
        ];

        $key = strtolower(trim($brand));
        return $map[$key] ?? 'fragrantica.com';
    }

    private function resolveImageMeta(string $perfumeName): array
    {
        $wikidata = $this->wikidataImageMeta($perfumeName);
        if ($wikidata) {
            return $wikidata;
        }

        $wikidataByBrand = $this->wikidataImageMeta($this->extractBrand($perfumeName));
        if ($wikidataByBrand) {
            return $wikidataByBrand;
        }

        $brand = $this->extractBrand($perfumeName);
        $domain = $this->officialDomainForBrand($brand);

        return [
            'image_url' => '/images/perfume-default.jpg',
            'image_source_url' => 'https://' . $domain,
        ];
    }

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = DB::table('categories')->select(['id', 'slug'])->get();
        $catMap = [];
        foreach ($categories as $category) {
            $catMap[$category->slug] = $category->id;
        }

        $perfumes = DB::table('perfumes')->get();
        foreach ($perfumes as $index => $perfume) {
            $categorySlug = $perfume->category ?: 'unisex';
            $categoryId = $catMap[$categorySlug] ?? null;
            $imageMeta = $this->resolveImageMeta($perfume->name);

            $basePrice = 150000 + ($index * 5000);
            $existing = DB::table('products')->where('name', $perfume->name)->first();
            if ($existing) {
                DB::table('products')->where('id', $existing->id)->update([
                    'name_ar' => $perfume->name_ar,
                    'description' => $perfume->description,
                    'description_ar' => $perfume->description_ar,
                    'price' => $basePrice,
                    'size_prices' => json_encode(['50ml' => $basePrice, '100ml' => $basePrice]),
                    'category_id' => $categoryId,
                    'image_url' => $imageMeta['image_url'],
                    'image_source_url' => $imageMeta['image_source_url'],
                    'updated_at' => now(),
                ]);
            } else {
                DB::table('products')->insert([
                    'id' => (string) Str::uuid(),
                    'name' => $perfume->name,
                    'name_ar' => $perfume->name_ar,
                    'description' => $perfume->description,
                    'description_ar' => $perfume->description_ar,
                    'price' => $basePrice,
                    'image_url' => $imageMeta['image_url'],
                    'image_source_url' => $imageMeta['image_source_url'],
                    'category_id' => $categoryId,
                    'fragrance' => 'oriental',
                    'sizes' => json_encode(['50ml', '100ml']),
                    'size_prices' => json_encode(['50ml' => $basePrice, '100ml' => $basePrice]),
                    'featured' => $index < 3,
                    'is_new' => $index < 2,
                    'best_seller' => $index % 2 === 0,
                    'stock' => 20,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
}

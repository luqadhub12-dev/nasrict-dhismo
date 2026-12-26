<?php
/**
 * NASRICT GIS: import Google Open Buildings V3 polygon CSV into PostGIS.
 * Safe by default: dry-run only. Pass --apply to write rows.
 * Only the verified gis-dev Neon endpoint is accepted.
 */

use Illuminate\Support\Facades\DB;

$root = dirname(__DIR__);
$autoload = $root . '/vendor/autoload.php';
if (!is_file($autoload)) {
    fwrite(STDERR, "STOP: vendor/autoload.php lama helin.\n");
    exit(1);
}
require $autoload;

$app = require $root . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

function stopImport(string $message, int $code = 1): never
{
    fwrite(STDERR, "STOP: {$message}\n");
    exit($code);
}

$args = array_slice($_SERVER['argv'], 1);
$positional = [];
$options = ['apply' => false, 'min-confidence' => '0.0', 'limit' => '0'];
foreach ($args as $arg) {
    if ($arg === '--apply') {
        $options['apply'] = true;
    } elseif (str_starts_with($arg, '--min-confidence=')) {
        $options['min-confidence'] = substr($arg, strlen('--min-confidence='));
    } elseif (str_starts_with($arg, '--limit=')) {
        $options['limit'] = substr($arg, strlen('--limit='));
    } elseif ($arg === '--help' || $arg === '-h') {
        $positional = [];
        break;
    } elseif (str_starts_with($arg, '--')) {
        stopImport("Option aan la aqoon: {$arg}", 2);
    } else {
        $positional[] = $arg;
    }
}

if (count($positional) !== 1) {
    echo "Isticmaalka:\n";
    echo "  APP_ENV=gis-dev php scripts/import-open-buildings.php FILE.csv.gz [--min-confidence=0.65] [--limit=5000] [--apply]\n\n";
    echo "Default waa DRY-RUN. --apply ayaa loo baahan yahay si database-ka wax loogu qoro.\n";
    exit(count($positional) === 1 ? 0 : 2);
}

$input = $positional[0];
if (!str_starts_with($input, '/')) {
    $input = getcwd() . '/' . $input;
}
if (!is_file($input) || !is_readable($input)) {
    stopImport("CSV-ga lama helin ama lama akhrin karo: {$input}");
}

$minConfidence = (float)$options['min-confidence'];
if ($minConfidence < 0.0 || $minConfidence > 1.0) {
    stopImport('--min-confidence waa inuu u dhexeeyaa 0.0 iyo 1.0.');
}
$limit = (int)$options['limit'];
if ($limit < 0) {
    stopImport('--limit ma noqon karo tiro taban.');
}
$apply = (bool)$options['apply'];

$dbConfig = config('database.connections.pgsql', []);
$expectedHost = 'ep-frosty-block-amx3z6kv.c-5.us-east-1.aws.neon.tech';
$urlHost = parse_url((string)($dbConfig['url'] ?? ''), PHP_URL_HOST);

if (app()->environment() !== 'gis-dev') {
    stopImport('APP_ENV ma aha gis-dev. Production lama oggola.');
}
if (config('database.default') !== 'pgsql') {
    stopImport('Database driver ma aha pgsql.');
}
if (($dbConfig['host'] ?? '') !== $expectedHost || $urlHost !== $expectedHost) {
    stopImport('Direct database host-ku ma aha endpoint-kii la xaqiijiyey ee GIS development.');
}

try {
    $dbCheck = DB::selectOne("SELECT current_database() AS db, (SELECT extversion FROM pg_extension WHERE extname='postgis') AS postgis");
} catch (Throwable $e) {
    stopImport('Database connection ama PostGIS check waa fashilmay. Faahfaahinta sirta ah lama soo bandhigin.');
}
if (($dbCheck->db ?? '') !== 'neondb' || empty($dbCheck->postgis)) {
    stopImport('Database neondb ama PostGIS lama xaqiijin.');
}

foreach (['gis_building_footprints', 'gis_land_parcels', 'building_houses'] as $table) {
    $exists = DB::selectOne('SELECT to_regclass(?) AS name', ['public.' . $table]);
    if (empty($exists->name)) {
        stopImport("Jadwalka {$table} lama helin. GIS Phase 1 ma dhamaystirna.");
    }
}

$isGzip = str_ends_with(strtolower($input), '.gz');
$handle = $isGzip ? @gzopen($input, 'rb') : @fopen($input, 'rb');
if (!$handle) {
    stopImport('CSV file lama furi karin.');
}

$header = fgetcsv($handle, 0, ',', '"', '');
if (!$header || !is_array($header)) {
    stopImport('CSV header lama akhrin karin.');
}
$header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string)$header[0]);
$header = array_map(static fn($v) => strtolower(trim((string)$v)), $header);
$required = ['latitude', 'longitude', 'area_in_meters', 'confidence', 'geometry', 'full_plus_code'];
$indexes = [];
foreach ($required as $field) {
    $idx = array_search($field, $header, true);
    if ($idx === false) {
        stopImport("CSV-ga wuxuu ka maqan yahay column-ka {$field}. Hubi inaad soo dejisay polygons, ma aha points.");
    }
    $indexes[$field] = $idx;
}

$seen = 0;
$eligible = 0;
$skipped = 0;
$invalid = 0;
$affected = 0;
$batch = [];
$batchSize = 250;
$attribution = 'Contains data from Google Research Open Buildings V3, licensed under CC BY 4.0. Inference date: May 2023. Source: https://sites.research.google/open-buildings/';

$flush = static function () use (&$batch, &$affected, $apply, $attribution): void {
    if (!$batch) return;
    if ($apply) {
        $values = [];
        $bindings = [];
        foreach ($batch as $r) {
            $values[] = "(?, ?, 'v3', NULL, ?, ?, ?, ?, 'candidate', 'CC-BY-4.0', ?, ?::json, ST_Multi(ST_CollectionExtract(ST_MakeValid(ST_SetSRID(ST_GeomFromText(?), 4326)), 3)), NOW(), NOW())";
            array_push(
                $bindings,
                'google_open_buildings_v3',
                $r['source_id'],
                $r['confidence'],
                $r['area_m2'],
                $r['lat'],
                $r['lng'],
                $attribution,
                json_encode(['full_plus_code' => $r['plus_code'], 'source_dataset' => 'Google Open Buildings V3', 'inference_period' => 'May 2023'], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                $r['wkt']
            );
        }
        $sql = "INSERT INTO gis_building_footprints (source, source_id, dataset_version, imagery_date, confidence, area_m2, center_lat, center_lng, status, source_license, source_attribution, detection_metadata, footprint, created_at, updated_at) VALUES "
            . implode(',', $values)
            . " ON CONFLICT (source, source_id) DO UPDATE SET dataset_version=EXCLUDED.dataset_version, imagery_date=EXCLUDED.imagery_date, confidence=EXCLUDED.confidence, area_m2=EXCLUDED.area_m2, center_lat=EXCLUDED.center_lat, center_lng=EXCLUDED.center_lng, source_license=EXCLUDED.source_license, source_attribution=EXCLUDED.source_attribution, detection_metadata=EXCLUDED.detection_metadata, footprint=EXCLUDED.footprint, updated_at=NOW() WHERE gis_building_footprints.status='candidate'";
        $affected += DB::affectingStatement($sql, $bindings);
    }
    $batch = [];
};

while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
    if ($row === [null] || count($row) < count($header)) {
        $invalid++;
        continue;
    }
    $seen++;
    $lat = filter_var($row[$indexes['latitude']], FILTER_VALIDATE_FLOAT);
    $lng = filter_var($row[$indexes['longitude']], FILTER_VALIDATE_FLOAT);
    $area = filter_var($row[$indexes['area_in_meters']], FILTER_VALIDATE_FLOAT);
    $confidence = filter_var($row[$indexes['confidence']], FILTER_VALIDATE_FLOAT);
    $wkt = trim((string)$row[$indexes['geometry']]);
    $plusCode = trim((string)$row[$indexes['full_plus_code']]);

    if ($lat === false || $lng === false || $area === false || $confidence === false
        || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180 || $area <= 0
        || $confidence < 0.0 || $confidence > 1.0
        || !preg_match('/^(POLYGON|MULTIPOLYGON)\s*\(/i', $wkt)) {
        $invalid++;
        continue;
    }
    if ($confidence < $minConfidence) {
        $skipped++;
        continue;
    }
    $eligible++;
    $sourceId = hash('sha256', $wkt . '|' . $plusCode);
    $batch[] = [
        'source_id' => $sourceId,
        'lat' => (float)$lat,
        'lng' => (float)$lng,
        'area_m2' => (float)$area,
        'confidence' => (float)$confidence,
        'plus_code' => $plusCode,
        'wkt' => $wkt,
    ];

    if (count($batch) >= $batchSize) {
        $flush();
    }
    if ($limit > 0 && $seen >= $limit) {
        break;
    }
}
$flush();
if ($isGzip) gzclose($handle); else fclose($handle);

$mode = $apply ? 'APPLY' : 'DRY-RUN';
echo "===== NASRICT OPEN BUILDINGS IMPORT =====\n";
echo "Environment: gis-dev\n";
echo "Database: {$dbCheck->db}\n";
echo "PostGIS: {$dbCheck->postgis}\n";
echo "Input file: " . basename($input) . "\n";
echo "Mode: {$mode}\n";
echo "Minimum confidence: {$minConfidence}\n";
echo "Rows scanned: {$seen}\n";
echo "Eligible rows: {$eligible}\n";
echo "Skipped by confidence: {$skipped}\n";
echo "Invalid rows: {$invalid}\n";
if ($apply) {
    echo "Rows inserted or updated: {$affected}\n";
} else {
    echo "DATABASE WRITE: NONE. Ku celi --apply kaliya marka dry-run-ku sax yahay.\n";
}
echo "SOURCE: Google Research Open Buildings V3, CC BY 4.0, inference May 2023.\n";

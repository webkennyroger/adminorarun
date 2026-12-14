<?php

use App\Http\Controllers\Api\ActivityController;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Http\UploadedFile;

beforeEach(function () {
    $this->user = User::factory()->create();
});

function gpxFixture(string $name = 'Corrida da manha', string $type = 'running', string $start = '2024-03-10T08:00:00Z', float $lat0 = -23.55): string
{
    $points = '';
    for ($i = 0; $i < 5; $i++) {
        $lat = number_format($lat0 + $i * 0.001, 6, '.', '');
        $time = gmdate('Y-m-d\TH:i:s\Z', strtotime($start) + $i * 60);
        $ele = 760 + $i * 3;
        $points .= "<trkpt lat=\"{$lat}\" lon=\"-46.630000\"><ele>{$ele}</ele><time>{$time}</time></trkpt>";
    }

    return '<?xml version="1.0" encoding="UTF-8"?>'
        .'<gpx version="1.1" creator="test" xmlns="http://www.topografix.com/GPX/1/1">'
        ."<metadata><time>{$start}</time></metadata>"
        ."<trk><name>{$name}</name><type>{$type}</type><trkseg>{$points}</trkseg></trk></gpx>";
}

function tcxFixture(): string
{
    $points = '';
    for ($i = 0; $i < 4; $i++) {
        $lat = number_format(-23.55 + $i * 0.001, 6, '.', '');
        $time = gmdate('Y-m-d\TH:i:s\Z', strtotime('2024-04-01T10:00:00Z') + $i * 30);
        $points .= "<Trackpoint><Time>{$time}</Time><Position><LatitudeDegrees>{$lat}</LatitudeDegrees>"
            .'<LongitudeDegrees>-46.63</LongitudeDegrees></Position><AltitudeMeters>750</AltitudeMeters></Trackpoint>';
    }

    return '<?xml version="1.0" encoding="UTF-8"?>'
        .'<TrainingCenterDatabase xmlns="http://www.garmin.com/xmlschemas/TrainingCenterDatabase/v2">'
        .'<Activities><Activity Sport="Biking"><Id>2024-04-01T10:00:00Z</Id>'
        ."<Lap StartTime=\"2024-04-01T10:00:00Z\"><TotalTimeSeconds>90</TotalTimeSeconds><Calories>40</Calories><Track>{$points}</Track></Lap>"
        .'</Activity></Activities></TrainingCenterDatabase>';
}

function makeZip(array $entries): string
{
    $path = tempnam(sys_get_temp_dir(), 'imp');
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    foreach ($entries as $name => $content) {
        $zip->addFromString($name, $content);
    }
    $zip->close();
    $bytes = file_get_contents($path);
    unlink($path);

    return $bytes;
}

function upload(string $name, string $content): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, $content);
}

function stravaCsv(): string
{
    return "Activity ID,Activity Date,Activity Name,Activity Type,Activity Description,Elapsed Time,Distance,Max Heart Rate,Filename,Elapsed Time,Moving Time,Distance,Calories\n"
        ."1001,\"Mar 10, 2024, 8:00:00 AM\",\"Longao de domingo\",Run,\"Cansativo\",240,0.45,150,activities/1001.gpx.gz,240,230,445.2,320\n"
        ."1002,\"Mar 12, 2024, 9:00:00 AM\",Pedal,Ride,,240,0.45,,activities/1002.gpx,240,240,445.2,\n"
        ."1003,\"Mar 14, 2024, 7:00:00 AM\",Corrida antiga,Run,,1800,5.0,,activities/1003.fit.gz,1800,1700,5000,\n";
}

test('requires authentication', function () {
    $this->postJson('/api/activities/import', ['file' => upload('a.gpx', gpxFixture())])->assertStatus(401);
});

test('imports a single gpx with the same route format as store', function () {
    $response = $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/activities/import', ['file' => upload('run.gpx', gpxFixture())]);

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('imported', 1)
        ->assertJsonPath('skipped', 0)
        ->assertJsonPath('failed', 0)
        ->assertJsonPath('items.0.name', 'Corrida da manha')
        ->assertJsonPath('items.0.status', 'imported');

    $activity = Activity::firstOrFail();
    expect($activity->user_id)->toBe($this->user->id)
        ->and($activity->title)->toBe('Corrida da manha')
        ->and($activity->sport_type)->toBe('Corrida')
        ->and($activity->privacy)->toBe('private')
        ->and($activity->duration)->toBe(240)
        ->and((float) $activity->distance)->toEqualWithDelta(445.0, 3.0)
        ->and($activity->start_time->getTimestamp())->toBe(strtotime('2024-03-10T08:00:00Z'))
        ->and($activity->polylines['points'])->toHaveCount(5)
        ->and($activity->polylines['points'][0])->toHaveKeys(['lat', 'lng', 't'])
        ->and($activity->polylines['summary_polyline'])->toBeString()->not->toBeEmpty()
        ->and($activity->app_id)->toStartWith('import_');

    $meta = json_decode(DB::table('activities')->where('id', $activity->id)->value('meta'), true);
    expect($meta['source'])->toBe('import')
        ->and($meta['elevationGain'])->toEqual(12)
        ->and($meta['avgPace'])->toBeFloat();

    // O app consegue ler a rota pelo formatador normal.
    $formatted = app(ActivityController::class)->formatActivity($activity, $this->user);
    expect($formatted['routePoints'])->toHaveCount(5)
        ->and($formatted['sport'])->toBe('Corrida')
        ->and($formatted['distanceInMeters'])->toBeFloat();
});

test('imports gpx.gz and tcx', function () {
    $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/activities/import', ['file' => upload('run.gpx.gz', gzencode(gpxFixture()))])
        ->assertOk()->assertJsonPath('imported', 1);

    $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/activities/import', ['file' => upload('ride.tcx', tcxFixture())])
        ->assertOk()->assertJsonPath('imported', 1);

    $tcx = Activity::where('sport_type', 'Ciclismo')->firstOrFail();
    expect($tcx->duration)->toBe(90)->and($tcx->calories)->toBe(40);
});

test('imports a strava export zip and skips fit files', function () {
    $zip = makeZip([
        'activities.csv' => stravaCsv(),
        'activities/1001.gpx.gz' => gzencode(gpxFixture('nome interno')),
        'activities/1002.gpx' => gpxFixture('outro', 'cycling', '2024-03-12T09:00:00Z', -22.9),
        'activities/1003.fit.gz' => gzencode('FIT-BINARY'),
        'media/foto.jpg' => 'x',
    ]);

    $response = $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/activities/import', ['file' => upload('export_123.zip', $zip)]);

    $response->assertOk()
        ->assertJsonPath('imported', 2)
        ->assertJsonPath('skipped', 1)
        ->assertJsonPath('failed', 0)
        ->assertJsonPath('items.0.name', 'Longao de domingo')
        ->assertJsonPath('items.2.status', 'skipped')
        ->assertJsonPath('items.2.reason', 'formato_nao_suportado');

    $run = Activity::where('title', 'Longao de domingo')->firstOrFail();
    expect($run->sport_type)->toBe('Corrida')
        ->and($run->description)->toBe('Cansativo')
        ->and($run->calories)->toBe(320);
    expect(Activity::where('title', 'Pedal')->value('sport_type'))->toBe('Ciclismo');
});

test('reimporting does not duplicate', function () {
    $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/activities/import', ['file' => upload('run.gpx', gpxFixture())])
        ->assertJsonPath('imported', 1);

    $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/activities/import', ['file' => upload('run.gpx', gpxFixture())])
        ->assertOk()
        ->assertJsonPath('imported', 0)
        ->assertJsonPath('skipped', 1)
        ->assertJsonPath('items.0.reason', 'duplicada');

    expect(Activity::count())->toBe(1);
});

test('same file imported by another user is not a duplicate', function () {
    $other = User::factory()->create();
    foreach ([$this->user, $other] as $u) {
        $this->actingAs($u, 'sanctum')
            ->postJson('/api/activities/import', ['file' => upload('run.gpx', gpxFixture())])
            ->assertJsonPath('imported', 1);
    }
    expect(Activity::count())->toBe(2);
});

test('rejects a zip with path traversal entries', function () {
    $zip = makeZip(['../evil.gpx' => gpxFixture(), 'activities.csv' => '']);

    $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/activities/import', ['file' => upload('evil.zip', $zip)])
        ->assertStatus(422)
        ->assertJsonPath('success', false);

    expect(Activity::count())->toBe(0);
});

test('does not resolve external entities in gpx (XXE)', function () {
    $xxe = '<?xml version="1.0"?><!DOCTYPE gpx [<!ENTITY xxe SYSTEM "file:///etc/hostname">]>'
        .'<gpx version="1.1"><trk><name>&xxe;</name><trkseg>'
        .'<trkpt lat="-23.5" lon="-46.6"><time>2024-01-01T10:00:00Z</time></trkpt>'
        .'<trkpt lat="-23.51" lon="-46.6"><time>2024-01-01T10:01:00Z</time></trkpt>'
        .'</trkseg></trk></gpx>';

    $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/activities/import', ['file' => upload('xxe.gpx', $xxe)])
        ->assertOk()
        ->assertJsonPath('imported', 0)
        ->assertJsonPath('failed', 1)
        ->assertJsonPath('items.0.reason', 'erro');

    expect(Activity::count())->toBe(0);
});

test('gpx without enough points fails with sem_pontos', function () {
    $gpx = '<gpx version="1.1"><trk><name>Vazio</name><trkseg><trkpt lat="1" lon="1"/></trkseg></trk></gpx>';

    $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/activities/import', ['file' => upload('v.gpx', $gpx)])
        ->assertOk()
        ->assertJsonPath('failed', 1)
        ->assertJsonPath('items.0.reason', 'sem_pontos');
});

test('csv rows without a file are imported from csv numbers', function () {
    $csv = "Activity ID,Activity Date,Activity Name,Activity Type,Elapsed Time,Distance,Filename,Elapsed Time,Distance\n"
        ."9,\"Feb 2, 2024, 6:00:00 PM\",Esteira,Workout,1800,5.0,,1800,5000\n";

    $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/activities/import', ['file' => upload('s.zip', makeZip(['activities.csv' => $csv]))])
        ->assertOk()->assertJsonPath('imported', 1);

    $a = Activity::firstOrFail();
    expect($a->sport_type)->toBe('Outro')
        ->and((float) $a->distance)->toBe(5000.0)
        ->and($a->duration)->toBe(1800)
        ->and($a->polylines)->toBeNull();
});

test('truncates at 200 items and continues with offset', function () {
    $entries = [];
    for ($i = 0; $i < 203; $i++) {
        $entries["activities/{$i}.gpx"] = gpxFixture("A{$i}", 'running', gmdate('Y-m-d\TH:i:s\Z', 1710057600 + $i * 86400), -20 - $i * 0.01);
    }
    $zip = makeZip($entries);

    $first = $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/activities/import', ['file' => upload('big.zip', $zip)]);
    $first->assertOk()->assertJsonPath('imported', 200)->assertJsonPath('truncated', true)->assertJsonPath('next_offset', 200);
    expect($first->json('items'))->toHaveCount(200);

    $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/activities/import', ['file' => upload('big.zip', $zip), 'offset' => 200])
        ->assertOk()->assertJsonPath('imported', 3)->assertJsonMissingPath('truncated');
});

test('rejects invalid files with 422', function (string $name, string $content) {
    $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/activities/import', ['file' => upload($name, $content)])
        ->assertStatus(422)
        ->assertJsonPath('success', false);
})->with([
    'extension not supported' => ['a.txt', 'hello'],
    'fit not supported' => ['a.fit', 'x'],
    'not a zip' => ['a.zip', 'not a zip'],
    'not a gzip' => ['a.gpx.gz', 'plain text'],
]);

test('requires a file', function () {
    $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/activities/import', [])
        ->assertStatus(422);
});

test('malformed xml is reported as a failed item', function () {
    $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/activities/import', ['file' => upload('a.gpx', '<gpx><trk>')])
        ->assertOk()
        ->assertJsonPath('failed', 1)
        ->assertJsonPath('items.0.reason', 'erro');
});

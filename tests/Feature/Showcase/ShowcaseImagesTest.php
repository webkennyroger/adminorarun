<?php

use Database\Seeders\Showcase\ShowcaseImages;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    $this->dir = sys_get_temp_dir().'/showcase-images-test-'.bin2hex(random_bytes(4));
    mkdir($this->dir);

    $entries = fn (string $prefix, int $count) => array_map(fn ($i) => ['url' => "https://fotos.example.test/{$prefix}-{$i}.jpg", 'source' => 'picsum', 'license' => 'teste', 'author' => 'Fulano', 'page' => null, 'tags' => []], range(1, $count));
    file_put_contents($this->dir.'/images.json', json_encode(['version' => 1, 'categories' => [
        'avatar_female' => $entries('f', 3),
        'run_road' => $entries('road', 3),
        'cover_outdoor' => $entries('cover', 2),
    ]]));

    $this->tracked = [];
    $this->images = fn () => new ShowcaseImages(function (string $path) {
        $this->tracked[] = $path;
    }, $this->dir.'/images.json', $this->dir.'/cache');

    // JPEG 2000x1000 fake download.
    $source = imagecreatetruecolor(2000, 1000);
    imagefill($source, 0, 0, imagecolorallocate($source, 200, 40, 40));
    ob_start();
    imagejpeg($source);
    $this->jpeg = ob_get_clean();
});

afterEach(function () {
    foreach (glob($this->dir.'/cache/*') ?: [] as $file) {
        unlink($file);
    }
    @rmdir($this->dir.'/cache');
    @unlink($this->dir.'/images.json');
    @rmdir($this->dir);
});

test('it falls back to a generated GD image when the network is down', function () {
    Http::fake(fn () => throw new ConnectionException('sem rede'));

    $pick = ($this->images)()->pick('run_road', 'abc', 'posts');

    expect($pick['fallback'])->toBeTrue()
        ->and($pick['path'])->toStartWith('activities_media/')->toEndWith('.jpg')
        ->and(Storage::disk('public')->exists($pick['path']))->toBeTrue()
        ->and(getimagesizefromstring(Storage::disk('public')->get($pick['path']))[2])->toBe(IMAGETYPE_JPEG)
        ->and($this->tracked)->toBe([$pick['path']]);
});

test('it falls back when the download is not an image or fails with 404 or 500', function (mixed $response) {
    Http::fake(['*' => $response]);

    expect(($this->images)()->pick('avatar_female', 'x', 'avatars')['fallback'])->toBeTrue();
})->with([
    'html' => fn () => Http::response('<html>nope</html>', 200),
    'not found' => fn () => Http::response('', 404),
    'server error' => fn () => Http::response('', 500),
]);

test('it stops trying the network after repeated connection failures', function () {
    Http::fake(fn () => throw new ConnectionException('sem rede'));
    $images = ($this->images)();

    foreach (range(1, 6) as $i) {
        $images->pick('run_road', "s{$i}", 'posts');
    }

    expect($images->stats()['offline'])->toBeTrue()->and($images->stats()['fallbacks'])->toBe(6);
});

test('it downloads, crops to the kind size, saves as jpeg in the app folder and caches the source', function () {
    Http::fake(['*' => Http::response($this->jpeg, 200)]);
    $images = ($this->images)();

    $avatar = $images->pick('avatar_female', 'ana.silva', 'avatars');
    $cover = $images->pick('cover_outdoor', 'ana.silva', 'covers');
    $post = $images->pick('run_road', 'p1', 'posts');
    $chat = $images->pick('run_road', 'p2', 'chat');

    expect($avatar['path'])->toStartWith('profiles/')
        ->and($cover['path'])->toStartWith('covers/')
        ->and($post['path'])->toStartWith('activities_media/')
        ->and($chat['path'])->toStartWith('messages/images/')
        ->and($avatar['fallback'])->toBeFalse()
        ->and($avatar['source'])->toBe('picsum')
        ->and($avatar['author'])->toBe('Fulano');

    $size = fn (array $pick) => array_slice(getimagesizefromstring(Storage::disk('public')->get($pick['path'])), 0, 2);
    expect($size($avatar))->toBe([512, 512])
        ->and($size($cover))->toBe([1600, 600])
        ->and($size($post))->toBe([1280, 640]);

    expect(glob($this->dir.'/cache/*.src'))->not->toBeEmpty();
    Http::assertSent(fn ($request) => $request->hasHeader('User-Agent', 'OraRunShowcase/1.0'));

    // Uma segunda instância (outra execução) usa o cache: nenhuma requisição nova.
    Http::fake(fn () => throw new ConnectionException('sem rede'));
    $again = ($this->images)()->pick('avatar_female', 'ana.silva', 'avatars');
    expect($again['path'])->toBe($avatar['path'])->and($again['fallback'])->toBeFalse();
});

test('the file name is deterministic and a different seed gives a different file', function () {
    Http::fake(['*' => Http::response($this->jpeg, 200)]);

    $a = ($this->images)()->pick('run_road', 'one', 'posts');
    $b = ($this->images)()->pick('run_road', 'one', 'posts');
    $c = ($this->images)()->pick('run_road', 'two', 'posts');

    expect($a['path'])->toBe($b['path'])->and($c['path'])->not->toBe($a['path']);
});

test('it avoids repeating a photo inside the module while there are others', function () {
    Http::fake(['*' => Http::response($this->jpeg, 200)]);
    $images = ($this->images)();

    $urls = [];
    foreach (['a', 'b', 'c'] as $seed) {
        $images->pick('run_road', $seed, 'posts');
    }
    // 3 entradas, 3 escolhas: todas diferentes.
    Http::assertSentCount(3);
    foreach (Http::recorded() as [$request]) {
        $urls[] = $request->url();
    }
    expect(array_unique($urls))->toHaveCount(3);

    // Novo módulo recomeça a conta.
    $images->beginModule('outro');
    expect($images->pick('run_road', 'a', 'posts')['fallback'])->toBeFalse();
});

test('unknown categories, folders and kinds are rejected, and an empty category still yields an image', function () {
    $images = ($this->images)();

    expect(fn () => $images->pick('gatinhos', 1))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $images->pick('run_road', 1, '../fora'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $images->pick('run_road', 1, 'posts', 'gigante'))->toThrow(InvalidArgumentException::class);

    Http::fake();
    $pick = $images->pick('walking', 1, 'posts'); // categoria sem entradas no manifesto de teste
    expect($pick['fallback'])->toBeTrue()->and(Storage::disk('public')->exists($pick['path']))->toBeTrue();
    Http::assertNothingSent();
});

test('the shipped manifest covers every contract category', function () {
    $manifest = json_decode(file_get_contents(database_path('seeders/Showcase/images.json')), true);

    foreach (ShowcaseImages::CATEGORIES as $category) {
        expect($manifest['categories'][$category] ?? [])->not->toBeEmpty("categoria {$category} sem fotos");
    }
});

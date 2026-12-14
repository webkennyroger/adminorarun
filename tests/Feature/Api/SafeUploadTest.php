<?php

use App\Models\Message;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    Storage::fake('public');
    $this->user = User::factory()->create();
    $this->friend = User::factory()->create();
});

/** Conteúdos mínimos com assinatura real, para o MIME ser detectado pelo conteúdo. */
function safeUploadSample(string $kind): string
{
    return match ($kind) {
        'mp4' => "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom".str_repeat("\x00", 64),
        'm4a' => "\x00\x00\x00\x20ftypM4A \x00\x00\x00\x00M4A mp42isom".str_repeat("\x00", 64),
        'mp3' => "ID3\x03\x00\x00\x00\x00\x00\x00\xff\xfb\x90\x00".str_repeat("\x00", 64),
        'wav' => "RIFF\x24\x00\x00\x00WAVEfmt \x10\x00\x00\x00\x01\x00\x01\x00\x44\xac\x00\x00\x88\x58\x01\x00\x02\x00\x10\x00data\x00\x00\x00\x00",
        'ogg' => "OggS\x00\x02".str_repeat("\x00", 20)."\x01\x1e\x01vorbis".str_repeat("\x00", 40),
        'webm' => "\x1a\x45\xdf\xa3\x9f\x42\x86\x81\x01\x42\xf7\x81\x01\x42\xf2\x81\x04\x42\xf3\x81\x08\x42\x82\x84webm\x42\x87\x81\x04\x42\x85\x81\x02",
        '3gp' => "\x00\x00\x00\x14ftyp3gp4\x00\x00\x00\x00 3gp4".str_repeat("\x00", 64),
        'pdf' => "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n",
        'png' => base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='),
    };
}

/** Arquivo real (o fake do Laravel deduz o MIME pelo nome, o que esconderia arquivos com conteúdo disfarçado). */
function realUpload(string $name, string $content): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'upl');
    file_put_contents($path, $content);

    return new UploadedFile($path, $name, null, null, true);
}

function chatUpload($test, UploadedFile $file, string $type): TestResponse
{
    return $test->actingAs($test->user, 'sanctum')->post('/api/messages', [
        'recipient_id' => $test->friend->id,
        'type' => $type,
        'file' => $file,
    ], ['Accept' => 'application/json']);
}

function commentUpload($test, UploadedFile $file): TestResponse
{
    $post = Post::factory()->create(['user_id' => $test->friend->id, 'type' => 'post']);

    return $test->actingAs($test->user, 'sanctum')->post("/api/posts/post_{$post->id}/comments", [
        'body' => 'oi',
        'image' => $file,
    ], ['Accept' => 'application/json']);
}

dataset('dangerous uploads', [
    'php' => fn () => realUpload('shell.php', '<?php system($_GET["c"]);'),
    'php with image header' => fn () => realUpload('shell.php', "GIF89a<?php system(\$_GET['c']); ?>"),
    'php disguised as gif' => fn () => realUpload('foto.gif', "GIF89a<?php system(\$_GET['c']); ?>"),
    'php inside a png' => fn () => realUpload('foto.png', safeUploadSample('png').'<?php system($_GET["c"]); ?>'),
    'phtml' => fn () => realUpload('shell.phtml', '<?php echo 1;'),
    'phar' => fn () => realUpload('shell.phar', '<?php echo 1;'),
    'double extension' => fn () => realUpload('shell.php.jpg', '<?php echo 1;'),
    'html' => fn () => realUpload('pagina.html', '<html><script>alert(1)</script></html>'),
    'htm' => fn () => realUpload('pagina.htm', '<html><script>alert(1)</script></html>'),
    'svg' => fn () => realUpload('imagem.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
    'html disguised as png' => fn () => realUpload('foto.png', '<html><script>alert(1)</script></html>'),
    'svg disguised as jpg' => fn () => realUpload('foto.jpg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
    'js' => fn () => realUpload('app.js', 'alert(1)'),
]);

test('the chat rejects dangerous attachments', function (UploadedFile $file) {
    foreach (['text', 'image', 'document'] as $type) {
        chatUpload($this, $file, $type)->assertStatus(422);
    }

    expect(Message::count())->toBe(0);
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
})->with('dangerous uploads');

test('comments reject dangerous attachments', function (UploadedFile $file) {
    commentUpload($this, $file)->assertStatus(422);

    expect(Storage::disk('public')->allFiles())->toBeEmpty();
})->with('dangerous uploads');

test('the activity upload rejects dangerous files', function (UploadedFile $file) {
    $this->actingAs($this->user, 'sanctum')
        ->post('/api/activities/upload', ['files' => [$file]], ['Accept' => 'application/json'])
        ->assertStatus(422);

    expect(Storage::disk('public')->allFiles())->toBeEmpty();
})->with('dangerous uploads');

test('the chat accepts valid image, video, audio and document attachments with a whitelisted extension', function (string $type, string $name, string $content, array $extensions) {
    $response = chatUpload($this, realUpload($name, $content), $type)->assertCreated();

    $path = $response->json('data.file_path');
    expect($path)->toStartWith('storage/messages/'.$type.'s/');
    expect(pathinfo($path, PATHINFO_EXTENSION))->toBeIn($extensions);
    Storage::disk('public')->assertExists(substr($path, strlen('storage/')));
    expect($response->json('data.type'))->toBe($type);
})->with([
    'image' => ['image', 'foto.png', fn () => safeUploadSample('png'), ['png']],
    'video' => ['video', 'video.mp4', fn () => safeUploadSample('mp4'), ['mp4']],
    'quicktime named mov' => ['video', 'video.mov', fn () => safeUploadSample('mp4'), ['mov']],
    'voice note' => ['audio', 'voice_1.m4a', fn () => safeUploadSample('m4a'), ['m4a']],
    'mp3' => ['audio', 'som.mp3', fn () => safeUploadSample('mp3'), ['mp3']],
    'ogg audio' => ['audio', 'som.ogg', fn () => safeUploadSample('ogg'), ['ogg']],
    '3gp audio' => ['audio', 'som.3gp', fn () => safeUploadSample('3gp'), ['3gp']],
    'webm video' => ['video', 'video.webm', fn () => safeUploadSample('webm'), ['webm']],
    'wav' => ['audio', 'som.wav', fn () => safeUploadSample('wav'), ['wav']],
    'document' => ['document', 'treino.pdf', fn () => safeUploadSample('pdf'), ['pdf']],
]);

test('an uppercase client extension is stored with the lowercase whitelisted one', function () {
    $response = chatUpload($this, realUpload('FOTO.PNG', safeUploadSample('png')), 'image')
        ->assertCreated();

    expect(pathinfo($response->json('data.file_path'), PATHINFO_EXTENSION))->toBe('png');
});

test('the stored file name is generated by the server', function () {
    $response = chatUpload($this, realUpload('meu arquivo ../x.png', safeUploadSample('png')), 'image')
        ->assertCreated();

    expect(basename($response->json('data.file_path')))->toMatch('/^[A-Za-z0-9]{40}\.png$/');
});

test('an attachment whose content does not match the declared type is rejected', function () {
    chatUpload($this, realUpload('video.mp4', safeUploadSample('png')), 'video')->assertStatus(422);
    chatUpload($this, realUpload('foto.png', safeUploadSample('mp4')), 'image')->assertStatus(422);
    // Um vídeo não passa como imagem nem como documento.
    chatUpload($this, realUpload('video.mp4', safeUploadSample('mp4')), 'image')->assertStatus(422);
    chatUpload($this, realUpload('video.mp4', safeUploadSample('mp4')), 'document')->assertStatus(422);
});

test('comments accept an image with a server-chosen extension', function () {
    commentUpload($this, realUpload('foto.PNG', safeUploadSample('png')))->assertOk();

    $files = Storage::disk('public')->allFiles('comments/media');
    expect($files)->toHaveCount(1);
    expect($files[0])->toEndWith('.png');
});

test('comments reject videos and documents', function () {
    commentUpload($this, realUpload('video.mp4', safeUploadSample('mp4')))->assertStatus(422);
    commentUpload($this, realUpload('treino.pdf', safeUploadSample('pdf')))->assertStatus(422);
});

test('the activity upload accepts images and videos and stores them with a whitelisted extension', function () {
    $response = $this->actingAs($this->user, 'sanctum')
        ->post('/api/activities/upload', [
            'files' => [
                realUpload('foto.png', safeUploadSample('png')),
                realUpload('corrida.mp4', safeUploadSample('mp4')),
            ],
        ], ['Accept' => 'application/json'])
        ->assertOk();

    $files = Storage::disk('public')->allFiles('activities_media');
    expect($files)->toHaveCount(2);
    foreach ($files as $file) {
        expect(pathinfo($file, PATHINFO_EXTENSION))->toBeIn(['png', 'mp4']);
    }
    expect($response->json('data'))->toHaveCount(2);
});

test('the stored extension follows the content, not a misleading client extension', function () {
    $this->actingAs($this->user, 'sanctum')
        ->post('/api/activities/upload', [
            'files' => [realUpload('foto.JPG', safeUploadSample('png'))],
        ], ['Accept' => 'application/json'])
        ->assertOk();

    expect(Storage::disk('public')->allFiles('activities_media')[0])->toEndWith('.png');
});

test('the activity upload no longer accepts svg', function () {
    $this->actingAs($this->user, 'sanctum')
        ->post('/api/activities/upload', [
            'files' => [realUpload('mapa.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>')],
        ], ['Accept' => 'application/json'])
        ->assertStatus(422);
});

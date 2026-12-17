<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

test('jpeg png and webp profile photos upload with unique safe filenames', function (string $extension) {
    $user = User::factory()->create(['avatar' => 'https://google.example/avatar.jpg']);
    $photo = UploadedFile::fake()->image('profile.'.$extension);

    $response = $this->actingAs($user)->post(route('profile.uploadPhoto'), ['photo' => $photo]);

    $response->assertRedirect(route('profile.edit'));
    $user->refresh();
    $filename = basename($user->photo);
    $storedPath = public_path('uploads/profile/'.$filename);

    expect($user->photo)->toStartWith('uploads/profile/')
        ->and($filename)->toMatch('/^[0-9a-f-]{36}\.'.$extension.'$/i')
        ->and(File::exists($storedPath))->toBeTrue()
        ->and($user->avatar)->toBe('https://google.example/avatar.jpg');

    File::delete($storedPath);
})->with([
    'jpeg' => 'jpg',
    'png' => 'png',
    'webp' => 'webp',
]);

test('upload rejects a non-image and an image larger than two megabytes', function () {
    $user = User::factory()->create();

    $nonImageResponse = $this->actingAs($user)
        ->post(route('profile.uploadPhoto'), ['photo' => UploadedFile::fake()->create('not-an-image.jpg', 100, 'text/plain')]);
    $nonImageResponse->assertSessionHasErrors('photo');

    $this->actingAs($user)
        ->post(route('profile.uploadPhoto'), ['photo' => UploadedFile::fake()->image('large.jpg')->size(2049)])
        ->assertSessionHasErrors('photo');

    expect($user->fresh()->photo)->toBeNull();
});

test('old photo remains when database refuses to save a replacement', function () {
    $filename = Str::uuid().'.jpg';
    $relativePath = 'uploads/profile/'.$filename;
    $absolutePath = public_path($relativePath);
    File::ensureDirectoryExists(dirname($absolutePath));
    File::put($absolutePath, 'existing profile photo');
    $user = User::factory()->create(['photo' => $relativePath]);
    $filesBeforeUpload = collect(File::files(dirname($absolutePath)))->map(fn (SplFileInfo $file): string => $file->getFilename())->all();
    $userWithFailedSave = Mockery::mock($user)->makePartial();
    $userWithFailedSave->shouldReceive('save')->once()->andThrow(new RuntimeException('Simulated database failure.'));

    $response = $this->actingAs($userWithFailedSave)->post(route('profile.uploadPhoto'), [
        'photo' => UploadedFile::fake()->image('replacement.png'),
    ]);

    $response->assertSessionHasErrors('photo');
    $filesAfterUpload = collect(File::files(dirname($absolutePath)))->map(fn (SplFileInfo $file): string => $file->getFilename())->all();
    $newFiles = array_values(array_diff($filesAfterUpload, $filesBeforeUpload));
    $remainingNewFiles = array_values(array_filter(
        $newFiles,
        fn (string $newFile): bool => File::exists(dirname($absolutePath).DIRECTORY_SEPARATOR.$newFile)
    ));
    expect($user->fresh()->photo)->toBe($relativePath)
        ->and(File::exists($absolutePath))->toBeTrue()
        ->and($remainingNewFiles)->toBe([]);

    File::delete($absolutePath);
});

test('deleting a photo only removes the authenticated users own file', function () {
    $firstFilename = Str::uuid().'.jpg';
    $secondFilename = Str::uuid().'.jpg';
    $firstPath = 'uploads/profile/'.$firstFilename;
    $secondPath = 'uploads/profile/'.$secondFilename;
    File::ensureDirectoryExists(public_path('uploads/profile'));
    File::put(public_path($firstPath), 'first users photo');
    File::put(public_path($secondPath), 'second users photo');
    $firstUser = User::factory()->create(['photo' => $firstPath]);
    $secondUser = User::factory()->create(['photo' => $secondPath]);

    $this->actingAs($firstUser)->post(route('profile.deletePhoto'))->assertRedirect(route('profile.edit'));

    expect($firstUser->fresh()->photo)->toBeNull()
        ->and(File::exists(public_path($firstPath)))->toBeFalse()
        ->and($secondUser->fresh()->photo)->toBe($secondPath)
        ->and(File::exists(public_path($secondPath)))->toBeTrue();

    File::delete(public_path($secondPath));
});

test('photo deletion cannot remove a path outside the profile photo directory', function () {
    $filename = Str::uuid().'.jpg';
    $outsidePath = public_path('uploads/'.$filename);
    File::ensureDirectoryExists(dirname($outsidePath));
    File::put($outsidePath, 'outside profile directory');
    $user = User::factory()->create(['photo' => '../'.$filename]);

    $this->actingAs($user)->post(route('profile.deletePhoto'))->assertRedirect(route('profile.edit'));

    expect($user->fresh()->photo)->toBeNull()
        ->and(File::exists($outsidePath))->toBeTrue();

    File::delete($outsidePath);
});

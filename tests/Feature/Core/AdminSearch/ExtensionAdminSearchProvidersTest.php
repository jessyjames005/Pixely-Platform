<?php

declare(strict_types=1);

use App\Core\AdminSearch\Contracts\AdminSearchProviderInterface;
use App\Core\AdminSearch\Services\AdminSearchProviderRegistry;
use App\Core\Extensions\Capabilities\Registry\ExtensionRouteRegistrar;
use App\Core\Extensions\Dependency\ExtensionDependencyResolver;
use App\Core\Extensions\Discovery\ExtensionDiscoverer;
use App\Core\Extensions\Discovery\ExtensionManifestReader;
use App\Core\Extensions\Discovery\ExtensionRepository;
use App\Core\Extensions\Enum\ExtensionStatus;
use App\Core\Extensions\Manager\ExtensionManager;
use App\Core\Extensions\Registry\ExtensionRegistry;
use App\Core\Extensions\Repositories\InMemoryExtensionStateRepository;
use App\Core\Extensions\State\ExtensionState;
use App\Core\Kernel\Kernel;
use App\Extensions\CinemaMovie\Services\CinemaMovieAdminSearchProvider;
use App\Extensions\CinemaMovie\Models\CinemaUser;
use App\Extensions\CinemaMovie\Models\Genre;
use App\Extensions\CinemaMovie\Models\GenreTranslation;
use App\Extensions\CinemaMovie\Models\Movie;
use App\Extensions\CinemaMovie\Models\MovieTranslation;
use App\Extensions\Files\Models\File;
use App\Extensions\Gallery\Models\Photo;
use App\Extensions\Lyrics\Models\Lyric;
use App\Extensions\Music\Models\Album;
use App\Extensions\Music\Models\Artist;
use App\Extensions\Music\Models\Genre as MusicGenre;
use App\Extensions\Music\Models\MusicUser;
use App\Extensions\Music\Models\Track;
use App\Extensions\Music\Services\MusicAdminSearchProvider;
use App\Models\User;
use Illuminate\Container\Container;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    // Install each existing resource permission explicitly for isolated checks.
    foreach (
        [
            'files.view',
            'gallery.photos.view',
            'cinema-movie.movies.view',
            'cinema-movie.users.view',
            'lyrics.view',
            'music.tracks.view',
            'music.albums.view',
            'music.artists.view',
            'music.genres.view',
            'music.users.view',
            'translations.strings.view',
        ] as $permission
    ) {
        Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
    }

    // These extensions use the platform migration runner rather than service-provider migration discovery.
    foreach (
        [
            'app/Extensions/CinemaMovie/Database/Migrations',
            'app/Extensions/Lyrics/Database/Migrations',
            'app/Extensions/Music/Database/Migrations',
        ] as $migrationPath
    ) {
        $this->artisan('migrate', ['--path' => $migrationPath]);
    }
});

it('registers extension providers through enabled extension service providers only', function (): void {
    // The running application registers provider tags from enabled extension boots.
    $extensions = app(ExtensionManager::class);
    $providerClasses = collect(app(AdminSearchProviderRegistry::class)->all())
        ->map(static fn (AdminSearchProviderInterface $provider): string => $provider::class)
        ->all();

    expect($extensions->isEnabled('files'))->toBeTrue()
        ->and($extensions->isEnabled('gallery'))->toBeTrue()
        ->and($extensions->isEnabled('cinema-movie'))->toBeTrue()
        ->and($extensions->isEnabled('lyrics'))->toBeTrue()
        ->and($extensions->isEnabled('music'))->toBeTrue()
        ->and($extensions->isEnabled('translations'))->toBeTrue()
        ->and($extensions->isEnabled('tuleap'))->toBeTrue()
        ->and($extensions->isEnabled('example-page'))->toBeTrue()
        ->and($providerClasses)->toContain(
            \App\Extensions\Files\Services\FilesAdminSearchProvider::class,
            \App\Extensions\Gallery\Services\GalleryAdminSearchProvider::class,
            \App\Extensions\CinemaMovie\Services\CinemaMovieAdminSearchProvider::class,
            \App\Extensions\Lyrics\Services\LyricsAdminSearchProvider::class,
            \App\Extensions\Music\Services\MusicAdminSearchProvider::class,
            \App\Extensions\Translations\Services\TranslationsAdminSearchProvider::class,
        )
        ->and($providerClasses)->not->toContain(
            \App\Extensions\Tuleap\Services\TuleapAdminSearchProvider::class,
        );

    // A cold boot with every extension disabled must not add extension tags.
    $application = new Container();
    $previousApplication = Container::getInstance();
    $extensionsPath = app_path('Extensions');
    Container::setInstance($application);

    try {
        $repository = new ExtensionRepository(
            new ExtensionDiscoverer(),
            new ExtensionManifestReader(),
            new ExtensionDependencyResolver(),
        );
        $extensionInstances = $repository->all($extensionsPath);
        $states = new InMemoryExtensionStateRepository();

        foreach ($extensionInstances as $extension) {
            $states->save(new ExtensionState($extension, ExtensionStatus::Disabled));
        }

        $manager = new ExtensionManager(new ExtensionRegistry(), $repository, $states);
        $kernel = new Kernel(
            $manager,
            $repository,
            $extensionsPath,
            new ExtensionRouteRegistrar(),
        );
        $kernel->boot();

        expect($application->tagged(AdminSearchProviderInterface::class))->toBe([]);
    } finally {
        Container::setInstance($previousApplication);
    }
});

it('searches safe summaries for enabled extension administration resources', function (): void {
    // Build representative resources while keeping the result labels deliberately harmless.
    $actor = User::factory()->create(['name' => 'Search Administrator']);
    $actor->givePermissionTo([
        'files.view',
        'gallery.photos.view',
        'cinema-movie.movies.view',
        'cinema-movie.users.view',
        'lyrics.view',
        'music.tracks.view',
        'music.albums.view',
        'music.artists.view',
        'music.genres.view',
        'music.users.view',
        'translations.strings.view',
    ]);
    $this->actingAs($actor);

    File::query()->create([
        'path' => 'private/search-storage-sentinel',
        'original_name' => 'Searchable File.txt',
        'mime_type' => 'text/plain',
        'size' => 100,
    ]);
    Photo::query()->create([
        'title' => 'Searchable Photo',
        'filename' => 'private/photo-storage-sentinel',
    ]);

    $movie = Movie::query()->create([
        'slug' => 'searchable-film',
        'original_title' => 'Searchable Film Original',
        'publication_status' => 'draft',
    ]);
    Movie::query()->create([
        'slug' => 'searchable-original-only',
        'original_title' => 'Searchable Original Only',
    ]);
    MovieTranslation::query()->create([
        'movie_id' => $movie->getKey(),
        'locale' => 'en',
        'title' => 'Searchable Film',
        'overview' => 'private-movie-overview-sentinel',
    ]);

    $genre = Genre::query()->create(['slug' => 'searchable-genre']);
    GenreTranslation::query()->create([
        'genre_id' => $genre->getKey(),
        'locale' => 'en',
        'name' => 'Searchable Genre',
    ]);
    CinemaUser::query()->create([
        'name' => 'Searchable Cinema User',
        'email' => 'private-cinema-email-sentinel@example.test',
    ]);

    Lyric::query()->create([
        'artist' => 'Searchable Artist',
        'title' => 'Searchable Song',
        'lyrics' => 'private-full-lyrics-sentinel',
        'timed_lyrics' => [['text' => 'private-timed-lyrics-sentinel']],
    ]);

    $artist = Artist::query()->create([
        'name' => 'Searchable Music Artist',
        'slug' => 'searchable-music-artist',
        'normalized_name' => 'searchable music artist',
        'bio' => 'private-artist-bio-sentinel',
    ]);
    Album::query()->create([
        'title' => 'Searchable Music Album',
        'slug' => 'searchable-music-album',
        'artist_id' => $artist->getKey(),
    ]);
    Track::query()->create([
        'title' => 'Searchable Music Track',
        'artist_id' => $artist->getKey(),
        'file_path' => 'private/music-storage-sentinel',
        'sha256' => str_repeat('a', 64),
    ]);
    MusicGenre::query()->create([
        'name' => 'Searchable Music Genre',
        'slug' => 'searchable-music-genre',
    ]);
    MusicUser::query()->create([
        'name' => 'Searchable Music User',
        'email' => 'private-music-email-sentinel@example.test',
    ]);

    foreach (
        [
            'Searchable File' => ['file', '/admin/files'],
            'Searchable Photo' => ['gallery_photo', '/admin/gallery'],
            'Searchable Film' => ['cinema_movie', '/admin/cinema-movie'],
            'Searchable Original Only' => ['cinema_movie', '/admin/cinema-movie'],
            'Searchable Genre' => ['cinema_genre', '/admin/cinema-movie'],
            'Searchable Cinema User' => ['cinema_user', '/admin/cinema-movie'],
            'Searchable Song' => ['lyric', '/admin/lyrics'],
            'Searchable Music Track' => ['music_track', '/admin/music'],
            'Searchable Music Album' => ['music_album', '/admin/music'],
            'Searchable Music Artist' => ['music_artist', '/admin/music'],
            'Searchable Music Genre' => ['music_genre', '/admin/music'],
            'Searchable Music User' => ['music_user', '/admin/music'],
            'confirm_delete_photo' => ['translation_key', '/admin/translations'],
        ] as $query => [$expectedType, $destination]
    ) {
        $response = $this->getJson('/api/v1/admin/search?q=' . urlencode($query))
            ->assertOk();
        $result = collect($response->json('data'))->firstWhere('type', $expectedType);

        expect($result)->not->toBeNull()
            ->and($result['destination'])->toBe($destination);
    }

    expect($this->getJson('/api/v1/admin/search?q=Searchable+Cinema+User')->getContent())
        ->not->toContain('private-cinema-email-sentinel@example.test');
    expect($this->getJson('/api/v1/admin/search?q=Searchable+Music+User')->getContent())
        ->not->toContain('private-music-email-sentinel@example.test');
});

it('applies each resource view permission and its destination route permission', function (): void {
    // Similar catalog permissions must not leak neighboring extension resources.
    File::query()->create([
        'path' => 'private/permission-boundary-sentinel',
        'original_name' => 'Permission Boundary Resource',
        'mime_type' => 'text/plain',
        'size' => 1,
    ]);
    Photo::query()->create([
        'title' => 'Permission Boundary Resource',
        'filename' => 'permission-boundary.jpg',
    ]);
    $artist = Artist::query()->create([
        'name' => 'Permission Boundary Resource',
        'slug' => 'permission-boundary-artist',
        'normalized_name' => 'permission boundary resource',
    ]);
    Album::query()->create([
        'title' => 'Permission Boundary Resource',
        'slug' => 'permission-boundary-album',
        'artist_id' => $artist->getKey(),
    ]);

    $actor = User::factory()->create(['name' => 'No Extension Access']);
    $this->actingAs($actor);

    $this->getJson('/api/v1/admin/search?q=Permission+Boundary')
        ->assertOk()
        ->assertJsonCount(0, 'data');

    $actor->givePermissionTo(['music.albums.view', 'music.artists.view']);
    $this->getJson('/api/v1/admin/search?q=Permission+Boundary')
        ->assertOk()
        ->assertJsonCount(0, 'data');

    $actor->givePermissionTo('music.tracks.view');
    $this->getJson('/api/v1/admin/search?q=Permission+Boundary')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.type', 'music_album')
        ->assertJsonPath('data.1.type', 'music_artist');

    $actor->givePermissionTo('files.view');
    $this->getJson('/api/v1/admin/search?q=Permission+Boundary')
        ->assertOk()
        ->assertJsonCount(3, 'data');
});

it('does not expose sensitive content and keeps provider results bounded', function (): void {
    // Sensitive storage, translation, lyric and catalog fields are never serialized.
    $actor = User::factory()->create(['name' => 'Safe Search Administrator']);
    $actor->givePermissionTo([
        'files.view',
        'cinema-movie.movies.view',
        'cinema-movie.users.view',
        'lyrics.view',
        'music.tracks.view',
        'music.albums.view',
        'music.artists.view',
        'music.genres.view',
        'music.users.view',
        'translations.strings.view',
    ]);
    $this->actingAs($actor);

    foreach (range(1, 5) as $index) {
        File::query()->create([
            'path' => 'private/storage-marker-' . $index,
            'original_name' => 'Bounded Search File ' . $index,
            'mime_type' => 'text/plain',
            'size' => 10,
        ]);

        Movie::query()->create([
            'slug' => 'bounded-cinema-movie-' . $index,
            'original_title' => 'Bounded Cinema Movie ' . $index,
        ]);
        $genre = Genre::query()->create(['slug' => 'bounded-cinema-genre-' . $index]);
        GenreTranslation::query()->create([
            'genre_id' => $genre->getKey(),
            'locale' => 'en',
            'name' => 'Bounded Cinema Genre ' . $index,
        ]);
        CinemaUser::query()->create([
            'name' => 'Bounded Cinema User ' . $index,
            'email' => 'bounded-cinema-user-' . $index . '@example.test',
        ]);

        $boundedArtist = Artist::query()->create([
            'name' => 'Bounded Music Artist ' . $index,
            'slug' => 'bounded-music-artist-' . $index,
            'normalized_name' => 'bounded music artist ' . $index,
        ]);
        Album::query()->create([
            'title' => 'Bounded Music Album ' . $index,
            'slug' => 'bounded-music-album-' . $index,
            'artist_id' => $boundedArtist->getKey(),
        ]);
    }

    Lyric::query()->create([
        'artist' => 'Safe Artist',
        'title' => 'Sensitive Lyrics Match',
        'lyrics' => 'private-full-lyrics-sentinel',
        'timed_lyrics' => [['text' => 'private-timed-lyrics-sentinel']],
    ]);

    $artist = Artist::query()->create([
        'name' => 'Safe Music Artist',
        'slug' => 'safe-music-artist',
        'normalized_name' => 'safe music artist',
    ]);
    Track::query()->create([
        'title' => 'Sensitive Music Track',
        'artist_id' => $artist->getKey(),
        'file_path' => 'private/music-path-sentinel',
        'sha256' => str_repeat('b', 64),
    ]);
    MusicUser::query()->create([
        'name' => 'Sensitive Music User',
        'email' => 'private-sensitive-user-email-sentinel@example.test',
        'password' => 'private-sensitive-user-password-sentinel',
        'oauth_id' => 'private-sensitive-oauth-id-sentinel',
    ]);
    CinemaUser::query()->create([
        'name' => 'Sensitive Cinema User',
        'email' => 'private-sensitive-cinema-email-sentinel@example.test',
        'password' => 'private-sensitive-cinema-password-sentinel',
        'oauth_id' => 'private-sensitive-cinema-oauth-id-sentinel',
    ]);

    $boundedResponse = $this->getJson('/api/v1/admin/search?q=Bounded+Search&limit=2')
        ->assertOk()
        ->assertJsonCount(2, 'data');
    expect($boundedResponse->getContent())->not->toContain('private/storage-marker');

    // Providers with multiple resource queries must also honor their own requested cap.
    expect(app(CinemaMovieAdminSearchProvider::class)->search('Bounded', 2, $actor))->toHaveCount(2)
        ->and(app(MusicAdminSearchProvider::class)->search('Bounded', 2, $actor))->toHaveCount(2);

    $sensitiveResponse = $this->getJson('/api/v1/admin/search?q=Sensitive')
        ->assertOk();
    expect($sensitiveResponse->getContent())
        ->not->toContain('private-full-lyrics-sentinel')
        ->not->toContain('private-timed-lyrics-sentinel')
        ->not->toContain('private/music-path-sentinel')
        ->not->toContain(str_repeat('b', 64))
        ->not->toContain('private-sensitive-user-email-sentinel@example.test')
        ->not->toContain('private-sensitive-user-password-sentinel')
        ->not->toContain('private-sensitive-oauth-id-sentinel')
        ->not->toContain('private-sensitive-cinema-email-sentinel@example.test')
        ->not->toContain('private-sensitive-cinema-password-sentinel')
        ->not->toContain('private-sensitive-cinema-oauth-id-sentinel');

    $movieResponse = $this->getJson('/api/v1/admin/search?q=private-movie-overview')
        ->assertOk()
        ->assertJsonCount(0, 'data');
    expect($movieResponse->getContent())->not->toContain('private-movie-overview-sentinel');

    $translationResponse = $this->getJson('/api/v1/admin/search?q=confirm_delete_photo')
        ->assertOk();
    expect($translationResponse->getContent())
        ->not->toContain('Delete this photo?')
        ->not->toContain('The photo\'s title');
});

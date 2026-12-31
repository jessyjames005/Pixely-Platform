<?php

declare(strict_types=1);

namespace App\Extensions\CinemaMovie\tests\Unit;

use App\Extensions\CinemaMovie\Services\TmdbImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\IntegrationHub\UsesHubConnection;
use Tests\TestCase;

/**
 * Unit test suite for TmdbImportService covering TMDB v3 API integration.
 */
final class TmdbImportServiceTest extends TestCase
{
    use RefreshDatabase;
    use UsesHubConnection;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
    }

    private function connectTmdb(): void
    {
        $this->useHubConnection('tmdb', 'https://api.themoviedb.org/3', ['type' => 'bearer', 'token' => 'mock-token']);
    }

    /**
     * Test that an error is returned when no TMDB connection is configured.
     */
    public function test_it_returns_error_when_connection_is_missing(): void
    {
        Http::fake();

        $result = app(TmdbImportService::class)->searchMovies('Test');

        $this->assertSame('TMDB connection not configured.', $result['error']);
        Http::assertNothingSent();
    }

    /**
     * Test that movies are successfully searched and returned from TMDB.
     */
    public function test_it_searches_movies_successfully(): void
    {
        $this->connectTmdb();

        Http::fake([
            'api.themoviedb.org/3/search/movie*' => Http::response(['results' => [['id' => 1, 'title' => 'Test Movie']]], 200),
        ]);

        $service = app(TmdbImportService::class);
        $result = $service->searchMovies('Test');

        $this->assertArrayHasKey('results', $result);
        $this->assertSame('Test Movie', $result['results'][0]['title']);
    }

    /**
     * Test that movie details are successfully fetched from TMDB.
     */
    public function test_it_fetches_movie_details_successfully(): void
    {
        $this->connectTmdb();

        Http::fake([
            'api.themoviedb.org/3/movie/550*' => Http::response(['id' => 550, 'title' => 'Fight Club'], 200),
        ]);

        $service = app(TmdbImportService::class);
        $result = $service->getMovieDetails(550);

        $this->assertSame(550, $result['id']);
        $this->assertSame('Fight Club', $result['title']);
    }

    /**
     * Test that account details are successfully fetched from TMDB.
     */
    public function test_it_fetches_account_details_successfully(): void
    {
        $this->connectTmdb();

        Http::fake([
            'api.themoviedb.org/3/account*' => Http::response(['id' => 123, 'username' => 'testuser'], 200),
        ]);

        $service = app(TmdbImportService::class);
        $result = $service->getAccount('123');

        $this->assertSame(123, $result['id']);
        $this->assertSame('testuser', $result['username']);
    }

    /**
     * Test that the token travels in the header and never in the URL.
     */
    public function test_it_authenticates_with_a_header_and_sends_the_query(): void
    {
        $this->connectTmdb();
        Http::fake(['api.themoviedb.org/*' => Http::response(['results' => []])]);

        app(TmdbImportService::class)->searchMovies('Alien', 2);

        Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer mock-token')
            && ! str_contains($request->url(), 'mock-token')
            && str_contains($request->url(), '/3/search/movie?')
            && str_contains($request->url(), 'query=Alien')
            && str_contains($request->url(), 'page=2')
            && str_contains($request->url(), 'language=fr-FR'));
    }

    /**
     * Test that writes send their body and that provider errors are reported.
     */
    public function test_it_posts_a_body_and_reports_failures(): void
    {
        $this->connectTmdb();
        Http::fake(['api.themoviedb.org/*' => Http::sequence()->push(['success' => true], 201)->push([], 401)]);
        $service = app(TmdbImportService::class);

        $this->assertTrue($service->rateMovie(550, ['value' => 8], 'session')['success']);
        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST' && $request['value'] === 8);
        $this->assertSame('Failed to connect to TMDB API: /movie/550', $service->getMovieDetails(550)['error']);
    }

    /**
     * Test that episode translations target the episode, not the season number twice.
     */
    public function test_it_builds_the_episode_translations_path(): void
    {
        $this->connectTmdb();
        Http::fake(['api.themoviedb.org/*' => Http::response(['translations' => []])]);

        app(TmdbImportService::class)->getTvEpisodeTranslations(1399, 2, 7);

        Http::assertSent(fn (Request $request): bool => str_contains(
            $request->url(),
            '/3/tv/1399/season/2/episode/7/translations',
        ));
    }
}

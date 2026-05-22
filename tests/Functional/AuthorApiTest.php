<?php

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class AuthorApiTest extends WebTestCase
{
    /**
     * Helper method to reduce boilerplate and adhere to DRY principle.
     */
    private function getQueryCountForEndpoint(string $url): int
    {
        $client = static::createClient();
        $client->enableProfiler();
        
        $client->request('GET', $url);
        
        $profile = $client->getProfile();
        return $profile->getCollector('db')->getQueryCount();
    }

    public function testAuthorsNPlusOneProblem(): void
    {
        $queryCount = $this->getQueryCountForEndpoint('/api/authors/n-plus-one');
        
        // With 10 authors, we expect 1 query for authors + 10 queries for books = 11 queries
        $this->assertGreaterThan(1, $queryCount, 'N+1 query problem should be present in the non-optimized endpoint');
        $this->assertEquals(11, $queryCount);
    }

    public function testAuthorsJoinFetchOptimization(): void
    {
        $queryCount = $this->getQueryCountForEndpoint('/api/authors/join-fetch');
        
        $this->assertEquals(1, $queryCount, 'Optimization should result in exactly 1 query');
    }

    public function testAuthorsPartialOptimization(): void
    {
        $queryCount = $this->getQueryCountForEndpoint('/api/authors/partial');
        
        $this->assertEquals(1, $queryCount, 'Partial optimization should result in exactly 1 query');
    }

    public function testAuthorsDtoOptimization(): void
    {
        $queryCount = $this->getQueryCountForEndpoint('/api/authors/dto');
        
        $this->assertEquals(1, $queryCount, 'DTO optimization should result in exactly 1 query');
    }

    public function testBookEagerFetchOptimization(): void
    {
        // Fetch a book with ID 1
        $queryCount = $this->getQueryCountForEndpoint('/api/books/1');
        
        $this->assertEquals(1, $queryCount, 'EAGER fetch mode should result in exactly 1 query when fetching a single book');
    }
}

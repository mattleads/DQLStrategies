<?php

namespace App\Repository;

use App\DTO\AuthorBookSummary;
use App\Entity\Author;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Author>
 */
class AuthorRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Author::class);
    }

    /**
     * Strategy 1: JOIN FETCH
     * Fetches all authors and eagerly loads their associated books.
     * @return Author[]
     */
    public function findAllWithBooks(): array
    {
        return $this->createQueryBuilder('a')
            ->select('a', 'b') // We MUST select both 'a' and 'b' to hydrate the relation
            ->leftJoin('a.books', 'b')
            ->getQuery()
            ->getResult();
    }

    /**
     * Strategy 3: Partial Objects
     * @return Author[]
     */
    public function findPartialAuthorsWithPartialBooks(): array
    {
        return $this->createQueryBuilder('a')
            ->select('partial a.{id, name}')
            ->addSelect('partial b.{id, title}')
            ->leftJoin('a.books', 'b')
            ->getQuery()
            ->getResult();
    }

    /**
     * Strategy 4: DTO Hydration
     * @return AuthorBookSummary[]
     */
    public function getAuthorBookSummaries(): array
    {
        return $this->createQueryBuilder('a')
            ->select(sprintf(
                'NEW %s(a.id, a.name, b.id, b.title)',
                AuthorBookSummary::class
            ))
            ->join('a.books', 'b')
            ->getQuery()
            ->getResult();
    }

    /**
     * Strategy 6: Iterator (N+1)
     * Streams authors, but accessing relations will trigger N+1 queries.
     * @return iterable<Author>
     */
    public function findAllIterable(): iterable
    {
        return $this->createQueryBuilder('a')
            ->getQuery()
            ->toIterable();
    }

    /**
     * Strategy 7: Iterator (DTO)
     * Streams DTOs directly from the database. Iterating from the "Many" side (Books) 
     * prevents Doctrine's fetch-join iterator exception.
     * @return iterable<AuthorBookSummary>
     */
    public function getAuthorBookSummariesIterable(): iterable
    {
        return $this->getEntityManager()->createQueryBuilder()
            ->select(sprintf(
                'NEW %s(a.id, a.name, b.id, b.title)',
                AuthorBookSummary::class
            ))
            ->from('App\Entity\Book', 'b')
            ->join('b.author', 'a')
            ->getQuery()
            ->toIterable();
    }
}

<?php

namespace App\Controller;

use App\Repository\AuthorRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api', name: 'api_')]
class AuthorController extends AbstractController
{
    public function __construct(
        private readonly AuthorRepository $authorRepository
    ) {}

    #[Route('/authors/n-plus-one', name: 'authors_n_plus_one')]
    public function nPlusOne(): JsonResponse
    {
        $authors = $this->authorRepository->findAll();
        
        return $this->json($this->formatAuthors($authors));
    }

    #[Route('/authors/join-fetch', name: 'authors_join_fetch')]
    public function joinFetch(): JsonResponse
    {
        $authors = $this->authorRepository->findAllWithBooks();
        
        return $this->json($this->formatAuthors($authors));
    }

    #[Route('/authors/partial', name: 'authors_partial')]
    public function partial(): JsonResponse
    {
        $authors = $this->authorRepository->findPartialAuthorsWithPartialBooks();
        
        return $this->json($this->formatAuthors($authors));
    }

    #[Route('/authors/dto', name: 'authors_dto')]
    public function dto(): JsonResponse
    {
        $summaries = $this->authorRepository->getAuthorBookSummaries();
        
        return $this->json($summaries);
    }

    /**
     * Extracts serialization logic to adhere to DRY and improve SRP.
     * In a larger application, this would belong in a dedicated Transformer or Serializer class.
     */
    private function formatAuthors(array $authors): array
    {
        $data = [];

        foreach ($authors as $author) {
            $books = [];
            foreach ($author->getBooks() as $book) {
                $books[] = [
                    'id' => $book->getId(),
                    'title' => $book->getTitle(),
                ];
            }

            $data[] = [
                'id' => $author->getId(),
                'name' => $author->getName(),
                'books' => $books,
            ];
        }

        return $data;
    }
}

<?php

namespace App\Controller;

use App\Repository\BookRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api', name: 'api_')]
class BookController extends AbstractController
{
    public function __construct(
        private readonly BookRepository $bookRepository
    ) {}

    #[Route('/books/{id}', name: 'book_show')]
    public function show(int $id): JsonResponse
    {
        $book = $this->bookRepository->find($id);
        
        if (!$book) {
            return $this->json(['error' => 'Book not found'], 404);
        }

        // Even without JOIN FETCH in the repository, this should not trigger a second query
        // because of fetch="EAGER" on the Book::$author relation.
        return $this->json([
            'id' => $book->getId(),
            'title' => $book->getTitle(),
            'author' => [
                'id' => $book->getAuthor()->getId(),
                'name' => $book->getAuthor()->getName(),
            ],
        ]);
    }
}

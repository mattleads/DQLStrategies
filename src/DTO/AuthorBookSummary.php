<?php

namespace App\DTO;

readonly class AuthorBookSummary
{
    public function __construct(
        public int $authorId,
        public string $authorName,
        public int $bookId,
        public string $bookTitle
    ) {}
}

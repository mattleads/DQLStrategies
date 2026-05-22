<?php

namespace App\DataFixtures;

use App\Entity\Author;
use App\Entity\Book;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        for ($i = 1; $i <= 10; $i++) {
            $author = new Author();
            $author->setName('Author ' . $i);
            
            for ($j = 1; $j <= 5; $j++) {
                $book = new Book();
                $book->setTitle('Book ' . $j . ' by Author ' . $i);
                $book->setAuthor($author);
                $manager->persist($book);
            }
            
            $manager->persist($author);
        }

        $manager->flush();
    }
}

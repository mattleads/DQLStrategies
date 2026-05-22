<?php

namespace App\Command;

use App\Repository\AuthorRepository;
use App\Repository\BookRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:compare-strategies',
    description: 'Benchmarks and compares Doctrine N+1 optimization strategies.',
)]
class CompareStrategiesCommand extends Command
{
    public function __construct(
        private readonly AuthorRepository $authorRepository,
        private readonly BookRepository $bookRepository,
        private readonly EntityManagerInterface $em
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Doctrine N+1 Strategies Benchmark');
        
        $iterations = 50;
        $io->text("Running {$iterations} iterations per strategy to calculate reliable averages...");

        $results = [];

        // 1. N+1 Problem
        $results[] = $this->benchmark('1. N+1 Problem', 'Baseline: 1 query for Author, N queries for Books.', $iterations, function () {
            $authors = $this->authorRepository->findAll();
            foreach ($authors as $author) {
                foreach ($author->getBooks() as $book) {
                    $book->getTitle();
                }
            }
        });

        // 2. JOIN FETCH
        $results[] = $this->benchmark('2. JOIN FETCH', 'Eager loads collections in 1 query via DQL.', $iterations, function () {
            $authors = $this->authorRepository->findAllWithBooks();
            foreach ($authors as $author) {
                foreach ($author->getBooks() as $book) {
                    $book->getTitle();
                }
            }
        });
        
        // 3. Eager Loading (Query Builder)
        $results[] = $this->benchmark('3. Eager Fetch', 'Eager loading relations dynamically using query builder.', $iterations, function () {
            // Because EAGER attribute breaks Iterators in Doctrine 3.x, we dynamically fetch join
            // which serves the same exact purpose for eager fetching books with their authors.
            $books = $this->bookRepository->createQueryBuilder('b')
                ->addSelect('a')
                ->join('b.author', 'a')
                ->getQuery()
                ->getResult();
                
            foreach ($books as $book) {
                $book->getAuthor()->getName();
            }
        });

        // 4. Partial Objects
        $results[] = $this->benchmark('4. Partial Objects', 'Hydrates only specific fields, reducing memory.', $iterations, function () {
            $authors = $this->authorRepository->findPartialAuthorsWithPartialBooks();
            foreach ($authors as $author) {
                foreach ($author->getBooks() as $book) {
                    $book->getTitle();
                }
            }
        });

        // 5. DTO Hydration
        $results[] = $this->benchmark('5. DTO Hydration', 'Bypasses ORM entities entirely. Fastest array fetch.', $iterations, function () {
            $summaries = $this->authorRepository->getAuthorBookSummaries();
            foreach ($summaries as $summary) {
                $title = $summary->bookTitle;
            }
        });

        // 6. Iterator (N+1)
        $results[] = $this->benchmark('6. Iterator (N+1)', 'Streams entities, but lazy-loading relations triggers N+1.', $iterations, function () {
            $authors = $this->authorRepository->findAllIterable();
            foreach ($authors as $author) {
                foreach ($author->getBooks() as $book) {
                    $book->getTitle();
                }
            }
        });

        // 7. Iterator (DTO)
        $results[] = $this->benchmark('7. Iterator (DTO)', 'Streams DTOs. Lowest RAM usage for massive exports.', $iterations, function () {
            $summaries = $this->authorRepository->getAuthorBookSummariesIterable();
            foreach ($summaries as $summary) {
                $title = $summary->bookTitle;
            }
        });

        $table = new Table($output);
        $table->setHeaders(['Strategy Name', 'CPU (avg)', 'RAM (alloc)', 'Time (avg)', 'Summary']);
        $table->setRows($results);
        $table->render();

        $io->success('Benchmark completed successfully.');

        return Command::SUCCESS;
    }

    private function benchmark(string $name, string $summary, int $iterations, callable $strategy): array
    {
        // --- 1. Measure CPU and Time over N iterations ---
        $this->em->clear();
        gc_collect_cycles();
        
        $startCpu = getrusage();
        $startTime = microtime(true);

        for ($i = 0; $i < $iterations; $i++) {
            $this->em->clear();
            $strategy();
        }

        $endTime = microtime(true);
        $endCpu = getrusage();
        
        $cpuUser = ($endCpu["ru_utime.tv_sec"] - $startCpu["ru_utime.tv_sec"]) * 1000
                 + ($endCpu["ru_utime.tv_usec"] - $startCpu["ru_utime.tv_usec"]) / 1000;
        $cpuSys  = ($endCpu["ru_stime.tv_sec"] - $startCpu["ru_stime.tv_sec"]) * 1000
                 + ($endCpu["ru_stime.tv_usec"] - $startCpu["ru_stime.tv_usec"]) / 1000;
        $cpuTotal = $cpuUser + $cpuSys;

        $timeMs = ($endTime - $startTime) * 1000;
        
        $avgCpu = $cpuTotal / $iterations;
        $avgTime = $timeMs / $iterations;

        // --- 2. Measure Memory for ONE distinct run ---
        $this->em->clear();
        gc_collect_cycles();
        
        $memBefore = memory_get_usage();
        $strategy();
        $memAfter = memory_get_usage();
        
        // Calculate allocated memory during the run
        $memUsed = max(0, ($memAfter - $memBefore) / 1024 / 1024);

        return [
            $name,
            sprintf('%.2f ms', $avgCpu),
            sprintf('%.4f MB', $memUsed),
            sprintf('%.2f ms', $avgTime),
            $summary
        ];
    }
}

# Symfony 8.1 Doctrine N+1 Query Optimization Strategies

This repository provides a practical, working demonstration of advanced Doctrine ORM strategies to eliminate the "N+1 query problem" in Symfony applications.

The N+1 problem occurs when an ORM executes one query to fetch $N$ entities and then $N$ additional queries to fetch related data for each entity, leading to significant performance bottlenecks.

## Core Features

- **Symfony 8.1** integration with **Doctrine ORM 3.x**.
- **Strategy 1: DQL & JOIN FETCH** — Eager hydration of collections in a single round-trip.
- **Strategy 2: Eager Fetch Mode** — Eager loading relations dynamically using the query builder.
- **Strategy 3: Partial Objects** — Lightweight hydration for high-performance read-only APIs.
- **Strategy 4: DTO Hydration** — The ultimate optimization using the DQL `NEW` operator to bypass entity overhead.
- **Strategy 5: Iterator (N+1)** — Demonstrates the pitfalls of streaming entities while lazy-loading relations.
- **Strategy 6: Iterator (DTO)** — The most memory-efficient approach for massive data exports, combining streaming with DTOs.
- **Interactive Benchmarking** — Custom Symfony Console Command to measure CPU, RAM, and Execution Time for all strategies.
- **Functional Testing** — Automated verification of query counts using the Symfony Profiler.

---

## Installation

1. **Clone the repository:**
   ```bash
   git clone https://github.com/mattleads/DQLStrategies.git
   cd DQLStrategies
   ```

2. **Install dependencies:**
   ```bash
   composer install
   ```

3. **Setup the database (SQLite):**
   ```bash
   php bin/console doctrine:database:create --if-not-exists
   php bin/console doctrine:schema:update --force
   php bin/console doctrine:fixtures:load --no-interaction
   ```

---

## Usage Examples

This project exposes several API endpoints and repository methods to demonstrate different levels of optimization.

### 1. The N+1 Problem (The "Before")
Fetches 10 authors and then triggers 10 individual queries to fetch their books.
- **URL:** `GET /api/authors/n-plus-one`
- **Queries:** 11 (1 + 10)

### 2. JOIN FETCH (Strategy 2)
Uses explicit DQL joins to pull all authors and books in one go.
- **URL:** `GET /api/authors/join-fetch`
- **Queries:** 1
- **Code:** `AuthorRepository::findAllWithBooks()`

### 3. Eager Fetching (Strategy 3)
Demonstrates pre-fetching a relation dynamically using the query builder.
- **URL:** `GET /api/books/{id}`
- **Queries:** 1 (Fetching the book also fetches the author automatically)

### 4. Partial Objects (Strategy 4)
Hydrates only specific fields (`id`, `name`) to save memory and CPU.
- **URL:** `GET /api/authors/partial`
- **Queries:** 1
- **Code:** `AuthorRepository::findPartialAuthorsWithPartialBooks()`

### 5. DTO Hydration (Strategy 5)
Hydrates immutable PHP 8.2 classes directly from SQL. This is the fastest method as it bypasses Doctrine's Unit of Work and Proxy system.
- **URL:** `GET /api/authors/dto`
- **Queries:** 1
- **Code:** `AuthorRepository::getAuthorBookSummaries()`

### 6. Iterator (N+1) (Strategy 6)
Streams entities from the database. However, because it still lazy-loads relations inside the iteration loop, it still suffers from the N+1 problem.
- **Code:** `AuthorRepository::findAllIterable()`

### 7. Iterator (DTO) (Strategy 7)
The absolute best approach for massive data exports (like CSVs). It streams DTOs directly from the database by iterating from the "Many" side of the relation, resulting in near-zero memory footprint and no N+1 queries.
- **Code:** `AuthorRepository::getAuthorBookSummariesIterable()`

---

## Verification

You can verify these optimizations using the built-in functional tests:

```bash
vendor/bin/phpunit
```

These tests use the Symfony Web Profiler to assert that the optimized endpoints execute exactly **1 database query** regardless of the dataset size.

---

## Benchmarking

A custom Symfony Console Command is included to benchmark the CPU, RAM, and Execution Time for each strategy side-by-side.

Run the following command to see the comparison table:

```bash
php bin/console app:compare-strategies
```

**Example Output:**
```text
+--------------------+-----------+-------------+------------+------------------------------------------------------------+
| Strategy Name      | CPU (avg) | RAM (alloc) | Time (avg) | Summary                                                    |
+--------------------+-----------+-------------+------------+------------------------------------------------------------+
| 1. N+1 Problem     | 1.81 ms   | 0.1607 MB   | 2.05 ms    | Baseline: 1 query for Author, N queries for Books.         |
| 2. JOIN FETCH      | 1.26 ms   | 0.0741 MB   | 1.33 ms    | Eager loads collections in 1 query via DQL.                |
| 3. Eager Fetch     | 1.02 ms   | 0.0714 MB   | 1.02 ms    | Eager loading relations dynamically using query builder.   |
| 4. Partial Objects | 1.15 ms   | 0.0741 MB   | 1.15 ms    | Hydrates only specific fields, reducing memory.            |
| 5. DTO Hydration   | 0.35 ms   | 0.0084 MB   | 0.35 ms    | Bypasses ORM entities entirely. Fastest array fetch.       |
| 6. Iterator (N+1)  | 1.50 ms   | 0.1615 MB   | 1.50 ms    | Streams entities, but lazy-loading relations triggers N+1. |
| 7. Iterator (DTO)  | 0.36 ms   | 0.0081 MB   | 0.36 ms    | Streams DTOs. Lowest RAM usage for massive exports.        |
+--------------------+-----------+-------------+------------+------------------------------------------------------------+
```

<?php

declare(strict_types=1);

namespace App\Interfaces;

/**
 * Kontrak dasar Repository/Model untuk operasi pembacaan data.
 */
interface RepositoryInterface
{
    /**
     * Mengambil seluruh daftar record.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findAll(): array;

    /**
     * Mengambil satu record berdasarkan ID numerik.
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array;
}

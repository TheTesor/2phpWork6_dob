<?php

namespace App\Repository;

use App\Entity\Note;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Note>
 */
class NoteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Note::class);
    }

    /**
     * @return Note[]
     */
    public function findByFilters(?string $search, ?string $sort, ?string $order): array
    {
        $qb = $this->createQueryBuilder('n');

        if ($search !== null && $search !== '') {
            $term = mb_strtolower($search);
            $qb
                ->andWhere('LOWER(n.title) LIKE :term OR LOWER(n.content) LIKE :term')
                ->setParameter('term', '%'.$term.'%');
        }

        $direction = strtolower((string) $order) === 'asc' ? 'ASC' : 'DESC';

        if ($sort === 'createdAt') {
            $qb->orderBy('n.createdAt', $direction);
        } else {
            $qb->orderBy('n.id', 'DESC');
        }

        return $qb->getQuery()->getResult();
    }
}

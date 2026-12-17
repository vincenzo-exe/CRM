<?php

namespace App\Repository;

use App\Entity\Lead;
use App\Entity\User;
use App\Enum\LeadStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

final class LeadRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Lead::class);
    }

    /** @return array{total: int, byStatus: array<string, int>} */
    public function dashboardSummary(User $user, bool $isAdmin): array
    {
        $counts = array_fill_keys(
            array_map(static fn (LeadStatus $status): string => $status->value, LeadStatus::cases()),
            0,
        );

        $query = $this->createQueryBuilder('lead')
            ->select('lead.status AS status, COUNT(lead.id) AS total')
            ->groupBy('lead.status');

        if (!$isAdmin) {
            $query->andWhere('lead.owner = :owner')->setParameter('owner', $user);
        }

        foreach ($query->getQuery()->getScalarResult() as $row) {
            $counts[(string) $row['status']] = (int) $row['total'];
        }

        return [
            'total' => array_sum($counts),
            'byStatus' => $counts,
        ];
    }

    /** @return list<Lead> */
    public function findRecentVisible(User $user, bool $isAdmin, int $limit = 5): array
    {
        $query = $this->createQueryBuilder('lead')
            ->leftJoin('lead.owner', 'owner')
            ->addSelect('owner')
            ->orderBy('lead.createdAt', 'DESC')
            ->setMaxResults(max(1, $limit));

        if (!$isAdmin) {
            $query->andWhere('lead.owner = :owner')->setParameter('owner', $user);
        }

        return $query->getQuery()->getResult();
    }

    /** @return list<Lead> */
    public function findVisible(User $user, bool $isAdmin, string $search = '', ?LeadStatus $status = null): array
    {
        $query = $this->createQueryBuilder('lead')
            ->leftJoin('lead.owner', 'owner')
            ->addSelect('owner')
            ->orderBy('lead.createdAt', 'DESC');

        if (!$isAdmin) {
            $query->andWhere('lead.owner = :owner')->setParameter('owner', $user);
        }
        if ($search !== '') {
            $query->andWhere('LOWER(lead.name) LIKE :search OR LOWER(lead.company) LIKE :search')
                ->setParameter('search', '%'.mb_strtolower($search).'%');
        }
        if ($status !== null) {
            $query->andWhere('lead.status = :status')->setParameter('status', $status);
        }

        return $query->getQuery()->getResult();
    }
}

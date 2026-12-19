<?php

namespace App\Repository;

use App\Entity\Client;
use App\Entity\Project;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Project>
 */
class ProjectRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Project::class);
    }

    /**
     * @return list<Project>
     */
    public function findForClient(Client $client): array
    {
        return $this->createQueryBuilder('project')
            ->andWhere('project.client = :client')
            ->setParameter('client', $client)
            ->orderBy('project.deadline')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return list<Project>
     */
    public function findAllWithClient(): array
    {
        return $this->createQueryBuilder('project')
            ->addSelect('client')
            ->join('project.client', 'client')
            ->orderBy('project.deadline')
            ->getQuery()
            ->getResult();
    }
}

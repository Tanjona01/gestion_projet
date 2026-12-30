<?php

namespace App\Repository;

use App\Entity\SiteActivity;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

final class SiteActivityRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SiteActivity::class);
    }

    public function createProjectAndClientActivityQueryBuilder(): QueryBuilder
    {
        return $this->createQueryBuilder('activity')
            ->andWhere('activity.project IS NOT NULL OR activity.description LIKE :clientCreated OR activity.description LIKE :clientUpdated OR activity.description LIKE :clientDeleted OR activity.description LIKE :projectDeleted')
            ->setParameter('clientCreated', 'Création du client «%')
            ->setParameter('clientUpdated', 'Modification du client «%')
            ->setParameter('clientDeleted', 'Suppression du client «%')
            ->setParameter('projectDeleted', 'Suppression du projet «%');
    }
}

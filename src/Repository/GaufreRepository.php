<?php

namespace App\Repository;

use App\Entity\Gaufre;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method Gaufre|null find($id, $lockMode = null, $lockVersion = null)
 * @method Gaufre|null findOneBy(array $criteria, array $orderBy = null)
 * @method Gaufre[]    findAll()
 * @method Gaufre[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class GaufreRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Gaufre::class);
    }
}

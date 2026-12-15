<?php

namespace App\Repository;

use App\Entity\Appartenance;
use App\Entity\Groupe;
use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Appartenance> */
class AppartenanceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Appartenance::class);
    }

    /** L'adhésion d'un utilisateur à un groupe, ou null s'il n'en est pas membre. */
    public function trouver(Utilisateur $utilisateur, Groupe $groupe): ?Appartenance
    {
        return $this->findOneBy(['utilisateur' => $utilisateur, 'groupe' => $groupe]);
    }

    /** @return Appartenance[] */
    public function dUnUtilisateur(Utilisateur $utilisateur): array
    {
        return $this->findBy(['utilisateur' => $utilisateur]);
    }
}

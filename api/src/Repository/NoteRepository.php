<?php

namespace App\Repository;

use App\Entity\Note;
use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Note> */
class NoteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Note::class);
    }

    /**
     * Notes écrites par l'utilisateur, de la plus récemment modifiée à la plus ancienne.
     * Filtres facultatifs : un tag exact, et un mot recherché dans le titre ou le contenu.
     *
     * @return Note[]
     */
    public function rechercher(Utilisateur $auteur, ?string $tag = null, ?string $mot = null): array
    {
        $qb = $this->createQueryBuilder('n')
            ->andWhere('n.auteur = :auteur')
            ->setParameter('auteur', $auteur)
            ->orderBy('n.dateModification', 'DESC');

        if ($tag !== null && $tag !== '') {
            $qb->innerJoin('n.tags', 't')
                ->andWhere('t.libelle = :tag')
                ->setParameter('tag', mb_strtolower(trim($tag)));
        }

        if ($mot !== null && $mot !== '') {
            $motif = '%' . addcslashes(trim($mot), '%_\\') . '%';
            $qb->andWhere('n.titre LIKE :mot OR n.contenu LIKE :mot')
                ->setParameter('mot', $motif);
        }

        return $qb->getQuery()->getResult();
    }
}

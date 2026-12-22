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
     * Filtres facultatifs :
     *  - $tag : un tag exact ;
     *  - $mot : un mot cherché dans le titre, le contenu, les tags ou le titre et l'auteur des ouvrages cités ;
     *  - $groupe : « prive » (notes personnelles) ou l'identifiant d'un groupe.
     *
     * @return Note[]
     */
    public function rechercher(Utilisateur $auteur, ?string $tag = null, ?string $mot = null, ?string $groupe = null): array
    {
        $qb = $this->createQueryBuilder('n')
            ->distinct()
            ->andWhere('n.auteur = :auteur')
            ->setParameter('auteur', $auteur)
            ->orderBy('n.dateModification', 'DESC');

        if ($tag !== null && $tag !== '') {
            $qb->innerJoin('n.tags', 't')
                ->andWhere('t.libelle = :tag')
                ->setParameter('tag', mb_strtolower(trim($tag)));
        }

        if ($mot !== null && trim($mot) !== '') {
            $motif = '%' . addcslashes(mb_strtolower(trim($mot)), '%_\\') . '%';
            $qb->leftJoin('n.tags', 'tm')
                ->leftJoin('n.sources', 'sm')
                ->andWhere('LOWER(n.titre) LIKE :mot OR LOWER(n.contenu) LIKE :mot OR tm.libelle LIKE :mot'
                    . ' OR LOWER(sm.titrePage) LIKE :mot OR LOWER(sm.auteur) LIKE :mot')
                ->setParameter('mot', $motif);
        }

        if ($groupe === 'prive') {
            $qb->andWhere('n.groupe IS NULL');
        } elseif ($groupe !== null && ctype_digit($groupe)) {
            $qb->andWhere('IDENTITY(n.groupe) = :groupe')
                ->setParameter('groupe', (int) $groupe);
        }

        return $qb->getQuery()->getResult();
    }
}

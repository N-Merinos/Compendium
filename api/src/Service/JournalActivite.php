<?php

namespace App\Service;

use App\Entity\Utilisateur;
use MongoDB\BSON\UTCDateTime;
use MongoDB\Client;
use MongoDB\Collection;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Journal d'activité, stocké dans MongoDB (base NoSQL orientée documents).
 * Chaque action importante devient un document, sans schéma fixe.
 * Un incident du journal ne doit jamais empêcher l'action elle-même d'aboutir.
 */
class JournalActivite
{
    private ?Collection $collection = null;

    public function __construct(
        #[Autowire(env: 'MONGODB_URL')] private string $url,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @param array<string, mixed> $details informations complémentaires propres à l'action
     */
    public function enregistrer(
        Utilisateur $utilisateur,
        string $action,
        ?string $typeCible = null,
        ?int $idCible = null,
        ?int $groupeId = null,
        array $details = [],
    ): void {
        $document = [
            'utilisateur_id' => $utilisateur->getId(),
            'action' => $action,
            'cible' => $typeCible !== null ? ['type' => $typeCible, 'id' => $idCible] : null,
            'groupe_id' => $groupeId,
            'date' => new UTCDateTime(),
        ];
        if ($details !== []) {
            $document['details'] = $details;
        }

        try {
            $this->collection()->insertOne($document);
        } catch (\Throwable $e) {
            $this->logger->error("Journal d'activité indisponible : " . $e->getMessage());
        }
    }

    /**
     * Les dernières actions d'un utilisateur, de la plus récente à la plus ancienne.
     *
     * @return list<array<string, mixed>>
     */
    public function recentes(Utilisateur $utilisateur, int $limite = 50): array
    {
        try {
            $resultat = $this->collection()->find(
                ['utilisateur_id' => $utilisateur->getId()],
                [
                    'sort' => ['date' => -1],
                    'limit' => $limite,
                    'typeMap' => ['root' => 'array', 'document' => 'array'],
                ],
            );
        } catch (\Throwable $e) {
            $this->logger->error("Journal d'activité indisponible : " . $e->getMessage());

            return [];
        }

        $entrees = [];
        foreach ($resultat as $doc) {
            $entrees[] = [
                'action' => $doc['action'],
                'cible' => $doc['cible'] ?? null,
                'groupeId' => $doc['groupe_id'] ?? null,
                'details' => $doc['details'] ?? null,
                'date' => $doc['date']->toDateTime()->format(\DATE_ATOM),
            ];
        }

        return $entrees;
    }

    /**
     * Droit à l'effacement : supprime les entrées d'un utilisateur et efface son identité des entrées des autres
     * (cible d'une exclusion, membre ajouté), y compris la copie de ses notes conservée comme preuve.
     */
    public function effacer(int $idUtilisateur): void
    {
        try {
            $collection = $this->collection();
            $collection->deleteMany(['utilisateur_id' => $idUtilisateur]);
            $collection->updateMany(
                ['cible.type' => 'utilisateur', 'cible.id' => $idUtilisateur],
                ['$set' => ['cible' => null], '$unset' => ['details.preuves' => '']],
            );
            $collection->updateMany(
                ['details.membre_id' => $idUtilisateur],
                ['$unset' => ['details.membre_id' => '']],
            );
        } catch (\Throwable $e) {
            $this->logger->error("Journal d'activité indisponible : " . $e->getMessage());
        }
    }

    private function collection(): Collection
    {
        // Délais courts : si MongoDB est arrêté, l'API ne reste pas bloquée.
        return $this->collection ??= (new Client($this->url, [
            'serverSelectionTimeoutMS' => 2000,
            'connectTimeoutMS' => 2000,
        ]))->selectCollection('compendium', 'journal');
    }
}

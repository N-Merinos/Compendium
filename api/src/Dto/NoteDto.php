<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/** Données attendues pour créer ou modifier une note. */
class NoteDto
{
    private const MAX_SOURCES = 20;

    /**
     * @param mixed[]  $sources sources citées, au moins une : soit une adresse web (texte), soit un objet
     *                          {type: "web"|"ouvrage", url, titre, auteur, annee, editeur, passage}
     * @param string[] $tags    mots-clés personnels de l'utilisateur
     */
    public function __construct(
        #[Assert\NotBlank(message: 'Le titre est obligatoire.')]
        #[Assert\Length(max: 255)]
        public string $titre = '',

        #[Assert\NotBlank(message: 'Le contenu est obligatoire.')]
        public string $contenu = '',

        public array $sources = [],

        #[Assert\Count(max: 30)]
        #[Assert\All([
            new Assert\NotBlank(),
            new Assert\Length(max: 100),
        ])]
        public array $tags = [],

        #[Assert\Choice(choices: ['nom', 'pseudo', 'anonyme'], message: 'Mode de signature inconnu.')]
        public ?string $modeSignature = null,

        /** Groupe dans lequel partager la note ; absent ou null = note personnelle. */
        #[Assert\Positive]
        public ?int $groupeId = null,
    ) {
    }

    /**
     * Les sources sous une forme unique : une adresse seule devient une source web.
     * Chaque élément : type, url, titre, auteur, annee, editeur, passage (null si vide).
     *
     * @return array<int, array<string, mixed>>
     */
    public function sourcesNormalisees(): array
    {
        $resultat = [];
        foreach ($this->sources as $s) {
            $brut = is_string($s) ? ['type' => 'web', 'url' => $s] : (is_array($s) ? $s : []);
            $type = $brut['type'] ?? 'web';
            $annee = $brut['annee'] ?? null;
            $normalisee = [
                'type' => $type,
                'url' => self::texte($brut['url'] ?? null),
                'titre' => self::texte($brut['titre'] ?? null),
                'auteur' => self::texte($brut['auteur'] ?? null),
                'annee' => is_numeric($annee) ? (int) $annee : (self::texte($annee) === null ? null : $annee),
                'editeur' => self::texte($brut['editeur'] ?? null),
                'passage' => self::texte($brut['passage'] ?? null),
            ];
            // Une source web ne garde que son adresse.
            if ($type === 'web') {
                $normalisee['titre'] = $normalisee['auteur'] = $normalisee['annee'] = $normalisee['editeur'] = $normalisee['passage'] = null;
            }
            $resultat[json_encode($normalisee)] = $normalisee; // sans doublons
        }

        return array_values($resultat);
    }

    #[Assert\Callback]
    public function validerSources(ExecutionContextInterface $contexte): void
    {
        if (count($this->sources) === 0) {
            $contexte->buildViolation('Une note doit citer au moins une source.')->atPath('sources')->addViolation();

            return;
        }
        if (count($this->sources) > self::MAX_SOURCES) {
            $contexte->buildViolation('Une note ne peut pas citer plus de ' . self::MAX_SOURCES . ' sources.')->atPath('sources')->addViolation();

            return;
        }

        $anneeMax = (int) date('Y') + 1;
        foreach (array_values($this->sources) as $i => $s) {
            $n = $i + 1;
            $erreur = static fn (string $message) => $contexte
                ->buildViolation("Source $n : $message")
                ->atPath("sources[$i]")
                ->addViolation();

            if (!is_string($s) && !is_array($s)) {
                $erreur('format invalide.');
                continue;
            }
            $brut = is_string($s) ? ['type' => 'web', 'url' => $s] : $s;
            $type = $brut['type'] ?? 'web';
            if (!in_array($type, ['web', 'ouvrage'], true)) {
                $erreur("le type doit être « web » ou « ouvrage ».");
                continue;
            }

            $url = self::texte($brut['url'] ?? null);
            if ($url !== null && !self::adresseValide($url)) {
                $erreur("l'adresse doit être une adresse web valide, commençant par http:// ou https://.");
            }

            if ($type === 'web') {
                if ($url === null) {
                    $erreur("indiquez l'adresse web.");
                }
                continue;
            }

            $titre = self::texte($brut['titre'] ?? null);
            $auteur = self::texte($brut['auteur'] ?? null);
            if ($titre === null) {
                $erreur("indiquez le titre de l'ouvrage.");
            }
            if ($auteur === null) {
                $erreur("indiquez le nom de l'auteur.");
            }
            foreach (['titre' => 'titre', 'auteur' => 'nom de l\'auteur', 'editeur' => 'éditeur', 'passage' => 'passage'] as $champ => $libelle) {
                $valeur = self::texte($brut[$champ] ?? null);
                if ($valeur !== null && mb_strlen($valeur) > 255) {
                    $erreur("le $libelle ne doit pas dépasser 255 caractères.");
                }
            }
            $annee = $brut['annee'] ?? null;
            if (self::texte($annee) !== null && (!is_numeric($annee) || (int) $annee < 1 || (int) $annee > $anneeMax || (string) (int) $annee !== trim((string) $annee))) {
                $erreur("l'année doit être un nombre entre 1 et $anneeMax.");
            }
        }
    }

    private static function texte(mixed $valeur): ?string
    {
        if (!is_string($valeur) && !is_int($valeur)) {
            return null;
        }
        $valeur = trim((string) $valeur);

        return $valeur === '' ? null : $valeur;
    }

    private static function adresseValide(string $url): bool
    {
        return mb_strlen($url) <= 2048
            && filter_var($url, FILTER_VALIDATE_URL) !== false
            && in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true);
    }
}

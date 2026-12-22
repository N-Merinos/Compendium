# Scénario de test de l'API : sources physiques (ouvrages) et sources web.
# Lancement (depuis le dossier du projet) :
#   powershell -ExecutionPolicy Bypass -File scripts\test-sources.ps1

$base = 'http://localhost:8000/api'

function Appel($methode, $chemin, $corps = $null, $jeton = $null) {
    $p = @{ Method = $methode; Uri = "$base$chemin"; ContentType = 'application/json; charset=utf-8'; Headers = @{} }
    if ($jeton) { $p.Headers.Authorization = "Bearer $jeton" }
    if ($corps) { $p.Body = [System.Text.Encoding]::UTF8.GetBytes(($corps | ConvertTo-Json -Depth 8)) }
    try { $r = Invoke-RestMethod @p; $r }
    catch {
        $code = $_.Exception.Response.StatusCode.value__
        # Corps de la réponse : selon la version de PowerShell, il est dans ErrorDetails ou dans le flux de la réponse.
        $corps = $null
        if ($_.ErrorDetails -and $_.ErrorDetails.Message) { $corps = $_.ErrorDetails.Message }
        elseif ($_.Exception.Response) {
            try { $corps = (New-Object System.IO.StreamReader($_.Exception.Response.GetResponseStream())).ReadToEnd() } catch { }
        }
        $detail = ''
        if ($corps) {
            try { $detail = (($corps | ConvertFrom-Json -ErrorAction Stop).violations | ForEach-Object { $_.title }) -join ' | ' } catch { }
        }
        "ERREUR HTTP $code $detail"
    }
}

function Titre($texte) { Write-Host "`n=== $texte ===" -ForegroundColor Cyan }

$null = Appel Post '/inscription' @{ email = 'sophie@exemple.fr'; pseudo = 'sophie'; motDePasse = 'MotDePasse-2026'; estMajeur = $true }
$t = (Appel Post '/login' @{ email = 'sophie@exemple.fr'; password = 'MotDePasse-2026' }).token

function Note($sources, $titre = 'Note de test') {
    Appel Post '/notes' @{ titre = $titre; contenu = 'Contenu de test.'; sources = $sources; tags = @('sources') } $t
}

Titre "1. Ouvrage complet, avec une adresse facultative (attendu : une note créée)"
$a = Note @(@{ type = 'ouvrage'; titre = 'Clean Code'; auteur = 'Robert C. Martin'; annee = 2008; editeur = 'Prentice Hall'; passage = 'chapitre 3'; url = 'https://exemple.fr/clean-code' }) 'Fonctions courtes'
"Note $($a.id) : $($a.sources[0].libelle)"

Titre "2. Ouvrage sans adresse, titre et auteur seulement (attendu : une note créée)"
$b = Note @(@{ type = 'ouvrage'; titre = 'Le Petit Prince'; auteur = 'Antoine de Saint-Exupéry' }) 'Citation'
"Note $($b.id) : $($b.sources[0].libelle), adresse = '$($b.sources[0].url)'"

Titre "3. Ancien format, une simple adresse (attendu : une note créée, source de type web)"
$c = Note @('https://exemple.fr/ancien-format') 'Ancien format'
"Note $($c.id) : type = $($c.sources[0].type)"

Titre "4. Mélange web + ouvrage dans la même note (attendu : deux sources)"
$d = Note @('https://exemple.fr/web', @{ type = 'ouvrage'; titre = 'Refactoring'; auteur = 'Martin Fowler'; annee = 1999 }) 'Mélange'
"Note $($d.id) : $($d.sources.Count) sources"

Titre "5. Ouvrage sans auteur (attendu : ERREUR HTTP 422)"
Note @(@{ type = 'ouvrage'; titre = 'Sans auteur' })

Titre "6. Ouvrage sans titre (attendu : ERREUR HTTP 422)"
Note @(@{ type = 'ouvrage'; auteur = 'Quelqu''un' })

Titre "7. Année absurde (attendu : ERREUR HTTP 422)"
Note @(@{ type = 'ouvrage'; titre = 'T'; auteur = 'A'; annee = 'abcd' })

Titre "8. Source web sans adresse (attendu : ERREUR HTTP 422)"
Note @(@{ type = 'web' })

Titre "9. Type inconnu (attendu : ERREUR HTTP 422)"
Note @(@{ type = 'video'; url = 'https://exemple.fr' })

Titre "10. Aucune source (attendu : ERREUR HTTP 422)"
Note @()

Titre "11. Recherche par auteur : « fowler » (attendu : la note Mélange)"
Appel Get '/notes?q=fowler' $null $t | ForEach-Object { $_.titre }

Titre "12. Recherche par titre d'ouvrage : « petit prince » (attendu : la note Citation)"
Appel Get '/notes?q=petit%20prince' $null $t | ForEach-Object { $_.titre }

Titre "13. Modification : la note 1 passe à une autre source (attendu : l'ouvrage Refactoring)"
$m = Appel Put "/notes/$($a.id)" @{ titre = 'Fonctions courtes'; contenu = 'Contenu modifié.'; sources = @(@{ type = 'ouvrage'; titre = 'Refactoring'; auteur = 'Martin Fowler'; annee = 1999 }); tags = @() } $t
$m.sources | ForEach-Object { $_.libelle }
'Terminé'
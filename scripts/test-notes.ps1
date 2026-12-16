# Scénario de test de l'API : notes, tags, recherche et droits d'accès.
# Lancement (depuis le dossier du projet) :
#   powershell -ExecutionPolicy Bypass -File scripts\test-notes.ps1

$base = 'http://localhost:8000/api'

function Appel($methode, $chemin, $corps = $null, $jeton = $null) {
    $p = @{ Method = $methode; Uri = "$base$chemin"; ContentType = 'application/json'; Headers = @{} }
    if ($jeton) { $p.Headers.Authorization = "Bearer $jeton" }
    if ($corps) { $p.Body = ($corps | ConvertTo-Json -Depth 5) }
    try { $r = Invoke-RestMethod @p; $r }
    catch { "ERREUR HTTP " + $_.Exception.Response.StatusCode.value__ }
}

function Titre($texte) { Write-Host "`n=== $texte ===" -ForegroundColor Cyan }

Titre "1. Deux utilisateurs (409 si déjà créés : normal)"
$null = Appel Post '/inscription' @{ email = 'alice@exemple.fr'; pseudo = 'alice'; motDePasse = 'MotDePasse-2026'; estMajeur = $true }
$null = Appel Post '/inscription' @{ email = 'bob@exemple.fr'; pseudo = 'bob'; motDePasse = 'MotDePasse-2026'; estMajeur = $true }
$ta = (Appel Post '/login' @{ email = 'alice@exemple.fr'; password = 'MotDePasse-2026' }).token
$tb = (Appel Post '/login' @{ email = 'bob@exemple.fr'; password = 'MotDePasse-2026' }).token
Write-Host "Jetons obtenus : $([bool]$ta) / $([bool]$tb)"

Titre "2. Alice crée une note"
$note = Appel Post '/notes' @{
    titre = 'Docker Compose'
    contenu = 'Permet de lancer plusieurs services avec une seule commande.'
    sources = @('https://docs.docker.com/compose/')
    tags = @('Docker', 'devops')
} $ta
$note | ConvertTo-Json -Depth 5
$id = $note.id

Titre "3. Une note sans source est refusée (attendu : ERREUR HTTP 422)"
Appel Post '/notes' @{ titre = 'Sans source'; contenu = 'x'; sources = @() } $ta

Titre "4. Alice liste ses notes, filtre par tag, puis recherche un mot"
(Appel Get '/notes' $null $ta).Count
(Appel Get '/notes?tag=docker' $null $ta).titre
(Appel Get '/notes?q=commande' $null $ta).titre
Appel Get '/tags' $null $ta | ForEach-Object { "{0} ({1})" -f $_.libelle, $_.nbNotes }

Titre "5. Bob essaie de lire, modifier et supprimer la note d'Alice (attendu : 403 trois fois)"
Appel Get "/notes/$id" $null $tb
Appel Put "/notes/$id" @{ titre = 'Piraté'; contenu = 'x'; sources = @('https://exemple.fr') } $tb
Appel Delete "/notes/$id" $null $tb

Titre "6. Alice modifie sa note"
(Appel Put "/notes/$id" @{
    titre = 'Docker Compose (révisé)'
    contenu = 'Lance plusieurs services avec une seule commande.'
    sources = @('https://docs.docker.com/compose/')
    tags = @('docker')
} $ta).titre

Titre "7. Sans jeton (attendu : ERREUR HTTP 401)"
Appel Get '/notes'

Titre "8. Alice supprime sa note"
Appel Delete "/notes/$id" $null $ta
(Appel Get '/notes' $null $ta).Count

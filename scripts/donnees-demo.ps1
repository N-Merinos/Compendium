# Données de démonstration (fictives) pour Compendium : un compte, deux groupes, quatre notes.
# Lancement (depuis le dossier du projet) :
#   powershell -ExecutionPolicy Bypass -File scripts\donnees-demo.ps1
# Connexion ensuite avec : demo@exemple.fr / MotDePasse-2026

$base = 'http://localhost:8000/api'

function Appel($methode, $chemin, $corps = $null, $jeton = $null) {
    $p = @{ Method = $methode; Uri = "$base$chemin"; ContentType = 'application/json; charset=utf-8'; Headers = @{} }
    if ($jeton) { $p.Headers.Authorization = "Bearer $jeton" }
    if ($corps) { $p.Body = [System.Text.Encoding]::UTF8.GetBytes(($corps | ConvertTo-Json -Depth 5)) }
    try { $r = Invoke-RestMethod @p; $r }
    catch { "ERREUR HTTP " + $_.Exception.Response.StatusCode.value__ }
}

$null = Appel Post '/inscription' @{ email = 'demo@exemple.fr'; pseudo = 'demo_dev'; nom = 'Démo'; motDePasse = 'MotDePasse-2026'; estMajeur = $true }
$jeton = (Appel Post '/login' @{ email = 'demo@exemple.fr'; password = 'MotDePasse-2026' }).token

if (-not $jeton) {
    Write-Host 'Connexion impossible : vérifiez que l''API tourne et que le pseudo demo_dev ou l''adresse demo@exemple.fr ne sont pas pris par un autre compte.' -ForegroundColor Red
    exit 1
}
if (@(Appel Get '/notes' $null $jeton).Count -gt 0) {
    Write-Host 'Des notes existent déjà pour ce compte : rien n''a été ajouté.' -ForegroundColor Yellow
    exit
}

$veille = Appel Post '/groupes' @{ nom = 'Veille DWWM — promo'; sujet = 'Articles et outils suivis par la promotion' } $jeton
$securite = Appel Post '/groupes' @{ nom = 'Lectures sécurité'; sujet = 'Alertes et bonnes pratiques de sécurité' } $jeton

$null = Appel Post '/notes' @{
    titre = 'Image et conteneur Docker : ce qui les distingue'
    contenu = 'Une image est un modèle en lecture seule ; un conteneur en est une instance en cours d''exécution. À retenir pour la mise en place des services du projet.'
    sources = @('https://docs.docker.com/get-started/docker-overview/')
    tags = @('docker', 'déploiement')
    modeSignature = 'pseudo'
    groupeId = $veille.id
} $jeton
$null = Appel Post '/notes' @{
    titre = 'Consentement des mineurs de moins de 15 ans'
    contenu = 'Au-dessous de 15 ans, le consentement du titulaire de l''autorité parentale est requis en plus de celui du mineur.'
    sources = @('https://www.cnil.fr/')
    tags = @('rgpd', 'mineurs')
    modeSignature = 'anonyme'
} $jeton
$null = Appel Post '/notes' @{
    titre = 'Contrôler les accès avec les voters Symfony'
    contenu = 'Un voter centralise la décision d''accès à une ressource : pratique pour les rôles lecteur, membre et propriétaire d''un groupe.'
    sources = @('https://symfony.com/doc/current/security/voters.html')
    tags = @('symfony', 'sécurité')
    modeSignature = 'nom'
    groupeId = $veille.id
} $jeton
$null = Appel Post '/notes' @{
    titre = 'Angular : les signaux pour l''état local'
    contenu = 'Les signaux simplifient le suivi des valeurs qui changent à l''écran, sans passer par des abonnements manuels.'
    sources = @('https://angular.dev/guide/signals')
    tags = @('angular')
    modeSignature = 'pseudo'
} $jeton

Write-Host 'Données de démonstration créées : 2 groupes et 4 notes.' -ForegroundColor Green

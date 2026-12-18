# Scénario de test de l'API : préférences du profil et suppression de compte.
# Lancement (depuis le dossier du projet) :
#   powershell -ExecutionPolicy Bypass -File scripts\test-compte.ps1

$base = 'http://localhost:8000/api'

function Appel($methode, $chemin, $corps = $null, $jeton = $null) {
    $p = @{ Method = $methode; Uri = "$base$chemin"; ContentType = 'application/json; charset=utf-8'; Headers = @{} }
    if ($jeton) { $p.Headers.Authorization = "Bearer $jeton" }
    if ($corps) { $p.Body = [System.Text.Encoding]::UTF8.GetBytes(($corps | ConvertTo-Json -Depth 6)) }
    try { $r = Invoke-RestMethod @p; $r }
    catch { "ERREUR HTTP " + $_.Exception.Response.StatusCode.value__ }
}

function Titre($texte) { Write-Host "`n=== $texte ===" -ForegroundColor Cyan }

function Connexion($nom) {
    $null = Appel Post '/inscription' @{ email = "$nom@exemple.fr"; pseudo = $nom; motDePasse = 'MotDePasse-2026'; estMajeur = $true }
    (Appel Post '/login' @{ email = "$nom@exemple.fr"; password = 'MotDePasse-2026' }).token
}

Titre "1. Deux comptes : zoe (qui sera supprimée) et bob (409 si déjà créé : normal)"
$tz = Connexion 'zoe'
$tb = Connexion 'bob'
$moi = Appel Get '/moi' $null $tz
"zoe : id $($moi.id), signature par défaut = $($moi.signatureDefaut), daltonien = $($moi.modeDaltonien)"

Titre "2. Signature par nom sans nom renseigné (attendu : ERREUR HTTP 422)"
Appel Patch '/moi' @{ signatureDefaut = 'nom' } $tz

Titre "3. Mode de signature inconnu (attendu : ERREUR HTTP 422)"
Appel Patch '/moi' @{ signatureDefaut = 'xyz' } $tz

Titre "4. Zoe renseigne son nom, choisit la signature par nom et active le mode daltonien"
$m = Appel Patch '/moi' @{ nom = 'Zoé Martin'; signatureDefaut = 'nom'; modeDaltonien = $true } $tz
"nom = $($m.nom), signature = $($m.signatureDefaut), daltonien = $($m.modeDaltonien)"

Titre "5. Zoe crée un groupe avec Bob, puis une note dedans"
$g = Appel Post '/groupes' @{ nom = 'Groupe de Zoé'; sujet = 'Test de suppression' } $tz
$null = Appel Post "/groupes/$($g.id)/membres" @{ pseudo = 'bob'; role = 'membre' } $tz
$n = Appel Post '/notes' @{ titre = 'Note de Zoé'; contenu = 'Cette note disparaîtra avec le compte.'; sources = @('https://exemple.fr/zoe'); tags = @('test'); groupeId = $g.id } $tz
"Groupe $($g.id), note $($n.id)"

Titre "6. Suppression avec un mauvais mot de passe (attendu : ERREUR HTTP 403)"
Appel Post '/moi/suppression' @{ motDePasse = 'pas-le-bon-mot-de-passe' } $tz

Titre "7. Suppression refusée : Zoé possède un groupe où Bob est membre (attendu : ERREUR HTTP 409)"
Appel Post '/moi/suppression' @{ motDePasse = 'MotDePasse-2026' } $tz

Titre "8. Zoe supprime d'abord ce groupe, puis son compte"
Appel Delete "/groupes/$($g.id)" $null $tz
Appel Post '/moi/suppression' @{ motDePasse = 'MotDePasse-2026' } $tz
"Compte supprimé"

Titre "9. Le jeton de Zoé ne marche plus (attendu : ERREUR HTTP 401) et elle ne peut plus se connecter (401)"
Appel Get '/moi' $null $tz
Appel Post '/login' @{ email = 'zoe@exemple.fr'; password = 'MotDePasse-2026' }

Titre "10. Bob existe toujours"
(Appel Get '/moi' $null $tb).pseudo
'Terminé'

# Scénario de test de l'API : groupes, rôles, partage de notes et droits d'accès.
# Lancement (depuis le dossier du projet) :
#   powershell -ExecutionPolicy Bypass -File scripts\test-groupes.ps1

$base = 'http://localhost:8000/api'

function Appel($methode, $chemin, $corps = $null, $jeton = $null) {
    $p = @{ Method = $methode; Uri = "$base$chemin"; ContentType = 'application/json'; Headers = @{} }
    if ($jeton) { $p.Headers.Authorization = "Bearer $jeton" }
    if ($corps) { $p.Body = ($corps | ConvertTo-Json -Depth 5) }
    try { Invoke-RestMethod @p }
    catch { "ERREUR HTTP " + $_.Exception.Response.StatusCode.value__ }
}

function Titre($texte) { Write-Host "`n=== $texte ===" -ForegroundColor Cyan }

function Connexion($nom) {
    $null = Appel Post '/inscription' @{ email = "$nom@exemple.fr"; pseudo = $nom; motDePasse = 'MotDePasse-2026'; estMajeur = $true }
    (Appel Post '/login' @{ email = "$nom@exemple.fr"; password = 'MotDePasse-2026' }).token
}

Titre "1. Trois utilisateurs : alice, bob et carol (409 si deja crees : normal)"
$ta = Connexion 'alice'
$tb = Connexion 'bob'
$tc = Connexion 'carol'
$idBob = (Appel Get '/moi' $null $tb).id

Titre "2. Alice cree un groupe : elle en devient proprietaire"
$g = Appel Post '/groupes' @{ nom = 'Veille Docker'; sujet = 'Conteneurs et deploiement' } $ta
$g | ConvertTo-Json
$gid = $g.id

Titre "3. Alice ajoute Bob comme lecteur ; un pseudo inconnu est refuse (attendu : ERREUR HTTP 404)"
Appel Post "/groupes/$gid/membres" @{ pseudo = 'bob'; role = 'lecteur' } $ta | ConvertTo-Json
Appel Post "/groupes/$gid/membres" @{ pseudo = 'inconnu'; role = 'membre' } $ta

Titre "4. Bob voit le groupe dans sa liste, avec son role"
Appel Get '/groupes' $null $tb | ConvertTo-Json

Titre "5. Alice partage une note dans le groupe"
$n1 = Appel Post '/notes' @{
    titre = 'Docker Compose'; contenu = 'Lance plusieurs services avec une seule commande.'
    sources = @('https://docs.docker.com/compose/'); tags = @('docker'); groupeId = $gid
} $ta
"Note $($n1.id) partagee dans le groupe $($n1.groupeId)"

Titre "6. Bob (membre du groupe) lit la note ; les tags d'Alice lui restent caches"
$vue = Appel Get "/notes/$($n1.id)" $null $tb
"Titre : $($vue.titre) | signee par : $($vue.signature) | tags visibles : $($vue.tags.Count)"
"Notes du groupe vues par Bob : $((Appel Get "/groupes/$gid/notes" $null $tb).Count)"

Titre "7. Carol, qui n'est pas membre, est bloquee (attendu : 403 trois fois)"
Appel Get "/groupes/$gid" $null $tc
Appel Get "/groupes/$gid/notes" $null $tc
Appel Get "/notes/$($n1.id)" $null $tc

Titre "8. Bob est lecteur : il ne peut pas partager de note (attendu : ERREUR HTTP 403)"
Appel Post '/notes' @{ titre = 'Note de Bob'; contenu = 'x'; sources = @('https://exemple.fr'); groupeId = $gid } $tb

Titre "9. Alice passe Bob membre ; il peut maintenant partager"
Appel Patch "/groupes/$gid/membres/$idBob" @{ role = 'membre' } $ta | ConvertTo-Json
$n2 = Appel Post '/notes' @{ titre = 'Note de Bob'; contenu = 'x'; sources = @('https://exemple.fr'); groupeId = $gid } $tb
"Note $($n2.id) de Bob partagee dans le groupe $($n2.groupeId)"

Titre "10. Bob ne peut ni modifier ni supprimer la note d'Alice (attendu : 403 deux fois)"
Appel Put "/notes/$($n1.id)" @{ titre = 'Pirate'; contenu = 'x'; sources = @('https://exemple.fr'); groupeId = $gid } $tb
Appel Delete "/notes/$($n1.id)" $null $tb

Titre "11. Alice, proprietaire, peut supprimer la note de Bob (pas d'affichage = reussi)"
Appel Delete "/notes/$($n2.id)" $null $ta

Titre "12. Bob quitte le groupe ; le proprietaire, lui, ne peut pas partir (attendu : ERREUR HTTP 422)"
Appel Delete "/groupes/$gid/membres/$idBob" $null $tb
$idAlice = (Appel Get '/moi' $null $ta).id
Appel Delete "/groupes/$gid/membres/$idAlice" $null $ta

Titre "13. Alice supprime le groupe : sa note redevient personnelle"
Appel Delete "/groupes/$gid" $null $ta
$apres = Appel Get "/notes/$($n1.id)" $null $ta
"Groupe de la note apres suppression : [$($apres.groupeId)] (vide = personnelle)"
Appel Delete "/notes/$($n1.id)" $null $ta

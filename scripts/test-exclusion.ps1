# Scénario de test de l'API : exclusion d'un membre (motif obligatoire, preuves, journal).
# Lancement (depuis le dossier du projet) :
#   powershell -ExecutionPolicy Bypass -File scripts\test-exclusion.ps1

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

Titre "1. Trois utilisateurs : alice, bob et carol (409 si déjà créés : normal)"
$ta = Connexion 'alice'
$tb = Connexion 'bob'
$tc = Connexion 'carol'
$idBob = (Appel Get '/moi' $null $tb).id
$idAlice = (Appel Get '/moi' $null $ta).id

Titre "2. Alice crée un groupe et y ajoute Bob et Carol comme membres"
$g = Appel Post '/groupes' @{ nom = 'Groupe test exclusion'; sujet = 'Test' } $ta
$gid = $g.id
$null = Appel Post "/groupes/$gid/membres" @{ pseudo = 'bob'; role = 'membre' } $ta
$null = Appel Post "/groupes/$gid/membres" @{ pseudo = 'carol'; role = 'membre' } $ta
"Groupe $gid créé"

Titre "3. Bob partage deux notes : une signée, une anonyme"
$signee = Appel Post '/notes' @{ titre = 'Note signée de Bob'; contenu = 'Contenu hors sujet.'; sources = @('https://exemple.fr/a'); tags = @('test'); modeSignature = 'pseudo'; groupeId = $gid } $tb
$anonyme = Appel Post '/notes' @{ titre = 'Note anonyme de Bob'; contenu = 'Contenu anonyme.'; sources = @('https://exemple.fr/b'); tags = @(); modeSignature = 'anonyme'; groupeId = $gid } $tb
"Notes créées : $($signee.id) (signée) et $($anonyme.id) (anonyme)"

Titre "4. Alice liste les notes signées de Bob (attendu : une seule, l'anonyme n'apparaît pas)"
$liste = Appel Get "/groupes/$gid/membres/$idBob/notes" $null $ta
@($liste).Count
$liste | ForEach-Object { $_.titre }

Titre "5. Carol (simple membre) tente d'exclure Bob (attendu : ERREUR HTTP 403)"
Appel Post "/groupes/$gid/membres/$idBob/exclusion" @{ motif = 'Je ne suis pas propriétaire'; notesIds = @() } $tc

Titre "6. Alice exclut Bob sans motif (attendu : ERREUR HTTP 422)"
Appel Post "/groupes/$gid/membres/$idBob/exclusion" @{ motif = ''; notesIds = @() } $ta

Titre "7. Motif trop court (attendu : ERREUR HTTP 422)"
Appel Post "/groupes/$gid/membres/$idBob/exclusion" @{ motif = 'court'; notesIds = @() } $ta

Titre "8. Preuve = note anonyme (attendu : ERREUR HTTP 422)"
Appel Post "/groupes/$gid/membres/$idBob/exclusion" @{ motif = 'Notes répétitives hors sujet.'; notesIds = @($anonyme.id) } $ta

Titre "9. Retrait direct par le propriétaire, sans motif (attendu : ERREUR HTTP 403)"
Appel Delete "/groupes/$gid/membres/$idBob" $null $ta

Titre "10. Le propriétaire ne peut pas s'exclure lui-même (attendu : ERREUR HTTP 422)"
Appel Post "/groupes/$gid/membres/$idAlice/exclusion" @{ motif = 'Test sur le propriétaire.'; notesIds = @() } $ta

Titre "11. Alice exclut Bob avec un motif et une preuve"
$null = Appel Post "/groupes/$gid/membres/$idBob/exclusion" @{ motif = 'Notes répétitives hors sujet, contraires aux règles du groupe.'; notesIds = @($signee.id) } $ta
"Exclusion envoyée"

Titre "12. Bob n'est plus membre (attendu : ERREUR HTTP 403) et retrouve ses notes en personnel"
Appel Get "/groupes/$gid" $null $tb
Appel Get '/notes' $null $tb | ForEach-Object { "{0} -> groupeId = {1}" -f $_.titre, $(if ($null -eq $_.groupeId) { 'aucun (personnelle)' } else { $_.groupeId }) }

Titre "13. Journal d'Alice : exclusion_membre, avec le motif et la copie de la preuve"
$ja = Appel Get '/journal' $null $ta
$e = $ja | Where-Object { $_.action -eq 'exclusion_membre' } | Select-Object -First 1
$e.details.motif
"Preuves conservées : $(@($e.details.preuves).Count) -> $($e.details.preuves[0].titre)"

Titre "14. Journal de Bob : exclusion_subie, avec le motif"
$jb = Appel Get '/journal' $null $tb
$x = $jb | Where-Object { $_.action -eq 'exclusion_subie' } | Select-Object -First 1
$x.details.motif

Titre "15. Carol quitte le groupe d'elle-même, puis Alice supprime le groupe"
Appel Delete "/groupes/$gid/membres/$((Appel Get '/moi' $null $tc).id)" $null $tc
Appel Delete "/groupes/$gid" $null $ta

Titre "16. Nettoyage : Bob supprime ses notes"
Appel Delete "/notes/$($signee.id)" $null $tb
Appel Delete "/notes/$($anonyme.id)" $null $tb
'Terminé'

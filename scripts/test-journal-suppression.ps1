# Scénario de test : effacement du journal MongoDB à la suppression d'un compte.
# Lancement (depuis le dossier du projet) :
#   powershell -ExecutionPolicy Bypass -File scripts\test-journal-suppression.ps1
# Le script s'arrête deux fois pour que tu fasses une capture MongoDB (avant, puis après).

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

# Modèle de commande MongoDB à copier dans PowerShell ({REQUETE} est remplacé plus bas).
$mongo = "docker compose exec mongo sh -c 'mongosh compendium -u `$MONGO_INITDB_ROOT_USERNAME -p `$MONGO_INITDB_ROOT_PASSWORD --authenticationDatabase admin --quiet --eval ''{REQUETE}'''"

Titre "1. Alice (propriétaire) et Yan (futur supprimé) : 409 si déjà créés, c'est normal"
$ta = Connexion 'alice'
$ty = Connexion 'yan'
$idYan = (Appel Get '/moi' $null $ty).id
"Yan a l'identifiant $idYan"

Titre "2. Alice crée un groupe, y ajoute Yan, qui partage une note"
$g = Appel Post '/groupes' @{ nom = 'Groupe effacement'; sujet = 'Test' } $ta
$null = Appel Post "/groupes/$($g.id)/membres" @{ pseudo = 'yan'; role = 'membre' } $ta
$n = Appel Post '/notes' @{ titre = 'Note de Yan'; contenu = 'Contenu hors sujet.'; sources = @('https://exemple.fr/yan'); tags = @(); modeSignature = 'pseudo'; groupeId = $g.id } $ty

Titre "3. Alice exclut Yan en gardant sa note comme preuve"
$null = Appel Post "/groupes/$($g.id)/membres/$idYan/exclusion" @{ motif = 'Notes hors sujet, contraires aux règles du groupe.'; notesIds = @($n.id) } $ta
"Yan est exclu : le journal contient son entrée et celle d'Alice, avec la preuve."

$cmdYan = $mongo.Replace('{REQUETE}', "db.journal.find({utilisateur_id:$idYan}).pretty()")
$cmdAlice = $mongo.Replace('{REQUETE}', "db.journal.find({action:/exclusion_membre/}).sort({_id:-1}).limit(1).pretty()")

Titre "AVANT : capture MongoDB"
Write-Host "Entrées de Yan :" -ForegroundColor Yellow
Write-Host $cmdYan
Write-Host "Dernière exclusion d'Alice (avec la preuve) :" -ForegroundColor Yellow
Write-Host $cmdAlice
$null = Read-Host "Ouvre un second terminal, lance ces deux commandes, fais la capture AVANT, puis reviens ici et appuie sur Entrée"

Titre "4. Yan supprime son compte"
Appel Post '/moi/suppression' @{ motDePasse = 'MotDePasse-2026' } $ty
"Compte de Yan supprimé."

Titre "APRÈS : relance les deux mêmes commandes"
"Attendu : plus aucune entrée pour Yan ; chez Alice, la cible et la preuve ont disparu."
Write-Host $cmdYan
Write-Host $cmdAlice
$null = Read-Host "Fais la capture APRÈS, puis appuie sur Entrée pour terminer"
'Terminé'
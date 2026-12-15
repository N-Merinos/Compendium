# Scénario de test du journal d'activité (MongoDB).
# Lancement (depuis le dossier du projet) :
#   powershell -ExecutionPolicy Bypass -File scripts\test-journal.ps1

$base = 'http://localhost:8000/api'

function Appel($methode, $chemin, $corps = $null, $jeton = $null) {
    $p = @{ Method = $methode; Uri = "$base$chemin"; ContentType = 'application/json'; Headers = @{} }
    if ($jeton) { $p.Headers.Authorization = "Bearer $jeton" }
    if ($corps) { $p.Body = ($corps | ConvertTo-Json -Depth 5) }
    try { $r = Invoke-RestMethod @p; $r }
    catch { "ERREUR HTTP " + $_.Exception.Response.StatusCode.value__ }
}

function Titre($texte) { Write-Host "`n=== $texte ===" -ForegroundColor Cyan }

function Connexion($nom) {
    $null = Appel Post '/inscription' @{ email = "$nom@exemple.fr"; pseudo = $nom; motDePasse = 'MotDePasse-2026'; estMajeur = $true }
    (Appel Post '/login' @{ email = "$nom@exemple.fr"; password = 'MotDePasse-2026' }).token
}

Titre "1. Alice et Bob se connectent (chaque connexion est journalisee)"
$ta = Connexion 'alice'
$tb = Connexion 'bob'

Titre "2. Alice cree un groupe, y partage une note, la modifie puis la supprime"
$g = Appel Post '/groupes' @{ nom = 'Journal de test' } $ta
$n = Appel Post '/notes' @{ titre = 'Note journalisee'; contenu = 'x'; sources = @('https://exemple.fr'); groupeId = $g.id } $ta
$null = Appel Put "/notes/$($n.id)" @{ titre = 'Note journalisee (v2)'; contenu = 'x'; sources = @('https://exemple.fr'); groupeId = $g.id } $ta
$null = Appel Delete "/notes/$($n.id)" $null $ta
$null = Appel Delete "/groupes/$($g.id)" $null $ta

Titre "3. Alice consulte son journal (les plus recentes en premier)"
Appel Get '/journal' $null $ta | Select-Object -First 8 | ForEach-Object { "{0}  {1}  cible={2}" -f $_.date, $_.action, ($_.cible | ConvertTo-Json -Compress) }

Titre "4. Le journal de Bob ne contient que ses propres actions (ici : ses connexions)"
Appel Get '/journal' $null $tb | ForEach-Object { "{0}  {1}" -f $_.date, $_.action }

Titre "5. Sans jeton (attendu : ERREUR HTTP 401)"
Appel Get '/journal'

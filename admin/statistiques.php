<?php
/**
 * ADMIN/STATISTIQUES.PHP - Statistiques de visite du site
 * Saveur Kaolack
 *
 * Données enregistrées par includes/statistiques.php (sans cookie, sans donnée personnelle).
 * Une seule couleur (l'orange du site, validée lisible sur fond blanc) : chaque graphique
 * n'a qu'une série, son titre la nomme. Visiteurs et commandes ont des échelles très
 * différentes : deux graphiques séparés plutôt qu'un graphique à deux échelles.
 */

session_start();

if (empty($_SESSION['id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../connexion.php');
    exit();
}

require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/fonctions.php';
require_once '../includes/statistiques.php';

// ─── Période choisie ─────────────────────────────────────────────────────────
$periodes = [7 => '7 jours', 30 => '30 jours', 90 => '90 jours'];
$jours = (int) ($_GET['jours'] ?? 30);
if (!isset($periodes[$jours])) {
    $jours = 30;
}
$debut = date('Y-m-d 00:00:00', strtotime('-' . ($jours - 1) . ' days'));

$erreur = '';
$parJour = [];          // 'Y-m-d' => ['visiteurs' => n, 'pages' => n, 'commandes' => n]
$restaurants = $plats = $recherches = $sources = $appareils = $pages = [];

// Tous les jours de la période, même sans visite (pour un graphique sans trou)
for ($i = $jours - 1; $i >= 0; $i--) {
    $parJour[date('Y-m-d', strtotime("-$i days"))] = ['visiteurs' => 0, 'pages' => 0, 'commandes' => 0];
}

try {
    $pdo = getDB();
    assurerSchemaStatistiques($pdo);

    $stmt = $pdo->prepare("
        SELECT DATE(created_at) AS jour, COUNT(DISTINCT visiteur) AS visiteurs, COUNT(*) AS pages
        FROM visites WHERE type = 'vue' AND created_at >= ?
        GROUP BY DATE(created_at)
    ");
    $stmt->execute([$debut]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $l) {
        if (isset($parJour[$l['jour']])) {
            $parJour[$l['jour']]['visiteurs'] = (int) $l['visiteurs'];
            $parJour[$l['jour']]['pages']     = (int) $l['pages'];
        }
    }

    $stmt = $pdo->prepare("SELECT DATE(created_at) AS jour, COUNT(*) AS n FROM commandes WHERE created_at >= ? GROUP BY DATE(created_at)");
    $stmt->execute([$debut]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $l) {
        if (isset($parJour[$l['jour']])) {
            $parJour[$l['jour']]['commandes'] = (int) $l['n'];
        }
    }

    // Un « visiteur » = une personne un jour donné (le code anonyme change chaque jour)
    $visiteursDistincts = "COUNT(DISTINCT DATE(v.created_at), v.visiteur)";

    $stmt = $pdo->prepare("
        SELECT r.nom, $visiteursDistincts AS n
        FROM visites v JOIN restaurants r ON r.id = v.restaurant_id
        WHERE v.type = 'vue' AND v.page = 'restaurant' AND v.created_at >= ?
        GROUP BY r.id, r.nom ORDER BY n DESC LIMIT 10
    ");
    $stmt->execute([$debut]);
    $restaurants = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare("
        SELECT p.nom, r.nom AS detail, COUNT(*) AS n
        FROM visites v JOIN plats p ON p.id = v.plat_id LEFT JOIN restaurants r ON r.id = p.restaurant_id
        WHERE v.type = 'panier' AND v.created_at >= ?
        GROUP BY p.id, p.nom, r.nom ORDER BY n DESC LIMIT 10
    ");
    $stmt->execute([$debut]);
    $plats = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare("
        SELECT recherche AS nom, COUNT(*) AS n FROM visites v
        WHERE v.recherche IS NOT NULL AND v.created_at >= ?
        GROUP BY recherche ORDER BY n DESC LIMIT 10
    ");
    $stmt->execute([$debut]);
    $recherches = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $nomsSources = [
        'direct' => 'Lien direct ou favori', 'whatsapp' => 'WhatsApp', 'facebook' => 'Facebook',
        'instagram' => 'Instagram', 'tiktok' => 'TikTok', 'google' => 'Google', 'autre' => 'Autres sites',
    ];
    $stmt = $pdo->prepare("
        SELECT v.source, $visiteursDistincts AS n FROM visites v
        WHERE v.type = 'vue' AND v.source <> 'interne' AND v.created_at >= ?
        GROUP BY v.source ORDER BY n DESC
    ");
    $stmt->execute([$debut]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $l) {
        $sources[] = ['nom' => $nomsSources[$l['source']] ?? $l['source'], 'n' => $l['n']];
    }

    $nomsAppareils = ['mobile' => 'Téléphone', 'ordinateur' => 'Ordinateur', 'tablette' => 'Tablette'];
    $stmt = $pdo->prepare("
        SELECT v.appareil, $visiteursDistincts AS n FROM visites v
        WHERE v.type = 'vue' AND v.created_at >= ?
        GROUP BY v.appareil ORDER BY n DESC
    ");
    $stmt->execute([$debut]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $l) {
        $appareils[] = ['nom' => $nomsAppareils[$l['appareil']] ?? $l['appareil'], 'n' => $l['n']];
    }

    $nomsPages = [
        'index' => 'Accueil', 'restaurants' => 'Liste des restaurants', 'restaurant' => 'Pages des restaurants',
        'plats' => 'Plats', 'panier' => 'Panier', 'checkout' => 'Formulaire de commande',
        'confirmation' => 'Commande confirmée', 'suivi' => 'Suivi de commande', 'partenaire' => 'Devenir partenaire',
        'connexion' => 'Connexion / inscription', 'profil_client' => 'Profil client', 'changer_mdp' => 'Mon compte',
        'mot_de_passe_oublie' => 'Mot de passe oublié', 'reinitialiser_mdp' => 'Nouveau mot de passe',
        'mentions_legales' => 'Mentions légales', 'conditions_utilisation' => "Conditions d'utilisation",
        'confidentialite' => 'Confidentialité', '404' => 'Page introuvable (lien cassé)',
    ];
    $stmt = $pdo->prepare("
        SELECT v.page, COUNT(*) AS n FROM visites v
        WHERE v.type = 'vue' AND v.created_at >= ?
        GROUP BY v.page ORDER BY n DESC LIMIT 10
    ");
    $stmt->execute([$debut]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $l) {
        $pages[] = ['nom' => $nomsPages[$l['page']] ?? $l['page'], 'n' => $l['n']];
    }
} catch (PDOException $e) {
    $erreur = messageErreurBDD($e, 'admin/statistiques.php');
}

$totalVisiteurs = array_sum(array_column($parJour, 'visiteurs'));
$totalPages     = array_sum(array_column($parJour, 'pages'));
$totalCommandes = array_sum(array_column($parJour, 'commandes'));
$tauxCommande   = $totalVisiteurs > 0 ? $totalCommandes / $totalVisiteurs * 100 : null;

// ─── Affichage ───────────────────────────────────────────────────────────────

function nombre(int|float $n, int $decimales = 0): string {
    return number_format($n, $decimales, ',', ' ');
}

/** « 1 déc. » à partir de « 2026-12-01 » */
function jourCourt(string $date): string {
    $mois = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    $t = strtotime($date);
    return date('j', $t) . ' ' . $mois[(int) date('n', $t) - 1];
}

/** Graduation « ronde » (1, 2, 5 × 10ⁿ) donnant au plus 4 intervalles jusqu'au maximum. */
function pasGraduation(int $max): int {
    $puissance = 1;
    while (true) {
        foreach ([1, 2, 5] as $m) {
            if ($max / ($m * $puissance) <= 4) {
                return $m * $puissance;
            }
        }
        $puissance *= 10;
    }
}

/**
 * Graphique en colonnes « une valeur par jour » (une seule série, nommée par le titre).
 * Chaque colonne réagit au survol et au clavier ; le tableau jour par jour sous les
 * graphiques donne toutes les valeurs sans survol.
 */
function graphiqueParJour(array $parJour, string $cle, string $titre, string $unite): void {
    $valeurs = array_column($parJour, $cle);
    $max = max($valeurs ?: [0]);
    echo '<figure class="sk-graph"><figcaption class="sk-graph-titre">' . e($titre) . '</figcaption>';
    if ($max === 0) {
        echo '<p class="sk-vide">Rien sur cette période pour le moment.</p></figure>';
        return;
    }
    $pas = pasGraduation($max);
    $haut = (int) (ceil($max / $pas) * $pas);
    $n = count($parJour);
    $ecartEtiquettes = max(1, (int) ceil($n / 4));

    echo '<div class="sk-graph-zone">';
    for ($g = 0; $g <= $haut; $g += $pas) {
        echo '<div class="sk-grille" style="bottom:' . round($g / $haut * 100, 2) . '%"><span>' . nombre($g) . '</span></div>';
    }
    echo '<div class="sk-colonnes">';
    $i = 0;
    foreach ($parJour as $date => $l) {
        $v = $l[$cle];
        $libelle = jourCourt($date) . ' : ' . nombre($v) . ' ' . $unite;
        echo '<button type="button" class="sk-col" data-valeur="' . e(nombre($v)) . '" data-libelle="' . e($unite . ' · ' . jourCourt($date)) . '" aria-label="' . e($libelle) . '">'
           . '<span class="sk-barre" style="height:' . round($v / $haut * 100, 2) . '%"></span></button>';
        $i++;
    }
    echo '</div><div class="sk-bulle" hidden><strong></strong><span></span></div></div>';

    echo '<div class="sk-axe-x" aria-hidden="true">';
    $i = 0;
    foreach (array_keys($parJour) as $date) {
        // une date régulière trop proche de la dernière est sautée : sinon elles se chevauchent sur téléphone
        $afficher = ($i % $ecartEtiquettes === 0 && $n - 1 - $i >= $ecartEtiquettes) || $i === $n - 1;
        echo '<span>' . ($afficher ? e(jourCourt($date)) : '') . '</span>';
        $i++;
    }
    echo '</div></figure>';
}

/**
 * Classement en barres horizontales (le plus grand en premier, une seule couleur) :
 * le nom, la barre et la valeur sont écrits sur chaque ligne, rien n'est caché.
 */
function listeClassee(array $lignes, string $unite): void {
    if (empty($lignes)) {
        echo '<p class="sk-vide">Pas encore de données sur cette période.</p>';
        return;
    }
    $max = max(array_map(fn($l) => (int) $l['n'], $lignes)) ?: 1;
    echo '<ul class="sk-liste">';
    foreach ($lignes as $l) {
        $n = (int) $l['n'];
        echo '<li class="sk-ligne" title="' . e($l['nom'] . ' : ' . nombre($n) . ' ' . $unite) . '">'
           . '<span class="sk-nom">' . e($l['nom'])
           . (!empty($l['detail']) ? ' <span class="sk-detail">· ' . e($l['detail']) . '</span>' : '') . '</span>'
           . '<span class="sk-piste"><span class="sk-barre-h" style="width:' . max(1, round($n / $max * 100, 1)) . '%"></span></span>'
           . '<span class="sk-valeur">' . nombre($n) . '</span></li>';
    }
    echo '</ul>';
}

$pageTitle = 'Statistiques';
require_once '../includes/header.php';

$nb_restos_attente = 0;
try {
    $nb_restos_attente = (int) getDB()->query("SELECT COUNT(*) FROM restaurants WHERE statut = 'en_attente'")->fetchColumn();
} catch (PDOException $e) {}
?>

<style>
/* Graphiques de la page Statistiques — couleurs par rôle (site en thème clair uniquement) */
.sk-stats {
    --surface: #ffffff;
    --serie: #ca4821;            /* orange du site, validé : contraste >= 3:1 sur blanc */
    --texte: hsl(20 30% 14%);
    --texte-2: hsl(25 15% 42%);
    --grille: #ece6df;
    --axe: #cfc6bc;
}
.sk-graph { margin: 0; }
.sk-graph-titre { font-weight: 600; color: var(--texte); margin-bottom: .75rem; }
.sk-graph-zone { position: relative; height: 180px; margin-left: 2.25rem; border-bottom: 1px solid var(--axe); }
.sk-grille { position: absolute; left: 0; right: 0; border-top: 1px solid var(--grille); }
.sk-grille span { position: absolute; left: -2.25rem; width: 2rem; text-align: right; transform: translateY(-50%); font-size: .7rem; color: var(--texte-2); font-variant-numeric: tabular-nums; }
.sk-colonnes { position: absolute; inset: 0; display: flex; align-items: stretch; gap: 2px; }
.sk-col { flex: 1; min-width: 0; display: flex; align-items: flex-end; justify-content: center; height: 100%; padding: 0; border: 0; background: transparent; cursor: default; }
.sk-barre { display: block; width: min(24px, 70%); background: var(--serie); border-radius: 4px 4px 0 0; transition: filter .15s; }
.sk-col:hover .sk-barre, .sk-col:focus-visible .sk-barre { filter: brightness(1.15); }
.sk-col:focus-visible { outline: 2px solid var(--texte); outline-offset: 1px; border-radius: 4px; }
.sk-bulle { position: absolute; z-index: 5; pointer-events: none; transform: translate(-50%, -100%); margin-top: -8px; white-space: nowrap; background: var(--texte); color: #fff; border-radius: 8px; padding: .35rem .6rem; font-size: .75rem; line-height: 1.3; text-align: center; }
.sk-bulle strong { display: block; font-size: .95rem; }
.sk-bulle span { opacity: .8; }
.sk-axe-x { display: flex; gap: 2px; margin-left: 2.25rem; margin-top: .35rem; }
.sk-axe-x span { flex: 1; min-width: 0; font-size: .7rem; color: var(--texte-2); text-align: center; white-space: nowrap; overflow: visible; }
.sk-liste { display: grid; gap: .6rem; }
.sk-ligne { display: grid; grid-template-columns: minmax(0, 11rem) 1fr auto; align-items: center; gap: .75rem; font-size: .875rem; }
.sk-nom { color: var(--texte); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.sk-detail { color: var(--texte-2); font-size: .75rem; }
.sk-piste { display: block; height: 10px; }
.sk-barre-h { display: block; height: 100%; background: var(--serie); border-radius: 0 4px 4px 0; }
.sk-valeur { color: var(--texte); font-weight: 600; font-variant-numeric: tabular-nums; min-width: 2.5rem; text-align: right; }
.sk-vide { color: var(--texte-2); font-size: .875rem; }
@media (max-width: 640px) {
    /* Sur téléphone, les colonnes du graphique se resserrent pour tenir dans l'écran */
    .sk-colonnes, .sk-axe-x { gap: 1px; }
    .sk-ligne { grid-template-columns: 1fr auto; }
    .sk-piste { grid-column: 1 / -1; grid-row: 2; }
}
</style>

<div class="min-h-screen bg-[hsl(38_44%_96%)]">

    <aside id="admin-sidebar" class="fixed left-0 top-0 h-full w-64 bg-[hsl(20_30%_14%)] text-white z-50 overflow-y-auto -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-in-out">
        <div class="p-6 border-b border-white/10">
            <div class="font-display text-xl font-bold text-[hsl(14_72%_46%)]">Saveur Kaolack</div>
            <div class="text-xs text-white/60 mt-1">Panel Administration</div>
        </div>

        <nav class="p-4 space-y-1">
            <a href="index.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-white/80 hover:bg-white/10 transition-colors">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6z"/></svg>
                Dashboard
            </a>
            <a href="restaurants.php" class="flex items-center justify-between px-4 py-3 rounded-xl text-white/80 hover:bg-white/10 transition-colors">
                <div class="flex items-center gap-3">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5"/></svg>
                    Restaurants
                </div>
                <?php if ($nb_restos_attente > 0): ?>
                <span class="bg-orange-500 text-white text-xs px-2 py-0.5 rounded-full"><?php echo $nb_restos_attente; ?></span>
                <?php endif; ?>
            </a>
            <a href="commandes.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-white/80 hover:bg-white/10 transition-colors">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                Commandes
            </a>
            <a href="utilisateurs.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-white/80 hover:bg-white/10 transition-colors">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197"/></svg>
                Clients
            </a>
            <a href="plats.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-white/80 hover:bg-white/10 transition-colors">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13"/></svg>
                Plats
            </a>
            <a href="avis.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-white/80 hover:bg-white/10 transition-colors">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>
                Avis
            </a>
            <a href="statistiques.php" class="flex items-center gap-3 px-4 py-3 rounded-xl bg-[hsl(14_72%_46%)] text-white transition-colors">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                Statistiques
            </a>

            <div class="pt-4 mt-4 border-t border-white/10">
                <a href="../changer_mdp.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-white/80 hover:bg-white/10 transition-colors">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0zm6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Mon compte
                </a>
                <a href="../index.php" target="_blank" rel="noopener" class="flex items-center gap-3 px-4 py-3 rounded-xl text-white/80 hover:bg-white/10 transition-colors">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    Voir le site
                </a>
                <a href="../deconnexion.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-red-400 hover:bg-red-500/20 transition-colors">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    Déconnexion
                </a>
            </div>
        </nav>
    </aside>
    <div id="admin-sidebar-overlay" onclick="toggleAdminSidebar()" class="fixed inset-0 bg-black/50 z-40 hidden lg:hidden"></div>
    <script>
    function toggleAdminSidebar() {
        document.getElementById('admin-sidebar').classList.toggle('-translate-x-full');
        document.getElementById('admin-sidebar-overlay').classList.toggle('hidden');
    }
    </script>

    <main class="lg:ml-64">
        <header class="bg-white border-b border-[hsl(30_25%_86%)] px-8 py-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <button onclick="toggleAdminSidebar()" class="lg:hidden p-2 -ml-2 text-[hsl(20_30%_14%)]" aria-label="Ouvrir le menu">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <div>
                        <h1 class="font-display text-2xl font-bold text-[hsl(20_30%_14%)]">Statistiques de visite</h1>
                        <p class="text-sm text-[hsl(25_15%_42%)]"><?php echo date('d/m/Y'); ?></p>
                    </div>
                </div>
            </div>
        </header>

        <div class="sk-stats p-4 sm:p-8 space-y-6">
            <?php if ($erreur): ?>
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-red-700"><?php echo e($erreur); ?></div>
            <?php endif; ?>

            <!-- Période : s'applique à tout ce qui est en dessous -->
            <nav class="flex flex-wrap items-center gap-2" aria-label="Période">
                <span class="text-sm text-[hsl(25_15%_42%)] mr-1">Période :</span>
                <?php foreach ($periodes as $valeur => $nom): ?>
                <a href="?jours=<?php echo $valeur; ?>" <?php echo $valeur === $jours ? 'aria-current="page"' : ''; ?>
                   class="rounded-full px-4 py-1.5 text-sm font-medium transition-colors <?php echo $valeur === $jours ? 'bg-[hsl(20_30%_14%)] text-white' : 'bg-white text-[hsl(25_15%_42%)] border border-[hsl(30_25%_86%)] hover:bg-[hsl(36_30%_92%)]'; ?>">
                    <?php echo $valeur === $jours ? '✓ ' : ''; ?><?php echo e($nom); ?>
                </a>
                <?php endforeach; ?>
            </nav>

            <!-- Chiffres clés -->
            <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                <?php
                $tuiles = [
                    ['Visiteurs', nombre($totalVisiteurs), 'personnes différentes, jour par jour'],
                    ['Pages vues', nombre($totalPages), 'toutes pages confondues'],
                    ['Commandes', nombre($totalCommandes), 'passées sur la période'],
                    ['Taux de commande', $tauxCommande === null ? '—' : nombre($tauxCommande, 1) . ' %', 'commandes pour 100 visiteurs'],
                ];
                foreach ($tuiles as [$libelle, $valeur, $aide]): ?>
                <div class="rounded-2xl bg-white border border-[hsl(30_25%_86%)] p-5 shadow-soft">
                    <div class="text-sm text-[hsl(25_15%_42%)]"><?php echo e($libelle); ?></div>
                    <div class="mt-1 text-3xl font-semibold text-[hsl(20_30%_14%)]"><?php echo e($valeur); ?></div>
                    <div class="mt-1 text-xs text-[hsl(25_15%_42%)]"><?php echo e($aide); ?></div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Par jour : deux graphiques séparés (échelles très différentes) -->
            <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
                <div class="rounded-2xl bg-white border border-[hsl(30_25%_86%)] p-5 shadow-soft">
                    <?php graphiqueParJour($parJour, 'visiteurs', 'Visiteurs par jour', 'visiteurs'); ?>
                </div>
                <div class="rounded-2xl bg-white border border-[hsl(30_25%_86%)] p-5 shadow-soft">
                    <?php graphiqueParJour($parJour, 'commandes', 'Commandes par jour', 'commandes'); ?>
                </div>
            </div>

            <details class="rounded-2xl bg-white border border-[hsl(30_25%_86%)] p-5 shadow-soft">
                <summary class="cursor-pointer text-sm font-medium text-[hsl(20_30%_14%)]">Voir les chiffres jour par jour</summary>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-[hsl(25_15%_42%)] border-b border-[hsl(30_25%_86%)]">
                                <th class="py-2 pr-4 font-medium">Jour</th>
                                <th class="py-2 pr-4 font-medium text-right">Visiteurs</th>
                                <th class="py-2 pr-4 font-medium text-right">Pages vues</th>
                                <th class="py-2 font-medium text-right">Commandes</th>
                            </tr>
                        </thead>
                        <tbody class="tabular-nums">
                            <?php foreach (array_reverse($parJour, true) as $date => $l): ?>
                            <tr class="border-b border-[hsl(30_25%_86%)]/60">
                                <td class="py-1.5 pr-4"><?php echo e(jourCourt($date) . ' ' . date('Y', strtotime($date))); ?></td>
                                <td class="py-1.5 pr-4 text-right"><?php echo nombre($l['visiteurs']); ?></td>
                                <td class="py-1.5 pr-4 text-right"><?php echo nombre($l['pages']); ?></td>
                                <td class="py-1.5 text-right"><?php echo nombre($l['commandes']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </details>

            <!-- Ce qui intéresse les visiteurs -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <section class="rounded-2xl bg-white border border-[hsl(30_25%_86%)] p-5 shadow-soft">
                    <h2 class="font-semibold text-[hsl(20_30%_14%)]">Restaurants les plus consultés</h2>
                    <p class="text-xs text-[hsl(25_15%_42%)] mb-4">Nombre de visiteurs ayant ouvert la page du restaurant</p>
                    <?php listeClassee($restaurants, 'visiteurs'); ?>
                </section>
                <section class="rounded-2xl bg-white border border-[hsl(30_25%_86%)] p-5 shadow-soft">
                    <h2 class="font-semibold text-[hsl(20_30%_14%)]">Plats les plus ajoutés au panier</h2>
                    <p class="text-xs text-[hsl(25_15%_42%)] mb-4">Nombre d'ajouts au panier, commande passée ou non</p>
                    <?php listeClassee($plats, 'ajouts'); ?>
                </section>
                <section class="rounded-2xl bg-white border border-[hsl(30_25%_86%)] p-5 shadow-soft">
                    <h2 class="font-semibold text-[hsl(20_30%_14%)]">Recherches les plus fréquentes</h2>
                    <p class="text-xs text-[hsl(25_15%_42%)] mb-4">Ce que les visiteurs tapent dans la recherche (souvent leur quartier)</p>
                    <?php listeClassee($recherches, 'recherches'); ?>
                </section>
                <section class="rounded-2xl bg-white border border-[hsl(30_25%_86%)] p-5 shadow-soft">
                    <h2 class="font-semibold text-[hsl(20_30%_14%)]">D'où viennent les visiteurs</h2>
                    <p class="text-xs text-[hsl(25_15%_42%)] mb-4">Nombre de visiteurs arrivés par chaque chemin</p>
                    <?php listeClassee($sources, 'visiteurs'); ?>
                </section>
                <section class="rounded-2xl bg-white border border-[hsl(30_25%_86%)] p-5 shadow-soft">
                    <h2 class="font-semibold text-[hsl(20_30%_14%)]">Appareils utilisés</h2>
                    <p class="text-xs text-[hsl(25_15%_42%)] mb-4">Nombre de visiteurs par type d'appareil</p>
                    <?php listeClassee($appareils, 'visiteurs'); ?>
                </section>
                <section class="rounded-2xl bg-white border border-[hsl(30_25%_86%)] p-5 shadow-soft">
                    <h2 class="font-semibold text-[hsl(20_30%_14%)]">Pages les plus vues</h2>
                    <p class="text-xs text-[hsl(25_15%_42%)] mb-4">Nombre de pages vues</p>
                    <?php listeClassee($pages, 'pages vues'); ?>
                </section>
            </div>

            <div class="rounded-2xl border border-[hsl(30_25%_86%)] bg-[hsl(36_78%_92%)]/40 p-5 text-sm text-[hsl(25_15%_42%)] space-y-2">
                <p><strong class="text-[hsl(20_30%_14%)]">💡 Astuce WhatsApp :</strong> WhatsApp n'indique pas toujours d'où vient un visiteur. Quand vous partagez le site, ajoutez <code class="rounded bg-white px-1.5 py-0.5 text-[hsl(20_30%_14%)]">?src=whatsapp</code> à la fin du lien (par exemple <code class="rounded bg-white px-1.5 py-0.5 text-[hsl(20_30%_14%)]"><?php echo e(BASE_URL); ?>?src=whatsapp</code>), ou <code class="rounded bg-white px-1.5 py-0.5 text-[hsl(20_30%_14%)]">?src=facebook</code> sur Facebook.</p>
                <p>Comptés sans cookie et sans information personnelle. Ne comptent pas : l'équipe, les restaurants connectés et les robots. Les visites sont effacées au bout de 13 mois.</p>
            </div>
        </div>
    </main>
</div>

<script>
// Bulle d'information au survol et au clavier sur chaque colonne (valeur en premier, jour ensuite)
document.querySelectorAll('.sk-graph-zone').forEach(function (zone) {
    const bulle = zone.querySelector('.sk-bulle');
    if (!bulle) return;
    function montrer(col) {
        const barre = col.querySelector('.sk-barre');
        bulle.querySelector('strong').textContent = col.dataset.valeur;
        bulle.querySelector('span').textContent = col.dataset.libelle;
        bulle.hidden = false;
        bulle.style.left = (col.offsetLeft + col.offsetWidth / 2) + 'px';
        bulle.style.top = (zone.clientHeight - barre.offsetHeight) + 'px';
    }
    zone.querySelectorAll('.sk-col').forEach(function (col) {
        col.addEventListener('pointerenter', function () { montrer(col); });
        col.addEventListener('focus', function () { montrer(col); });
        col.addEventListener('pointerleave', function () { bulle.hidden = true; });
        col.addEventListener('blur', function () { bulle.hidden = true; });
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>

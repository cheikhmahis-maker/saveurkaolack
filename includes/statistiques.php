<?php
/**
 * INCLUDES/STATISTIQUES.PHP — Statistiques de visite, sans cookie et sans donnée personnelle
 * Saveur Kaolack
 *
 * Chaque page vue par un visiteur (et chaque plat ajouté au panier) est notée dans la
 * table « visites » : la page, le restaurant consulté, la recherche, le site d'origine
 * (WhatsApp, Facebook…) et le type d'appareil. Résultats : admin/statistiques.php.
 *
 * Vie privée :
 * - aucun cookie ;
 * - l'adresse IP n'est jamais enregistrée : elle sert seulement, le jour même, à calculer
 *   un code anonyme (avec un « sel » secret tiré au hasard chaque jour puis effacé), qui
 *   permet de compter les visiteurs sans pouvoir relier deux journées ni retrouver qui que ce soit ;
 * - les visites sont effacées au bout de 13 mois.
 * Ne comptent pas : les robots, l'équipe (admin) et les restaurants connectés.
 */

if (!defined('BASE_URL')) {
    die('Erreur : config.php doit être inclus avant statistiques.php');
}

/** Crée les tables des statistiques si elles n'existent pas encore (déploiement). */
function assurerSchemaStatistiques(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS visites (
        id INT AUTO_INCREMENT PRIMARY KEY,
        created_at DATETIME NOT NULL,
        type VARCHAR(10) NOT NULL DEFAULT 'vue',
        page VARCHAR(40) NOT NULL,
        restaurant_id INT NULL,
        plat_id INT NULL,
        recherche VARCHAR(60) NULL,
        source VARCHAR(20) NOT NULL,
        appareil VARCHAR(10) NOT NULL,
        visiteur CHAR(16) NOT NULL,
        KEY idx_visites_created (created_at),
        KEY idx_visites_type_created (type, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("CREATE TABLE IF NOT EXISTS visites_sel (
        jour DATE PRIMARY KEY,
        sel CHAR(64) NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

/**
 * Sel secret du jour, tiré au hasard. Au premier passage d'une nouvelle journée, les sels
 * des jours précédents sont effacés (un code visiteur ne peut plus être relié à une autre
 * journée) et les visites de plus de 13 mois sont supprimées.
 */
function selDuJour(PDO $pdo): string {
    $jour = date('Y-m-d');
    $lire = $pdo->prepare("SELECT sel FROM visites_sel WHERE jour = ?");
    $lire->execute([$jour]);
    $sel = $lire->fetchColumn();
    if ($sel) {
        return $sel;
    }

    $pdo->prepare("INSERT IGNORE INTO visites_sel (jour, sel) VALUES (?, ?)")->execute([$jour, bin2hex(random_bytes(32))]);
    $pdo->prepare("DELETE FROM visites_sel WHERE jour < ?")->execute([$jour]);
    $pdo->prepare("DELETE FROM visites WHERE created_at < ?")->execute([date('Y-m-d H:i:s', strtotime('-13 months'))]);

    // Relire : si deux visites arrivent au même instant, une seule valeur est gardée
    $lire->execute([$jour]);
    return (string) $lire->fetchColumn();
}

/** Vrai pour les robots, aperçus de liens (WhatsApp, Facebook…) et outils automatiques. */
function estRobot(string $navigateur): bool {
    return $navigateur === '' || (bool) preg_match(
        '/bot|crawl|spider|slurp|facebookexternalhit|facebot|whatsapp\/|telegram|twitterbot|linkedin|embedly|preview|curl|wget|python|httpclient|okhttp|java\/|headless|lighthouse|pingdom|uptime|monitor|scan/i',
        $navigateur
    );
}

/** Type d'appareil d'après le navigateur : mobile, tablette ou ordinateur. */
function appareilVisite(string $navigateur): string {
    if (preg_match('/iPad|Tablet/i', $navigateur) || (stripos($navigateur, 'Android') !== false && stripos($navigateur, 'Mobile') === false)) {
        return 'tablette';
    }
    if (preg_match('/Mobile|Android|iPhone|iPod|Opera Mini|KaiOS/i', $navigateur)) {
        return 'mobile';
    }
    return 'ordinateur';
}

/**
 * D'où vient le visiteur. Un lien partagé avec « ?src=whatsapp » (ou ?utm_source=…) est
 * reconnu en priorité : utile car WhatsApp n'indique pas toujours d'où vient le visiteur.
 * « interne » = navigation d'une page du site à une autre (ce n'est pas une arrivée).
 */
function sourceVisite(): string {
    $connues = ['whatsapp', 'facebook', 'instagram', 'tiktok', 'google'];

    $marque = strtolower(trim((string) ($_GET['src'] ?? $_GET['utm_source'] ?? '')));
    if ($marque !== '') {
        $alias = ['wa' => 'whatsapp', 'fb' => 'facebook', 'ig' => 'instagram'];
        $marque = $alias[$marque] ?? $marque;
        return in_array($marque, $connues, true) ? $marque : 'autre';
    }

    $origine = (string) ($_SERVER['HTTP_REFERER'] ?? '');
    if ($origine === '') {
        return 'direct';
    }
    $hote = strtolower((string) parse_url($origine, PHP_URL_HOST));
    $site = strtolower((string) parse_url(BASE_URL, PHP_URL_HOST));
    if ($hote === '' || $hote === $site || $hote === 'www.' . $site) {
        return 'interne';
    }
    foreach (['whatsapp', 'facebook', 'instagram', 'tiktok'] as $nom) {
        if (str_contains($hote, $nom)) {
            return $nom;
        }
    }
    if ($hote === 'fb.com' || $hote === 'm.me' || str_ends_with($hote, '.fb.com')) {
        return 'facebook';
    }
    if (preg_match('/(^|\.)google\./', $hote)) {
        return 'google';
    }
    return 'autre';
}

/**
 * Note une page vue (type 'vue', appelé par header.php) ou un plat ajouté au panier
 * (type 'panier', appelé par panier.php). Ne bloque jamais la page : une erreur est
 * seulement notée dans les logs.
 *
 * @param array $details ['restaurant_id' => int, 'plat_id' => int] pour un ajout au panier
 */
function enregistrerVisite(PDO $pdo, string $type = 'vue', array $details = []): void {
    try {
        if ($type === 'vue' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            return; // un formulaire envoyé n'est pas une nouvelle page vue
        }
        if (in_array($_SESSION['role'] ?? '', ['admin', 'restaurant'], true)) {
            return; // l'équipe et les restaurants ne faussent pas les chiffres
        }
        $navigateur = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 400);
        if (estRobot($navigateur)) {
            return;
        }

        // Nom du vrai fichier (la page a pu être ouverte par son adresse propre, ex. /restaurant/beckaye)
        $page = substr(basename((string) ($_SERVER['SCRIPT_FILENAME'] ?? $_SERVER['PHP_SELF'] ?? 'inconnue'), '.php'), 0, 40);
        $restaurantId = (int) ($details['restaurant_id'] ?? 0);
        $platId       = (int) ($details['plat_id'] ?? 0);
        $recherche    = null;
        if ($type === 'vue' && $page === 'restaurant') {
            // restaurant.php a retrouvé le restaurant à partir de son adresse (/restaurant/beckaye)
            $restaurantId = (int) ($GLOBALS['restaurant_id'] ?? $_GET['id'] ?? 0);
        }
        if ($type === 'vue' && $page === 'restaurants' && trim((string) ($_GET['q'] ?? '')) !== '') {
            $recherche = mb_substr(mb_strtolower(trim((string) $_GET['q'])), 0, 60);
        }

        $ligne = [
            date('Y-m-d H:i:s'), $type, $page,
            $restaurantId > 0 ? $restaurantId : null,
            $platId > 0 ? $platId : null,
            $recherche, sourceVisite(), appareilVisite($navigateur),
        ];
        $inserer = function () use ($pdo, $ligne, $navigateur): void {
            // Code anonyme du jour : impossible de retrouver l'adresse IP à partir de lui
            $visiteur = substr(hash('sha256', selDuJour($pdo) . '|' . ($_SERVER['REMOTE_ADDR'] ?? '') . '|' . $navigateur), 0, 16);
            $pdo->prepare("INSERT INTO visites (created_at, type, page, restaurant_id, plat_id, recherche, source, appareil, visiteur)
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)")
                ->execute([...$ligne, $visiteur]);
        };

        try {
            $inserer();
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S02') {
                throw $e;
            }
            assurerSchemaStatistiques($pdo); // première visite après l'installation : tables absentes
            $inserer();
        }
    } catch (Throwable $e) {
        error_log('Statistiques de visite : ' . $e->getMessage());
    }
}

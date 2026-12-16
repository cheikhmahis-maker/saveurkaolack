<?php
/**
 * =====================================================
 * INCLUDES/FONCTIONS.PHP — Fonctions utilitaires
 * Saveur Kaolack
 * =====================================================
 * 
 * Fonctions d'affichage d'images, formatage, etc.
 * Inclure APRES config.php et db.php
 */

// Vérifier que config.php est inclus
if (!defined('BASE_URL')) {
    die('Erreur : config.php doit être inclus avant fonctions.php');
}

/**
 * =====================================================
 * FONCTIONS D'AFFICHAGE D'IMAGES
 * =====================================================
 */

/**
 * Affiche une image de plat avec fallback automatique
 * 
 * @param string|null $nom_fichier Nom du fichier dans uploads/plats/
 * @param string $alt Texte alternatif pour l'accessibilité
 * @param string $classe Classes CSS (ex: "img-fluid rounded")
 * @param string $style Styles CSS inline (optionnel)
 * @return string HTML complet de la balise <img>
 * 
 * Exemple d'utilisation :
 * echo afficherImagePlat($plat['photo'], $plat['nom'], 'img-fluid');
 */
function afficherImagePlat(?string $nom_fichier, string $alt = '', string $classe = '', string $style = ''): string {
    // Nettoyer le nom de fichier
    $nom_fichier = $nom_fichier ? basename($nom_fichier) : '';

    // Vérifier si le fichier existe physiquement
    $chemin_complet = PLATS_PATH . $nom_fichier;
    $fichier_existe = !empty($nom_fichier) && file_exists($chemin_complet) && is_file($chemin_complet);

    // URL finale
    $url = $fichier_existe ? PLATS_URL . urlencode($nom_fichier) : IMG_PLAT_DEFAUT;
    $urlWebp = $fichier_existe ? urlWebpSiExiste($chemin_complet, $url) : null;

    // Construire la balise HTML
    $html = '<img src="' . $url . '"';
    $html .= ' alt="' . htmlspecialchars($alt ?: 'Image du plat', ENT_QUOTES, 'UTF-8') . '"';
    $html .= ' loading="lazy"'; // Chargement différé pour performance

    if (!empty($classe)) {
        $html .= ' class="' . htmlspecialchars($classe, ENT_QUOTES, 'UTF-8') . '"';
    }

    if (!empty($style)) {
        $html .= ' style="' . htmlspecialchars($style, ENT_QUOTES, 'UTF-8') . '"';
    }

    // Fallback JavaScript si l'image échoue quand même
    $html .= ' onerror="this.onerror=null;this.src=\'' . IMG_PLAT_DEFAUT . '\'"';

    $html .= '>';

    // Servir la version WebP (plus légère) quand elle existe, avec repli automatique sur l'image d'origine
    if ($urlWebp) {
        $html = '<picture><source srcset="' . htmlspecialchars($urlWebp, ENT_QUOTES, 'UTF-8') . '" type="image/webp">' . $html . '</picture>';
    }

    return $html;
}

/**
 * Efface une image du dossier uploads (et sa version WebP) si plus aucune ligne de
 * la table ne l'utilise. À appeler après la suppression d'un plat ou d'un restaurant.
 *
 * @param string      $dossier Dossier de l'image (ex : PLATS_PATH)
 * @param string|null $fichier Nom du fichier tel qu'enregistré en base
 * @param string      $table   Table à vérifier ('plats' ou 'restaurants')
 * @param string      $colonne Colonne qui contient le nom du fichier
 */
function supprimerImageSiInutilisee(PDO $pdo, string $dossier, ?string $fichier, string $table, string $colonne): void {
    if (empty($fichier)) {
        return;
    }

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM `$table` WHERE `$colonne` = ?");
    $stmt->execute([$fichier]);
    if ((int) $stmt->fetchColumn() > 0) {
        return; // encore utilisée par un autre plat ou restaurant
    }

    $chemin = rtrim($dossier, '/\\') . DIRECTORY_SEPARATOR . basename($fichier);
    foreach (array_unique([$chemin, preg_replace('/\.[^.\/\\\\]+$/', '.webp', $chemin)]) as $f) {
        if (is_file($f)) {
            unlink($f);
        }
    }
}

/**
 * Retourne l'URL de la version WebP d'une image si elle existe à côté du fichier d'origine.
 *
 * @param string $chemin_complet Chemin disque de l'image d'origine
 * @param string $url_originale URL publique de l'image d'origine
 * @return string|null URL de la version .webp, ou null si elle n'existe pas
 */
function urlWebpSiExiste(string $chemin_complet, string $url_originale): ?string {
    $cheminWebp = preg_replace('/\.[^.\/]+$/', '.webp', $chemin_complet);
    if ($cheminWebp && $cheminWebp !== $chemin_complet && file_exists($cheminWebp)) {
        return preg_replace('/\.[^.\/]+$/', '.webp', $url_originale);
    }
    return null;
}

/**
 * Affiche une image de restaurant (bannière/logos)
 * 
 * @param string|null $nom_fichier Nom du fichier
 * @param string $alt Texte alternatif
 * @param string $classe Classes CSS
 * @param string $type Type d'image : 'banniere', 'logo', ou 'default'
 * @return string HTML de la balise <img>
 */
function afficherImageResto(?string $nom_fichier, string $alt = '', string $classe = '', string $type = 'default'): string {
    $nom_fichier = $nom_fichier ? basename($nom_fichier) : '';
    
    // Déterminer le chemin et l'URL selon le type
    switch ($type) {
        case 'banniere':
            $chemin_complet = BANNIERES_PATH . $nom_fichier;
            $url_base = BANNIERES_URL;
            $url_defaut = IMG_BANNIERE_DEFAUT;
            break;
        case 'logo':
            $chemin_complet = LOGOS_PATH . $nom_fichier;
            $url_base = LOGOS_URL;
            $url_defaut = IMG_LOGO_DEFAUT;
            break;
        default:
            $chemin_complet = RESTOS_PATH . $nom_fichier;
            $url_base = RESTOS_URL;
            $url_defaut = IMG_RESTO_DEFAUT;
    }
    
    $fichier_existe = !empty($nom_fichier) && file_exists($chemin_complet) && is_file($chemin_complet);
    $url = $fichier_existe ? $url_base . urlencode($nom_fichier) : $url_defaut;
    $urlWebp = $fichier_existe ? urlWebpSiExiste($chemin_complet, $url) : null;

    // Construire le HTML
    $html = '<img src="' . $url . '"';
    $html .= ' alt="' . htmlspecialchars($alt ?: 'Image du restaurant', ENT_QUOTES, 'UTF-8') . '"';
    $html .= ' loading="lazy"';

    if (!empty($classe)) {
        $html .= ' class="' . htmlspecialchars($classe, ENT_QUOTES, 'UTF-8') . '"';
    }

    $html .= ' onerror="this.onerror=null;this.src=\'' . $url_defaut . '\'"';
    $html .= '>';

    if ($urlWebp) {
        $html = '<picture><source srcset="' . htmlspecialchars($urlWebp, ENT_QUOTES, 'UTF-8') . '" type="image/webp">' . $html . '</picture>';
    }

    return $html;
}

/**
 * Affiche une bannière de restaurant (grand format)
 * 
 * @param string|null $nom_fichier Nom du fichier dans uploads/restaurants/bannieres/
 * @param string $alt Texte alternatif
 * @param string $classe Classes CSS
 * @return string HTML de la balise <img>
 */
function afficherBanniere(?string $nom_fichier, string $alt = '', string $classe = ''): string {
    return afficherImageResto($nom_fichier, $alt, $classe, 'banniere');
}

/**
 * Affiche un logo de restaurant
 * 
 * @param string|null $nom_fichier Nom du fichier dans uploads/restaurants/logos/
 * @param string $alt Texte alternatif
 * @param string $classe Classes CSS
 * @return string HTML de la balise <img>
 */
function afficherLogo(?string $nom_fichier, string $alt = '', string $classe = ''): string {
    return afficherImageResto($nom_fichier, $alt, $classe, 'logo');
}

/**
 * Retourne juste l'URL d'une image (pour CSS background)
 * 
 * @param string|null $nom_fichier Nom du fichier
 * @param string $type Type : 'plat', 'resto', 'banniere', 'logo'
 * @return string URL complète
 */
function urlImage(?string $nom_fichier, string $type = 'plat'): string {
    $nom_fichier = $nom_fichier ? basename($nom_fichier) : '';
    
    switch ($type) {
        case 'plat':
            $chemin = PLATS_PATH . $nom_fichier;
            return file_exists($chemin) ? PLATS_URL . urlencode($nom_fichier) : IMG_PLAT_DEFAUT;
        case 'resto':
            $chemin = RESTOS_PATH . $nom_fichier;
            return file_exists($chemin) ? RESTOS_URL . urlencode($nom_fichier) : IMG_RESTO_DEFAUT;
        case 'banniere':
            $chemin = BANNIERES_PATH . $nom_fichier;
            return file_exists($chemin) ? BANNIERES_URL . urlencode($nom_fichier) : IMG_BANNIERE_DEFAUT;
        case 'logo':
            $chemin = LOGOS_PATH . $nom_fichier;
            return file_exists($chemin) ? LOGOS_URL . urlencode($nom_fichier) : IMG_LOGO_DEFAUT;
        default:
            return IMG_PLAT_DEFAUT;
    }
}

/**
 * =====================================================
 * FONCTIONS DE FORMATAGE
 * =====================================================
 */

/**
 * Affiche une note en étoiles (SVG intégré, sans dépendance externe)
 *
 * @param float $note Note de 0 à 5 (ex: 4.5)
 * @param string $taille Taille des étoiles : 'sm', 'md', 'lg'
 * @return string HTML des étoiles
 *
 * Exemple : afficherEtoiles(4.5) retourne 4 étoiles pleines + 1 demi
 */
function afficherEtoiles(float $note, string $taille = 'md'): string {
    $note = max(0, min(5, $note)); // Limiter entre 0 et 5

    $tailleImage = match($taille) {
        'sm' => 14,
        'lg' => 22,
        default => 17,
    };

    $chemin = 'M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z';

    $svgPlein = '<svg width="' . $tailleImage . '" height="' . $tailleImage . '" viewBox="0 0 24 24" fill="#F7C948"><path d="' . $chemin . '"/></svg>';
    $svgVide  = '<svg width="' . $tailleImage . '" height="' . $tailleImage . '" viewBox="0 0 24 24" fill="none" stroke="#dee2e6" stroke-width="1.5"><path d="' . $chemin . '"/></svg>';

    $html = '<span class="etoiles" style="display:inline-flex;align-items:center;gap:1px;">';

    for ($i = 1; $i <= 5; $i++) {
        if ($i <= $note) {
            // Étoile pleine
            $html .= $svgPlein;
        } elseif ($i - 0.5 <= $note) {
            // Demi-étoile : étoile vide en fond, moitié pleine superposée par-dessus
            $html .= '<span style="position:relative;display:inline-block;width:' . $tailleImage . 'px;height:' . $tailleImage . 'px;">'
                   . '<span style="position:absolute;inset:0;">' . $svgVide . '</span>'
                   . '<span style="position:absolute;inset:0;width:50%;overflow:hidden;">' . $svgPlein . '</span>'
                   . '</span>';
        } else {
            // Étoile vide
            $html .= $svgVide;
        }
    }

    $html .= '</span>';
    return $html;
}

/**
 * Formate une date MySQL en français
 * 
 * @param string $date Date format MySQL (2024-03-15 14:30:00)
 * @param bool $heure Afficher l'heure
 * @return string Date formatée (15 mars 2024 à 14h30)
 */
function formaterDate(string $date, bool $heure = true): string {
    $timestamp = strtotime($date);
    
    if ($timestamp === false) {
        return 'Date invalide';
    }
    
    $mois = [
        1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin',
        'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'
    ];
    
    $jour = date('j', $timestamp);
    $mois_nom = $mois[(int)date('n', $timestamp)];
    $annee = date('Y', $timestamp);
    
    $resultat = $jour . ' ' . $mois_nom . ' ' . $annee;
    
    if ($heure) {
        $h = date('H', $timestamp);
        $m = date('i', $timestamp);
        $resultat .= ' à ' . $h . 'h' . $m;
    }
    
    return $resultat;
}

/**
 * Message d'erreur à afficher à l'utilisateur suite à une PDOException.
 * Log toujours le détail technique ; n'affiche le détail que si DEBUG est actif
 * (environnement local), sinon un message générique — pour ne jamais exposer
 * de détails techniques (structure BDD, chemins serveur) à un visiteur.
 *
 * @param \Throwable $e Exception attrapée
 * @param string $contexte Étiquette courte pour retrouver l'erreur dans les logs
 * @return string Message sûr à afficher
 */
function messageErreurBDD(\Throwable $e, string $contexte = 'Erreur'): string {
    error_log($contexte . ': ' . $e->getMessage());
    if (defined('DEBUG') && DEBUG) {
        return $contexte . ' : ' . $e->getMessage();
    }
    return "Une erreur technique est survenue. Veuillez réessayer dans quelques instants.";
}

/**
 * =====================================================
 * FONCTIONS DE SÉCURITÉ
 * =====================================================
 */

/**
 * Nettoie une chaîne pour éviter XSS
 * 
 * @param string $texte Texte à nettoyer
 * @return string Texte sécurisé
 */
function e(string $texte): string {
    return htmlspecialchars($texte, ENT_QUOTES, 'UTF-8');
}

/**
 * Affiche une information légale réglée dans config.php (constantes LEGAL_*),
 * ou un repère « [à compléter] » bien visible tant qu'elle est vide.
 */
function infoLegale(string $valeur): string {
    return $valeur !== '' ? e($valeur) : '<span class="a-completer">[à compléter]</span>';
}

/**
 * Redirige vers une URL
 * 
 * @param string $url URL de destination
 * @return void
 */
function rediriger(string $url): void {
    header('Location: ' . $url);
    exit;
}

/*
 * ─── Adresses propres ───────────────────────────────────────────────────────
 * Les pages s'ouvrent sans « .php » (saveurkaolack.com/restaurants) et chaque
 * restaurant a une adresse à son nom (saveurkaolack.com/restaurant/beckaye).
 * Le fichier .htaccess fait le lien avec les vrais fichiers et renvoie les
 * anciennes adresses en .php vers les nouvelles.
 */

/**
 * Transforme un nom en morceau d'adresse : « Belle Vue » → « belle-vue ».
 */
function slugTexte(string $texte): string {
    $t = mb_strtolower(trim($texte), 'UTF-8');
    $t = strtr($t, [
        'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'ã' => 'a', 'ç' => 'c',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'î' => 'i', 'ï' => 'i', 'í' => 'i',
        'ô' => 'o', 'ö' => 'o', 'ó' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ú' => 'u',
        'ÿ' => 'y', 'ñ' => 'n', 'œ' => 'oe', 'æ' => 'ae',
    ]);
    return trim((string) preg_replace('/[^a-z0-9]+/', '-', $t), '-');
}

/**
 * Adresse de chaque restaurant (id => « beckaye »), calculée une seule fois par page.
 * Deux restaurants au même nom : le plus récent reçoit son numéro à la fin (« chez-awa-7 »).
 */
function slugsRestaurants(): array {
    static $slugs = null;
    if ($slugs !== null) {
        return $slugs;
    }
    $slugs = [];
    try {
        $pris = [];
        foreach (getDB()->query("SELECT id, nom FROM restaurants ORDER BY id")->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $id   = (int) $r['id'];
            $slug = slugTexte((string) $r['nom']);
            if ($slug === '') {
                $slug = 'restaurant';
            }
            while (isset($pris[$slug])) {
                $slug .= '-' . $id;
            }
            $pris[$slug] = true;
            $slugs[$id]  = $slug;
        }
    } catch (Throwable $e) {
        error_log('[Saveur Kaolack] slugsRestaurants : ' . $e->getMessage());
    }
    return $slugs;
}

/**
 * Adresse complète de la page d'un restaurant : https://saveurkaolack.com/restaurant/beckaye
 */
function urlRestaurant(int $id): string {
    $slugs = slugsRestaurants();
    return isset($slugs[$id])
        ? BASE_URL . 'restaurant/' . $slugs[$id]
        : BASE_URL . 'restaurant?id=' . $id;
}

/**
 * Retrouve le restaurant à partir de son adresse (« beckaye » → 4), 0 si inconnu.
 */
function idRestaurantDepuisSlug(string $slug): int {
    $id = array_search($slug, slugsRestaurants(), true);
    return $id === false ? 0 : (int) $id;
}

/**
 * Nom du fichier de la page en cours (« restaurant.php »), même quand
 * le visiteur l'a ouverte par son adresse propre (/restaurant/beckaye).
 */
function fichierPageActuelle(): string {
    return basename((string) ($_SERVER['SCRIPT_FILENAME'] ?? $_SERVER['PHP_SELF'] ?? ''));
}

/**
 * Affiche un message flash
 * 
 * @param string $type Type : success, danger, warning, info
 * @param string $message Message à afficher
 * @return string HTML de l'alerte
 */
function alerte(string $type, string $message): string {
    $classes = [
        'success' => 'alert-success',
        'danger' => 'alert-danger',
        'warning' => 'alert-warning',
        'info' => 'alert-info'
    ];
    
    $class = $classes[$type] ?? 'alert-info';
    
    return '<div class="alert ' . $class . ' alert-dismissible fade show" role="alert">' 
         . e($message) 
         . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
}

/**
 * Jointure SQL qui ajoute à une requête sur `restaurants r` sa note RÉELLE :
 * note_reelle (moyenne, NULL sans avis) et nb_avis_reels (NULL sans avis),
 * calculés uniquement sur les avis clients approuvés.
 * Ne jamais afficher les colonnes restaurants.note_moyenne / nb_avis : elles contiennent
 * encore des valeurs de démonstration inventées (ex. 4.8 et 203 avis sans aucun vrai avis).
 */
function jointureAvisReels(): string {
    return "LEFT JOIN (
                SELECT restaurant_id, ROUND(AVG(note), 1) AS note_reelle, COUNT(*) AS nb_avis_reels
                FROM avis
                WHERE statut = 'approuve'
                GROUP BY restaurant_id
            ) av ON av.restaurant_id = r.id";
}

/**
 * Vérifie si un restaurant est ouvert selon ses horaires
 * 
 * @param string $heureOuverture Heure d'ouverture (format HH:MM)
 * @param string $heureFermeture Heure de fermeture (format HH:MM)
 * @return bool True si le restaurant est ouvert, false sinon
 */
function estRestaurantOuvert(string $heureOuverture, string $heureFermeture): bool {
    $now = new DateTime();

    // Convertir en minutes pour comparaison facile
    $currentMinutes = (int)$now->format('H') * 60 + (int)$now->format('i');
    
    list($openH, $openM) = explode(':', $heureOuverture);
    list($closeH, $closeM) = explode(':', $heureFermeture);

    $openMinutes = (int)$openH * 60 + (int)$openM;
    $closeMinutes = (int)$closeH * 60 + (int)$closeM;

    // Heures identiques = ouvert en continu (24h/24)
    if ($openMinutes === $closeMinutes) {
        return true;
    }

    // Gérer le cas où la fermeture est après minuit
    if ($closeMinutes < $openMinutes) {
        // Le restaurant ferme après minuit
        return $currentMinutes >= $openMinutes || $currentMinutes <= $closeMinutes;
    }

    return $currentMinutes >= $openMinutes && $currentMinutes <= $closeMinutes;
}

/**
 * Vérifie qu'un numéro de téléphone contient un nombre de chiffres raisonnable
 * (accepte les espaces, tirets, "+", avec ou sans indicatif +221).
 */
function telephoneValide(string $telephone): bool {
    $chiffres = preg_replace('/\D/', '', $telephone);
    return strlen($chiffres) >= 7 && strlen($chiffres) <= 15;
}

/**
 * Lien WhatsApp « cliquer pour discuter » (gratuit) vers le numéro du site (SITE_WHATSAPP),
 * avec un début de message déjà écrit.
 */
function lienWhatsApp(): string {
    return lienWhatsAppVers(SITE_WHATSAPP, "Bonjour Saveur Kaolack, j'ai une question : ");
}

/**
 * Lien WhatsApp vers n'importe quel numéro (client, restaurant…), avec un message déjà écrit.
 * Accepte les numéros saisis avec ou sans indicatif : « 77 123 45 67 », « +221 77… », « 00221 77… ».
 */
function lienWhatsAppVers(string $telephone, string $message = ''): string {
    $chiffres = preg_replace('/\D/', '', $telephone);
    if (str_starts_with($chiffres, '00')) {
        $chiffres = substr($chiffres, 2); // 00221… → 221…
    }
    if (!str_starts_with($chiffres, '221')) {
        $chiffres = '221' . ltrim($chiffres, '0'); // numéro local sénégalais
    }
    return 'https://wa.me/' . $chiffres . ($message !== '' ? '?text=' . rawurlencode($message) : '');
}

/**
 * Lien WhatsApp qui permet au client de prévenir lui-même le restaurant de sa commande
 * (beaucoup de restaurants regardent plus souvent WhatsApp que leurs emails).
 * Le message n'a ni nom, ni téléphone, ni adresse : la page de suivi s'ouvre avec le seul
 * numéro de commande, et le restaurant retrouve tout dans son espace.
 *
 * @param array $commande id, numero_tracking, statut, mode_paiement, total, restaurant_nom, restaurant_telephone
 * @return string|null null si la commande n'attend plus le restaurant (acceptée, annulée…),
 *                     si elle attend encore le paiement Wave, ou si le restaurant n'a pas de numéro
 */
function lienWhatsAppPrevenirRestaurant(PDO $pdo, array $commande): ?string {
    $parWave  = ($commande['mode_paiement'] ?? '') === 'wave';
    $aValider = $commande['statut'] === 'confirmee' || ($commande['statut'] === 'en_attente' && !$parWave);
    $telephone = (string) ($commande['restaurant_telephone'] ?? '');
    if (!$aValider || !telephoneValide($telephone)) {
        return null;
    }

    $stmt = $pdo->prepare("
        SELECT cd.quantite, p.nom
        FROM commande_details cd
        JOIN plats p ON p.id = cd.plat_id
        WHERE cd.commande_id = ?
    ");
    $stmt->execute([$commande['id']]);

    $message = "Bonjour {$commande['restaurant_nom']}, je viens de passer une commande sur Saveur Kaolack.\n\n"
        . "Commande : *{$commande['numero_tracking']}*\n";
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $plat) {
        $message .= "- {$plat['quantite']} x {$plat['nom']}\n";
    }
    $message .= 'Total : *' . number_format((float) $commande['total'], 0, ',', ' ') . ' FCFA* ('
        . ($parWave ? 'payée par Wave' : 'paiement à la livraison') . ")\n\n"
        . 'Merci de la valider ici : ' . BASE_URL . 'commandes';

    return lienWhatsAppVers($telephone, $message);
}

/**
 * Normalise un numéro pour un lien tel:, en ajoutant l'indicatif +221
 * s'il est absent (numéro enregistré sans indicatif).
 */
function formatTelLien(string $telephone): string {
    $chiffres = preg_replace('/\D/', '', $telephone);
    if (!str_starts_with($chiffres, '221')) {
        $chiffres = '221' . $chiffres;
    }
    return '+' . $chiffres;
}

/**
 * Point de livraison GPS envoyé par le formulaire de commande.
 * Renvoie [lat, lng] arrondis, ou null si absent, invalide ou à plus de
 * 40 km de Kaolack (position d'ordinateur ou de réseau sans valeur pour le livreur).
 */
function pointLivraisonValide($lat, $lng): ?array {
    if (!is_numeric($lat) || !is_numeric($lng)) {
        return null;
    }
    $lat = (float) $lat;
    $lng = (float) $lng;
    // Kaolack : 14.1652, -16.0758 ; 0.36° ≈ 40 km
    if (abs($lat - 14.1652) > 0.36 || abs($lng - (-16.0758)) > 0.36) {
        return null;
    }
    return [round($lat, 6), round($lng, 6)];
}

/**
 * Lien Google Maps vers le point de livraison d'une commande (client_info décodé),
 * ou '' si le client n'a pas placé de point.
 */
function lienCarteLivraison(array $client_info): string {
    $point = pointLivraisonValide($client_info['gps_lat'] ?? null, $client_info['gps_lng'] ?? null);
    if (!$point) {
        return '';
    }
    return 'https://www.google.com/maps/search/?api=1&query=' . $point[0] . ',' . $point[1];
}

/**
 * =====================================================
 * ESSAI GRATUIT & ABONNEMENT RESTAURANT
 * =====================================================
 * Un restaurant a 45 jours gratuits à partir du jour de sa première
 * connexion à son espace restaurant (démarrerEssaiRestaurant, appelé à la
 * connexion). Passé ce délai, il faut un abonnement actif (activé
 * manuellement par l'admin) pour continuer à opérer.
 * Attention : se connecter au compte d'un restaurant pour le tester fait
 * démarrer son essai ce jour-là.
 * Rien de tout cela ne s'applique tant que ABONNEMENT_OBLIGATOIRE est false (config.php).
 */

const DUREE_ESSAI_JOURS = 45;

/**
 * Supprime le compte d'un client (droit à l'effacement, loi n° 2008-12) :
 * - ses commandes sont gardées pour la comptabilité des restaurants, mais sans ses
 *   coordonnées (nom, téléphone, email, adresse, note) et sans lien avec lui ;
 * - ses avis restent publiés, mais sans son prénom ;
 * - son compte, ses demandes de mot de passe et ses tentatives de connexion sont effacés.
 * À n'appeler que si le client n'a plus de commande en cours (le restaurant a encore
 * besoin de son adresse et de son téléphone pour livrer).
 *
 * @throws PDOException si la suppression échoue (rien n'est alors modifié)
 */
function supprimerCompteClient(PDO $pdo, int $clientId, string $email): void {
    $anonyme = json_encode([
        'prenom' => 'Client supprimé', 'telephone' => '', 'email' => '',
        'adresse' => '', 'quartier' => '', 'notes' => '',
    ], JSON_UNESCAPED_UNICODE);

    $pdo->beginTransaction();
    try {
        $pdo->prepare("UPDATE commandes SET client_info = ?, client_id = NULL, adresse_livraison = NULL, telephone_livraison = NULL, notes = NULL WHERE client_id = ?")
            ->execute([$anonyme, $clientId]);
        $pdo->prepare("UPDATE avis SET utilisateur_id = NULL WHERE utilisateur_id = ?")->execute([$clientId]);
        $pdo->prepare("DELETE FROM password_resets WHERE email = ?")->execute([$email]);
        $pdo->prepare("DELETE FROM login_attempts WHERE email = ?")->execute([$email]);
        $pdo->prepare("DELETE FROM utilisateurs WHERE id = ? AND role = 'client'")->execute([$clientId]);
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/**
 * Démarre l'essai gratuit du restaurant de ce compte s'il n'a pas encore démarré
 * (une date déjà fixée n'est jamais modifiée). Non bloquant : une erreur ici ne
 * doit jamais empêcher le restaurant de se connecter.
 */
function demarrerEssaiRestaurant(PDO $pdo, int $utilisateurId): void {
    try {
        assurerSchemaEssai($pdo);
        $pdo->prepare("UPDATE restaurants SET essai_debut = CURDATE() WHERE utilisateur_id = ? AND essai_debut IS NULL")
            ->execute([$utilisateurId]);
    } catch (PDOException $e) {
        error_log('Démarrage essai restaurant : ' . $e->getMessage());
    }
}

/** Crée les colonnes essai_debut / abonnement_jusquau si elles n'existent pas encore (déploiement). */
function assurerSchemaEssai(PDO $pdo): void {
    try {
        if (empty($pdo->query("SHOW COLUMNS FROM restaurants LIKE 'essai_debut'")->fetchAll())) {
            $pdo->exec("ALTER TABLE restaurants ADD COLUMN essai_debut DATE DEFAULT NULL");
        }
        if (empty($pdo->query("SHOW COLUMNS FROM restaurants LIKE 'abonnement_jusquau'")->fetchAll())) {
            $pdo->exec("ALTER TABLE restaurants ADD COLUMN abonnement_jusquau DATE DEFAULT NULL");
        }
    } catch (PDOException $e) {
        // Non bloquant — colonnes peut-être déjà présentes
    }
}

/**
 * Un restaurant est "en règle" s'il n'a pas encore commencé son essai,
 * s'il est encore dans ses 45 jours gratuits, ou s'il a un abonnement en cours.
 * Toujours vrai tant que l'abonnement n'est pas obligatoire (config.php).
 */
function restaurantEnRegle(array $restaurant): bool {
    if (!ABONNEMENT_OBLIGATOIRE || empty($restaurant['essai_debut'])) {
        return true; // pas encore ajouté de plat : accès complet pour se lancer
    }

    $finEssai = strtotime($restaurant['essai_debut'] . ' +' . DUREE_ESSAI_JOURS . ' days');
    if (time() <= $finEssai) {
        return true;
    }

    if (!empty($restaurant['abonnement_jusquau']) && time() <= strtotime($restaurant['abonnement_jusquau'] . ' 23:59:59')) {
        return true;
    }

    return false;
}

/** Même règle que restaurantEnRegle(), pour le WHERE d'une requête ($prefixe : alias de la table restaurants). */
function sqlRestaurantEnRegle(string $prefixe = 'r.'): string {
    if (!ABONNEMENT_OBLIGATOIRE) {
        return '1 = 1';
    }
    return "({$prefixe}essai_debut IS NULL"
        . " OR DATE_ADD({$prefixe}essai_debut, INTERVAL " . DUREE_ESSAI_JOURS . ' DAY) >= CURDATE()'
        . " OR {$prefixe}abonnement_jusquau >= CURDATE())";
}

/** Nombre de jours restants d'essai gratuit. Null si l'essai n'a pas commencé. 0 si terminé. */
function joursRestantsEssai(array $restaurant): ?int {
    if (empty($restaurant['essai_debut'])) {
        return null;
    }
    $finEssai = strtotime($restaurant['essai_debut'] . ' +' . DUREE_ESSAI_JOURS . ' days');
    return max(0, (int) ceil(($finEssai - time()) / 86400));
}

/** Bandeau HTML à afficher en haut du tableau de bord restaurant (vide si rien à signaler). */
function bandeauEssaiRestaurant(array $restaurant): string {
    if (!ABONNEMENT_OBLIGATOIRE || empty($restaurant['essai_debut'])) {
        return '';
    }

    $abonneActif = !empty($restaurant['abonnement_jusquau']) && time() <= strtotime($restaurant['abonnement_jusquau'] . ' 23:59:59');

    if ($abonneActif) {
        $dateFmt = date('d/m/Y', strtotime($restaurant['abonnement_jusquau']));
        return '<div class="bg-green-50 border-b border-green-200 px-4 py-2 text-center text-sm text-green-700">✓ Abonnement actif jusqu\'au ' . htmlspecialchars($dateFmt) . '</div>';
    }

    if (!restaurantEnRegle($restaurant)) {
        return '<div class="bg-red-50 border-b border-red-200 px-4 py-2 text-center text-sm text-red-700 font-medium">⛔ Votre essai gratuit est terminé. Contactez l\'administrateur pour activer votre abonnement et reprendre la gestion de votre restaurant.</div>';
    }

    $jours = joursRestantsEssai($restaurant);
    return '<div class="bg-amber-50 border-b border-amber-200 px-4 py-2 text-center text-sm text-amber-700">🎁 Essai gratuit — il vous reste <strong>' . $jours . ' jour' . ($jours > 1 ? 's' : '') . '</strong>.</div>';
}

/**
 * =====================================================
 * FONCTIONS CSRF - Protection contre les attaques CSRF
 * =====================================================
 */

/**
 * Génère un token CSRF et le stocke en session
 * @return string Token CSRF
 */
function genererTokenCSRF(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    
    return $_SESSION['csrf_token'];
}

/**
 * Vérifie si le token CSRF soumis est valide
 * @param string $token Token soumis
 * @return bool True si valide, false sinon
 */
function verifierTokenCSRF(string $token): bool {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Affiche un champ hidden avec le token CSRF
 * @return string HTML du champ hidden
 */
function champTokenCSRF(): string {
    $token = genererTokenCSRF();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
}

/**
 * Crée la table suivi_attempts si elle n'existe pas encore (déploiement).
 * Sert à limiter le nombre de codes de suivi essayés par IP.
 */
function assurerSchemaSuiviAttempts(PDO $pdo): void {
    try {
        $pdo->query("SELECT 1 FROM suivi_attempts LIMIT 0");
    } catch (PDOException $e) {
        $pdo->exec("CREATE TABLE suivi_attempts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            ip VARCHAR(45) NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_ip (ip),
            KEY idx_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
    }
}

/**
 * Limite le nombre de codes de suivi essayés par IP, pour empêcher de
 * deviner un code de commande en testant toutes les combinaisons.
 * Autorise largement le rafraîchissement automatique d'une page de suivi
 * légitime (toutes les 30s), tout en rendant le brute force impraticable.
 *
 * @return bool True si la tentative est autorisée (et alors enregistrée)
 */
function suiviTentativeAutorisee(PDO $pdo, string $ip): bool {
    assurerSchemaSuiviAttempts($pdo);

    $maxTentatives = 40; // par fenêtre de 15 minutes

    $pdo->exec("DELETE FROM suivi_attempts WHERE created_at < DATE_SUB(NOW(), INTERVAL 15 MINUTE)");

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM suivi_attempts WHERE ip = ?");
    $stmt->execute([$ip]);
    $nbTentatives = (int) $stmt->fetchColumn();

    if ($nbTentatives >= $maxTentatives) {
        return false;
    }

    $pdo->prepare("INSERT INTO suivi_attempts (ip) VALUES (?)")->execute([$ip]);
    return true;
}

/**
 * Crée la table limites_actions si elle n'existe pas encore (déploiement).
 * Elle compte, par adresse IP, les actions qui envoient un email (ex. demande de
 * partenariat), pour qu'on ne puisse pas utiliser le site pour envoyer du spam.
 */
function assurerSchemaLimitesActions(PDO $pdo): void {
    try {
        $pdo->query("SELECT 1 FROM limites_actions LIMIT 0");
    } catch (PDOException $e) {
        $pdo->exec("CREATE TABLE limites_actions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            action VARCHAR(50) NOT NULL,
            ip VARCHAR(45) NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_action_ip (action, ip),
            KEY idx_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
    }
}

/**
 * Autorise une action au plus $max fois par adresse IP sur les $minutes dernières minutes.
 *
 * @return bool True si l'action est autorisée (elle est alors comptée)
 */
function actionAutorisee(PDO $pdo, string $action, string $ip, int $max, int $minutes): bool {
    assurerSchemaLimitesActions($pdo);

    $pdo->prepare("DELETE FROM limites_actions WHERE action = ? AND created_at < DATE_SUB(NOW(), INTERVAL " . (int) $minutes . " MINUTE)")
        ->execute([$action]);

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM limites_actions WHERE action = ? AND ip = ?");
    $stmt->execute([$action, $ip]);
    if ((int) $stmt->fetchColumn() >= $max) {
        return false;
    }

    $pdo->prepare("INSERT INTO limites_actions (action, ip) VALUES (?, ?)")->execute([$action, $ip]);
    return true;
}

/**
 * =====================================================
 * FONCTIONS DE SECURITE UPLOAD
 * =====================================================
 */

/**
 * Upload et redimensionne une image de maniere securisee
 * 
 * @param array $file Tableau $_FILES['nom_du_champ']
 * @param string $destination Dossier de destination (ex: 'uploads/plats/')
 * @param int $maxWidth Largeur maximale en pixels
 * @param int $maxHeight Hauteur maximale en pixels  
 * @param int $maxSize Taille maximale en octets (defaut: 10 Mo ; les photos de téléphone
 *                     sont en principe déjà allégées dans le navigateur par assets/js/photos.js)
 * @return array ['success' => bool, 'filename' => string|null, 'error' => string|null]
 */
function uploadImageSecurise(array $file, string $destination, int $maxWidth = 1200, int $maxHeight = 900, int $maxSize = 10485760): array {
    // Format réel du fichier => extension enregistrée (le nom donné par le téléphone ne compte pas :
    // une photo « .jfif », « .JPG » ou sans extension est acceptée si c'est vraiment une image)
    $extensionsParType = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    // Verifier les erreurs d'upload PHP (avant tout : en cas d'erreur, tmp_name est vide)
    $codeErreur = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($codeErreur !== UPLOAD_ERR_OK) {
        $erreurs = [
            UPLOAD_ERR_INI_SIZE => 'La photo est trop lourde. Choisissez une photo plus petite.',
            UPLOAD_ERR_FORM_SIZE => 'La photo est trop lourde. Choisissez une photo plus petite.',
            UPLOAD_ERR_PARTIAL => 'L\'envoi de la photo a été coupé (connexion internet ?). Réessayez.',
            UPLOAD_ERR_NO_FILE => 'Aucune photo n\'a été envoyée.',
            UPLOAD_ERR_NO_TMP_DIR => 'Le serveur n\'a pas pu recevoir la photo. Réessayez plus tard.',
            UPLOAD_ERR_CANT_WRITE => 'Le serveur n\'a pas pu enregistrer la photo. Réessayez plus tard.'
        ];
        return ['success' => false, 'filename' => null, 'error' => $erreurs[$codeErreur] ?? 'La photo n\'a pas pu être envoyée. Réessayez.'];
    }

    // Verifier si un fichier a ete upload
    if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return ['success' => false, 'filename' => null, 'error' => 'Aucune photo n\'a été envoyée.'];
    }

    // Verifier la taille du fichier
    if ($file['size'] > $maxSize) {
        $maxSizeMo = round($maxSize / 1048576, 1);
        return ['success' => false, 'filename' => null, 'error' => "La photo est trop lourde (maximum {$maxSizeMo} Mo). Choisissez une photo plus petite."];
    }

    // Verifier le type MIME reel (plus fiable que l'extension)
    $typeMime = mime_content_type($file['tmp_name']);
    if (!isset($extensionsParType[$typeMime])) {
        return ['success' => false, 'filename' => null, 'error' => 'Ce format de photo n\'est pas accepté. Choisissez une photo JPG, PNG ou WebP.'];
    }
    $extension = $extensionsParType[$typeMime];

    // Verifier les magic bytes (signature de fichier) pour securite supplementaire
    $fichier = fopen($file['tmp_name'], 'rb');
    $bytes = fread($fichier, 8);
    fclose($fichier);
    
    // Signatures magiques des images autorisees
    $signatures = [
        'jpg' => [0xFF, 0xD8, 0xFF],
        'png' => [0x89, 0x50, 0x4E, 0x47, 0x0D, 0x0A, 0x1A, 0x0A],
        'webp' => [0x52, 0x49, 0x46, 0x46]
    ];
    
    $signatureValide = false;
    foreach ($signatures[$extension] as $i => $octet) {
        if (!isset($bytes[$i]) || ord($bytes[$i]) !== $octet) {
            $signatureValide = false;
            break;
        }
        $signatureValide = true;
    }
    
    if (!$signatureValide) {
        return ['success' => false, 'filename' => null, 'error' => 'Ce fichier n\'est pas une vraie photo. Choisissez une photo JPG, PNG ou WebP.'];
    }
    
    // Creer le dossier s'il n'existe pas
    if (!is_dir($destination)) {
        if (!mkdir($destination, 0755, true)) {
            return ['success' => false, 'filename' => null, 'error' => 'Impossible de créer le dossier de destination'];
        }
    }
    
    // Generer un nom de fichier unique et aleatoire
    $nouveauNom = uniqid('img_', true) . '.' . $extension;
    $cheminComplet = rtrim($destination, '/') . '/' . $nouveauNom;
    
    // Vérifier si GD est disponible pour le redimensionnement
    if (extension_loaded('gd')) {
        // Redimensionner l'image si necessaire
        if (!redimensionnerImage($file['tmp_name'], $cheminComplet, $maxWidth, $maxHeight, $extension)) {
            return ['success' => false, 'filename' => null, 'error' => 'Cette photo n\'a pas pu être lue. Essayez une autre photo.'];
        }
        // Générer une version WebP à côté (plus légère, servie automatiquement quand le navigateur la supporte)
        genererVersionWebP($cheminComplet);
    } else {
        // GD non disponible : déplacer l'image sans redimensionnement
        if (!move_uploaded_file($file['tmp_name'], $cheminComplet)) {
            return ['success' => false, 'filename' => null, 'error' => 'Erreur lors de l\'envoi du fichier'];
        }
    }
    
    return ['success' => true, 'filename' => $nouveauNom, 'error' => null];
}

/**
 * Vrai si l'utilisateur a choisi un fichier dans le champ photo du formulaire
 * (même si l'envoi a échoué : uploadImageSecurise dira alors pourquoi, au lieu d'ignorer la photo).
 */
function photoChoisie(string $champ): bool {
    return isset($_FILES[$champ]['error']) && $_FILES[$champ]['error'] !== UPLOAD_ERR_NO_FILE;
}

/**
 * Supprime une ancienne photo remplacée, et sa version .webp créée à côté par genererVersionWebP.
 */
function supprimerPhotoEtWebp(string $dossier, ?string $nom): void {
    if ($nom === null || $nom === '' || basename($nom) !== $nom) {
        return;
    }
    $chemin = rtrim($dossier, '/\\') . '/' . $nom;
    if (is_file($chemin)) {
        unlink($chemin);
    }
    $cheminWebp = preg_replace('/\.[^.\/]+$/', '.webp', $chemin);
    if ($cheminWebp !== $chemin && is_file($cheminWebp)) {
        unlink($cheminWebp);
    }
}

/**
 * Angle (pour imagerotate, sens inverse des aiguilles) qui redresse une photo JPEG
 * d'après l'orientation notée par le téléphone. 0 si rien à faire ou si l'info manque.
 */
function angleRedressementPhoto(string $chemin): int {
    if (!function_exists('exif_read_data')) {
        return 0;
    }
    $exif = @exif_read_data($chemin);
    $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
    return [3 => 180, 6 => 270, 8 => 90][$orientation] ?? 0;
}

/**
 * Redimensionne une image en conservant le ratio
 * 
 * @param string $source Chemin de l'image source
 * @param string $destination Chemin de destination
 * @param int $maxWidth Largeur maximale
 * @param int $maxHeight Hauteur maximale
 * @param string $extension Extension de l'image
 * @return bool True si succes, false si echec
 */
function redimensionnerImage(string $source, string $destination, int $maxWidth, int $maxHeight, string $extension): bool {
    // Recuperer les dimensions de l'image originale
    $dimensions = getimagesize($source);
    if ($dimensions === false) {
        return false;
    }
    
    list($width, $height) = $dimensions;

    // Photo de téléphone tenue de côté : le téléphone note juste « à tourner » dans la photo.
    // GD ignore cette note, donc on tourne nous-mêmes (sinon le plat apparaît couché).
    $estJpeg = in_array($extension, ['jpg', 'jpeg'], true);
    $angle = $estJpeg ? angleRedressementPhoto($source) : 0;

    if ($width <= $maxWidth && $height <= $maxHeight && $angle === 0) {
        // L'image est deja assez petite et droite, on la copie telle quelle
        return copy($source, $destination);
    }

    // Creer l'image source selon le format
    switch ($extension) {
        case 'jpg':
        case 'jpeg':
            $srcImage = @imagecreatefromjpeg($source);
            break;
        case 'png':
            $srcImage = @imagecreatefrompng($source);
            break;
        case 'webp':
            $srcImage = @imagecreatefromwebp($source);
            break;
        default:
            return false;
    }

    if (!$srcImage) {
        return false;
    }

    if ($angle !== 0) {
        $tournee = imagerotate($srcImage, $angle, 0);
        if ($tournee !== false) {
            imagedestroy($srcImage);
            $srcImage = $tournee;
            $width = imagesx($srcImage);
            $height = imagesy($srcImage);
        }
    }

    // Calculer les nouvelles dimensions en conservant le ratio (jamais agrandir)
    $ratio = min(1, $maxWidth / $width, $maxHeight / $height);
    $newWidth = max(1, (int) round($width * $ratio));
    $newHeight = max(1, (int) round($height * $ratio));

    // Creer la nouvelle image vide
    $dstImage = imagecreatetruecolor($newWidth, $newHeight);
    
    // Preserver la transparence pour PNG et WebP
    if ($extension === 'png' || $extension === 'webp') {
        imagealphablending($dstImage, false);
        imagesavealpha($dstImage, true);
    }
    
    // Redimensionner
    imagecopyresampled($dstImage, $srcImage, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
    
    // Sauvegarder selon le format
    $result = false;
    switch ($extension) {
        case 'jpg':
        case 'jpeg':
            $result = imagejpeg($dstImage, $destination, 85); // Qualite 85%
            break;
        case 'png':
            $result = imagepng($dstImage, $destination, 8); // Compression 8
            break;
        case 'webp':
            $result = imagewebp($dstImage, $destination, 85); // Qualite 85%
            break;
    }
    
    // Liberer la memoire
    imagedestroy($srcImage);
    imagedestroy($dstImage);

    return $result;
}

/**
 * Génère une version .webp d'une image déjà enregistrée sur le disque, à côté de l'originale.
 * N'échoue jamais bruyamment : une image déjà en webp, ou une erreur GD, laisse simplement
 * l'image d'origine seule (afficherImagePlat/afficherImageResto s'en contentent).
 *
 * @param string $cheminFichier Chemin disque de l'image source (jpg/jpeg/png)
 * @return bool True si la version .webp a été créée
 */
function genererVersionWebP(string $cheminFichier): bool {
    if (!extension_loaded('gd') || !function_exists('imagewebp') || !file_exists($cheminFichier)) {
        return false;
    }

    $info = @getimagesize($cheminFichier);
    if (!$info) {
        return false;
    }

    $image = match ($info['mime']) {
        'image/jpeg' => imagecreatefromjpeg($cheminFichier),
        'image/png'  => imagecreatefrompng($cheminFichier),
        default      => null, // déjà en webp, ou format non pris en charge
    };
    if (!$image) {
        return false;
    }

    if ($info['mime'] === 'image/png') {
        imagealphablending($image, false);
        imagesavealpha($image, true);
    }

    $cheminWebp = preg_replace('/\.[^.\/]+$/', '.webp', $cheminFichier);
    $result = imagewebp($image, $cheminWebp, 82);
    imagedestroy($image);

    return $result;
}

/**
 * Prépare un email à envoyer par SMTP (PHPMailer) avec les réglages du compte d'envoi.
 * Seul endroit où ces réglages sont écrits : tous les emails du site passent par ici.
 *
 * Réglages dans includes/secrets.php : SMTP_EMAIL et SMTP_PASSWORD, plus, si besoin,
 * SMTP_HOST et SMTP_PORT (par défaut Gmail : smtp.gmail.com, port 587). Exemple si
 * l'hébergeur bloque le port 587 : define('SMTP_PORT', 465);
 *
 * @return PHPMailer\PHPMailer\PHPMailer|null null si PHPMailer n'est pas installé (dossier vendor/ absent)
 */
function creerMailer(): ?PHPMailer\PHPMailer\PHPMailer {
    $dossier = __DIR__ . '/../vendor/phpmailer/phpmailer/src/';
    if (!file_exists($dossier . 'PHPMailer.php')) {
        return null;
    }
    require_once $dossier . 'Exception.php';
    require_once $dossier . 'PHPMailer.php';
    require_once $dossier . 'SMTP.php';

    $port   = defined('SMTP_PORT') ? (int) SMTP_PORT : 587;
    $compte = defined('SMTP_EMAIL') ? SMTP_EMAIL : '';

    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    $mail->isSMTP();
    $mail->Host       = (defined('SMTP_HOST') && SMTP_HOST !== '') ? SMTP_HOST : 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = $compte;
    $mail->Password   = defined('SMTP_PASSWORD') ? SMTP_PASSWORD : '';
    // Port 465 : connexion chiffrée dès le départ (SSL) ; 587 : chiffrement négocié (STARTTLS)
    $mail->SMTPSecure = $port === 465
        ? PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
        : PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = $port;
    // Sans limite, une connexion bloquée (ex. port fermé par l'hébergeur) ferait attendre
    // la page jusqu'à 5 minutes : on abandonne l'envoi après 10 secondes.
    $mail->Timeout    = 10;
    $mail->CharSet    = 'UTF-8';
    $mail->isHTML(true);
    // L'expéditeur est le compte d'envoi lui-même : une autre adresse serait remplacée
    // par Gmail, ou ferait classer l'email en spam chez un autre fournisseur.
    $mail->setFrom($compte !== '' ? $compte : SITE_EMAIL, 'Saveur Kaolack');

    return $mail;
}

/**
 * Envoie un email de confirmation de commande
 * 
 * @param string $emailDestinataire Email du client
 * @param string $prenom Prenom du client
 * @param string $numeroTracking Numero de commande
 * @param float $total Montant total
 * @param string $restaurantNom Nom du restaurant
 * @param array $items Articles commandes
 * @return bool True si envoye, false sinon
 */
function envoyerEmailConfirmation(string $emailDestinataire, string $prenom, string $numeroTracking, float $total, string $restaurantNom, array $items): bool {
    // Ne pas envoyer si pas d'email
    if (empty($emailDestinataire) || !filter_var($emailDestinataire, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    
    // Construire le resume des articles
    $articlesTexte = "";
    foreach ($items as $item) {
        $articlesTexte .= "- {$item['nom']} x{$item['quantite']} = " . number_format($item['prix'] * $item['quantite'], 0, ',', ' ') . " FCFA\n";
    }
    
    // URL de suivi
    $urlSuivi = BASE_URL . "suivi?token=" . urlencode($numeroTracking);
    
    // Sujet
    $sujet = "Confirmation commande #{$numeroTracking} - Saveur Kaolack";
    
    // Vrai numéro de contact du site (config.php), affiché au client dans l'email
    $siteTel = SITE_TEL;

    // Formater le total pour l'email
    $totalFormate = number_format($total, 0, ',', ' ');
    
    // Message HTML
    $messageHtml = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Confirmation de commande</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
    <div style="max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 10px;">
        <h2 style="color: #d35400;">🍽️ Saveur Kaolack</h2>
        <p>Bonjour <strong>{$prenom}</strong>,</p>
        <p>Votre commande est <strong style="color: green;">confirmée !</strong></p>
        
        <div style="background: #f9f9f9; padding: 15px; border-radius: 8px; margin: 20px 0;">
            <p><strong>📦 N° de commande :</strong> {$numeroTracking}</p>
            <p><strong>🍽️ Restaurant :</strong> {$restaurantNom}</p>
            <p><strong>💰 Total :</strong> {$totalFormate} FCFA</p>
        </div>
        
        <h3>Détail de votre commande :</h3>
        <pre style="background: #f5f5f5; padding: 10px; border-radius: 5px;">{$articlesTexte}</pre>
        
        <div style="text-align: center; margin: 30px 0;">
            <a href="{$urlSuivi}" style="background: #d35400; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block;">
                📍 SUIVRE MA COMMANDE
            </a>
        </div>
        
        <p style="font-size: 12px; color: #666;">
            Gardez ce email, il contient votre numéro de commande pour suivre votre livraison.<br>
            Si vous avez des questions, contactez-nous au {$siteTel}.
        </p>
        
        <p>Merci de votre confiance !<br>
        <strong>L'équipe Saveur Kaolack</strong></p>
    </div>
</body>
</html>
HTML;
    
    // Message texte simple (fallback)
    $messageTexte = "Bonjour {$prenom},\n\n";
    $messageTexte .= "Votre commande est confirmée !\n\n";
    $messageTexte .= "N° de commande : {$numeroTracking}\n";
    $messageTexte .= "Restaurant : {$restaurantNom}\n";
    $messageTexte .= "Total : " . number_format($total, 0, ',', ' ') . " FCFA\n\n";
    $messageTexte .= "Détail :\n{$articlesTexte}\n";
    $messageTexte .= "Suivre votre commande : {$urlSuivi}\n\n";
    $messageTexte .= "Gardez ce email pour retrouver votre numéro de commande.\n";
    $messageTexte .= "Questions ? {$siteTel}\n\n";
    $messageTexte .= "Merci !\nSaveur Kaolack";
    
    // Envoi par SMTP (PHPMailer) si disponible
    try {
        $mail = creerMailer();
        if ($mail) {
            $mail->addAddress($emailDestinataire);
            $mail->Subject = $sujet;
            $mail->Body    = $messageHtml;
            $mail->AltBody = $messageTexte;
            return $mail->send();
        }
    } catch (PHPMailer\PHPMailer\Exception $e) {
        error_log("Erreur envoi email : " . $e->getMessage());
        return false;
    }
    
    // Fallback : mail() natif PHP (moins fiable)
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: Saveur Kaolack <noreply@saveurkaolack.sn>" . "\r\n";
    
    return mail($emailDestinataire, $sujet, $messageHtml, $headers);
}

/**
 * Envoie un email simple (utilisé pour réinitialisation MDP)
 * 
 * @param string $destinataire Email du destinataire
 * @param string $sujet Sujet de l'email
 * @param string $messageHtml Contenu HTML
 * @return bool True si envoyé
 */
function envoyerEmailSimple(string $destinataire, string $sujet, string $messageHtml): bool {
    // Jusqu'à 2 tentatives par SMTP : une coupure réseau/DNS ponctuelle vers le serveur
    // d'envoi ne doit pas faire échouer l'envoi si une seconde tentative passerait.
    for ($tentative = 1; $tentative <= 2; $tentative++) {
        try {
            $mail = creerMailer();
            if (!$mail) {
                break; // PHPMailer absent : on passe directement à mail()
            }
            $mail->addAddress($destinataire);
            $mail->Subject = $sujet;
            $mail->Body    = $messageHtml;
            return $mail->send();
        } catch (PHPMailer\PHPMailer\Exception $e) {
            error_log("Erreur envoi email simple (tentative {$tentative}) : " . $e->getMessage());
            if ($tentative < 2) {
                usleep(500000); // 0.5s avant de réessayer
            }
        }
    }

    // Fallback mail()
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: Saveur Kaolack <noreply@saveurkaolack.sn>" . "\r\n";
    
    return mail($destinataire, $sujet, $messageHtml, $headers);
}

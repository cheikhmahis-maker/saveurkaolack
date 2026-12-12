<?php
/**
 * HEADER.PHP - En-tête
 * Saveur Kaolack
 */

// Déterminer la page active
// (nom du vrai fichier : la page peut avoir été ouverte par son adresse propre, ex. /restaurant/beckaye)
$currentPage = basename(fichierPageActuelle(), '.php');
$currentPath = (string) ($_SERVER['SCRIPT_FILENAME'] ?? $_SERVER['PHP_SELF'] ?? '');
if ($currentPage == 'index') $currentPage = '/';

// Détecter si on est sur une page dashboard (restaurant ou admin)
// Normaliser le chemin pour Windows (backslashes → forward slashes)
$normalizedPath = str_replace('\\', '/', $currentPath);
$isDashboardPage = (
    // Pages restaurant
    strpos($normalizedPath, 'dashboard_resto.php') !== false ||
    strpos($normalizedPath, '/menu.php') !== false ||
    strpos($normalizedPath, '/mes_plats.php') !== false ||
    strpos($normalizedPath, '/modifier_plat.php') !== false ||
    strpos($normalizedPath, '/modifier_restaurant.php') !== false ||
    strpos($normalizedPath, '/profil.php') !== false ||
    // Pages admin
    strpos($normalizedPath, '/admin/') !== false ||
    // Page commandes pour restaurant (mais pas pour client)
    ($currentPage == 'commandes' && !empty($_SESSION['role']) && $_SESSION['role'] !== 'client')
);

// Statistiques de visite : pages publiques uniquement (sans cookie, voir statistiques.php)
if (!$isDashboardPage && isset($pdo) && $pdo instanceof PDO) {
    require_once __DIR__ . '/statistiques.php';
    enregistrerVisite($pdo);
}

// Navigation publique (pour visiteurs et clients)
$links = [
    ['to' => 'restaurants', 'label' => 'Restaurants'],
    ['to' => 'plats', 'label' => 'Plats'],
    ['to' => 'suivi', 'label' => 'Suivre ma commande'],
    ['to' => 'partenaire', 'label' => 'Devenir partenaire'],
];

// Métadonnées SEO / partage (chaque page peut définir $pageDescription et $pageImage avant d'inclure header.php)
// $pageTitreGoogle : titre complet des pages publiques, écrit comme les gens cherchent (« … à Kaolack »)
$metaTitre       = $pageTitreGoogle ?? ((isset($pageTitle) ? $pageTitle . ' - ' : '') . 'Saveur Kaolack');
$metaDescription = $pageDescription ?? SITE_SLOGAN;
$metaImage       = $pageImage ?? (UPLOADS_URL . 'hero.jpg');
// Adresse officielle de la page (pour Google) : toujours https://saveurkaolack.com/…,
// sans le « ?… » de fin, pour qu'une même page ne soit pas comptée plusieurs fois.
$metaOrigine     = preg_replace('#^(https?://[^/]+).*$#', '$1', BASE_URL);
$metaUrlActuelle = $metaOrigine . strtok((string) ($_SERVER['REQUEST_URI'] ?? '/'), '?');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($metaTitre); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($metaDescription); ?>">
    <link rel="canonical" href="<?php echo htmlspecialchars($metaUrlActuelle); ?>">
    <?php if (!empty($pageNoIndex)): ?>
    <meta name="robots" content="noindex, nofollow">
    <?php endif; ?>
    <link rel="icon" href="<?php echo BASE_URL; ?>favicon.svg" type="image/svg+xml">

    <!-- Application mobile (PWA) : le site s'installe sur l'écran d'accueil du téléphone -->
    <link rel="manifest" href="<?php echo BASE_URL; ?>manifest.json">
    <meta name="theme-color" content="#F9F6F0">
    <link rel="apple-touch-icon" href="<?php echo BASE_URL; ?>icons/apple-touch-icon.png">
    <meta name="apple-mobile-web-app-title" content="Saveur Kaolack">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <script>
        // Service worker : page « Pas de connexion » sans internet + notifications restaurant
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('<?php echo BASE_URL; ?>firebase-messaging-sw.js').catch(function () {});
            });
        }
    </script>

    <!-- Partage réseaux sociaux (WhatsApp, Facebook, etc.) -->
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Saveur Kaolack">
    <meta property="og:locale" content="fr_SN">
    <meta property="og:title" content="<?php echo htmlspecialchars($metaTitre); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($metaDescription); ?>">
    <meta property="og:image" content="<?php echo htmlspecialchars($metaImage); ?>">
    <meta property="og:url" content="<?php echo htmlspecialchars($metaUrlActuelle); ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php echo htmlspecialchars($metaTitre); ?>">
    <meta name="twitter:description" content="<?php echo htmlspecialchars($metaDescription); ?>">
    <meta name="twitter:image" content="<?php echo htmlspecialchars($metaImage); ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,700;9..144,900&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- ?v= : change à chaque mise en ligne, pour que les navigateurs reprennent le nouveau fichier -->
    <link href="<?php echo ASSETS_URL; ?>css/tailwind.css?v=<?php echo (int) @filemtime(__DIR__ . '/../assets/css/tailwind.css'); ?>" rel="stylesheet">
</head>
<body class="min-h-screen bg-[hsl(38_44%_96%)]">
    <?php if ($isDashboardPage): ?>
    <!-- Header minimal pour dashboard (restaurant/admin) -->
    <header class="sticky top-0 z-50 border-b border-[hsl(30_25%_86%)]/60 bg-[hsl(38_44%_96%)]/85 backdrop-blur-md">
        <div class="container mx-auto px-4 max-w-7xl flex h-16 items-center justify-between">
            <!-- Logo -->
            <a href="<?php echo BASE_URL; ?>" class="flex items-center gap-2">
                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-warm shadow-warm">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-[hsl(38_60%_97%)]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 2a9 9 0 00-9 9v1a3 3 0 003 3h12a3 3 0 003-3v-1a9 9 0 00-9-9zM12 2v6m0 0l-3-3m3 3l3-3" />
                    </svg>
                </div>
                <div class="leading-tight">
                    <div class="font-display text-lg font-bold text-[hsl(20_30%_14%)]">Saveur</div>
                    <div class="-mt-1 text-[10px] font-semibold uppercase tracking-widest text-[hsl(14_72%_46%)]">Kaolack</div>
                </div>
            </a>

            <!-- Seulement Déconnexion pour dashboard -->
            <a href="<?php echo BASE_URL; ?>deconnexion" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-red-600 hover:bg-red-50 rounded-lg transition-colors">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
                Déconnexion
            </a>
        </div>
    </header>
    <?php if (($_SESSION['role'] ?? '') === 'restaurant' && isset($pdo) && $pdo instanceof PDO):
        assurerSchemaEssai($pdo);
        $stmt_bandeau = $pdo->prepare("SELECT essai_debut, abonnement_jusquau FROM restaurants WHERE utilisateur_id = ? LIMIT 1");
        $stmt_bandeau->execute([$_SESSION['id']]);
        $restaurant_bandeau = $stmt_bandeau->fetch(PDO::FETCH_ASSOC);
        if ($restaurant_bandeau) echo bandeauEssaiRestaurant($restaurant_bandeau);
    endif; ?>
    <?php else: ?>
    <!-- Header complet pour visiteurs et clients -->
    <header class="sticky top-0 z-50 border-b border-[hsl(30_25%_86%)]/60 bg-[hsl(38_44%_96%)]/85 backdrop-blur-md">
        <div class="container mx-auto px-4 max-w-7xl flex h-16 items-center justify-between">
            <!-- Logo -->
            <a href="<?php echo BASE_URL; ?>" class="flex items-center gap-2">
                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-warm shadow-warm">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-[hsl(38_60%_97%)]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 2a9 9 0 00-9 9v1a3 3 0 003 3h12a3 3 0 003-3v-1a9 9 0 00-9-9zM12 2v6m0 0l-3-3m3 3l3-3" />
                    </svg>
                </div>
                <div class="leading-tight">
                    <div class="font-display text-lg font-bold text-[hsl(20_30%_14%)]">Saveur</div>
                    <div class="-mt-1 text-[10px] font-semibold uppercase tracking-widest text-[hsl(14_72%_46%)]">Kaolack</div>
                </div>
            </a>

            <!-- Navigation Desktop -->
            <?php if (empty($_SESSION['role']) || $_SESSION['role'] === 'client'): ?>
            <!-- Liens publics pour visiteurs et clients -->
            <nav class="hidden items-center gap-7 text-sm font-medium md:flex">
                <?php foreach ($links as $link):
                    $active = $currentPage === $link['to'];
                ?>
                    <a href="<?php echo BASE_URL; ?><?php echo $link['to']; ?>"
                       class="<?php echo $active ? 'text-[hsl(20_30%_14%)]' : 'text-[hsl(25_15%_42%)] hover:text-[hsl(20_30%_14%)]'; ?> transition-colors">
                        <?php echo $link['label']; ?>
                    </a>
                <?php endforeach; ?>
            </nav>
            <?php else: ?>
            <!-- Navigation dashboard pour restaurant/admin -->
            <nav class="hidden items-center gap-5 text-sm font-medium md:flex">
                <?php if ($_SESSION['role'] === 'restaurant'): ?>
                    <a href="<?php echo BASE_URL; ?>dashboard_resto" class="text-[hsl(25_15%_42%)] hover:text-[hsl(20_30%_14%)] transition-colors">Dashboard</a>
                    <a href="<?php echo BASE_URL; ?>commandes" class="text-[hsl(25_15%_42%)] hover:text-[hsl(20_30%_14%)] transition-colors">Commandes</a>
                    <a href="<?php echo BASE_URL; ?>mes_plats" class="text-[hsl(25_15%_42%)] hover:text-[hsl(20_30%_14%)] transition-colors">Mon Menu</a>
                    <a href="<?php echo BASE_URL; ?>profil" class="text-[hsl(25_15%_42%)] hover:text-[hsl(20_30%_14%)] transition-colors">Profil</a>
                <?php elseif ($_SESSION['role'] === 'admin'): ?>
                    <a href="<?php echo BASE_URL; ?>admin/" class="text-[hsl(25_15%_42%)] hover:text-[hsl(20_30%_14%)] transition-colors">Admin</a>
                    <a href="<?php echo BASE_URL; ?>admin/restaurants" class="text-[hsl(25_15%_42%)] hover:text-[hsl(20_30%_14%)] transition-colors">Restaurants</a>
                    <a href="<?php echo BASE_URL; ?>admin/commandes" class="text-[hsl(25_15%_42%)] hover:text-[hsl(20_30%_14%)] transition-colors">Commandes</a>
                    <a href="<?php echo BASE_URL; ?>admin/utilisateurs" class="text-[hsl(25_15%_42%)] hover:text-[hsl(20_30%_14%)] transition-colors">Clients</a>
                <?php endif; ?>
            </nav>
            <?php endif; ?>

            <!-- Actions -->
            <div class="flex items-center gap-2">
                <?php if (!empty($_SESSION['id'])): ?>
                    <!-- Utilisateur connecté -->
                    <?php if ($_SESSION['role'] === 'admin'): ?>
                        <a href="<?php echo BASE_URL; ?>admin/" class="hidden md:inline-flex items-center gap-1 px-3 py-1.5 text-sm font-medium text-purple-600 hover:bg-purple-50 rounded-md transition-colors">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                            </svg>
                            Admin
                        </a>
                    <?php elseif ($_SESSION['role'] === 'client'): ?>
                        <a href="<?php echo BASE_URL; ?>profil_client" class="hidden md:inline-flex items-center gap-1 px-3 py-1.5 text-sm font-medium text-[hsl(14_72%_46%)] hover:bg-[hsl(14_72%_46%)]/10 rounded-md transition-colors">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                            Mon Profil
                        </a>
                    <?php endif; ?>
                    <a href="<?php echo BASE_URL; ?>deconnexion" aria-label="Déconnexion" class="hidden md:inline-flex items-center gap-1 px-3 py-1.5 text-sm font-medium text-red-600 hover:bg-red-50 rounded-md transition-colors" title="Déconnexion">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                        <span class="hidden lg:inline">Déconnexion</span>
                    </a>
                <?php else: ?>
                    <!-- Non connecté -->
                    <a href="<?php echo BASE_URL; ?>connexion" aria-label="Connexion" title="Connexion" class="hidden md:inline-flex p-2 text-[hsl(25_15%_42%)] hover:text-[hsl(20_30%_14%)] transition-colors">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    </a>
                <?php endif; ?>
                <?php if (empty($_SESSION['role']) || $_SESSION['role'] === 'client'): ?>
                <a href="<?php echo BASE_URL; ?>panier"
                   class="hidden md:inline-flex items-center gap-2 px-3 py-1.5 bg-[hsl(14_72%_46%)] text-[hsl(38_60%_97%)] rounded-md text-sm font-medium hover:bg-[hsl(14_72%_40%)] transition-colors">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                    </svg>
                    <span>Panier</span>
                </a>
                <?php endif; ?>
                <!-- Mobile menu button -->
                <button id="mobile-menu-btn" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="mobile-menu" class="md:hidden p-2 text-[hsl(25_15%_42%)] hover:text-[hsl(20_30%_14%)] transition-colors">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Mobile menu -->
        <div id="mobile-menu" class="hidden md:hidden border-t border-[hsl(30_25%_86%)]/60 bg-[hsl(38_44%_96%)]">
            <nav class="container mx-auto px-4 max-w-7xl flex flex-col py-3">
                <?php if (empty($_SESSION['role']) || $_SESSION['role'] === 'client'): ?>
                    <!-- Liens publics pour visiteurs et clients -->
                    <?php foreach ($links as $link): ?>
                        <a href="<?php echo BASE_URL; ?><?php echo $link['to']; ?>"
                           class="py-2.5 text-sm font-medium text-[hsl(20_30%_14%)]">
                            <?php echo $link['label']; ?>
                        </a>
                    <?php endforeach; ?>
                    <!-- Affiché seulement si le téléphone peut installer l'application (voir installer_app.php) -->
                    <button type="button" data-installer-app
                            class="hidden py-2.5 text-left text-sm font-semibold text-[hsl(14_72%_46%)]">
                        📲 Installer l'application
                    </button>
                <?php elseif ($_SESSION['role'] === 'restaurant'): ?>
                    <!-- Liens dashboard pour restaurant -->
                    <a href="<?php echo BASE_URL; ?>dashboard_resto" class="py-2.5 text-sm font-medium text-[hsl(20_30%_14%)]">Dashboard</a>
                    <a href="<?php echo BASE_URL; ?>commandes" class="py-2.5 text-sm font-medium text-[hsl(20_30%_14%)]">Commandes</a>
                    <a href="<?php echo BASE_URL; ?>mes_plats" class="py-2.5 text-sm font-medium text-[hsl(20_30%_14%)]">Mon Menu</a>
                    <a href="<?php echo BASE_URL; ?>profil" class="py-2.5 text-sm font-medium text-[hsl(20_30%_14%)]">Profil</a>
                <?php elseif ($_SESSION['role'] === 'admin'): ?>
                    <!-- Liens admin -->
                    <a href="<?php echo BASE_URL; ?>admin/" class="py-2.5 text-sm font-medium text-[hsl(20_30%_14%)]">Admin</a>
                    <a href="<?php echo BASE_URL; ?>admin/restaurants" class="py-2.5 text-sm font-medium text-[hsl(20_30%_14%)]">Restaurants</a>
                    <a href="<?php echo BASE_URL; ?>admin/commandes" class="py-2.5 text-sm font-medium text-[hsl(20_30%_14%)]">Commandes</a>
                    <a href="<?php echo BASE_URL; ?>admin/utilisateurs" class="py-2.5 text-sm font-medium text-[hsl(20_30%_14%)]">Clients</a>
                <?php endif; ?>
                <div class="mt-2 flex gap-2 border-t border-[hsl(30_25%_86%)]/60 pt-3">
                    <?php if (!empty($_SESSION['id'])): ?>
                        <!-- Lien spécifique selon le rôle -->
                        <?php if ($_SESSION['role'] === 'client'): ?>
                            <a href="<?php echo BASE_URL; ?>profil_client" class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2 border border-[hsl(30_25%_86%)] rounded-md text-sm font-medium text-[hsl(14_72%_46%)] hover:bg-[hsl(14_72%_46%)]/10 transition-colors">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                                Mon Profil
                            </a>
                        <?php endif; ?>
                        <a href="<?php echo BASE_URL; ?>deconnexion" class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2 border border-red-200 rounded-md text-sm font-medium text-red-600 hover:bg-red-50 transition-colors">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                            </svg>
                            Déconnexion
                        </a>
                    <?php else: ?>
                        <a href="<?php echo BASE_URL; ?>connexion" class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2 border border-[hsl(30_25%_86%)] rounded-md text-sm font-medium text-[hsl(20_30%_14%)] hover:bg-[hsl(36_30%_92%)] transition-colors">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                            Connexion
                        </a>
                    <?php endif; ?>
                    <?php if (empty($_SESSION['role']) || $_SESSION['role'] === 'client'): ?>
                    <a href="<?php echo BASE_URL; ?>panier" class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2 bg-[hsl(14_72%_46%)] text-[hsl(38_60%_97%)] rounded-md text-sm font-medium hover:bg-[hsl(14_72%_40%)] transition-colors">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                        </svg>
                        Panier
                    </a>
                    <?php endif; ?>
                </div>
            </nav>
        </div>
    </header>

    <script>
        // Mobile menu toggle
        document.getElementById('mobile-menu-btn').addEventListener('click', function() {
            const menu = document.getElementById('mobile-menu');
            const ouvert = menu.classList.toggle('hidden') === false;
            this.setAttribute('aria-expanded', ouvert ? 'true' : 'false');
            this.setAttribute('aria-label', ouvert ? 'Fermer le menu' : 'Ouvrir le menu');
        });
    </script>
    <?php endif; ?>

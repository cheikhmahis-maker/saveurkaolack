<?php
/**
 * ADMIN/COMMANDES.PHP - Gestion des commandes
 * Saveur Kaolack
 */

session_start();

if (empty($_SESSION['id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../connexion');
    exit();
}

require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/fonctions.php';

$commandes = [];
$stats = ['total' => 0, 'en_attente' => 0, 'livree' => 0, 'annulee' => 0];
$erreur = '';

try {
    $pdo = getDB();

    // Stats en une seule requête
    $rows = $pdo->query("SELECT statut, COUNT(*) as total FROM commandes GROUP BY statut")
                ->fetchAll(PDO::FETCH_ASSOC);

    $stats['total'] = 0;
    foreach ($rows as $row) {
        $stats['total'] += $row['total'];
        if (isset($stats[$row['statut']])) {
            $stats[$row['statut']] = (int) $row['total'];
        }
    }

    // Commandes avec details
    $stmt = $pdo->query("
        SELECT c.id, c.total, c.statut, c.created_at,
               r.nom as resto_nom,
               c.client_info
        FROM commandes c
        JOIN restaurants r ON c.restaurant_id = r.id
        ORDER BY c.created_at DESC
        LIMIT 50
    ");
    $commandes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    // Vrai nom du client (case « Nom complet » de la commande), « Client » seulement s'il est vide
    foreach ($commandes as &$cmd) {
        $infos = json_decode($cmd['client_info'] ?? '', true);
        $infos = is_array($infos) ? $infos : [];
        $cmd['client_nom'] = trim(($infos['prenom'] ?? '') . ' ' . ($infos['nom'] ?? '')) ?: 'Client';
    }
    unset($cmd);

} catch (PDOException $e) {
    error_log('Erreur commandes admin: ' . $e->getMessage());
    $erreur = 'Une erreur technique est survenue.';
}

$pageTitle = 'Gestion Commandes';
require_once '../includes/header.php';

$nb_restos_attente = 0;
try {
    $pdo = getDB();
    $nb_restos_attente = $pdo->query("SELECT COUNT(*) FROM restaurants WHERE statut = 'en_attente'")->fetchColumn();
} catch (PDOException $e) {}
?>

<div class="min-h-screen bg-[hsl(38_44%_96%)]">
    
    <aside id="admin-sidebar" class="fixed left-0 top-0 h-full w-64 bg-[hsl(20_30%_14%)] text-white z-50 overflow-y-auto -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-in-out">
        <div class="p-6 border-b border-white/10">
            <div class="font-display text-xl font-bold text-[hsl(14_72%_46%)]">Saveur Kaolack</div>
            <div class="text-xs text-white/60 mt-1">Panel Administration</div>
        </div>
        
        <nav class="p-4 space-y-1">
            <a href="./" class="flex items-center gap-3 px-4 py-3 rounded-xl text-white/80 hover:bg-white/10 transition-colors">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6z"/></svg>
                Dashboard
            </a>
            
            <a href="restaurants" class="flex items-center justify-between px-4 py-3 rounded-xl text-white/80 hover:bg-white/10 transition-colors">
                <div class="flex items-center gap-3">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5"/></svg>
                    Restaurants
                </div>
                <?php if ($nb_restos_attente > 0): ?>
                <span class="bg-orange-500 text-white text-xs px-2 py-0.5 rounded-full"><?php echo $nb_restos_attente; ?></span>
                <?php endif; ?>
            </a>
            
            <a href="commandes" class="flex items-center gap-3 px-4 py-3 rounded-xl bg-[hsl(14_72%_46%)] text-white transition-colors">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                Commandes
            </a>
            
            <a href="utilisateurs" class="flex items-center gap-3 px-4 py-3 rounded-xl text-white/80 hover:bg-white/10 transition-colors">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197"/></svg>
                Clients
            </a>
            
            <a href="plats" class="flex items-center gap-3 px-4 py-3 rounded-xl text-white/80 hover:bg-white/10 transition-colors">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13"/></svg>
                Plats
            </a>
            
            <a href="statistiques" class="flex items-center gap-3 px-4 py-3 rounded-xl text-white/80 hover:bg-white/10 transition-colors">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                Statistiques
            </a>

            <div class="pt-4 mt-4 border-t border-white/10">
                <a href="../changer_mdp" class="flex items-center gap-3 px-4 py-3 rounded-xl text-white/80 hover:bg-white/10 transition-colors">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0zm6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Mon compte
                </a>
                <a href="../" target="_blank" rel="noopener" class="flex items-center gap-3 px-4 py-3 rounded-xl text-white/80 hover:bg-white/10 transition-colors">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    Voir le site
                </a>
                <a href="../deconnexion" class="flex items-center gap-3 px-4 py-3 rounded-xl text-red-400 hover:bg-red-500/20 transition-colors">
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
                    <button onclick="toggleAdminSidebar()" class="lg:hidden p-2 -ml-2 text-[hsl(20_30%_14%)]">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <div>
                    <h1 class="font-display text-2xl font-bold text-[hsl(20_30%_14%)]">Gestion des Commandes</h1>
                    <p class="text-sm text-[hsl(25_15%_42%)]"><?php echo date('d/m/Y'); ?></p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <div class="h-10 w-10 rounded-full bg-[hsl(14_72%_46%)] text-white flex items-center justify-center font-medium">
                        <?php echo substr($_SESSION['prenom'] ?? 'A', 0, 1); ?>
                    </div>
                    <div class="text-sm hidden sm:block">
                        <div class="font-medium text-[hsl(20_30%_14%)]"><?php echo htmlspecialchars($_SESSION['prenom'] . ' ' . $_SESSION['nom']); ?></div>
                        <div class="text-[hsl(25_15%_42%)]">Administrateur</div>
                    </div>
                </div>
            </div>
        </header>
        
        <div class="p-8 space-y-6">
            
            <?php if ($erreur): ?>
            <div class="bg-red-100 border border-red-200 text-red-700 px-4 py-3 rounded-xl"><?php echo $erreur; ?></div>
            <?php endif; ?>
            
            <!-- STATS -->
            <div class="grid grid-cols-4 gap-4">
                <div class="bg-white rounded-xl border border-[hsl(30_25%_86%)] p-4 shadow-soft text-center">
                    <div class="text-2xl font-bold text-[hsl(14_72%_46%)]"><?php echo $stats['total']; ?></div>
                    <div class="text-sm text-[hsl(25_15%_42%)]">Total</div>
                </div>
                <div class="bg-white rounded-xl border border-[hsl(30_25%_86%)] p-4 shadow-soft text-center">
                    <div class="text-2xl font-bold text-orange-500"><?php echo $stats['en_attente']; ?></div>
                    <div class="text-sm text-[hsl(25_15%_42%)]">En attente</div>
                </div>
                <div class="bg-white rounded-xl border border-[hsl(30_25%_86%)] p-4 shadow-soft text-center">
                    <div class="text-2xl font-bold text-green-600"><?php echo $stats['livree']; ?></div>
                    <div class="text-sm text-[hsl(25_15%_42%)]">Livrées</div>
                </div>
                <div class="bg-white rounded-xl border border-[hsl(30_25%_86%)] p-4 shadow-soft text-center">
                    <div class="text-2xl font-bold text-red-500"><?php echo $stats['annulee']; ?></div>
                    <div class="text-sm text-[hsl(25_15%_42%)]">Annulées</div>
                </div>
            </div>
            
            <!-- EXPORT CSV -->
            <div class="bg-white rounded-2xl border border-[hsl(30_25%_86%)] shadow-soft p-4">
                <form method="GET" action="export_commandes" target="_blank" class="flex flex-wrap items-end gap-3">
                    <div>
                        <label class="block text-xs font-medium text-[hsl(25_15%_42%)] mb-1">Du (optionnel)</label>
                        <input type="date" name="date_debut" class="rounded-lg border border-[hsl(30_25%_86%)] px-3 py-1.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[hsl(25_15%_42%)] mb-1">Au (optionnel)</label>
                        <input type="date" name="date_fin" class="rounded-lg border border-[hsl(30_25%_86%)] px-3 py-1.5 text-sm">
                    </div>
                    <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-[hsl(14_72%_46%)] px-4 py-2 text-sm font-medium text-white hover:bg-[hsl(14_72%_40%)] transition-colors">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        Exporter en CSV
                    </button>
                    <p class="text-xs text-[hsl(25_15%_42%)] w-full sm:w-auto">Laissez les dates vides pour exporter toutes les commandes.</p>
                </form>
            </div>

            <!-- TABLEAU -->
            <div class="bg-white rounded-2xl border border-[hsl(30_25%_86%)] shadow-soft overflow-hidden">
                <div class="px-6 py-4 border-b border-[hsl(30_25%_86%)]">
                    <h3 class="font-semibold text-[hsl(20_30%_14%)]">Dernières commandes</h3>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-[hsl(36_50%_98%)] text-[hsl(25_15%_42%)]">
                            <tr>
                                <th class="px-4 py-3 text-left font-medium">N°</th>
                                <th class="px-4 py-3 text-left font-medium">Client</th>
                                <th class="px-4 py-3 text-left font-medium">Restaurant</th>
                                <th class="px-4 py-3 text-left font-medium">Total</th>
                                <th class="px-4 py-3 text-left font-medium">Statut</th>
                                <th class="px-4 py-3 text-left font-medium">Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[hsl(30_25%_86%)]">
                            <?php foreach ($commandes as $cmd): ?>
                            <tr class="hover:bg-[hsl(36_50%_98%)]/50">
                                <td class="px-4 py-3 font-medium">#<?php echo $cmd['id']; ?></td>
                                <td class="px-4 py-3"><?php echo htmlspecialchars($cmd['client_nom']); ?></td>
                                <td class="px-4 py-3 text-[hsl(25_15%_42%)]"><?php echo htmlspecialchars($cmd['resto_nom']); ?></td>
                                <td class="px-4 py-3 font-medium"><?php echo number_format($cmd['total'], 0, ',', ' '); ?> F</td>
                                <td class="px-4 py-3">
                                    <?php
                                    $badge_class = match($cmd['statut']) {
                                        'en_attente' => 'bg-red-100 text-red-700',
                                        'en_preparation' => 'bg-blue-100 text-blue-700',
                                        'en_route' => 'bg-purple-100 text-purple-700',
                                        'livree' => 'bg-green-100 text-green-700',
                                        'annulee' => 'bg-gray-100 text-gray-600',
                                        default => 'bg-gray-100 text-gray-600'
                                    };
                                    $label = match($cmd['statut']) {
                                        'en_attente' => 'Reçue',
                                        'en_preparation' => 'Préparation',
                                        'en_route' => 'Livraison',
                                        'livree' => 'Livrée',
                                        'annulee' => 'Annulée',
                                        default => $cmd['statut']
                                    };
                                    ?>
                                    <span class="inline-flex px-2 py-1 text-xs font-medium <?php echo $badge_class; ?> rounded-full"><?php echo $label; ?></span>
                                </td>
                                <td class="px-4 py-3 text-[hsl(25_15%_42%)]"><?php echo date('d/m/Y H:i', strtotime($cmd['created_at'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <?php if (empty($commandes)): ?>
                <div class="text-center py-12 text-[hsl(25_15%_42%)]">
                    <svg class="h-12 w-12 mx-auto mb-4 text-[hsl(30_25%_86%)]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                    Aucune commande
                </div>
                <?php endif; ?>
            </div>
            
        </div>
    </main>
</div>

<?php require_once '../includes/footer.php'; ?>

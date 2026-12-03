<?php
/**
 * PROFIL CLIENT - Mes informations, historique des commandes, suppression du compte
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/fonctions.php';

// Vérifier connexion client
if (empty($_SESSION['id']) || $_SESSION['role'] !== 'client') {
    $_SESSION['redirect_after_login'] = 'profil_client.php';
    header('Location: connexion.php');
    exit();
}

$client_id = (int) $_SESSION['id'];
$message = '';
$erreur = '';

// Connexion BDD
$client = null;
$commandes = [];
$total_commandes = 0;
$commandes_en_cours = [];
$commandes_livrees = [];

try {
    $pdo = getDB();

    // ─── Modifier mes informations ───────────────────────────────────────────
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'modifier_infos') {
        $prenom    = trim($_POST['prenom'] ?? '');
        $nom       = trim($_POST['nom'] ?? '');
        $telephone = trim($_POST['telephone'] ?? '');
        $adresse   = trim($_POST['adresse'] ?? '');
        $quartier  = trim($_POST['quartier'] ?? '');

        if (!verifierTokenCSRF($_POST['csrf_token'] ?? '')) {
            $erreur = "Erreur de sécurité : session invalide. Veuillez réessayer.";
        } elseif ($prenom === '' || $nom === '') {
            $erreur = "Le prénom et le nom sont obligatoires.";
        } elseif (mb_strlen($prenom) > 100 || mb_strlen($nom) > 100) {
            $erreur = "Le prénom et le nom ne doivent pas dépasser 100 caractères.";
        } elseif ($telephone !== '' && !telephoneValide($telephone)) {
            $erreur = "Le numéro de téléphone n'est pas valide. Exemple : 77 123 45 67";
        } elseif (mb_strlen($adresse) > 255 || mb_strlen($quartier) > 50) {
            $erreur = "L'adresse ou le quartier est trop long.";
        } else {
            $stmt = $pdo->prepare("
                UPDATE utilisateurs
                SET prenom = ?, nom = ?, telephone = NULLIF(?, ''), adresse = NULLIF(?, ''), quartier = NULLIF(?, '')
                WHERE id = ? AND role = 'client'
            ");
            $stmt->execute([$prenom, $nom, $telephone, $adresse, $quartier, $client_id]);
            $_SESSION['prenom'] = $prenom;
            $_SESSION['nom']    = $nom;
            $message = "Vos informations ont été mises à jour.";
        }
    }

    // ─── Supprimer mon compte ────────────────────────────────────────────────
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'supprimer_compte') {
        if (!verifierTokenCSRF($_POST['csrf_token'] ?? '')) {
            $erreur = "Erreur de sécurité : session invalide. Veuillez réessayer.";
        } elseif (empty($_POST['confirmer'])) {
            $erreur = "Cochez la case pour confirmer la suppression de votre compte.";
        } else {
            $stmt = $pdo->prepare("SELECT email, password FROM utilisateurs WHERE id = ? AND role = 'client' LIMIT 1");
            $stmt->execute([$client_id]);
            $compte = $stmt->fetch(PDO::FETCH_ASSOC);

            $stmt = $pdo->prepare("SELECT COUNT(*) FROM commandes WHERE client_id = ? AND statut NOT IN ('livree', 'annulee')");
            $stmt->execute([$client_id]);
            $nbEnCours = (int) $stmt->fetchColumn();

            if (!$compte || !password_verify($_POST['mot_de_passe'] ?? '', $compte['password'])) {
                $erreur = "Mot de passe incorrect : votre compte n'a pas été supprimé.";
            } elseif ($nbEnCours > 0) {
                $erreur = "Vous avez une commande en cours : vous pourrez supprimer votre compte une fois qu'elle sera livrée ou annulée.";
            } else {
                supprimerCompteClient($pdo, $client_id, $compte['email']);

                // Déconnexion complète
                $_SESSION = [];
                if (isset($_COOKIE[session_name()])) {
                    setcookie(session_name(), '', time() - 3600, '/');
                }
                session_destroy();
                header('Location: connexion.php?compte_supprime=1');
                exit();
            }
        }
    }

    // Informations du compte (la base fait foi, pas la session)
    $stmt = $pdo->prepare("SELECT prenom, nom, email, telephone, adresse, quartier FROM utilisateurs WHERE id = ? AND role = 'client' LIMIT 1");
    $stmt->execute([$client_id]);
    $client = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$client) {
        // Compte introuvable (supprimé entre-temps) : on déconnecte
        header('Location: deconnexion.php');
        exit();
    }

    // Commandes passées avec ce compte uniquement. On ne rattache plus les commandes
    // passées sans compte en comparant l'adresse email : l'email d'un compte n'est jamais
    // vérifié, n'importe qui aurait pu voir les commandes d'une autre personne.
    $stmt = $pdo->prepare("
        SELECT c.*, r.nom as restaurant_nom, r.logo AS photo_logo
        FROM commandes c
        LEFT JOIN restaurants r ON c.restaurant_id = r.id
        WHERE c.client_id = ?
        ORDER BY c.created_at DESC
    ");
    $stmt->execute([$client_id]);
    $commandes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Statistiques
    $total_commandes = count($commandes);
    $commandes_en_cours = array_filter($commandes, fn($c) => !in_array($c['statut'], ['livree', 'annulee']));
    $commandes_livrees  = array_filter($commandes, fn($c) => $c['statut'] === 'livree');

} catch (PDOException $e) {
    $erreur = messageErreurBDD($e, 'profil_client.php');
}

$client_nom   = trim(($client['prenom'] ?? $_SESSION['prenom'] ?? '') . ' ' . ($client['nom'] ?? $_SESSION['nom'] ?? ''));
$client_email = $client['email'] ?? $_SESSION['email'] ?? '';

// Fonction pour le badge de statut
function getStatutBadge($statut) {
    $badges = [
        'en_attente' => ['⏳', 'En attente', 'bg-yellow-100 text-yellow-800'],
        'confirmee' => ['✅', 'Confirmée', 'bg-blue-100 text-blue-800'],
        'en_preparation' => ['👨‍🍳', 'En préparation', 'bg-orange-100 text-orange-800'],
        'en_route' => ['🛵', 'En route', 'bg-purple-100 text-purple-800'],
        'livree' => ['🎉', 'Livrée', 'bg-green-100 text-green-800'],
        'annulee' => ['❌', 'Annulée', 'bg-red-100 text-red-800'],
    ];
    return $badges[$statut] ?? ['❓', $statut, 'bg-gray-100 text-gray-800'];
}

$champ = 'w-full rounded-xl border border-[hsl(30_25%_86%)] px-4 py-2 focus:border-[hsl(14_72%_46%)] focus:outline-none';

$pageTitle = 'Mon Profil - Mes Commandes';
$pageNoIndex = true;
require_once 'includes/header.php';
?>

<section class="bg-gradient-warm py-12">
    <div class="container mx-auto px-4 max-w-4xl">
        <div class="flex items-center gap-4">
            <div class="h-16 w-16 rounded-full bg-white/20 flex items-center justify-center text-3xl">
                👤
            </div>
            <div class="text-white">
                <h1 class="font-display text-2xl font-bold"><?php echo htmlspecialchars($client_nom); ?></h1>
                <p class="text-white/80"><?php echo htmlspecialchars($client_email); ?></p>
            </div>
        </div>
    </div>
</section>

<section class="container mx-auto px-4 max-w-4xl py-8">

    <?php if ($message): ?>
    <div class="mb-6 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-green-700"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    <?php if ($erreur): ?>
    <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-red-700"><?php echo htmlspecialchars($erreur); ?></div>
    <?php endif; ?>

    <!-- Statistiques -->
    <div class="grid grid-cols-3 gap-3 mb-8">
        <div class="bg-white rounded-xl p-3 shadow-sm border border-[hsl(30_25%_86%)] text-center">
            <div class="text-2xl font-bold text-[hsl(14_72%_46%)]"><?php echo $total_commandes; ?></div>
            <div class="text-xs text-[hsl(25_15%_42%)] mt-0.5 leading-tight">Total</div>
        </div>
        <div class="bg-white rounded-xl p-3 shadow-sm border border-[hsl(30_25%_86%)] text-center">
            <div class="text-2xl font-bold text-orange-600"><?php echo count($commandes_en_cours); ?></div>
            <div class="text-xs text-[hsl(25_15%_42%)] mt-0.5 leading-tight">En cours</div>
        </div>
        <div class="bg-white rounded-xl p-3 shadow-sm border border-[hsl(30_25%_86%)] text-center">
            <div class="text-2xl font-bold text-green-600"><?php echo count($commandes_livrees); ?></div>
            <div class="text-xs text-[hsl(25_15%_42%)] mt-0.5 leading-tight">Livrées</div>
        </div>
    </div>

    <!-- Liste des commandes -->
    <div class="bg-white rounded-2xl shadow-soft border border-[hsl(30_25%_86%)] overflow-hidden">
        <div class="p-6 border-b border-[hsl(30_25%_86%)] bg-gradient-to-r from-[hsl(14_72%_46%)]/5 to-transparent">
            <h2 class="font-display text-xl font-bold text-[hsl(20_30%_14%)] flex items-center gap-2">
                📋 Mes commandes
                <span class="text-sm font-normal text-[hsl(25_15%_42%)]">(<?php echo $total_commandes; ?>)</span>
            </h2>
            <p class="text-sm text-[hsl(25_15%_42%)] mt-1">
                Retrouvez ici toutes vos commandes avec leur date, code et statut
            </p>
        </div>

        <?php if (empty($commandes)): ?>
        <div class="p-8 text-center">
            <div class="text-6xl mb-4">🛒</div>
            <p class="text-[hsl(25_15%_42%)] mb-4">Vous n'avez pas encore passé de commande avec ce compte</p>
            <a href="plats.php" class="inline-block bg-[hsl(14_72%_46%)] text-white px-6 py-2 rounded-xl hover:bg-[hsl(14_72%_40%)]">
                Commander maintenant
            </a>
            <p class="mt-4 text-xs text-[hsl(25_15%_42%)]">Une commande passée sans compte ? Retrouvez-la avec son code sur la page <a href="suivi.php" class="font-medium text-[hsl(14_72%_46%)] hover:underline">Suivre ma commande</a>.</p>
        </div>
        <?php else: ?>
        <div class="divide-y divide-[hsl(30_25%_86%)]">
            <?php foreach ($commandes as $commande):
                $badge = getStatutBadge($commande['statut']);
                $date = date('d/m/Y à H:i', strtotime($commande['created_at']));
                $numero = $commande['numero'] ?? $commande['numero_tracking'] ?? 'N/A';
            ?>
            <div class="p-4 hover:bg-[hsl(36_50%_98%)] transition-colors">
                <div class="flex items-start gap-4">
                    <!-- Logo restaurant -->
                    <div class="h-12 w-12 rounded-xl bg-gray-100 flex-shrink-0 overflow-hidden">
                        <?php if (!empty($commande['photo_logo'])): ?>
                        <img src="<?php echo htmlspecialchars(urlImage($commande['photo_logo'], 'logo')); ?>"
                             alt="" class="h-full w-full object-cover">
                        <?php else: ?>
                        <div class="h-full w-full flex items-center justify-center text-xl">🍽️</div>
                        <?php endif; ?>
                    </div>

                    <!-- Info commande -->
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 mb-2">
                            <span class="font-bold text-[hsl(20_30%_14%)]">
                                <?php echo htmlspecialchars($commande['restaurant_nom'] ?? 'Restaurant'); ?>
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-xs font-medium <?php echo $badge[2]; ?>">
                                <?php echo $badge[0] . ' ' . $badge[1]; ?>
                            </span>
                        </div>

                        <div class="text-sm space-y-1.5">
                            <div class="flex items-center gap-2 text-[hsl(25_15%_42%)]">
                                <span>📅</span>
                                <span><?php echo $date; ?></span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span>🏷️</span>
                                <span class="font-mono text-[hsl(14_72%_46%)] font-bold text-base">
                                    <?php echo htmlspecialchars($numero); ?>
                                </span>
                            </div>
                            <div class="flex items-center gap-2 text-[hsl(25_15%_42%)]">
                                <span>💰</span>
                                <span class="font-medium"><?php echo number_format($commande['total'], 0, ',', ' '); ?> FCFA</span>
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="flex flex-col gap-2">
                        <a href="suivi.php?code=<?php echo htmlspecialchars($numero); ?>"
                           class="text-xs bg-[hsl(14_72%_46%)] text-white px-3 py-1.5 rounded-lg hover:bg-[hsl(14_72%_40%)] text-center">
                            Suivre
                        </a>

                        <?php if ($commande['statut'] === 'livree'): ?>
                        <a href="suivi.php?code=<?php echo htmlspecialchars($numero); ?>#avis"
                           class="text-xs border border-[hsl(30_25%_86%)] text-[hsl(20_30%_14%)] px-3 py-1.5 rounded-lg hover:bg-[hsl(36_78%_92%)] text-center">
                            ⭐ Avis
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Mes informations -->
    <div id="infos" class="mt-8 bg-white rounded-2xl shadow-soft border border-[hsl(30_25%_86%)] p-6">
        <h2 class="font-display text-xl font-bold text-[hsl(20_30%_14%)]">👤 Mes informations</h2>
        <p class="text-sm text-[hsl(25_15%_42%)] mt-1">Votre téléphone, votre adresse et votre quartier remplissent automatiquement vos prochaines commandes.</p>

        <form method="POST" action="profil_client.php#infos" class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
            <?php echo champTokenCSRF(); ?>
            <input type="hidden" name="action" value="modifier_infos">

            <div>
                <label for="prenom" class="block text-sm font-medium text-[hsl(20_30%_14%)] mb-1">Prénom <span class="text-red-500">*</span></label>
                <input type="text" id="prenom" name="prenom" required maxlength="100" value="<?php echo htmlspecialchars($client['prenom'] ?? ''); ?>" class="<?php echo $champ; ?>">
            </div>
            <div>
                <label for="nom" class="block text-sm font-medium text-[hsl(20_30%_14%)] mb-1">Nom <span class="text-red-500">*</span></label>
                <input type="text" id="nom" name="nom" required maxlength="100" value="<?php echo htmlspecialchars($client['nom'] ?? ''); ?>" class="<?php echo $champ; ?>">
            </div>
            <div>
                <label for="telephone" class="block text-sm font-medium text-[hsl(20_30%_14%)] mb-1">Téléphone</label>
                <input type="tel" id="telephone" name="telephone" maxlength="20" pattern="[\d\s\-\+]{7,17}" title="Entrez un numéro valide (ex: 77 123 45 67)" placeholder="77 000 00 00" value="<?php echo htmlspecialchars($client['telephone'] ?? ''); ?>" class="<?php echo $champ; ?>">
            </div>
            <div>
                <label for="quartier" class="block text-sm font-medium text-[hsl(20_30%_14%)] mb-1">Quartier</label>
                <input type="text" id="quartier" name="quartier" maxlength="50" placeholder="Médina, Léona…" value="<?php echo htmlspecialchars($client['quartier'] ?? ''); ?>" class="<?php echo $champ; ?>">
            </div>
            <div class="sm:col-span-2">
                <label for="adresse" class="block text-sm font-medium text-[hsl(20_30%_14%)] mb-1">Adresse de livraison</label>
                <input type="text" id="adresse" name="adresse" maxlength="255" placeholder="Rue, repère (près de la mosquée, du marché…)" value="<?php echo htmlspecialchars($client['adresse'] ?? ''); ?>" class="<?php echo $champ; ?>">
            </div>
            <div class="sm:col-span-2 flex flex-wrap items-center justify-between gap-3">
                <a href="changer_mdp.php" class="text-sm text-[hsl(14_72%_46%)] hover:underline">🔒 Changer mon email ou mon mot de passe</a>
                <button type="submit" class="rounded-xl bg-[hsl(14_72%_46%)] px-5 py-2 font-medium text-white hover:bg-[hsl(14_72%_40%)] transition-colors">
                    Enregistrer
                </button>
            </div>
        </form>
    </div>

    <!-- Actions rapides -->
    <div class="mt-6 flex gap-4">
        <a href="changer_mdp.php" class="flex-1 bg-white rounded-xl p-4 border border-[hsl(30_25%_86%)] hover:border-[hsl(14_72%_46%)] transition-colors text-center">
            <div class="text-2xl mb-1">🔒</div>
            <div class="text-sm font-medium">Changer mot de passe</div>
        </a>
        <a href="plats.php" class="flex-1 bg-white rounded-xl p-4 border border-[hsl(30_25%_86%)] hover:border-[hsl(14_72%_46%)] transition-colors text-center">
            <div class="text-2xl mb-1">🛒</div>
            <div class="text-sm font-medium">Nouvelle commande</div>
        </a>
    </div>

    <!-- Supprimer mon compte -->
    <div id="supprimer" class="mt-10 rounded-2xl border border-red-200 bg-red-50/50 p-6">
        <h2 class="font-display text-xl font-bold text-red-700">Supprimer mon compte</h2>
        <ul class="mt-3 list-disc space-y-1 pl-5 text-sm text-[hsl(25_15%_42%)]">
            <li>Votre compte et vos informations personnelles seront effacés définitivement.</li>
            <li>Vos commandes passées restent chez les restaurants pour leur comptabilité, mais sans votre nom, votre téléphone ni votre adresse.</li>
            <li>Vos avis restent publiés, sans votre prénom.</li>
        </ul>

        <?php if (count($commandes_en_cours) > 0): ?>
        <p class="mt-4 text-sm font-medium text-red-700">Vous avez une commande en cours : vous pourrez supprimer votre compte une fois qu'elle sera livrée ou annulée.</p>
        <?php else: ?>
        <form method="POST" action="profil_client.php#supprimer" class="mt-5 space-y-3" onsubmit="return confirm('Supprimer définitivement votre compte ? Cette action est irréversible.');">
            <?php echo champTokenCSRF(); ?>
            <input type="hidden" name="action" value="supprimer_compte">
            <div class="max-w-sm">
                <label for="mdp-suppression" class="block text-sm font-medium text-[hsl(20_30%_14%)] mb-1">Votre mot de passe</label>
                <input type="password" id="mdp-suppression" name="mot_de_passe" required autocomplete="current-password" class="<?php echo $champ; ?>">
            </div>
            <label class="flex items-start gap-2 text-sm text-[hsl(20_30%_14%)]">
                <input type="checkbox" name="confirmer" value="1" required class="mt-1 h-4 w-4">
                Je comprends que la suppression de mon compte est définitive.
            </label>
            <button type="submit" class="rounded-xl bg-red-600 px-5 py-2 font-medium text-white hover:bg-red-700 transition-colors">
                Supprimer définitivement mon compte
            </button>
        </form>
        <?php endif; ?>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>

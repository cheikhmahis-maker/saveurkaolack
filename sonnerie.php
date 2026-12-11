<?php
/**
 * SONNERIE - Le restaurant relie son téléphone Android à l'application gratuite « ntfy » :
 * à chaque commande, le téléphone sonne sans arrêt jusqu'à ce qu'il balaie la notification,
 * même site fermé et écran verrouillé (il faut internet sur le téléphone).
 * Envoi : envoyerSonnerie() dans includes/notifications.php
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/fonctions.php';
require_once 'includes/notifications.php';

if (empty($_SESSION['id']) || ($_SESSION['role'] ?? '') !== 'restaurant') {
    header('Location: connexion');
    exit();
}

$erreur = '';
$succes = '';

try {
    $pdo = getDB();
    assurerSchemaSonnerie($pdo);

    $stmt = $pdo->prepare("SELECT * FROM restaurants WHERE utilisateur_id = ? LIMIT 1");
    $stmt->execute([$_SESSION['id']]);
    $restaurant = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$restaurant) {
        header('Location: dashboard_resto');
        exit();
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        $retour = 'sonnerie';

        if (!verifierTokenCSRF($_POST['csrf_token'] ?? '')) {
            $_SESSION['sonnerie_message'] = ['erreur', "Erreur de sécurité : la page a expiré. Réessayez."];
        } elseif ($action === 'activer') {
            if (empty($restaurant['ntfy_topic'])) {
                $pdo->prepare("UPDATE restaurants SET ntfy_topic = ? WHERE id = ? AND ntfy_topic IS NULL")
                    ->execute([nouveauSujetSonnerie(), $restaurant['id']]);
            }
            $retour = 'sonnerie#etapes';
        } elseif ($action === 'tester') {
            if (empty($restaurant['ntfy_topic'])) {
                $_SESSION['sonnerie_message'] = ['erreur', "Activez d'abord la sonnerie."];
            } elseif (!actionAutorisee($pdo, 'test_sonnerie', 'resto' . (int) $restaurant['id'], 10, 60)) {
                $_SESSION['sonnerie_message'] = ['erreur', "Trop d'essais. Réessayez dans une heure."];
            } elseif (envoyerSonnerie($restaurant, 'Test de sonnerie', 'Ça marche ! Balayez cette notification pour arrêter la sonnerie.')) {
                $_SESSION['sonnerie_message'] = ['succes', "Test envoyé ! Votre téléphone doit sonner dans quelques secondes. Balayez la notification pour l'arrêter."];
            } else {
                $_SESSION['sonnerie_message'] = ['erreur', "Le test n'est pas parti. Réessayez dans une minute."];
            }
            $retour = 'sonnerie#tester';
        } elseif ($action === 'desactiver') {
            $pdo->prepare("UPDATE restaurants SET ntfy_topic = NULL WHERE id = ?")->execute([$restaurant['id']]);
            $_SESSION['sonnerie_message'] = ['succes', "Sonnerie désactivée : votre téléphone ne sonnera plus pour les commandes."];
        }

        // Recharger la page en GET : un rafraîchissement ne renvoie pas le formulaire
        header('Location: ' . $retour);
        exit();
    }
} catch (PDOException $e) {
    $erreur = messageErreurBDD($e, 'sonnerie.php');
    $restaurant = $restaurant ?? null;
}

if (!empty($_SESSION['sonnerie_message'])) {
    [$type, $texte] = $_SESSION['sonnerie_message'];
    unset($_SESSION['sonnerie_message']);
    if ($type === 'succes') {
        $succes = $texte;
    } else {
        $erreur = $texte;
    }
}

$sujet   = (string) ($restaurant['ntfy_topic'] ?? '');
$active  = $sujet !== '';
$agent   = $_SERVER['HTTP_USER_AGENT'] ?? '';
$surIphone   = (bool) preg_match('/iPhone|iPad|iPod/i', $agent);
$surAndroid  = (bool) preg_match('/Android/i', $agent);

$pageTitle = 'Sonnerie des commandes';
require_once 'includes/header.php';
?>

<section class="container mx-auto px-4 max-w-xl py-8 pb-24 lg:pb-8">
    <div class="mb-6">
        <a href="dashboard_resto" class="text-sm text-[hsl(25_15%_42%)] hover:text-[hsl(14_72%_46%)]">← Retour au dashboard</a>
    </div>

    <div class="text-center mb-6">
        <div class="mx-auto h-16 w-16 rounded-full bg-[hsl(14_72%_46%)]/10 flex items-center justify-center mb-4 text-3xl">🔔</div>
        <h1 class="font-display text-2xl font-bold text-[hsl(20_30%_14%)]">Sonnerie des commandes</h1>
        <p class="mt-2 text-[hsl(25_15%_42%)]">
            Quand un client commande, votre téléphone <strong>sonne sans arrêt</strong> jusqu'à ce que vous l'arrêtiez,
            même si le site est fermé et l'écran verrouillé. C'est gratuit. Il faut juste internet sur le téléphone.
        </p>
    </div>

    <?php if ($erreur): ?>
    <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-red-700"><?php echo htmlspecialchars($erreur); ?></div>
    <?php endif; ?>
    <?php if ($succes): ?>
    <div class="mb-4 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-green-700"><?php echo htmlspecialchars($succes); ?></div>
    <?php endif; ?>

    <?php if ($restaurant && !$active): ?>
    <div class="rounded-2xl bg-[hsl(36_50%_98%)] border border-[hsl(30_25%_86%)] p-6 shadow-soft text-center">
        <p class="text-[hsl(20_30%_14%)] mb-4">Ça prend 2 minutes, sur le téléphone qui doit sonner (Android).</p>
        <form method="POST">
            <?php echo champTokenCSRF(); ?>
            <input type="hidden" name="action" value="activer">
            <button type="submit" class="w-full rounded-xl bg-[hsl(14_72%_46%)] px-6 py-3 text-white font-semibold hover:bg-[hsl(14_72%_40%)] transition-colors">
                🔔 Activer la sonnerie
            </button>
        </form>
    </div>
    <?php elseif ($restaurant): ?>

    <?php if (!$surAndroid): ?>
    <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
        <?php if ($surIphone): ?>
            <strong>Vous êtes sur un iPhone :</strong> l'application ntfy existe aussi sur l'App Store, mais sur iPhone elle sonne <strong>une seule fois</strong> (pas sans arrêt). La sonnerie continue marche sur les téléphones <strong>Android</strong>.
        <?php else: ?>
            <strong>Faites ces étapes sur le téléphone qui doit sonner :</strong> ouvrez Saveur Kaolack sur ce téléphone, connectez-vous, puis allez dans <strong>Sonnerie</strong> depuis votre tableau de bord.
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <div id="etapes" class="scroll-mt-24 space-y-4">
        <!-- Étape 1 -->
        <div class="rounded-2xl bg-[hsl(36_50%_98%)] border border-[hsl(30_25%_86%)] p-5 shadow-soft">
            <div class="flex items-center gap-3 mb-2">
                <span class="h-8 w-8 shrink-0 rounded-full bg-[hsl(14_72%_46%)] text-white font-bold flex items-center justify-center">1</span>
                <h2 class="font-semibold text-[hsl(20_30%_14%)]">Installez l'application gratuite « ntfy »</h2>
            </div>
            <a href="https://play.google.com/store/apps/details?id=io.heckel.ntfy" target="_blank" rel="noopener"
               class="mt-2 block w-full rounded-xl border border-[hsl(14_72%_46%)] px-4 py-3 text-center font-semibold text-[hsl(14_72%_46%)] hover:bg-[hsl(14_72%_46%)]/5 transition-colors">
                Télécharger ntfy sur Google Play
            </a>
        </div>

        <!-- Étape 2 -->
        <div class="rounded-2xl bg-[hsl(36_50%_98%)] border border-[hsl(30_25%_86%)] p-5 shadow-soft">
            <div class="flex items-center gap-3 mb-2">
                <span class="h-8 w-8 shrink-0 rounded-full bg-[hsl(14_72%_46%)] text-white font-bold flex items-center justify-center">2</span>
                <h2 class="font-semibold text-[hsl(20_30%_14%)]">Reliez votre téléphone</h2>
            </div>
            <a href="<?php echo htmlspecialchars(lienAbonnementSonnerie($sujet)); ?>"
               class="mt-2 block w-full rounded-xl bg-[hsl(14_72%_46%)] px-4 py-3 text-center font-semibold text-white hover:bg-[hsl(14_72%_40%)] transition-colors">
                📲 Relier ce téléphone
            </a>
            <p class="mt-2 text-sm text-[hsl(25_15%_42%)]">L'application s'ouvre sur « Commandes Saveur Kaolack » : c'est relié.</p>
            <details class="mt-3 text-sm text-[hsl(25_15%_42%)]">
                <summary class="cursor-pointer font-medium text-[hsl(14_72%_46%)]">Le bouton ne marche pas ?</summary>
                <p class="mt-2">Dans ntfy, appuyez sur le <strong>+</strong> en bas à droite, tapez ce code, puis appuyez sur <strong>« Abonner »</strong> :</p>
                <div class="mt-2 flex items-center gap-2">
                    <code id="code-sonnerie" class="min-w-0 flex-1 break-all rounded-lg border border-[hsl(30_25%_86%)] bg-white px-3 py-2 font-mono text-[hsl(20_30%_14%)]"><?php echo htmlspecialchars($sujet); ?></code>
                    <button type="button" id="copier-code" class="shrink-0 rounded-lg border border-[hsl(30_25%_86%)] px-3 py-2 font-medium text-[hsl(20_30%_14%)] hover:bg-[hsl(36_30%_92%)]">Copier</button>
                </div>
                <p class="mt-2">Gardez ce code pour vous : il relie votre téléphone à vos commandes.</p>
            </details>
        </div>

        <!-- Étape 3 -->
        <div class="rounded-2xl bg-[hsl(36_50%_98%)] border border-[hsl(30_25%_86%)] p-5 shadow-soft">
            <div class="flex items-center gap-3 mb-2">
                <span class="h-8 w-8 shrink-0 rounded-full bg-[hsl(14_72%_46%)] text-white font-bold flex items-center justify-center">3</span>
                <h2 class="font-semibold text-[hsl(20_30%_14%)]">Faites-le sonner sans arrêt</h2>
            </div>
            <p class="text-sm text-[hsl(25_15%_42%)] mb-2">À régler une seule fois, dans l'application ntfy :</p>
            <ol class="list-decimal space-y-2 pl-5 text-sm text-[hsl(20_30%_14%)]">
                <li>Sur l'écran d'accueil de ntfy, appuyez sur <strong>⋮</strong> (en haut à droite) → <strong>« Paramètres »</strong> → activez <strong>« Conserver les notifications avec une priorité maximale »</strong>.</li>
                <li>Revenez en arrière, ouvrez <strong>« Commandes Saveur Kaolack »</strong> → <strong>⋮</strong> → <strong>« Activer la livraison instantanée »</strong> (les commandes arrivent tout de suite, même téléphone en veille).</li>
                <li>Si un bandeau parle de la <strong>batterie</strong>, appuyez sur <strong>« Résoudre maintenant »</strong>.</li>
            </ol>
            <p class="mt-3 text-sm text-[hsl(25_15%_42%)]">Mettez le téléphone en mode <strong>sonnerie</strong>, pas en silencieux.</p>
        </div>

        <!-- Étape 4 -->
        <div id="tester" class="scroll-mt-24 rounded-2xl bg-[hsl(36_50%_98%)] border border-[hsl(30_25%_86%)] p-5 shadow-soft">
            <div class="flex items-center gap-3 mb-2">
                <span class="h-8 w-8 shrink-0 rounded-full bg-[hsl(14_72%_46%)] text-white font-bold flex items-center justify-center">4</span>
                <h2 class="font-semibold text-[hsl(20_30%_14%)]">Testez</h2>
            </div>
            <form method="POST">
                <?php echo champTokenCSRF(); ?>
                <input type="hidden" name="action" value="tester">
                <button type="submit" class="mt-2 w-full rounded-xl bg-[hsl(14_72%_46%)] px-4 py-3 font-semibold text-white hover:bg-[hsl(14_72%_40%)] transition-colors">
                    🔔 Tester la sonnerie
                </button>
            </form>
            <p class="mt-2 text-sm text-[hsl(25_15%_42%)]">Le téléphone doit sonner sans arrêt. <strong>Pour arrêter : balayez la notification sur le côté.</strong></p>
        </div>

        <div class="rounded-2xl border border-green-200 bg-green-50 p-5 text-sm text-green-800">
            <strong>Quand une commande arrive :</strong> le téléphone sonne → balayez la notification pour arrêter → ouvrez vos commandes sur le site et validez-la.
        </div>

        <form method="POST" class="pt-2 text-center" onsubmit="return confirm('Désactiver la sonnerie ? Votre téléphone ne sonnera plus pour les commandes.');">
            <?php echo champTokenCSRF(); ?>
            <input type="hidden" name="action" value="desactiver">
            <button type="submit" class="text-sm text-red-600 hover:underline">Désactiver la sonnerie</button>
            <p class="mt-1 text-xs text-[hsl(25_15%_42%)]">Nouveau téléphone ? Désactivez, puis réactivez : un nouveau code sera créé.</p>
        </form>
    </div>

    <script>
    (function () {
        const bouton = document.getElementById('copier-code');
        const code = document.getElementById('code-sonnerie');
        if (!bouton || !code) return;
        bouton.addEventListener('click', function () {
            const texte = code.textContent.trim();
            const fini = function () { bouton.textContent = 'Copié ✓'; setTimeout(function () { bouton.textContent = 'Copier'; }, 2000); };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(texte).then(fini).catch(function () {});
            } else {
                const zone = document.createElement('textarea');
                zone.value = texte;
                document.body.appendChild(zone);
                zone.select();
                try { document.execCommand('copy'); fini(); } catch (e) {}
                zone.remove();
            }
        });
    })();
    </script>
    <?php endif; ?>
</section>

<?php require_once 'includes/footer.php'; ?>

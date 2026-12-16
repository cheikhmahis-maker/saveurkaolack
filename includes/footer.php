    <?php $waLien = lienWhatsApp(); // conversation WhatsApp avec le numéro du site ?>
    <footer class="border-t border-[hsl(30_25%_86%)]/60 bg-[hsl(36_78%_92%)]/30">
        <div class="container mx-auto px-4 max-w-7xl grid grid-cols-1 gap-8 py-12 md:grid-cols-4">
            <div>
                <div class="flex items-center gap-2">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-warm">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-[hsl(38_60%_97%)]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 2a9 9 0 00-9 9v1a3 3 0 003 3h12a3 3 0 003-3v-1a9 9 0 00-9-9zM12 2v6m0 0l-3-3m3 3l3-3" />
                        </svg>
                    </div>
                    <div class="font-display text-lg font-bold text-[hsl(20_30%_14%)]">Saveur Kaolack</div>
                </div>
                <p class="mt-3 text-sm text-[hsl(25_15%_42%)]">
                    La saveur du Saloum, à portée de clic.
                </p>
            </div>
            <div>
                <div class="mb-3 text-sm font-semibold text-[hsl(20_30%_14%)]">Découvrir</div>
                <ul class="space-y-2 text-sm text-[hsl(25_15%_42%)]">
                    <li><a href="<?php echo BASE_URL; ?>restaurants" class="hover:text-[hsl(20_30%_14%)] transition-colors">Restaurants</a></li>
                    <li><a href="<?php echo BASE_URL; ?>plats" class="hover:text-[hsl(20_30%_14%)] transition-colors">Plats populaires</a></li>
                    <li><a href="<?php echo BASE_URL; ?>suivi" class="hover:text-[hsl(20_30%_14%)] transition-colors">Suivre une commande</a></li>
                    <li class="hidden" data-installer-app><button type="button" class="font-semibold text-[hsl(14_72%_46%)] hover:text-[hsl(20_30%_14%)] transition-colors">📲 Installer l'application</button></li>
                </ul>
            </div>
            <div>
                <div class="mb-3 text-sm font-semibold text-[hsl(20_30%_14%)]">Pro</div>
                <ul class="space-y-2 text-sm text-[hsl(25_15%_42%)]">
                    <li><a href="<?php echo BASE_URL; ?>partenaire" class="hover:text-[hsl(20_30%_14%)] transition-colors">Devenir partenaire</a></li>
                    <li><a href="<?php echo BASE_URL; ?>connexion" class="hover:text-[hsl(20_30%_14%)] transition-colors">Espace restaurant</a></li>
                </ul>
            </div>
            <div>
                <div class="mb-3 text-sm font-semibold text-[hsl(20_30%_14%)]">Contact</div>
                <ul class="space-y-2 text-sm text-[hsl(25_15%_42%)]">
                    <li>Kaolack, Sénégal</li>
                    <li><a href="tel:<?php echo htmlspecialchars(formatTelLien(SITE_TEL)); ?>" class="hover:text-[hsl(20_30%_14%)] transition-colors"><?php echo htmlspecialchars(SITE_TEL); ?></a></li>
                    <?php // sur tablette la colonne est étroite : l'adresse peut passer à la ligne avant le « @ » ?>
                    <li><a href="mailto:<?php echo htmlspecialchars(SITE_EMAIL); ?>" class="break-words hover:text-[hsl(20_30%_14%)] transition-colors"><?php echo str_replace('@', '<wbr>@', htmlspecialchars(SITE_EMAIL)); ?></a></li>
                    <li><a href="<?php echo htmlspecialchars($waLien); ?>" target="_blank" rel="noopener" class="hover:text-[hsl(20_30%_14%)] transition-colors">Écrire sur WhatsApp</a></li>
                </ul>
            </div>
        </div>
        <div class="border-t border-[hsl(30_25%_86%)]/60 py-5 text-center text-xs text-[hsl(25_15%_42%)]">
            <nav class="mb-2 flex flex-wrap justify-center gap-x-4 gap-y-1" aria-label="Informations légales">
                <a href="<?php echo BASE_URL; ?>mentions_legales" class="hover:text-[hsl(20_30%_14%)] transition-colors">Mentions légales</a>
                <a href="<?php echo BASE_URL; ?>conditions_utilisation" class="hover:text-[hsl(20_30%_14%)] transition-colors">Conditions d'utilisation</a>
                <a href="<?php echo BASE_URL; ?>confidentialite" class="hover:text-[hsl(20_30%_14%)] transition-colors">Confidentialité</a>
            </nav>
            &copy; <?php echo date('Y'); ?> Saveur Kaolack — Fait avec amour au Saloum.
        </div>
    </footer>
    
    <!-- Bouton WhatsApp flottant (masqué sur les tableaux de bord resto/admin, et quand la page
         propose déjà d'écrire au restaurant sur WhatsApp) -->
    <?php if (empty($isDashboardPage) && empty($masquerBulles)):
        // Placé au-dessus de la bulle du chat quand celle-ci est affichée, et au-dessus
        // de la barre « Commander » du panier et de la commande sur mobile
        $barreBasMobile = in_array(fichierPageActuelle(), ['panier.php', 'checkout.php'], true);
        $positionWa = CHATBOT_ACTIF
            ? ($barreBasMobile ? 'bottom-40 lg:bottom-20' : 'bottom-20')
            : ($barreBasMobile ? 'bottom-24 lg:bottom-4' : 'bottom-4');
    ?>
    <a href="<?php echo htmlspecialchars($waLien); ?>" target="_blank" rel="noopener"
       aria-label="Nous écrire sur WhatsApp" title="Nous écrire sur WhatsApp"
       class="fixed right-4 <?php echo $positionWa; ?> z-40 flex h-14 w-14 items-center justify-center rounded-full bg-[#25D366] text-white shadow-lg transition-transform hover:scale-105">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
        </svg>
    </a>
    <?php endif; ?>

    <!-- Assistant Virtuel (masqué sur les tableaux de bord resto/admin : cache la barre de navigation mobile) -->
    <?php if (empty($isDashboardPage) && CHATBOT_ACTIF): ?>
    <script src="<?php echo BASE_URL; ?>assets/js/chatbot.min.js?v=<?php echo (int) @filemtime(__DIR__ . '/../assets/js/chatbot.min.js'); ?>"></script>
    <?php endif; ?>

    <?php include __DIR__ . '/installer_app.php'; // bouton « Installer l'application » ?>
</body>
</html>

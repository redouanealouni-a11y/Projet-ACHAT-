<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'Gestion de Caisse Régie - YAMO' ?></title>
    
    <!-- CSS Framework et externes -->
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    
    <!-- CSS personnalisés -->
    <link rel="stylesheet" href="refactor/phase2/frontend/styles/main.css">
    
    <!-- JavaScript externes -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
</head>
<body class="bg-gray-100">
    <div id="app" class="min-h-screen">
        <!-- Navigation principale -->
        <?php include 'components/navigation/sidebar.php'; ?>
        
        <!-- Contenu principal -->
        <main id="main-content" class="transition-all duration-300">
            <?= $content ?? '' ?>
        </main>
        
        <!-- Modals globales -->
        <?php include 'components/modals/global-modals.php'; ?>
        
        <!-- Notifications -->
        <div id="notifications-container" class="fixed top-4 right-4 z-50"></div>
    </div>
    
    <!-- JavaScript principal -->
    <script src="refactor/phase2/frontend/js/main.js"></script>
    
    <!-- Scripts spécifiques à la page -->
    <?= $scripts ?? '' ?>
</body>
</html>

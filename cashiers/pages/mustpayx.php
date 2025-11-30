<?php
error_reporting(E_ERROR | E_PARSE);
<<<<<<< HEAD
include(__dir__ . '../../link.php');
=======
include('../../link.php');
>>>>>>> 4a77413c47ed591c1b1e674dfa619b9dcf8485bd
session_start();
if (!$_SESSION['valid_user']) {
  header("Location: login.php");
  exit;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
<<<<<<< HEAD
    <?php include(__dir__ . '../fragments/head.php'); ?>
</head>

<body class="bg-gray-50">
    <div class="flex min-h-screen">
        <?php include(__dir__ . '../fragments/sidebar.php'); ?>
=======
  <?php include('../fragments/head.php'); ?>
</head>

<body class="bg-gray-50">
  <div class="flex min-h-screen">
    <?php include('../fragments/sidebar.php'); ?>
    
    <div class="flex-1 flex flex-col">
      <?php include('../fragments/navbar.php'); ?>
      
      <main class="flex-1 p-6">
        <div class="max-w-4xl mx-auto">
          <!-- Page Header -->
          <div class="mb-8 text-center">
            <h1 class="text-3xl font-bold text-gray-900 mb-2">Copies des Factures</h1>
            <p class="text-gray-600">Générer des copies de factures et relevés de caisse par jour</p>
            <div class="mt-4 w-24 h-1 bg-blue-600 mx-auto rounded-full"></div>
          </div>
>>>>>>> 4a77413c47ed591c1b1e674dfa619b9dcf8485bd

        <div class="flex-1 flex flex-col">
            <?php include(__dir__ . '../fragments/navbar.php'); ?>

            <main class="flex-1 p-6">
                <div class="max-w-4xl mx-auto">
                    <!-- Page Header -->
                    <div class="mb-8 text-center">
                        <h1 class="text-3xl font-bold text-gray-900 mb-2">Copies des Factures</h1>
                        <p class="text-gray-600">Générer des copies de factures et relevés de caisse par jour</p>
                        <div class="mt-4 w-24 h-1 bg-blue-600 mx-auto rounded-full"></div>
                    </div>

                    <!-- Main Card -->
                    <div class="bg-white rounded-lg shadow-lg border border-gray-200 overflow-hidden">
                        <!-- Card Header -->
                        <div class="bg-gradient-to-r from-blue-600 to-blue-700 px-6 py-4">
                            <div class="flex items-center">
                                <div class="p-2 bg-white bg-opacity-20 rounded-lg">
                                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                                        </path>
                                    </svg>
                                </div>
                                <div class="ml-3">
                                    <h2 class="text-lg font-semibold text-white">Sélectionner le Type et la Date</h2>
                                    <p class="text-blue-100 text-sm">Choisissez le type de document et la date pour
                                        générer</p>
                                </div>
                            </div>
                        </div>

                        <!-- Form Content -->
                        <div class="p-8">
                            <form action="copies.php" method="post" target="_blank" class="space-y-6">

                                <!-- Document Type Selection -->
                                <div class="space-y-3">
                                    <label for="item" class="block text-sm font-semibold text-gray-700">
                                        Type de Document
                                    </label>
                                    <div class="relative">
                                        <select name="item" id="item"
                                            class="w-full px-4 py-3 bg-white border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors appearance-none">
                                            <option value="souche" class="py-2">📄 COPIES DES FACTURES</option>
                                            <option value="tableau" class="py-2">💰 RELEVÉ DE CAISSE</option>
                                        </select>
                                        <!-- Custom dropdown arrow -->
                                        <div
                                            class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                                            <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M19 9l-7 7-7-7"></path>
                                            </svg>
                                        </div>
                                    </div>
                                    <p class="text-xs text-gray-500">Sélectionnez le type de document à générer</p>
                                </div>

                                <!-- Date Selection -->
                                <div class="space-y-3">
                                    <label for="date" class="block text-sm font-semibold text-gray-700">
                                        Date de Génération
                                    </label>
                                    <div class="relative">
                                        <input type="date" name="date" id="date" value="<?php echo date('Y-m-d') ?>"
                                            class="w-full px-4 py-3 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors">
                                        <div
                                            class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                                            <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z">
                                                </path>
                                            </svg>
                                        </div>
                                    </div>
                                    <p class="text-xs text-gray-500">Sélectionnez la date pour laquelle générer le
                                        document</p>
                                </div>

                                <!-- Submit Button -->
                                <div class="pt-6">
                                    <button type="submit"
                                        class="w-full bg-gradient-to-r from-blue-600 to-blue-700 text-white font-semibold py-4 px-6 rounded-lg shadow-lg hover:from-blue-700 hover:to-blue-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transform hover:scale-105 transition-all duration-200 flex items-center justify-center space-x-2">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                                            </path>
                                        </svg>
                                        <span>Générer le Document</span>
                                    </button>
                                </div>

                            </form>
                        </div>

                        <!-- Info Footer -->
                        <div class="bg-gray-50 px-6 py-4 border-t border-gray-200">
                            <div class="flex items-start space-x-3">
                                <div class="p-1 bg-blue-100 rounded-full mt-0.5">
                                    <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                </div>
                                <div class="text-sm text-gray-600">
                                    <p class="font-medium">Information importante :</p>
                                    <p>Le document sera généré dans un nouvel onglet. Assurez-vous que les pop-ups sont
                                        autorisés pour ce site.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Additional Options Card -->
                    <div class="mt-6 bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Options Disponibles</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                            <div class="flex items-start space-x-3 p-4 bg-blue-50 rounded-lg">
                                <div class="p-2 bg-blue-100 rounded-lg">
                                    <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                                        </path>
                                    </svg>
                                </div>
                                <div>
                                    <h4 class="font-medium text-gray-900">Copies des Factures</h4>
                                    <p class="text-sm text-gray-600">Génère toutes les copies de factures pour la date
                                        sélectionnée</p>
                                </div>
                            </div>

                            <div class="flex items-start space-x-3 p-4 bg-green-50 rounded-lg">
                                <div class="p-2 bg-green-100 rounded-lg">
                                    <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z">
                                        </path>
                                    </svg>
                                </div>
                                <div>
                                    <h4 class="font-medium text-gray-900">Relevé de Caisse</h4>
                                    <p class="text-sm text-gray-600">Génère un résumé des transactions de caisse pour la
                                        journée</p>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
</body>

</html>
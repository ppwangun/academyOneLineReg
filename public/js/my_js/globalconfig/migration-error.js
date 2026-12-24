/* ------------------------------------------------------------------
   In the controller of the academic year form (newacadyr.phtml),
   in activeYrDataMigration(): what to add so the migration dialog
   can show an HTTP error.  $mdDialog and $http are already used there.
   ------------------------------------------------------------------ */
$scope.activeYrDataMigration = function () {
    $scope.migrationError = '';

    // 1) open the waiting dialog WITH this scope, so it can see migrationError
    $mdDialog.show({
        templateUrl: '/* your existing migration dialog template */',
        scope: $scope,            // NEW
        preserveScope: true,      // NEW
        clickOutsideToClose: false,
        escapeToClose: false
    });

    // 2) "Fermer" button of the dialog (only visible after an error)
    $scope.closeMigrationDialog = function () { $mdDialog.hide(); };

    // 3) the migration request
    $http.post('/* your existing URL */', /* your existing data */)
        .then(function (response) {
            // ---- your existing success code stays here ----
            $mdDialog.hide();
        }, function (error) {
            // ---- NEW: HTTP error -> shown in the dialog, which stays open ----
            var detail = (error && error.data && (error.data.message || error.data.msg)) || '';
            if (error && error.status === -1) {
                $scope.migrationError = "Le serveur ne répond pas. Vérifiez la connexion puis réessayez.";
            } else if (error && error.status === 404) {
                $scope.migrationError = "Service introuvable (erreur 404).";
            } else if (error && error.status >= 500) {
                $scope.migrationError = "Erreur du serveur (" + error.status + ")" + (detail ? " : " + detail : ".");
            } else {
                $scope.migrationError = "Erreur " + ((error && error.status) || '') + (detail ? " : " + detail : ". Veuillez réessayer.");
            }
        });
};

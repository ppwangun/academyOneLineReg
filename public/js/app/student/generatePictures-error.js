/* ------------------------------------------------------------------
   To put in the controller of the "Générer les photos" dialog,
   in place of the existing generatePictures() function.
   New parts: the elapsed-time counter and the HTTP error message.
   The controller needs $interval injected, next to $scope and $http:
       function ($scope, $http, $interval, ...) { ... }
   ------------------------------------------------------------------ */
$scope.pictureError = '';
$scope.elapsedLabel = '';
var elapsedTimer = null;

function startElapsed() {
    var start = Date.now();
    $scope.elapsedLabel = '00:00';
    if (elapsedTimer) { $interval.cancel(elapsedTimer); }
    elapsedTimer = $interval(function () {
        var s  = Math.floor((Date.now() - start) / 1000);
        var h  = Math.floor(s / 3600);
        var mm = ('0' + Math.floor((s % 3600) / 60)).slice(-2);
        var ss = ('0' + (s % 60)).slice(-2);
        $scope.elapsedLabel = (h ? h + ':' : '') + mm + ':' + ss;   // 01:23 or 1:02:05
    }, 1000);
}
function stopElapsed() {                 // keeps the last value displayed (total duration)
    if (elapsedTimer) { $interval.cancel(elapsedTimer); elapsedTimer = null; }
}
$scope.$on('$destroy', stopElapsed);     // stop the counter if the dialog is closed

$scope.generatePictures = function () {
    $scope.pictureError        = '';      // hide any previous error
    $scope.showGenerateButton  = false;
    $scope.showCloseButton     = false;
    $scope.showDownloadZipLink = false;
    $scope.showProgress        = true;
    startElapsed();

    $http.get('/* your existing URL */')   // keep your existing URL / method / params
        .then(function (response) {
            // ---- your existing success code stays here ----
            stopElapsed();
            $scope.showProgress        = false;
            $scope.showDownloadZipLink = true;
            $scope.showCloseButton     = true;
        }, function (error) {
            // ---- HTTP error ----
            stopElapsed();
            $scope.showProgress       = false;
            $scope.showGenerateButton = true;   // allow a new try
            $scope.showCloseButton    = true;

            var detail = (error && error.data && (error.data.message || error.data.msg)) || '';
            if (error && error.status === -1) {
                $scope.pictureError = "Le serveur ne répond pas. Vérifiez la connexion puis réessayez.";
            } else if (error && error.status === 404) {
                $scope.pictureError = "Service introuvable (erreur 404).";
            } else if (error && error.status >= 500) {
                $scope.pictureError = "Erreur du serveur (" + error.status + ")" + (detail ? " : " + detail : ".");
            } else {
                $scope.pictureError = "Erreur " + ((error && error.status) || '') + (detail ? " : " + detail : ". Veuillez réessayer.");
            }
        });
};

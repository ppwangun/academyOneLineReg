'use strict';

angular.module('teachingunit')
        .component('courseProgramming',{
            controller: programmingCtrl,
            templateUrl: 'programmingtpl',
        }).component('classroom',{
            controller: programmingCtrl,
            templateUrl: 'classroom',
        })

function programmingCtrl($timeout,$http,$location,$mdDialog,$scope,uiCalendarConfig,toastr,$filter){
    var $ctrl = this;
    

    $scope.selectedItems = null;
    
    $ctrl.progTimes =[
    {time:"07:15:00",name:"7h15"},{time:"07:30:00",name:"7h30"},{time:"07:45:00",name:"7h45"},{time:"08:00:00",name:"8h00"},
    {time:"08:15:00",name:"8h15"},{time:"08:30:00",name:"8h30"},{time:"08:45:00",name:"8h45"},{time:"09:00:00",name:"9h00"},
    {time:"09:15:00",name:"9h15"},{time:"09:30:00",name:"9h30"},{time:"09:45:00",name:"9h45"}, {time:"10:00:00",name:"10h00"},
    {time:"10:15:00",name:"10h15"},{time:"10:30:00",name:"10h30"},{time:"10:45:00",name:"10h45"},{time:"11:00:00",name:"11h00"},
    {time:"11:15:00",name:"11h15"},{time:"11:30:00",name:"11h30"},{time:"11:45:00",name:"11h45"},{time:"12:00:00",name:"12h00"},
    {time:"12:15:00",name:"12h15"},{time:"12:30:00",name:"12h30"},{time:"12:45:00",name:"12h45"},{time:"13:00:00",name:"13h00"},
    {time:"13:15:00",name:"13h15"},{time:"13:30:00",name:"13h30"}, {time:"13:45:00",name:"13h45"},{time:"14:00:00",name:"14h00"},
    {time:"14:15:00",name:"14h15"},{time:"14:30:00",name:"14h30"},{time:"14:45:00",name:"14h45"}, {time:"15:00:00",name:"15h00"},
    {time:"15:15:00",name:"15h15"},{time:"15:30:00",name:"15h30"},{time:"15:45:00",name:"15h45"},{time:"16:00:00",name:"16h00"},
    {time:"16:15:00",name:"16h15"},{time:"16:30:00",name:"16h30"},{time:"16:45:00",name:"16h45"},{time:"17:00:00",name:"17h00"},
    {time:"17:15:00",name:"17h15"},{time:"17:30:00",name:"17h30"},{time:"17:45:00",name:"17h45"},{time:"18:00:00",name:"18h00"},
    {time:"18:15:00",name:"18h15"},{time:"18:30:00",name:"18h30"},{time:"18:45:00",name:"18h45"},{time:"19:00:00",name:"19h00"},
    {time:"19:15:00",name:"19h15"},{time:"19:30:00",name:"19h30"},{time:"19:45:00",name:"19h45"},{time:"20:00:00",name:"20h00"},
    {time:"20:15:00",name:"20h15"},{time:"20:30:00",name:"20h30"}, {time:"20:45:00",name:"20h45"},{time:"21:00:00",name:"21h00"},
    {time:"21:15:00",name:"21h15"},{time:"21:30:00",name:"21h30"},{time:"21:45:00",name:"21h45"},{time:"22:00:00",name:"22h00"},
    {time:"22:15:00",name:"22h15"},{time:"22:30:00",name:"22h30"}, {time:"22:45:00",name:"22h45"}];
    
    $ctrl.times = [{id:0,time:"07:45:00-09:45:00",name:"7h45-9h45"},{id:1,time:"10:00:00-12:00:00",name:"10h00-12h00"},
    {id:2,time:"13:00:00-15:00:00",name:"13h00-15h00"},
    {id:3,time:"15:30:00-17:30:00",name:"15h30-17h30"}
    //{id:4,time:"18:00:00-20:00:00",name:"18h00-20h00"},
    //{id:5,time:"20:30:00-21:30:00",name:"22h00-00h00"}
    ];

    $ctrl.startingTime = null;
    $ctrl.endingTime = null;
    $ctrl.timeFrame = null;
    $ctrl.classroom = null;

    $ctrl.schedlingUpdate = false;
    $ctrl.isActivatedUeSelect = false;
    $ctrl.isScheduleValidated = false
    $ctrl.dataToSchedule ={};
    

    
    $scope.eventSources = [ ];
    
    $ctrl.resetSchedule = function(){
                  
        $ctrl.startingTime = null;

        $ctrl.endingTime = null; 

        $ctrl.date = null;

        $ctrl.selectedSem = null;


        $ctrl.selectedUe =  null;

        $ctrl.selectedClasse = null;

        $ctrl.selectedSubject =  null;

        $ctrl.scheduleType = null;
        $ctrl.schedlingUpdate = false;
        $ctrl.progressionData = null;
 
    }

     $scope.alertEventOnClick = function(event, jsEvent)
    {
       /* if (event && event.isValidated) {
            //toastr.info('Cette séance est validée : elle ne peut plus être modifiée.');
            return false;
        }*/
        $ctrl.schedlingUpdate = true;
            $('#calendar .fc-event-selected').removeClass('fc-event-selected');
         
            $scope.selectedEvent = event;
         
            $(jsEvent.currentTarget).addClass('fc-event-selected');
     
       var  dataString = {id: event.id},
          config = {
            params: dataString,
            headers : {'Accept' : 'application/json; charset=utf-8'}
            };
    
            return  $http.get('getScheduledCourse',config).then(function(response){
                    
                   $ctrl.scheduleId = response.data[0].scheduledId;
                   $ctrl.startingTime = $ctrl.progTimes.filter(function(item) { return item.time === response.data[0].startingTime; }); 
                   $ctrl.startingTime = $ctrl.startingTime[0];
                   $ctrl.endingTime = $ctrl.progTimes.filter(function(item) { return item.time === response.data[0].endingTime; }); 
                   $ctrl.endingTime = $ctrl.endingTime[0]; 
                   $ctrl.timeFrame = $ctrl.progTimes.filter(function(item) { return item.time === response.data[0].timeFrame; }); 
                   $ctrl.timeFrame = $ctrl.timeFrame[0];
                   $ctrl.date = response.data[0].dateScheduled.date;
                   
                   $ctrl.selectedSem = response.data[0].semester;
                   $ctrl.classroom = response.data[0].classroom;
                
                   
                   //**************************************************
                    $ctrl.loadUE($ctrl.selectedClasse,$ctrl.selectedSem.id)

    
                   $ctrl.selectedUe =  response.data[0].teachingUnit;
                   
                   $ctrl.loadSubjects($ctrl.selectedUe)
                   
                   $ctrl.selectedSubject =  response.data[0].subject;
                   
                   $ctrl.scheduleType = response.data[0].scheduleType;
                   
                   $ctrl.isScheduleValidated = response.data[0].isScheduleValidated;
                  
                 
                   
                   $ctrl.progressionData ={scheduledId:response.data[0].scheduledId,contractId:response.data[0].contractId,classe:$ctrl.selectedClasse,sem:$ctrl.selectedSem,
                       ue:$ctrl.selectedUe,subject:$ctrl.selectedSubject,
                       date:$ctrl.date,startingTime:$ctrl.startingTime,endingTime:$ctrl.endingTime,scheduleType:$ctrl.scheduleType,description:response.data[0].description,
                       isScheduleValidated:$ctrl.isScheduleValidated,students:response.data[0].students}                   

                });
               
               
     };
     
    // Compare deux événements FullCalendar par leur id
    function isSameEvent(a, b) {
        return !!a && !!b && String(a.id) === String(b.id);
    }     


    $scope.uiConfig = {
      calendar:{
        //height: 450,
        defaultView: 'agendaWeek',
        height: '100%',
        editable: true,
        locale: 'fr',
        firstDay: 1,
        viewRender: function(view) {
             $scope.startOfWeek = view.intervalStart.format('YYYY-MM-DD');
             $scope.endOfWeek = view.intervalEnd.subtract(1, 'days').format('YYYY-MM-DD');},
        
        
        header:{
          //left: 'month basicWeek basicDay agendaWeek agendaDay',
          left: ' month agendaWeek agendaDay',
          center: 'title',
          right: 'today prev,next'
        },
        buttonText : {
            today: "Aujourd'hui",
            month: "Mois",
            week:  "Semaine",
            day:   "Jour"
            
        },
            selectable: true,
            monthNames: ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Aout', 'Septembre', 'Octobre', 'Novembre', 'Décembre'],
            dayNamesShort: ["Dim", "Lun", "Mar", "Merc", "Jeudi", "Vend", "Sam"],  
            timeFormat:'HH:mm', // Month 24 hour timeformat
            axisFormat: 'HH:mm', // Week & Day 24 hour timeformat
            eventClick: $scope.alertEventOnClick,
            eventDrop: $scope.alertOnDrop,
            eventResize: $scope.alertOnResize,
            eventColor: '#1565C0',
        
        eventRender: function (event, element) {
            // Réapplique la surbrillance après un rafraîchissement ou un changement de vue
            if ($scope.selectedEvent && isSameEvent(event, $scope.selectedEvent)) {
                element.addClass('fc-event-selected');
            }
        }        
        
      }
    };    


$ctrl.init = function(){
    //Loading classes of study asynchronously
    $ctrl.query = function(classe)
    {
       var classe;
       var  dataString = {id: classe},
          config = {
            params: dataString,
            headers : {'Accept' : 'application/json; charset=utf-8'}
            };
    
            return  $http.get('classes',config).then(function(response){
                    classe = response.data[0];
                   return response.data[0];
                });
        
    };
     
    $http.get('getCampuses').then(function(response){
        return response.data[0];
    });
     
};

$ctrl.selectedItemChange= function(item)
{
    //remove all existing events
    angular.forEach($scope.eventSources,function(value, key){
        $scope.eventSources.splice(key);
    }); 

    $ctrl.startingTime = null;
    $ctrl.endingTime = null; 
    $ctrl.date = null;
    $ctrl.selectedSem = null;
    $ctrl.selectedUe =  null;
    $ctrl.selectedSubject =  null;
   // Palette des événements (texte blanc/sombre à fort contraste, distinguable par les daltoniens)
    var EVENT_COLORS = {
        course:    { color: '#1565C0', borderColor: '#0D47A1', textColor: '#FFFFFF' }, // cours (CM…)
        practical: { color: '#00796B', borderColor: '#004D40', textColor: '#FFFFFF' }, // TP
        tutorial:  { color: '#8D4E1F', borderColor: '#5D3010', textColor: '#FFFFFF' }, // TD
        evaluation:{ color: '#C62828', borderColor: '#8E0000', textColor: '#FFFFFF' }, // CC / EXAM
        internship:{ color: '#6A1B9A', borderColor: '#4A148C', textColor: '#FFFFFF' }, // STAGE / ECN
        validated: { color: '#ECEFF1', borderColor: '#B0BEC5', textColor: '#455A64' }  // séance validée
    };
    function eventStyle(e) {
        if (e.isValidated) { return EVENT_COLORS.validated; }
        if (e.scheduleType === 'CC' || e.scheduleType === 'EXAM') { return EVENT_COLORS.evaluation; }
        if (e.scheduleType === 'STAGE' || e.scheduleType === 'ECN') { return EVENT_COLORS.internship; }
        if (e.scheduleType === 'TP') { return EVENT_COLORS.practical; }
        if (e.scheduleType === 'TD') { return EVENT_COLORS.tutorial; }
        return EVENT_COLORS.course;
    }

    //Collecte schedule binded to the selected classe (item)
    var data = { classe: item ? item.id : -1 };
    var events = [];
    var config = {
        params: data,
        headers : {'Accept' : 'application/json'}
    };
    
    
    $http.get('getSchedulingCourses',config).then(function(response){
    //end     
 
        angular.forEach(response.data[0], function(event, key) { 
            events.push({
                id : event.id,
                title  : event.eventName,
                start  : event.startingTime.date,
                end    : event.endingTime.date,
                isValidated: !!event.isValidated,
                editable: !event.isValidated, 
                color: eventStyle(event).color,
                borderColor: eventStyle(event).borderColor,
                textColor: eventStyle(event).textColor
            });
        });
   
        $scope.eventSources.push({
            events:events,

            render: function(event, element) {
                if (event.isValidated) {
                    element.addClass('fc-event-validated')
                           .attr('title', 'Séance validée : non modifiable');
                }
            }    
        });
    });
    
    
    //Return semester attached to the class
    if($ctrl.selectedClasse)
    {
        $ctrl.semesters = [];
        var data = {id: $ctrl.selectedClasse.code};
        var config = {
        params: data,
        headers : {'Accept' : 'application/json'}
        };      
        $http.get('assignsemtoclass',config).then(function(response){
            $ctrl.semesters = response.data[0];
            $ctrl.isActivatedUeSelect = true;

        });
    }
    
    //Return classrooms 
    if($ctrl.selectedClasse)
    {
        var data = {id: $ctrl.selectedClasse.id};
      
        var config = {
        params: data,
        headers : {'Accept' : 'application/json'}
        };         
    
        $http.get('getClassroomsAssignedToClass',config).then(function(response){
            $ctrl.classrooms = response.data[0];
        });
    }
};
 

$scope.updateSchedule = function(ev,idEvent)
{ 
    $ctrl.date = moment($ctrl.date).format("YYYY-MM-DD");
    if($ctrl.selectedSubject) var eventName= $ctrl.selectedSubject.code;
    else var eventName= $ctrl.selectedUe.code;
     
    if($ctrl.selectedSubject)         var data = {idScheduledCourse:idEvent,classe:$ctrl.selectedClasse.id,sem:$ctrl.selectedSem.id,ue:$ctrl.selectedUe.id,subject:$ctrl.selectedSubject.id,date:$ctrl.date,startingTime:$ctrl.startingTime.time,endingTime:$ctrl.endingTime.time,scheduleType:$ctrl.scheduleType}
    else var data = {idScheduledCourse:idEvent,classe:$ctrl.selectedClasse.id,sem:$ctrl.selectedSem.id,ue:$ctrl.selectedUe.id,date:$ctrl.date,startingTime:$ctrl.startingTime.time,endingTime:$ctrl.endingTime.time,scheduleType:$ctrl.scheduleType}

    var config = {
        params: data,
        headers : {'Accept' : 'application/json'}
    };      
    $http.get('updateScheduledCourse',config).then(function(response){
     
        var timeConflict = response.data.timeConflict;
        var contractNotFound = response.data.contractNotFound;
        if(timeConflict)
        {
                $mdDialog.show(
                $mdDialog.alert()
                  .parent(angular.element(document.querySelector('#popupContainer')))
                  .clickOutsideToClose(true)
                  .title('Erreur ')
                  .textContent("Conflit sur l'heure de planification  ")
                  .ariaLabel('Alert Dialog Demo')
                  .ok('Fermer!')
                  .targetEvent(ev)
              );

            return;    
        }
            
        if(contractNotFound)
        {
                $mdDialog.show(
                $mdDialog.alert()
                  .parent(angular.element(document.querySelector('#popupContainer')))
                  .clickOutsideToClose(true)
                  .title('Erreur ')
                  .textContent("Cours non affecté, ne peut être programmé ")
                  .ariaLabel('Alert Dialog Demo')
                  .ok('Fermer!')
                  .targetEvent(ev)
              );

            return;    
        }            
 
        toastr.success("Opération effectuée avec succès");
        event = response.data[0];
    });     
};
 
$scope.printSchedule = function(ev){


        
        $mdDialog.show({
         
          controller: DialogControllerPrintSchedule,
          controllerAs: 'ctrl',
          templateUrl: 'printSchedule/'+$ctrl.selectedClasse.id+'/'+$scope.startOfWeek+'/'+$scope.endOfWeek+'/printSchedule',

          parent: angular.element(document.body),
         // parent: angular.element(document.querySelector('#component-tpl')),
          scope: $scope,
          preserveScope: true,
          autoWrap: false,
          targetEvent: ev,
          clickOutsideToClose:false,
          fullscreen: true, // Only for -xs, -sm breakpoints.
          
          
        })
        .then(function(answer) {
          
          $ctrl.status = 'You said the information was "' + answer + '".';
        }, function() {
          $ctrl.status = 'You cancelled the dialog.';
        });         
 }
 
 $scope.sendScheduleByMail = function(ev){
 // Preparing the confirm windows
      var confirm = $mdDialog.confirm()
            .title('Vous êtes sur le point de transmettre cet emploi du temps par mail?')
            .textContent('les destinaataires sont les suivant: ')
             // .ariaLabel('Lucky day')
            .targetEvent(ev)
            .ok('Confirmer')
            .cancel('Annuler');
//open de confirm window
        $mdDialog.show(confirm).then(function() {
            //in case delete is pressee excute  the delete backend 
        return $mdDialog.show({
         
          controller: DialogControllerPrintSchedule,
          controllerAs: 'ctrl',
          templateUrl: 'printSchedule/'+$ctrl.selectedClasse.id+'/'+$scope.startOfWeek+'/'+$scope.endOfWeek+'/sendScheduleByMail',

          parent: angular.element(document.body),
         // parent: angular.element(document.querySelector('#component-tpl')),
          scope: $scope,
          preserveScope: true,
          autoWrap: false,
          targetEvent: ev,
          clickOutsideToClose:false,
          fullscreen: true, // Only for -xs, -sm breakpoints.
          
          
        })
        .then(function(answer) {
          
          $ctrl.status = 'You said the information was "' + answer + '".';
        }, function() {
          $ctrl.status = 'You cancelled the dialog.';
        }); 


            }); 
         
     
   
 }
 
 
 
  $scope.deleteSchedule = function(idEvent)
 { 
        var config = {
        params: {id:idEvent},
        headers : {'Accept' : 'application/json'}
        }; 
 // Preparing the confirm windows
      var confirm = $mdDialog.confirm()
            .title('Voulez vous vraiment supprimer?')
            .textContent('Toutes les données associées à cette information seront perdues')
             // .ariaLabel('Lucky day')
            .targetEvent(idEvent)
            .ok('Supprimer')
            .cancel('Annuler');
//open de confirm window
        $mdDialog.show(confirm).then(function() {
            //in case delete is pressee excute  the delete backend 
            $http.get('deleteScheduledCourse',config).then(function(response){



                toastr.success("Opération effectuée avec succès");
                //$ctrl.resetSchedule();


            }); 
        }, function() {
         // $scope.status = 'You decided to keep your debt.';
        });    
     
    
     
 }
 
 $ctrl.asignedSemToClasse = function(class_code){
    $ctrl.semesters = [];
    var data = {id: class_code};
    var config = {
    params: data,
    headers : {'Accept' : 'application/json'}
    };      
    $http.get('assignsemtoclass',config).then(function(response){
        $ctrl.semesters = response.data[0];
        $ctrl.isActivatedUeSelect = true;
                
    });
};
 
 $ctrl.loadUE = function(classe,sem_id){
                $ctrl.selectedSubject =null;
                $ctrl.subjects = [];
                $ctrl.ues = [];
                var data = {id: {classe_id:classe.id,sem_id:sem_id}};
                var config = {
                params: data,
                headers : {'Accept' : 'application/json'}
                };
                //Loading selected class information for update
                $timeout(
                        
                        $http.get('teachingunit',config).then(
     
                        function(response){
                                $ctrl.ues=response.data[0];
                                $ctrl.isActivatedMatiereSelect = true;
                      

                        }),1000);

 };
 
 
 //Looad all student who are registered to the subject
 //Load all subjects associated with the UE as well
$ctrl.loadSubjects = function(selectedUe){
     
    var  data ={id:selectedUe.id}
    var config = {
    params: data,
    headers : {'Accept' : 'application/json'}
    };   
        $http.get('subjectbyue',config).then(function(response){

            $ctrl.subjects = response.data[0];
     });
                                 
};
                       


$ctrl.loadForValidation = function(ev)
{


        $mdDialog.show({
            controller: DialogController,
            bindToController: true,
            locals:{progr:$ctrl.progressionData,times:$ctrl.progTimes},
            templateUrl: 'js/app/teachingunit/tabDialog.tmpl.html',
            // Appending dialog to document.body to cover sidenav in docs app
            // Modal dialogs should fully cover application to prevent interaction outside of dialog
            parent: angular.element(document.body),
            targetEvent: ev,
            clickOutsideToClose: true,
            fullscreen: true
        }).then(function (answer) {
            $scope.status = 'You said the information was "' + answer + '".';
        }, function () {
            $scope.status = 'You cancelled the dialog.';
        });
       // $ctrl.resetSchedule();
    /* config object */
}
     
    /*--------------------------------------------------------------------------
     *--------------------------- updating curriculum---------------------------
     *----------------------------------------------------------------------- */
    
    $ctrl.loadData = function(ev){
        $scope.isUpdate= true;
       
       
        $mdDialog.show({
          
          controller: DialogController,
          controllerAs: 'ctrl',
          templateUrl: 'js/my_js/globalconfig/loadteachingunit.html',
          parent: angular.element(document.body),
         // parent: angular.element(document.querySelector('#component-tpl')),
          scope: $scope,
          preserveScope: true,
          autoWrap: false,
          targetEvent: ev,
          clickOutsideToClose:false,
          fullscreen: true, // Only for -xs, -sm breakpoints.
          
        })
        .then(function(answer) {
          
          $ctrl.status = 'You said the information was "' + answer + '".';
        }, function() {
          $ctrl.status = 'You cancelled the dialog.';
        });        
    }; 
    
  function convertStringToTime(timeString)
  {
         
        let [hours, minutes, seconds] = timeString.split(':').map(Number);  
        let date = new Date();  
        date.setHours(hours);  
        date.setMinutes(minutes);  
        date.setSeconds(seconds);  

        return date;       
  }
  
 $ctrl.initResources = function(){


     
     $http.get('getCampuses').then(function(response){
                   $ctrl.campuses =  response.data[0];
                });

 };  
 
  $ctrl.campuses = [];
  $ctrl.campus = {};
  $ctrl.building = {};
  $ctrl.classroom = null;
  $ctrl.showBuilding = false;
 $scope.addCampus =  function (campus)
  {
    var  data ={campus:campus}
    var config = {
    params: data,
    headers : {'Accept' : 'application/json'}
    };   
        $http.get('newcampus',config).then(function(response){

            $ctrl.campuses =  response.data[0];
            toastr.success("opération effectuée avec succès")
     });
  }
  
  $scope.addBuilding =  function (campus,building)
  {
    var  data ={campus:campus,building:building} ; console.log(data)
    var config = {
    params: data,
    headers : {'Accept' : 'application/json'}
    };   
        $http.get('newbuilding',config).then(function(response){

            $ctrl.campuses =  response.data[0];
            toastr.success("opération effectuée avec succès")
     });
  }
  
  $scope.addClassroom =  function (building,classroom)
  {
    var  data ={building:building,classroom:classroom} ; 
    var config = {
    params: data,
    headers : {'Accept' : 'application/json'}
    };   
        $http.get('newclassroom',config).then(function(response){

            $ctrl.classrooms =  response.data[0];
            //toastr.success("opération effectuée avec succès")
     });
  }  
  
  $scope.showBuildings = function(campus)
  {
    $ctrl.campus.campusName = campus.name;
    $ctrl.campus.campusCode = campus.name;
    $ctrl.campus.id = campus.id;
    
    $scope.selectedCampusId = campus.id

    var  data ={campusId:campus.id}
    var config = {
    params: data,
    headers : {'Accept' : 'application/json'}
    };   
        $http.get('getBuildings',config).then(function(response){

            $ctrl.buildings =  response.data[0];
            $ctrl.building = null;
            $ctrl.showBuildingForm = false;
            $ctrl.showBuilding = true;
            $scope.selectedBuilding = null;
            //toastr.success("opération effectuée avec succès")
     });
  }
  
  $scope.showClassrooms = function(building)
  {
    $ctrl.building = building;

    
    $scope.selectedBuilding = building

    var  data ={buildingId:building.id}
    var config = {
    params: data,
    headers : {'Accept' : 'application/json'}
    };   
        $http.get('getClassrooms',config).then(function(response){

            $ctrl.classrooms =  response.data[0];
            $ctrl.classroom = null;
            $ctrl.showClassroomForm = false;
            $ctrl.showClassroom = true;
            //toastr.success("opération effectuée avec succès")
     });
  }
  
      /*--------------------------------------------------------------------------
     *--------------------------- Scheduling  a course---------------------------
     *----------------------------------------------------------------------- */
  
    $ctrl.dataToSchedule.slectedUe = $ctrl.selectedUe;
    $ctrl.dataToSchedule.slectedSem = $ctrl.selectedSem;
    $ctrl.dataToSchedule.slectedClasse = $ctrl.selectedClasse;
    $ctrl.dataToSchedule.slectedSuject= $ctrl.selectedSublect;
    $ctrl.dataToSchedule.classroom= $ctrl.classroom;
    $ctrl.dataToSchedule.scheduleType = $ctrl.scheduleType;   
    
    $ctrl.courseSchedulingDialog = function(timeFrames,ev){
        $mdDialog.show({
          
          controller: DialogControllerCourseScheduling,
          controllerAs: 'ctrl',
          templateUrl: 'js/app/teachingunit/save-schedule.html',
          parent: angular.element(document.body),
         // parent: angular.element(document.querySelector('#component-tpl')),
          scope: $scope,
          preserveScope: true,
          autoWrap: false,
          targetEvent: ev,
          clickOutsideToClose:false,
          fullscreen: true, // Only for -xs, -sm breakpoints.
          locals: {timeFrames:timeFrames,selectedClasse:$ctrl.selectedClasse,selectedSem:$ctrl.selectedSem,selectedUe:$ctrl.selectedUe,selectedSubject:$ctrl.selectedSubject,classroom:$ctrl.classroom,scheduleType:$ctrl.scheduleType}
          
        })
        .then(function(answer) {
          
          $ctrl.status = 'You said the information was "' + answer + '".';
        }, function() {
          $ctrl.status = 'You cancelled the dialog.';
        });        
    }; 
  
  
    /*--------------------------------------------------------------------------
     *--------------------------- updating curriculum---------------------------
     *----------------------------------------------------------------------- */
    
    $ctrl.assignBuildingToSchool = function(build,ev){
        $mdDialog.show({
          
          controller: DialogController1,
          controllerAs: 'ctrl',
          templateUrl: 'js/app/teachingunit/assign-building.html',
          parent: angular.element(document.body),
         // parent: angular.element(document.querySelector('#component-tpl')),
          scope: $scope,
          preserveScope: true,
          autoWrap: false,
          targetEvent: ev,
          clickOutsideToClose:false,
          fullscreen: true, // Only for -xs, -sm breakpoints.
          locals: {build:build}
          
        })
        .then(function(answer) {
          
          $ctrl.status = 'You said the information was "' + answer + '".';
        }, function() {
          $ctrl.status = 'You cancelled the dialog.';
        });        
    }; 
    
  function DialogController1($scope, $mdDialog,build) { 
 
        var  data ={buildingId:build.id}
        var config = {
            params: data,
            headers : {'Accept' : 'application/json'}
        };
        
       
        
        $http.get('getBuildingAssignedTofaculties',config)
            .then( function (response){
               $scope.faculties = response.data[0]
               
            });   
            
    $scope.saveChoices = function(choices){    
        var  data ={data:{faculties:choices,buildingId:build.id}}
        var config = {
        params: data,
        headers : {'Accept' : 'application/json'}
        };   
            $http.get('assignBuildingToFaculties',config).then(function(response){


         });
    }
    $scope.cancel = function() {
       $mdDialog.cancel();
    };

    $scope.answer = function(answer) {
      $mdDialog.hide(answer);
    };       
      
  };
  
  
  function DialogControllerCourseScheduling($scope,toastr, $mdDialog,timeFrames,selectedClasse,selectedSem,selectedUe,selectedSubject,classroom,scheduleType) {
      
        $scope.timeFrames = timeFrames;
        $scope.dateEnding = null;
        $scope.dateBegining = null;
        $scope.planingForWeekend = 0;


 
        $scope.addEvent = function(ev)
        {
            $scope.dateBegining.setHours(12,0,0);
            $scope.dateEnding.setHours(12,0,0);
            var dateBegining = $scope.dateBegining.toISOString().split('T')[0];
            var dateEnding = $scope.dateEnding.toISOString().split('T')[0];
            if(selectedSubject)
               var data = {classe:selectedClasse.id,sem:selectedSem.id,ue:selectedUe.id,subject:selectedSubject.id,classroom:classroom.id,scheduleType:scheduleType,dateBegining:dateBegining,dateEnding:dateEnding,timeFrames:JSON.stringify($scope.timeFrames),planingForWeekend:$scope.planingForWeekend}
           else
               var data = {classe:selectedClasse.id,sem:selectedSem.id,ue:selectedUe.id,subject:null,classroom:classroom,scheduleType:scheduleType,dateBegining:dateBegining,dateEnding:dateEnding,timeFrames:JSON.stringify($scope.timeFrames),planingForWeekend:$scope.planingForWeekend}
               var config = {
                params: data,
                headers : {'Accept' : 'application/json'}
               };      
               $http.get('schedulingCourse',config).then(function(response){

                   var timeConflict = response.data.timeConflict;
                   var contractNotFound = response.data.contractNotFound;
                   var classroomConflict = response.data.classroomConflict;
                   var msge = response.data;
                   if(timeConflict)
                   {
                           $mdDialog.show(
                           $mdDialog.alert()
                             .parent(angular.element(document.querySelector('#popupContainer')))
                             .clickOutsideToClose(true)
                             .title('Erreur ')
                             .textContent("Conflit sur l'heure de planification  "+msge.msge)
                             .ariaLabel('Alert Dialog Demo')
                             .ok('Fermer!')
                             .targetEvent(ev)
                         );

                       return;    
                   }

                   if(contractNotFound)
                   {
                           $mdDialog.show(
                           $mdDialog.alert()
                             .parent(angular.element(document.querySelector('#popupContainer')))
                             .clickOutsideToClose(true)
                             .title('Erreur ')
                             .textContent("Cours non attrinué, ne peut être programmé ")
                             .ariaLabel('Alert Dialog')
                             .ok('Fermer!')
                             .targetEvent(ev)
                         );

                       return;    
                   }            
                   if(classroomConflict)
                   {
                           $mdDialog.show(
                           $mdDialog.alert()
                             .parent(angular.element(document.querySelector('#popupContainer')))
                             .clickOutsideToClose(true)
                             .title('Erreur: Conflit  ')
                             .textContent(" Un autre cours affecté dans la même salle à la même heure ")
                             .ariaLabel('Alert Dialog Demo')
                             .ok('Fermer!')
                             .targetEvent(ev)
                         );

                       return;    
                   }
                   
                   $mdDialog.cancel();
                   toastr.success("Opération effectuée avec succès");
 

               });     

        }
    
    $scope.cancel = function() {
       $mdDialog.cancel();
    };

    $scope.answer = function(answer) {
      $mdDialog.hide(answer);
    };       
      
  }; 
  
    function DialogControllerPrintSchedule($scope, $mdDialog) {
        
        
        
    $scope.cancel = function() {
       $mdDialog.cancel();
    };

    $scope.answer = function(answer) {
      $mdDialog.hide(answer);
    };     
    }
  
 //Dialog Controller
  function DialogController($scope, $mdDialog,progr,times) {
      $scope.times = times;
    $scope.progression = {
        // date: null,
        // start_time: null,
        // end_time: null,
        // description: null,
        date: new Date(),
        start_time: new Date(),
        end_time: new Date(),
        description: null,
        target: 'CM'
      //  teaching_unit_id: teachingUnitId,
       // teacher_id: teacherId,
       // contract_id: contractId
    }      
   $scope.progr = progr;
   $scope.progression.date =  new Date (progr.date);
   $scope.progression.start_time = progr.startingTime;
   $scope.progression.end_time = progr.endingTime;
   $scope.progression.target = progr.scheduleType;
   $scope.progression.contract_id = progr.contractId;
   $scope.progression.scheduled_id = progr.scheduledId;
   $scope.progression.description = progr.description;
   $scope.progression.isScheduleValidated = progr.isScheduleValidated;
   $scope.stdRegisteredToClass = progr.students;
   

   $scope.items = progr.students;
   $scope.selected = [];
   
    progr.students.forEach(function(item) {
      if(item.attendance) $scope.selected.push(item)
   });


    $scope.saveProgression = function(progressionForm) {
        if (!progressionForm.$valid) {
            alert('Formulaire invalide !');
            return;
        }

        if ($scope.isProcessing) return;

        const dateInISO = $scope.progression.date.toISOString()?.split('T')[0];
        // const startDate = $scope.progression.date;
        // const endDate = $scope.progression.date;
        const startTime = convertStringToTime($scope.progression.start_time.time);
        const endTime = convertStringToTime($scope.progression.end_time.time);
        // startDate.setHours(startTime.getHours(), startTime.getMinutes(), startTime.getSeconds());
        // endDate.setHours(endTime.getHours(), endTime.getMinutes(), endTime.getSeconds());

        if (startTime.getTime() > endTime.getTime()) {
            alert('L\'heure de fin doit etre inferieure a celle de fin !');
            return;
        }

        const data = {
            ...$scope.progression,
            date: dateInISO,
            start_time: startTime.getHours() + ':' + startTime.getMinutes() + ':' + startTime.getSeconds(),
            end_time: endTime.getHours() + ':' + endTime.getMinutes() + ':' + endTime.getSeconds(),
            contract_id: progr.contractId,
            scheduled_id: progr.scheduledId,
            students: $scope.stdRegisteredToClass.map(function (s) {
                return { matricule: s.matricule, attendance: s.attendance };
            }),
            
            fromSchedule: true
        }
        
        var config  = {
          params: data,
          headers: {'Accept': 'application/json'}
        }

        $scope.isProcessing = true;
        $http.post("unitProgression", data,config)
            .then(function (response) {
                $mdDialog.hide({teaching_unit_id: $scope.teachingUnitId, target: $scope.progression.target, duration: ((endTime.getTime() - startTime.getTime())/3600000)});
                alert('La progression a ete ajoutee avec succes !');
                $scope.isProcessing = false;
            }, function (error) {
                console.error(error);
                $scope.isProcessing = false;
                alert('Une erreur s\'est produite lors l\'ajout de la progression ! Veuillez reessayer !')
            });
    }
  /*  $scope.stdRegisteredToClass = [];
    $scope.selected = [];
    
    $scope.loadStudentAdmittedToclasse = function(classe){
        
        var config = {
        params: {classe:classe},
        headers : {'Accept' : 'application/json'}
        };      
        $http.get('studentsByClasse',config).then(function(response){
         
           // $scope.stdRegisteredToClass = response.data[0];
           // $scope.selected = $scope.stdRegisteredToClass;
            
            


        }); 
        
    }*/
    
    
    
 
        $scope.toggle = function (item, list) {
        var idx = list.indexOf(item);
        if (idx > -1) {
          list.splice(idx, 1);

           var id = $scope.stdRegisteredToClass.indexOf(item)
           $scope.stdRegisteredToClass[id].attendance = 0;
          
        }
        else {
          list.push(item);
          
          var id = $scope.stdRegisteredToClass.indexOf(item)
          $scope.stdRegisteredToClass[id].attendance = 1;
          
        }
      };

      $scope.exists = function (item, list) {
        return (list.indexOf(item) > -1);
      };

      $scope.isIndeterminate = function() {
        return ($scope.selected.length !== 0 &&
            $scope.selected.length !== $scope.items.length);
      };

      $scope.isChecked = function() {
        return $scope.selected.length === $scope.items.length;
      };

      $scope.toggleAll = function() {
        if ($scope.selected.length === $scope.items.length) {
          $scope.selected = [];
          $scope.stdRegisteredToClass.forEach(function(item) {  item.attendance = 0})
        } else if ($scope.selected.length === 0 || $scope.selected.length > 0) {
          $scope.selected = $scope.items.slice(0);
          $scope.stdRegisteredToClass.forEach(function(item) {  item.attendance = 1})
        }

      };
      

 
  
      $scope.cancel = function() {
      //$scope.faculties=[];
    
      $scope.subject = {code:'',name:'',credits: '',hours_vol:'',class_id: '',cm_hrs:'',tp_hrs:'',td_hrs:''};
      $mdDialog.cancel();
    };

    $scope.answer = function(answer) {
      //$scope.faculties=[];
      //$scope.filiere={nom:'',code:'',fac_id:$scope.faculty.id,status:''};
      $mdDialog.hide(answer);
    };   
    
 }       



};





<?php
/**
 * @link      http://github.com/zendframework/ZendSkeletonModule for the canonical source repository
 * @copyright Copyright (c) 2005-2016 Zend Technologies USA Inc. (http://www.zend.com)
 * @license   http://framework.zend.com/license/new-bsd New BSD License
 */

namespace Registration\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Laminas\View\Model\JsonModel;
use Application\Entity\Student;
use Application\Entity\RegisteredStudentView;
use Application\Entity\RegisteredStudentForActiveRegistrationYearView;
use Application\Entity\AllYearsRegisteredStudentView;
use Application\Entity\UnitRegistration;
use Application\Entity\AdminRegistration;
use Application\Entity\AcademicYear;
use Application\Entity\Semester;
use Application\Entity\StudentSemRegistration;
use Application\Entity\ClassOfStudyHasSemester;
use Application\Entity\ClassOfStudy;
use Application\Entity\SemesterAssociatedToClass;
use Application\Entity\CurrentYearTeachingUnitView;
use Application\Entity\SubjectRegistrationView;
use Application\Entity\TeachingUnit;
use Application\Entity\ProfileAcademic;
use Application\Entity\User;
use Application\Entity\CursusAcademique;
use Application\Entity\ProspectiveStudent;
use Application\Entity\ProspetiveRegistration;
use Application\Entity\UserManagesClassOfStudy;
use Application\Entity\OdooSettings;

use Njine\Odoo\Synchronisation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Student\Service\StudentManager;
use PhpOffice\PhpSpreadsheet\Reader\Csv;


use Laminas\Hydrator\ReflectionHydrator;


class IndexController extends AbstractActionController
{
    private $entityManager;
    private $studentManager;
    private $sessionContainer;
    private $examManager;
    private $crtAcadYr;
    public function __construct($entityManager,$studentManager,$sessionContainer,$examManager) {
        $this->entityManager = $entityManager;
        $this->studentManager = $studentManager;
        $this->sessionContainer = $sessionContainer;
        $this->examManager = $examManager;
        
        $this->crtAcadYr = $sessionContainer->currentAcadYr;        
    }

    public function indexAction()
    {
        return [];
    }
    
    public function studentsAction()
    {

          $view = new ViewModel([
             
         ]);
        // Disable layouts; `MvcEvent` will use this View Model instead
        $view->setTerminal(true);

        return $view;            

    }
     public function prospectsAction()
    {

          $view = new ViewModel([
             
         ]);
        // Disable layouts; `MvcEvent` will use this View Model instead
        $view->setTerminal(true);

        return $view;            

    } 
    
     public function prospectAction()
    {

          $view = new ViewModel([
             
         ]);
        // Disable layouts; `MvcEvent` will use this View Model instead
        $view->setTerminal(true);

        return $view;            

    } 
    public function getProspectCursusAction()
    {
            $data = $this->params()->fromQuery(); 
            $prospect = $this->entityManager->getRepository(ProspectiveStudent::class)->find($data["id"]);
            $cursus = $this->entityManager->getRepository(CursusAcademique::class)->findByProspectiveStudent($prospect);
            foreach($cursus as $key=>$value)
            {
                $hydrator = new ReflectionHydrator();
                $data = $hydrator->extract($value);
                $cursus[$key] = $data;
            }

        
          $view = new JsonModel([
            $cursus 
         ]);
        // Disable layouts; `MvcEvent` will use this View Model instead
        $view->setTerminal(true);

        return $view;            

    } 
    
    public function showpaymentproofAction()
    {
        $data = $this->params()->fromRoute(); 
        $prospect = $this->entityManager->getRepository(ProspetiveRegistration::class)->findOneByNumDossier($data['id']);
        $paymentProofPath = $prospect->getPaymentProofPath();

          $view = new ViewModel([
              "paymentProofPath"=>$paymentProofPath
             
         ]);
        // Disable layouts; `MvcEvent` will use this View Model instead
        $view->setTerminal(true);

        return $view;            

    }
    
    public function admissionAction()
    {

          $view = new ViewModel([
             
         ]);
        // Disable layouts; `MvcEvent` will use this View Model instead
        $view->setTerminal(true);

        return $view;            

    } 
    public function stdListAction()
    {

          $view = new ViewModel([
             
         ]);
        // Disable layouts; `MvcEvent` will use this View Model instead
        $view->setTerminal(true);

        return $view;            

    }
    public function pedagogicalregtplAction()
    {

          $view = new ViewModel([
             
         ]);
        // Disable layouts; `MvcEvent` will use this View Model instead
        $view->setTerminal(true);

        return $view;            

    }    
    public function registrationStatAction()
    {

          $view = new ViewModel([
             
         ]);
        // Disable layouts; `MvcEvent` will use this View Model instead
        $view->setTerminal(true);

        return $view;            

    } 
    public function studentinfostplAction()
    {
        
            //Current loggedIn User

          $view = new ViewModel([
             
         ]);
        // Disable layouts; `MvcEvent` will use this View Model instead
        $view->setTerminal(true);

        return $view;            

    }
    public function createOnlineRegistrationUserSessionAction()
    {
        
        $data = $this->params()->fromQuery();       
        $student= $this->entityManager->getRepository(Student::class)->findOneByMatricule($data['matricule']);

        $this->sessionContainer->userName = $student->getNom()." ".$student->getPrenom();
        $this->sessionContainer->registrationUserId = $student->getMatricule();
       
            //Current loggedIn User

          $view = new JsonModel([
             
         ]);
        // Disable layouts; `MvcEvent` will use this View Model instead
       // $view->setTerminal(true);

        return $view;            

    }    
    
    public function searchStudentAction()
    {
      $this->entityManager->getConnection()->beginTransaction();
      try
      {
          
            $data = $this->params()->fromQuery();  
            if(!isset($data['acadYrId']))
            {
                $acadYr = $this->crtAcadYr;
                $data['acadYrId'] = $acadYr->getId();                
            }else $acadYr = $this->entityManager->getRepository(AcademicYear::class)->find($data['acadYrId']);
            if(!isset($data['classeId'])) $data['classeId'] = -1;
            
            
            $userId = $this->sessionContainer->userId; 
            $user = $this->entityManager->getRepository(User::class)->find($userId ); 
            
            $classes = trim($data['classeId']);           
            
            if($this->access('all.classes.view',['user'=>$user])||$this->access('global.system.admin',['user'=>$user])) 
            {  
                    $classes ="(".$classes.")";
                    $conn = $this->entityManager->getConnection();
                    if($data['classeId'] != -1)  
                    $sql = '
                        SELECT s.id,s.matricule,s.nom,s.prenom,c.code
                        FROM student s
                        INNER JOIN admin_registration a
                        INNER JOIN class_of_study c
                        ON ((s.id = a.student_id)AND (a.class_of_study_id = c.id ))
                        WHERE a.academic_year_id = :acadYrId 
                        AND s.matricule like :matricule 
                        AND c.id = :classe;
                        ';
                    else
                    $sql = '
                        SELECT s.id,s.matricule,s.nom,s.prenom,c.code
                        FROM student s
                        INNER JOIN admin_registration a
                        INNER JOIN class_of_study c
                        ON ((s.id = a.student_id)AND (a.class_of_study_id = c.id ))
                        WHERE a.academic_year_id = :acadYrId 
                        AND s.matricule like :matricule; 
                        ';                        

                    $stmt = $conn->executeQuery($sql,array('acadYrId' => trim($data['acadYrId']),
                                        'classe' => trim($data['classeId']),
                                         'matricule' => "%".trim($data['matricule'])."%"));
                    $results = $stmt->fetchAllAssociative();
            }
            else{            
               $userClasses = $this->entityManager->getRepository(UserManagesClassOfStudy::class)->findBy(Array("user"=>$user));  
                if($userClasses)
                {
                    $count =0;
                    while($count<sizeof($userClasses)-1)
                    {
                        if($count==0)
                        {
                            $classes .= ",";
                            $classes.=$userClasses[$count]->getClassOfStudy()->getId().",";
                        
                        }
                            $classes.=$userClasses[$count]->getClassOfStudy()->getId().",";
                            $count++;
                    }
                    $classes.=$userClasses[$count]->getClassOfStudy()->getId();
                }
                $classes ="(".$classes.")";
            

                    $conn = $this->entityManager->getConnection();
                    $sql = '
                        SELECT s.id,s.matricule,s.nom,s.prenom,c.code
                        FROM student s
                        INNER JOIN admin_registration a
                        INNER JOIN class_of_study c
                        ON ((s.id = a.student_id)AND (a.class_of_study_id = c.id ))
                        WHERE a.academic_year_id = :acadYrId 
                        AND s.matricule like :matricule
                        AND a.class_of_study_id IN '.$classes.'
                       ;
                        ';

                    $stmt = $conn->executeQuery($sql,array('acadYrId' => trim($data['acadYrId']),
                                         'matricule' => "%".trim($data['matricule'])."%"));
                    $results = $stmt->fetchAllAssociative();
            }
            
        return new JsonModel([
                $results
        ]);          
      }
      catch(Exception $e){
            $this->entityManager->getConnection()->rollBack();
            throw $e; 
      } 
    }
    
    public function printRegistrationFileAction()
    {
        $this->entityManager->getConnection()->beginTransaction();
        try
        {
            $dataString = $this->params()->fromRoute();
            $ue=[];
                $registeredStd = $this->entityManager->getRepository(Student::class)->findOneByMatricule($dataString["id"]);
                $hydrator = new ReflectionHydrator();
                $data = $hydrator->extract($registeredStd);
                //$data['dateOfBirth']=$data['dateOfBirth']->format('Y-m-d');
                //$data["photo"]=null;
                $data["phone_number"] = trim($data['phoneNumber']);
                
                $data["fatherPhoneNumber"] = trim($data['fatherPhoneNumber']);
                $data["motherPhoneNumber"] = trim($data['fatherPhoneNumber']);
                $data["sponsorPhoneNumber"] = trim($data['sponsorPhoneNumber']);
                
                $activeAcadYr = $this->entityManager->getRepository(AcademicYear::class)->findOneByIsDefault(1);
                $student = $this->entityManager->getRepository(RegisteredStudentView::class)->find($dataString["id"]);
            
                $hydrator = new ReflectionHydrator();
                $student = $hydrator->extract($student);
                
                $studentClasse = $dataString["classe"];
                
                $classe = $this->entityManager->getRepository(ClassOfStudy::class)->findOneByCode($studentClasse);
                $studentFilere = $classe->getDegree()->getFieldStudy();
                $studentFaculty = $studentFilere->getFaculty();
                
                 
                $ue = $this->entityManager->getRepository(SubjectRegistrationView::class)->findBy(array("matricule"=>$dataString["id"]));
                foreach($ue as $key=>$value)
                {
                    $hydrator = new ReflectionHydrator();
                    $dat = $hydrator->extract($value);
                    $ue[$key] = $dat;

                }
               
                $semesters = $this->entityManager->getRepository(SemesterAssociatedToClass::class)->findBy(array("classOfStudy"=>$classe,"academicYear"=>$activeAcadYr) );
                $i=0;
                $sem=[];
                foreach($semesters as $key=>$value)
                {

                    $sem[$i] = array("code"=>$value->getSemester()->getCode(),"ranking"=>$value->getSemester()->getRanking());
                    $i++;
                }      
                
                
                $filiere= $studentFilere->getName();
                $faculty= $studentFaculty->getName();
                $diplome= $classe->getDegree()->getName();
                $classe = $classe->getCode();
                $student = $data;
                $studentMat = $dataString["id"];
           

                    //$output = json_encode($output,$depth=1000000); 
            $view = new ViewModel([
                'acadYr'=>$activeAcadYr->getName(),
                'classe'=>$classe,
                'diplome'=>$diplome,
                'filiere'=>$filiere,
                'faculty'=>$faculty,
                'student'=>$student,
                'subjects'=>$ue,
                'semesters'=>$sem,
                'studentMat'=>$studentMat
                   
            ]);
            //var_dump($output); //exit();
            $view->setTerminal(true);
            return $view;       }
        catch(Exception $e)
        {
           $this->entityManager->getConnection()->rollBack();
            throw $e;
            
        }         
    }
    
    public function printStudentCardAction()
    {
        $this->entityManager->getConnection()->beginTransaction();
        try
        {
            $dataString = $this->params()->fromRoute();
            $ue=[];
                $registeredStd = $this->entityManager->getRepository(Student::class)->findOneByMatricule($dataString["id"]);
                $hydrator = new ReflectionHydrator();
                $data = $hydrator->extract($registeredStd);
                //$data['dateOfBirth']=$data['dateOfBirth']->format('Y-m-d');
                //$data["photo"]=null;
                $data["phone_number"] = trim($data['phoneNumber']);
                
                $data["fatherPhoneNumber"] = trim($data['fatherPhoneNumber']);
                $data["motherPhoneNumber"] = trim($data['fatherPhoneNumber']);
                $data["sponsorPhoneNumber"] = trim($data['sponsorPhoneNumber']);
                
                $activeAcadYr = $this->crtAcadYr->getId();
                $student = $this->entityManager->getRepository(RegisteredStudentView::class)->find($dataString["id"]);
            
                $hydrator = new ReflectionHydrator();
                $student = $hydrator->extract($student);
                
                $studentClasse = $dataString["classe"];
                
                $classe = $this->entityManager->getRepository(ClassOfStudy::class)->findOneByCode($studentClasse);
                $studentFilere = $classe->getDegree()->getFieldStudy();
                $studentFaculty = $studentFilere->getFaculty();
                
                 
      
                
                
                $filiere= $studentFilere->getName();
                $faculty= $studentFaculty->getName();
                $diplome= $classe->getDegree()->getName();
                $classe = $classe->getCode();
                $student = $data;
                $studentMat = $dataString["id"];
    
                //$output = json_encode($output,$depth=1000000); 
            $view = new ViewModel([
                'acadYr'=>$this->crtAcadYr->getCode(),
                'classe'=>$classe,
                'diplome'=>$diplome,
                'filiere'=>$filiere,
                'faculty'=>$faculty,
                'student'=>$student,

                'studentMat'=>$studentMat
                   
            ]);
            //var_dump($output); //exit();
            $view->setTerminal(true);
            return $view;       }
        catch(Exception $e)
        {
           $this->entityManager->getConnection()->rollBack();
            throw $e;
            
        }         
    }    
    
    public function stdregisteredbyclasseAction()
    {
        $datastring = $this->params()->fromQuery();
        $em         = $this->entityManager;
        $acadYr     = $this->crtAcadYr;
        $conn       = $em->getConnection();

        // Start the transaction here so commit()/rollBack() below always have one to act on
        $conn->beginTransaction();        
 
       // $this->entityManager->getConnection()->beginTransaction();
        try
        {  


            $registeredStd = $em->getRepository(AllYearsRegisteredStudentView::class)
                ->findBy(['class' => $datastring['classe'], 'acadYrId' => $acadYr->getId()]);

            $classe = $em->getRepository(ClassOfStudy::class)->findOneByCode($datastring['classe']);
            $sem    = $em->getRepository(Semester::class)->find($datastring['sem']);

            $currentYrCourses    = $this->findCourses($classe->getStudyLevel(), $classe->getDegree()->getCode(), $acadYr);
            $totalCredits        = $this->totalCreditsPerCycle($classe->getCode(), $sem, $acadYr);
            $totalCreditsPerYear = $this->totalCreditsPerYear($classe, $acadYr);

            $studyLevel   = $classe->getStudyLevel();
            $sem_rank     = $sem->getRanking();
            $isOddSem     = $sem_rank % 2 != 0;
            $specialDelib = ($datastring['isSpecialDelibAllow'] ?? 0) == 1;

            // =====================================================================
            // 1. Values that are identical for every student: compute ONCE
            // =====================================================================
            $totalCreditsCurrentSem = $this->totalCreditPerSem($classe->getCode(), $sem->getCode(), $acadYr);

            $nextSem = $isOddSem
                ? $em->getRepository(Semester::class)->findOneBy(['academicYear' => $acadYr, 'ranking' => $sem_rank + 1])
                : null;

            $creditRepo = $em->getRepository(ClassOfStudyHasSemester::class);
            $classCache = [$classe->getCode() => $classe];
            $courseInfo = [];

        foreach ($currentYrCourses as $course) 
        {
            if ($sem_rank % 2 != $course->getSemRanking() % 2
                || !$this->checkIscurrentYearSem($course->getSemId(), $acadYr)) {
                continue;
            }

            $sem_1        = $em->getRepository(Semester::class)->find($course->getSemId());
            $teachingUnit = $em->getRepository(TeachingUnit::class)->find($course->getTeachingUnitId());

            $code = $course->getClasse();
            $classCache[$code] ??= $em->getRepository(ClassOfStudy::class)->findOneByCode($code);
            $courseClass = $classCache[$code];

            $details = $creditRepo->findOneBy([
                'classOfStudy' => $courseClass,
                'teachingUnit' => $teachingUnit,
                'semester'     => $sem_1,
                'status'       => 1,
            ]);

            $isCurrentClassSubject = $this->checkIsCurrentClassSubject(
                $datastring['classe'], $sem->getCode(), $course->getId(), $acadYr
            );

            $classCredits = 0;
            if ($isCurrentClassSubject) {
                $d1 = $creditRepo->findOneBy([
                    'classOfStudy' => $classe,
                    'teachingUnit' => $teachingUnit,
                    'semester'     => $sem,
                    'status'       => 1,
                ]);
                $classCredits = $d1 ? $d1->getCredits() : 0;
            }

            $courseInfo[] = [
                'tuId'                  => $teachingUnit->getId(),
                'semId'                 => $sem_1->getId(),
                'codeUe'                => $course->getCodeUe(),
                'credits'               => $details ? $details->getCredits() : 0, // FIX: was not reset when missing
                'grades'                => $courseClass->getCycle()->getCycleLevel() <= 1
                                            ? ['F', 'E', 'D', 'D+', 'C-', null]
                                            : ['F', 'E', 'D', 'D+', 'C-', 'C', 'C+', null],
                'isCurrentClassSubject' => $isCurrentClassSubject,
                'classCredits'          => $classCredits,
            ];
        }

        // =====================================================================
        // 2. Load all per-student data in a few bulk queries
        // =====================================================================
        $studentIds = array_values(array_unique(array_map(fn ($v) => $v->getStudentId(), $registeredStd)));

        $students = [];
        foreach ($em->getRepository(Student::class)->findBy(['id' => $studentIds]) as $s) {
            $students[$s->getId()] = $s;
        }

        // All unit registrations for all students and courses, in ONE query.
        // Keyed "studentId-teachingUnitId-semesterId", keeping the highest noteFinal.
        $unitRegs = [];
        if ($courseInfo && $studentIds) {
            $rows = $em->createQueryBuilder()
                ->select('ur')
                ->from(UnitRegistration::class, 'ur')
                ->where('ur.student IN (:students)')
                ->andWhere('ur.teachingUnit IN (:tus)')
                ->andWhere('ur.semester IN (:sems)')
                ->andWhere("(ur.subject IS NULL OR ur.subject = ' ')")
                ->orderBy('ur.noteFinal', 'DESC')
                ->setParameter('students', $studentIds)
                ->setParameter('tus', array_values(array_unique(array_column($courseInfo, 'tuId'))))
                ->setParameter('sems', array_values(array_unique(array_column($courseInfo, 'semId'))))
                ->getQuery()
                ->getResult();

            foreach ($rows as $ur) {
                $key = $ur->getStudent()->getId() . '-' . $ur->getTeachingUnit()->getId() . '-' . $ur->getSemester()->getId();
                $unitRegs[$key] ??= $ur; // first row = highest noteFinal
            }
        }

        $indexByStudent = function (array $rows): array {
            $out = [];
            foreach ($rows as $r) {
                $out[$r->getStudent()->getId()] = $r;
            }
            return $out;
        };

        $semRegs = $indexByStudent(
            $em->getRepository(StudentSemRegistration::class)->findBy(['student' => $studentIds, 'semester' => $sem])
        );

        $nextSemRegs = $nextSem
            ? $indexByStudent($em->getRepository(StudentSemRegistration::class)->findBy(['student' => $studentIds, 'semester' => $nextSem]))
            : [];

        $adminRegs = !$isOddSem
            ? $indexByStudent($em->getRepository(AdminRegistration::class)->findBy(['student' => $studentIds, 'academicYear' => $acadYr]))
            : [];

        // =====================================================================
        // 3. Per-student computation: no more queries inside the course loop
        // =====================================================================
        $hydrator = new ReflectionHydrator();
        $student  = [];
        $grades   = [];
        $j        = 0;

        foreach ($registeredStd as $key => $value) {
            $registeredStd[$key] = $hydrator->extract($value);

            $std = $students[$value->getStudentId()] ?? null;
            if (!$std) {
                continue;
            }
            $stdId = $std->getId();

            $student[$j]['matricule'] = $value->getMatricule();

            $total_credits_sem           = 0;
            $total_credits_classe        = 0;
            $total_credits_cycle         = 0;
            $total_credits_valides_cycle = 0;
            $total_credits_valides_sem   = 0;
            $mps                         = 0;

            foreach ($courseInfo as $c) {
                $ur = $unitRegs[$stdId . '-' . $c['tuId'] . '-' . $c['semId']] ?? null;

                if (!$ur) {
                    if ($c['isCurrentClassSubject']) {
                        $student[$j][$c['codeUe']] = null;
                    }
                    continue;
                }

                $credits            = $c['credits'];
                $total_credits_sem += $credits;
                $mps               += $credits * $ur->getPoints();
                $grades             = $c['grades'];

                if (!in_array($ur->getGrade(), $grades)) {
                    $total_credits_valides_cycle += $credits;
                    $total_credits_valides_sem   += $credits;
                }

                if ($c['isCurrentClassSubject']) {
                    $student[$j][$c['codeUe']] = $ur->getGrade();
                    $total_credits_classe     += $c['classCredits'];
                }
            }

            $student[$j]['Cr']  = $total_credits_classe;
            $student[$j]['TCr'] = $total_credits_sem;
            $student[$j]['CrV'] = $total_credits_valides_sem;

            $mps = $total_credits_sem == 0 ? 0 : round($mps / $total_credits_sem, 2, PHP_ROUND_HALF_UP);
            $student[$j]['MPS'] = $mps;

            // ---------------- MPC ----------------
            $ssr = $semRegs[$stdId] ?? null;
            if ($ssr) {
                $total_credits_valides_cycle += $ssr->getNbCredtisCapitalizedPrevious();

                $ssr->setMpsCurrentSem($mps);
                $ssr->setTotalCreditRegisteredCurrentSem($total_credits_sem);
                $ssr->setTotalCreditRegisteredCurrentClass($total_credits_classe);
                $ssr->setNbCreditsCapitalizedCurrentSem($total_credits_valides_cycle);

                $sem_rank_mpc = $ssr->getCountingSemRegistration();

                if ($value->getIsStudentRepeating() == 1) {
                    // backlog marks are not needed for repeating students, so skip that query
                    $creditRegisteredCycle = $ssr->getTotalCreditRegisteredPreviousCycle();
                    $totalCreditsCycle     = $ssr->getTotalCreditsCyclePreviousYear();
                } else {
                    $creditRegisteredCycle = $ssr->getTotalCreditRegisteredPreviousCycle()
                        + $total_credits_sem
                        - $this->getStudentBacklogsMarks($std, $sem, $classe, $acadYr);
                    $totalCreditsCycle = $ssr->getTotalCreditsCyclePreviousYear() + $totalCreditsCurrentSem;
                }

                $ssr->setTotalCreditRegisteredCurrentCycle($creditRegisteredCycle);
                $total_credits_cycle = $totalCreditsCycle;

                if ($sem_rank_mpc == 0) {
                    $em->getConnection()->rollBack();
                    return new JsonModel([['ERROR_DIVISION_PAR_0_SEM_RANK' => $std->getMatricule()]]);
                }

                $mpc = ($ssr->getMpcPrevious() * ($sem_rank_mpc - 1) + $mps) / $sem_rank_mpc;

                if ($datastring['classe'] == 'MED7' && $sem_rank == 13) {
                    $total_credits_cycle = $this->computeSemRanking($sem_rank - 1) * 30;
                    $mpc = $ssr->getMpcPrevious();
                }

                $mpc = round($mpc, 2, PHP_ROUND_HALF_UP);
                $ssr->setMpcCurrentSem($mpc);
                $ssr->setAcademicProfile($this->computeMention($mpc));
                $ssr->setNbCreditsCapitalizedCurrentSem($total_credits_valides_sem);
                $ssr->setValidationPercentage(
                    ($creditRegisteredCycle == 0 || $total_credits_cycle == 0) // FIX: avoid division by zero
                        ? 0
                        : round(($total_credits_valides_cycle / $total_credits_cycle) * 100, 1, PHP_ROUND_HALF_UP)
                );

                // First semester of the year: prepare the next semester registration
                if ($isOddSem) {
                    $sem_rank_mpc++;

                    $next = $nextSemRegs[$stdId] ?? null;
                    if (!$next) {
                        $next = new StudentSemRegistration();
                        $next->setStudent($std);
                        $em->persist($next);
                    }

                    $next->setMpcPrevious($mpc);
                    $next->setSemester($nextSem);
                    $next->setNbCreditsCapitalizedPreviousSem($total_credits_valides_sem);
                    $next->setNbCredtisCapitalizedPrevious($total_credits_valides_cycle);
                    $next->setTotalCreditRegisteredPreviousSem($total_credits_sem);
                    $next->setTotalCreditRegisteredPreviousCycle($creditRegisteredCycle);
                    $next->setTotalCreditsCyclePreviousYear($total_credits_cycle);
                    $next->setCountingSemRegistration($sem_rank_mpc);
                    $next->setTotalCreditsCurrentClass($totalCreditsPerYear);
                }

                $student[$j]['MPC'] = $mpc; // FIX: was $students (typo), so MPC was never returned
            }

            // ---------------- Decision (second semester only) ----------------
            if (!$isOddSem) {
                $ratio = $total_credits_cycle == 0 ? 0 : $total_credits_valides_cycle / $total_credits_cycle;
                $adm   = $adminRegs[$stdId] ?? null;

                if ($adm) {
                    $ajr = false;

                    switch ($studyLevel) {
                        case 1:
                            $ajr = !$this->isCompulsorySubjectCleared($std, $classe, $grades, $acadYr)
                                || $ratio < 0.5;
                            break;
                        case 2:
                            $ajr = !$this->isCompulsorySubjectCleared($std, $classe, $grades, $acadYr)
                                || $this->isBacklogAvailable($std, $classe, $grades, $acadYr)
                                || ($total_credits_cycle - $total_credits_valides_cycle) > 30
                                || $ratio < 0.5;
                            break;
                        case 3:
                            $ajr = $this->isBacklogAvailable($std, $classe, $grades, $acadYr)
                                || $ratio < 1;
                            break;
                        case 4:
                            $ajr = !$this->isCompulsorySubjectCleared($std, $classe, $grades, $acadYr)
                                || $ratio < 0.6;
                            break;
                        case 5:
                            $ajr = !$this->isCompulsorySubjectCleared($std, $classe, $grades, $acadYr)
                                || $this->isBacklogAvailable($std, $classe, $grades, $acadYr)
                                || $ratio < 1;
                            break;
                        case 6:
                            // FIX: was passing $student (the results array) instead of $std
                            $ajr = $this->isBacklogAvailable($std, $classe, $grades, $acadYr)
                                || $ratio < 1;
                            break;
                    }

                    // Special deliberation overrides AJR for every level (same result as before,
                    // but only evaluated when it can actually change the decision)
                    if ($ajr && $specialDelib
                        && $this->isSpecialDelibAllow($std, $classe, $datastring['nbreUeDelibSpecial'], $acadYr, $grades)) {
                        $ajr = false;
                    }

                    $adm->setDecision($ajr ? 'AJR' : 'ADM');
                }
            }

            $j++;
        }
            

            $this->entityManager->flush();
            $this->entityManager->getConnection()->commit();
            
            //$output = json_encode($output,$depth=1000000); 
            $output = new JsonModel([
                    $student
            ]);
            //var_dump($output); //exit();
            return $output;       }
        catch(Exception $e)
        {
            if ($conn->isTransactionActive()) {
                $conn->rollBack(); 
            }
           
            throw $e;
            
        }
    }
    
    public function studentsByclasseAction()
    {
 
        $this->entityManager->getConnection()->beginTransaction();
        try
        {  
            $datastring = $this->params()->fromQuery(); 
            
            $registeredStd = $this->entityManager->getRepository(RegisteredStudentForActiveRegistrationYearView::class)->findBy(array("class"=>$datastring['classe']));
            $hydrator = new ReflectionHydrator();
            foreach($registeredStd  as $key=>$value)
            {
           

                $registeredStd[$key] = $hydrator->extract($value);  
                $registeredStd[$key]["attendance"]=1;
                
            }
            
            return new JsonModel([
               $registeredStd 
            ]);
        }
        catch(Exception $e)
        {
           $this->entityManager->getConnection()->rollBack();
            print($e->getMessage());
           throw $e;
            
        }        
        
    
    }
    
    public function importStudentPvAction()
    {
        $this->entityManager->getConnection()->beginTransaction();
        try
        {     
          
            /* Getting file name */
           $filename = $_FILES['file']['name'];
           /* Location */
           $location = './public/upload/';

           $csv_mimetypes = array(
               'text/csv',
               'application/csv',
               'text/comma-separated-values',
               'application/excel',
               'application/vnd.ms-excel',
               'application/vnd.msexcel',
            );
        // Check if fill type is allowed  
          if(!in_array($_FILES['file']['type'],$csv_mimetypes))
          {
             $result = false;

              $view = new JsonModel([
                $result
              ]);
              return $view; 
          }

            /* Upload file */
            move_uploaded_file($_FILES['file']['tmp_name'],$location.$filename);


            $reader = new Csv(); 
            $spreadsheet = $reader->load($location.$filename);
            $sheetData = $spreadsheet->getActiveSheet()->toArray();
            
            //set status to 0
            //Student is currently in draft mode
            $status = 0;
            if (!empty($sheetData)) {
                for ($i=1; $i<count($sheetData); $i++) { //skipping first row
                    $row["matricule"] = $sheetData[$i][0];
                    $row["classe"] = $sheetData[$i][1];
                    $row["mpc"] = $sheetData[$i][2];
                    $row["credits_capitalized"] = $sheetData[$i][3];
                    $row["total_credits_registered"] = $sheetData[$i][4];
                    $row["total_credits"] = $sheetData[$i][5];
                    $row["repeating"] = $sheetData[$i][6];
                    $row["count_sem_registration"] = $sheetData[$i][7];
                    
            $this->studentManager->stdAdminRegistration($row,$status,$row["repeating"],$this->crtAcadYr);
            $std = $this->entityManager->getRepository(Student::class)->findOneByMatricule($row["matricule"]);
            if($std)
                    $this->studentManager->stdSemesterRegistration($row["classe"],$std,$row["mpc"],$row["credits_capitalized"],$row["total_credits_registered"],$row["total_credits"],$row["count_sem_registration"],$this->crtAcadYr);            
                }
            }
            
    
            
        $this->entityManager->getConnection()->commit();
       

        $arr = array("name"=>$filename);
        $result = true;
        
          $view = new JsonModel([
              $result
         ]);
        
// Disable layouts; `MvcEvent` will use this View Model instead
       // $view->setTerminal(true);

        return $view;      
    }
    catch(Exception $e)
    {
       $this->entityManager->getConnection()->rollBack();
        throw $e;

    }
    }
    
    public function importStudentMpcAction()
    {
        $this->entityManager->getConnection()->beginTransaction();
        try
        {     
          
            /* Getting file name */
           $filename = $_FILES['file']['name'];
           /* Location */
           $location = './public/upload/';

           $csv_mimetypes = array(
               'text/csv',
               'application/csv',
               'text/comma-separated-values',
               'application/excel',
               'application/vnd.ms-excel',
               'application/vnd.msexcel',
            );
        // Check if fill type is allowed  
          if(!in_array($_FILES['file']['type'],$csv_mimetypes))
          {
             $result = false;

              $view = new JsonModel([
                $result
              ]);
              return $view; 
          }

            /* Upload file */
            move_uploaded_file($_FILES['file']['tmp_name'],$location.$filename);


            $delimiter = ';';
            $file = new \SplFileObject($location.$filename);
            $reader = new CsvReader($file,$delimiter);
            // Tell the reader that the first row in the CSV file contains column headers
            $reader->setHeaderRowNumber(0);
            $workflow = new Workflow($reader);

            // Create a writer: you need Doctrine’s EntityManager.
            $doctrineWriter = new DoctrineWriter($this->entityManager, Student::class);
            $doctrineWriter->disableTruncate();
            $workflow->addWriter($doctrineWriter,['matricule']);

        //set status to 0
        //Student is currently in draft mode
        $status = 0;
        foreach ($reader as $row) {

            
            $std = $this->entityManager->getRepository(Student::class)->findOneByMatricule($row["matricule"]);
            if($std)
                $this->studentManager->stdSemesterRegistration($row["classe"],$std,$row["mpc"],$row["credits_capitalized"],$row["total_credits_registered"],$row["total_credits"],$row["count_sem_registration"],$this->crtAcadYr);

        }
        
        $this->entityManager->flush();    
        $this->entityManager->getConnection()->commit();
       

        $arr = array("name"=>$filename);
        $result = true;
        
          $view = new JsonModel([
              $result
         ]);
        
// Disable layouts; `MvcEvent` will use this View Model instead
       // $view->setTerminal(true);

        return $view;      
    }
    catch(Exception $e)
    {
       $this->entityManager->getConnection()->rollBack();
        throw $e;

    }
    }    
    public function importStudentFinanceAction()
    {
        $this->entityManager->getConnection()->beginTransaction();
        try
        {     
          
            /* Getting file name */
           $filename = $_FILES['file']['name'];
           /* Location */
           $location = './public/upload/';

           $csv_mimetypes = array(
               'text/csv',
               'application/csv',
               'text/comma-separated-values',
               'application/excel',
               'application/vnd.ms-excel',
               'application/vnd.msexcel',
            );
        // Check if fill type is allowed  
          if(!in_array($_FILES['file']['type'],$csv_mimetypes))
          {
             $result = false;

              $view = new JsonModel([
                $result
              ]);
              return $view; 
          }

            // Upload file 
            move_uploaded_file($_FILES['file']['tmp_name'],$location.$filename);


            $delimiter = ';';
            $file = new \SplFileObject($location.$filename);
            $reader = new CsvReader($file,$delimiter);
            // Tell the reader that the first row in the CSV file contains column headers
            $reader->setHeaderRowNumber(0);
            $workflow = new Workflow($reader);

            // Create a writer: you need Doctrine’s EntityManager.
            $doctrineWriter = new DoctrineWriter($this->entityManager, Student::class);
            $doctrineWriter->disableTruncate();
            $workflow->addWriter($doctrineWriter,['matricule']);

        //set status to 0
        //Student is currently in draft mode
        $status = 0;
        foreach ($reader as $row) {

            $this->studentManager->updateStdFinancialInfos($row,$this->crtAcadYr);
       
        }
        
            
        $this->entityManager->getConnection()->commit();
       

        $arr = array("name"=>$filename);
        $result = true;
        
          $view = new JsonModel([
              $result
         ]);
        
// Disable layouts; `MvcEvent` will use this View Model instead
       // $view->setTerminal(true);

        return $view;      
    }
    catch(Exception $e)
    {
       $this->entityManager->getConnection()->rollBack();
        throw $e;

    }
    }
    public function importAdmittedStudentAction()
    {
        $this->entityManager->getConnection()->beginTransaction();
        try
        {     

            // Getting file name 
           $filename = $_FILES['file']['name'];
           // Location 
           $location = './public/upload/';

           $csv_mimetypes = array(
               'text/csv',
               'application/csv',
               'text/comma-separated-values',
               'application/excel',
               'application/vnd.ms-excel',
               'application/vnd.msexcel',
            );
        // Check if fill type is allowed  
          if(!in_array($_FILES['file']['type'],$csv_mimetypes))
          {
             $result = false;

              $view = new JsonModel([
                $result
              ]);
              return $view; 
          }

            // Upload file 
            move_uploaded_file($_FILES['file']['tmp_name'],$location.$filename);


            $reader = new Csv(); 
            $spreadsheet = $reader->load($location.$filename);
            $sheetData = $spreadsheet->getActiveSheet()->toArray();

            if (!empty($sheetData)) {
                for ($i=1; $i<count($sheetData); $i++) { //skipping first row
                    $row["nom"] = $sheetData[$i][0];
                    $row["prenom"] = $sheetData[$i][1];
                    $row["telephone"] = $sheetData[$i][2];
                    $row["classe"] = $sheetData[$i][3];
                    $row["frais_admission"] = $sheetData[$i][4];
                    $row["date_admission"] = $sheetData[$i][5];
                    $row["type_concours"] = $sheetData[$i][6];
                   

                    $this->studentManager->addAdmittedStudent($row,$this->crtAcadYr);

                }
            }


        $this->entityManager->getConnection()->commit();

        $result = true;

          $view = new JsonModel([
              $result
         ]);

// Disable layouts; `MvcEvent` will use this View Model instead
       // $view->setTerminal(true);

            return $view;      
        }
        catch(Exception $e)
        {
           $this->entityManager->getConnection()->rollBack();
            throw $e;

        }
    } 
    public function importstudentsAction()
    {
        $this->entityManager->getConnection()->beginTransaction();
        try
        {     
          
            /* Getting file name */
           $filename = $_FILES['file']['name'];
           /* Location */
           $location = './public/upload/';

           $csv_mimetypes = array(
               'text/csv',
               'application/csv',
               'text/comma-separated-values',
               'application/excel',
               'application/vnd.ms-excel',
               'application/vnd.msexcel',
            );
        // Check if fill type is allowed  
          if(!in_array($_FILES['file']['type'],$csv_mimetypes))
          {
             $result = false;

              $view = new JsonModel([
                $result
              ]);
              return $view; 
          }

            /* Upload file */
            move_uploaded_file($_FILES['file']['tmp_name'],$location.$filename);

            $reader = new Csv(); 
            $spreadsheet = $reader->load($location.$filename);
            $sheetData = $spreadsheet->getActiveSheet()->toArray();
            
            
  /*          $delimiter = ';';
            $file = new \SplFileObject($location.$filename);
            $reader = new CsvReader($file,$delimiter);
            // Tell the reader that the first row in the CSV file contains column headers
            $reader->setHeaderRowNumber(0);
            $workflow = new Workflow($reader);

            // Create a writer: you need Doctrine’s EntityManager.
            $doctrineWriter = new DoctrineWriter($this->entityManager, Student::class);
            $doctrineWriter->disableTruncate();
            $workflow->addWriter($doctrineWriter,['matricule']);
*/
            /*$step = new FilterStep();
            $filter = new OffsetFilter(1, 3);
            $step->add($filter);
            $workflow->addStep($step);*/

            //$workflow->process();




          //  $writer = new DoctrineWriter($this->entityManager,'Application:Student');

          //  $writer->prepare();

            // Iterate over the reader and write each row to the database
            
            if (!empty($sheetData)) {
                for ($i=1; $i<count($sheetData); $i++) { //skipping first row
                    $row["matricule"] = $sheetData[$i][0];
                    $row["classe"] = $sheetData[$i][1];
                    $row["nom"] = $sheetData[$i][2];
                    $row["prenom"] = $sheetData[$i][3];
                    $row["sexe"] = $sheetData[$i][4];
                    $row["date_naissance"] = $sheetData[$i][5];
                    $row["lieu_naissance"] = $sheetData[$i][6];
                    $row["std_num_tel"] = $sheetData[$i][7];
                    $row["father_num_tel"] = $sheetData[$i][8];
                    $row["mother_num_tel"] = $sheetData[$i][9];
                    $row["sponsor_num_tel"] = $sheetData[$i][10];
                    $row["mpc"] = 0;
                   
                    $std = $this->studentManager->addStudent($row);
                    $status = 1;
                    $this->studentManager->stdAdminRegistration($row,$status,0,$this->crtAcadYr);
                    $this->studentManager->stdPedagogicRegistration($row["classe"],$std);                    
                    $this->studentManager->stdSemesterRegistration($row["classe"],$std,$row["mpc"],0,0,0,0,$this->crtAcadYr);
                    
                    $this->entityManager->flush();
                    
                }
            

                   
                $odooSettings = $this->entityManager->getRepository(OdooSettings::class)->findAll();
                if(sizeof($odooSettings)>0)
                {
                    $odooSettings = $odooSettings[0];            
                    //Perform the odoo Sync only when it is activated
                    if($odooSettings->getActivateStatus())
                    {            
                        /***** Synchronisation des données avec Odoo - Ajout d'un règlement d'étudiant *****/;
                            $paramerter = ["user"=>$odooSettings->getLogin(),
                              "pass"=>$odooSettings->getPassword(),
                              "db"=>$odooSettings->getDatabaseName(),
                              "host"=>$odooSettings->getUrl()];

                          $odoo = new Synchronisation($paramerter);
                        $info = $odoo->connexionOdoo();
                        if($info["resultat"] == "success")
                        {  
                            for ($i=1; $i<count($sheetData); $i++) { //skipping first row
                                $row["matricule"] = $sheetData[$i][0];
                                $row["nom"] = $sheetData[$i][1];
                                $row["prenom"] = $sheetData[$i][2];
                                $row["date_naissance"] = $sheetData[$i][3];
                                $row["lieu_naissance"] = $sheetData[$i][4];
                                $row["classe"] = $sheetData[$i][5];
                                $row["fees"] = $sheetData[$i][6];
                                $row["debt"] = $sheetData[$i][7];
                                $row["mpc"] = $sheetData[$i][8];
                                
                                $data["odoo"] = $odoo->ajouterEtudiant($row["matricule"],$row["nom"]." ".$row["prenom"],"agenla@gmail.com","00000000","Yaoundé, Cameroun"); }			
                        }
                                        
                    } 
                }
            }
                
                
                       
  /*      foreach ($reader as $row) {
            //$id=$this->studentManager->getRegistrationID(10);
           
            $row_1 = array_slice($row, 0, 4);
            $data = array("matricule"=>$row["matricule"],"classe"=>$row["classe"],"fees"=>$row["fees"],"debt"=>$row["debt"]);
            $std = $this->studentManager->addStudent($row);
           
            
            $this->studentManager->stdAdminRegistration($data);
            $this->studentManager->stdPedagogicRegistration($row["classe"],$std);
            $this->studentManager->stdSemesterRegistration($row["classe"],$std,$row["mpc"]);
        }*/
        
            
        $this->entityManager->getConnection()->commit();
       

        $arr = array("name"=>$filename);
        $result = true;
        
          $view = new JsonModel([
              $result
         ]);
        
// Disable layouts; `MvcEvent` will use this View Model instead
       // $view->setTerminal(true);

        return $view;      
    }
    catch(Exception $e)
    {
       $this->entityManager->getConnection()->rollBack();
        throw $e;

    }
    }    
    public function furthersubjectregistrationAction()
    {
        $this->entityManager->getConnection()->beginTransaction();
        try
        {
           // if ($this->getRequest()->isPost()){
           
           // Retrieve form data from POST variables
	  $data = $this->params()->fromQuery(); 
          var_dump($data);          exit();
           // }
            
          $view = new JsonModel([
             
         ]);
        // Disable layouts; `MvcEvent` will use this View Model instead
        $view->setTerminal(true);

        return $view;            
            
        } 
        catch (Exception $ex) {
        $this->entityManager->getConnection()->rollBack();
        throw $ex;

        }       
    }
    public function printStdListAction()
    {
        $this->entityManager->getConnection()->beginTransaction();
        try
        {
           // if ($this->getRequest()->isPost()){
           
           // Retrieve form data from POST variables
	  $data = $this->params()->fromRoute();
          $acadYr =  $this->crtAcadYr;
          $classOfStudy = $this->entityManager->getRepository(ClassOfStudy::class)->findOneByCode($data["classeCode"]);
          $degree = $classOfStudy->getDegree();
          $fieldOfStudy= $degree->getFieldStudy();
          $faculty = $fieldOfStudy->getFaculty();
          $filiere = $fieldOfStudy->getName();
          $school = $faculty->getSchool();
          $classe = $data["classeCode"];
         
          $students = $this->entityManager->getRepository(AllYearsRegisteredStudentView::class)->findBy(array("class"=>$data["classeCode"],"acadYrId"=>$acadYr->getId(),"status"=>1));
                foreach($students as $key=>$value)
                {
                    $hydrator = new ReflectionHydrator();
                    $data = $hydrator->extract($value);
                    $students[$key] = $data;

                }
                
                $brandInfo = "Report generated with UdMAcademy By W-TECH(" . date("d-m-Y H:i") .")";
            
          $view = new ViewModel([
              "acadYr"=>$acadYr->getCode(),
              "students"=>$students,
              "school"=>$school->getName(),
              "faculty"=>$faculty->getName(),
              "filiere"=>$fieldOfStudy->getName(),
              "classe"=>$classe,
              "logo"=>$school->getLogo(),
              "schoolName"=>$school->getName(),
              "brandInfo" =>$brandInfo
              
             
         ]);
        // Disable layouts; `MvcEvent` will use this View Model instead
        $view->setTerminal(true);

        return $view;            
            
        } 
        catch (Exception $ex) {
        $this->entityManager->getConnection()->rollBack();
        throw $ex;

        }       
    } 
    
    public function clearUnitRegistrationDuplicatesAction()
    {
        $this->entityManager->getConnection()->beginTransaction();
        try
        {
           // if ($this->getRequest()->isPost()){
           
           // Retrieve form data from POST variables

          $acadYr =  $this->entityManager->getRepository(AcademicYear::class)->find($this->crtAcadYr->getId());
          $semesters = $this->entityManager->getRepository(Semester::class)->findByAcademicYear($acadYr);
        
          $students = $this->entityManager->getRepository(AllYearsRegisteredStudentView::class)->findAll(["acadYrId"=>$this->crtAcadYr->getId()]);
                foreach($students as $key=>$value)
                {
                    foreach($semesters as $sem)
                    {
                        
                        $std = $this->entityManager->getRepository(Student::class)->findOneByMatricule($value->getMatricule());
                        $classe= $this->entityManager->getRepository(AdminRegistration::class)->findOneBy(array("student"=>$std,"academicYear"=>$acadYr));
                        $classe = $classe->getClassOfStudy();

                        $subjects = $this->entityManager->getRepository(ClassOfStudyHasSemester::class)->findBy(array("classOfStudy"=>$classe,"semester"=>$sem));
                        foreach($subjects as $sub)
                        {
                            $unitRegistration = $this->entityManager->getRepository(UnitRegistration::class)->findBy(array("student"=>$std,"semester"=>$sem,'teachingUnit'=>$sub->getTeachingUnit(),'subject'=>[NULL," "]));
                            if(sizeof($unitRegistration)>1)
                            {
                                
                                for( $i=1;$i<sizeof($unitRegistration);$i++)
                                {
                                    
                                        $this->entityManager->remove($unitRegistration[$i]);
                                    
                                }


                            }
                        }
                    }
                    
                }
            
          $view = new JsonModel([
              
             "msge"=>true
         ]);
        // Disable layouts; `MvcEvent` will use this View Model instead
        //$view->setTerminal(true);
          $this->entityManager->flush();
          $this->entityManager->commit();
        return $view;            
            
        } 
        catch (Exception $ex) {
        $this->entityManager->getConnection()->rollBack();
        throw $ex;

        }          
    }
    
/**
     * Generate the photos (PNG + JPEG) of the registered students from the binary
     * stored in the database, and put them in public/zip/photos.zip.
     * The temporary image files are deleted once the zip is saved (to save disk space).
     *
     * Answers JSON:
     *   success: {"msge": true, "generated": 120, "skipped": 3}
     *   error  : HTTP 500 + {"msge": false, "message": "..."}  (shown in the "Générer les photos" dialog)
     */
    public function picturesGeneratorAction()
    {
        // Many photos can take time and memory
        @set_time_limit(600);
        @ini_set('memory_limit', '512M');

        try {
            // ---------- Folders (inside "public", where the "zip/photos.zip" link points) ----------
            $publicDir = dirname($_SERVER['SCRIPT_FILENAME']);          // .../wacademy/public (folder of index.php)
            $imgDir    = $publicDir . '\img\tmp';
            $zipDir    = $publicDir .'\img'. '\zip';
            $zipFile   = $zipDir . '/photos.zip';

            foreach ([$imgDir, $zipDir] as $dir) {
                if (!is_dir($dir) && !mkdir($dir, 0775, true)) {
                    throw new \RuntimeException("Impossible de créer le dossier « $dir ».");
                }
            }
            if (!extension_loaded('gd')) {
                throw new \RuntimeException("L'extension PHP GD n'est pas activée (extension=gd dans php.ini).");
            }

            // ---------- Zip: opened ONCE, created or emptied ----------
            $zip = new \ZipArchive();
            $res = $zip->open($zipFile, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
            if ($res !== true) {
                throw new \RuntimeException("Impossible de créer le fichier ZIP (code $res).");
            }

            $students  = $this->entityManager->getRepository(RegisteredStudentView::class)->findByStatus(1);
            $generated = 0;
            $skipped   = 0;
            $tmpFiles  = [];                                 // images to delete after the zip is saved

            foreach ($students as $value) {
                $stud = $this->entityManager->getRepository(Student::class)->findOneByMatricule($value->getId());
                if (!$stud || !$stud->getPhoto()) { $skipped++; continue; }

                // ---------- Read the photo (Doctrine BLOB = stream resource, or string) ----------
                $raw = $stud->getPhoto();
                if (is_resource($raw)) {
                    @rewind($raw);                          // the stream may already have been read
                    $raw = stream_get_contents($raw);
                }
                if ($raw === false || $raw === '') { $skipped++; continue; }

                // Stored as base64 text, or as raw binary: accept both
                $bin = $raw;
                $b64 = preg_replace('#^data:image/[a-z+]+;base64,#i', '', trim($raw));
                if (preg_match('#^[A-Za-z0-9+/=\r\n]+$#', $b64)) {
                    $decoded = base64_decode($b64, true);
                    if ($decoded !== false) { $bin = $decoded; }
                }

                $im = @imagecreatefromstring($bin);
                if (!$im) { $skipped++; continue; }         // not a readable image

                // Safe file name from the matricule
                $name    = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) $stud->getMatricule());
                $pngFile = $imgDir . '/' . $name . '.png';
                $jpgFile = $imgDir . '/' . $name . '.jpeg';

                // PNG: keep transparency; level 6 = good size/speed balance (0 = huge files)
                imagealphablending($im, false);
                imagesavealpha($im, true);
                $okPng = imagepng($im, $pngFile, 6);

                // JPEG: on a white background (JPEG has no transparency)
                $w = imagesx($im); $h = imagesy($im);
                $bg = imagecreatetruecolor($w, $h);
                imagefill($bg, 0, 0, imagecolorallocate($bg, 255, 255, 255));
                imagecopy($bg, $im, 0, 0, 0, 0, $w, $h);
                $okJpg = imagejpeg($bg, $jpgFile, 90);

                imagedestroy($bg);
                imagedestroy($im);                          // free the memory

                // Note: ZipArchive reads these files only when close() is called,
                // so they are deleted after close(), not here.
                if ($okPng) { $zip->addFromString($name . '.png',  file_get_contents($pngFile)); }
                if ($okJpg) { $zip->addFromString($name . '.jpeg', file_get_contents($jpgFile)); }
                if (is_file($pngFile)) { @unlink($pngFile); }   // delete the PNG file created
                if (is_file($jpgFile)) { @unlink($jpgFile); }   // delete the JPEG file created
            }

            if ($generated === 0) {
                $zip->close();
                throw new \RuntimeException("Aucune photo valide n'a été trouvée dans la base de données.");
            }
            $saved = $zip->close();



            if (!$saved) {
                throw new \RuntimeException("Le fichier ZIP n'a pas pu être enregistré.");
            }

            return new JsonModel([
                "msge"      => true,
                "generated" => $generated,
                "skipped"   => $skipped,
            ]);

        } catch (\Throwable $ex) {
            // HTTP 500 + message: shown in the dialog ("La génération des photos a échoué")
            $this->getResponse()->setStatusCode(500);
            return new JsonModel([
                "msge"    => false,
                "message" => $ex->getMessage(),
            ]);
        }
    }    
    
   
    public function studentsDataGeneratorAction()
    {
        $this->entityManager->getConnection()->beginTransaction();
        try
        {
           // create spreadsheet header
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle("UdMAcademy By ppwangun");
            $sheet->setCellValue('A1', 'Matricule');
            $sheet->setCellValue('B1', 'Genre');
            $sheet->setCellValue('C1', 'Nom');
            $sheet->setCellValue('D1', 'Prénom');
            $sheet->setCellValue('E1', 'Classe');
            $sheet->setCellValue('F1', 'Tel Etudiant');
            $sheet->setCellValue('G1', 'Email');
            $sheet->setCellValue('H1', 'Date de naissance');
            $sheet->setCellValue('I1', 'Lieu de naissance');
            $sheet->setCellValue('J1', 'Région d\'origine');
            $sheet->setCellValue('K1', 'Nationnalité');
            $sheet->setCellValue('L1', 'Réligion');
            $sheet->setCellValue('M1', 'Status matrimonial');
            $sheet->setCellValue('N1', 'Satatut d\'emploi');
            $sheet->setCellValue('O1', 'Nom du père');
            $sheet->setCellValue('P1', 'Tel père');
            $sheet->setCellValue('Q1', 'Email du père');
            $sheet->setCellValue('R1', 'Nom de la mère');
            $sheet->setCellValue('T1', 'Tel de la mère');
            $sheet->setCellValue('U1', 'Email de la mère');
            $sheet->setCellValue('V1', 'Nom du sponsor');
            $sheet->setCellValue('X1', 'Tel du sponsor');
            $sheet->setCellValue('X1', 'Email du sponsor');            
            
          
           // Retrieve all registered students
          //start writting from the 2nd row
          $i=2;

          $students = $this->entityManager->getRepository(AllYearsRegisteredStudentView::class)->findBy(["acadYrId"=>$this->crtAcadYr->getId()]);
          foreach($students as $std)
          {
             $sheet->setCellValue([1, $i], $std->getMatricule());
             $sheet->setCellValue([2, $i], $std->getGender());
             $sheet->setCellValue([3, $i], $std->getNom());
          $sheet->setCellValue([4, $i], $std->getPrenom());
             $sheet->setCellValue([5, $i], $std->getclass());
             $sheet->setCellValue([6, $i], $std->getStdPhoneNumber());
             $sheet->setCellValue([7, $i], $std->getEmail());
             $sheet->setCellValue([8, $i], $std->getBirthDate());
             $sheet->setCellValue([9, $i], $std->getBornPlace());
             $sheet->setCellValue([10, $i], $std->getRegionOfOrigin());
             $sheet->setCellValue([11, $i], $std->getNationality());
             $sheet->setCellValue([12, $i], $std->getReligion());
             $sheet->setCellValue([13, $i], $std->getMaritalStatus());
             $sheet->setCellValue([14, $i], $std->getWorkingStatus());
             $sheet->setCellValue([15, $i], $std->getFatherName());
             $sheet->setCellValue([16, $i], $std->getFatherPhoneNumber());
             $sheet->setCellValue([17, $i], $std->getFatherEmail()); 
             $sheet->setCellValue([18, $i], $std->getMotherName());
             $sheet->setCellValue([19, $i], $std->getMotherPhoneNumber());
             $sheet->setCellValue([20, $i], $std->getMotherEmail());   
             $sheet->setCellValue([21, $i], $std->getSponsorName());
             $sheet->setCellValue([22, $i], $std->getSponsorPhoneNumber());
             $sheet->setCellValue([23, $i], $std->getSponsorEmail());             
             
             
             
             $i++;
          }
          
                
          $writer = new Xlsx($spreadsheet);
          $writer->save($_SERVER["DOCUMENT_ROOT"].'/zip/studentsDetails.xlsx');
          $view = new JsonModel([
              
             "msge"=>true
         ]);
        // Disable layouts; `MvcEvent` will use this View Model instead
        //$view->setTerminal(true);
          $this->entityManager->commit();
        return $view;            
            
        } 
        catch (Exception $ex) {
        $this->entityManager->getConnection()->rollBack();
        throw $ex;

        }          
    }  
 public function resetPedagogicRegistrationAction()
    {
        $this->entityManager->getConnection()->beginTransaction();
        try
        {
           // if ($this->getRequest()->isPost()){
           
           // Retrieve form data from POST variables
            $data = $this->params()->fromQuery();  

          $acadYr =  $this->entityManager->getRepository(AcademicYear::class)->findOneBy(array("onlineRegistrationDefaultYear"=>1));
          $semesters = $this->entityManager->getRepository(Semester::class)->findByAcademicYear($acadYr);
          $student = $this->entityManager->getRepository(Student::class)->findOneByMatricule($data["matricule"]);       
          $adminRegistration = $this->entityManager->getRepository(AdminRegistration::class)->findOneBy(array("student"=>$student,"academicYear"=>$acadYr));
          /*$semToClasse = $this->entityManager->getRepository(SemesterAssociatedToClass::class)->findByClassOfStudy($adminRegistration->getClassOfStudy());
          $i=0;
          foreach($semToClasse as $sem)
          {
              $semesters[$i] = $sem->getSemester();
              $i++;
          }*/
          $adminRegistration->setStatus(2);
          $this->resetAcademicRegistration($student,$semesters);
          
          $this->entityManager->flush();
          $this->entityManager->commit();
            
          $view = new JsonModel([
              
             "msge"=>true
         ]);
        // Disable layouts; `MvcEvent` will use this View Model instead
        //$view->setTerminal(true);
          
        return $view;            
            
        } 
        catch (Exception $ex) {
        $this->entityManager->getConnection()->rollBack();
        throw $ex;

        }          
    }  
    
    public function resetAdministrativeRegistrationAction()
    {
        $this->entityManager->getConnection()->beginTransaction();
        try
        {
           // if ($this->getRequest()->isPost()){
           
           // Retrieve form data from POST variables
            $data = $this->params()->fromQuery();  

          $acadYr =  $this->entityManager->getRepository(AcademicYear::class)->findOneBy(array("onlineRegistrationDefaultYear"=>1));
          $semesters = $this->entityManager->getRepository(Semester::class)->findByAcademicYear($acadYr);
                  
          $student = $this->entityManager->getRepository(Student::class)->findOneByMatricule($data["matricule"]);
          $adminRegistration = $this->entityManager->getRepository(AdminRegistration::class)->findOneBy(array("student"=>$student,"academicYear"=>$acadYr));
          /*$semToClasse = $this->entityManager->getRepository(SemesterAssociatedToClass::class)->findByClassOfStudy($adminRegistration->getClassOfStudy());
          $i=0;
          foreach($semToClasse as $sem)
          {
              $semesters[$i] = $sem->getSemester();
              $i++;
          }*/
          
          $adminRegistration->setStatus(0);
          $this->resetAcademicRegistration($student,$semesters);
          $this->entityManager->flush();
          $this->entityManager->commit();
            
          $view = new JsonModel([
              
             "msge"=>true
         ]);
        // Disable layouts; `MvcEvent` will use this View Model instead
        //$view->setTerminal(true);
          
        return $view;            
            
        } 
        catch (Exception $ex) {
        $this->entityManager->getConnection()->rollBack();
        throw $ex;

        }          
    }  
    public function suspendRegistrationAction()
    {
        $this->entityManager->getConnection()->beginTransaction();
        try
        {
           // if ($this->getRequest()->isPost()){
           
           // Retrieve form data from POST variables
            $data = $this->params()->fromQuery();  

          $acadYr =  $this->entityManager->getRepository(AcademicYear::class)->findOneBy(array("onlineRegistrationDefaultYear"=>1));
          $semesters = $this->entityManager->getRepository(Semester::class)->findByAcademicYear($acadYr);
                  
          $student = $this->entityManager->getRepository(Student::class)->findOneByMatricule($data["matricule"]);
          $adminRegistration = $this->entityManager->getRepository(AdminRegistration::class)->findOneBy(array("student"=>$student,"academicYear"=>$acadYr));
          $adminRegistration->setStatus(4);
          $this->resetAcademicRegistration($student,$semesters);
          $this->entityManager->flush();
          $this->entityManager->commit();
            
          $view = new JsonModel([
              
             "msge"=>true
         ]);
        // Disable layouts; `MvcEvent` will use this View Model instead
        //$view->setTerminal(true);
          
        return $view;            
            
        } 
        catch (Exception $ex) {
        $this->entityManager->getConnection()->rollBack();
        throw $ex;

        }          
    } 
    
    public function leaveTrainingAction()
    {
        $this->entityManager->getConnection()->beginTransaction();
        try
        {
           // if ($this->getRequest()->isPost()){
           
           // Retrieve form data from POST variables
            $data = $this->params()->fromQuery();  

          $acadYr =  $this->entityManager->getRepository(AcademicYear::class)->findOneBy(array("onlineRegistrationDefaultYear"=>1));
          $semesters = $this->entityManager->getRepository(Semester::class)->findByAcademicYear($acadYr);
                  
          $student = $this->entityManager->getRepository(Student::class)->findOneByMatricule($data["matricule"]);
          $adminRegistration = $this->entityManager->getRepository(AdminRegistration::class)->findOneBy(array("student"=>$student,"academicYear"=>$acadYr));
          $adminRegistration->setStatus(5);
          
          $this->entityManager->flush();
          $this->entityManager->commit();
            
          $view = new JsonModel([
              
             "msge"=>true
         ]);
        // Disable layouts; `MvcEvent` will use this View Model instead
        //$view->setTerminal(true);
          
        return $view;            
            
        } 
        catch (Exception $ex) {
        $this->entityManager->getConnection()->rollBack();
        throw $ex;

        }          
    }     
    private function resetAcademicRegistration($student,$semesters)
    {
        foreach($semesters as $sem)
        {
            $unitRegistrations =  $this->entityManager->getRepository(UnitRegistration::class)->findBy(array("semester"=>$sem,"student"=>$student));
            foreach($unitRegistrations as $unitR)
            {
                if($unitR->getIsRepeated()!=1)
                    $this->entityManager->remove($unitR);
            }
        }
    }
    
    
    public function saveRegistrationAction()
    {
        $this->entityManager->getConnection()->beginTransaction();
        try
        {
            if ($this->getRequest()->isPost()){

            $studentDetails= $this->params()->fromPost();



            $studentMat= $this->sessionContainer->userId;
            $student = $this->entityManager->getRepository(Student::class)->findOneByMatricule($studentMat);
            $academicYear = $this->entityManager->getRepository(AcademicYear::class)->findByOnlineRegistrationDefaultYear(1);
            $adminRegistration = $this->entityManager->getRepository(AdminRegistration::class)->findOneBy(array("academicYear"=>$academicYear,"student"=>$student));

            //$file = addcslashes(file_get_contents($_FILES["image"]["tmp_name"]));
            //$file = addslashes(file_get_contents($studentDetails["imageSrc"]));
            // Check file size not exceed 65ko
            //$image_base64 = base64_encode(file_get_contents($_FILES['imageSrc']['tmp_name']));
            // Check file size not exceed 65ko
            if (isset($_FILES['imageSrc']['tmp_name'])&&($_FILES["imageSrc"]["size"] > 100000)) {
                
                $view = new ViewModel([
                    "studentName"=>$studentDetails["nom"]." ".$studentDetails["prenom"],
                    "studentClasse"=>$studentDetails["classe"] ,
                    "studentTraining"=>$studentDetails["training"],
                    //"studentFiliere"=>$studentDetails["filiere"],
                    "studentFaculty"=>$studentDetails["faculty"],
                    "student"=>json_encode($studentDetails)
                ]);
                return $view;
 
            }
           //redirect form if non valid 
           if(!$this->validateFormData($studentDetails))
           {
               $this->redirect()->toRoute("newStudentRegistration");
               return;
           }   
            if (!empty($_FILES['imageSrc']['tmp_name'])&&($_FILES["imageSrc"]["size"] < 100000))
            {
                $image_base64 = base64_encode(file_get_contents($_FILES['imageSrc']['tmp_name']));
                $student->setPhoto($image_base64);
            }

            

            $student->setNom($studentDetails["nom"]);
            $student->setPrenom($studentDetails["prenom"]);
            //$date_naissance = date("Y-m-d",$studentDetails["birthdate"]);
            // $date = new \DateTime($studentDetails["dateOfBirth"]);
            //$student->setDateOfBirth($date);
            $student->setBornAt($studentDetails["bornAt"]);
            $student->setPhoneNumber($studentDetails["phoneNumber"]);
            $student->setGender($studentDetails["gender"]);
            $student->setEmail($studentDetails["email"]);
            $student->setRegionOfOrigin($studentDetails["regionOfOrigin"]);
            $student->setNationality($studentDetails["nationality"]);
            $student->setReligion($studentDetails["religion"]);
            $student->setLanguage($studentDetails["language"]);
            $student->setMaritalStatus($studentDetails["maritalStatus"]);
            $student->setWorkingStatus($studentDetails["workingStatus"]);
            $student->setHandicap((isset($studentDetails["handicap1"])&&!empty($studentDetails["handicap1"])?$studentDetails["handicap1"]:"NON"));

            $student->setfatherName($studentDetails["fatherName"]);
            $student->setFatherProfession($studentDetails["fatherProfession"]);
            $student->setFatherPhoneNumber($studentDetails["fatherPhoneNumber"]);
            $student->setFatherEmail($studentDetails["fatherEmail"]);
            $student->setFatherCountry($studentDetails["fatherCountry"]);
            $student->setFatherCity($studentDetails["fatherCity"]);

            $student->setMotherName($studentDetails["motherName"]);
            $student->setMotherProfession($studentDetails["motherProfession"]);
            $student->setMotherPhoneNumber($studentDetails["motherPhoneNumber"]);
            $student->setMotherEmail($studentDetails["motherEmail"]);
            $student->setMotherCountry($studentDetails["motherCountry"]);
            $student->setMotherCity($studentDetails["motherCity"]);

            $student->setSponsorName($studentDetails["sponsorName"]);
            $student->setSponsorProfession($studentDetails["sponsorProfession"]);
            $student->setSponsorPhoneNumber($studentDetails["sponsorPhoneNumber"]);
            $student->setSponsorEmail($studentDetails["sponsorEmail"]);
            $student->setSponsorCountry($studentDetails["sponsorCountry"]);
            $student->setSponsorCity($studentDetails["sponsorCity"]);

            $student->setLastSchool($studentDetails["lastSchool"]);
            $student->setEnteringDegree($studentDetails["enteringDegree"]);
            $student->setDegreeId($studentDetails["degreeId"]);

            $student->setDegreeOption($studentDetails["degreeOption"]);
            $student->setDegreeExamCenter($studentDetails["degreeExamCenter"]);
            $student->setDegreeSession($studentDetails["degreeSession"]);
            $student->setDegreeJuryNumber($studentDetails["degreeJuryNumber"]);
            $student->setDegreeReferenceId($studentDetails["degreeReferenceId"]);


            $student->setSportiveInformation($studentDetails["sport"]);
            $student->setCulturalInformation($studentDetails["cultural"]);
            $student->setAssociativeInformation($studentDetails["association"]);
            $student->setItKnowledge($studentDetails["computer"]);


            //perform student administrative registration and update registration status to 2
            $data["matricule"]=$studentMat;
            $data["classe"]=$studentDetails["classe"];

            //Set status to 1
            $status = 2;

            $adminRegistration = $this->studentManager->stdAdminRegistration($data,$status); 
            $currentDate = date_create(date('Y-m-d H:i:s'));
            $adminRegistration->setRegisteringDate($currentDate);
            //Sending class code to session variable
            $this->sessionContainer->classeCode =  $studentDetails["classe"];


            $this->entityManager->flush();
            $this->entityManager->getConnection()->commit();
            $this->redirect()->toRoute('insPedagogique');
        }
        $this->redirect()->toRoute('studentRegistration');
            $view = new ViewModel([

           ]);
            return $view;
        }
        catch(Exception $e)
        {
           $this->entityManager->getConnection()->rollBack();
            throw $e;
            
        } 

        // Disable layouts; `MvcEvent` will use this View Model instead
        //$view->setTerminal(true);

                    

    }     
    
    private function findCourses($studyLevel,$degreeCode,$acadYr)
    {
        return $this->entityManager->createQuery('SELECT e FROM Application\Entity\CurrentYearTeachingUnitView e'
               // .' WHERE e.studyLevel <= :studyLevel AND e.acadYrId = :acadYrId AND e.degreeCode like :degreeCode')
                .' WHERE e.studyLevel <= :studyLevel AND e.acadYrId = :acadYrId ')
                //        .' WHERE e.studyLevel <= :studyLevel and e.degreeCode like :degreeCode')
                ->setParameter('studyLevel', $studyLevel)
                ->setParameter('acadYrId', $acadYr->getId())
                //->setParameter('degreeCode', $degreeCode)

                ->getResult();
    }
    
    //this function takes as paramter class and course and returns truve if the subject belongs to the class
    private function checkIsCurrentClassSubject($classe,$sem,$courseID,$acadYr)
    {
          
        return $this->entityManager->getRepository(CurrentYearTeachingUnitView::class)
                ->findOneBy(array("classe"=>$classe,"semester"=>$sem,"id"=>$courseID,"acadYrId"=>$acadYr->getId()));

       
        
    }
    private function checkIscurrentYearSem($sem,$acadYr)
    {
       // $acadYr = $this->entityManager->getRepository(AcademicYear::class)
        //        ->findOneByIsDefault(1);
        return $this->entityManager->getRepository(Semester::class)
                ->findOneBy(array("academicYear"=>$acadYr,"id"=>$sem));
    }
    
    
    private function computeMention($mpc)
    {
        $profilAcademic = $this->entityManager->getRepository(ProfileAcademic::class)->findAll();
        foreach($profilAcademic as $prof)
        {
            if($mpc>=$prof->getMinval()&& $mpc<=$prof->getMaxval()) return $prof->getGrade();
        }
    } 
    
    
    private function computeSemRanking($rank)
    {
        if($rank==6) return 6;
        if($rank==11) return 1;
        if($rank==12) return 2;
        if($rank==13) return 3;
        if($rank==14) return 4;
        return $rank%6;
        
    } 
    
    private function totalCreditPerSem($classe,$sem,$acadYr)
    {
        
        $courses = $this->entityManager->getRepository(CurrentYearTeachingUnitView::class)->findBy(array("classe"=>$classe,"semester"=>$sem,"acadYrId"=>$acadYr->getId(),"isPreviousYearSubject"=>0));
        $credits=0;
        
        foreach($courses as $course)
        {
           
            $credits+=$course->getCredits();
        }
       
        return $credits;
    }
    
    private function totalCreditsPerCycle($classe,$sem,$acadYr)
    {
        $sem_rank = $sem->getRanking();
        $credits = 0;
        //$credits = $this->totalCreditPerSem($classe, $sem->getCode());
        $classe = $this->entityManager->getRepository(ClassOfStudy::class)->findOneBy(array("code"=>$classe));
        //$acadYr = $this->entityManager->getRepository(AcademicYear::class)->findOneBy(array("isDefault"=>1));
        $studyLevel = $classe->getStudyLevel(); 
        
        $degree = $classe->getDegree();
        $cycle = 0;
        if($studyLevel<=3) $beginingCycle =1;
        if($studyLevel>3 && $studyLevel<=5) $beginingCycle = 4;
        if($studyLevel>5) $beginingCycle= 6;
        for($i=$studyLevel;$i>=$beginingCycle;$i--)
        {
            $classe = $this->entityManager->getRepository(ClassOfStudy::class)->findOneBy(array("studyLevel"=>$i,"degree"=>$degree));
           
            $semesters = $this->entityManager->getRepository(SemesterAssociatedToClass::class)->findBy(array("classOfStudy"=>$classe,"academicYear"=>$acadYr)); 
            
            foreach($semesters as $sem)
            {
               if($sem->getSemester()->getRanking()<=$sem_rank)
                $credits += $this->totalCreditPerSem($classe->getCode(), $sem->getSemester()->getCode(),$acadYr);
                
            }
 
        }
 
        return $credits;
    }
    
    //Total credit for the current class. All semesters are included
    private function totalCreditsPerYear($classe,$acadYr)
    {

        $credits = 0;
        //$credits = $this->totalCreditPerSem($classe, $sem->getCode());
        
        //$acadYr = $this->entityManager->getRepository(AcademicYear::class)->findOneBy(array("isDefault"=>1));
        $studyLevel = $classe->getStudyLevel(); 

        $semesters = $this->entityManager->getRepository(SemesterAssociatedToClass::class)->findBy(array("classOfStudy"=>$classe,"academicYear"=>$acadYr)); 
            
        foreach($semesters as $sem)
        {
 
            $credits += $this->totalCreditPerSem($classe->getCode(), $sem->getSemester()->getCode(),$acadYr);

        }

        
        return $credits;

    } 

    //Calculates the total credits failed in the current class
    private function totalCreditsRegisteredCurrentClass($std,$classe,$acadYr)
    {
        $totalCredits = 0;

       
       // $acadYr = $this->entityManager->getRepository(AcademicYear::class)->findOneBy(array("isDefault"=>1));
        $semesters = $this->entityManager->getRepository(SemesterAssociatedToClass::class)->findBy(array("classOfStudy"=>$classe,"academicYear"=>$acadYr)); 
        foreach($semesters as $sem)
        {         
            $unitRegistration = $this->entityManager->getRepository(UnitRegistration::class)->findBy(array("student"=>$std,"semester"=>$sem->getSemester(),"subject"=>[NULL," "]));
         
            foreach ($unitRegistration as $unitR)
            {
                $credits  = $this->entityManager->getRepository(ClassOfStudyHasSemester::class)->findOneBy(array("teachingUnit"=>$unitR->getTeachingUnit(),"semester"=>$sem->getSemester(),"classOfStudy"=>$classe));
                if($credits)
                    $totalCredits += $credits->getCredits();
            }
          
        }

          
        return $totalCredits;
    }    

    //Calculates the total credits failed in the current class
    private function totalCreditsSucceed($std,$classe,$acadYr,$failedsGrades)
    {
        $totalCredits = 0;

       
        //$acadYr = $this->entityManager->getRepository(AcademicYear::class)->findOneBy(array("isDefault"=>1));
        $semesters = $this->entityManager->getRepository(SemesterAssociatedToClass::class)->findBy(array("classOfStudy"=>$classe,"academicYear"=>$acadYr)); 
        foreach($semesters as $sem)
        {         
            $unitRegistration = $this->entityManager->getRepository(UnitRegistration::class)->findBy(array("student"=>$std,"semester"=>$sem->getSemester(),"subject"=>[NULL," "]));
         
            foreach ($unitRegistration as $unitR)
            {
                if(!in_array($unitR->getGrade(),$failedsGrades))
                {
                    $credits  = $this->entityManager->getRepository(ClassOfStudyHasSemester::class)->findOneBy(array("teachingUnit"=>$unitR->getTeachingUnit(),"semester"=>$sem->getSemester(),"classOfStudy"=>$classe));
                    if($credits)
                        $totalCredits += $credits->getCredits();
                }
            }
          
        }
        return $totalCredits;
    }
    //Calculates the total credits failed in the current class
    private function totalCreditsFailed($std,$classe,$acadYr,$failedsGrades)
    {
        $totalCredits = 0;
        $grades = [];

 
        $acadYr = $this->entityManager->getRepository(AcademicYear::class)->findOneBy(array("isDefault"=>1));
        $semesters = $this->entityManager->getRepository(Semester::class)->findBy(array("academicYear"=>$acadYr)); 
        foreach($semesters as $sem)
        {         
            $unitRegistration = $this->entityManager->getRepository(UnitRegistration::class)->findBy(array("student"=>$std,"semester"=>$sem,"subject"=>[NULL," "]));
         
            foreach ($unitRegistration as $unitR)
            {
                if(in_array($unitR->getGrade(),$failedsGrades))
                //if($unitR->getGrade()=="F"||$unitR->getGrade()=="E"||$unitR->getGrade()==" "||$unitR->getGrade()==NULL)
                {
                    $credits  = $this->entityManager->getRepository(ClassOfStudyHasSemester::class)->findOneBy(array("teachingUnit"=>$unitR->getTeachingUnit(),"semester"=>$sem,"classOfStudy"=>$classe));
                    if($credits)
                        $totalCredits += $credits->getCredits();
                }
            }
          
        }
       
        return $totalCredits;
    }
    //this function takes as parameter, student and classe 
    //It checks wtether or not student has non validated subject from previous classes
    private function isBacklogAvailable($student,$classe,$failedsGrades,$acadYr)
    {
        // level of the current classe 
        $studyLevel = $classe->getStudyLevel();
        //As we are planing to check 
        $degree = $classe->getDegree();
        
        //$acadYr = $this->entityManager->getRepository(AcademicYear::class)->findOneBy(array("isDefault"=>1));
        if($studyLevel<=3) $beginingCycle =1;
        if($studyLevel>3 && $studyLevel<=5) $beginingCycle = 4;
        if($studyLevel>5) $beginingCycle= 6;
        
        for($i=$beginingCycle;$i<$studyLevel;$i++)
        {
            $classe = $this->entityManager->getRepository(ClassOfStudy::class)->findOneBy(array("degree"=>$degree,"studyLevel"=>$i));
            
            $semesters = $this->entityManager->getRepository(SemesterAssociatedToClass::class)->findBy(array("classOfStudy"=>$classe,"academicYear"=>$acadYr)); 
            foreach($semesters as $sem)
            {
                $unitRegistrations =  $this->entityManager->getRepository(UnitRegistration::class)->findBy(array("semester"=>$sem->getSemester(),"student"=>$student,"subject"=>[NULL," "]));    

                    foreach($unitRegistrations as $unitR)
                        if(in_array($unitR->getGrade(),$failedsGrades))
                            return true;
            }
        }

        
        return false;
    } 
    
    private function isCompulsorySubjectCleared($student,$classe,$failedsGrades,$acadYr)
    {
        $totalCredits = 0;

       
        //$acadYr = $this->entityManager->getRepository(AcademicYear::class)->findOneBy(array("isDefault"=>1));
        $semesters = $this->entityManager->getRepository(SemesterAssociatedToClass::class)->findBy(array("classOfStudy"=>$classe,"academicYear"=>$acadYr)); 
        foreach($semesters as $sem)
        {         
            $unitRegistration = $this->entityManager->getRepository(UnitRegistration::class)->findBy(array("student"=>$student,"semester"=>$sem->getSemester(),"subject"=>[NULL," "]));
         
            foreach ($unitRegistration as $unitR)
            {
                if($unitR->getTeachingUnit()->getIsCompulsory()==1)
                {  
                    if(in_array($unitR->getGrade(),$failedsGrades)) { 
                            return false;
                    }
                }
            }
          
        }
        return true;
    } 
    
    private function isSpecialDelibAllow($std,$classe,$nbreSubjects,$acadYr,$failedsGrades)
    {
        $totalCredits = 0;

       
        //$acadYr = $this->entityManager->getRepository(AcademicYear::class)->findOneBy(array("isDefault"=>1));
        $semesters = $this->entityManager->getRepository(SemesterAssociatedToClass::class)->findBy(array("classOfStudy"=>$classe,"academicYear"=>$acadYr)); 
        foreach($semesters as $sem)
        {         
            $unitRegistration = $this->entityManager->getRepository(UnitRegistration::class)->findBy(array("student"=>$std,"semester"=>$sem->getSemester(),"subject"=>[NULL," "]));
         
            foreach ($unitRegistration as $unitR)
            {
                if(in_array($unitR->getGrade(),$failedsGrades))
                {
                    $credits  = $this->entityManager->getRepository(ClassOfStudyHasSemester::class)->findOneBy(array("teachingUnit"=>$unitR->getTeachingUnit(),"semester"=>$sem->getSemester(),"classOfStudy"=>$classe));
                    if($credits)
                        $totalCredits ++;
                }
            }
          
        }
        if($totalCredits<=$nbreSubjects) return true;
        return false;
    }   
    
     private function  getStudentBacklogsMarks($std,$sem,$classe,$acadYr)
    {
        $flag =false;
        $total_credits = 0;
        $mps = 0;
        $total_credits_valides = 0;
        $k=0;
        $credits = 0;
        
        if($sem->getRanking()%2==0) 
            $maxRanking = $sem->getRanking()-2;
        else $maxRanking = $sem->getRanking()-1;
             //hjh               
        for($rank=1;$rank<=$maxRanking;$rank++)
        {          
            if($rank%2==$sem->getRanking()%2)
            { 
                $sems = $this->entityManager->getRepository(Semester::class)->findByRanking($rank);
                foreach($sems as $sem)
                {
                    //Retrive all courses to which student is registered for a given semester
                    if($sem->getAcademicYear()->getId()==$acadYr->getId())
                    {   
                    $backlogs = $this->entityManager->getRepository(UnitRegistration::class)->findBy(array("student"=>$std,"semester"=>$sem,"subject"=>[NULL," "]));
                    foreach($backlogs as $unitR)
                    {
                        $coshs= $this->entityManager->getRepository(ClassOfStudyHasSemester::class)->findOneBy(array("teachingUnit"=>$unitR->getTeachingUnit(),"semester"=>$sem,"status"=>1));
                        if($coshs)
                        $credits  +=$coshs->getCredits();
                    }

                    }
                }
            }
        }
       
        return $credits;
    }
}    


<?php
namespace Teacher\Service;

use Application\Entity\AcademicYear;
use Application\Entity\Admission;
use Application\Entity\AdminRegistration;
use Application\Entity\TeachingUnit;
use Application\Entity\Subject;
use Application\Entity\ClassOfStudy;
use Application\Entity\Student;
use Application\Entity\Semester;
use Application\Entity\RegisteredStudentView;
use Application\Entity\CurrentYearUeExamsView;
use Application\Entity\CurrentYearSubjectExamsView;
use Application\Entity\CurrentYearTeachingUnitView;
use Application\Entity\ClassOfStudyHasSemester;
use Application\Entity\UnitRegistration;
use Application\Entity\StudentSemRegistration;
use Application\Entity\UserManagesClassOfStudy;
use Application\Entity\Degree;
use Application\Entity\Faculty;
use Application\Entity\SubjectRegistrationView;
use Application\Entity\GradeValueRange;
use Application\Entity\TeacherPaymentRate;
use Application\Entity\PaymentTeachingAssignmentMethod;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

use Patrickmaken\Web2Sms\Client as W2SClient;
use Patrickmaken\AvlyText\Client as AVTClient;

use Laminas\Http\Request;
use Laminas\Http\Client;

use Laminas\Hydrator\ReflectionHydrator;


use Laminas\Http\Header\Date;

/* 
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */




class TeacherManager {
    
    private $entityManager;



    public function __construct($entityManager)
    {
        $this->entityManager = $entityManager;
       
    }
   public function getCurrentYearCode()
   {
       $acadyr = $this->entityManager->getRepository(AcademicYear::class)->findOneByIsDefault(1);
       return $acadyr.getCode(); 
       
   }
   
   public function getCurrentYearID()
   {
       $acadyr = $this->entityManager->getRepository(AcademicYear::class).findOneByID(1);
       return $acadyr->getId();
       
   }
   public function getCurrentYear()
   {
       $acadyr = $this->entityManager->getRepository(AcademicYear::class)->findOneByIsDefault(1);
       return $acadyr;
       
   } 
   
   public function setVacationPaymentMethod($subject,$paymentgridId,$paymentMethod,$amount)
   {

            //very if a payment method is assigned to the subject
            if(!$subject->getPaymentTeachingAssignment()) 
            {   //crate a new payment method
                
                $pymtMethod = new PaymentTeachingAssignmentMethod(); 
                //verifuy if the payment metgod is based on academic ranking
                if($paymentMethod==0)
                {
                    $pymtRate = $this->entityManager->getRepository(TeacherPaymentRate::class)->find($paymentgridId);
                    $pymtMethod->setPaymentMethod("ACADEMIC_RANK");
                    $pymtMethod->setTeacherPaymentRate($pymtRate);
                    $pymtMethod->setAmount(NULL);
                }
                elseif($paymentMethod==1)
                {
                    $pymtMethod->setPaymentMethod("FORFAIT");
                    $pymtMethod->setAmount($amount);
                }
                $this->entityManager->persist($pymtMethod);
                $subject->setPaymentTeachingAssignment($pymtMethod);

            }else //update an already existing payment method
            {
                $pymtMethod = $subject->getPaymentTeachingAssignment(); 
                if($paymentMethod==0)
                {;
                    $pymtRate = $this->entityManager->getRepository(TeacherPaymentRate::class)->find($paymentgridId); 
                    $pymtMethod->setPaymentMethod("ACADEMIC_RANK"); 
                    $pymtMethod->setTeacherPaymentRate($pymtRate);
                    $pymtMethod->setAmount(NULL);
                }
                elseif($paymentMethod==1)
                {
                    $pymtMethod->setPaymentMethod("FORFAIT");
                    $pymtMethod->setAmount($amount);
                }                                    

            }
    
   }
   

    public function sendMail($sender,$password,$host,$port,$destAddresses,$subject,$mpdfContent)
    {
        // --- Build the PDF ---
        $mpdf = new \Mpdf\Mpdf(['format' => 'A4-L']);
        $mpdf->WriteHTML($mpdfContent);
        $mpdf->SetWatermarkText("Université des Montagnes");
        $mpdf->showWatermarkText = true;
        $pdfContent = $mpdf->Output('', 'S');          // 'S' = return the PDF as a string, nothing saved on disk

        // --- Send the email ---
        $mail = new PHPMailer(true);                   // true = throw exceptions on errors
        try {
            $mail->isSMTP();
            $mail->Host       = $host;      // your SMTP server
            $mail->SMTPAuth   = true;
            $mail->Username   = $sender;
            $mail->Password   = $password;   // never write the password in the code
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = $port;
            $mail->CharSet    = 'UTF-8';               // accents in subject and body

            $mail->setFrom($sender, 'Université des Montagnes');
            foreach($destAddresses as $email):
                $mail->addAddress($email);
            endforeach;
            
            // $mail->addCC('...');  $mail->addBCC('...');

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = '<p><b>Bonjour,</b></p><p>Veuillez trouver ci-joint votre emploi du temps.</p>'
                    . '<p>Cordialement</p>'
                    . '<p><b>Le service de  scolarité</b></p>';
            $mail->AltBody = "Bonjour,\nVeuillez trouver ci-joint votre emploi du temps.";

            // Attach the PDF directly from memory
            $mail->addStringAttachment($pdfContent, 'emploi-du-temps.pdf', PHPMailer::ENCODING_BASE64, 'application/pdf');

            $mail->send();
            echo 'Email envoyé';
        } catch (MailException $e) {
            error_log('Email error: ' . $mail->ErrorInfo);
            echo 'Erreur lors de l\'envoi : ' . $mail->ErrorInfo;
        } 
    }

  
   
   }
                   
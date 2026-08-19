<?php

use App\Http\Controllers\Api\AdmissionController;
use App\Http\Controllers\Api\AdmissionNoteController;
use App\Http\Controllers\Api\AntenatalVisitController;
use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AvatarController;
use App\Http\Controllers\Api\BedController;
use App\Http\Controllers\Api\ConsultationController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DeliveryController;
use App\Http\Controllers\Api\ImagingExamController;
use App\Http\Controllers\Api\ImagingOrderController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\LabOrderController;
use App\Http\Controllers\Api\LabTestController;
use App\Http\Controllers\Api\MedicationController;
use App\Http\Controllers\Api\PatientController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\PrescriptionController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Controllers\Api\StaffController;
use App\Http\Controllers\Api\StockMovementController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\WardController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);
Route::post('/desktop/login', [AuthController::class, 'desktopLogin'])->middleware('throttle:6,1');
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/desktop/logout', [AuthController::class, 'desktopLogout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::put('/me', [AuthController::class, 'updateProfile']);
    Route::put('/me/password', [AuthController::class, 'updatePassword']);

    Route::get('/dashboard', DashboardController::class);
    Route::get('/staff', [StaffController::class, 'index']);

    Route::post('/users/{user}/avatar', [AvatarController::class, 'upload']);
    Route::delete('/users/{user}/avatar', [AvatarController::class, 'destroy']);

    Route::middleware('permission:patients.view')->group(function () {
        Route::get('/patients', [PatientController::class, 'index']);
        Route::get('/patients/{patient}', [PatientController::class, 'show']);
    });
    Route::middleware('permission:patients.manage')->group(function () {
        Route::post('/patients', [PatientController::class, 'store']);
        Route::put('/patients/{patient}', [PatientController::class, 'update']);
        Route::delete('/patients/{patient}', [PatientController::class, 'destroy']);
        Route::post('/patients/{patient}/avatar', [PatientController::class, 'uploadAvatar']);
        Route::delete('/patients/{patient}/avatar', [PatientController::class, 'destroyAvatar']);
    });

    Route::middleware('permission:appointments.view')->group(function () {
        Route::get('/appointments', [AppointmentController::class, 'index']);
        Route::get('/appointments/{appointment}', [AppointmentController::class, 'show']);
    });
    Route::middleware('permission:appointments.manage')->group(function () {
        Route::post('/appointments', [AppointmentController::class, 'store']);
        Route::put('/appointments/{appointment}', [AppointmentController::class, 'update']);
        Route::delete('/appointments/{appointment}', [AppointmentController::class, 'destroy']);
    });

    Route::middleware('permission:consultations.view')->group(function () {
        Route::get('/consultations', [ConsultationController::class, 'index']);
        Route::get('/consultations/{consultation}', [ConsultationController::class, 'show']);
    });
    Route::middleware('permission:consultations.manage')->group(function () {
        Route::post('/consultations', [ConsultationController::class, 'store']);
        Route::put('/consultations/{consultation}', [ConsultationController::class, 'update']);
        Route::delete('/consultations/{consultation}', [ConsultationController::class, 'destroy']);
    });

    Route::get('/services', [ServiceController::class, 'index']);
    Route::middleware('permission:services.manage')->group(function () {
        Route::post('/services', [ServiceController::class, 'store']);
        Route::put('/services/{service}', [ServiceController::class, 'update']);
        Route::delete('/services/{service}', [ServiceController::class, 'destroy']);
    });

    Route::middleware('permission:invoices.view')->group(function () {
        Route::get('/invoices', [InvoiceController::class, 'index']);
        Route::get('/invoices/{invoice}', [InvoiceController::class, 'show']);
        Route::get('/invoices/{invoice}/pdf', [InvoiceController::class, 'pdf']);
    });
    Route::middleware('permission:invoices.manage')->group(function () {
        Route::post('/invoices', [InvoiceController::class, 'store']);
        Route::delete('/invoices/{invoice}', [InvoiceController::class, 'destroy']);
    });
    Route::middleware('permission:payments.manage')->post('/invoices/{invoice}/payments', [PaymentController::class, 'store']);

    Route::get('/wards', [WardController::class, 'index']);
    Route::get('/wards/{ward}', [WardController::class, 'show']);
    Route::get('/beds', [BedController::class, 'index']);
    Route::middleware('permission:wards.manage')->group(function () {
        Route::post('/wards', [WardController::class, 'store']);
        Route::put('/wards/{ward}', [WardController::class, 'update']);
        Route::delete('/wards/{ward}', [WardController::class, 'destroy']);
        Route::post('/beds', [BedController::class, 'store']);
        Route::put('/beds/{bed}', [BedController::class, 'update']);
    });

    Route::middleware('permission:admissions.view')->group(function () {
        Route::get('/admissions', [AdmissionController::class, 'index']);
        Route::get('/admissions/{admission}', [AdmissionController::class, 'show']);
    });
    Route::middleware('permission:admissions.manage')->group(function () {
        Route::post('/admissions', [AdmissionController::class, 'store']);
        Route::post('/admissions/{admission}/discharge', [AdmissionController::class, 'discharge']);
        Route::post('/admissions/{admission}/notes', [AdmissionNoteController::class, 'store']);
    });

    Route::middleware('permission:maternity.view')->group(function () {
        Route::get('/antenatal-visits', [AntenatalVisitController::class, 'index']);
        Route::get('/antenatal-visits/{antenatalVisit}', [AntenatalVisitController::class, 'show']);
        Route::get('/deliveries', [DeliveryController::class, 'index']);
        Route::get('/deliveries/{delivery}', [DeliveryController::class, 'show']);
    });
    Route::middleware('permission:maternity.manage')->group(function () {
        Route::post('/antenatal-visits', [AntenatalVisitController::class, 'store']);
        Route::post('/deliveries', [DeliveryController::class, 'store']);
    });

    Route::get('/lab-tests', [LabTestController::class, 'index']);
    Route::get('/lab-tests/{labTest}', [LabTestController::class, 'show']);
    Route::middleware('permission:laboratory.manage')->group(function () {
        Route::post('/lab-tests', [LabTestController::class, 'store']);
        Route::put('/lab-tests/{labTest}', [LabTestController::class, 'update']);
        Route::delete('/lab-tests/{labTest}', [LabTestController::class, 'destroy']);
    });

    Route::middleware('permission:laboratory.view')->group(function () {
        Route::get('/lab-orders', [LabOrderController::class, 'index']);
        Route::get('/lab-orders/{labOrder}', [LabOrderController::class, 'show']);
    });
    Route::middleware('permission:laboratory.manage')->group(function () {
        Route::post('/lab-orders', [LabOrderController::class, 'store']);
        Route::post('/lab-orders/{labOrder}/collect', [LabOrderController::class, 'collect']);
        Route::post('/lab-orders/{labOrder}/results', [LabOrderController::class, 'recordResults']);
        Route::post('/lab-orders/{labOrder}/cancel', [LabOrderController::class, 'cancel']);
    });

    Route::get('/imaging-exams', [ImagingExamController::class, 'index']);
    Route::get('/imaging-exams/{imagingExam}', [ImagingExamController::class, 'show']);
    Route::middleware('permission:imaging.manage')->group(function () {
        Route::post('/imaging-exams', [ImagingExamController::class, 'store']);
        Route::put('/imaging-exams/{imagingExam}', [ImagingExamController::class, 'update']);
        Route::delete('/imaging-exams/{imagingExam}', [ImagingExamController::class, 'destroy']);
    });

    Route::middleware('permission:imaging.view')->group(function () {
        Route::get('/imaging-orders', [ImagingOrderController::class, 'index']);
        Route::get('/imaging-orders/{imagingOrder}', [ImagingOrderController::class, 'show']);
    });
    Route::middleware('permission:imaging.manage')->group(function () {
        Route::post('/imaging-orders', [ImagingOrderController::class, 'store']);
        Route::post('/imaging-orders/{imagingOrder}/results', [ImagingOrderController::class, 'recordResults']);
        Route::post('/imaging-orders/{imagingOrder}/cancel', [ImagingOrderController::class, 'cancel']);
    });

    Route::middleware('permission:pharmacy.view')->group(function () {
        Route::get('/medications', [MedicationController::class, 'index']);
        Route::get('/medications/{medication}', [MedicationController::class, 'show']);
        Route::get('/stock-movements', [StockMovementController::class, 'index']);
    });
    Route::middleware('permission:pharmacy.manage')->group(function () {
        Route::post('/medications', [MedicationController::class, 'store']);
        Route::put('/medications/{medication}', [MedicationController::class, 'update']);
        Route::delete('/medications/{medication}', [MedicationController::class, 'destroy']);
        Route::post('/medications/{medication}/stock-movements', [StockMovementController::class, 'store']);
    });

    Route::middleware('permission:prescriptions.view')->group(function () {
        Route::get('/prescriptions', [PrescriptionController::class, 'index']);
        Route::get('/prescriptions/{prescription}', [PrescriptionController::class, 'show']);
    });
    Route::middleware('permission:prescriptions.manage')->group(function () {
        Route::post('/prescriptions', [PrescriptionController::class, 'store']);
        Route::post('/prescriptions/{prescription}/cancel', [PrescriptionController::class, 'cancel']);
        Route::post('/prescriptions/{prescription}/dispense', [PrescriptionController::class, 'dispense']);
    });

    Route::middleware('permission:reports.view')->prefix('reports')->group(function () {
        Route::get('/revenue', [ReportController::class, 'revenue']);
        Route::get('/patients', [ReportController::class, 'patients']);
        Route::get('/appointments', [ReportController::class, 'appointments']);
        Route::get('/clinical-activity', [ReportController::class, 'clinicalActivity']);
        Route::get('/inventory', [ReportController::class, 'inventory']);
    });

    Route::middleware('permission:users.manage')->group(function () {
        Route::apiResource('users', UserController::class)->except(['show']);
        Route::get('/users/{user}', [UserController::class, 'show']);
        Route::post('/users/{user}/activate', [UserController::class, 'activate']);
        Route::post('/users/{user}/deactivate', [UserController::class, 'deactivate']);
        Route::get('/roles', [RoleController::class, 'index']);
    });
});

<?php

use App\Http\Controllers\ChangeRequestAttachmentController;
use App\Http\Controllers\ChangeRequestController;
use App\Http\Controllers\ChangeRequestMessageAttachmentController;
use App\Http\Controllers\ChangeRequestMessageController;
use App\Http\Controllers\ClaimController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\CompanyAccountController;
use App\Http\Controllers\ContractController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentReceiptController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectAttachmentController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectPaymentController;
use App\Http\Controllers\ProjectStudyFileController;
use App\Http\Controllers\ProjectStageController;
use App\Http\Controllers\QuotationController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');

    Route::resource('clients', ClientController::class);
    Route::resource('projects', ProjectController::class);
    Route::resource('change-requests', ChangeRequestController::class);
    Route::post('change-requests/{changeRequest}/approve', [ChangeRequestController::class, 'approve'])->name('change-requests.approve');
    Route::post('change-requests/{changeRequest}/start-work', [ChangeRequestController::class, 'startWork'])->name('change-requests.start-work');
    Route::post('change-requests/{changeRequest}/complete', [ChangeRequestController::class, 'complete'])->name('change-requests.complete');
    Route::post('change-requests/{changeRequest}/messages', [ChangeRequestMessageController::class, 'store'])->name('change-requests.messages.store');
    Route::resource('quotations', QuotationController::class);
    Route::resource('contracts', ContractController::class);
    Route::resource('claims', ClaimController::class);
    Route::post('claims/{claim}/issue-invoice', [ClaimController::class, 'issueInvoice'])->name('claims.issue-invoice');
    Route::resource('invoices', InvoiceController::class);
    Route::resource('company-accounts', CompanyAccountController::class)->except('destroy');
    Route::resource('departments', DepartmentController::class)->except('show');

    Route::get('quotations/{quotation}/print', [QuotationController::class, 'print'])->name('quotations.print');
    Route::get('quotations/{quotation}/export-word', [QuotationController::class, 'exportWord'])->name('quotations.export-word');
    Route::post('contracts/{contract}/approve', [ContractController::class, 'approve'])->name('contracts.approve');
    Route::post('contracts/{contract}/activate', [ContractController::class, 'activate'])->name('contracts.activate');
    Route::get('contracts/{contract}/print', [ContractController::class, 'print'])->name('contracts.print');
    Route::get('contracts/{contract}/export-word', [ContractController::class, 'exportWord'])->name('contracts.export-word');
    Route::get('claims/{claim}/print', [ClaimController::class, 'print'])->name('claims.print');
    Route::get('invoices/{invoice}/print', [InvoiceController::class, 'print'])->name('invoices.print');

    Route::get('projects/{project}/stages/create', [ProjectStageController::class, 'create'])->name('projects.stages.create');
    Route::post('projects/{project}/stages', [ProjectStageController::class, 'store'])->name('projects.stages.store');
    Route::get('project-stages/{projectStage}/edit', [ProjectStageController::class, 'edit'])->name('project-stages.edit');
    Route::put('project-stages/{projectStage}', [ProjectStageController::class, 'update'])->name('project-stages.update');
    Route::delete('project-stages/{projectStage}', [ProjectStageController::class, 'destroy'])->name('project-stages.destroy');

    Route::get('projects/{project}/attachments/create', [ProjectAttachmentController::class, 'create'])->name('projects.attachments.create');
    Route::post('projects/{project}/attachments', [ProjectAttachmentController::class, 'store'])->name('projects.attachments.store');
    Route::get('project-attachments/{projectAttachment}/edit', [ProjectAttachmentController::class, 'edit'])->name('project-attachments.edit');
    Route::put('project-attachments/{projectAttachment}', [ProjectAttachmentController::class, 'update'])->name('project-attachments.update');
    Route::delete('project-attachments/{projectAttachment}', [ProjectAttachmentController::class, 'destroy'])->name('project-attachments.destroy');

    Route::get('projects/{project}/study-files/create', [ProjectStudyFileController::class, 'create'])->name('projects.study-files.create');
    Route::post('projects/{project}/study-files', [ProjectStudyFileController::class, 'store'])->name('projects.study-files.store');
    Route::get('project-study-files/{projectStudyFile}/edit', [ProjectStudyFileController::class, 'edit'])->name('project-study-files.edit');
    Route::put('project-study-files/{projectStudyFile}', [ProjectStudyFileController::class, 'update'])->name('project-study-files.update');
    Route::delete('project-study-files/{projectStudyFile}', [ProjectStudyFileController::class, 'destroy'])->name('project-study-files.destroy');
    Route::get('project-study-files/{projectStudyFile}/viewer', [ProjectStudyFileController::class, 'viewer'])
        ->middleware('signed')
        ->name('project-study-files.viewer');
    Route::get('project-study-files/{projectStudyFile}/stream', [ProjectStudyFileController::class, 'stream'])
        ->middleware('signed')
        ->name('project-study-files.stream');

    Route::delete('change-request-attachments/{changeRequestAttachment}', [ChangeRequestAttachmentController::class, 'destroy'])->name('change-request-attachments.destroy');
    Route::get('change-request-message-attachments/{changeRequestMessageAttachment}', [ChangeRequestMessageAttachmentController::class, 'show'])->name('change-request-message-attachments.show');

    Route::get('projects/{project}/payments/create', [ProjectPaymentController::class, 'create'])->name('projects.payments.create');
    Route::post('projects/{project}/payments', [ProjectPaymentController::class, 'store'])->name('projects.payments.store');
    Route::get('project-payments/{projectPayment}/edit', [ProjectPaymentController::class, 'edit'])->name('project-payments.edit');
    Route::put('project-payments/{projectPayment}', [ProjectPaymentController::class, 'update'])->name('project-payments.update');
    Route::delete('project-payments/{projectPayment}', [ProjectPaymentController::class, 'destroy'])->name('project-payments.destroy');

    Route::get('project-payments/{projectPayment}/receipts/create', [PaymentReceiptController::class, 'create'])->name('project-payments.receipts.create');
    Route::post('project-payments/{projectPayment}/receipts', [PaymentReceiptController::class, 'store'])->name('project-payments.receipts.store');
    Route::get('payment-receipts/{paymentReceipt}', [PaymentReceiptController::class, 'show'])->name('payment-receipts.show');
    Route::get('payment-receipts/{paymentReceipt}/edit', [PaymentReceiptController::class, 'edit'])->name('payment-receipts.edit');
    Route::put('payment-receipts/{paymentReceipt}', [PaymentReceiptController::class, 'update'])->name('payment-receipts.update');
    Route::delete('payment-receipts/{paymentReceipt}', [PaymentReceiptController::class, 'destroy'])->name('payment-receipts.destroy');
    Route::get('payment-receipts/{paymentReceipt}/print', [PaymentReceiptController::class, 'print'])->name('payment-receipts.print');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

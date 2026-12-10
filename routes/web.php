<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\RolePermissionController;
use App\Http\Controllers\FormalController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\PDFController;
use App\Http\Controllers\LsidRegisterController;
use App\Http\Controllers\TodoController;
use App\Http\Controllers\CaseMessageController;
use App\Http\Controllers\SystemSettingController;
use App\Http\Controllers\ActController;
use App\Http\Controllers\EndorsedResultDocumentController;
use App\Http\Controllers\CaseSummaryController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('registration-information', function () {
    return view('regInfo');
});

Route::get('privacy-policy', function () {
    return view('privacy');
});

// Route::get('/dashboards', [DashboardController::class, 'index'])->name('dashboard.index');

Route::prefix('mne')->middleware(['auth', 'verified', 'check.password.change'])->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.index')->middleware('permission:Admin Dashboard');
    Route::view('/workspace', 'dashboard.admin.workspace')->name('workspace');
    Route::get('/dashboard-2', [DashboardController::class, 'dashboardTwo'])->name('dashboard.two')->middleware('permission:View Dashboard 2');
    Route::get('/todos', [TodoController::class, 'index'])->name('todos.index')->middleware('permission:View ToDo List');
    Route::post('/todos', [TodoController::class, 'store'])->name('todos.store')->middleware('permission:Create ToDo Task');
    Route::patch('/todos/{todo}/status', [TodoController::class, 'updateStatus'])->name('todos.status')->middleware('permission:Update ToDo Task');
    Route::patch('/follow-up-tasks/{followUpIntervention}/status', [TodoController::class, 'updateFollowUpStatus'])->name('follow-up-tasks.status')->middleware('permission:Update ToDo Task');
    Route::get('/case-messages', [CaseMessageController::class, 'index'])->name('case-messages.index')->middleware('permission:View Case Messages');
    Route::get('/case-messages/cases/{formalCase}', [CaseMessageController::class, 'show'])->name('case-messages.show')->middleware('permission:View Case Messages');
    Route::post('/case-messages/cases/{formalCase}', [CaseMessageController::class, 'store'])->name('case-messages.store')->middleware('permission:Send Case Message|Reply Case Message');
    Route::patch('/case-messages/threads/{thread}/resolve', [CaseMessageController::class, 'resolve'])->name('case-messages.resolve')->middleware('permission:Resolve Case Message');

    Route::get('category-management', [CategoryController::class, 'categories'])->name('dashboard.categories')->middleware('permission:View Categories');  
    Route::post('categories', [CategoryController::class, 'categoryAdd'])->name('categories.add')->middleware('permission:Add Category');  
    Route::put('categories/{category}', [CategoryController::class, 'categoryUpdate'])->name('categories.update')->middleware('permission:Edit Category');  
    Route::delete('categories/{category}', [CategoryController::class, 'categoryDelete'])->name('categories.delete')->middleware('permission:Delete Category');  

    Route::get('district-management', [DashboardController::class, 'districts'])->name('dashboard.districts')->middleware('permission:View Districts');  
    Route::post('districts', [DashboardController::class, 'districtAdd'])->name('districts.add')->middleware('permission:Add District');  
    Route::put('districts/{district}', [DashboardController::class, 'districtUpdate'])->name('districts.update')->middleware('permission:Edit District');  
    Route::delete('districts/{district}', [DashboardController::class, 'districtDelete'])->name('districts.delete')->middleware('permission:Delete District');  

    Route::get('pngo-management', [DashboardController::class, 'pngos'])->name('dashboard.pngos')->middleware('permission:View PNGOs');  
    Route::post('pngos', [DashboardController::class, 'pngoAdd'])->name('pngos.add')->middleware('permission:Add PNGO');  
    Route::put('pngos/{pngo}', [DashboardController::class, 'pngoUpdate'])->name('pngos.update')->middleware('permission:Edit PNGO');  
    Route::delete('pngos/{pngo}', [DashboardController::class, 'pngoDelete'])->name('pngos.delete')->middleware('permission:Delete PNGO');  
    Route::get('court-management', [DashboardController::class, 'courts'])->name('dashboard.courts')->middleware('permission:View Courts');
    Route::post('courts', [DashboardController::class, 'courtAdd'])->name('courts.add')->middleware('permission:Add Court');
    Route::put('courts/{court}', [DashboardController::class, 'courtUpdate'])->name('courts.update')->middleware('permission:Edit Court');
    Route::delete('courts/{court}', [DashboardController::class, 'courtDelete'])->name('courts.delete')->middleware('permission:Delete Court');
    Route::get('act-management', [ActController::class, 'index'])->name('acts.index')->middleware('permission:View Acts');
    Route::get('acts/create', [ActController::class, 'create'])->name('acts.create')->middleware('permission:Add Act');
    Route::post('acts', [ActController::class, 'store'])->name('acts.store')->middleware('permission:Add Act');
    Route::get('acts/{act}/edit', [ActController::class, 'edit'])->name('acts.edit')->middleware('permission:Edit Act');
    Route::put('acts/{act}', [ActController::class, 'update'])->name('acts.update')->middleware('permission:Edit Act');
    Route::get('system-settings', [SystemSettingController::class, 'index'])->name('system-settings.index')->middleware('permission:View System Settings');
    Route::put('system-settings', [SystemSettingController::class, 'update'])->name('system-settings.update')->middleware('permission:Update System Settings');

    Route::get('/user-management', [UserController::class, 'index'])->name('users.index')->middleware('permission:View Users');  
    Route::post('addUser', [UserController::class, 'addUser'])->name('addUser')->middleware('permission:Add User');  
    Route::post('getUserDetails', [UserController::class, 'getUserDetails'])->name('getUserDetails')->middleware('permission:View User Details');  
    Route::post('updateUserDetails', [UserController::class, 'updateUserDetails'])->name('updateUserDetails')->middleware('permission:Edit User');  
    Route::get('/users/{userId}/permissions', [UserController::class, 'viewUserPermissions'])->middleware('permission:View User Permissions');  
    Route::get('/users/{id}/edit-permissions', [UserController::class, 'editPermissions'])->name('users.edit-permissions')->middleware('permission:Edit User Permissions');  
    Route::post('/users/{id}/update-permissions', [UserController::class, 'updatePermissions'])->name('users.update-permissions')->middleware('permission:Update User Permissions');  
    Route::get('/my-profile', [UserController::class, 'myProfile'])->name('users.my-profile'); //->middleware('permission:My Profile') 
    Route::post('/change-my-password', [UserController::class, 'changePassword'])->name('users.change-my-password'); //->middleware('permission:My Profile') 

    Route::get('role-management', [RoleController::class, 'roles'])->name('dashboard.roles')->middleware('permission:View Roles');  
    Route::post('roles', [RoleController::class, 'roleAdd'])->name('roles.add')->middleware('permission:Add Role');  
    Route::put('roles/{role}', [RoleController::class, 'roleUpdate'])->name('roles.update')->middleware('permission:Edit Role');  
    Route::delete('roles/{role}', [RoleController::class, 'roleDelete'])->name('roles.delete')->middleware('permission:Delete Role');  

    Route::get('/permissions', [PermissionController::class, 'index'])->name('permissions.list')->middleware('permission:View Permissions');  
    Route::post('/permissions', [PermissionController::class, 'store'])->name('permissions.add')->middleware('permission:Add Permission');  
    Route::put('/permissions/{id}', [PermissionController::class, 'update'])->name('permissions.update')->middleware('permission:Edit Permission');  
    Route::delete('/permissions/{id}', [PermissionController::class, 'destroy'])->name('permissions.delete')->middleware('permission:Delete Permission');  

    Route::get('roles-and-permissions', [RolePermissionController::class, 'index'])->name('roles.permissions')->middleware('permission:Manage Role Permissions');  
    Route::get('role/{role}/permissions', [RolePermissionController::class, 'viewPermissions'])->middleware('permission:View Role Permissions');  
    Route::get('role/{role}/edit-permissions', [RolePermissionController::class, 'editPermissions'])->middleware('permission:Edit Role Permissions');  
    Route::post('role/update-permissions/{roleId}', [RolePermissionController::class, 'updatePermissions'])->middleware('permission:Update Role Permissions');  

    Route::get('court-police-prison', [FormalController::class, 'index'])->name('form.index')->middleware('permission:View Formal Cases Form');
    Route::get('case-summary', [CaseSummaryController::class, 'create'])
        ->name('case-summaries.create')
        ->middleware('permission:View Case Summary Form');
    Route::post('case-summary', [CaseSummaryController::class, 'store'])
        ->name('case-summaries.store')
        ->middleware('permission:Create Case Summary');
    Route::get('cmis-dashboard', [CaseSummaryController::class, 'dashboard'])
        ->name('case-summaries.dashboard')
        ->middleware('permission:View CMIS Dashboard');
    Route::get('cmis-dashboard/chart-cases', [CaseSummaryController::class, 'dashboardChartCases'])
        ->name('case-summaries.dashboard-chart')
        ->middleware('permission:View CMIS Dashboard');
    Route::get('cmis-dashboard/court-cases', [CaseSummaryController::class, 'dashboardCourtCases'])
        ->name('case-summaries.dashboard-court')
        ->middleware('permission:View CMIS Dashboard');
    Route::get('cmis-dashboard/section-cases', [CaseSummaryController::class, 'dashboardSectionCases'])
        ->name('case-summaries.dashboard-section')
        ->middleware('permission:View CMIS Dashboard');
    Route::get('case-summary-management', [CaseSummaryController::class, 'index'])
        ->name('case-summaries.index')
        ->middleware('permission:View Case Summary Management');
    Route::get('case-summary/{caseSummary}', [CaseSummaryController::class, 'show'])
        ->name('case-summaries.show')
        ->middleware('permission:View Case Summary Details');
    Route::get('case-summary/{caseSummary}/form-view', [CaseSummaryController::class, 'officialForm'])
        ->name('case-summaries.form-view')
        ->middleware('permission:View Case Summary Details');
    Route::get('case-summary/{caseSummary}/pdf', [CaseSummaryController::class, 'officialFormPdf'])
        ->name('case-summaries.pdf')
        ->middleware('permission:View Case Summary Details');
    Route::get('case-summary/{caseSummary}/edit', [CaseSummaryController::class, 'edit'])
        ->name('case-summaries.edit')
        ->middleware('permission:Edit Case Summary');
    Route::put('case-summary/{caseSummary}', [CaseSummaryController::class, 'update'])
        ->name('case-summaries.update')
        ->middleware('permission:Edit Case Summary');
    Route::patch('case-summary/{caseSummary}/verify', [CaseSummaryController::class, 'verifyByDpo'])
        ->name('case-summaries.verify')
        ->middleware('permission:Verify Case Summary by DPO');
    Route::post('case-summary/{caseSummary}/follow-ups', [CaseSummaryController::class, 'addFollowUp'])
        ->name('case-summaries.follow-ups.store')
        ->middleware('permission:Add Case Summary Follow-up');
    Route::post('case-summary/{caseSummary}/events', [CaseSummaryController::class, 'recordEvent'])
        ->name('case-summaries.events.store')
        ->middleware(['permission:View Case Summary Details', 'permission:Add Case Summary Follow-up']);
    Route::get('case-summary-attachments/{attachment}/view', [CaseSummaryController::class, 'viewAttachment'])
        ->name('case-summaries.attachments.view')
        ->middleware('permission:Download Case Summary Attachment');
    Route::get('case-summary-attachments/{attachment}/download', [CaseSummaryController::class, 'downloadAttachment'])
        ->name('case-summaries.attachments.download')
        ->middleware('permission:Download Case Summary Attachment');
    Route::delete('case-summary-attachments/{attachment}', [CaseSummaryController::class, 'deleteAttachment'])
        ->name('case-summaries.attachments.delete')
        ->middleware('permission:Delete Case Summary Attachment');
    Route::get('plc', function () {
        $districts = \App\Models\District::orderBy('name')->get();

        return view('dashboard.admin.plc', compact('districts'));
    })->name('plc.form')->middleware('permission:View Formal Cases Form');
    Route::post('formAction', [FormalController::class, 'courtPolicePrison'])->name('formaction')->middleware('permission:Create Formal Case');
    Route::get('/edit-case', [FormalController::class, 'editCaseForm'])->name('edit-case.get')->middleware('permission:View Edit Formal Case Form');
    Route::post('/edit-case', [FormalController::class, 'editCase'])->name('edit-case.post')->middleware('permission:Edit Formal Case');

    Route::post('/verify-case', [FormalController::class, 'verifyCase'])->name('formal-case.verify')->middleware('permission:Verified by DPO');
    Route::post('/verify-case1', [FormalController::class, 'verifyCaseMneo'])->name('formal-case.verifymneo')->middleware('permission:Verified by MNEO');
    Route::delete('/formal-cases/{formalCase}', [FormalController::class, 'deleteFormalCase'])->name('formal-case.delete')->middleware('permission:Delete Formal Case');
    Route::patch('/formal-cases/{id}/restore', [FormalController::class, 'restoreFormalCase'])->name('formal-case.restore')->middleware('permission:Restore Formal Case');


    Route::post('editformaction', [FormalController::class, 'editCourtPolicePrison'])->name('editformaction')->middleware('permission:Update Formal Case Details');
    Route::get('/edit-file', [FormalController::class, 'fileCaseForm'])->name('edit-file.get')->middleware('permission:View File Formal Case Form');
    Route::post('/edit-file', [FormalController::class, 'fileCase'])->name('edit-file.post')->middleware('permission:File Formal Case');
    Route::delete('/edit-file/{fileUpload}', [FormalController::class, 'deleteCaseFile'])->name('edit-file.delete')->middleware('permission:Delete Formal Case Attachment');
    Route::get('/import-formal-cases', [FormalController::class, 'importView'])->name('import.view')->middleware('permission:View Formal Case Import Page');
    Route::get('/import-formal-cases/template', [FormalController::class, 'downloadImportTemplate'])->name('import.template')->middleware('permission:View Formal Case Import Page');
    Route::post('/import-formal-cases', [FormalController::class, 'import'])->name('import.store')->middleware('permission:Import Formal Cases');
    Route::get('/lsid-register', [LsidRegisterController::class, 'index'])->name('lsid-register.index')->middleware('permission:View LSID Register');
    Route::post('/lsid-register', [LsidRegisterController::class, 'store'])->name('lsid-register.store')->middleware('permission:Create LSID Register');
    Route::get('/lsid-management', [LsidRegisterController::class, 'manage'])->name('lsid-register.manage')->middleware('permission:View LSID Management');
    Route::get('/lsid-management/{lsidRegister}/edit', [LsidRegisterController::class, 'edit'])->name('lsid-register.edit')->middleware('permission:Edit LSID Register');
    Route::put('/lsid-management/{lsidRegister}', [LsidRegisterController::class, 'update'])->name('lsid-register.update')->middleware('permission:Edit LSID Register');
    Route::delete('/lsid-management/{lsidRegister}', [LsidRegisterController::class, 'destroy'])->name('lsid-register.destroy')->middleware('permission:Delete LSID Register');
    Route::get('/import-lsid-registers', [LsidRegisterController::class, 'importView'])->name('lsid-register.import.view')->middleware('permission:View LSID Import Page');
    Route::post('/import-lsid-registers', [LsidRegisterController::class, 'import'])->name('lsid-register.import.store')->middleware('permission:Import LSID Registers');
    Route::get('/lsid-report', [LsidRegisterController::class, 'report'])->name('lsid-register.report')->middleware('permission:View LSID Report');
    Route::get('/lsid-report/print', [LsidRegisterController::class, 'reportPdf'])->name('lsid-register.report.print')->middleware('permission:Generate LSID Report');
    Route::post('/lsid-report/pdf', [ReportController::class, 'generatePdf'])->name('lsid-register.report.pdf')->middleware('permission:Generate LSID Report');
    Route::get('/endorsed-results', [EndorsedResultDocumentController::class, 'index'])->name('endorsed-documents.index')->middleware('permission:View Endorsed Result Documents');
    Route::post('/endorsed-results', [EndorsedResultDocumentController::class, 'store'])->name('endorsed-documents.store')->middleware('permission:Upload Endorsed Result Document');
    Route::get('/endorsed-results/{endorsedDocument}/edit', [EndorsedResultDocumentController::class, 'edit'])->name('endorsed-documents.edit')->middleware('permission:Replace Endorsed Result Document');
    Route::put('/endorsed-results/{endorsedDocument}', [EndorsedResultDocumentController::class, 'update'])->name('endorsed-documents.update')->middleware('permission:Replace Endorsed Result Document');
    Route::get('/endorsed-results/{endorsedDocument}/view', [EndorsedResultDocumentController::class, 'view'])->name('endorsed-documents.view')->middleware('permission:Download Endorsed Result Document');
    Route::get('/endorsed-results/{endorsedDocument}/download', [EndorsedResultDocumentController::class, 'download'])->name('endorsed-documents.download')->middleware('permission:Download Endorsed Result Document');
    Route::delete('/endorsed-results/{endorsedDocument}', [EndorsedResultDocumentController::class, 'destroy'])->name('endorsed-documents.destroy')->middleware('permission:Delete Endorsed Result Document');
    Route::get('/formal-cases/export', [ReportController::class, 'exportExcel'])->name('formal.cases.export')->middleware('permission:Export Formal Cases');
    Route::post('/dashboard/search', [ReportController::class, 'search'])->name('dashboard.search')->middleware('permission:Search Dashboard Reports');
    

    // Reporting purpose

    Route::post('/generate-pdf', [ReportController::class, 'generatePdf'])->name('generate-pdf');
    Route::post('/generate-pdf-chart', [ReportController::class, 'generatePdfChart'])->name('generate-pdf-chart');
    Route::post('/generate-form', [ReportController::class, 'generateForm'])->name('generate-form');
    Route::get('/newform-demo', function () {
        return view('newform');
    })->name('newform.demo');

    Route::get('district-list-report', [ReportController::class, 'district_report'])->name('district-list-report')->middleware('permission:View District List Report');
    Route::get('case-list', [ReportController::class, 'districtWiseCaselist'])->name('case_list')->middleware('permission:View Case List Report');
    Route::post('/case-list', [ReportController::class, 'districtWiseCaselistDetail'])->name('case_list1')->middleware('permission:View Case List Report Details');
    Route::get('/intervention-report', [ReportController::class, 'customReport'])->name('customReport')->middleware('permission:View Intervention Report Page');
    Route::get('/intervention-date-audit', [ReportController::class, 'interventionDateAudit'])->name('intervention.date.audit')->middleware('permission:View Intervention Report Page');
    Route::post('/custom-report', [ReportController::class, 'generateCustomReport'])->name('custom.report.generate')->middleware('permission:Generate Custom Report');
    Route::get('/getFormalCaseStats', [ReportController::class, 'getFormalCaseStats'])->name('getFormalCaseStats')->middleware('permission:View Formal Case Statistics');
    Route::get('/district-summery', [ReportController::class, 'districtSummery'])->name('district.summery')->middleware('permission:View District Summary Report');
    Route::get('/district-summery/print', [ReportController::class, 'districtSummeryPdf'])->name('district.summery.print')->middleware('permission:View District Summary Report');
    Route::get('/pngo-summery', [ReportController::class, 'pngoSummery'])->name('pngo.summery')->middleware('permission:View PNGO Summary Report');
    Route::get('/pngo-summery/print', [ReportController::class, 'pngoSummeryPdf'])->name('pngo.summery.print')->middleware('permission:View PNGO Summary Report');
    Route::get('/institution-wise-report', [ReportController::class, 'institutionWiseReport'])->name('institution.wise.report')->middleware('permission:View Institution Wise Report');
    Route::get('/institution-wise-report/print', [ReportController::class, 'institutionWiseReportPdf'])->name('institution.wise.report.print')->middleware('permission:View Institution Wise Report');
    Route::get('/district-institution-report', [ReportController::class, 'districtInstitutionReport'])->name('district.institution.report')->middleware('permission:View District Institution Report');
    Route::get('/district-institution-report/print', [ReportController::class, 'districtInstitutionReportPdf'])->name('district.institution.report.print')->middleware('permission:View District Institution Report');
    Route::get('/project-achievement-report', [ReportController::class, 'projectAchievementReport'])->name('project.achievement.report')->middleware('permission:View Project Achievement Report');
    Route::get('/project-achievement-report/print', [ReportController::class, 'projectAchievementReportPdf'])->name('project.achievement.report.print')->middleware('permission:View Project Achievement Report');
    
    
    
    Route::get('/generate-pdfs', [PDFController::class, 'generatePDF']);

  

    

});




Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

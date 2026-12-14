<?php

use App\Http\Controllers\AdminReportController;
use App\Http\Controllers\Api\AccountingController;
use App\Http\Controllers\Api\AccountSubTypeController;
use App\Http\Controllers\Api\BankAccountController;
use App\Http\Controllers\Api\BankController;
use App\Http\Controllers\Api\BankReconciliationController;
use App\Http\Controllers\Api\BankStatementController;
use App\Http\Controllers\Api\BranchController;
use App\Http\Controllers\Api\BranchLookupController;
use App\Http\Controllers\Api\BranchProductSumInsuredLimitController;
use App\Http\Controllers\Api\CentralSupportTicketController;
use App\Http\Controllers\Api\ChartOfAccountController;
use App\Http\Controllers\Api\LedgerReportController;
use App\Http\Controllers\Api\PartyStatementController;
use App\Http\Controllers\Api\AccountHeadMappingController;
use App\Http\Controllers\Api\ClasswiseVatSettingController;
use App\Http\Controllers\Api\ClientKycController;
use App\Http\Controllers\Api\CommissionPaymentController;
use App\Http\Controllers\Api\CommissionTdsSettingController;
use App\Http\Controllers\Api\CurrencyController;
use App\Http\Controllers\Api\CurrencyExchangeRateController;
use App\Http\Controllers\Api\DepartmentLookupSettingController;
use App\Http\Controllers\Api\DepositCollectionController;
use App\Http\Controllers\Api\EndorsementNumberController;
use App\Http\Controllers\Api\FieldOfficerController;
use App\Http\Controllers\Api\FieldOfficerTargetController;
use App\Http\Controllers\Api\FiscalYearController;
use App\Http\Controllers\Api\Hr\CoreHrController;
use App\Http\Controllers\Api\Hr\EmployeeController;
use App\Http\Controllers\Api\Hr\EmployeeRecordController;
use App\Http\Controllers\Api\Hr\HolidayController;
use App\Http\Controllers\Api\Hr\HrDashboardController;
use App\Http\Controllers\Api\Hr\HierarchyAssignmentController;
use App\Http\Controllers\Api\Hr\HrSettingsController;
use App\Http\Controllers\Api\Hr\LeaveBalanceController;
use App\Http\Controllers\Api\Hr\LeaveController;
use App\Http\Controllers\Api\Hr\MyHrController;
use App\Http\Controllers\Api\Hr\TrainerController;
use App\Http\Controllers\Api\Hr\TrainingController;
use App\Http\Middleware\ViewEmployeeOrSelf;
use App\Http\Controllers\Api\Hr\LeaveTypeController;
use App\Http\Controllers\Api\Hr\MyAttendanceController;
use App\Http\Controllers\Api\Hr\AttendanceRecordController;
use App\Http\Controllers\Api\Hr\AttendanceReportController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\LookupController;
use App\Http\Controllers\Api\NumberingSettingController;
use App\Http\Controllers\Api\PolicyApprovalController;
use App\Http\Controllers\Api\IrdSalesReportController;
use App\Http\Controllers\Api\SalesBookController;
use App\Http\Controllers\Api\PolicyController;
use App\Http\Controllers\Api\PolicyExpiryController;
use App\Http\Controllers\Api\PolicyRollupSettingController;
use App\Http\Controllers\ClaimRegistrationController;
use App\Http\Controllers\Api\PremiumCollectionController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\QuarterController;
use App\Http\Controllers\Api\ReinsuranceCalculationController;
use App\Http\Controllers\Api\ReinsuranceDistributionController;
use App\Http\Controllers\Api\ReinsuranceCompanyController;
use App\Http\Controllers\Api\ReinsuranceSettingController;
use App\Http\Controllers\Api\TreatyTypeController;
use App\Http\Controllers\Api\TreatyController;
use App\Http\Controllers\Api\ReinsuranceShareDistributionController;
use App\Http\Controllers\Api\ReinsuranceDashboardController;
use App\Http\Controllers\Api\SupportTicketWebhookController;
use App\Http\Controllers\Api\TransactionEntryController;
use App\Http\Controllers\Api\TransactionTypeController;
use App\Http\Controllers\Api\VendorController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\ClientFollowUpController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeputationController;
use App\Http\Controllers\DMS\DocumentCommentController;
use App\Http\Controllers\DMS\DocumentController as DmsDocumentController;
use App\Http\Controllers\DMS\DocumentShareLinkController;
use App\Http\Controllers\DMS\DocumentSignatureController;
use App\Http\Controllers\DMS\DocumentVersionController;
use App\Http\Controllers\DMS\DocumentWorkflowController;
use App\Http\Controllers\DMS\FileRequestController;
use App\Http\Controllers\DMS\MemoController;
use App\Http\Controllers\DMS\WorkflowController;
use App\Http\Controllers\DocumentCategoryController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DynamicSummaryReportController;
use App\Http\Controllers\EmbedTokenProxyController;
use App\Http\Controllers\FraudDetectionController;
use App\Http\Controllers\FrontendController;
use App\Http\Controllers\MarineController;
use App\Http\Controllers\MarketSearchController;
use App\Http\Controllers\MedicalDataController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\SiteSettingController;
use App\Http\Controllers\SurveyorDocumentController;
use App\Http\Controllers\SurveyorLimitController;
use App\Http\Controllers\SurveyorWorkshopRatingController;
use App\Http\Controllers\UploadedPhotoController;
use App\Http\Controllers\WorkshopController;
use App\Models\Client;
use App\Models\Country;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| PUBLIC ROUTES - No authentication required
|--------------------------------------------------------------------------
| Unchanged from before - permission middleware does not apply here.
*/

Route::middleware('throttle:60,1')->group(function () {

    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
    Route::post('/reset-password', [AuthController::class, 'resetPasswordLink'])->middleware('throttle:5,1');
    Route::get('/registration/verify-email/{id}/{hash}', [AuthController::class, 'verifyRegistrationEmail'])
        ->name('registration.verify-email');
    Route::post('/registration/resend-verification', [AuthController::class, 'resendVerificationEmail'])->middleware('throttle:5,1');

    Route::get('/public/client/{id}/{token}', [ClientController::class, 'publicShow'])->middleware('throttle:20,1');
    Route::get('/file-request/{publicId}', [FileRequestController::class, 'showPublicForm']);
    Route::post('/file-request/{publicId}/unlock', [FileRequestController::class, 'unlock'])->middleware('throttle:10,1');
    Route::post('/file-request/{publicId}/upload', [FileRequestController::class, 'uploadPublic'])->middleware('throttle:20,1');
    Route::get('/share/{token}', [DmsDocumentController::class, 'showLink'])->middleware('throttle:20,1');

    // Route::get('/districts', [FrontendController::class, 'districts']);
    // Route::get('/municipalities/{district}', [FrontendController::class, 'municipalities']);
    Route::get('/districts', [LocationController::class, 'districts']);
    Route::get('/municipalities', [LocationController::class, 'municipalities']);
    Route::get('/countries', fn () => Country::orderBy('name')->get(['id', 'name', 'code']));
    Route::get('/site-settings/public', [SiteSettingController::class, 'publicIndex']);
    Route::get('/site-settings/public/{key}', [SiteSettingController::class, 'publicShow']);
    Route::get('/lookups/{type}', [LookupController::class, 'values']);

    Route::get('/file-proxy/{path}', [DocumentController::class, 'fileProxy'])
        ->middleware('auth:sanctum')
        ->where('path', '.*');

    Route::post('/subs-check', [FrontendController::class, 'checkSubscription'])->middleware('throttle:20,1');
});

/*
|--------------------------------------------------------------------------
| AUTHENTICATED ROUTES - Require sanctum token + permission per route
|--------------------------------------------------------------------------
| NOTE: permission: middleware is layered ON TOP of auth:sanctum, never a
| replacement. Routes marked "left as-is / ambiguous" intentionally have
| no permission: middleware yet - see chat notes.
*/

Route::middleware('auth:sanctum')->group(function () {

    Route::middleware('permission:view department lookup settings')->group(function () {
        Route::get('department-lookup-settings/general-settings', [DepartmentLookupSettingController::class, 'generalSettings']);
        Route::get('department-lookup-settings/options', [DepartmentLookupSettingController::class, 'options']);
        Route::get('department-lookup-settings', [DepartmentLookupSettingController::class, 'index']);
    });
    Route::middleware('permission:add department setting')
        ->post('department-lookup-settings', [DepartmentLookupSettingController::class, 'store']);
    Route::middleware('permission:edit department setting')
        ->put('department-lookup-settings/{departmentLookupSetting}', [DepartmentLookupSettingController::class, 'update']);
    Route::middleware('permission:edit department setting')
        ->put('department-lookup-settings/general-settings/{key}', [DepartmentLookupSettingController::class, 'updateGeneralSetting']);
    Route::middleware('permission:delete department setting')
        ->delete('department-lookup-settings/{departmentLookupSetting}', [DepartmentLookupSettingController::class, 'destroy']);

    // Support tickets - AMBIGUOUS, left as-is (auth:sanctum only) per instruction
    Route::get('/support-tickets', [CentralSupportTicketController::class, 'index']);
    Route::post('/support-tickets', [CentralSupportTicketController::class, 'store']);
    Route::get('/support-tickets/{supportTicket}/screenshot', [CentralSupportTicketController::class, 'screenshot']);

    // User management - self-service routes need no permission
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // PDF generation - shared authenticated endpoints
    Route::post('/pdf/generate', [ReportsController::class, 'generate']);
    Route::post('/policies/generate-pdf', [ReportsController::class, 'generate']);
    Route::middleware('permission:view user')->group(function () {
        Route::get('/users/by-role', [AuthController::class, 'usersByRole']);
    });
    // HRM
    Route::prefix('hr')->middleware('permission:view employees')->group(function () {
        Route::get('/dashboard', [HrDashboardController::class, 'index']);
    });
    // Profile reads: anyone with "view employees", or an employee for their own record.
    Route::get('hr/lookups', [HrDashboardController::class, 'lookups'])->middleware(ViewEmployeeOrSelf::class);
    Route::prefix('hr/employees')->group(function () {
        Route::get('/', [EmployeeController::class, 'index'])->middleware('permission:view employees');
        Route::middleware(ViewEmployeeOrSelf::class)->group(function () {
            Route::get('/options', [EmployeeController::class, 'options']);
            Route::get('/{employee}', [EmployeeController::class, 'show'])->whereNumber('employee');
            Route::get('/{employee}/leave-approver', [LeaveController::class, 'approver'])->whereNumber('employee');
        });
        Route::middleware('permission:manage employees')->group(function () {
            Route::get('/available-users', [EmployeeController::class, 'availableUsers']);
            Route::post('/', [EmployeeController::class, 'store']);
            Route::put('/{employee}', [EmployeeController::class, 'update'])->whereNumber('employee');
            Route::post('/{employee}/photo', [EmployeeController::class, 'photo'])->whereNumber('employee');
        });
        // Emergency contacts, qualifications and work experience on the employee profile.
        Route::prefix('/{employee}/{resource}')
            ->whereNumber('employee')
            ->whereIn('resource', EmployeeRecordController::RESOURCES)
            ->group(function () {
                Route::get('/', [EmployeeRecordController::class, 'index'])->middleware(ViewEmployeeOrSelf::class);
                Route::middleware('permission:manage employees')->group(function () {
                    Route::post('/', [EmployeeRecordController::class, 'store']);
                    Route::put('/{id}', [EmployeeRecordController::class, 'update'])->whereNumber('id');
                    Route::delete('/{id}', [EmployeeRecordController::class, 'destroy'])->whereNumber('id');
                });
            });
    });
    // Employee self-service: the employee dashboard, own travel requests and logbook entries.
    Route::prefix('hr/me')->group(function () {
        Route::get('/', [MyHrController::class, 'dashboard']);
        Route::post('/travels', [MyHrController::class, 'storeTravel']);
        Route::post('/logbooks', [MyHrController::class, 'storeLogbook']);
        // Own attendance; "clock attendance" is checked in the controller / FormRequest.
        Route::get('/attendance', [MyAttendanceController::class, 'show']);
        Route::post('/attendance/clock-in', [MyAttendanceController::class, 'clockIn'])->middleware('throttle:10,1');
        Route::post('/attendance/clock-out', [MyAttendanceController::class, 'clockOut'])->middleware('throttle:10,1');
    });
    // HR attendance reports.
    Route::prefix('hr/attendance')->group(function () {
        Route::get('/lookups', [AttendanceReportController::class, 'lookups'])->middleware('permission:view attendances|manage attendances');
        Route::middleware('permission:view attendances')->group(function () {
            Route::get('/daily', [AttendanceReportController::class, 'daily']);
            Route::get('/monthly', [AttendanceReportController::class, 'monthly']);
        });
        // Add / correct / delete sessions by hand.
        Route::middleware('permission:manage attendances')->group(function () {
            Route::get('/records', [AttendanceRecordController::class, 'index']);
            Route::post('/records', [AttendanceRecordController::class, 'store']);
            Route::put('/records/{attendance}', [AttendanceRecordController::class, 'update'])->whereNumber('attendance');
            Route::delete('/records/{attendance}', [AttendanceRecordController::class, 'destroy'])->whereNumber('attendance');
        });
    });
    // Leave: authorization is in LeavePolicy and the FormRequests (own vs. other employees).
    Route::prefix('hr')->group(function () {
        Route::get('/leaves', [LeaveController::class, 'index']);
        Route::post('/leaves', [LeaveController::class, 'store']);
        Route::post('/leaves/preview', [LeaveController::class, 'preview']);
        Route::get('/leaves/balances', [LeaveController::class, 'balances']);
        Route::get('/leaves/{leave}', [LeaveController::class, 'show'])->whereNumber('leave');
        Route::post('/leaves/{leave}/approve', [LeaveController::class, 'approve'])->whereNumber('leave');
        Route::post('/leaves/{leave}/reject', [LeaveController::class, 'reject'])->whereNumber('leave');
        Route::post('/leaves/{leave}/cancel', [LeaveController::class, 'cancel'])->whereNumber('leave');
        Route::put('/leave-balances', [LeaveBalanceController::class, 'upsert']);
        Route::get('/leave-types', [LeaveTypeController::class, 'index']);
        Route::post('/leave-types', [LeaveTypeController::class, 'store']);
        Route::put('/leave-types/{leaveType}', [LeaveTypeController::class, 'update'])->whereNumber('leaveType');
        Route::delete('/leave-types/{leaveType}', [LeaveTypeController::class, 'destroy'])->whereNumber('leaveType');
        Route::get('/holidays', [HolidayController::class, 'index']);
        Route::post('/holidays', [HolidayController::class, 'store']);
        Route::put('/holidays/{holiday}', [HolidayController::class, 'update'])->whereNumber('holiday');
        Route::delete('/holidays/{holiday}', [HolidayController::class, 'destroy'])->whereNumber('holiday');
    });
    // Core HR records: "view/manage <resource>" is checked in the controller.
    Route::prefix('hr/core/{resource}')
        ->whereIn('resource', CoreHrController::RESOURCES)
        ->group(function () {
            Route::get('/', [CoreHrController::class, 'index']);
            Route::post('/', [CoreHrController::class, 'store']);
            Route::put('/{id}', [CoreHrController::class, 'update'])->whereNumber('id');
            Route::delete('/{id}', [CoreHrController::class, 'destroy'])->whereNumber('id');
        });
    // Training: "view/manage trainings" and "view/manage trainers" are checked in the controllers / FormRequests.
    Route::prefix('hr')->group(function () {
        Route::get('/trainings/lookups', [TrainingController::class, 'lookups']);
        Route::get('/trainings', [TrainingController::class, 'index']);
        Route::post('/trainings', [TrainingController::class, 'store']);
        Route::put('/trainings/{training}', [TrainingController::class, 'update'])->whereNumber('training');
        Route::delete('/trainings/{training}', [TrainingController::class, 'destroy'])->whereNumber('training');
        Route::get('/trainers', [TrainerController::class, 'index']);
        Route::post('/trainers', [TrainerController::class, 'store']);
        Route::put('/trainers/{trainer}', [TrainerController::class, 'update'])->whereNumber('trainer');
        Route::delete('/trainers/{trainer}', [TrainerController::class, 'destroy'])->whereNumber('trainer');
    });
    // Employee hierarchy: incharge posts over company / department / province / branch.
    Route::prefix('hr/hierarchy-assignments')->middleware('permission:manage hr settings')->group(function () {
        Route::get('/', [HierarchyAssignmentController::class, 'index']);
        Route::post('/', [HierarchyAssignmentController::class, 'store']);
        Route::put('/{assignment}', [HierarchyAssignmentController::class, 'update'])->whereNumber('assignment');
        Route::delete('/{assignment}', [HierarchyAssignmentController::class, 'destroy'])->whereNumber('assignment');
    });
    Route::prefix('hr/settings/{resource}')
        ->whereIn('resource', HrSettingsController::RESOURCES)
        ->middleware('permission:manage hr settings')
        ->group(function () {
            Route::get('/', [HrSettingsController::class, 'index']);
            Route::post('/', [HrSettingsController::class, 'store']);
            Route::put('/{id}', [HrSettingsController::class, 'update'])->whereNumber('id');
            Route::delete('/{id}', [HrSettingsController::class, 'destroy'])->whereNumber('id');
        });
    Route::middleware('permission:view role')->group(function () {
        Route::get('/roles', [AuthController::class, 'getRoles']);
        Route::get('/permissions', [AuthController::class, 'getPermissions']);
    });

    // Profile - self-service
    Route::post('profile/update', [ProfileController::class, 'update']);

    Route::prefix('accounting')->middleware('permission:view bank reconciliation')->group(function () {
        Route::get('bank-accounts', [BankAccountController::class, 'index']);
        Route::get('bank-accounts/options', [BankAccountController::class, 'options']);
        Route::get('bank-statements/template', [BankStatementController::class, 'template']);
        Route::get('bank-statements', [BankStatementController::class, 'index']);
        Route::get('bank-statements/{statement}', [BankStatementController::class, 'show']);
        Route::get('bank-statements/{statement}/source', [BankStatementController::class, 'source']);
        Route::middleware('permission:manage bank reconciliation')->group(function () {
            Route::post('bank-accounts', [BankAccountController::class, 'store']);
            Route::put('bank-accounts/{bankAccount}', [BankAccountController::class, 'update']);
            Route::post('bank-statements/preview', [BankStatementController::class, 'preview']);
            Route::post('bank-statements', [BankStatementController::class, 'store']);
            Route::put('bank-statements/{statement}', [BankStatementController::class, 'update']);
            Route::delete('bank-statements/{statement}', [BankStatementController::class, 'destroy']);
            Route::post('bank-statements/{statement}/lines', [BankStatementController::class, 'storeLine']);
            Route::put('bank-statements/{statement}/lines/{line}', [BankStatementController::class, 'updateLine']);
            Route::delete('bank-statements/{statement}/lines/{line}', [BankStatementController::class, 'destroyLine']);
            Route::post('bank-statements/{statement}/lines/{line}/exclude', [BankStatementController::class, 'exclude']);
            Route::post('bank-statements/{statement}/lines/{line}/voucher', [BankReconciliationController::class, 'voucher']);
            Route::post('bank-statements/{statement}/matches', [BankReconciliationController::class, 'match']);
            Route::post('bank-statements/{statement}/matches/{group}/void', [BankReconciliationController::class, 'unmatch']);
        });
        Route::middleware('permission:close bank reconciliation')->group(function () {
            Route::post('bank-statements/{statement}/close', [BankReconciliationController::class, 'close']);
            Route::post('bank-statements/{statement}/reopen', [BankReconciliationController::class, 'reopen']);
        });
    });

    // Account management (Accounting) - NEW permissions
    Route::middleware('permission:view accounting')->group(function () {
        Route::get('/accounting/dashboard/kpis', [AccountingController::class, 'getKpis']);
        Route::get('/accounting/dashboard/income-expense-trend', [AccountingController::class, 'getIncomeExpenseTrend']);
        Route::get('/accounting/dashboard/recent-vouchers', [AccountingController::class, 'recentVouchers']);
        Route::get('/accounting/dashboard/balance-sheet-snapshot', [AccountingController::class, 'balanceSheetSnapshot']);
        Route::get('/accounting/dashboard/chart-of-accounts-breakdown', [AccountingController::class, 'chartOfAccountsBreakdown']);
        Route::get('/account-types', [AccountSubTypeController::class, 'accountTypes']);
        Route::get('account-sub-types', [AccountSubTypeController::class, 'index']);
        Route::get('account-sub-types/{account_sub_type}', [AccountSubTypeController::class, 'show']);
        Route::get('chart-of-accounts', [ChartOfAccountController::class, 'index']);
        Route::get('chart-of-accounts/{chart_of_account}', [ChartOfAccountController::class, 'show']);
        Route::get('account-head-mappings/options', [AccountHeadMappingController::class, 'options']);
        Route::get('account-head-mappings', [AccountHeadMappingController::class, 'index']);
        Route::get('account-head-mappings/{account_head_mapping}', [AccountHeadMappingController::class, 'show']);
        Route::get('vendors', [VendorController::class, 'index']);
        Route::get('vendors/{vendor}', [VendorController::class, 'show']);
        Route::get('transaction-types', [TransactionTypeController::class, 'index']);
        Route::get('transaction-types/{transaction_type}', [TransactionTypeController::class, 'show']);
        Route::get('/transaction-entries', [TransactionEntryController::class, 'index']);
        Route::get('/transaction-entries/next-voucher-no', [TransactionEntryController::class, 'nextVoucherNo']);
        Route::get('/transaction-entries/fiscal-years', [TransactionEntryController::class, 'fiscalYears']);
        Route::get('/accounting/statement-clients', [PartyStatementController::class, 'clients']);
        Route::get('/accounting/client-statement', [PartyStatementController::class, 'client']);
        Route::get('/accounting/statement-agents', [PartyStatementController::class, 'agents']);
        Route::get('/accounting/agent-statement', [PartyStatementController::class, 'agent']);
        Route::get('/accounting/ledger-report', [LedgerReportController::class, 'show']);
        Route::get('/accounting/ledger-report/tree', [LedgerReportController::class, 'tree']);
        Route::get('/accounting/ledger-report/branches', [LedgerReportController::class, 'branches']);
        Route::get('/accounting/commission-payments', [CommissionPaymentController::class, 'index']);
        Route::get('/accounting/commission-payments/payable', [CommissionPaymentController::class, 'payable']);
        Route::get('/accounting/commission-payments/options', [CommissionPaymentController::class, 'options']);
        Route::get('/transaction-entries/{transactionEntry}', [TransactionEntryController::class, 'show']);
    });
    Route::middleware('permission:create accounting')->group(function () {
        Route::post('account-sub-types', [AccountSubTypeController::class, 'store']);
        Route::post('chart-of-accounts', [ChartOfAccountController::class, 'store']);
        Route::post('chart-of-accounts/import/preview', [ChartOfAccountController::class, 'importPreview']);
        Route::post('chart-of-accounts/import', [ChartOfAccountController::class, 'import']);
        Route::post('account-head-mappings', [AccountHeadMappingController::class, 'store']);
        Route::post('vendors', [VendorController::class, 'store']);
        Route::post('transaction-types', [TransactionTypeController::class, 'store']);
        Route::post('/transaction-entries', [TransactionEntryController::class, 'store']);
        Route::post('/accounting/commission-payments', [CommissionPaymentController::class, 'store']);
    });
    Route::middleware('permission:edit accounting')->group(function () {
        Route::put('account-sub-types/{account_sub_type}', [AccountSubTypeController::class, 'update']);
        Route::put('chart-of-accounts/{chart_of_account}', [ChartOfAccountController::class, 'update']);
        Route::put('account-head-mappings/{account_head_mapping}', [AccountHeadMappingController::class, 'update']);
        Route::put('vendors/{vendor}', [VendorController::class, 'update']);
        Route::put('transaction-types/{transaction_type}', [TransactionTypeController::class, 'update']);
        Route::put('/transaction-entries/{transactionEntry}', [TransactionEntryController::class, 'update']);
    });
    Route::middleware('permission:delete accounting')->group(function () {
        Route::delete('account-sub-types/{account_sub_type}', [AccountSubTypeController::class, 'destroy']);
        Route::delete('chart-of-accounts/{chart_of_account}', [ChartOfAccountController::class, 'destroy']);
        Route::delete('account-head-mappings/{account_head_mapping}', [AccountHeadMappingController::class, 'destroy']);
        Route::delete('vendors/{vendor}', [VendorController::class, 'destroy']);
        Route::delete('transaction-types/{transaction_type}', [TransactionTypeController::class, 'destroy']);
        Route::delete('/transaction-entries/{transactionEntry}', [TransactionEntryController::class, 'destroy']);
    });

    // Dashboard - NEW single permission (all read-only)
    Route::get('/dashboard/surveyor', [DashboardController::class, 'getSurveyorDashboard'])
        ->middleware('permission:view surveyor dashboard');
    Route::middleware('permission:view dashboard')->group(function () {
        Route::get('/dashboard/admin', [DashboardController::class, 'getAdminDashboard']);
        Route::get('/dashboard/branch-options', [DashboardController::class, 'getBranchOptions']);
        Route::get('/dashboard/case-detail-statistics', [DashboardController::class, 'getCaseDetailStatistics']);
        Route::get('/dashboard/claim-duration-statistics', [DashboardController::class, 'getClaimDurationStatistics']);
        Route::get('/dashboard/portfolio-statistics', [DashboardController::class, 'getPortfolioStatistics']);
        Route::get('/dashboard/vehicle-statistics', [DashboardController::class, 'getVehicleStatistics']);
        Route::get('/dashboard/vehicles-by-year/{year}', [DashboardController::class, 'getVehiclesByYear']);
        Route::get('/dashboard/vehicles-by-company/{company}', [DashboardController::class, 'getVehiclesByCompany']);
        Route::get('/dashboard/place-of-incident-statistics', [DashboardController::class, 'getPlaceOfIncidentStatistics']);
        Route::get('/dashboard/branch-detail/{branchName}', [DashboardController::class, 'getBranchDetail']);
        Route::get('/dashboard/place-of-incident-detail/{placeName}', [DashboardController::class, 'getPlaceOfIncidentDetail']);
        Route::get('/dashboard/loss-wise-statistics', [DashboardController::class, 'getLossWiseStatistics']);
        Route::get('/dashboard/loss-settlement-statistics', [DashboardController::class, 'getLossSettlementStatistics']);
        Route::get('/dashboard/loss-wise-detail', [DashboardController::class, 'getLossWiseDetail']);
        Route::get('/dashboard/loss-wise-detail/{reasonOfLoss}', [DashboardController::class, 'getLossWiseDetail']);
    });

    // Surveyors hold the sidebar permissions, not 'view claim'. Both controllers limit them to their own work.
    Route::get('/assigned-claims', [ClientController::class, 'getAssignedClaims'])
        ->middleware('permission:view claim|view general claims|view no claims|view auto plus|view knock for knock');
    Route::get('/get-submitted-reports', [ClientController::class, 'getSubmittedReports'])
        ->middleware('permission:view claim|view submitted reports');

    // Claims - existing permissions
    Route::middleware('permission:view claim')->group(function () {
        Route::get('/claims', [ClientController::class, 'getClaims']);
        Route::get('/claims-only', [ClientController::class, 'getClaimsOnly']);
        Route::get('/approved-claims', [ClientController::class, 'getApprovedClaims']);
        Route::get('/claim-status-new', [AdminReportController::class, 'claimStatusNew']);
        Route::get('/claims/{id}', [ClientController::class, 'show']);
        Route::get('/claims/{id}/revert-data', [ClientController::class, 'getRevertData']);
        Route::get('/claims/{id}/forward-data', [ClientController::class, 'getForwardData']);
        Route::get('/claims/{id}/approve-data', [ClientController::class, 'getApproveData']);
    });
    Route::middleware('permission:view-settled claim')->group(function () {
        Route::get('/settled-claims', [ClientController::class, 'getSettledClaims']);
    });
    Route::middleware('permission:view no claims')->group(function () {
        Route::get('/no-claims', [ClientController::class, 'getNoClaims']);
        Route::post('/no-claims', [ClientController::class, 'storeNoClaim']);
    });
    Route::middleware('permission:create claim')->group(function () {
        Route::post('/claims', [ClientController::class, 'storeClaim']);
        Route::match(['put', 'post'], '/claims/{id}/submit', [ClientController::class, 'reportSubmission']);
    });
    Route::middleware('permission:edit claim')->group(function () {
        Route::put('/claims/{id}', [ClientController::class, 'updateClaim']);
    });
    Route::middleware('permission:withdraw claim')->group(function () {
        Route::patch('/claims/{id}/withdraw', [ClientController::class, 'withdrawClaim']);
        Route::patch('/claims/{id}/restore', [ClientController::class, 'restoreClaim']);
    });
    Route::middleware('permission:edit claim')->group(function () {
        Route::post('/claims/{id}/revert', [ClientController::class, 'revertClaim']);
        Route::post('/claims/{id}/forward', [ClientController::class, 'forwardClaim']);
    });
    Route::middleware('permission:approve report')->group(function () {
        Route::post('/claims/{id}/approve', [ClientController::class, 'approveClaim']);
    });

    // Clients - NEW create/edit/delete client permissions
    Route::middleware('permission:create client')->group(function () {
        Route::post('/clients/underwriting', [ClientController::class, 'storeUnderwriting']);
        Route::post('/clients', [ClientController::class, 'store']);
        Route::post('/clients/{id}/generate-upload-link', [ClientController::class, 'generateUploadLink']);
    });
    Route::middleware('permission:edit client')->group(function () {
        Route::put('/clients/{id}', [ClientController::class, 'update']);
        Route::put('/clients/{id}/underwriting', [ClientController::class, 'updateUnderwriting']);
    });
    Route::middleware('permission:delete client')->group(function () {
        Route::delete('/clients/{id}', [ClientController::class, 'destroy']);
    });
    Route::middleware('permission:view client kyc')->group(function () {
        Route::get('/clients/kyc-list', [ClientController::class, 'kycList']);
    });

    // Reports - existing permissions (view/create/edit/delete/check report)
    Route::middleware('permission:view claim note')->group(function () {
        Route::get('/claim-note/{id}', [ClientController::class, 'getClaimNote']);
        Route::get('/claim-note-document/{id}', [ClientController::class, 'getClaimNoteDocument']);
    });
    Route::middleware('permission:create report')->group(function () {
        Route::post('/reports/generate-pdf', [ReportsController::class, 'generate']);
    });
    Route::middleware('permission:view report')->group(function () {
        Route::match(['get', 'post'], '/reports/dynamic-summary', [DynamicSummaryReportController::class, 'getSummary']);
        Route::get('/policy-details/{clientId}', [ReportsController::class, 'getPolicyDetails']);
        Route::get('/vehicle-particulars/{clientId}/{type}', [ReportsController::class, 'getVehicleParticulars']);
        Route::get('/driver-license/{clientId}/{type}', [ReportsController::class, 'getDriverLicense']);
        Route::get('/police-report/{clientId}', [ReportsController::class, 'getPoliceReport']);
        Route::get('/incident-details/{claimId}', [ReportsController::class, 'getIncidentDetails']);
        Route::get('/survey-visits/{claimId}', [ReportsController::class, 'getSurveyVisits']);
        Route::get('/loss-assessment-items/{clientId}', [ReportsController::class, 'getLossAssessmentItems']);
        Route::get('/status-reports/{clientId}', [ReportsController::class, 'getStatusReports']);
        Route::get('/executive-summary/{claimId}', [ReportsController::class, 'getExecutiveSummary']);
        Route::get('/enclosure/{clientId}', [ReportsController::class, 'getEnclosure']);
        Route::get('/deputation-quotation/{clientId}', [ReportsController::class, 'getDeputationQuotation']);
        Route::get('workshop-pan/{workshopId}', [ReportsController::class, 'getWorkshopPan']);
        Route::get('/performa-invoice/{clientId}', [ReportsController::class, 'getPerformaInvoice']);
        Route::get('/claim-report-status/{claimId}', [ReportsController::class, 'getClaimReportStatusDetail']);
        Route::get('/claim-report-status', [ReportsController::class, 'claimReportStatus']);
    });
    Route::middleware('permission:create report')->group(function () {
        Route::post('/policy-details/{clientId}', [ReportsController::class, 'savePolicyDetails']);
        Route::post('/vehicle-particulars/{clientId}/{type}', [ReportsController::class, 'saveVehicleParticulars']);
        Route::post('/driver-license/{clientId}/{type}', [ReportsController::class, 'saveDriverLicense']);
        Route::post('/police-report/{clientId}', [ReportsController::class, 'savePoliceReport']);
        Route::post('/incident-details/{claimId}', [ReportsController::class, 'saveIncidentDetails']);
        Route::post('/survey-visits/{claimId}', [ReportsController::class, 'saveSurveyVisit']);
        Route::post('/loss-assessment-items/{clientId}', [ReportsController::class, 'saveLossAssessmentItems']);
        Route::post('/status-reports/{clientId}', [ReportsController::class, 'saveStatusReport']);
        Route::post('/executive-summary/{claimId}', [ReportsController::class, 'saveExecutiveSummary']);
        Route::post('/enclosure/{clientId}', [ReportsController::class, 'saveEnclosure']);
        Route::post('/deputation-quotation/{clientId}', [ReportsController::class, 'saveDeputationQuotation']);
        Route::post('/performa-invoice/{clientId}', [ReportsController::class, 'savePerformaInvoice']);
    });
    Route::middleware('permission:edit report')->group(function () {
        Route::patch('deputation-quotation/{claimId}/vat-pan', [ReportsController::class, 'updateWorkshopVatPan']);
    });
    Route::middleware('permission:delete report')->group(function () {
        Route::delete('/survey-visits/{visitId}', [ReportsController::class, 'deleteSurveyVisit']);
        Route::delete('/status-reports/{reportId}', [ReportsController::class, 'deleteStatusReport']);
        Route::delete('/executive-summary/{claimId}', [ReportsController::class, 'deleteExecutiveSummary']);
        Route::delete('/enclosure/{clientId}', [ReportsController::class, 'deleteEnclosure']);
        Route::delete('/deputation-quotation/{clientId}/quotation', [ReportsController::class, 'deleteDeputationQuotation']);
        Route::delete('/deputation-quotation/{clientId}/invoice', [ReportsController::class, 'deleteDeputationInvoice']);
    });
    Route::middleware('permission:check report')->group(function () {
        Route::get('/report-checks/{claimId}', [ReportsController::class, 'checkShow']);
        Route::post('/report-checks/{claimId}', [ReportsController::class, 'checkStore']);
    });

    // Medical data - NEW permissions
    Route::middleware('permission:view medical data')->group(function () {
        Route::get('/damage-types', [MedicalDataController::class, 'damageTypes']);
        Route::get('/medical-sub-loss-types', [MedicalDataController::class, 'subLossTypes']);
        Route::get('/medical-main-losses', [MedicalDataController::class, 'mainLosses']);
        Route::get('/medical-data/{claimId}', [MedicalDataController::class, 'index']);
    });
    Route::middleware('permission:create medical data')->group(function () {
        Route::post('/medical-data', [MedicalDataController::class, 'store']);
    });
    Route::middleware('permission:delete medical data')->group(function () {
        Route::delete('/medical-data/{id}', [MedicalDataController::class, 'destroy']);
    });

    // Workshop/Surveyor
    Route::middleware('permission:view workshop')->group(function () {
        Route::get('/workshops', [WorkshopController::class, 'index']);
        Route::get('/workshops/top', [WorkshopController::class, 'getTopWorkshops']);
        Route::get('/branch-statistics', [WorkshopController::class, 'getBranchStatistics']);
    });
    Route::middleware('permission:view surveyor')->group(function () {
        Route::get('/surveyors/top', [WorkshopController::class, 'getTopSurveyors']);
    });
    Route::middleware('permission:view no claims')->group(function () {
        Route::get('/surveyors/no-claims-summary', [WorkshopController::class, 'getNoClaimSurveyorSummary']);
    });
    Route::middleware('permission:view claim')->group(function () {
        Route::get('/claim-status/top', [WorkshopController::class, 'getTopClaimStatusUsers']);
        Route::get('/claim-status/all-users', [WorkshopController::class, 'getAllAssigneeDetails']);
        Route::get('/claim-status/all-users/{user}/claims', [WorkshopController::class, 'getAllAssigneeClaimDetails']);
    });

    // Pan - NEW permission
    Route::middleware('permission:search pan')->group(function () {
        Route::post('/pan-search', [PanController::class, 'searchPan']);
        Route::delete('/pan/cache/{pan}', [PanController::class, 'clearCache']);
    });

    // Surveyor - existing permissions
    Route::middleware('permission:view surveyor profile')->group(function () {
        Route::get('surveyor-profile', [SurveyorDocumentController::class, 'index']);
    });
    Route::middleware('permission:create surveyor')->group(function () {
        Route::post('surveyor-profile', [SurveyorDocumentController::class, 'store']);
    });
    Route::middleware('permission:view surveyor')->group(function () {
        Route::get('surveyors', [AuthController::class, 'getSurveyors']);
        Route::get('surveyors/{user}/documents', [SurveyorDocumentController::class, 'show']);
        Route::get('surveyors/{user}/limits', [SurveyorLimitController::class, 'forUser']);
    });
    Route::middleware('permission:view in-house surveyor')->group(function () {
        Route::get('in-house-surveyors', [AuthController::class, 'getInhouseSurveyors']);
    });
    Route::middleware('permission:edit surveyor')->group(function () {
        Route::post('surveyor-limits', [SurveyorLimitController::class, 'store']);
        Route::put('surveyor-limits/{id}', [SurveyorLimitController::class, 'update']);
    });
    Route::middleware('permission:delete surveyor')->group(function () {
        Route::delete('surveyor-limits/{id}', [SurveyorLimitController::class, 'destroy']);
    });
    Route::middleware('permission:assign surveyor')->group(function () {
        Route::get('users/assignable', [AuthController::class, 'getAssignableUsers']);
    });

    // Notifications - self-service, no permission needed (scoped to logged-in user)
    Route::get('notifications', [NotificationController::class, 'index']);
    Route::post('notifications/reports/{claimId}/viewed', [NotificationController::class, 'markReportViewed']);
    Route::post('notifications/{id}/read', [NotificationController::class, 'read']);

    // Policy expiry tracking
    Route::middleware('permission:view policy')->group(function () {
        Route::get('policy-expiry', [PolicyExpiryController::class, 'index']);
        Route::get('policy-expiry/filters', [PolicyExpiryController::class, 'filters']);
        Route::get('policy-expiry/{id}/notice', [PolicyExpiryController::class, 'notice']);
        Route::post('policy-expiry/{id}/notice', [PolicyExpiryController::class, 'sendNotice']);
        Route::post('policy-expiry/{id}/notice/generate', [PolicyExpiryController::class, 'generateNotice']);
        Route::put('policy-expiry/{id}/notice', [PolicyExpiryController::class, 'updateNotice']);
        Route::get('policy-expiry/{id}/notice/pdf', [PolicyExpiryController::class, 'noticePdf']);
    });
    // System testing page: runs the command line tests from the UI.
    Route::middleware('role:super_admin')->prefix('system-testing')->controller(\App\Http\Controllers\Api\SystemTestingController::class)->group(function () {
        Route::get('classes', 'classes');
        Route::get('runs', 'index');
        Route::post('runs', 'store');
        Route::get('runs/{run}', 'show');
        Route::post('runs/{run}/cases', 'createCase');
        Route::post('runs/{run}/stop', 'stop');
    });
    Route::middleware('role:super_admin')->group(function () {
        Route::get('policy-expiry/notification-rules', [PolicyExpiryController::class, 'rules']);
        Route::post('policy-expiry/notification-rules', [PolicyExpiryController::class, 'storeRule']);
        Route::put('policy-expiry/notification-rules/{id}', [PolicyExpiryController::class, 'updateRule']);
        Route::delete('policy-expiry/notification-rules/{id}', [PolicyExpiryController::class, 'destroyRule']);
        Route::get('policy-rollup/classes', [PolicyRollupSettingController::class, 'classes']);
        Route::get('policy-rollup/{productId}', [PolicyRollupSettingController::class, 'show']);
        Route::put('policy-rollup/{productId}', [PolicyRollupSettingController::class, 'save']);
        Route::post('policy-rollup/{productId}/preview', [PolicyRollupSettingController::class, 'preview']);
    });

    // Policy MCY - NEW permissions
    Route::middleware('permission:view policy')->group(function () {
        Route::get('policy/endorsement-numbers', [PolicyController::class, 'endorsementNumbers']);
        Route::get('policy/department-lookup-settings', [DepartmentLookupSettingController::class, 'index']);
        Route::get('policy/fixed-lookups', [LookupController::class, 'fixedValues']);
        Route::get('policy/risk-premium', [PolicyController::class, 'riskPremium']);
        Route::get('policy/agent-commission-rates', [PolicyController::class, 'agentCommissionRates']);
        Route::get('policy/product-form-fields', [PolicyController::class, 'productFormFields']);
        Route::get('policy/product-sum-insured-limit', [PolicyController::class, 'productSumInsuredLimit']);
        Route::get('policy/product-schedule-settings', [PolicyController::class, 'productScheduleSettings']);
        Route::get('policy/product-summary-settings', [PolicyController::class, 'productSummarySettings']);
        Route::get('policy/formula-rules', [PolicyController::class, 'formulaRules']);
        Route::get('policy/clients', [PolicyController::class, 'clients']);
        Route::get('policy/templates', [PolicyController::class, 'templates']);
        Route::get('policies', [PolicyController::class, 'policies']);
        Route::get('tax-invoices', [PolicyController::class, 'taxInvoices']);
        Route::get('ird-sales-report', [IrdSalesReportController::class, 'index']);
        Route::get('sales-book', [SalesBookController::class, 'index']);
        Route::get('deposit-collections', [DepositCollectionController::class, 'index']);
        Route::post('deposit-collections', [DepositCollectionController::class, 'store']);
        Route::post('deposit-collections/{id}/refund', [DepositCollectionController::class, 'refund']);
        Route::post('premium-collections', [PremiumCollectionController::class, 'store']);
        Route::post('credit-notes/{id}/generate', [PolicyController::class, 'generateCreditNote']);
        Route::post('credit-notes/{id}/print', [PolicyController::class, 'printCreditNote']);
        Route::post('tax-invoices/{id}/generate', [PolicyController::class, 'generateTaxInvoice']);
        Route::get('tax-invoices/source', [PolicyController::class, 'taxInvoiceSource']);
        Route::post('tax-invoices/{id}/viewed', fn (Request $request, int $id) => app(PolicyController::class)->markTaxInvoiceActivity($request, $id, 'viewed'));
        Route::post('tax-invoices/{id}/downloaded', fn (Request $request, int $id) => app(PolicyController::class)->markTaxInvoiceActivity($request, $id, 'downloaded'));
        Route::post('tax-invoices/{id}/print', [PolicyController::class, 'printTaxInvoice']);
        Route::get('policies/latest', [PolicyController::class, 'latestPolicy']);
        Route::get('policy/fiscal-years', [PolicyController::class, 'fiscalYears']);
        Route::get('policies/template-data', [PolicyController::class, 'templateData']);
        Route::delete('policy-records/{id}', [PolicyController::class, 'destroyPolicy']);
        Route::get('policy/export-settings', [PolicyController::class, 'exportProductSettings']);
        Route::get('policy/export-all-settings', [PolicyController::class, 'exportAllSettings']);
        Route::get('policy/fetch-by-number', [PolicyController::class, 'fetchPolicyByNumber']);
        Route::post('policy/upload-field-document', [PolicyController::class, 'uploadFieldDocument']);
    });
    // Policies - existing permission
    Route::middleware('permission:attach-policy claim')->group(function () {
        Route::get('/policies/{claim_id}', [ReportsController::class, 'getPolicies']);
        Route::delete('/policies/{claim_id}', [ReportsController::class, 'deletePolicy']);
        Route::post('/upload-policy', [ReportsController::class, 'uploadPolicy']);
    });

    // Documents (general uploads / photos) - NEW permissions (shared with DMS below)
    Route::middleware('permission:view document')->group(function () {
        Route::get('/clients/{client}/documents', [DocumentController::class, 'index']);
        Route::get('/documents/{document}', [DocumentController::class, 'show']);
        Route::get('/clients/{client}/photos', [UploadedPhotoController::class, 'index']);
    });
    Route::middleware('permission:create document')->group(function () {
        Route::post('/documents', [DocumentController::class, 'store']);
        Route::get('/dv-voucher/{client}', [DocumentController::class, 'dvVoucher']);
        Route::post('/dv-voucher/{client}', [DocumentController::class, 'storeDvVoucher']);
        Route::post('/upload-document/{client}', [DocumentController::class, 'storeUploadDocument']);
        Route::post('/photos', [UploadedPhotoController::class, 'store']);
    });
    Route::middleware('permission:upload receipt')->group(function () {
        Route::post('/mark-dv-sent', [DocumentController::class, 'markDvSent']);
    });
    Route::middleware('permission:edit document')->group(function () {
        Route::patch('/photos/{photo}/bill-link', [UploadedPhotoController::class, 'updateBillLink']);
    });
    Route::middleware('permission:delete document')->group(function () {
        Route::delete('/documents/{document}', [DocumentController::class, 'destroy']);
        Route::delete('/photos/{photo}', [UploadedPhotoController::class, 'destroy']);
    });

    // Deputation - NEW permissions
    Route::middleware('permission:view deputation')->group(function () {
        Route::get('deputation-data', [DeputationController::class, 'getInfo']);
    });
    Route::middleware('permission:create deputation')->group(function () {
        Route::post('deputation', [DeputationController::class, 'store']);
    });
    Route::middleware('permission:create claim|create deputation')->group(function () {
        Route::post('registration', [DeputationController::class, 'store'])->middleware('throttle:10,1');
        Route::get('claim-registration/policy', [ClaimRegistrationController::class, 'policy']);
        Route::get('claim-registration/options', [ClaimRegistrationController::class, 'options']);
    });

    // DMS - Document Management System - shares "document" permissions above, plus workflow/share
    Route::prefix('document-management')->group(function () {
        Route::middleware('permission:view document')->group(function () {
            Route::get('dashboard-stats', [DocumentCategoryController::class, 'dashboardStats']);
            Route::get('documents/{id}/signature', [DocumentSignatureController::class, 'show']);
            Route::get('categories', [DocumentCategoryController::class, 'index']);
            Route::get('categories/{category}', [DocumentCategoryController::class, 'show']);
            Route::get('assignable-users', [DmsDocumentController::class, 'assignableUsers']);
            Route::get('documents/my-tasks', [DmsDocumentController::class, 'myTasks']);
            Route::get('documents', [DmsDocumentController::class, 'index']);
            Route::get('documents/{document}', [DmsDocumentController::class, 'show']);
            Route::get('documents/{document}/comments', [DocumentCommentController::class, 'index']);
            Route::get('documents/{document}/share-links', [DocumentShareLinkController::class, 'index']);
            Route::get('documents/{document}/versions', [DocumentVersionController::class, 'index']);
            Route::get('file-requests', [FileRequestController::class, 'index']);
            Route::get('file-requests/{fileRequest}', [FileRequestController::class, 'show']);
            Route::get('file-requests/{fileRequest}/submissions', [FileRequestController::class, 'submissions']);
            Route::get('documents/{document}/available-transitions', [DocumentWorkflowController::class, 'availableTransitions']);
            Route::get('transitions/{transition}/assignable-users', [DocumentWorkflowController::class, 'assignableUsers']);
            Route::post('documents/{document}/transition', [DocumentWorkflowController::class, 'transition']);
            Route::get('memos', [MemoController::class, 'index']);
            Route::get('memo-workflows', [MemoController::class, 'workflows']);
            Route::get('memos/{memo}', [MemoController::class, 'show']);
            Route::get('memos/{memo}/attachments/{attachment}', [MemoController::class, 'downloadAttachment']);
            Route::get('audit-trails', [DmsDocumentController::class, 'audit_trails']);
        });
        Route::middleware('permission:create document')->group(function () {
            Route::post('categories', [DocumentCategoryController::class, 'store']);
            Route::post('documents', [DmsDocumentController::class, 'store']);
            Route::post('documents/{document}/comments', [DocumentCommentController::class, 'save']);
            Route::post('documents/{document}/versions', [DocumentVersionController::class, 'store']);
            Route::post('file-requests', [FileRequestController::class, 'store']);
            Route::post('documents/{key}/signature', [DocumentSignatureController::class, 'store']);
            Route::post('memos', [MemoController::class, 'store']);
            Route::put('memos/{memo}', [MemoController::class, 'update']);
            Route::delete('memos/{memo}', [MemoController::class, 'destroy']);
            Route::delete('memos/{memo}/attachments/{attachment}', [MemoController::class, 'destroyAttachment']);
        });
        Route::middleware('permission:edit document')->group(function () {
            Route::put('categories/{category}', [DocumentCategoryController::class, 'update']);
            Route::put('documents/{document}', [DmsDocumentController::class, 'update']);
            Route::put('comments/{comment}', [DocumentCommentController::class, 'update']);
            Route::put('file-requests/{fileRequest}', [FileRequestController::class, 'update']);
            Route::post('documents/{key}/archive', [DmsDocumentController::class, 'archive']);
            Route::post('documents/{key}/unarchive', [DmsDocumentController::class, 'unarchive']);
            Route::post('documents/{document}/restore', [DmsDocumentController::class, 'restore'])->withTrashed();
            Route::post('documents/{document}/versions/{version}/restore', [DocumentVersionController::class, 'restore']);
        });
        Route::middleware('permission:delete document')->group(function () {
            Route::delete('categories/{category}', [DocumentCategoryController::class, 'destroy']);
            Route::delete('documents/{document}', [DmsDocumentController::class, 'destroy']);
            Route::delete('documents/{key}/force', [DmsDocumentController::class, 'forceDestroy']);
            Route::delete('comments/{comment}', [DocumentCommentController::class, 'destroy']);
            Route::delete('file-requests/{fileRequest}', [FileRequestController::class, 'destroy']);
        });
        Route::middleware('permission:share document')->group(function () {
            Route::post('documents/{document}/share-links', [DocumentShareLinkController::class, 'share']);
            Route::delete('documents/{document}/share-links/{shareLink}', [DocumentShareLinkController::class, 'revoke']);
        });
        Route::middleware('permission:manage document workflow')->group(function () {
            Route::get('workflows', [WorkflowController::class, 'index']);
            Route::get('workflows/{workflow}', [WorkflowController::class, 'show']);
            Route::post('workflows', [WorkflowController::class, 'store']);
            Route::put('workflows/{workflow}', [WorkflowController::class, 'update']);
            Route::delete('workflows/{workflow}', [WorkflowController::class, 'destroy']);
            Route::post('workflows/draft', [WorkflowController::class, 'storeDraft']);
            Route::post('workflows/{workflow}/steps', [WorkflowController::class, 'storeStep']);
            Route::put('workflows/{workflow}/steps/{step}', [WorkflowController::class, 'updateStep']);
            Route::delete('workflows/{workflow}/steps/{step}', [WorkflowController::class, 'destroyStep']);
            Route::post('workflows/{workflow}/transitions', [WorkflowController::class, 'storeTransition']);
            Route::put('workflows/{workflow}/transitions/{transition}', [WorkflowController::class, 'updateTransition']);
            Route::delete('workflows/{workflow}/transitions/{transition}', [WorkflowController::class, 'destroyTransition']);
            Route::post('documents/{document}/apply-workflow', [DocumentWorkflowController::class, 'applyWorkflow']);
        });
        Route::middleware('permission:request clients documents')->group(function () {
            Route::post('file-requests/{fileRequest}/submissions/{submission}/approve', [FileRequestController::class, 'approve']);
            Route::post('file-requests/{fileRequest}/submissions/{submission}/reject', [FileRequestController::class, 'reject']);
        });
    });

    // Client Follow-ups - NEW permissions
    Route::middleware('permission:view client follow-up')->group(function () {
        Route::get('/client-follow-ups', [ClientFollowUpController::class, 'index']);
        Route::get('/client-follow-ups/{clientFollowUp}', [ClientFollowUpController::class, 'show']);
    });
    Route::middleware('permission:create client follow-up')->group(function () {
        Route::post('/client-follow-ups', [ClientFollowUpController::class, 'store']);
    });
    Route::middleware('permission:edit client follow-up')->group(function () {
        Route::put('/client-follow-ups/{clientFollowUp}', [ClientFollowUpController::class, 'update']);
    });
    Route::middleware('permission:delete client follow-up')->group(function () {
        Route::delete('/client-follow-ups/{clientFollowUp}', [ClientFollowUpController::class, 'destroy']);
    });

    // Comments (on claims) - NEW permissions
    Route::middleware('permission:view claim comment')->group(function () {
        Route::get('/claims/{claimId}/comments', [ReportsController::class, 'getComments']);
    });
    Route::middleware('permission:create claim comment')->group(function () {
        Route::post('/claims/{claimId}/comments', [ReportsController::class, 'saveComment']);
    });
    Route::middleware('permission:edit claim comment')->group(function () {
        Route::put('/claims/{claimId}/comments/{commentId}', [ReportsController::class, 'updateComment']);
        Route::patch('/claims/{claimId}/comments/{commentId}/status', [ReportsController::class, 'updateCommentStatus']);
    });
    Route::middleware('permission:delete claim comment')->group(function () {
        Route::delete('/claims/{claimId}/comments/{commentId}', [ReportsController::class, 'deleteComment']);
    });

    // Admin Reports - existing permissions
    Route::prefix('doc')->group(function () {
        Route::middleware('permission:current claim report')->group(function () {
            Route::get('/current-reports', [AdminReportController::class, 'currentReport']);
        });
        Route::middleware('permission:view discharge voucher')->group(function () {
            Route::get('/dv-cases', [AdminReportController::class, 'dvCases']);
        });
        Route::middleware('permission:view forwarded cases')->group(function () {
            Route::get('/forwarded-reports', [AdminReportController::class, 'forwardedReports']);
        });
    });

    // Market - existing permission
    Route::prefix('market')->middleware('permission:view market search')->group(function () {
        Route::get('/companies', [MarketSearchController::class, 'companies']);
        Route::get('/models', [MarketSearchController::class, 'models']);
        Route::get('/years', [MarketSearchController::class, 'years']);
        Route::get('/items', [MarketSearchController::class, 'items']);
        Route::get('/records', [MarketSearchController::class, 'records']);
        Route::get('fullTextSearch', [MarketSearchController::class, 'suggest']);
        Route::get('/locations', [MarketSearchController::class, 'locations']);
    });

    // Surveyor Workshop Ratings - NEW permission
    Route::prefix('surveyor-workshop-ratings')->middleware('permission:manage surveyor rating')->group(function () {
        Route::get('/', [SurveyorWorkshopRatingController::class, 'index']);
        Route::post('/', [SurveyorWorkshopRatingController::class, 'store']);
        Route::get('/{surveyorWorkshopRate}', [SurveyorWorkshopRatingController::class, 'show']);
        Route::put('/{surveyorWorkshopRate}', [SurveyorWorkshopRatingController::class, 'update']);
        Route::delete('/{surveyorWorkshopRate}', [SurveyorWorkshopRatingController::class, 'destroy']);
        Route::get('/claim/{claimId}', [SurveyorWorkshopRatingController::class, 'getByClaimId']);
        Route::get('/surveyor/{surveyorId}', [SurveyorWorkshopRatingController::class, 'getBySurveyorId']);
        Route::get('/workshop/{workshopId}', [SurveyorWorkshopRatingController::class, 'getByWorkshopId']);
    });

    Route::middleware('role:super_admin|admin')->group(function () {
        Route::get('login-histories', [\App\Http\Controllers\Api\HistoryController::class, 'login']);
        Route::get('setup-histories', [\App\Http\Controllers\Api\HistoryController::class, 'setup']);
    });

    // Banks - uses the existing underwriting/client permissions
    Route::middleware('permission:view claim')->group(function () {
        Route::get('banks', [BankController::class, 'index']);
        Route::get('classwise-vat-settings', [ClasswiseVatSettingController::class, 'index']);
        Route::get('commission-tds-settings', [CommissionTdsSettingController::class, 'index']);
    });
    Route::middleware('permission:create client')->group(function () {
        Route::post('banks', [BankController::class, 'store']);
        Route::post('classwise-vat-settings', [ClasswiseVatSettingController::class, 'store']);
        Route::post('classwise-vat-settings/bulk', [ClasswiseVatSettingController::class, 'bulkStore']);
        Route::post('commission-tds-settings', [CommissionTdsSettingController::class, 'store']);
        Route::post('commission-tds-settings/bulk', [CommissionTdsSettingController::class, 'bulkStore']);
    });
    Route::middleware('permission:edit client')->group(function () {
        Route::put('banks/{bank}', [BankController::class, 'update']);
        Route::put('classwise-vat-settings/{classwiseVatSetting}', [ClasswiseVatSettingController::class, 'update']);
        Route::put('commission-tds-settings/{commissionTdsSetting}', [CommissionTdsSettingController::class, 'update']);
    });
    Route::middleware('permission:delete client')->group(function () {
        Route::delete('banks/{bank}', [BankController::class, 'destroy']);
        Route::delete('classwise-vat-settings/{classwiseVatSetting}', [ClasswiseVatSettingController::class, 'destroy']);
        Route::delete('commission-tds-settings/{commissionTdsSetting}', [CommissionTdsSettingController::class, 'destroy']);
    });

    // Branches - uses the existing underwriting/client permissions
    Route::middleware('permission:view claim')->group(function () {
        Route::get('branches', [BranchController::class, 'index']);
        Route::get('branches/{branch}', [BranchController::class, 'show']);
        Route::get('branch-lookups/{type}', [BranchLookupController::class, 'index']);
    });
    Route::middleware('permission:create client')->post('branches', [BranchController::class, 'store']);
    Route::middleware('permission:edit client')->put('branches/{branch}', [BranchController::class, 'update']);
    Route::middleware('permission:edit client')->patch('branches/{branch}/disabled', [BranchController::class, 'setDisabled']);
    Route::middleware('permission:delete client')->delete('branches/{branch}', [BranchController::class, 'destroy']);
    Route::middleware('permission:create client')->post('branch-lookups/{type}', [BranchLookupController::class, 'store']);
    Route::middleware('permission:edit client')->put('branch-lookups/{type}/{id}', [BranchLookupController::class, 'update']);
    Route::middleware('permission:delete client')->delete('branch-lookups/{type}/{id}', [BranchLookupController::class, 'destroy']);

    Route::middleware('permission:manage branch sum insured limits')->group(function () {
        Route::get('branch-product-sum-insured-limits', [BranchProductSumInsuredLimitController::class, 'index']);
        Route::post('branch-product-sum-insured-limits', [BranchProductSumInsuredLimitController::class, 'store']);
    });

    // Currencies and exchange rates - uses the existing underwriting/client permissions
    Route::middleware('permission:view claim')->group(function () {
        Route::get('currencies', [CurrencyController::class, 'index']);
        Route::get('currency-exchange-rates', [CurrencyExchangeRateController::class, 'index']);
    });
    Route::middleware('permission:create client')->group(function () {
        Route::post('currencies', [CurrencyController::class, 'store']);
        Route::post('currency-exchange-rates', [CurrencyExchangeRateController::class, 'store']);
    });
    Route::middleware('permission:edit client')->group(function () {
        Route::put('currencies/{currency}', [CurrencyController::class, 'update']);
        Route::put('currency-exchange-rates/{currency_exchange_rate}', [CurrencyExchangeRateController::class, 'update']);
    });
    Route::middleware('permission:delete client')->group(function () {
        Route::delete('currencies/{currency}', [CurrencyController::class, 'destroy']);
        Route::delete('currency-exchange-rates/{currency_exchange_rate}', [CurrencyExchangeRateController::class, 'destroy']);
    });

    // Field officers - uses the existing underwriting/client permissions
    Route::middleware('permission:view claim')->group(function () {
        Route::get('field-officers', [FieldOfficerController::class, 'index']);
        Route::get('field-officers/{fieldOfficer}', [FieldOfficerController::class, 'show']);
        Route::get('field-officer-targets', [FieldOfficerTargetController::class, 'index']);
        Route::get('fiscal-years', [FiscalYearController::class, 'index']);
        Route::get('quarters', [QuarterController::class, 'index']);
    });
    Route::middleware('permission:create client')->post('fiscal-years', [FiscalYearController::class, 'store']);
    Route::middleware('permission:edit client')->put('fiscal-years/{fiscalYear}', [FiscalYearController::class, 'update']);
    Route::middleware('permission:delete client')->delete('fiscal-years/{fiscalYear}', [FiscalYearController::class, 'destroy']);
    Route::middleware('permission:create client')->post('quarters', [QuarterController::class, 'store']);
    Route::middleware('permission:edit client')->put('quarters/{quarter}', [QuarterController::class, 'update']);
    Route::middleware('permission:delete client')->delete('quarters/{quarter}', [QuarterController::class, 'destroy']);
    Route::middleware('permission:create client')->post('field-officers', [FieldOfficerController::class, 'store']);
    Route::middleware('permission:create client')->post('field-officer-targets', [FieldOfficerTargetController::class, 'store']);
    Route::middleware('permission:create client')->post('field-officer-targets/bulk', [FieldOfficerTargetController::class, 'bulkStore']);
    Route::middleware('permission:delete client')->delete('field-officer-targets/{fieldOfficerTarget}', [FieldOfficerTargetController::class, 'destroy']);
    Route::middleware('permission:edit client')->put('field-officers/{fieldOfficer}', [FieldOfficerController::class, 'update']);
    Route::middleware('permission:delete client')->delete('field-officers/{fieldOfficer}', [FieldOfficerController::class, 'destroy']);

    // Reinsurance - NEW permissions
    Route::middleware('permission:view reinsurance')->group(function () {
        Route::get('reinsurance-dashboard', [ReinsuranceDashboardController::class, 'index']);
        Route::get('reinsurance-companies', [ReinsuranceCompanyController::class, 'index']);
        Route::get('reinsurance-companies/{reinsurance_company}', [ReinsuranceCompanyController::class, 'show']);
        Route::get('reinsurance-settings/calculation', [ReinsuranceCalculationController::class, 'index']);
        Route::get('reinsurance-distributions', [ReinsuranceDistributionController::class, 'index']);
        Route::get('reinsurance-settings/years', [ReinsuranceSettingController::class, 'years']);
        Route::get('reinsurance-settings', [ReinsuranceSettingController::class, 'index']);
        Route::get('treaty-types', [TreatyTypeController::class, 'index']);
        Route::get('treaties', [TreatyController::class, 'index']);
        Route::get('reinsurance-share-distributions', [ReinsuranceShareDistributionController::class, 'index']);
        Route::get('reinsurance-distribution/policies', [ReinsuranceShareDistributionController::class, 'policies']);
    });
    Route::middleware('permission:manage reinsurance')->group(function () {
        Route::post('reinsurance/inward-facultative', [ReinsuranceShareDistributionController::class, 'storeInwardPolicy']);
        Route::put('reinsurance/inward-facultative/{id}', [ReinsuranceShareDistributionController::class, 'updateInwardPolicy']);
        Route::delete('reinsurance/inward-facultative/{id}', [ReinsuranceShareDistributionController::class, 'destroyInwardPolicy']);
        Route::post('reinsurance-companies', [ReinsuranceCompanyController::class, 'store']);
        Route::put('reinsurance-companies/{reinsurance_company}', [ReinsuranceCompanyController::class, 'update']);
        Route::delete('reinsurance-companies/{reinsurance_company}', [ReinsuranceCompanyController::class, 'destroy']);
        Route::post('reinsurance-settings/calculation', [ReinsuranceCalculationController::class, 'store']);
        Route::post('reinsurance-distributions', [ReinsuranceDistributionController::class, 'store']);
        Route::delete('reinsurance-distributions', [ReinsuranceDistributionController::class, 'destroy']);
        Route::post('reinsurance-distributions/facultative-offer', [ReinsuranceDistributionController::class, 'sendFacultativeOffer']);
        Route::post('reinsurance-settings/bulk', [ReinsuranceSettingController::class, 'bulkSave']);
        Route::post('reinsurance-settings', [ReinsuranceSettingController::class, 'store']);
        Route::post('treaty-types', [TreatyTypeController::class, 'store']);
        Route::post('treaties', [TreatyController::class, 'store']);
        Route::put('treaties/{treaty}', [TreatyController::class, 'update']);
        Route::delete('treaties/{treaty}', [TreatyController::class, 'destroy']);
        Route::post('reinsurance-share-distributions', [ReinsuranceShareDistributionController::class, 'store']);
        Route::put('reinsurance-share-distributions/{reinsurance_share_distribution}', [ReinsuranceShareDistributionController::class, 'update']);
        Route::put('reinsurance-settings/{reinsurance_setting}', [ReinsuranceSettingController::class, 'update']);
        Route::delete('reinsurance-settings/{reinsurance_setting}', [ReinsuranceSettingController::class, 'destroy']);
        Route::put('treaty-types/{treaty_type}', [TreatyTypeController::class, 'update']);
        Route::delete('treaty-types/{treaty_type}', [TreatyTypeController::class, 'destroy']);
    });

    // Products - NEW permissions
    Route::middleware('permission:view product')->group(function () {
        Route::get('products/departments', [ProductController::class, 'departments']);
        Route::get('products', [ProductController::class, 'index']);
        Route::get('products/{product}', [ProductController::class, 'show']);
    });
    Route::middleware('permission:manage product')->group(function () {
        Route::post('products/departments', [ProductController::class, 'storeDepartment']);
        Route::put('products/departments/{department}', [ProductController::class, 'updateDepartment']);
        Route::delete('products/departments/{department}', [ProductController::class, 'destroyDepartment']);
        Route::post('products', [ProductController::class, 'store']);
        Route::put('products/{product}', [ProductController::class, 'update']);
        Route::delete('products/{product}', [ProductController::class, 'destroy']);
    });
    Route::middleware('permission:view policy')->get('numbering-settings', [NumberingSettingController::class, 'index']);
    Route::middleware('permission:view policy')->get('numbering-settings/preview', [NumberingSettingController::class, 'preview']);
    Route::middleware('permission:manage policy')->put('numbering-settings/{type}', [NumberingSettingController::class, 'update']);

    Route::middleware('permission:manage policy')->group(function () {
        Route::post('policy/risk-premium', [PolicyController::class, 'storeRiskPremium']);
        Route::post('policy/product-form-fields', [PolicyController::class, 'storeProductFormFields']);
        Route::post('policy/product-schedule-settings', [PolicyController::class, 'storeProductScheduleSettings']);
        Route::post('policy/product-summary-settings', [PolicyController::class, 'storeProductSummarySettings']);
        Route::get('policy/classwise-vat-default', [PolicyController::class, 'classwiseVatDefault']);
        Route::post('policy/formula-rules', [PolicyController::class, 'storeFormulaRules']);
        Route::post('policy/calculate', [PolicyController::class, 'calculate']);
        Route::post('policy/create-policy-client', [PolicyController::class, 'createPolicyClient']);
        Route::post('policy/templates', [PolicyController::class, 'storeTemplate']);
        Route::put('policy/templates/{id}', [PolicyController::class, 'updateTemplate']);
        Route::delete('policy/templates/{id}', [PolicyController::class, 'destroyTemplate']);
        Route::post('policy/import-settings', [PolicyController::class, 'importProductSettings']);
        Route::post('policy/import-all-settings', [PolicyController::class, 'importAllSettings']);
        Route::get('policy/backups', [PolicyController::class, 'listBackups']);

        Route::get('policy/backups/{filename}', [PolicyController::class, 'downloadBackup']);
        Route::post('policies', [PolicyController::class, 'storePolicy']);
        Route::post('policies/{id}/duplicate', [PolicyController::class, 'duplicatePolicy']);
        Route::post('policies/{id}/request-approval', [PolicyApprovalController::class, 'request']);
        Route::post('policies/{id}/approve', [PolicyApprovalController::class, 'approve']);
        Route::post('policies/{id}/reject', [PolicyApprovalController::class, 'reject']);
        Route::get('policy-approvals', [PolicyApprovalController::class, 'index']);
        Route::get('policy-approvals/{id}', [PolicyApprovalController::class, 'show']);
        Route::post('policy-approvals/{id}/approve', [PolicyApprovalController::class, 'approveRequest']);
        Route::get('policies/{id}/history', [PolicyController::class, 'policyHistory']);
        Route::post('policies/{id}/renew', [PolicyController::class, 'renewPolicy']);
    });

    // Fraud Detection - NEW permissions (higher risk module)
    Route::prefix('fraud')->group(function () {
        Route::middleware('permission:view fraud reports')->group(function () {
            Route::get('/policy-level', [FraudDetectionController::class, 'policyLevel']);
            Route::get('/highest-claims', [FraudDetectionController::class, 'highestClaims']);
            Route::get('/multiple-claims', [FraudDetectionController::class, 'multipleClaims']);
            Route::get('/accident-level', [FraudDetectionController::class, 'accidentLevel']);
            Route::get('/document-level', [FraudDetectionController::class, 'documentLevel']);
            Route::get('/claims-by-investigator', [FraudDetectionController::class, 'claimsByInvestigator']);
            Route::get('/high-frequency-zones', [FraudDetectionController::class, 'highFrequencyZones']);
            Route::get('/repeat-offenders', [FraudDetectionController::class, 'repeatOffenders']);
            Route::get('/duplicate-accidents', [FraudDetectionController::class, 'duplicateAccidents']);
            Route::get('/suspicious-claimants', [FraudDetectionController::class, 'suspiciousClaimants']);
            Route::get('/blacklisted-vehicles', [FraudDetectionController::class, 'blacklistedVehicles']);
        });
        Route::middleware('permission:manage blacklist')->group(function () {
            Route::post('/blacklisted-vehicles', [FraudDetectionController::class, 'storeBlacklistedVehicle']);
            Route::delete('/blacklisted-vehicles/{blacklistedVehicle}', [FraudDetectionController::class, 'destroyBlacklistedVehicle']);
        });
    });

    // Client KYC - NEW permission (module-level to start)
    Route::prefix('clients/{client}')->middleware('permission:manage client kyc')->group(function () {
        Route::get('/kyc', [ClientKycController::class, 'show']);
        Route::get('/kyc/history', [ClientKycController::class, 'history'])->middleware('role:super_admin');
        Route::put('/kyc', [ClientKycController::class, 'update']);
        Route::post('/kyc/submit', [ClientKycController::class, 'submit']);
        Route::post('/directors', [ClientKycController::class, 'storeDirector']);
        Route::put('/directors/{director}', [ClientKycController::class, 'updateDirector']);
        Route::delete('/directors/{director}', [ClientKycController::class, 'destroyDirector']);
        Route::post('/signatories', [ClientKycController::class, 'storeSignatory']);
        Route::put('/signatories/{signatory}', [ClientKycController::class, 'updateSignatory']);
        Route::delete('/signatories/{signatory}', [ClientKycController::class, 'destroySignatory']);
        Route::post('/branches', [ClientKycController::class, 'storeBranch']);
        Route::put('/branches/{branch}', [ClientKycController::class, 'updateBranch']);
        Route::delete('/branches/{branch}', [ClientKycController::class, 'destroyBranch']);
        Route::get('/documents', [ClientKycController::class, 'showDocuments']);
        Route::post('/documents', [ClientKycController::class, 'updateDocuments']);
    });

    // superadmin only
    Route::middleware('role:super_admin')->group(function () {
        Route::patch('/webhooks/support-tickets/{ticketNumber}/resolve', [SupportTicketWebhookController::class, 'resolve']);
    });
    // PMS pages: access is checked per page (scope) in the controller.
    Route::post('/embed/stocks-of-the-day/token', [EmbedTokenProxyController::class, 'stocksOfTheDayToken']);
    Route::middleware('permission:view logs')->group(function () {
        Route::get('/logs', [AuthController::class, 'logs']);
    });

    /*
    |--------------------------------------------------------------------------
    | Former "role:super_admin|admin" routes -> now permission-driven
    |--------------------------------------------------------------------------
    | No outer role: wrapper anymore - each route/group carries its own
    | permission: middleware, so a custom role with the right permissions
    | works here automatically.
    */

    // User management (admin actions)
    Route::middleware('permission:view user')->group(function () {
        Route::get('users', [AuthController::class, 'index']);
        Route::get('user-branches', [BranchController::class, 'userOptions']);
    });
    Route::middleware('permission:create user')->group(function () {
        Route::post('users', [AuthController::class, 'store']);
    });
    Route::middleware('permission:edit user')->group(function () {
        Route::put('users/{user}', [AuthController::class, 'update']);
    });
    Route::middleware('permission:delete user')->group(function () {
        Route::delete('users/{user}', [AuthController::class, 'destroy']);
    });
    Route::middleware('permission:reset password')->group(function () {
        Route::put('/users/{id}/reset-password', [AuthController::class, 'resetPassword']);
    });

    // Site settings
    Route::middleware('permission:manage site settings')->group(function () {
        Route::get('/site-settings', [SiteSettingController::class, 'index']);
        Route::post('/site-settings', [SiteSettingController::class, 'update']);
    });

    // Role management
    Route::middleware('permission:view role')->group(function () {
        Route::get('/roles/{role}', [AuthController::class, 'showRole']);
    });
    Route::middleware('permission:edit role')->group(function () {
        Route::put('/roles/{role}', [AuthController::class, 'updateRole']);
    });
    Route::middleware('permission:delete role')->group(function () {
        Route::delete('/roles/{role}', [AuthController::class, 'destroyRole']);
    });
    Route::middleware('permission:create role')->group(function () {
        Route::post('/roles', [AuthController::class, 'storeRole']);
    });

    // Surveyor/Accountant assignment
    Route::middleware('permission:assign surveyor')->group(function () {
        Route::post('/assign-surveyor', [AuthController::class, 'assignSurveyor']);
        Route::post('/assign-surveyor/pdf-preview', [AuthController::class, 'previewSurveyorAppointmentPdf']);
    });
    Route::middleware('permission:assign accountant')->group(function () {
        Route::post('/assign-accountant', [AuthController::class, 'assignAccountant']);
    });

    // Lookups admin
    Route::prefix('admin')->middleware('permission:manage lookup types')->group(function () {
        Route::get('/endorsement-numbers', [EndorsementNumberController::class, 'index']);
        Route::post('/endorsement-numbers', [EndorsementNumberController::class, 'store']);
        Route::put('/endorsement-numbers/{endorsementNumber}', [EndorsementNumberController::class, 'update']);
        Route::delete('/endorsement-numbers/{endorsementNumber}', [EndorsementNumberController::class, 'destroy']);
        Route::get('/lookup-types', [LookupController::class, 'types']);
        Route::post('/lookup-types', [LookupController::class, 'storeType']);
        Route::put('/lookup-types/{lookupType}', [LookupController::class, 'updateType']);
        Route::delete('/lookup-types/{lookupType}', [LookupController::class, 'destroyType']);
        Route::post('/lookup-values', [LookupController::class, 'storeValue']);
        Route::put('/lookup-values/{value}', [LookupController::class, 'updateValue']);
        Route::delete('/lookup-values/{value}', [LookupController::class, 'destroyValue']);
        Route::get('/property-rates', [LookupController::class, 'getPropertyRate']);
        Route::get('/property-rates/{id}', [LookupController::class, 'findPropertyRate']);
        Route::get('/risk-natures', [LookupController::class, 'getRiskNatures']);
        Route::post('/lookup-values/import', [LookupController::class, 'importValues']);
    });

    /*
    |--------------------------------------------------------------------------
    | Former "role:super_admin" only route -> now permission-driven
    |--------------------------------------------------------------------------
    */
    Route::middleware('permission:approve registration')->group(function () {
        Route::post('/users/{user}/approve-registration', [AuthController::class, 'approveRegistration']);
    });
    Route::middleware('role:super_admin')->prefix('marine')->group(function () {
        // SPECIFIC ROUTES MUST COME FIRST
        Route::get('/rates/search', [MarineController::class, 'search']); // Search rates
        Route::get('/rates/item/{itemName}', [MarineController::class, 'getByItemName']); // Get by item name

        // GENERIC ROUTES COME LAST
        Route::get('/rates', [MarineController::class, 'index']); // GET all with pagination
        Route::post('/rates', [MarineController::class, 'store']); // POST create new
        Route::get('/rates/{id}', [MarineController::class, 'show']); // GET single
        Route::put('/rates/{id}', [MarineController::class, 'update']); // PUT update
        Route::delete('/rates/{id}', [MarineController::class, 'destroy']); // DELETE delete
    });
});

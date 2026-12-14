# Survey App — Project Structure & Reference

## Overview

A **Survey Management Web + Mobile Application** — two projects, one repo, one domain:

- `survey-api/` → Laravel 12 REST API
- `survey-frontend/` → Vue 3 SPA + Capacitor mobile

| URL                | Serves      |
| ------------------ | ----------- |
| `yourapp.com/`     | Vue SPA     |
| `yourapp.com/api/` | Laravel API |

---

## Tech Stack

### Backend — `survey-api/`

| Layer     | Technology      | Version                       |
| --------- | --------------- | ----------------------------- |
| Language  | PHP             | 8.3                           |
| Framework | Laravel         | 12.x                          |
| Database  | MySQL           | 8.x                           |
| Auth      | Laravel Sanctum | Cookie (web) + Token (mobile) |
| ORM       | Eloquent        | built-in                      |
| API Style | REST            | JSON                          |
| Server    | Nginx + PHP-FPM | Ubuntu / CloudPanel           |

### Frontend — `survey-frontend/`

| Layer          | Technology             | Version               |
| -------------- | ---------------------- | --------------------- |
| Language       | JavaScript             | ES2023                |
| Framework      | Vue                    | 3.x (Composition API) |
| Build Tool     | Vite                   | 6.x                   |
| Styling        | Tailwind CSS           | 4.x                   |
| State          | Pinia                  | 2.x                   |
| Routing        | Vue Router             | 4.x                   |
| HTTP           | Axios                  | 1.x                   |
| Mobile         | Capacitor              | 6.x                   |
| Secure Storage | @capacitor/preferences | -                     |

---

## Folder Structure

```
# Project Structure

```

survey/
├── survey-api
│ ├── app
│ │ ├── Console
│ │ │ └── Commands
│ │ │ ├── BackfillLossAssessmentClaimId.php
│ │ │ ├── FillDistricts.php
│ │ │ ├── FillMunicipalities.php
│ │ │ ├── FreshCommand.php
│ │ │ ├── ImportPropertyRates.php
│ │ │ ├── MigrateLegacyData.php
│ │ │ └── ReadPropertyPremiumRates.php
│ │ ├── Http
│ │ │ ├── Controllers
│ │ │ │ ├── Api
│ │ │ │ │ ├── AccountingController.php
│ │ │ │ │ ├── AccountSubTypeController.php
│ │ │ │ │ ├── AgentController.php
│ │ │ │ │ ├── CentralSupportTicketController.php
│ │ │ │ │ ├── ChartOfAccountController.php
│ │ │ │ │ ├── ClientKycController.php
│ │ │ │ │ ├── LocationController.php
│ │ │ │ │ ├── LookupController.php
│ │ │ │ │ ├── PolicyController.php
│ │ │ │ │ ├── ProductController.php
│ │ │ │ │ ├── ReinsuranceCalculationController.php
│ │ │ │ │ ├── ReinsuranceCompanyController.php
│ │ │ │ │ ├── ReinsuranceSettingController.php
│ │ │ │ │ ├── SupportTicketWebhookController.php
│ │ │ │ │ ├── TransactionEntryController.php
│ │ │ │ │ ├── TransactionTypeController.php
│ │ │ │ │ └── VendorController.php
│ │ │ │ ├── DMS
│ │ │ │ │ ├── DocumentCommentController.php
│ │ │ │ │ ├── DocumentController.php
│ │ │ │ │ ├── DocumentShareLinkController.php
│ │ │ │ │ ├── DocumentSignatureController.php
│ │ │ │ │ ├── DocumentVersionController.php
│ │ │ │ │ ├── DocumentWorkflowController.php
│ │ │ │ │ ├── FileRequestController.php
│ │ │ │ │ └── WorkflowController.php
│ │ │ │ ├── AdminReportController.php
│ │ │ │ ├── AuthController.php
│ │ │ │ ├── ClientController.php
│ │ │ │ ├── ClientFollowUpController.php
│ │ │ │ ├── Controller.php
│ │ │ │ ├── DashboardController.php
│ │ │ │ ├── DeputationController.php
│ │ │ │ ├── DocumentCategoryController.php
│ │ │ │ ├── DocumentController.php
│ │ │ │ ├── DynamicSummaryReportController.php
│ │ │ │ ├── EmbedTokenController.php
│ │ │ │ ├── EmbedTokenProxyController.php
│ │ │ │ ├── FraudDetectionController.php
│ │ │ │ ├── FrontendController.php
│ │ │ │ ├── LookupController.php
│ │ │ │ ├── MarineController.php
│ │ │ │ ├── MarketSearchController.php
│ │ │ │ ├── MedicalDataController.php
│ │ │ │ ├── NotificationController.php
│ │ │ │ ├── PanController.php
│ │ │ │ ├── ProfileController.php
│ │ │ │ ├── ReportsController.php
│ │ │ │ ├── SiteSettingController.php
│ │ │ │ ├── SurveyorDocumentController.php
│ │ │ │ ├── SurveyorLimitController.php
│ │ │ │ ├── SurveyorWorkshopRatingController.php
│ │ │ │ ├── UnderwritingSettingController.php
│ │ │ │ ├── UploadedPhotoController.php
│ │ │ │ └── WorkshopController.php
│ │ │ ├── Middleware
│ │ │ │ └── TrustProxies.php
│ │ │ ├── Requests
│ │ │ │ ├── StoreAgentRequest.php
│ │ │ │ ├── StoreProductRequest.php
│ │ │ │ ├── UpdateAgentRequest.php
│ │ │ │ └── UpdateProductRequest.php
│ │ │ └── Resources
│ │ │ └── ClaimNoteResource.php
│ │ ├── Jobs
│ │ │ ├── DMS
│ │ │ │ ├── CleanOrphanedDocumentFilesJob.php
│ │ │ │ └── PermanentlyDeleteDocumentJob.php
│ │ │ ├── SendRegistrationNotification.php
│ │ │ ├── SendSurveyorAssignedNotification.php
│ │ │ └── SyncLossAssessmentItemsToMarketData.php
│ │ ├── Mail
│ │ │ ├── ClientNotificationMail.php
│ │ │ ├── DeputationCreatedMail.php
│ │ │ ├── FollowUpMail.php
│ │ │ ├── HeadOfficeDeputationMail.php
│ │ │ └── SurveyorAppointmentMail.php
│ │ ├── Models
│ │ │ ├── Account
│ │ │ │ ├── AccountSubType.php
│ │ │ │ ├── AccountType.php
│ │ │ │ ├── ChartOfAccount.php
│ │ │ │ ├── Transaction.php
│ │ │ │ ├── TransactionEntry.php
│ │ │ │ ├── TransactionType.php
│ │ │ │ └── Vendor.php
│ │ │ ├── DMS
│ │ │ │ ├── Document.php
│ │ │ │ ├── DocumentCategory.php
│ │ │ │ ├── DocumentShareLink.php
│ │ │ │ ├── DocumentVersion.php
│ │ │ │ ├── DocumentWorkflow.php
│ │ │ │ ├── DocumentWorkflowAction.php
│ │ │ │ ├── DocumentWorkflowAssignment.php
│ │ │ │ ├── DocumentWorkflowStep.php
│ │ │ │ ├── DocumentWorkflowTransition.php
│ │ │ │ ├── FileRequest.php
│ │ │ │ └── FileRequestSubmission.php
│ │ │ ├── Legacy
│ │ │ │ ├── LegacyCompanyData.php
│ │ │ │ └── LegacyWorkshop.php
│ │ │ ├── Agent.php
│ │ │ ├── BlacklistedVehicle.php
│ │ │ ├── Claim.php
│ │ │ ├── ClaimStatus.php
│ │ │ ├── ClaimSubmitRevertLog.php
│ │ │ ├── ClaimSubType.php
│ │ │ ├── ClaimType.php
│ │ │ ├── Client.php
│ │ │ ├── ClientAddress.php
│ │ │ ├── ClientBranch.php
│ │ │ ├── ClientCompanyDetail.php
│ │ │ ├── ClientDirector.php
│ │ │ ├── ClientFamilyDetail.php
│ │ │ ├── ClientFollowUp.php
│ │ │ ├── ClientKycDetail.php
│ │ │ ├── ClientKycDocument.php
│ │ │ ├── ClientSignatory.php
│ │ │ ├── Comment.php
│ │ │ ├── Company.php
│ │ │ ├── Country.php
│ │ │ ├── DamageType.php
│ │ │ ├── Department.php
│ │ │ ├── DeputationQuotation.php
│ │ │ ├── DeputationQuotationEntry.php
│ │ │ ├── District.php
│ │ │ ├── DocumentComment.php
│ │ │ ├── DriverLicense.php
│ │ │ ├── Enclosure.php
│ │ │ ├── ExecutiveSummary.php
│ │ │ ├── IncidentDetail.php
│ │ │ ├── Item.php
│ │ │ ├── LookupType.php
│ │ │ ├── LookupValue.php
│ │ │ ├── LossAssessmentItem.php
│ │ │ ├── MarineRate.php
│ │ │ ├── MedicalData.php
│ │ │ ├── MedicalMainLoss.php
│ │ │ ├── MedicalSubLossType.php
│ │ │ ├── Municipality.php
│ │ │ ├── PerformaInvoice.php
│ │ │ ├── PhotoMetadata.php
│ │ │ ├── PhotoPrediction.php
│ │ │ ├── PoliceReport.php
│ │ │ ├── PolicyDetail.php
│ │ │ ├── PolicyFormulaRule.php
│ │ │ ├── PolicyProductFormulaSetting.php
│ │ │ ├── PolicyRateRule.php
│ │ │ ├── PolicyWarrantyTemplate.php
│ │ │ ├── Product.php
│ │ │ ├── PropertyRate.php
│ │ │ ├── ReinsuranceCalculation.php
│ │ │ ├── ReinsuranceCompany.php
│ │ │ ├── ReinsuranceSetting.php
│ │ │ ├── ReportCheck.php
│ │ │ ├── ReportForward.php
│ │ │ ├── RiskNature.php
│ │ │ ├── Role.php
│ │ │ ├── SiteSetting.php
│ │ │ ├── StatusReport.php
│ │ │ ├── SupportTicket.php
│ │ │ ├── SurveyorDocument.php
│ │ │ ├── SurveyorWorkshopRate.php
│ │ │ ├── SurveyVisit.php
│ │ │ ├── UnderwritingSetting.php
│ │ │ ├── UploadedDocument.php
│ │ │ ├── UploadedPhoto.php
│ │ │ ├── User.php
│ │ │ ├── User.php.bak
│ │ │ ├── VehicleModel.php
│ │ │ ├── VehicleParticular.php
│ │ │ ├── Workshop.php
│ │ │ ├── WorkshopDetail.php
│ │ │ └── WorkshopRecord.php
│ │ ├── Notifications
│ │ │ ├── RegistrationApprovalRequestedNotification.php
│ │ │ ├── RegistrationApprovedNotification.php
│ │ │ ├── RegistrationCreatedNotification.php
│ │ │ ├── RegistrationEmailVerificationNotification.php
│ │ │ ├── ReportForwardedToSurveyorNotification.php
│ │ │ ├── ReportSubmittedNotification.php
│ │ │ ├── StatusReportSubmittedNotification.php
│ │ │ ├── SupportTicketResolvedNotification.php
│ │ │ └── SurveyorAssignedNotification.php
│ │ ├── Providers
│ │ │ ├── AppServiceProvider.php
│ │ │ └── HorizonServiceProvider.php
│ │ ├── Repositories
│ │ │ └── ClaimRepository.php
│ │ ├── Services
│ │ │ ├── DeputationEmailService.php
│ │ │ ├── DocumentShareLinkService.php
│ │ │ ├── DocumentVersionService.php
│ │ │ ├── DocumentWorkflowService.php
│ │ │ ├── FileRequestService.php
│ │ │ ├── FileUploadService.php
│ │ │ ├── ImageTamperService.php
│ │ │ ├── InsuranceFeeCalculator.php
│ │ │ ├── PaginationService.php
│ │ │ ├── WorkflowService.php
│ │ │ └── WorkflowTransitionService.php
│ │ ├── Swagger
│ │ │ └── SwaggerConfig.php
│ │ └── Traits
│ │ └── GeneratesUploadTokens.php
│ ├── bootstrap
│ │ ├── cache
│ │ ├── app.php
│ │ └── providers.php
│ ├── config
│ │ ├── app.php
│ │ ├── auth.php
│ │ ├── browsershot.php
│ │ ├── cache.php
│ │ ├── cors.php
│ │ ├── database.php
│ │ ├── filesystems.php
│ │ ├── fraud.php
│ │ ├── horizon.php
│ │ ├── l5-swagger.php
│ │ ├── log-viewer.php
│ │ ├── logging.php
│ │ ├── mail.php
│ │ ├── permission.php
│ │ ├── pulse.php
│ │ ├── queue.php
│ │ ├── sanctum.php
│ │ ├── services.php
│ │ └── session.php
│ ├── database
│ │ ├── factories
│ │ │ ├── ClaimFactory.php
│ │ │ ├── ClaimStatusFactory.php
│ │ │ ├── ClaimTypeFactory.php
│ │ │ ├── ClientFactory.php
│ │ │ ├── DamageTypeFactory.php
│ │ │ ├── DeputationQuotationEntryFactory.php
│ │ │ ├── DeputationQuotationFactory.php
│ │ │ ├── DriverLicenseFactory.php
│ │ │ ├── EnclosureFactory.php
│ │ │ ├── ExecutiveSummaryFactory.php
│ │ │ ├── IncidentDetailFactory.php
│ │ │ ├── ItemFactory.php
│ │ │ ├── LossAssessmentItemFactory.php
│ │ │ ├── PoliceReportFactory.php
│ │ │ ├── PolicyDetailFactory.php
│ │ │ ├── RoleFactory.php
│ │ │ ├── StatusReportFactory.php
│ │ │ ├── SurveyVisitFactory.php
│ │ │ ├── UploadedDocumentFactory.php
│ │ │ ├── UserFactory.php
│ │ │ ├── VehicleParticularFactory.php
│ │ │ └── WorkshopFactory.php
│ │ ├── migrations
│ │ │ ├── 0001_01_01_000000_create_users_table.php
│ │ │ ├── 0001_01_01_000001_create_cache_table.php
│ │ │ ├── 0001_01_01_000002_create_jobs_table.php
│ │ │ ├── 2026_05_04_103305_create_personal_access_tokens_table.php
│ │ │ ├── 2026_05_04_120952_add_profile_feilds_to_users_table.php
│ │ │ ├── 2026_05_06_064947_create_roles.php
│ │ │ ├── 2026_05_06_093640_create_claim_types_table.php
│ │ │ ├── 2026_05_06_093709_create_clients_table.php
│ │ │ ├── 2026_05_06_093907_create_client_surveyor_table.php
│ │ │ ├── 2026_05_06_093942_create_claims_table.php
│ │ │ ├── 2026_05_06_102658_add_soft_deletes_to_users_table.php
│ │ │ ├── 2026_05_07_000000_create_uploaded_documents_table.php
│ │ │ ├── 2026_05_07_104709_clean_users_table_columns.php
│ │ │ ├── 2026_05_07_111630_create_policy_details_table.php
│ │ │ ├── 2026_05_07_115740_create_vehicle_particulars_table.php
│ │ │ ├── 2026_05_08_000001_add_soft_deletes_to_uploaded_documents_table.php
│ │ │ ├── 2026_05_08_053728_create_driver_licenses_table.php
│ │ │ ├── 2026_05_08_073440_create_incident_details_table.php
│ │ │ ├── 2026_05_08_073440_create_police_reports_table.php
│ │ │ ├── 2026_05_08_095848_create_survey_visits_table.php
│ │ │ ├── 2026_05_08_101513_create_deputation_quotations_table.php
│ │ │ ├── 2026_05_10_052727_create_pulse_tables.php
│ │ │ ├── 2026_05_10_062757_create_loss_assessment_items_table.php
│ │ │ ├── 2026_05_10_074107_add_assessment_fields_to_loss_assessment_items_table.php
│ │ │ ├── 2026_05_10_075555_create_companies_table.php
│ │ │ ├── 2026_05_10_075555_create_vehicle_models_table.php
│ │ │ ├── 2026_05_10_075556_create_items_table.php
│ │ │ ├── 2026_05_10_075556_create_workshops_table.php
│ │ │ ├── 2026_05_10_075557_create_workshop_records_table.php
│ │ │ ├── 2026_05_10_101039_create_status_reports_table.php
│ │ │ ├── 2026_05_10_113311_update_claims_table_modify_submitted_add_submitted_at_drop_ac.php
│ │ │ ├── 2026_05_10_120000_create_notifications_table.php
│ │ │ ├── 2026_05_10_130000_create_damage_types_and_update_claims_table.php
│ │ │ ├── 2026_05_10_131000_add_surveyor_id_to_clients_table.php
│ │ │ ├── 2026_05_10_131025_create_claim_statuses_table.php
│ │ │ ├── 2026_05_10_132000_drop_client_surveyor_table.php
│ │ │ ├── 2026_05_11_000001_create_executive_summaries_table.php
│ │ │ ├── 2026_05_11_000003_create_enclosures_table.php
│ │ │ ├── 2026_05_11_000004_add_quotation_amounts_to_deputation_quotations.php
│ │ │ ├── 2026_05_11_000005_add_tp_fields_to_enclosures.php
│ │ │ ├── 2026_05_12_000001_add_reverted_fields_to_claim_statuses_table.php
│ │ │ ├── 2026_05_12_064446_create_role_assignable_table.php
│ │ │ ├── 2026_05_12_084802_create_surveyor_workshop_rates_table.php
│ │ │ ├── 2026_05_12_090000_make_claim_id_nullable_in_surveyor_workshop_rates_table.php
│ │ │ ├── 2026_05_12_120000_create_no_claims_table.php
│ │ │ ├── 2026_05_13_000000_create_report_forwards_table.php
│ │ │ ├── 2026_05_13_000001_add_soft_deletes_to_report_forwards_table.php
│ │ │ ├── 2026_05_13_075422_add_soft_deletes_to_clients_table.php
│ │ │ ├── 2026_05_13_120000_add_forwarded_by_to_report_forwards_table.php
│ │ │ ├── 2026_05_13_130000_add_policy_number_to_claims_table.php
│ │ │ ├── 2026_05_14_000001_move_claim_no_to_claims_table.php
│ │ │ ├── 2026_05_14_045254_add_bill_date_to_deputation_quotations_table.php
│ │ │ ├── 2026_05_14_120421_add_invoiced_amounts_to_deputation_quotations.php
│ │ │ ├── 2026_05_14_130001_create_report_checks_table.php
│ │ │ ├── 2026_05_14_160000_create_surveyor_documents_table.php
│ │ │ ├── 2026_05_15_000000_create_performa_invoices_table.php
│ │ │ ├── 2026_05_15_000001_add_image_dimensions_to_uploaded_documents_table.php
│ │ │ ├── 2026_05_15_000001_add_surveyor_fields_to_users_table.php
│ │ │ ├── 2026_05_15_000001_create_comments_table.php
│ │ │ ├── 2026_05_15_000002_add_status_to_comments_table.php
│ │ │ ├── 2026_05_15_074446_create_uploaded_photos_table.php
│ │ │ ├── 2026_05_15_120000_create_deputation_quotation_entries_table.php
│ │ │ ├── 2026_05_15_140000_normalize_vehicle_particulars_ac_values.php
│ │ │ ├── 2026_05_15_150000_add_workshop_id_to_deputation_quotation_entries_table.php
│ │ │ ├── 2026_05_15_160000_drop_workshop_name_and_workshop_type_from_deputation_quotation_entries_table.php
│ │ │ ├── 2026_05_17_000000_add_fee_payable_to_performa_invoices_table.php
│ │ │ ├── 2026_05_17_000000_add_withdraw_to_claims_table.php
│ │ │ ├── 2026_05_17_000001_add_claim_id_and_document_title_to_uploaded_documents_table.php
│ │ │ ├── 2026_05_17_060209_create_permission_tables.php
│ │ │ ├── 2026_05_17_061318_add_spatie_fields_to_roles_table.php
│ │ │ ├── 2026_05_18_000000_create_claim_submit_revert_logs_table.php
│ │ │ ├── 2026_05_18_084121_add_policy_detail_id_to_claims_table.php
│ │ │ ├── 2026_05_18_084243_create_claim_surveyors_table.php
│ │ │ ├── 2026_05_18_104221_add_location_to_workshops_table.php
│ │ │ ├── 2026_05_19_120000_allow_multiple_tp_entries_for_vehicle_and_license.php
│ │ │ ├── 2026_05_19_140000_add_tp_vehicle_particular_id_to_loss_assessment_items.php
│ │ │ ├── 2026_05_20_000000_add_withdraw_reason_to_claims_table.php
│ │ │ ├── 2026_05_20_082506_add_claim_id_to_vehicle_particulars_table.php
│ │ │ ├── 2026_05_20_100000_update_claim_statuses_and_claims_flow.php
│ │ │ ├── 2026_05_21_000002_add_approve_remark_to_claim_statuses_table.php
│ │ │ ├── 2026_05_22_000001_add_receipt_fields_to_uploaded_documents_table.php
│ │ │ ├── 2026_05_22_080800_rename_client_id_to_claim_id_in_survey_visits_table.php
│ │ │ ├── 2026_05_22_084634_replace_client_id_with_claim_id_in_incident_details_table.php
│ │ │ ├── 2026_05_22_114024_change_client_id_to_claim_id_in_executive_summaries_table.php
│ │ │ ├── 2026_05_25_000001_add_location_fields_to_uploaded_photos_table.php
│ │ │ ├── 2026_05_25_000001_add_pdf_paths_to_claim_submit_revert_logs_table.php
│ │ │ ├── 2026_05_25_000002_add_place_name_to_uploaded_photos_table.php
│ │ │ ├── 2026_05_25_065048_add_tp_vehicle_particular_id_to_deputation_quotation_entries.php
│ │ │ ├── 2026_05_25_101500_add_claim_id_to_policy_details_table.php
│ │ │ ├── 2026_05_25_101501_add_claim_id_to_police_reports_table.php
│ │ │ ├── 2026_05_25_101502_add_claim_id_to_enclosures_table.php
│ │ │ ├── 2026_05_25_101503_add_claim_id_to_driver_licenses_table.php
│ │ │ ├── 2026_05_25_101504_add_claim_id_to_deputation_quotations_table.php
│ │ │ ├── 2026_05_26_075120_remove_client_id_from_driver_licenses_table.php
│ │ │ ├── 2026_05_26_103434_create_districts_table.php
│ │ │ ├── 2026_05_26_103441_create_municipalities_table.php
│ │ │ ├── 2026_05_26_104916_add_address_fields_to_users_table.php
│ │ │ ├── 2026_05_26_120000_add_claim_id_to_no_claims_table.php
│ │ │ ├── 2026_05_27_054523_add_fulltext_to_name_column_to_items_table.php
│ │ │ ├── 2026_05_27_090000_add_claim_id_to_loss_assessment_items_table.php
│ │ │ ├── 2026_05_28_170000_create_claim_sub_types_table.php
│ │ │ ├── 2026_05_29_000000_add_contact_person_to_users_table.php
│ │ │ ├── 2026_05_29_061651_create_site_settings_table.php
│ │ │ ├── 2026_05_29_093925_add_signature_fields_to_users_table.php
│ │ │ ├── 2026_05_29_104013_add_by_colums_to_claim_statuses_table.php
│ │ │ ├── 2026_05_29_110922_fix_reorder_by_columns_in_claim_statuses_table.php
│ │ │ ├── 2026_06_01_000000_add_deputation_fields_to_claim_surveyors_table.php
│ │ │ ├── 2026_06_01_120000_create_medical_sub_loss_types_table.php
│ │ │ ├── 2026_06_01_120001_create_medical_main_losses_table.php
│ │ │ ├── 2026_06_01_120002_create_medical_data_table.php
│ │ │ ├── 2026_06_01_120003_add_amount_to_medical_data_table.php
│ │ │ ├── 2026_06_02_000001_add_bill_no_to_uploaded_photos_table.php
│ │ │ ├── 2026_06_02_000002_add_claim_id_to_uploaded_photos_table.php
│ │ │ ├── 2026_06_02_000003_add_claim_id_to_uploaded_documents_table.php
│ │ │ ├── 2026_06_02_000004_add_claim_id_to_status_reports_table.php
│ │ │ ├── 2026_06_02_110035_create_document_categories_table.php
│ │ │ ├── 2026_06_02_114424_add_approval_limit_to_users_table.php
│ │ │ ├── 2026_06_02_120100_create_documents_table.php
│ │ │ ├── 2026_06_02_123000_drop_assigned_surveyor_id_from_claims_table.php
│ │ │ ├── 2026_06_03_000000_add_registration_onboarding_fields_to_users_table.php
│ │ │ ├── 2026_06_03_000000_add_workflow_to_documents_table.php
│ │ │ ├── 2026_06_03_000000_create_surveyor_limits_table.php
│ │ │ ├── 2026_06_03_001000_add_unique_user_claimtype_to_surveyor_limits.php
│ │ │ ├── 2026_06_05_000000_create_photo_metadata_table.php
│ │ │ ├── 2026_06_05_072913_create_document_workflows_table.php
│ │ │ ├── 2026_06_05_073332_create_document_workflow_steps_table.php
│ │ │ ├── 2026_06_05_074609_create_document_workflow_transitions_table.php
│ │ │ ├── 2026_06_05_074714_create_document_workflow_transition_roles_table.php
│ │ │ ├── 2026_06_05_074840_add_workflow_columns_to_documents_table.php
│ │ │ ├── 2026_06_05_075024_add_transition_columns_to_document_workflow_actions_table.php
│ │ │ ├── 2026_06_05_075526_create_document_workflow_assignments_table.php
│ │ │ ├── 2026_06_07_063442_add_is_draft_column_to_document_workflows_table.php
│ │ │ ├── 2026_06_07_100329_move_photo_fields_to_photo_metadata.php
│ │ │ ├── 2026_06_07_103428_add_signature_fields_to_documents_table.php
│ │ │ ├── 2026_06_07_104544_remove_gps_columns_from_photo_metadata.php
│ │ │ ├── 2026_06_07_121209_add_modified_at_to_photo_metadata_table.php
│ │ │ ├── 2026_06_08_000000_add_sub_loss_type_id_to_medical_main_losses_table.php
│ │ │ ├── 2026_06_08_000001_add_fields_to_medical_data_table.php
│ │ │ ├── 2026_06_08_000002_seed_medical_breakdown_entries.php
│ │ │ ├── 2026_06_08_053809_add_expiry_fields_to_documents_table.php
│ │ │ ├── 2026_06_08_082340_create_document_comments_table.php
│ │ │ ├── 2026_06_08_105308_create_document_share_links_table.php
│ │ │ ├── 2026_06_09_054239_create_document_versions_table.php
│ │ │ ├── 2026_06_09_061233_add_current_version_id_to_documents_table.php
│ │ │ ├── 2026_06_09_091055_create_file_requests_table.php
│ │ │ ├── 2026_06_09_091108_create_file_request_submissions_table.php
│ │ │ ├── 2026_06_10_054246_add_password_columns_to_file_requests_table.php
│ │ │ ├── 2026_06_10_105124_add_fiscal_year_support_to_site_settings_table.php
│ │ │ ├── 2026_06_10_113924_add_claim_type_code_department_class_code_to_claims_table.php
│ │ │ ├── 2026_06_11_101528_add_tamper_analysis_to_uploaded_documents_table.php
│ │ │ ├── 2026_06_12_000001_add_place_of_incident_to_incident_details_table.php
│ │ │ ├── 2026_06_12_000002_create_blacklisted_vehicles_table.php
│ │ │ ├── 2026_06_12_065334_add_vat_pan_to_workshops_table.php
│ │ │ ├── 2026_06_18_112651_create_workshop_details_table.php
│ │ │ ├── 2026_06_19_000001_add_client_rating_to_surveyor_workshop_rates_table.php
│ │ │ ├── 2026_06_21_000001_add_district_id_to_policy_details_table.php
│ │ │ ├── 2026_06_25_065656_add_education_degree_and_expertise_to_users_table.php
│ │ │ ├── 2026_06_25_094139_add_education_degree_to_users_table_if_not_exists.php
│ │ │ ├── 2026_07_03_110512_add_indexes_to_claims_and_policy_details_tables.php
│ │ │ ├── 2026_07_13_101619_create_client_follow_ups_table.php
│ │ │ ├── 2026_07_26_143323_create_photo_predictions_table.php
│ │ │ ├── 2026_07_26_205455_add_processed_image_path_to_photo_predictions_table.php
│ │ │ ├── 2026_08_04_064910_create_lookup_types_table.php
│ │ │ ├── 2026_08_04_064910_create_lookup_values_table.php
│ │ │ ├── 2026_08_04_064911_create_client_addresses_table.php
│ │ │ ├── 2026_08_04_064911_create_client_kyc_details_table.php
│ │ │ ├── 2026_08_04_064912_create_client_family_details_table.php
│ │ │ ├── 2026_08_04_064913_create_client_branches_table.php
│ │ │ ├── 2026_08_04_064913_create_client_company_details_table.php
│ │ │ ├── 2026_08_04_064914_create_client_directors_table.php
│ │ │ ├── 2026_08_04_064914_create_client_signatories_table.php
│ │ │ ├── 2026_08_04_064915_create_client_risk_factor_table.php
│ │ │ ├── 2026_08_04_070816_fix_client_kyc_details_district_refs.php
│ │ │ ├── 2026_08_04_070817_fix_client_addresses_district_refs.php
│ │ │ ├── 2026_08_04_070817_fix_client_family_details_district_refs.php
│ │ │ ├── 2026_08_04_070818_fix_client_addresses_fk.php
│ │ │ ├── 2026_08_04_070818_fix_client_directors_district_refs.php
│ │ │ ├── 2026_08_04_070818_fix_client_signatories_district_refs.php
│ │ │ ├── 2026_08_04_102708_add_mother_fields_to_client_family_details_table.php
│ │ │ ├── 2026_08_05_062217_create_client_kyc_documents_table.php
│ │ │ ├── 2026_08_05_120000_create_agents_table.php
│ │ │ ├── 2026_08_05_120001_add_agent_id_to_clients_table.php
│ │ │ ├── 2026_08_05_130000_create_products_table.php
│ │ │ ├── 2026_08_05_130001_add_reference_codes_to_products_table.php
│ │ │ ├── 2026_08_05_130002_dedupe_products_and_enforce_product_code_unique.php
│ │ │ ├── 2026_08_05_130003_rename_product_name_to_class_name.php
│ │ │ ├── 2026_08_05_140000_create_policy_mcy_options_table.php
│ │ │ ├── 2026_08_05_140001_create_policies_table.php
│ │ │ ├── 2026_08_05_140002_add_meta_to_policy_mcy_options_table.php
│ │ │ ├── 2026_08_05_140003_add_client_id_to_policies_table.php
│ │ │ ├── 2026_08_06_000001_create_departments_and_policy_rate_rules.php
│ │ │ ├── 2026_08_06_000002_drop_class_id_from_products.php
│ │ │ ├── 2026_08_06_000003_create_policy_warranty_templates_and_drop_options.php
│ │ │ ├── 2026_08_07_000001_create_support_tickets_table.php
│ │ │ ├── 2026_08_07_000002_add_support_ticket_meta_columns.php
│ │ │ ├── 2026_08_07_000003_add_screenshot_path_to_support_tickets.php
│ │ │ ├── 2026_08_07_000004_create_policy_formula_rules_table.php
│ │ │ ├── 2026_08_07_000005_ensure_policy_rate_rule_columns.php
│ │ │ ├── 2026_08_10_000001_add_kyc_status_to_clients_table.php
│ │ │ ├── 2026_08_11_000006_add_linked_field_to_policy_rate_rules.php
│ │ │ ├── 2026_08_12_000001_add_grouping_to_policy_rate_rules.php
│ │ │ ├── 2026_08_12_000002_add_group_label_to_policy_rate_rules.php
│ │ │ ├── 2026_08_12_000003_add_linked_sort_order_to_policy_rate_rules.php
│ │ │ ├── 2026_08_12_000004_create_policy_product_formula_settings_table.php
│ │ │ ├── 2026_08_12_000005_add_calculation_snapshot_to_policies.php
│ │ │ ├── 2026_08_12_000006_add_field_id_to_policy_rate_rules.php
│ │ │ ├── 2026_08_12_000007_add_formula_rate_fields_to_policy_rate_rules.php
│ │ │ ├── 2026_08_13_000001_add_suffix_to_policy_rate_rules.php
│ │ │ ├── 2026_08_13_000001_create_reinsurance_companies_table.php
│ │ │ ├── 2026_08_13_000002_create_countries_table.php
│ │ │ ├── 2026_08_13_000002_expand_policy_rate_rule_suffix.php
│ │ │ ├── 2026_08_13_000003_add_default_value_to_policy_rate_rules.php
│ │ │ ├── 2026_08_13_000003_create_reinsurance_settings_table.php
│ │ │ ├── 2026_08_14_000001_normalize_policy_mcy_sort_orders.php
│ │ │ ├── 2026_08_14_000002_change_policy_rate_rule_default_value_to_string.php
│ │ │ ├── 2026_08_16_000001_add_policy_form_fields_to_products.php
│ │ │ ├── 2026_08_16_000002_add_schedule_settings_to_products.php
│ │ │ ├── 2026_08_17_114117_create_underwriting_settings_table.php
│ │ │ ├── 2026_08_18_000001_create_reinsurance_calculations_table.php
│ │ │ ├── 2026_08_18_103956_create_account_types_table.php
│ │ │ ├── 2026_08_18_105137_create_account_sub_types_table.php
│ │ │ ├── 2026_08_18_114406_create_chart_of_accounts_table.php
│ │ │ ├── 2026_08_19_000001_add_retention_and_risk_type_to_reinsurance_settings_table.php
│ │ │ ├── 2026_08_19_062647_create_transaction_types_table.php
│ │ │ ├── 2026_08_19_063852_create_vendors_table.php
│ │ │ ├── 2026_08_19_064340_create_transaction_entries_table.php
│ │ │ ├── 2026_08_19_065627_create_transactions_table.php
│ │ │ ├── 2026_08_23_000001_add_default_policy_form_fields_to_departments.php
│ │ │ ├── 2026_08_23_000001_add_verified_at_and_status_to_policies_table.php
│ │ │ ├── 2026_08_23_065815_add_nepali_name_and_province_id_to_districts_table.php
│ │ │ ├── 2026_08_23_072321_add_nepali_name_to_municipalities_table.php
│ │ │ ├── 2026_08_25_000001_add_house_no_to_client_kyc_details_table.php
│ │ │ ├── 2026_08_25_000001_change_reinsurance_settings_precision.php
│ │ │ ├── 2026_08_25_062815_add_nepali_fields_to_users_table.php
│ │ │ ├── 2026_08_25_122647_create_risk_natures_table.php
│ │ │ ├── 2026_08_25_122648_create_property_rates_table.php
│ │ │ ├── 2026_08_26_071035_drop_role_column_from_users_table.php
│ │ │ ├── 2026_08_30_060923_create_marine_rates_table.php
│ │ │ └── 2026_08_31_075347_add_department_product_to_policy_warranty_templates.php
│ │ ├── seeders
│ │ │ ├── AccountTypeSeeder.php
│ │ │ ├── AddMissingPermissionsSeeder.php
│ │ │ ├── ApprovalLimitSeeder.php
│ │ │ ├── BranchOfficeClaimAssignmentSeeder.php
│ │ │ ├── ChartOfAccountsSeeder.php
│ │ │ ├── ClaimSubTypeSeeder.php
│ │ │ ├── ClaimTypeSeeder.php
│ │ │ ├── ClientClaimSeeder.php
│ │ │ ├── ClientSeeder.php
│ │ │ ├── CountrySeeder.php
│ │ │ ├── CreateSuperAdminSeeder.php
│ │ │ ├── DatabaseSeeder.php
│ │ │ ├── DeputationQuotationEntrySeeder.php
│ │ │ ├── DeputationQuotationSeeder.php
│ │ │ ├── DevOfficerAgentBranchSeeder.php
│ │ │ ├── DistrictMunicipalitySeeder.php
│ │ │ ├── DmsPermissionSeeder.php
│ │ │ ├── DriverLicenseSeeder.php
│ │ │ ├── EnclosureSeeder.php
│ │ │ ├── ExecutiveSummarySeeder.php
│ │ │ ├── GeneralClaimsTabSeeder.php
│ │ │ ├── IncidentDetailSeeder.php
│ │ │ ├── KnockForKnockSeeder.php
│ │ │ ├── LookupSeeder.php
│ │ │ ├── LossAssessmentItemSeeder.php
│ │ │ ├── MarineRateSeeder.php
│ │ │ ├── MotorInsuranceApiSeeder.php
│ │ │ ├── MotorRatesSeeder.php
│ │ │ ├── MultipleClaimSeeder.php
│ │ │ ├── NewUserSeeder.php
│ │ │ ├── PerformaInvoiceSeeder.php
│ │ │ ├── PermissionMigrationSeeder.php
│ │ │ ├── PermissionSeeder.php
│ │ │ ├── PolicyDetailSeeder.php
│ │ │ ├── PolicySeeder.php
│ │ │ ├── PolicyWarrantyTemplateSeeder.php
│ │ │ ├── ProductSeeder.php
│ │ │ ├── RoleHasPermissionsSeeder.php
│ │ │ ├── RolePermissionSeeder.php
│ │ │ ├── SiteSettingsSeeder.php
│ │ │ ├── StatusReportSeeder.php
│ │ │ ├── SuperAdminSeeder.php
│ │ │ ├── SurveyVisitSeeder.php
│ │ │ ├── SyncUserRolesSeeder.php
│ │ │ ├── UnderwritingSettingSeeder.php
│ │ │ ├── UploadedDocumentSeeder.php
│ │ │ ├── UploadedPhotoSeeder.php
│ │ │ ├── UserSeeder.php
│ │ │ ├── VehicleParticularSeeder.php
│ │ │ ├── WorkshopLocationSeeder.php
│ │ │ └── WorkshopSeeder.php
│ │ └── database.sqlite
│ ├── public
│ │ ├── build
│ │ │ ├── assets
│ │ │ │ ├── app-34mOoJaZ.js
│ │ │ │ └── app-BwUZoGmj.css
│ │ │ └── manifest.json
│ │ ├── storage
│ │ │ ├── agents
│ │ │ │ ├── 76TNCYDjFLGFSYLquTcoA9IxnZNksnfGxUrvyR7v.jpg
│ │ │ │ ├── Eye35Y0DEzTsIXi5DKDRLsbNcWJgxbA3DSEImTFN.jpg
│ │ │ │ ├── GjHMocUaQHYWT0MIV7iLV7isV97StTtKaojZZkfR.jpg
│ │ │ │ ├── ohnguVHwqNaX5f9eP5N2sw3bAJYOkiizTjj77L4J.jpg
│ │ │ │ └── smG6JXMkTfhp7krmJGK7SZDZawct2sWc8xnIS8Ir.jpg
│ │ │ ├── claims
│ │ │ │ ├── 104
│ │ │ │ │ └── documents
│ │ │ │ ├── 108
│ │ │ │ │ └── documents
│ │ │ │ ├── 11
│ │ │ │ │ └── documents
│ │ │ │ ├── 31
│ │ │ │ │ └── documents
│ │ │ │ ├── 32
│ │ │ │ │ └── documents
│ │ │ │ ├── 33
│ │ │ │ │ └── documents
│ │ │ │ ├── 34
│ │ │ │ │ └── documents
│ │ │ │ ├── 35
│ │ │ │ │ └── documents
│ │ │ │ ├── 36
│ │ │ │ │ └── documents
│ │ │ │ ├── 37
│ │ │ │ │ └── documents
│ │ │ │ ├── 38
│ │ │ │ │ └── documents
│ │ │ │ ├── 39
│ │ │ │ │ └── documents
│ │ │ │ ├── 40
│ │ │ │ │ └── documents
│ │ │ │ ├── 41
│ │ │ │ │ └── documents
│ │ │ │ ├── 42
│ │ │ │ │ └── documents
│ │ │ │ ├── 43
│ │ │ │ │ └── documents
│ │ │ │ ├── 44
│ │ │ │ │ └── documents
│ │ │ │ ├── 45
│ │ │ │ │ └── documents
│ │ │ │ └── 46
│ │ │ │ └── documents
│ │ │ ├── client_kyc_documents
│ │ │ │ ├── jL4IWBJjwCZkzg4sF04ERPVXpsmAwGkRBhG8Jmia.png
│ │ │ │ ├── OlsZctkZO96wws551Jif0OFgGF19upsyAvAl5tYt.jpg
│ │ │ │ ├── t1iLEEzCxp1aT1zo5SJCxSdjNEYbW0D41LQSzPXu.png
│ │ │ │ └── ZLRZroBe6icxdXtneMiXzzN4etTY07SvglYEJNOt.jpg
│ │ │ ├── clientdocuments
│ │ │ │ ├── 1
│ │ │ │ │ ├── 526063053-24294692896853564-3359542099076634237-n_20260607_121513.jpg
│ │ │ │ │ ├── 68b3845c-dd0f-45ce-bc15-fda99fad4a1e_20260512_095639.jpeg
│ │ │ │ │ ├── 8668-volcussoft-logo_20260526_064600.jpeg
│ │ │ │ │ ├── accident1_seed_client_1.jpeg
│ │ │ │ │ ├── accident2_seed_client_1.jpeg
│ │ │ │ │ ├── accident3_20260625_121320.jpg
│ │ │ │ │ ├── accident3_seed_client_1.jpg
│ │ │ │ │ ├── anjali-kc-survey-report-2026-05-11_20260511_122737.pdf
│ │ │ │ │ ├── bluebook_seed_client_1.jpeg
│ │ │ │ │ ├── camera-1780816825173_20260607_072027.jpg
│ │ │ │ │ ├── camera-1780828276763_20260607_103128.jpg
│ │ │ │ │ ├── claim-form_seed_client_1.jpg
│ │ │ │ │ ├── driver-license_seed_client_1.jpg
│ │ │ │ │ ├── img1_seed_client_1.jpg
│ │ │ │ │ ├── img2_seed_client_1.jpg
│ │ │ │ │ ├── img3_seed_client_1.jpg
│ │ │ │ │ ├── img4_seed_client_1.jpg
│ │ │ │ │ ├── muchulka_seed_client_1.jpg
│ │ │ │ │ ├── picsart-10-01-092012_20260511_061650.jpg
│ │ │ │ │ ├── pokhara-food-industries-annex-v1_20260528_112652.pdf
│ │ │ │ │ ├── pokhara-food-industries-photos-v1_20260528_112652.pdf
│ │ │ │ │ ├── pokhara-food-industries-survey-report-v1_20260528_112652.pdf
│ │ │ │ │ ├── police-report_seed_client_1.jpg
│ │ │ │ │ ├── rastriya-banijya-bank-annex-v1_20260529_123329.pdf
│ │ │ │ │ ├── rastriya-banijya-bank-survey-report-v1_20260529_123329.pdf
│ │ │ │ │ └── whatsapp-image-2026-06-05-at-45230-pm_20260607_120459.jpeg
│ │ │ │ ├── 10
│ │ │ │ │ ├── accident1_seed_client_10.jpeg
│ │ │ │ │ ├── accident2_seed_client_10.jpeg
│ │ │ │ │ ├── accident3_seed_client_10.jpg
│ │ │ │ │ ├── bluebook_seed_client_10.jpeg
│ │ │ │ │ ├── claim-form_seed_client_10.jpg
│ │ │ │ │ ├── driver-license_seed_client_10.jpg
│ │ │ │ │ ├── img1_seed_client_10.jpg
│ │ │ │ │ ├── img2_seed_client_10.jpg
│ │ │ │ │ ├── img3_seed_client_10.jpg
│ │ │ │ │ ├── img4_seed_client_10.jpg
│ │ │ │ │ ├── muchulka_seed_client_10.jpg
│ │ │ │ │ └── police-report_seed_client_10.jpg
│ │ │ │ ├── 100
│ │ │ │ │ ├── accident1_seed_client_100.jpeg
│ │ │ │ │ ├── accident2_seed_client_100.jpeg
│ │ │ │ │ ├── accident3_seed_client_100.jpg
│ │ │ │ │ ├── bluebook_seed_client_100.jpeg
│ │ │ │ │ ├── claim-form_seed_client_100.jpg
│ │ │ │ │ ├── driver-license_seed_client_100.jpg
│ │ │ │ │ ├── muchulka_seed_client_100.jpg
│ │ │ │ │ └── police-report_seed_client_100.jpg
│ │ │ │ ├── 107
│ │ │ │ │ ├── digitam-stamp_20260529_113501.jpg
│ │ │ │ │ ├── generai-survey-report_20260529_113419.pdf
│ │ │ │ │ └── sdfafdsaf-survey-report-v1_20260529_111550.pdf
│ │ │ │ ├── 108
│ │ │ │ │ └── test-survey-report-v1_20260529_111052.pdf
│ │ │ │ ├── 11
│ │ │ │ │ ├── accident1_seed_client_11.jpeg
│ │ │ │ │ ├── accident2_seed_client_11.jpeg
│ │ │ │ │ ├── accident3_seed_client_11.jpg
│ │ │ │ │ ├── bluebook_seed_client_11.jpeg
│ │ │ │ │ ├── claim-form_seed_client_11.jpg
│ │ │ │ │ ├── driver-license_seed_client_11.jpg
│ │ │ │ │ ├── img1_seed_client_11.jpg
│ │ │ │ │ ├── img2_seed_client_11.jpg
│ │ │ │ │ ├── img3_seed_client_11.jpg
│ │ │ │ │ ├── img4_seed_client_11.jpg
│ │ │ │ │ ├── muchulka_seed_client_11.jpg
│ │ │ │ │ └── police-report_seed_client_11.jpg
│ │ │ │ ├── 12
│ │ │ │ │ ├── accident1_seed_client_12.jpeg
│ │ │ │ │ ├── accident2_seed_client_12.jpeg
│ │ │ │ │ ├── accident3_seed_client_12.jpg
│ │ │ │ │ ├── bluebook_seed_client_12.jpeg
│ │ │ │ │ ├── claim-form_seed_client_12.jpg
│ │ │ │ │ ├── deepak-rai-survey-report-2026-05-11_20260517_104735.pdf
│ │ │ │ │ ├── driver-license_seed_client_12.jpg
│ │ │ │ │ ├── img1_seed_client_12.jpg
│ │ │ │ │ ├── img2_seed_client_12.jpg
│ │ │ │ │ ├── img3_seed_client_12.jpg
│ │ │ │ │ ├── img4_seed_client_12.jpg
│ │ │ │ │ ├── muchulka_seed_client_12.jpg
│ │ │ │ │ ├── police-report_seed_client_12.jpg
│ │ │ │ │ ├── suman-salary-tax-clearance-2080-2081_20260517_100536.pdf
│ │ │ │ │ └── suman-salary-tax-clearance-2080-2081_20260517_100547.pdf
│ │ │ │ ├── 13
│ │ │ │ │ ├── accident1_seed_client_13.jpeg
│ │ │ │ │ ├── accident2_seed_client_13.jpeg
│ │ │ │ │ ├── accident3_seed_client_13.jpg
│ │ │ │ │ ├── bluebook_seed_client_13.jpeg
│ │ │ │ │ ├── claim-form_seed_client_13.jpg
│ │ │ │ │ ├── driver-license_seed_client_13.jpg
│ │ │ │ │ ├── img1_seed_client_13.jpg
│ │ │ │ │ ├── img2_seed_client_13.jpg
│ │ │ │ │ ├── img3_seed_client_13.jpg
│ │ │ │ │ ├── img4_seed_client_13.jpg
│ │ │ │ │ ├── muchulka_seed_client_13.jpg
│ │ │ │ │ └── police-report_seed_client_13.jpg
│ │ │ │ ├── 14
│ │ │ │ │ ├── accident1_seed_client_14.jpeg
│ │ │ │ │ ├── accident2_seed_client_14.jpeg
│ │ │ │ │ ├── accident3_seed_client_14.jpg
│ │ │ │ │ ├── bluebook_seed_client_14.jpeg
│ │ │ │ │ ├── claim-form_seed_client_14.jpg
│ │ │ │ │ ├── driver-license_seed_client_14.jpg
│ │ │ │ │ ├── img1_seed_client_14.jpg
│ │ │ │ │ ├── img2_seed_client_14.jpg
│ │ │ │ │ ├── img3_seed_client_14.jpg
│ │ │ │ │ ├── img4_seed_client_14.jpg
│ │ │ │ │ ├── muchulka_seed_client_14.jpg
│ │ │ │ │ └── police-report_seed_client_14.jpg
│ │ │ │ ├── 15
│ │ │ │ │ ├── accident1_seed_client_15.jpeg
│ │ │ │ │ ├── accident2_seed_client_15.jpeg
│ │ │ │ │ ├── accident3_seed_client_15.jpg
│ │ │ │ │ ├── bluebook_seed_client_15.jpeg
│ │ │ │ │ ├── claim-form_seed_client_15.jpg
│ │ │ │ │ ├── driver-license_seed_client_15.jpg
│ │ │ │ │ ├── img1_seed_client_15.jpg
│ │ │ │ │ ├── img2_seed_client_15.jpg
│ │ │ │ │ ├── img3_seed_client_15.jpg
│ │ │ │ │ ├── img4_seed_client_15.jpg
│ │ │ │ │ ├── muchulka_seed_client_15.jpg
│ │ │ │ │ └── police-report_seed_client_15.jpg
│ │ │ │ ├── 16
│ │ │ │ │ ├── accident1_seed_client_16.jpeg
│ │ │ │ │ ├── accident2_seed_client_16.jpeg
│ │ │ │ │ ├── accident3_seed_client_16.jpg
│ │ │ │ │ ├── bluebook_seed_client_16.jpeg
│ │ │ │ │ ├── claim-form_seed_client_16.jpg
│ │ │ │ │ ├── driver-license_seed_client_16.jpg
│ │ │ │ │ ├── img1_seed_client_16.jpg
│ │ │ │ │ ├── img2_seed_client_16.jpg
│ │ │ │ │ ├── img3_seed_client_16.jpg
│ │ │ │ │ ├── img4_seed_client_16.jpg
│ │ │ │ │ ├── muchulka_seed_client_16.jpg
│ │ │ │ │ └── police-report_seed_client_16.jpg
│ │ │ │ ├── 17
│ │ │ │ │ ├── accident1_seed_client_17.jpeg
│ │ │ │ │ ├── accident2_seed_client_17.jpeg
│ │ │ │ │ ├── accident3_seed_client_17.jpg
│ │ │ │ │ ├── bluebook_seed_client_17.jpeg
│ │ │ │ │ ├── claim-form_seed_client_17.jpg
│ │ │ │ │ ├── driver-license_seed_client_17.jpg
│ │ │ │ │ ├── img1_seed_client_17.jpg
│ │ │ │ │ ├── img2_seed_client_17.jpg
│ │ │ │ │ ├── img3_seed_client_17.jpg
│ │ │ │ │ ├── img4_seed_client_17.jpg
│ │ │ │ │ ├── muchulka_seed_client_17.jpg
│ │ │ │ │ └── police-report_seed_client_17.jpg
│ │ │ │ ├── 18
│ │ │ │ │ ├── accident1_seed_client_18.jpeg
│ │ │ │ │ ├── accident2_seed_client_18.jpeg
│ │ │ │ │ ├── accident3_seed_client_18.jpg
│ │ │ │ │ ├── bluebook_seed_client_18.jpeg
│ │ │ │ │ ├── claim-form_seed_client_18.jpg
│ │ │ │ │ ├── discharge-kmt-04306-pc-71-22-23_20260517_095900.pdf
│ │ │ │ │ ├── discharge-kmt-04306-pc-71-22-23-2_20260517_095832.pdf
│ │ │ │ │ ├── driver-license_seed_client_18.jpg
│ │ │ │ │ ├── img1_seed_client_18.jpg
│ │ │ │ │ ├── img2_seed_client_18.jpg
│ │ │ │ │ ├── img3_seed_client_18.jpg
│ │ │ │ │ ├── img4_seed_client_18.jpg
│ │ │ │ │ ├── muchulka_seed_client_18.jpg
│ │ │ │ │ └── police-report_seed_client_18.jpg
│ │ │ │ ├── 19
│ │ │ │ │ ├── accident1_seed_client_19.jpeg
│ │ │ │ │ ├── accident2_seed_client_19.jpeg
│ │ │ │ │ ├── accident3_seed_client_19.jpg
│ │ │ │ │ ├── bluebook_seed_client_19.jpeg
│ │ │ │ │ ├── claim-form_seed_client_19.jpg
│ │ │ │ │ ├── driver-license_seed_client_19.jpg
│ │ │ │ │ ├── img1_seed_client_19.jpg
│ │ │ │ │ ├── img2_seed_client_19.jpg
│ │ │ │ │ ├── img3_seed_client_19.jpg
│ │ │ │ │ ├── img4_seed_client_19.jpg
│ │ │ │ │ ├── muchulka_seed_client_19.jpg
│ │ │ │ │ └── police-report_seed_client_19.jpg
│ │ │ │ ├── 2
│ │ │ │ │ ├── accident1_seed_client_2.jpeg
│ │ │ │ │ ├── accident2_seed_client_2.jpeg
│ │ │ │ │ ├── accident3_seed_client_2.jpg
│ │ │ │ │ ├── bluebook_seed_client_2.jpeg
│ │ │ │ │ ├── claim-form_seed_client_2.jpg
│ │ │ │ │ ├── driver-license_seed_client_2.jpg
│ │ │ │ │ ├── img1_seed_client_2.jpg
│ │ │ │ │ ├── img2_seed_client_2.jpg
│ │ │ │ │ ├── img3_seed_client_2.jpg
│ │ │ │ │ ├── img4_seed_client_2.jpg
│ │ │ │ │ ├── janata-multipurpose-cooperative-annex-v1_20260526_115729.pdf
│ │ │ │ │ ├── janata-multipurpose-cooperative-photos-v1_20260526_115729.pdf
│ │ │ │ │ ├── janata-multipurpose-cooperative-survey-report-v1_20260526_115729.pdf
│ │ │ │ │ ├── logo_20260601_063153.png
│ │ │ │ │ ├── muchulka_seed_client_2.jpg
│ │ │ │ │ ├── police-report_seed_client_2.jpg
│ │ │ │ │ └── splash_20260601_063250.png
│ │ │ │ ├── 20
│ │ │ │ │ ├── accident1_seed_client_20.jpeg
│ │ │ │ │ ├── accident2_seed_client_20.jpeg
│ │ │ │ │ ├── accident3_seed_client_20.jpg
│ │ │ │ │ ├── bluebook_seed_client_20.jpeg
│ │ │ │ │ ├── claim-form_seed_client_20.jpg
│ │ │ │ │ ├── driver-license_seed_client_20.jpg
│ │ │ │ │ ├── img1_seed_client_20.jpg
│ │ │ │ │ ├── img2_seed_client_20.jpg
│ │ │ │ │ ├── img3_seed_client_20.jpg
│ │ │ │ │ ├── img4_seed_client_20.jpg
│ │ │ │ │ ├── muchulka_seed_client_20.jpg
│ │ │ │ │ └── police-report_seed_client_20.jpg
│ │ │ │ ├── 21
│ │ │ │ │ ├── accident1_seed_client_21.jpeg
│ │ │ │ │ ├── accident2_seed_client_21.jpeg
│ │ │ │ │ ├── accident3_seed_client_21.jpg
│ │ │ │ │ ├── bluebook_seed_client_21.jpeg
│ │ │ │ │ ├── claim-form_seed_client_21.jpg
│ │ │ │ │ ├── driver-license_seed_client_21.jpg
│ │ │ │ │ ├── img1_seed_client_21.jpg
│ │ │ │ │ ├── img2_seed_client_21.jpg
│ │ │ │ │ ├── img3_seed_client_21.jpg
│ │ │ │ │ ├── img4_seed_client_21.jpg
│ │ │ │ │ ├── muchulka_seed_client_21.jpg
│ │ │ │ │ └── police-report_seed_client_21.jpg
│ │ │ │ ├── 22
│ │ │ │ │ ├── accident1_seed_client_22.jpeg
│ │ │ │ │ ├── accident2_seed_client_22.jpeg
│ │ │ │ │ ├── accident3_seed_client_22.jpg
│ │ │ │ │ ├── bluebook_seed_client_22.jpeg
│ │ │ │ │ ├── claim-form_seed_client_22.jpg
│ │ │ │ │ ├── driver-license_seed_client_22.jpg
│ │ │ │ │ ├── img1_seed_client_22.jpg
│ │ │ │ │ ├── img2_seed_client_22.jpg
│ │ │ │ │ ├── img3_seed_client_22.jpg
│ │ │ │ │ ├── img4_seed_client_22.jpg
│ │ │ │ │ ├── muchulka_seed_client_22.jpg
│ │ │ │ │ ├── nepal-waits_20260514_135307.png
│ │ │ │ │ ├── picsart-10-01-092012_20260512_103440.jpg
│ │ │ │ │ ├── police-report_seed_client_22.jpg
│ │ │ │ │ ├── sita-paudel-survey-report-2026-05-14_20260514_135208.pdf
│ │ │ │ │ └── sita-paudel-survey-report-2026-05-14_20260514_135254.pdf
│ │ │ │ ├── 23
│ │ │ │ │ ├── accident1_seed_client_23.jpeg
│ │ │ │ │ ├── accident2_seed_client_23.jpeg
│ │ │ │ │ ├── accident3_seed_client_23.jpg
│ │ │ │ │ ├── bluebook_seed_client_23.jpeg
│ │ │ │ │ ├── capi_20260513_075925.webp
│ │ │ │ │ ├── claim-form_seed_client_23.jpg
│ │ │ │ │ ├── driver-license_seed_client_23.jpg
│ │ │ │ │ ├── img1_seed_client_23.jpg
│ │ │ │ │ ├── img2_seed_client_23.jpg
│ │ │ │ │ ├── img3_seed_client_23.jpg
│ │ │ │ │ ├── img4_seed_client_23.jpg
│ │ │ │ │ ├── muchulka_seed_client_23.jpg
│ │ │ │ │ └── police-report_seed_client_23.jpg
│ │ │ │ ├── 24
│ │ │ │ │ ├── accident1_seed_client_24.jpeg
│ │ │ │ │ ├── accident2_seed_client_24.jpeg
│ │ │ │ │ ├── accident3_seed_client_24.jpg
│ │ │ │ │ ├── bluebook_seed_client_24.jpeg
│ │ │ │ │ ├── capi_20260510_070910.webp
│ │ │ │ │ ├── claim-form_seed_client_24.jpg
│ │ │ │ │ ├── driver-license_seed_client_24.jpg
│ │ │ │ │ ├── img1_seed_client_24.jpg
│ │ │ │ │ ├── img2_seed_client_24.jpg
│ │ │ │ │ ├── img3_seed_client_24.jpg
│ │ │ │ │ ├── img4_seed_client_24.jpg
│ │ │ │ │ ├── muchulka_seed_client_24.jpg
│ │ │ │ │ └── police-report_seed_client_24.jpg
│ │ │ │ ├── 25
│ │ │ │ │ ├── accident1_seed_client_25.jpeg
│ │ │ │ │ ├── accident2_seed_client_25.jpeg
│ │ │ │ │ ├── accident3_seed_client_25.jpg
│ │ │ │ │ ├── bluebook_seed_client_25.jpeg
│ │ │ │ │ ├── claim-form_seed_client_25.jpg
│ │ │ │ │ ├── deepak-rai-survey-report-2026-05-11_20260518_065522.pdf
│ │ │ │ │ ├── dr-brian-luettgen-survey-report-2026-05-10_20260518_065522.pdf
│ │ │ │ │ ├── driver-license_seed_client_25.jpg
│ │ │ │ │ ├── img1_seed_client_25.jpg
│ │ │ │ │ ├── img2_seed_client_25.jpg
│ │ │ │ │ ├── img3_seed_client_25.jpg
│ │ │ │ │ ├── img4_seed_client_25.jpg
│ │ │ │ │ ├── muchulka_seed_client_25.jpg
│ │ │ │ │ └── police-report_seed_client_25.jpg
│ │ │ │ ├── 26
│ │ │ │ │ ├── accident1_seed_client_26.jpeg
│ │ │ │ │ ├── accident2_seed_client_26.jpeg
│ │ │ │ │ ├── accident3_seed_client_26.jpg
│ │ │ │ │ ├── bluebook_seed_client_26.jpeg
│ │ │ │ │ ├── claim-form_seed_client_26.jpg
│ │ │ │ │ ├── driver-license_seed_client_26.jpg
│ │ │ │ │ ├── img1_seed_client_26.jpg
│ │ │ │ │ ├── img2_seed_client_26.jpg
│ │ │ │ │ ├── img3_seed_client_26.jpg
│ │ │ │ │ ├── img4_seed_client_26.jpg
│ │ │ │ │ ├── muchulka_seed_client_26.jpg
│ │ │ │ │ └── police-report_seed_client_26.jpg
│ │ │ │ ├── 27
│ │ │ │ │ ├── accident1_seed_client_27.jpeg
│ │ │ │ │ ├── accident2_seed_client_27.jpeg
│ │ │ │ │ ├── accident3_seed_client_27.jpg
│ │ │ │ │ ├── bluebook_seed_client_27.jpeg
│ │ │ │ │ ├── claim-form_seed_client_27.jpg
│ │ │ │ │ ├── driver-license_seed_client_27.jpg
│ │ │ │ │ ├── img1_seed_client_27.jpg
│ │ │ │ │ ├── img2_seed_client_27.jpg
│ │ │ │ │ ├── img3_seed_client_27.jpg
│ │ │ │ │ ├── img4_seed_client_27.jpg
│ │ │ │ │ ├── muchulka_seed_client_27.jpg
│ │ │ │ │ └── police-report_seed_client_27.jpg
│ │ │ │ ├── 28
│ │ │ │ │ ├── accident1_seed_client_28.jpeg
│ │ │ │ │ ├── accident2_seed_client_28.jpeg
│ │ │ │ │ ├── accident3_seed_client_28.jpg
│ │ │ │ │ ├── bluebook_seed_client_28.jpeg
│ │ │ │ │ ├── claim-form_seed_client_28.jpg
│ │ │ │ │ ├── driver-license_seed_client_28.jpg
│ │ │ │ │ ├── img1_seed_client_28.jpg
│ │ │ │ │ ├── img2_seed_client_28.jpg
│ │ │ │ │ ├── img3_seed_client_28.jpg
│ │ │ │ │ ├── img4_seed_client_28.jpg
│ │ │ │ │ ├── muchulka_seed_client_28.jpg
│ │ │ │ │ └── police-report_seed_client_28.jpg
│ │ │ │ ├── 29
│ │ │ │ │ ├── accident1_seed_client_29.jpeg
│ │ │ │ │ ├── accident2_seed_client_29.jpeg
│ │ │ │ │ ├── accident3_seed_client_29.jpg
│ │ │ │ │ ├── bluebook_seed_client_29.jpeg
│ │ │ │ │ ├── claim-form_seed_client_29.jpg
│ │ │ │ │ ├── driver-license_seed_client_29.jpg
│ │ │ │ │ ├── img1_seed_client_29.jpg
│ │ │ │ │ ├── img2_seed_client_29.jpg
│ │ │ │ │ ├── img3_seed_client_29.jpg
│ │ │ │ │ ├── img4_seed_client_29.jpg
│ │ │ │ │ ├── muchulka_seed_client_29.jpg
│ │ │ │ │ └── police-report_seed_client_29.jpg
│ │ │ │ ├── 3
│ │ │ │ │ ├── accident1_seed_client_3.jpeg
│ │ │ │ │ ├── accident2_seed_client_3.jpeg
│ │ │ │ │ ├── accident3_seed_client_3.jpg
│ │ │ │ │ ├── bluebook_seed_client_3.jpeg
│ │ │ │ │ ├── claim-form_seed_client_3.jpg
│ │ │ │ │ ├── driver-license_seed_client_3.jpg
│ │ │ │ │ ├── img1_seed_client_3.jpg
│ │ │ │ │ ├── img2_seed_client_3.jpg
│ │ │ │ │ ├── img3_seed_client_3.jpg
│ │ │ │ │ ├── img4_seed_client_3.jpg
│ │ │ │ │ ├── muchulka_seed_client_3.jpg
│ │ │ │ │ ├── police-report_seed_client_3.jpg
│ │ │ │ │ ├── roshan-thapa-annex-v1_20260528_114053.pdf
│ │ │ │ │ ├── roshan-thapa-photos-v1_20260528_114053.pdf
│ │ │ │ │ └── roshan-thapa-survey-report-v1_20260528_114053.pdf
│ │ │ │ ├── 30
│ │ │ │ │ ├── accident1_seed_client_30.jpeg
│ │ │ │ │ ├── accident2_seed_client_30.jpeg
│ │ │ │ │ ├── accident3_seed_client_30.jpg
│ │ │ │ │ ├── bluebook_seed_client_30.jpeg
│ │ │ │ │ ├── claim-form_seed_client_30.jpg
│ │ │ │ │ ├── driver-license_seed_client_30.jpg
│ │ │ │ │ ├── img1_seed_client_30.jpg
│ │ │ │ │ ├── img2_seed_client_30.jpg
│ │ │ │ │ ├── img3_seed_client_30.jpg
│ │ │ │ │ ├── img4_seed_client_30.jpg
│ │ │ │ │ ├── muchulka_seed_client_30.jpg
│ │ │ │ │ └── police-report_seed_client_30.jpg
│ │ │ │ ├── 31
│ │ │ │ │ ├── accident1_seed_client_31.jpeg
│ │ │ │ │ ├── accident2_seed_client_31.jpeg
│ │ │ │ │ ├── accident3_seed_client_31.jpg
│ │ │ │ │ ├── bikash-gurung-survey-report-2026-05-13_20260517_110703.pdf
│ │ │ │ │ ├── bluebook_seed_client_31.jpeg
│ │ │ │ │ ├── claim-form_seed_client_31.jpg
│ │ │ │ │ ├── driver-license_seed_client_31.jpg
│ │ │ │ │ ├── gita-thapa-survey-report-2026-05-13_20260517_110710.pdf
│ │ │ │ │ ├── muchulka_seed_client_31.jpg
│ │ │ │ │ └── police-report_seed_client_31.jpg
│ │ │ │ ├── 32
│ │ │ │ │ ├── accident1_seed_client_32.jpeg
│ │ │ │ │ ├── accident2_seed_client_32.jpeg
│ │ │ │ │ ├── accident3_seed_client_32.jpg
│ │ │ │ │ ├── bluebook_seed_client_32.jpeg
│ │ │ │ │ ├── claim-form_seed_client_32.jpg
│ │ │ │ │ ├── driver-license_seed_client_32.jpg
│ │ │ │ │ ├── muchulka_seed_client_32.jpg
│ │ │ │ │ └── police-report_seed_client_32.jpg
│ │ │ │ ├── 33
│ │ │ │ │ ├── accident1_seed_client_33.jpeg
│ │ │ │ │ ├── accident2_seed_client_33.jpeg
│ │ │ │ │ ├── accident3_seed_client_33.jpg
│ │ │ │ │ ├── bluebook_seed_client_33.jpeg
│ │ │ │ │ ├── claim-form_seed_client_33.jpg
│ │ │ │ │ ├── driver-license_seed_client_33.jpg
│ │ │ │ │ ├── muchulka_seed_client_33.jpg
│ │ │ │ │ ├── police-report_seed_client_33.jpg
│ │ │ │ │ └── policy.pdf
│ │ │ │ ├── 34
│ │ │ │ │ ├── accident1_seed_client_34.jpeg
│ │ │ │ │ ├── accident2_seed_client_34.jpeg
│ │ │ │ │ ├── accident3_seed_client_34.jpg
│ │ │ │ │ ├── bluebook_seed_client_34.jpeg
│ │ │ │ │ ├── claim-form_seed_client_34.jpg
│ │ │ │ │ ├── driver-license_seed_client_34.jpg
│ │ │ │ │ ├── muchulka_seed_client_34.jpg
│ │ │ │ │ ├── police-report_seed_client_34.jpg
│ │ │ │ │ └── policy.pdf
│ │ │ │ ├── 35
│ │ │ │ │ ├── accident1_seed_client_35.jpeg
│ │ │ │ │ ├── accident2_seed_client_35.jpeg
│ │ │ │ │ ├── accident3_seed_client_35.jpg
│ │ │ │ │ ├── bluebook_seed_client_35.jpeg
│ │ │ │ │ ├── claim-form_seed_client_35.jpg
│ │ │ │ │ ├── driver-license_seed_client_35.jpg
│ │ │ │ │ ├── muchulka_seed_client_35.jpg
│ │ │ │ │ └── police-report_seed_client_35.jpg
│ │ │ │ ├── 36
│ │ │ │ │ ├── accident1_seed_client_36.jpeg
│ │ │ │ │ ├── accident2_seed_client_36.jpeg
│ │ │ │ │ ├── accident3_seed_client_36.jpg
│ │ │ │ │ ├── bluebook_seed_client_36.jpeg
│ │ │ │ │ ├── claim-form_seed_client_36.jpg
│ │ │ │ │ ├── driver-license_seed_client_36.jpg
│ │ │ │ │ ├── muchulka_seed_client_36.jpg
│ │ │ │ │ └── police-report_seed_client_36.jpg
│ │ │ │ ├── 37
│ │ │ │ │ ├── accident1_seed_client_37.jpeg
│ │ │ │ │ ├── accident2_seed_client_37.jpeg
│ │ │ │ │ ├── accident3_seed_client_37.jpg
│ │ │ │ │ ├── bluebook_seed_client_37.jpeg
│ │ │ │ │ ├── claim-form_seed_client_37.jpg
│ │ │ │ │ ├── driver-license_seed_client_37.jpg
│ │ │ │ │ ├── muchulka_seed_client_37.jpg
│ │ │ │ │ └── police-report_seed_client_37.jpg
│ │ │ │ ├── 38
│ │ │ │ │ ├── accident1_seed_client_38.jpeg
│ │ │ │ │ ├── accident2_seed_client_38.jpeg
│ │ │ │ │ ├── accident3_seed_client_38.jpg
│ │ │ │ │ ├── bluebook_seed_client_38.jpeg
│ │ │ │ │ ├── claim-form_seed_client_38.jpg
│ │ │ │ │ ├── driver-license_seed_client_38.jpg
│ │ │ │ │ ├── muchulka_seed_client_38.jpg
│ │ │ │ │ └── police-report_seed_client_38.jpg
│ │ │ │ ├── 39
│ │ │ │ │ ├── accident1_seed_client_39.jpeg
│ │ │ │ │ ├── accident2_seed_client_39.jpeg
│ │ │ │ │ ├── accident3_seed_client_39.jpg
│ │ │ │ │ ├── bluebook_seed_client_39.jpeg
│ │ │ │ │ ├── claim-form_seed_client_39.jpg
│ │ │ │ │ ├── driver-license_seed_client_39.jpg
│ │ │ │ │ ├── muchulka_seed_client_39.jpg
│ │ │ │ │ └── police-report_seed_client_39.jpg
│ │ │ │ ├── 4
│ │ │ │ │ ├── accident1_seed_client_4.jpeg
│ │ │ │ │ ├── accident2_seed_client_4.jpeg
│ │ │ │ │ ├── accident3_seed_client_4.jpg
│ │ │ │ │ ├── bluebook_seed_client_4.jpeg
│ │ │ │ │ ├── claim-form_seed_client_4.jpg
│ │ │ │ │ ├── driver-license_seed_client_4.jpg
│ │ │ │ │ ├── heisenberg_20260807_104559.jpg
│ │ │ │ │ ├── img1_seed_client_4.jpg
│ │ │ │ │ ├── img2_seed_client_4.jpg
│ │ │ │ │ ├── img3_seed_client_4.jpg
│ │ │ │ │ ├── img4_seed_client_4.jpg
│ │ │ │ │ ├── muchulka_seed_client_4.jpg
│ │ │ │ │ └── police-report_seed_client_4.jpg
│ │ │ │ ├── 40
│ │ │ │ │ ├── accident1_seed_client_40.jpeg
│ │ │ │ │ ├── accident2_seed_client_40.jpeg
│ │ │ │ │ ├── accident3_seed_client_40.jpg
│ │ │ │ │ ├── bluebook_seed_client_40.jpeg
│ │ │ │ │ ├── claim-form_seed_client_40.jpg
│ │ │ │ │ ├── driver-license_seed_client_40.jpg
│ │ │ │ │ ├── muchulka_seed_client_40.jpg
│ │ │ │ │ └── police-report_seed_client_40.jpg
│ │ │ │ ├── 41
│ │ │ │ │ ├── accident1_seed_client_41.jpeg
│ │ │ │ │ ├── accident2_seed_client_41.jpeg
│ │ │ │ │ ├── accident3_seed_client_41.jpg
│ │ │ │ │ ├── bluebook_seed_client_41.jpeg
│ │ │ │ │ ├── claim-form_seed_client_41.jpg
│ │ │ │ │ ├── driver-license_seed_client_41.jpg
│ │ │ │ │ ├── muchulka_seed_client_41.jpg
│ │ │ │ │ └── police-report_seed_client_41.jpg
│ │ │ │ ├── 42
│ │ │ │ │ ├── accident1_seed_client_42.jpeg
│ │ │ │ │ ├── accident2_seed_client_42.jpeg
│ │ │ │ │ ├── accident3_seed_client_42.jpg
│ │ │ │ │ ├── bluebook_seed_client_42.jpeg
│ │ │ │ │ ├── claim-form_seed_client_42.jpg
│ │ │ │ │ ├── driver-license_seed_client_42.jpg
│ │ │ │ │ ├── muchulka_seed_client_42.jpg
│ │ │ │ │ └── police-report_seed_client_42.jpg
│ │ │ │ ├── 43
│ │ │ │ │ ├── accident1_seed_client_43.jpeg
│ │ │ │ │ ├── accident2_seed_client_43.jpeg
│ │ │ │ │ ├── accident3_seed_client_43.jpg
│ │ │ │ │ ├── bluebook_seed_client_43.jpeg
│ │ │ │ │ ├── claim-form_seed_client_43.jpg
│ │ │ │ │ ├── driver-license_seed_client_43.jpg
│ │ │ │ │ ├── muchulka_seed_client_43.jpg
│ │ │ │ │ └── police-report_seed_client_43.jpg
│ │ │ │ ├── 44
│ │ │ │ │ ├── accident1_seed_client_44.jpeg
│ │ │ │ │ ├── accident2_seed_client_44.jpeg
│ │ │ │ │ ├── accident3_seed_client_44.jpg
│ │ │ │ │ ├── bluebook_seed_client_44.jpeg
│ │ │ │ │ ├── claim-form_seed_client_44.jpg
│ │ │ │ │ ├── driver-license_seed_client_44.jpg
│ │ │ │ │ ├── muchulka_seed_client_44.jpg
│ │ │ │ │ └── police-report_seed_client_44.jpg
│ │ │ │ ├── 45
│ │ │ │ │ ├── accident1_seed_client_45.jpeg
│ │ │ │ │ ├── accident2_seed_client_45.jpeg
│ │ │ │ │ ├── accident3_seed_client_45.jpg
│ │ │ │ │ ├── bluebook_seed_client_45.jpeg
│ │ │ │ │ ├── claim-form_seed_client_45.jpg
│ │ │ │ │ ├── clm-000035-motor-loss-assessment-5_20260520_104315.pdf
│ │ │ │ │ ├── driver-license_seed_client_45.jpg
│ │ │ │ │ ├── muchulka_seed_client_45.jpg
│ │ │ │ │ └── police-report_seed_client_45.jpg
│ │ │ │ ├── 46
│ │ │ │ │ ├── accident1_seed_client_46.jpeg
│ │ │ │ │ ├── accident2_seed_client_46.jpeg
│ │ │ │ │ ├── accident3_seed_client_46.jpg
│ │ │ │ │ ├── bluebook_seed_client_46.jpeg
│ │ │ │ │ ├── claim-form_seed_client_46.jpg
│ │ │ │ │ ├── clm-000035-motor-loss-assessment-3_20260520_104134.pdf
│ │ │ │ │ ├── driver-license_seed_client_46.jpg
│ │ │ │ │ ├── muchulka_seed_client_46.jpg
│ │ │ │ │ └── police-report_seed_client_46.jpg
│ │ │ │ ├── 47
│ │ │ │ │ ├── accident1_seed_client_47.jpeg
│ │ │ │ │ ├── accident2_seed_client_47.jpeg
│ │ │ │ │ ├── accident3_seed_client_47.jpg
│ │ │ │ │ ├── bluebook_seed_client_47.jpeg
│ │ │ │ │ ├── claim-form_seed_client_47.jpg
│ │ │ │ │ ├── driver-license_seed_client_47.jpg
│ │ │ │ │ ├── muchulka_seed_client_47.jpg
│ │ │ │ │ └── police-report_seed_client_47.jpg
│ │ │ │ ├── 48
│ │ │ │ │ ├── accident1_seed_client_48.jpeg
│ │ │ │ │ ├── accident2_seed_client_48.jpeg
│ │ │ │ │ ├── accident3_seed_client_48.jpg
│ │ │ │ │ ├── bluebook_seed_client_48.jpeg
│ │ │ │ │ ├── claim-form_seed_client_48.jpg
│ │ │ │ │ ├── driver-license_seed_client_48.jpg
│ │ │ │ │ ├── muchulka_seed_client_48.jpg
│ │ │ │ │ └── police-report_seed_client_48.jpg
│ │ │ │ ├── 49
│ │ │ │ │ ├── accident1_seed_client_49.jpeg
│ │ │ │ │ ├── accident2_seed_client_49.jpeg
│ │ │ │ │ ├── accident3_seed_client_49.jpg
│ │ │ │ │ ├── bluebook_seed_client_49.jpeg
│ │ │ │ │ ├── claim-form_seed_client_49.jpg
│ │ │ │ │ ├── driver-license_seed_client_49.jpg
│ │ │ │ │ ├── muchulka_seed_client_49.jpg
│ │ │ │ │ └── police-report_seed_client_49.jpg
│ │ │ │ ├── 5
│ │ │ │ │ ├── accident1_seed_client_5.jpeg
│ │ │ │ │ ├── accident2_seed_client_5.jpeg
│ │ │ │ │ ├── accident3_seed_client_5.jpg
│ │ │ │ │ ├── bluebook_seed_client_5.jpeg
│ │ │ │ │ ├── claim-form_seed_client_5.jpg
│ │ │ │ │ ├── driver-license_seed_client_5.jpg
│ │ │ │ │ ├── img1_seed_client_5.jpg
│ │ │ │ │ ├── img2_seed_client_5.jpg
│ │ │ │ │ ├── img3_seed_client_5.jpg
│ │ │ │ │ ├── img4_seed_client_5.jpg
│ │ │ │ │ ├── muchulka_seed_client_5.jpg
│ │ │ │ │ └── police-report_seed_client_5.jpg
│ │ │ │ ├── 50
│ │ │ │ │ ├── accident1_seed_client_50.jpeg
│ │ │ │ │ ├── accident2_seed_client_50.jpeg
│ │ │ │ │ ├── accident3_seed_client_50.jpg
│ │ │ │ │ ├── bluebook_seed_client_50.jpeg
│ │ │ │ │ ├── claim-form_seed_client_50.jpg
│ │ │ │ │ ├── driver-license_seed_client_50.jpg
│ │ │ │ │ ├── muchulka_seed_client_50.jpg
│ │ │ │ │ └── police-report_seed_client_50.jpg
│ │ │ │ ├── 51
│ │ │ │ │ ├── accident1_seed_client_51.jpeg
│ │ │ │ │ ├── accident2_seed_client_51.jpeg
│ │ │ │ │ ├── accident3_seed_client_51.jpg
│ │ │ │ │ ├── bluebook_seed_client_51.jpeg
│ │ │ │ │ ├── claim-form_seed_client_51.jpg
│ │ │ │ │ ├── driver-license_seed_client_51.jpg
│ │ │ │ │ ├── muchulka_seed_client_51.jpg
│ │ │ │ │ └── police-report_seed_client_51.jpg
│ │ │ │ ├── 52
│ │ │ │ │ ├── accident1_seed_client_52.jpeg
│ │ │ │ │ ├── accident2_seed_client_52.jpeg
│ │ │ │ │ ├── accident3_seed_client_52.jpg
│ │ │ │ │ ├── bluebook_seed_client_52.jpeg
│ │ │ │ │ ├── claim-form_seed_client_52.jpg
│ │ │ │ │ ├── driver-license_seed_client_52.jpg
│ │ │ │ │ ├── muchulka_seed_client_52.jpg
│ │ │ │ │ └── police-report_seed_client_52.jpg
│ │ │ │ ├── 53
│ │ │ │ │ ├── accident1_seed_client_53.jpeg
│ │ │ │ │ ├── accident2_seed_client_53.jpeg
│ │ │ │ │ ├── accident3_seed_client_53.jpg
│ │ │ │ │ ├── bluebook_seed_client_53.jpeg
│ │ │ │ │ ├── claim-form_seed_client_53.jpg
│ │ │ │ │ ├── driver-license_seed_client_53.jpg
│ │ │ │ │ ├── muchulka_seed_client_53.jpg
│ │ │ │ │ └── police-report_seed_client_53.jpg
│ │ │ │ ├── 54
│ │ │ │ │ ├── accident1_seed_client_54.jpeg
│ │ │ │ │ ├── accident2_seed_client_54.jpeg
│ │ │ │ │ ├── accident3_seed_client_54.jpg
│ │ │ │ │ ├── bluebook_seed_client_54.jpeg
│ │ │ │ │ ├── claim-form_seed_client_54.jpg
│ │ │ │ │ ├── driver-license_seed_client_54.jpg
│ │ │ │ │ ├── muchulka_seed_client_54.jpg
│ │ │ │ │ └── police-report_seed_client_54.jpg
│ │ │ │ ├── 55
│ │ │ │ │ ├── accident1_seed_client_55.jpeg
│ │ │ │ │ ├── accident2_seed_client_55.jpeg
│ │ │ │ │ ├── accident3_seed_client_55.jpg
│ │ │ │ │ ├── bluebook_seed_client_55.jpeg
│ │ │ │ │ ├── claim-form_seed_client_55.jpg
│ │ │ │ │ ├── driver-license_seed_client_55.jpg
│ │ │ │ │ ├── muchulka_seed_client_55.jpg
│ │ │ │ │ └── police-report_seed_client_55.jpg
│ │ │ │ ├── 56
│ │ │ │ │ ├── accident1_seed_client_56.jpeg
│ │ │ │ │ ├── accident2_seed_client_56.jpeg
│ │ │ │ │ ├── accident3_seed_client_56.jpg
│ │ │ │ │ ├── bluebook_seed_client_56.jpeg
│ │ │ │ │ ├── claim-form_seed_client_56.jpg
│ │ │ │ │ ├── driver-license_seed_client_56.jpg
│ │ │ │ │ ├── muchulka_seed_client_56.jpg
│ │ │ │ │ └── police-report_seed_client_56.jpg
│ │ │ │ ├── 57
│ │ │ │ │ ├── accident1_seed_client_57.jpeg
│ │ │ │ │ ├── accident2_seed_client_57.jpeg
│ │ │ │ │ ├── accident3_seed_client_57.jpg
│ │ │ │ │ ├── bluebook_seed_client_57.jpeg
│ │ │ │ │ ├── claim-form_seed_client_57.jpg
│ │ │ │ │ ├── driver-license_seed_client_57.jpg
│ │ │ │ │ ├── muchulka_seed_client_57.jpg
│ │ │ │ │ └── police-report_seed_client_57.jpg
│ │ │ │ ├── 58
│ │ │ │ │ ├── accident1_seed_client_58.jpeg
│ │ │ │ │ ├── accident2_seed_client_58.jpeg
│ │ │ │ │ ├── accident3_seed_client_58.jpg
│ │ │ │ │ ├── bluebook_seed_client_58.jpeg
│ │ │ │ │ ├── claim-form_seed_client_58.jpg
│ │ │ │ │ ├── driver-license_seed_client_58.jpg
│ │ │ │ │ ├── muchulka_seed_client_58.jpg
│ │ │ │ │ └── police-report_seed_client_58.jpg
│ │ │ │ ├── 59
│ │ │ │ │ ├── accident1_seed_client_59.jpeg
│ │ │ │ │ ├── accident2_seed_client_59.jpeg
│ │ │ │ │ ├── accident3_seed_client_59.jpg
│ │ │ │ │ ├── bluebook_seed_client_59.jpeg
│ │ │ │ │ ├── claim-form_seed_client_59.jpg
│ │ │ │ │ ├── driver-license_seed_client_59.jpg
│ │ │ │ │ ├── muchulka_seed_client_59.jpg
│ │ │ │ │ └── police-report_seed_client_59.jpg
│ │ │ │ ├── 6
│ │ │ │ │ ├── accident1_seed_client_6.jpeg
│ │ │ │ │ ├── accident2_seed_client_6.jpeg
│ │ │ │ │ ├── accident3_seed_client_6.jpg
│ │ │ │ │ ├── anjali-kc-survey-report-2026-05-11_20260512_070643.pdf
│ │ │ │ │ ├── bluebook_seed_client_6.jpeg
│ │ │ │ │ ├── claim-form_seed_client_6.jpg
│ │ │ │ │ ├── deepak-rai-survey-report-2026-05-11_20260512_065228.pdf
│ │ │ │ │ ├── driver-license_seed_client_6.jpg
│ │ │ │ │ ├── img1_seed_client_6.jpg
│ │ │ │ │ ├── img2_seed_client_6.jpg
│ │ │ │ │ ├── img3_seed_client_6.jpg
│ │ │ │ │ ├── img4_seed_client_6.jpg
│ │ │ │ │ ├── muchulka_seed_client_6.jpg
│ │ │ │ │ └── police-report_seed_client_6.jpg
│ │ │ │ ├── 60
│ │ │ │ │ ├── accident1_seed_client_60.jpeg
│ │ │ │ │ ├── accident2_seed_client_60.jpeg
│ │ │ │ │ ├── accident3_seed_client_60.jpg
│ │ │ │ │ ├── bluebook_seed_client_60.jpeg
│ │ │ │ │ ├── claim-form_seed_client_60.jpg
│ │ │ │ │ ├── driver-license_seed_client_60.jpg
│ │ │ │ │ ├── muchulka_seed_client_60.jpg
│ │ │ │ │ └── police-report_seed_client_60.jpg
│ │ │ │ ├── 61
│ │ │ │ │ ├── 183ae272-0053-4210-b483-1b24a3254ab0-1_20260608_055618.png
│ │ │ │ │ ├── accident1_seed_client_61.jpeg
│ │ │ │ │ ├── accident2_seed_client_61.jpeg
│ │ │ │ │ ├── accident3_seed_client_61.jpg
│ │ │ │ │ ├── bluebook_seed_client_61.jpeg
│ │ │ │ │ ├── claim-form_seed_client_61.jpg
│ │ │ │ │ ├── driver-license_seed_client_61.jpg
│ │ │ │ │ ├── muchulka_seed_client_61.jpg
│ │ │ │ │ └── police-report_seed_client_61.jpg
│ │ │ │ ├── 62
│ │ │ │ │ ├── accident1_seed_client_62.jpeg
│ │ │ │ │ ├── accident2_seed_client_62.jpeg
│ │ │ │ │ ├── accident3_seed_client_62.jpg
│ │ │ │ │ ├── bluebook_seed_client_62.jpeg
│ │ │ │ │ ├── claim-form_seed_client_62.jpg
│ │ │ │ │ ├── driver-license_seed_client_62.jpg
│ │ │ │ │ ├── muchulka_seed_client_62.jpg
│ │ │ │ │ └── police-report_seed_client_62.jpg
│ │ │ │ ├── 63
│ │ │ │ │ ├── accident1_seed_client_63.jpeg
│ │ │ │ │ ├── accident2_seed_client_63.jpeg
│ │ │ │ │ ├── accident3_seed_client_63.jpg
│ │ │ │ │ ├── bluebook_seed_client_63.jpeg
│ │ │ │ │ ├── claim-form_seed_client_63.jpg
│ │ │ │ │ ├── driver-license_seed_client_63.jpg
│ │ │ │ │ ├── muchulka_seed_client_63.jpg
│ │ │ │ │ └── police-report_seed_client_63.jpg
│ │ │ │ ├── 64
│ │ │ │ │ ├── accident1_seed_client_64.jpeg
│ │ │ │ │ ├── accident2_seed_client_64.jpeg
│ │ │ │ │ ├── accident3_seed_client_64.jpg
│ │ │ │ │ ├── bluebook_seed_client_64.jpeg
│ │ │ │ │ ├── claim-form_seed_client_64.jpg
│ │ │ │ │ ├── driver-license_seed_client_64.jpg
│ │ │ │ │ ├── muchulka_seed_client_64.jpg
│ │ │ │ │ └── police-report_seed_client_64.jpg
│ │ │ │ ├── 65
│ │ │ │ │ ├── accident1_seed_client_65.jpeg
│ │ │ │ │ ├── accident2_seed_client_65.jpeg
│ │ │ │ │ ├── accident3_seed_client_65.jpg
│ │ │ │ │ ├── bluebook_seed_client_65.jpeg
│ │ │ │ │ ├── claim-form_seed_client_65.jpg
│ │ │ │ │ ├── driver-license_seed_client_65.jpg
│ │ │ │ │ ├── muchulka_seed_client_65.jpg
│ │ │ │ │ └── police-report_seed_client_65.jpg
│ │ │ │ ├── 66
│ │ │ │ │ ├── accident1_seed_client_66.jpeg
│ │ │ │ │ ├── accident2_seed_client_66.jpeg
│ │ │ │ │ ├── accident3_seed_client_66.jpg
│ │ │ │ │ ├── bluebook_seed_client_66.jpeg
│ │ │ │ │ ├── claim-form_seed_client_66.jpg
│ │ │ │ │ ├── driver-license_seed_client_66.jpg
│ │ │ │ │ ├── muchulka_seed_client_66.jpg
│ │ │ │ │ └── police-report_seed_client_66.jpg
│ │ │ │ ├── 67
│ │ │ │ │ ├── accident1_seed_client_67.jpeg
│ │ │ │ │ ├── accident2_seed_client_67.jpeg
│ │ │ │ │ ├── accident3_seed_client_67.jpg
│ │ │ │ │ ├── bluebook_seed_client_67.jpeg
│ │ │ │ │ ├── claim-form_seed_client_67.jpg
│ │ │ │ │ ├── driver-license_seed_client_67.jpg
│ │ │ │ │ ├── muchulka_seed_client_67.jpg
│ │ │ │ │ └── police-report_seed_client_67.jpg
│ │ │ │ ├── 68
│ │ │ │ │ ├── accident1_seed_client_68.jpeg
│ │ │ │ │ ├── accident2_seed_client_68.jpeg
│ │ │ │ │ ├── accident3_seed_client_68.jpg
│ │ │ │ │ ├── bluebook_seed_client_68.jpeg
│ │ │ │ │ ├── claim-form_seed_client_68.jpg
│ │ │ │ │ ├── driver-license_seed_client_68.jpg
│ │ │ │ │ ├── muchulka_seed_client_68.jpg
│ │ │ │ │ └── police-report_seed_client_68.jpg
│ │ │ │ ├── 69
│ │ │ │ │ ├── accident1_seed_client_69.jpeg
│ │ │ │ │ ├── accident2_seed_client_69.jpeg
│ │ │ │ │ ├── accident3_seed_client_69.jpg
│ │ │ │ │ ├── bluebook_seed_client_69.jpeg
│ │ │ │ │ ├── claim-form_seed_client_69.jpg
│ │ │ │ │ ├── driver-license_seed_client_69.jpg
│ │ │ │ │ ├── muchulka_seed_client_69.jpg
│ │ │ │ │ └── police-report_seed_client_69.jpg
│ │ │ │ ├── 7
│ │ │ │ │ ├── accident1_seed_client_7.jpeg
│ │ │ │ │ ├── accident2_seed_client_7.jpeg
│ │ │ │ │ ├── accident3_seed_client_7.jpg
│ │ │ │ │ ├── bluebook_seed_client_7.jpeg
│ │ │ │ │ ├── claim-form_seed_client_7.jpg
│ │ │ │ │ ├── driver-license_seed_client_7.jpg
│ │ │ │ │ ├── img1_seed_client_7.jpg
│ │ │ │ │ ├── img2_seed_client_7.jpg
│ │ │ │ │ ├── img3_seed_client_7.jpg
│ │ │ │ │ ├── img4_seed_client_7.jpg
│ │ │ │ │ ├── muchulka_seed_client_7.jpg
│ │ │ │ │ ├── police-report_seed_client_7.jpg
│ │ │ │ │ └── sig2_20260611_091735.png
│ │ │ │ ├── 70
│ │ │ │ │ ├── accident1_seed_client_70.jpeg
│ │ │ │ │ ├── accident2_seed_client_70.jpeg
│ │ │ │ │ ├── accident3_seed_client_70.jpg
│ │ │ │ │ ├── bluebook_seed_client_70.jpeg
│ │ │ │ │ ├── claim-form_seed_client_70.jpg
│ │ │ │ │ ├── driver-license_seed_client_70.jpg
│ │ │ │ │ ├── muchulka_seed_client_70.jpg
│ │ │ │ │ └── police-report_seed_client_70.jpg
│ │ │ │ ├── 71
│ │ │ │ │ ├── accident1_seed_client_71.jpeg
│ │ │ │ │ ├── accident2_seed_client_71.jpeg
│ │ │ │ │ ├── accident3_seed_client_71.jpg
│ │ │ │ │ ├── bluebook_seed_client_71.jpeg
│ │ │ │ │ ├── claim-form_seed_client_71.jpg
│ │ │ │ │ ├── driver-license_seed_client_71.jpg
│ │ │ │ │ ├── muchulka_seed_client_71.jpg
│ │ │ │ │ └── police-report_seed_client_71.jpg
│ │ │ │ ├── 72
│ │ │ │ │ ├── 183ae272-0053-4210-b483-1b24a3254ab0-1_20260605_113849.png
│ │ │ │ │ ├── 20230420-091730_20260611_111727.jpg
│ │ │ │ │ ├── accident1_seed_client_72.jpeg
│ │ │ │ │ ├── accident2_seed_client_72.jpeg
│ │ │ │ │ ├── accident3_seed_client_72.jpg
│ │ │ │ │ ├── b5eb26fd-6ff3-4284-8cf9-1ff494e9f6fd_20260607_101342.jpeg
│ │ │ │ │ ├── didi-citi-back_20260611_111826.jpeg
│ │ │ │ │ ├── suman-citizenship-front_20260611_111745.jpg
│ │ │ │ │ ├── whatsapp-image-2026-06-05-at-45230-pm_20260607_101321.jpeg
│ │ │ │ │ ├── whatsapp-image-2026-06-05-at-45230-pm_20260608_072012.jpeg
│ │ │ │ │ ├── whatsapp-image-2026-06-05-at-45230-pm-1_20260605_113202.jpeg
│ │ │ │ │ └── whatsapp-image-2026-06-05-at-45230-pm-1_20260607_101031.jpeg
│ │ │ │ ├── 73
│ │ │ │ │ ├── accident1_seed_client_73.jpeg
│ │ │ │ │ ├── accident2_seed_client_73.jpeg
│ │ │ │ │ ├── accident3_seed_client_73.jpg
│ │ │ │ │ ├── bluebook_seed_client_73.jpeg
│ │ │ │ │ ├── claim-form_seed_client_73.jpg
│ │ │ │ │ ├── driver-license_seed_client_73.jpg
│ │ │ │ │ ├── muchulka_seed_client_73.jpg
│ │ │ │ │ └── police-report_seed_client_73.jpg
│ │ │ │ ├── 74
│ │ │ │ │ ├── accident1_seed_client_74.jpeg
│ │ │ │ │ ├── accident2_seed_client_74.jpeg
│ │ │ │ │ ├── accident3_seed_client_74.jpg
│ │ │ │ │ ├── bluebook_seed_client_74.jpeg
│ │ │ │ │ ├── claim-form_seed_client_74.jpg
│ │ │ │ │ ├── driver-license_seed_client_74.jpg
│ │ │ │ │ ├── muchulka_seed_client_74.jpg
│ │ │ │ │ └── police-report_seed_client_74.jpg
│ │ │ │ ├── 75
│ │ │ │ │ ├── accident1_seed_client_75.jpeg
│ │ │ │ │ ├── accident2_seed_client_75.jpeg
│ │ │ │ │ ├── accident3_seed_client_75.jpg
│ │ │ │ │ ├── bluebook_seed_client_75.jpeg
│ │ │ │ │ ├── claim-form_seed_client_75.jpg
│ │ │ │ │ ├── driver-license_seed_client_75.jpg
│ │ │ │ │ ├── muchulka_seed_client_75.jpg
│ │ │ │ │ └── police-report_seed_client_75.jpg
│ │ │ │ ├── 76
│ │ │ │ │ ├── accident1_seed_client_76.jpeg
│ │ │ │ │ ├── accident2_seed_client_76.jpeg
│ │ │ │ │ ├── accident3_seed_client_76.jpg
│ │ │ │ │ ├── bluebook_seed_client_76.jpeg
│ │ │ │ │ ├── claim-form_seed_client_76.jpg
│ │ │ │ │ ├── driver-license_seed_client_76.jpg
│ │ │ │ │ ├── muchulka_seed_client_76.jpg
│ │ │ │ │ └── police-report_seed_client_76.jpg
│ │ │ │ ├── 77
│ │ │ │ │ ├── accident1_seed_client_77.jpeg
│ │ │ │ │ ├── accident2_seed_client_77.jpeg
│ │ │ │ │ ├── accident3_seed_client_77.jpg
│ │ │ │ │ ├── bluebook_seed_client_77.jpeg
│ │ │ │ │ ├── claim-form_seed_client_77.jpg
│ │ │ │ │ ├── driver-license_seed_client_77.jpg
│ │ │ │ │ ├── muchulka_seed_client_77.jpg
│ │ │ │ │ └── police-report_seed_client_77.jpg
│ │ │ │ ├── 78
│ │ │ │ │ ├── accident1_seed_client_78.jpeg
│ │ │ │ │ ├── accident2_seed_client_78.jpeg
│ │ │ │ │ ├── accident3_seed_client_78.jpg
│ │ │ │ │ ├── bluebook_seed_client_78.jpeg
│ │ │ │ │ ├── claim-form_seed_client_78.jpg
│ │ │ │ │ ├── driver-license_seed_client_78.jpg
│ │ │ │ │ ├── muchulka_seed_client_78.jpg
│ │ │ │ │ └── police-report_seed_client_78.jpg
│ │ │ │ ├── 79
│ │ │ │ │ ├── accident1_seed_client_79.jpeg
│ │ │ │ │ ├── accident2_seed_client_79.jpeg
│ │ │ │ │ ├── accident3_seed_client_79.jpg
│ │ │ │ │ ├── bluebook_seed_client_79.jpeg
│ │ │ │ │ ├── bumper_20260726_151146.jpeg
│ │ │ │ │ ├── claim-form_seed_client_79.jpg
│ │ │ │ │ ├── driver-license_seed_client_79.jpg
│ │ │ │ │ ├── muchulka_seed_client_79.jpg
│ │ │ │ │ └── prabhu-logo_20260618_120242.jpeg
│ │ │ │ ├── 8
│ │ │ │ │ ├── accident1_seed_client_8.jpeg
│ │ │ │ │ ├── accident2_seed_client_8.jpeg
│ │ │ │ │ ├── accident3_seed_client_8.jpg
│ │ │ │ │ ├── bluebook_seed_client_8.jpeg
│ │ │ │ │ ├── claim-form_seed_client_8.jpg
│ │ │ │ │ ├── driver-license_seed_client_8.jpg
│ │ │ │ │ ├── img1_seed_client_8.jpg
│ │ │ │ │ ├── img2_seed_client_8.jpg
│ │ │ │ │ ├── img3_seed_client_8.jpg
│ │ │ │ │ ├── img4_seed_client_8.jpg
│ │ │ │ │ ├── muchulka_seed_client_8.jpg
│ │ │ │ │ └── police-report_seed_client_8.jpg
│ │ │ │ ├── 80
│ │ │ │ │ ├── accident1_seed_client_80.jpeg
│ │ │ │ │ ├── accident2_seed_client_80.jpeg
│ │ │ │ │ ├── accident3_seed_client_80.jpg
│ │ │ │ │ ├── bluebook_seed_client_80.jpeg
│ │ │ │ │ ├── claim-form_seed_client_80.jpg
│ │ │ │ │ ├── driver-license_seed_client_80.jpg
│ │ │ │ │ ├── muchulka_seed_client_80.jpg
│ │ │ │ │ └── police-report_seed_client_80.jpg
│ │ │ │ ├── 81
│ │ │ │ │ ├── accident1_seed_client_81.jpeg
│ │ │ │ │ ├── accident2_seed_client_81.jpeg
│ │ │ │ │ ├── accident3_seed_client_81.jpg
│ │ │ │ │ ├── bluebook_seed_client_81.jpeg
│ │ │ │ │ ├── claim-form_seed_client_81.jpg
│ │ │ │ │ ├── driver-license_seed_client_81.jpg
│ │ │ │ │ ├── muchulka_seed_client_81.jpg
│ │ │ │ │ └── police-report_seed_client_81.jpg
│ │ │ │ ├── 82
│ │ │ │ │ ├── accident1_seed_client_82.jpeg
│ │ │ │ │ ├── accident2_seed_client_82.jpeg
│ │ │ │ │ ├── accident3_seed_client_82.jpg
│ │ │ │ │ ├── bluebook_seed_client_82.jpeg
│ │ │ │ │ ├── claim-form_seed_client_82.jpg
│ │ │ │ │ ├── driver-license_seed_client_82.jpg
│ │ │ │ │ ├── muchulka_seed_client_82.jpg
│ │ │ │ │ └── police-report_seed_client_82.jpg
│ │ │ │ ├── 83
│ │ │ │ │ ├── accident1_seed_client_83.jpeg
│ │ │ │ │ ├── accident2_seed_client_83.jpeg
│ │ │ │ │ ├── accident3_seed_client_83.jpg
│ │ │ │ │ ├── bluebook_seed_client_83.jpeg
│ │ │ │ │ ├── claim-form_seed_client_83.jpg
│ │ │ │ │ ├── driver-license_seed_client_83.jpg
│ │ │ │ │ ├── feature-image_20260605_103412.png
│ │ │ │ │ ├── muchulka_seed_client_83.jpg
│ │ │ │ │ ├── police-report_seed_client_83.jpg
│ │ │ │ │ └── whatsapp-image-2026-06-05-at-45230-pm_20260605_110757.jpeg
│ │ │ │ ├── 84
│ │ │ │ │ ├── accident1_seed_client_84.jpeg
│ │ │ │ │ ├── accident2_seed_client_84.jpeg
│ │ │ │ │ ├── accident3_seed_client_84.jpg
│ │ │ │ │ ├── bluebook_seed_client_84.jpeg
│ │ │ │ │ ├── claim-form_seed_client_84.jpg
│ │ │ │ │ ├── driver-license_seed_client_84.jpg
│ │ │ │ │ ├── muchulka_seed_client_84.jpg
│ │ │ │ │ └── police-report_seed_client_84.jpg
│ │ │ │ ├── 85
│ │ │ │ │ ├── accident1_seed_client_85.jpeg
│ │ │ │ │ ├── accident2_seed_client_85.jpeg
│ │ │ │ │ ├── accident3_seed_client_85.jpg
│ │ │ │ │ ├── bluebook_seed_client_85.jpeg
│ │ │ │ │ ├── claim-form_seed_client_85.jpg
│ │ │ │ │ ├── driver-license_seed_client_85.jpg
│ │ │ │ │ ├── muchulka_seed_client_85.jpg
│ │ │ │ │ └── police-report_seed_client_85.jpg
│ │ │ │ ├── 86
│ │ │ │ │ ├── accident1_seed_client_86.jpeg
│ │ │ │ │ ├── accident2_seed_client_86.jpeg
│ │ │ │ │ ├── accident3_seed_client_86.jpg
│ │ │ │ │ ├── bluebook_seed_client_86.jpeg
│ │ │ │ │ ├── claim-form_seed_client_86.jpg
│ │ │ │ │ ├── discharge-71127252622300020_20260603_123132.pdf
│ │ │ │ │ ├── discharge-clm-het-2081-82-00094_20260603_123204.pdf
│ │ │ │ │ ├── discharge-clm-het-2081-82-00094_20260603_123812.pdf
│ │ │ │ │ ├── driver-license_seed_client_86.jpg
│ │ │ │ │ ├── muchulka_seed_client_86.jpg
│ │ │ │ │ └── police-report_seed_client_86.jpg
│ │ │ │ ├── 87
│ │ │ │ │ ├── accident1_seed_client_87.jpeg
│ │ │ │ │ ├── accident2_seed_client_87.jpeg
│ │ │ │ │ ├── accident3_seed_client_87.jpg
│ │ │ │ │ ├── bluebook_seed_client_87.jpeg
│ │ │ │ │ ├── claim-form_seed_client_87.jpg
│ │ │ │ │ ├── driver-license_seed_client_87.jpg
│ │ │ │ │ ├── muchulka_seed_client_87.jpg
│ │ │ │ │ └── police-report_seed_client_87.jpg
│ │ │ │ ├── 88
│ │ │ │ │ ├── accident1_seed_client_88.jpeg
│ │ │ │ │ ├── accident2_seed_client_88.jpeg
│ │ │ │ │ ├── accident3_seed_client_88.jpg
│ │ │ │ │ ├── bluebook_seed_client_88.jpeg
│ │ │ │ │ ├── claim-form_seed_client_88.jpg
│ │ │ │ │ ├── driver-license_seed_client_88.jpg
│ │ │ │ │ ├── muchulka_seed_client_88.jpg
│ │ │ │ │ └── police-report_seed_client_88.jpg
│ │ │ │ ├── 89
│ │ │ │ │ ├── accident1_seed_client_89.jpeg
│ │ │ │ │ ├── accident2_seed_client_89.jpeg
│ │ │ │ │ ├── accident3_seed_client_89.jpg
│ │ │ │ │ ├── bluebook_seed_client_89.jpeg
│ │ │ │ │ ├── claim-form_seed_client_89.jpg
│ │ │ │ │ ├── driver-license_seed_client_89.jpg
│ │ │ │ │ ├── muchulka_seed_client_89.jpg
│ │ │ │ │ └── police-report_seed_client_89.jpg
│ │ │ │ ├── 9
│ │ │ │ │ ├── accident1_seed_client_9.jpeg
│ │ │ │ │ ├── accident2_seed_client_9.jpeg
│ │ │ │ │ ├── accident3_seed_client_9.jpg
│ │ │ │ │ ├── bluebook_seed_client_9.jpeg
│ │ │ │ │ ├── claim-form_seed_client_9.jpg
│ │ │ │ │ ├── driver-license_seed_client_9.jpg
│ │ │ │ │ ├── img1_seed_client_9.jpg
│ │ │ │ │ ├── img2_seed_client_9.jpg
│ │ │ │ │ ├── img3_seed_client_9.jpg
│ │ │ │ │ ├── img4_seed_client_9.jpg
│ │ │ │ │ ├── muchulka_seed_client_9.jpg
│ │ │ │ │ └── police-report_seed_client_9.jpg
│ │ │ │ ├── 90
│ │ │ │ │ ├── 68b3845c-dd0f-45ce-bc15-fda99fad4a1e_20260528_080752.jpeg
│ │ │ │ │ ├── bluebook_seed_client_90.jpeg
│ │ │ │ │ ├── camera-1779883693448_20260527_120820.jpg
│ │ │ │ │ ├── claim-form_seed_client_90.jpg
│ │ │ │ │ ├── driver-license_seed_client_90.jpg
│ │ │ │ │ ├── logo_20260528_064123.jpg
│ │ │ │ │ ├── muchulka_seed_client_90.jpg
│ │ │ │ │ └── police-report_seed_client_90.jpg
│ │ │ │ ├── 91
│ │ │ │ │ ├── accident1_seed_client_91.jpeg
│ │ │ │ │ ├── accident2_seed_client_91.jpeg
│ │ │ │ │ ├── accident3_seed_client_91.jpg
│ │ │ │ │ ├── bluebook_seed_client_91.jpeg
│ │ │ │ │ ├── claim-form_seed_client_91.jpg
│ │ │ │ │ ├── driver-license_seed_client_91.jpg
│ │ │ │ │ ├── muchulka_seed_client_91.jpg
│ │ │ │ │ └── police-report_seed_client_91.jpg
│ │ │ │ ├── 92
│ │ │ │ │ ├── accident1_seed_client_92.jpeg
│ │ │ │ │ ├── accident2_seed_client_92.jpeg
│ │ │ │ │ ├── accident3_seed_client_92.jpg
│ │ │ │ │ ├── bluebook_seed_client_92.jpeg
│ │ │ │ │ ├── claim-form_seed_client_92.jpg
│ │ │ │ │ ├── driver-license_seed_client_92.jpg
│ │ │ │ │ ├── muchulka_seed_client_92.jpg
│ │ │ │ │ └── police-report_seed_client_92.jpg
│ │ │ │ ├── 93
│ │ │ │ │ ├── accident1_seed_client_93.jpeg
│ │ │ │ │ ├── accident2_seed_client_93.jpeg
│ │ │ │ │ ├── accident3_seed_client_93.jpg
│ │ │ │ │ ├── bluebook_seed_client_93.jpeg
│ │ │ │ │ ├── claim-form_seed_client_93.jpg
│ │ │ │ │ ├── driver-license_seed_client_93.jpg
│ │ │ │ │ ├── muchulka_seed_client_93.jpg
│ │ │ │ │ └── police-report_seed_client_93.jpg
│ │ │ │ ├── 94
│ │ │ │ │ ├── accident1_seed_client_94.jpeg
│ │ │ │ │ ├── accident2_seed_client_94.jpeg
│ │ │ │ │ ├── accident3_seed_client_94.jpg
│ │ │ │ │ ├── bluebook_seed_client_94.jpeg
│ │ │ │ │ ├── claim-form_seed_client_94.jpg
│ │ │ │ │ ├── driver-license_seed_client_94.jpg
│ │ │ │ │ ├── muchulka_seed_client_94.jpg
│ │ │ │ │ └── police-report_seed_client_94.jpg
│ │ │ │ ├── 95
│ │ │ │ │ ├── accident1_seed_client_95.jpeg
│ │ │ │ │ ├── accident2_seed_client_95.jpeg
│ │ │ │ │ ├── accident3_seed_client_95.jpg
│ │ │ │ │ ├── bluebook_seed_client_95.jpeg
│ │ │ │ │ ├── claim-form_seed_client_95.jpg
│ │ │ │ │ ├── driver-license_seed_client_95.jpg
│ │ │ │ │ ├── muchulka_seed_client_95.jpg
│ │ │ │ │ └── police-report_seed_client_95.jpg
│ │ │ │ ├── 96
│ │ │ │ │ ├── accident1_seed_client_96.jpeg
│ │ │ │ │ ├── accident2_seed_client_96.jpeg
│ │ │ │ │ ├── accident3_seed_client_96.jpg
│ │ │ │ │ ├── bluebook_seed_client_96.jpeg
│ │ │ │ │ ├── claim-form_seed_client_96.jpg
│ │ │ │ │ ├── driver-license_seed_client_96.jpg
│ │ │ │ │ ├── muchulka_seed_client_96.jpg
│ │ │ │ │ └── police-report_seed_client_96.jpg
│ │ │ │ ├── 97
│ │ │ │ │ ├── accident1_seed_client_97.jpeg
│ │ │ │ │ ├── accident2_seed_client_97.jpeg
│ │ │ │ │ ├── accident3_seed_client_97.jpg
│ │ │ │ │ ├── bluebook_seed_client_97.jpeg
│ │ │ │ │ ├── claim-form_seed_client_97.jpg
│ │ │ │ │ ├── driver-license_seed_client_97.jpg
│ │ │ │ │ ├── muchulka_seed_client_97.jpg
│ │ │ │ │ └── police-report_seed_client_97.jpg
│ │ │ │ ├── 98
│ │ │ │ │ ├── accident1_seed_client_98.jpeg
│ │ │ │ │ ├── accident2_seed_client_98.jpeg
│ │ │ │ │ ├── accident3_seed_client_98.jpg
│ │ │ │ │ ├── bluebook_seed_client_98.jpeg
│ │ │ │ │ ├── claim-form_seed_client_98.jpg
│ │ │ │ │ ├── driver-license_seed_client_98.jpg
│ │ │ │ │ ├── muchulka_seed_client_98.jpg
│ │ │ │ │ └── police-report_seed_client_98.jpg
│ │ │ │ └── 99
│ │ │ │ ├── accident1_seed_client_99.jpeg
│ │ │ │ ├── accident2_seed_client_99.jpeg
│ │ │ │ ├── accident3_seed_client_99.jpg
│ │ │ │ ├── bluebook_seed_client_99.jpeg
│ │ │ │ ├── claim-form_seed_client_99.jpg
│ │ │ │ ├── driver-license_seed_client_99.jpg
│ │ │ │ ├── muchulka_seed_client_99.jpg
│ │ │ │ └── police-report_seed_client_99.jpg
│ │ │ ├── logos
│ │ │ │ ├── 4eI9lIpBfclXGea74cq7xm9DcNeDWTSXmhMIibHI.webp
│ │ │ │ ├── D9HNObxy1AZRMn4DEoVqRe8sEX33QiioQhgLDEx6.webp
│ │ │ │ ├── EXjNJsJrkMmY9jjN5FUZ5yGptD8WbGTjXsSjHawK.webp
│ │ │ │ ├── J32Lok370k9lzEMI1WCadGkwNoYc8rmz3NWsofQT.webp
│ │ │ │ ├── MMNsxUiaixDYn1wqQdZPlUBdIFKaqCYPcYhbw7xN.webp
│ │ │ │ ├── sj0ZPiC6cYUWpiQzvxeLEGteabGAhgfbbuglnwbW.webp
│ │ │ │ └── Z1P5Tud3hqrgiZVLqRFjfWCvLCON8F4twAF22FIY.webp
│ │ │ ├── photo-predictions
│ │ │ │ └── 34.jpg
│ │ │ ├── policies
│ │ │ │ ├── JXlV8K7IHpodDj7kpAdANDsERrRAvi9jfMpNA5lY.pdf
│ │ │ │ └── sZJRQstC1KtC6RaH8N7oL2DOw3Bl7V3JdL4A6LWd.pdf
│ │ │ ├── site-settings
│ │ │ │ ├── C5LyQKKEQKjeZldxMrhz2krU8ZSmMihrtISxdgQi.jpg
│ │ │ │ └── pj5T58h6raRyLYLnQEvYywd9MZCxjfILo8HP3Dwq.jpg
│ │ │ └── support-tickets
│ │ │ ├── DIjgYMlRysAYyVauTrKkBOk6hMBS1au16Mws2vYc.jpg
│ │ │ ├── F67aajGP273hKn1zapoW6ozhZdbol6fVhzNi37Pi.jpg
│ │ │ ├── GHHh5L1txwLtIVPNWtrejqcmhntreWibg3sPh6mU.jpg
│ │ │ └── IYrSruFljF0A0jeMuIDe6BCZgFiMVMujuZx90Ou5.jpg
│ │ ├── vendor
│ │ │ └── log-viewer
│ │ │ ├── img
│ │ │ │ ├── log-viewer-128.png
│ │ │ │ ├── log-viewer-32.png
│ │ │ │ └── log-viewer-64.png
│ │ │ ├── app.css
│ │ │ ├── app.js
│ │ │ ├── app.js.LICENSE.txt
│ │ │ └── mix-manifest.json
│ │ ├── favicon.ico
│ │ ├── index.php
│ │ └── robots.txt
│ ├── resources
│ │ ├── css
│ │ │ └── app.css
│ │ ├── js
│ │ │ └── app.js
│ │ └── views
│ │ ├── emails
│ │ │ ├── client-notification-nepali.blade.php
│ │ │ ├── deputation-created.blade.php
│ │ │ ├── headoffice-deputation.blade.php
│ │ │ ├── plain.blade.php
│ │ │ ├── surveyor-appointment_pdf_version.blade.php
│ │ │ ├── surveyor-appointment-pdf.blade.php
│ │ │ ├── surveyor-appointment.blade.php
│ │ │ └── surveyor-assigned.blade.php
│ │ ├── vendor
│ │ │ ├── l5-swagger
│ │ │ │ └── index.blade.php
│ │ │ └── pulse
│ │ │ └── dashboard.blade.php
│ │ └── welcome.blade.php
│ ├── routes
│ │ ├── api.php
│ │ ├── console.php
│ │ └── web.php
│ ├── storage
│ │ ├── api-docs
│ │ │ └── api-docs.json
│ │ ├── app
│ │ │ ├── imports
│ │ │ │ └── property_rates.xlsx
│ │ │ ├── private
│ │ │ │ └── support-tickets
│ │ │ │ ├── TKT-20260806-LCNIMT
│ │ │ │ ├── TKT-20260806-MRN8PH
│ │ │ │ ├── TKT-20260807-OM1DMD
│ │ │ │ └── TKT-20260807-SWLMBT
│ │ │ └── public
│ │ │ ├── agents
│ │ │ │ ├── 76TNCYDjFLGFSYLquTcoA9IxnZNksnfGxUrvyR7v.jpg
│ │ │ │ ├── Eye35Y0DEzTsIXi5DKDRLsbNcWJgxbA3DSEImTFN.jpg
│ │ │ │ ├── GjHMocUaQHYWT0MIV7iLV7isV97StTtKaojZZkfR.jpg
│ │ │ │ ├── ohnguVHwqNaX5f9eP5N2sw3bAJYOkiizTjj77L4J.jpg
│ │ │ │ └── smG6JXMkTfhp7krmJGK7SZDZawct2sWc8xnIS8Ir.jpg
│ │ │ ├── claims
│ │ │ │ ├── 104
│ │ │ │ ├── 108
│ │ │ │ ├── 11
│ │ │ │ ├── 31
│ │ │ │ ├── 32
│ │ │ │ ├── 33
│ │ │ │ ├── 34
│ │ │ │ ├── 35
│ │ │ │ ├── 36
│ │ │ │ ├── 37
│ │ │ │ ├── 38
│ │ │ │ ├── 39
│ │ │ │ ├── 40
│ │ │ │ ├── 41
│ │ │ │ ├── 42
│ │ │ │ ├── 43
│ │ │ │ ├── 44
│ │ │ │ ├── 45
│ │ │ │ └── 46
│ │ │ ├── client_kyc_documents
│ │ │ │ ├── jL4IWBJjwCZkzg4sF04ERPVXpsmAwGkRBhG8Jmia.png
│ │ │ │ ├── OlsZctkZO96wws551Jif0OFgGF19upsyAvAl5tYt.jpg
│ │ │ │ ├── t1iLEEzCxp1aT1zo5SJCxSdjNEYbW0D41LQSzPXu.png
│ │ │ │ └── ZLRZroBe6icxdXtneMiXzzN4etTY07SvglYEJNOt.jpg
│ │ │ ├── clientdocuments
│ │ │ │ ├── 1
│ │ │ │ ├── 10
│ │ │ │ ├── 100
│ │ │ │ ├── 107
│ │ │ │ ├── 108
│ │ │ │ ├── 11
│ │ │ │ ├── 12
│ │ │ │ ├── 13
│ │ │ │ ├── 14
│ │ │ │ ├── 15
│ │ │ │ ├── 16
│ │ │ │ ├── 17
│ │ │ │ ├── 18
│ │ │ │ ├── 19
│ │ │ │ ├── 2
│ │ │ │ ├── 20
│ │ │ │ ├── 21
│ │ │ │ ├── 22
│ │ │ │ ├── 23
│ │ │ │ ├── 24
│ │ │ │ ├── 25
│ │ │ │ ├── 26
│ │ │ │ ├── 27
│ │ │ │ ├── 28
│ │ │ │ ├── 29
│ │ │ │ ├── 3
│ │ │ │ ├── 30
│ │ │ │ ├── 31
│ │ │ │ ├── 32
│ │ │ │ ├── 33
│ │ │ │ ├── 34
│ │ │ │ ├── 35
│ │ │ │ ├── 36
│ │ │ │ ├── 37
│ │ │ │ ├── 38
│ │ │ │ ├── 39
│ │ │ │ ├── 4
│ │ │ │ ├── 40
│ │ │ │ ├── 41
│ │ │ │ ├── 42
│ │ │ │ ├── 43
│ │ │ │ ├── 44
│ │ │ │ ├── 45
│ │ │ │ ├── 46
│ │ │ │ ├── 47
│ │ │ │ ├── 48
│ │ │ │ ├── 49
│ │ │ │ ├── 5
│ │ │ │ ├── 50
│ │ │ │ ├── 51
│ │ │ │ ├── 52
│ │ │ │ ├── 53
│ │ │ │ ├── 54
│ │ │ │ ├── 55
│ │ │ │ ├── 56
│ │ │ │ ├── 57
│ │ │ │ ├── 58
│ │ │ │ ├── 59
│ │ │ │ ├── 6
│ │ │ │ ├── 60
│ │ │ │ ├── 61
│ │ │ │ ├── 62
│ │ │ │ ├── 63
│ │ │ │ ├── 64
│ │ │ │ ├── 65
│ │ │ │ ├── 66
│ │ │ │ ├── 67
│ │ │ │ ├── 68
│ │ │ │ ├── 69
│ │ │ │ ├── 7
│ │ │ │ ├── 70
│ │ │ │ ├── 71
│ │ │ │ ├── 72
│ │ │ │ ├── 73
│ │ │ │ ├── 74
│ │ │ │ ├── 75
│ │ │ │ ├── 76
│ │ │ │ ├── 77
│ │ │ │ ├── 78
│ │ │ │ ├── 79
│ │ │ │ ├── 8
│ │ │ │ ├── 80
│ │ │ │ ├── 81
│ │ │ │ ├── 82
│ │ │ │ ├── 83
│ │ │ │ ├── 84
│ │ │ │ ├── 85
│ │ │ │ ├── 86
│ │ │ │ ├── 87
│ │ │ │ ├── 88
│ │ │ │ ├── 89
│ │ │ │ ├── 9
│ │ │ │ ├── 90
│ │ │ │ ├── 91
│ │ │ │ ├── 92
│ │ │ │ ├── 93
│ │ │ │ ├── 94
│ │ │ │ ├── 95
│ │ │ │ ├── 96
│ │ │ │ ├── 97
│ │ │ │ ├── 98
│ │ │ │ └── 99
│ │ │ ├── logos
│ │ │ │ ├── 4eI9lIpBfclXGea74cq7xm9DcNeDWTSXmhMIibHI.webp
│ │ │ │ ├── D9HNObxy1AZRMn4DEoVqRe8sEX33QiioQhgLDEx6.webp
│ │ │ │ ├── EXjNJsJrkMmY9jjN5FUZ5yGptD8WbGTjXsSjHawK.webp
│ │ │ │ ├── J32Lok370k9lzEMI1WCadGkwNoYc8rmz3NWsofQT.webp
│ │ │ │ ├── MMNsxUiaixDYn1wqQdZPlUBdIFKaqCYPcYhbw7xN.webp
│ │ │ │ ├── sj0ZPiC6cYUWpiQzvxeLEGteabGAhgfbbuglnwbW.webp
│ │ │ │ └── Z1P5Tud3hqrgiZVLqRFjfWCvLCON8F4twAF22FIY.webp
│ │ │ ├── photo-predictions
│ │ │ │ └── 34.jpg
│ │ │ ├── policies
│ │ │ │ ├── JXlV8K7IHpodDj7kpAdANDsERrRAvi9jfMpNA5lY.pdf
│ │ │ │ └── sZJRQstC1KtC6RaH8N7oL2DOw3Bl7V3JdL4A6LWd.pdf
│ │ │ ├── site-settings
│ │ │ │ ├── C5LyQKKEQKjeZldxMrhz2krU8ZSmMihrtISxdgQi.jpg
│ │ │ │ └── pj5T58h6raRyLYLnQEvYywd9MZCxjfILo8HP3Dwq.jpg
│ │ │ └── support-tickets
│ │ │ ├── DIjgYMlRysAYyVauTrKkBOk6hMBS1au16Mws2vYc.jpg
│ │ │ ├── F67aajGP273hKn1zapoW6ozhZdbol6fVhzNi37Pi.jpg
│ │ │ ├── GHHh5L1txwLtIVPNWtrejqcmhntreWibg3sPh6mU.jpg
│ │ │ └── IYrSruFljF0A0jeMuIDe6BCZgFiMVMujuZx90Ou5.jpg
│ │ ├── framework
│ │ │ ├── cache
│ │ │ ├── sessions
│ │ │ ├── testing
│ │ │ └── views
│ │ └── logs
│ ├── tests
│ │ ├── Feature
│ │ │ ├── DynamicSummaryReportTest.php
│ │ │ └── ExampleTest.php
│ │ ├── Unit
│ │ │ └── ExampleTest.php
│ │ └── TestCase.php
│ ├── .env.example
│ ├── artisan
│ ├── composer.json
│ ├── composer.lock
│ ├── HORIZON_QUEUE_SETUP.md
│ ├── package-lock.json
│ ├── package.json
│ ├── phpunit.xml
│ ├── README.md
│ └── vite.config.js
├── survey-frontend
│ ├── android
│ │ ├── app
│ │ │ ├── src
│ │ │ │ ├── androidTest
│ │ │ │ │ └── java
│ │ │ │ ├── main
│ │ │ │ │ ├── assets
│ │ │ │ │ ├── java
│ │ │ │ │ ├── res
│ │ │ │ │ └── AndroidManifest.xml
│ │ │ │ └── test
│ │ │ │ └── java
│ │ │ ├── build.gradle
│ │ │ ├── capacitor.build.gradle
│ │ │ └── proguard-rules.pro
│ │ ├── capacitor-cordova-android-plugins
│ │ │ ├── build
│ │ │ │ ├── generated
│ │ │ │ │ ├── res
│ │ │ │ │ └── updated_navigation_xml
│ │ │ │ ├── intermediates
│ │ │ │ │ ├── aapt_friendly_merged_manifests
│ │ │ │ │ ├── aar_libs_directory
│ │ │ │ │ ├── aar_main_jar
│ │ │ │ │ ├── aar_metadata
│ │ │ │ │ ├── aar_metadata_check
│ │ │ │ │ ├── annotation_processor_list
│ │ │ │ │ ├── annotations_typedef_file
│ │ │ │ │ ├── annotations_zip
│ │ │ │ │ ├── assets
│ │ │ │ │ ├── compile_library_classes_jar
│ │ │ │ │ ├── compile_r_class_jar
│ │ │ │ │ ├── compile_symbol_list
│ │ │ │ │ ├── compiled_local_resources
│ │ │ │ │ ├── data_binding_layout_info_type_package
│ │ │ │ │ ├── default_proguard_files
│ │ │ │ │ ├── full_jar
│ │ │ │ │ ├── incremental
│ │ │ │ │ ├── library_and_local_jars_jni
│ │ │ │ │ ├── library_jni
│ │ │ │ │ ├── lint_model
│ │ │ │ │ ├── lint_model_metadata
│ │ │ │ │ ├── lint_vital_lint_model
│ │ │ │ │ ├── lint_vital_partial_results
│ │ │ │ │ ├── lint-cache
│ │ │ │ │ ├── local_aar_for_lint
│ │ │ │ │ ├── local_only_symbol_list
│ │ │ │ │ ├── manifest_merge_blame_file
│ │ │ │ │ ├── merged_java_res
│ │ │ │ │ ├── merged_jni_libs
│ │ │ │ │ ├── merged_manifest
│ │ │ │ │ ├── merged_shaders
│ │ │ │ │ ├── navigation_json
│ │ │ │ │ ├── nested_resources_validation_report
│ │ │ │ │ ├── packaged_res
│ │ │ │ │ ├── public_res
│ │ │ │ │ ├── runtime_library_classes_dir
│ │ │ │ │ ├── runtime_library_classes_jar
│ │ │ │ │ └── symbol_list_with_package_name
│ │ │ │ └── outputs
│ │ │ │ └── logs
│ │ │ ├── src
│ │ │ │ └── main
│ │ │ │ ├── java
│ │ │ │ ├── res
│ │ │ │ └── AndroidManifest.xml
│ │ │ ├── build.gradle
│ │ │ └── cordova.variables.gradle
│ │ ├── gradle
│ │ │ └── wrapper
│ │ │ ├── gradle-wrapper.jar
│ │ │ └── gradle-wrapper.properties
│ │ ├── build.gradle
│ │ ├── capacitor.settings.gradle
│ │ ├── gradle.properties
│ │ ├── gradlew
│ │ ├── gradlew.bat
│ │ ├── key.properties
│ │ ├── settings.gradle
│ │ └── variables.gradle
│ ├── assets
│ │ ├── logo.png
│ │ └── splash.png
│ ├── public
│ │ ├── fonts
│ │ │ ├── Aptos-Bold.ttf
│ │ │ └── Aptos.ttf
│ │ ├── img
│ │ │ ├── accident1.jpeg
│ │ │ ├── accident2.jpeg
│ │ │ ├── accident3.jpg
│ │ │ ├── bluebook.jpeg
│ │ │ ├── claim-form.jpg
│ │ │ ├── digital-sign.png
│ │ │ ├── digital-sign2.webp
│ │ │ ├── digital-sign3.jpg
│ │ │ ├── digital-stamp.jpg
│ │ │ ├── driver-license.jpg
│ │ │ ├── login-page.jpeg
│ │ │ ├── logo.jpeg
│ │ │ ├── muchulka.jpg
│ │ │ └── police-report.jpg
│ │ └── favicon.ico
│ ├── src
│ │ ├── assets
│ │ │ ├── main.css
│ │ │ ├── Mangal_Regular.otf
│ │ │ └── schedule7.css
│ │ ├── components
│ │ │ ├── account
│ │ │ │ ├── EditProfile.vue
│ │ │ │ ├── EditRole.vue
│ │ │ │ ├── ManageRole.vue
│ │ │ │ ├── ManageUser.vue
│ │ │ │ ├── SiteSettings.vue
│ │ │ │ └── SurveyorProfile.vue
│ │ │ ├── accounting
│ │ │ │ ├── BalanceSheetSnapshot.vue
│ │ │ │ ├── CoaDonut.vue
│ │ │ │ ├── IncomeExpenseTrendChart.vue
│ │ │ │ └── RecentVouchers.vue
│ │ │ ├── agents
│ │ │ │ └── Agents.vue
│ │ │ ├── dashboard
│ │ │ │ ├── AllAssigneeDetails.vue
│ │ │ │ └── Subscription.vue
│ │ │ ├── dms
│ │ │ │ └── DocumentSignatureModal.vue
│ │ │ ├── forms
│ │ │ │ ├── AddItems.vue
│ │ │ │ ├── Approve.vue
│ │ │ │ ├── CheckDocument.vue
│ │ │ │ ├── CheckPhotos.vue
│ │ │ │ ├── DateDetails.vue
│ │ │ │ ├── DeputationForm.vue
│ │ │ │ ├── DeputationQuotation.vue
│ │ │ │ ├── DriverLicense.vue
│ │ │ │ ├── DvFromClient.vue
│ │ │ │ ├── Enclosure.vue
│ │ │ │ ├── ExecuteSummary.vue
│ │ │ │ ├── Forward.vue
│ │ │ │ ├── IncidentDetails.vue
│ │ │ │ ├── ItemHistoryModal.vue
│ │ │ │ ├── LossAssessmentSection.vue
│ │ │ │ ├── LossAssessmentTable.vue
│ │ │ │ ├── Medicaldatabulform.vue
│ │ │ │ ├── MedicalDataBulkForm.vue
│ │ │ │ ├── MedicalDataForm.vue
│ │ │ │ ├── PerformaForm.vue
│ │ │ │ ├── PoliceReport.vue
│ │ │ │ ├── PolicyDetails.vue
│ │ │ │ ├── RateWorkshopSurveyor.vue
│ │ │ │ ├── RegistrationForm.vue
│ │ │ │ ├── RevertToSurveyor.vue
│ │ │ │ ├── StatusReport.vue
│ │ │ │ ├── SurveyVisits.vue
│ │ │ │ ├── UploadDocument.vue
│ │ │ │ ├── UploadedPhotosGallery.vue
│ │ │ │ ├── UploadPhoto.vue
│ │ │ │ └── VehicleParticulars.vue
│ │ │ ├── kyc
│ │ │ │ ├── atoms
│ │ │ │ │ ├── AddressFields.vue
│ │ │ │ │ ├── DistrictSelect.vue
│ │ │ │ │ ├── LocalLevelSelect.vue
│ │ │ │ │ ├── LookupSelect.vue
│ │ │ │ │ ├── PolicyRiskRateFields.vue
│ │ │ │ │ ├── PropertyRateSelect.vue
│ │ │ │ │ └── RiskNatureSelect.vue
│ │ │ │ ├── molecules
│ │ │ │ │ └── KycStepper.vue
│ │ │ │ ├── steps
│ │ │ │ │ ├── StepCompanyDetails.vue
│ │ │ │ │ ├── StepDirectorsSignatories.vue
│ │ │ │ │ ├── StepFamilyDetails.vue
│ │ │ │ │ ├── StepPersonalDetails.vue
│ │ │ │ │ └── StepReview.vue
│ │ │ │ └── ClientKycWizard.vue
│ │ │ ├── policies
│ │ │ │ ├── data
│ │ │ │ │ ├── floating-property-data.json
│ │ │ │ │ ├── policyFormFields.js
│ │ │ │ │ ├── policyProductionFields.js
│ │ │ │ │ ├── property-form-fields.json
│ │ │ │ │ ├── propertyCalculation.json
│ │ │ │ │ ├── propertyInputs.json
│ │ │ │ │ ├── samplePropertyValues.json
│ │ │ │ │ ├── schedule4PolicyFields.js
│ │ │ │ │ └── schedule6Notes.js
│ │ │ │ ├── settings
│ │ │ │ ├── steps
│ │ │ │ │ ├── FloatingPropertyProductionForm.vue
│ │ │ │ │ ├── PolicyCustomerStep.vue
│ │ │ │ │ ├── PolicyInvoiceStep.vue
│ │ │ │ │ ├── PolicyProductionStep.vue
│ │ │ │ │ ├── PolicyPropertyTabs.vue
│ │ │ │ │ ├── PolicyRiskPremiumStep.vue
│ │ │ │ │ └── PolicyScheduleStep.vue
│ │ │ │ ├── CalculationForm.vue
│ │ │ │ ├── CalculationManagementTable.vue
│ │ │ │ ├── CalculationSettingTable.vue
│ │ │ │ ├── FormulaDefaultInput.vue
│ │ │ │ ├── FormulaForm.vue
│ │ │ │ ├── LookupFormula.vue
│ │ │ │ ├── MarineRates.vue
│ │ │ │ ├── Policy.vue
│ │ │ │ ├── PolicyDraftModal.vue
│ │ │ │ ├── PolicyFormFieldsEditor.vue
│ │ │ │ ├── PolicyManagement.vue
│ │ │ │ ├── PolicySettings.vue
│ │ │ │ ├── PolicyTableField.vue
│ │ │ │ ├── PolicyTableFieldBuilder.vue
│ │ │ │ ├── PolicyTableFieldEditor.vue
│ │ │ │ ├── Schedule4PolicyFieldsEditor.vue
│ │ │ │ ├── Schedule5QuestionnaireEditor.vue
│ │ │ │ ├── Schedule6NotesEditor.vue
│ │ │ │ ├── StandardFormula.vue
│ │ │ │ ├── WarrantiesManagement.vue
│ │ │ │ └── WarrantiesSetting.vue
│ │ │ ├── products
│ │ │ │ └── Products.vue
│ │ │ ├── pwa
│ │ │ ├── reports
│ │ │ │ ├── data
│ │ │ │ │ ├── assessmentSummary.js
│ │ │ │ │ ├── assessmentTableRows.js
│ │ │ │ │ ├── driverLicense.js
│ │ │ │ │ ├── enclosures.js
│ │ │ │ │ ├── incidentDetails.js
│ │ │ │ │ ├── invoicesReceived.js
│ │ │ │ │ ├── performaInvoice.js
│ │ │ │ │ ├── policyDetail.js
│ │ │ │ │ ├── quotationReceived.js
│ │ │ │ │ ├── surveyVisits.js
│ │ │ │ │ └── vehicleParticulars.js
│ │ │ │ ├── Annexes.vue
│ │ │ │ ├── BranchReport.vue
│ │ │ │ ├── CaseDetail.vue
│ │ │ │ ├── ClaimDuration.vue
│ │ │ │ ├── ClaimNoteDocument.vue
│ │ │ │ ├── CurrentReports.vue
│ │ │ │ ├── DvReport.vue
│ │ │ │ ├── DynamicSummaryReport.vue
│ │ │ │ ├── FinalSurveyReport.vue
│ │ │ │ ├── ItemsTable.vue
│ │ │ │ ├── LossAssessment.vue
│ │ │ │ ├── LossSettlement.vue
│ │ │ │ ├── LosswiseReport.vue
│ │ │ │ ├── ManufacturedYearReport.vue
│ │ │ │ ├── MedicalData.vue
│ │ │ │ ├── NoClaimFinalSurveyReport.vue
│ │ │ │ ├── NoClaimReportDocument.vue
│ │ │ │ ├── PlaceOfIncidentReport.vue
│ │ │ │ ├── PolicyDetailsTable.vue
│ │ │ │ ├── PreliminaryReportDocument.vue
│ │ │ │ ├── PreliminarySurveyReport.vue
│ │ │ │ ├── ReportCheckForm.vue
│ │ │ │ ├── ReportComment.vue
│ │ │ │ ├── ReportCommentPanel.vue
│ │ │ │ ├── ReportDocument.vue
│ │ │ │ ├── ReportField.vue
│ │ │ │ ├── reportFormatters.js
│ │ │ │ ├── ReportSection.vue
│ │ │ │ ├── ReportTable.vue
│ │ │ │ ├── UploadedPhotos.vue
│ │ │ │ ├── VehicleModelReport.vue
│ │ │ │ └── WorkshopSearch.vue
│ │ │ ├── support
│ │ │ │ └── SupportModal.vue
│ │ │ ├── survey
│ │ │ │ ├── SurveyCard.vue
│ │ │ │ └── SurveyForm.vue
│ │ │ ├── tables
│ │ │ │ ├── AccidentLevelFlag.vue
│ │ │ │ ├── ClaimReportStatus.vue
│ │ │ │ ├── Claims.vue
│ │ │ │ ├── ClaimStatus.vue
│ │ │ │ ├── DocumentLevelFlag.vue
│ │ │ │ ├── DvClient.vue
│ │ │ │ ├── MiscellaneousAnalyticsFlags.vue
│ │ │ │ ├── PolicyLevelFlag.vue
│ │ │ │ ├── RepairGarageFlag.vue
│ │ │ │ ├── SettledClaims.vue
│ │ │ │ ├── SurveyorDeputation.vue
│ │ │ │ └── SurveyorList.vue
│ │ │ ├── ui
│ │ │ │ ├── AppButton.vue
│ │ │ │ ├── AppCard.vue
│ │ │ │ ├── AppDatalistInput.vue
│ │ │ │ ├── AppForm.vue
│ │ │ │ ├── AppInput.vue
│ │ │ │ ├── AppSelect.vue
│ │ │ │ ├── AppTable.vue
│ │ │ │ ├── AppTeleport.vue
│ │ │ │ ├── KpiCard.vue
│ │ │ │ └── NepaliDatePicker.vue
│ │ │ └── underwriting
│ │ │ ├── helpers
│ │ │ │ ├── PremiumLine.vue
│ │ │ │ ├── ScheduleField.vue
│ │ │ │ └── ScheduleRow.vue
│ │ │ ├── templates
│ │ │ │ ├── data
│ │ │ │ ├── DigitBoxes.vue
│ │ │ │ ├── InsuranceRates.vue
│ │ │ │ ├── MarineInsuranceSchedule.vue
│ │ │ │ ├── MotorcycleInsuranceSchedule.vue
│ │ │ │ ├── Schedule4.vue
│ │ │ │ ├── Schedule5.vue
│ │ │ │ ├── Schedule6.vue
│ │ │ │ ├── Schedule7.vue
│ │ │ │ ├── Schedule7BasicDetails.vue
│ │ │ │ ├── Schedule7Property.vue
│ │ │ │ └── TaxInvoice.vue
│ │ │ └── FormattingSettings.vue
│ │ ├── composables
│ │ │ ├── accounting
│ │ │ │ └── useAccountingPermissions.js
│ │ │ ├── dms
│ │ │ │ ├── useDocumentComments.js
│ │ │ │ ├── useDocumentCrud.js
│ │ │ │ ├── useDocumentPermissions.js
│ │ │ │ ├── useDocuments.js
│ │ │ │ ├── useDocumentVersions.js
│ │ │ │ └── useDocumentWorkflow.js
│ │ │ ├── useCalculationSheet.js
│ │ │ ├── useDistricts.js
│ │ │ ├── usePdfBlobGenerator.js
│ │ │ ├── usePdfGenerator.js
│ │ │ ├── usePolicyCrud.js
│ │ │ ├── usePolicyFormBuilder.js
│ │ │ ├── usePolicyFormulaBuilder.js
│ │ │ ├── usePolicyLookups.js
│ │ │ ├── usePolicyProductionFields.js
│ │ │ ├── usePolicyPropertyTabs.js
│ │ │ ├── usePolicyRateRows.js
│ │ │ ├── usePolicyRiskRates.js
│ │ │ ├── usePolicySchedulePdf.js
│ │ │ ├── usePolicyScheduleSettings.js
│ │ │ ├── usePolicyTableFields.js
│ │ │ ├── usePolicyTemplates.js
│ │ │ ├── useReportData.js
│ │ │ ├── useServerPdfGenerator.js
│ │ │ ├── useSurveyorDashboard.js
│ │ │ └── useWorkshopData.js
│ │ ├── layouts
│ │ │ ├── AppLayout.vue
│ │ │ ├── AuthLayout.vue
│ │ │ ├── ModulesLayout.vue
│ │ │ ├── UnderwritingTemplateLayout.vue
│ │ │ └── UnderwritingWorkspace.vue
│ │ ├── lib
│ │ │ ├── axios.js
│ │ │ ├── bsToAd.js
│ │ │ ├── dexiedb.js
│ │ │ ├── formulaEval.js
│ │ │ ├── nepaliNumbers.js
│ │ │ ├── photoQueue.js
│ │ │ ├── policyUtils.js
│ │ │ ├── storage.js
│ │ │ └── validators.js
│ │ ├── router
│ │ │ ├── index.js
│ │ │ └── index.js.bak
│ │ ├── services
│ │ │ ├── dashboardTopLists.js
│ │ │ ├── gpsPermissionManager.js
│ │ │ ├── showClientDetails.js
│ │ │ └── supportService.js
│ │ ├── stores
│ │ │ ├── auth.js
│ │ │ ├── clientKyc.js
│ │ │ ├── counter.js
│ │ │ ├── siteSettings.js
│ │ │ ├── survey.js
│ │ │ ├── tabs.js
│ │ │ ├── theme.js
│ │ │ └── ui.js
│ │ ├── utils
│ │ │ └── dms.js
│ │ ├── views
│ │ │ ├── accounting
│ │ │ │ ├── AccountingDashboard.vue
│ │ │ │ ├── ChartOfAccount.vue
│ │ │ │ ├── SubTypes.vue
│ │ │ │ ├── TransactionCreate.vue
│ │ │ │ ├── TransactionIndex.vue
│ │ │ │ ├── TransactionTypes.vue
│ │ │ │ └── Vendor.vue
│ │ │ ├── auth
│ │ │ │ ├── ForgotPassword.vue
│ │ │ │ ├── Login.vue
│ │ │ │ ├── Register.vue
│ │ │ │ ├── RegistrationStatus.vue
│ │ │ │ └── ResetPassword.vue
│ │ │ ├── document-management
│ │ │ │ ├── FileRequests
│ │ │ │ │ ├── public
│ │ │ │ │ ├── FileRequestDetail.vue
│ │ │ │ │ ├── FileRequestForm.vue
│ │ │ │ │ └── FileRequestIndex.vue
│ │ │ │ ├── Workflow
│ │ │ │ │ ├── components
│ │ │ │ │ ├── MyWorkflowTasks.vue
│ │ │ │ │ ├── WorkflowIndex.vue
│ │ │ │ │ ├── WorkflowSetup.vue
│ │ │ │ │ ├── WorkflowSteps.vue
│ │ │ │ │ └── WorkflowTransitions.vue
│ │ │ │ ├── AllDocuments.vue
│ │ │ │ ├── ArchivedDocuments.vue
│ │ │ │ ├── AuditTrail.vue
│ │ │ │ ├── DeletedDocuments.vue
│ │ │ │ ├── DmsDashboard.vue
│ │ │ │ └── DocumentCategories.vue
│ │ │ ├── dv
│ │ │ │ └── Upload.vue
│ │ │ ├── GeneralClaims
│ │ │ │ ├── AddAutoPlus.vue
│ │ │ │ ├── AddKnockForKnock.vue
│ │ │ │ ├── AddNoClaim.vue
│ │ │ │ ├── AddSurvey.vue
│ │ │ │ ├── AutoPlus.vue
│ │ │ │ ├── AutoPlusReport.vue
│ │ │ │ ├── CheckReport.vue
│ │ │ │ ├── ClientFollowUp.vue
│ │ │ │ ├── CurrentClients.vue
│ │ │ │ ├── KnockForKnock.vue
│ │ │ │ ├── KnockForKnockReport.vue
│ │ │ │ ├── NoClaimReport.vue
│ │ │ │ ├── NoClaims.vue
│ │ │ │ ├── PreliminaryReport.vue
│ │ │ │ ├── Report.vue
│ │ │ │ └── SubmittedReports.vue
│ │ │ ├── kyc
│ │ │ │ ├── ClientKyc.vue
│ │ │ │ ├── ClientUnderwritingManage.vue
│ │ │ │ └── KycClientList.vue
│ │ │ ├── mobile
│ │ │ │ ├── CameraHome.vue
│ │ │ │ └── CameraReview.vue
│ │ │ ├── pms
│ │ │ │ ├── AdminTrading.vue
│ │ │ │ ├── EmbedFrame.vue
│ │ │ │ ├── StocksOfTheDay.vue
│ │ │ │ ├── TodayExitSignals.vue
│ │ │ │ └── VpocBuy.vue
│ │ │ ├── policy
│ │ │ │ ├── ClientPolicyManage.vue
│ │ │ │ ├── PolicyClientList.vue
│ │ │ │ └── PolicyList.vue
│ │ │ ├── public
│ │ │ │ ├── PrivacyPolicy.vue
│ │ │ │ ├── PublicUploadDocuments.vue
│ │ │ │ └── UploadDocument.vue
│ │ │ ├── support
│ │ │ │ └── ReportIssueView.vue
│ │ │ ├── surveys
│ │ │ │ ├── Create.vue
│ │ │ │ ├── Index.vue
│ │ │ │ └── Show.vue
│ │ │ ├── underwriting
│ │ │ │ ├── InsuranceRatesView.vue
│ │ │ │ ├── MotorcycleInsuranceScheduleView.vue
│ │ │ │ ├── ReinsuranceCalculation.vue
│ │ │ │ ├── ReinsuranceCalculationTab.vue
│ │ │ │ ├── ReinsuranceManagement.vue
│ │ │ │ ├── ReinsuranceSetting.vue
│ │ │ │ ├── Schedule4View.vue
│ │ │ │ ├── Schedule5View.vue
│ │ │ │ ├── Schedule6View.vue
│ │ │ │ └── TaxInvoiceView.vue
│ │ │ ├── AdminDashboard.vue
│ │ │ ├── AllAssigneeDetailView.vue
│ │ │ ├── BranchDetailView.vue
│ │ │ ├── ClaimNote.vue
│ │ │ ├── ClaimNoteList.vue
│ │ │ ├── Dashboard.vue
│ │ │ ├── ForwardedCases.vue
│ │ │ ├── LosswiseDetailView.vue
│ │ │ ├── ManufacturedYearDetailView.vue
│ │ │ ├── NotFound.vue
│ │ │ ├── PlaceOfIncidentDetailView.vue
│ │ │ ├── SurveyorDashboard.vue
│ │ │ ├── TableView.vue
│ │ │ └── VehicleModelDetailView.vue
│ │ ├── App.vue
│ │ └── main.js
│ ├── .env.production
│ ├── capacitor.config.json
│ ├── eslint.config.js
│ ├── exceljs
│ ├── index.html
│ ├── jsconfig.json
│ ├── package-lock.json
│ ├── package.json
│ ├── README.md
│ └── vite.config.js
├── package-lock.json
├── package.json
└── project_structure.md

```

```

---

## Authentication — Dual Strategy

|           | Web Browser             | Mobile (Capacitor)                        |
| --------- | ----------------------- | ----------------------------------------- |
| Method    | Sanctum HttpOnly cookie | Sanctum Bearer token                      |
| Storage   | Cookie (JS can't read)  | Capacitor Preferences (Keychain/Keystore) |
| XSS safe  | ✅                      | ✅                                        |
| CSRF safe | ✅ Sanctum handles      | ✅ N/A for tokens                         |

### Why dual strategy?

- Cookies don't work in Capacitor native apps
- localStorage is unsafe (XSS can steal tokens)
- Same domain makes cookie auth possible for web

### Auth Flow — Web

1. `GET /sanctum/csrf-cookie` → sets XSRF cookie
2. `POST /api/login` → sets HttpOnly session cookie
3. All subsequent requests send cookie automatically (`withCredentials: true`)

### Auth Flow — Mobile

1. `POST /api/login` → returns `{ token, user }`
2. Token saved to Capacitor Preferences (Keychain/Keystore)
3. Axios interceptor reads token and attaches `Authorization: Bearer {token}`

### Key Files

**`src/lib/storage.js`**

```js
import { Preferences } from "@capacitor/preferences";
import { Capacitor } from "@capacitor/core";

const isNative = Capacitor.isNativePlatform();

export const storage = {
  async set(key, value) {
    if (isNative) await Preferences.set({ key, value });
  },
  async get(key) {
    if (isNative) {
      const { value } = await Preferences.get({ key });
      return value;
    }
    return null;
  },
  async remove(key) {
    if (isNative) await Preferences.remove({ key });
  },
};
```

**`src/lib/axios.js`**

```js
import axios from "axios";
import { Capacitor } from "@capacitor/core";
import { storage } from "./storage";

const isNative = Capacitor.isNativePlatform();

const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL,
  withCredentials: !isNative,
});

api.interceptors.request.use(async (config) => {
  if (isNative) {
    const token = await storage.get("token");
    if (token) config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

api.interceptors.response.use(
  (res) => res,
  (err) => {
    if (err.response?.status === 401) window.location.href = "/login";
    return Promise.reject(err);
  },
);

export default api;
```

**`src/stores/auth.js` — login()**

```js
async function login(credentials) {
  if (!isNative) {
    await axios.get(`${import.meta.env.VITE_APP_URL}/sanctum/csrf-cookie`, {
      withCredentials: true,
    });
  }
  const res = await api.post("/login", credentials);
  if (isNative && res.data.token) {
    await storage.set("token", res.data.token);
    token.value = res.data.token;
  }
  user.value = res.data.user;
}
```

---

## API Routes

```
POST   /api/register              → AuthController@register      public
POST   /api/login                 → AuthController@login         public
POST   /api/logout                → AuthController@logout        auth:sanctum
GET    /api/user                  → returns auth user            auth:sanctum

GET    /api/surveys               → SurveyController@index       auth:sanctum
POST   /api/surveys               → SurveyController@store       auth:sanctum
GET    /api/surveys/{id}          → SurveyController@show        auth:sanctum
PUT    /api/surveys/{id}          → SurveyController@update      auth:sanctum
DELETE /api/surveys/{id}          → SurveyController@destroy     auth:sanctum
```

---

## Environment Variables

### `survey-api/.env`

```env
APP_NAME=SurveyApp
APP_ENV=production
APP_URL=https://yourapp.com
APP_KEY=base64:...
APP_DEBUG=false

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=generic-survey
DB_USERNAME=survey
DB_PASSWORD=yourpassword
```

### `survey-frontend/.env`

```env
VITE_API_URL=http://localhost:8000/api
VITE_APP_URL=http://localhost:8000
VITE_APP_NAME=SurveyApp
```

### `survey-frontend/.env.production`

```env
VITE_API_URL=https://yourapp.com/api
VITE_APP_URL=https://yourapp.com
VITE_APP_NAME=SurveyApp
```

---

## CORS — `config/cors.php`

```php
'allowed_origins' => [
    'http://localhost:5173',    // Vue dev server
    'https://yourapp.com',      // production
    'capacitor://localhost',    // Capacitor iOS
    'http://localhost',         // Capacitor Android
],
'supports_credentials' => true,
```

---

## Database — Migration Rules

**NEVER edit DB manually. ALWAYS use migrations.**

```bash
php artisan make:migration create_surveys_table     # new table
php artisan make:migration add_status_to_surveys    # add column
php artisan migrate                                 # run locally
php artisan migrate --force                         # run on server (skips confirmation)
php artisan migrate:rollback                        # undo last batch
php artisan migrate:status                          # check state
```

---

## Server — CloudPanel Setup

### Structure on Server

```
/home/survey/
├── survey/                              # git repo (cloned here)
│   ├── survey-api/                      # Laravel
│   └── survey-frontend/                 # Vue source
├── htdocs/
│   └── survey.volcussoft.com/           # Vue dist — webroot
└── logs/
```

### Nginx Config

**File:** `/etc/nginx/sites-enabled/survey.volcussoft.com.conf`

```nginx
server {
  listen 80;
  listen [::]:80;
  listen 443 quic;
  listen 443 ssl;
  listen [::]:443 quic;
  listen [::]:443 ssl;
  http2 on;
  http3 off;
  ssl_certificate_key /etc/nginx/ssl-certificates/survey.volcussoft.com.key;
  ssl_certificate /etc/nginx/ssl-certificates/survey.volcussoft.com.crt;
  server_name survey.volcussoft.com;
  root /home/survey/htdocs/survey.volcussoft.com;
  access_log /home/survey/logs/nginx/access.log main;
  error_log /home/survey/logs/nginx/error.log;

  if ($scheme != "https") {
    rewrite ^ https://$host$request_uri permanent;
  }
  location ~ /.well-known {
    auth_basic off;
    allow all;
  }
  location / {
    proxy_pass http://127.0.0.1:8080;
    proxy_set_header Host $host;
    proxy_set_header X-Forwarded-Host $host;
    proxy_set_header X-Real-IP $remote_addr;
    proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    proxy_hide_header X-Varnish;
    proxy_redirect off;
    proxy_max_temp_file_size 0;
    proxy_connect_timeout      720;
    proxy_send_timeout         720;
    proxy_read_timeout         720;
    proxy_buffer_size          128k;
    proxy_buffers              4 256k;
    proxy_busy_buffers_size    256k;
    proxy_temp_file_write_size 256k;
  }
  location ~* ^.+\.(css|js|jpg|jpeg|gif|png|ico|gz|svg|svgz|ttf|otf|woff|woff2|eot|mp4|ogg|ogv|webm|webp|zip|swf|map|mjs)$ {
    add_header Access-Control-Allow-Origin "*";
    expires max;
    access_log off;
  }
  location ~ /\.(ht|svn|git) {
    deny all;
  }
}

server {
  listen 8080;
  listen [::]:8080;
  server_name survey.volcussoft.com;
  root /home/survey/htdocs/survey.volcussoft.com;
  include /etc/nginx/global_settings;
  index index.html;

  # Laravel API
  # ^~ beats all regex — include fastcgi_params FIRST then override SCRIPT_NAME
  location ^~ /api/ {
    include fastcgi_params;
    fastcgi_pass 127.0.0.1:20005;
    fastcgi_param SCRIPT_FILENAME /home/survey/survey/survey-api/public/index.php;
    fastcgi_param SCRIPT_NAME     /index.php;
    fastcgi_param REQUEST_URI     $request_uri;
    fastcgi_param DOCUMENT_ROOT   /home/survey/survey/survey-api/public;
    fastcgi_intercept_errors on;
    fastcgi_param HTTPS "on";
    fastcgi_read_timeout 3600;
    fastcgi_send_timeout 3600;
  }

  # Vue SPA — serve index.html for all routes (client-side routing)
  location / {
    try_files $uri $uri/ /index.html;
  }

  location ~ /\.(ht|svn|git) {
    deny all;
  }
}
```

### Nginx Notes

- **Port `20005`** — CloudPanel PHP-FPM port, assigned per site
- **`include fastcgi_params` must come FIRST** — otherwise it overrides `SCRIPT_NAME` and Laravel can't route
- **`^~` modifier** — prevents `/api/*` from falling through to Vue SPA handler
- **`try_files /index.html`** — required for Vue Router page refresh to work

---

## Deployment — `deploys.sh`

```bash
#!/usr/bin/env bash
set -e

SERVER_USER="survey"
SERVER_IP="147.79.70.182"
SERVER_REPO="/home/survey/survey"
SERVER_WEB="/home/survey/htdocs/survey.volcussoft.com"
FRONTEND_DIR="./survey-frontend"

GREEN='\033[0;32m'; CYAN='\033[0;36m'; RED='\033[0;31m'; NC='\033[0m'
step() { echo -e "\n${CYAN}▶ $1${NC}"; }
ok()   { echo -e "${GREEN}✔ $1${NC}"; }
fail() { echo -e "${RED}✘ $1${NC}"; exit 1; }

step "Git — committing & pushing"
BRANCH=$(git rev-parse --abbrev-ref HEAD)
read -rp "  Commit message: " MSG
[[ -z "$MSG" ]] && fail "Commit message cannot be empty"
git add .
git commit -m "$MSG" || echo "  Nothing new to commit"
git push origin "$BRANCH"
ok "Pushed to origin/$BRANCH"

step "Building Vue frontend"
cd "$FRONTEND_DIR"
npm run build
cd ..
ok "Build complete"

step "Deploying frontend"
rsync -avz --delete --exclude='.env' \
  "$FRONTEND_DIR/dist/" \
  "$SERVER_USER@$SERVER_IP:$SERVER_WEB/"
ok "Frontend deployed"

step "Deploying backend"
ssh "$SERVER_USER@$SERVER_IP" bash <<EOF
  set -e
  cd $SERVER_REPO
  git pull origin $BRANCH
  cd survey-api
  composer install --no-dev --optimize-autoloader -q
  php artisan migrate --force
  php artisan config:cache
  php artisan route:cache
EOF
ok "Backend deployed"

echo -e "\n${GREEN}━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo -e "  ✔  Deploy complete → survey.volcussoft.com"
echo -e "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━${NC}\n"
```

---

## Development Commands

### Laravel

```bash
php artisan serve                    # dev server :8000
php artisan make:model Survey -mcr   # model + migration + controller
php artisan make:migration ...       # new migration
php artisan migrate                  # run migrations
php artisan migrate:rollback         # undo last
php artisan migrate:status           # check state
php artisan make:resource ...        # API resource
php artisan route:list               # list routes
php artisan config:cache             # cache config (production)
php artisan route:cache              # cache routes (production)
```

### Vue / Frontend

```bash
npm run dev          # Vite dev server :5173
npm run build        # build to dist/
npm run lint         # ESLint
npx cap sync         # sync dist/ to Capacitor
npx cap open android # open Android Studio
npx cap open ios     # open Xcode (Mac only)
```

---

## Capacitor Mobile Build

```bash
npm run build
npx cap sync
npx cap open android   # or ios
```

- **Dev**: set `server.url` in `capacitor.config.json` to local IP
- **Production**: remove `server` block — uses `dist/` files

---

## Build Status

- [x] Laravel 12 + MySQL + Sanctum
- [x] Vue 3 + Tailwind v4 + Pinia + Vue Router
- [x] Axios — dual auth (cookie web / token mobile)
- [x] Capacitor + SecureStorage
- [x] Monorepo on GitHub (Sumanshrestha77/survey)
- [x] Server deployed on CloudPanel
- [x] Nginx configured — API + SPA routing working
- [x] SSL via Cloudflare
- [x] `deploys.sh` — one command deploy

---

## Notification System

- Database notifications for assigned surveyors
- Queued email when a claim is assigned
- `GET /api/notifications` returns unread count and latest items
- `POST /api/notifications/{id}/read` marks one read
- Bell dropdown is in `survey-frontend/src/layouts/AppLayout.vue`
- Clicking a notification opens `/general-claims?client_id=...`

<!-- Updated ReportDocument.vue with ReportComment integration -->
<template>
    <div v-if="showActions && !isCheckReport"
        class="pointer-events-none fixed bottom-20 sm:bottom-5 right-4 sm:right-5 z-50 flex flex-col items-end gap-2">
        <div
            class="pointer-events-auto hidden sm:block w-[205px] overflow-hidden rounded-xl border border-gray-200 bg-white/95 shadow-md">
            <div class="px-4 pt-3 text-[10px] font-semibold uppercase tracking-wider text-gray-500">Quick links</div>
            <div class="px-4 pb-3 pt-1 text-[11px] leading-5">
                <a v-for="item in quickLinks" :key="item.href" href="" class="block text-indigo-700 hover:underline"
                    @click.prevent="scrollTo(item.href)">{{ item.label }}</a>
            </div>
        </div>
        <AppButton class="sm:hidden" variant="secondary" size="sm"
            custom-class="report-action-btn pointer-events-auto shadow-lg" @click="showQuickLinks = !showQuickLinks">
            <Link2 class="report-action-icon w-4 h-4" />
        </AppButton>
        <div v-if="showQuickLinks"
            class="pointer-events-auto w-full overflow-hidden text-right  rounded-xl border border-gray-200 bg-white/95 shadow-md">
            <div class="px-4 pt-3 text-[10px] font-semibold uppercase tracking-wider text-gray-500">Quick links</div>
            <div class="px-4 pb-3 pt-1 text-[11px] leading-5">
                <a v-for="item in quickLinks" :key="item.href" href=""
                    class="block text-right text-indigo-700 hover:underline" @click.prevent="scrollTo(item.href)">{{
                        item.label }}</a>
            </div>
        </div>
        <AppButton variant="primary" color="indigo" size="md" :loading="isGeneratingReport"
            custom-class="report-action-btn pointer-events-auto shadow-lg" @click="downloadPDF">
            <span class="report-action-label" v-if="!isGeneratingReport">Download PDF Report</span>
            <span class="report-action-label" v-else>Downloading...</span>
            <Download class="report-action-icon w-4 h-4" />
        </AppButton>

        <AppButton variant="warning" color="yellow" size="md" :loading="isGeneratingAnnex"
            custom-class="report-action-btn pointer-events-auto shadow-lg" @click="downloadAnnexPDF">
            <span class="report-action-label" v-if="!isGeneratingAnnex">Download PDF Annex</span>
            <span class="report-action-label" v-else>Downloading...</span>
            <Download class="report-action-icon w-4 h-4" />
        </AppButton>

        <AppButton variant="outline" color="red" size="md" :loading="isGeneratingPhoto"
            custom-class="report-action-btn pointer-events-auto shadow-lg" @click="downloadPhotoPDF">
            <span class="report-action-label" v-if="!isGeneratingPhoto">Download PDF Photos</span>
            <span class="report-action-label" v-else>Downloading...</span>
            <Download class="report-action-icon w-4 h-4" />
        </AppButton>

        <AppButton v-if="!isAlreadySubmitted" variant="success" color="green" size="md" :loading="isSubmitting"
            custom-class="report-action-btn pointer-events-auto shadow-lg" @click="showSubmitModal = true">
            <span class="report-action-label" v-if="!isSubmitting">Submit Report</span>
            <span class="report-action-label" v-else>Submitting...</span>
            <span class="report-action-icon" aria-hidden="true">✓</span>
        </AppButton>
    </div>

    <div ref="mainReportContainer" id="report-to-print"
        :class="['report-document', { 'check-report-mode': isCheckReport }]">
        <section id="report-front-page"
            :class="['report-page report-cover-page pt-0 px-0 pb-0 text-gray-900 scroll-mt-24', { 'full-width': isCheckReport }]">
            <div class="report-cover-inner border-2 border-gray-700 relative"
                style="display: flex; flex-direction: column;">

                <!-- TOP GROUP -->
                <div class="cover-top-group" style="text-align: center; padding-top: 2rem;">
                    <div class="cover-title-block">
                        <p class="cover-title-main">
                            FINAL SURVEY REPORT<br>
                            <span class="cover-title-of">OF</span><br>
                            VEHICLE LOSS
                        </p>
                    </div>
                    <p class="cover-confidential" style="margin-top: 1rem;">
                        PRIVATE <span class="cover-amp">&amp;</span> CONFIDENTIAL
                    </p>
                </div>

                <!-- MID GROUP -->
                <div class="cover-mid-group" style="text-align: center;">
                    <div class="cover-info-block" style="margin-bottom: 1.5rem;">
                        <div class="cover-section-label">INSURER</div>
                        <p class="cover-section-value">
                            <strong>{{ reportMeta.insurerName }}</strong><br>
                            {{ reportMeta.insurerAddress }}
                        </p>
                    </div>

                    <div class="cover-info-block" style="margin-bottom: 0.75rem;">
                        <div class="cover-section-label">INSURED</div>
                        <p class="cover-section-value">
                            <strong>{{ client?.c_name || '—' }}</strong>
                        </p>
                    </div>

                    <div class="cover-info-block" style="margin-bottom: 1.5rem;">
                        <div class="cover-section-label">AC</div>
                        <p class="cover-section-value">
                            <strong>{{ displayAcValue(vehicle?.ac) }}</strong>
                        </p>
                    </div>

                    <div class="cover-info-block">
                        <div class="cover-section-label">SUBMITTED BY</div>
                        <p class="cover-section-value">
                            <strong>{{ reportMeta.submittedBy }}</strong><br>
                            {{ reportMeta.submittedByOrg }}<br>
                            {{ reportMeta.surveyorLine }}
                        </p>
                    </div>
                </div>

                <!-- BOTTOM GROUP -->
                <div class="cover-bottom-group" style="text-align: center; padding-bottom: 2rem;">
                    <p class="cover-date">{{ reportMeta.dateLabel }}</p>
                </div>

                <!-- BRAND LOGO / DIGITAL STAMP -->
                <div class="report-cover-brand">
                    <img v-if="brandLogo && !isDefaultLogo" :src="brandLogo" alt="logo" class="report-cover-logo" />
                </div>
            </div>
        </section>

        <section :class="['report-page page-break-start text-gray-900 font-serif', { 'full-width': isCheckReport }]">
            <div class="flex justify-between mt-12">
                <div>
                    <h3 class="text-sm">To,</h3>
                    <p class="text-sm font-semibold whitespace-nowrap">{{ claim.insurer }}</p>
                    <p class="text-sm whitespace-nowrap">{{ claim?.address ?? '' }}</p>
                </div>
                <div class="text-right">
                    <p class="text-sm whitespace-nowrap">Date: {{
                        formatDate(client?.deputation_quotation?.deputation_date) }}</p>
                </div>
            </div>
            <div class="mt-1 flex items-center justify-between w-full text-sm">
                <span class="font-semibold whitespace-nowrap">Subject: Final Survey Report of Vehicle Loss</span>
            </div>
            <div class="mt-1 font-semibold text-sm">Dear Sir/Madam,</div>
            <p class="mt-1 text-sm">In accordance with your request, I duly conducted the survey of the aforementioned
                vehicle. I am now submitting the survey report and the accompanying documents.</p>

            <PolicyDetailsTable :client="client" :policy="policy" :claim="claim" :vehicle="vehicle"
                :comments="comments['policy-details'] || []" :panel-mode="panelMode('policy-details')"
                :current-user-id="auth.user?.id" :comment-count="commentCount('policy-details')"
                :hide-buttons="effectiveIsDownloading" :show-edit-button="showSectionActions"
                @openAdd="openAdd('policy-details')" @openView="openView('policy-details')"
                @edit="openEditor('policy-details')" @closePanel="closePanel('policy-details')"
                @saveComment="(txt) => saveComment('policy-details', txt)"
                @updateComment="(d) => updateComment('policy-details', d)"
                @deleteComment="(id) => deleteComment('policy-details', id)" />


            <div class="table-section mt-2">
                <div class="text-sm font-semibold underline flex items-center justify-between w-full">
                    <span class="whitespace-nowrap">ASSESSMENT SUMMARY</span>
                    <div class="flex items-center gap-2 no-print">
                        <AppButton v-if="showSectionActions" variant="secondary" size="xs"
                            @click="openEditor('assessment-summary')">
                            <Pencil class="w-3.5 h-3.5 mr-1" />
                            Edit
                        </AppButton>
                        <ReportComment section-id="assessment-summary" :claim-id="claim.id"
                            :comment-count="commentCount('assessment-summary')" :hide-buttons="effectiveIsDownloading"
                            @toggle-add="openAdd" @toggle-view="openView" />
                    </div>
                </div>
                <ReportCommentPanel :mode="panelMode('assessment-summary')"
                    :comments="comments['assessment-summary'] || []" :current-user-id="auth.user?.id"
                    :claim-id="claim.id" @close="closePanel('assessment-summary')"
                    @save="(txt) => saveComment('assessment-summary', txt)"
                    @update="(d) => updateComment('assessment-summary', d)"
                    @delete="(id) => deleteComment('assessment-summary', id)" />
                <div class="mt-1">
                    <ReportTable :headers="assessmentSummaryRows.headers" :rows="assessmentSummaryRows.rows"
                        :column-widths="['40px', '1fr', '1fr', '1fr']" />
                </div>
            </div>

            <div class="table-section mt-2">
                <div class="text-sm font-semibold underline flex items-center justify-between w-full">
                    <span>ENCLOSURES</span>
                    <div class="flex items-center gap-2 no-print">
                        <AppButton v-if="showSectionActions" variant="secondary" size="xs"
                            @click="openEditor('enclosures')">
                            <Pencil class="w-3.5 h-3.5 mr-1" />
                            Edit
                        </AppButton>
                        <ReportComment section-id="enclosures" :claim-id="claim.id"
                            :comment-count="commentCount('enclosures')" :hide-buttons="effectiveIsDownloading"
                            @toggle-add="openAdd" @toggle-view="openView" />
                    </div>
                </div>
                <ReportCommentPanel :mode="panelMode('enclosures')" :comments="comments['enclosures'] || []"
                    :current-user-id="auth.user?.id" :claim-id="claim.id" @close="closePanel('enclosures')"
                    @save="(txt) => saveComment('enclosures', txt)" @update="(d) => updateComment('enclosures', d)"
                    @delete="(id) => deleteComment('enclosures', id)" />
                <div class="mt-1">
                    <p class="text-sm font-semibold">*Excluding Policy Excess Deduction*</p>
                    <div class="flex justify-around gap-2">
                        <div class="table-left">
                            <ReportTable :headers="enclosuresData.leftTable.headers"
                                :rows="enclosuresData.leftTable.rows" :column-widths="['40px', '1fr', '60px']" />
                        </div>
                        <div class="table-right">
                            <ReportTable :headers="enclosuresData.rightTable.headers"
                                :rows="enclosuresData.rightTable.rows" :column-widths="['40px', '1fr', '60px']" />
                        </div>
                    </div>
                </div>
            </div>

            <div class="table-section mt-2">
                <div class="text-sm font-semibold underline flex items-center justify-between w-full">
                    <span class="whitespace-nowrap">EXECUTIVE SUMMARY</span>
                    <div class="flex items-center gap-2 no-print">
                        <AppButton v-if="showSectionActions" variant="secondary" size="xs"
                            @click="openEditor('executive-summary')">
                            <Pencil class="w-3.5 h-3.5 mr-1" />
                            Edit
                        </AppButton>
                        <ReportComment section-id="executive-summary" :claim-id="claim.id"
                            :comment-count="commentCount('executive-summary')" :hide-buttons="effectiveIsDownloading"
                            @toggle-add="openAdd" @toggle-view="openView" />
                    </div>
                </div>
                <ReportCommentPanel :mode="panelMode('executive-summary')"
                    :comments="comments['executive-summary'] || []" :current-user-id="auth.user?.id"
                    :claim-id="claim.id" @close="closePanel('executive-summary')"
                    @save="(txt) => saveComment('executive-summary', txt)"
                    @update="(d) => updateComment('executive-summary', d)"
                    @delete="(id) => deleteComment('executive-summary', id)" />
                <div class="mt-1 bg-gray-100 p-2 text-sm border border-gray-300">
                    {{ claim?.executive_summary?.remarks || 'No executive summary available' }}
                </div>
            </div>

            <div class="table-section mt-12">
                <div class="flex flex-col items-end">
                    <template v-if="reportMeta.digitalSignature">
                        <img :src="reportMeta.digitalSignature" alt="Signature"
                            style="height: 50px; width: auto; object-fit: contain;" />
                    </template>
                    <p>................................</p>
                    <p class="text-sm font-semibold whitespace-nowrap mt-1">With Best Regards,</p>
                    <p class="text-sm font-semibold whitespace-nowrap">{{ reportMeta.submittedBy }}</p>
                </div>
            </div>
        </section>

        <section id="report-policy-summary" class="report-page page-break-start text-gray-900 font-serif scroll-mt-24">
            <div class="flex items-center justify-between w-full">
                <h3 class="text-sm font-semibold whitespace-nowrap">1. FINAL MOTOR SURVEY REPORT</h3>
                <ReportComment section-id="motor-survey" :claim-id="claim.id"
                    :comment-count="commentCount('motor-survey')" :hide-buttons="effectiveIsDownloading"
                    @toggle-add="openAdd" @toggle-view="openView" class="no-print" />
            </div>
            <ReportCommentPanel :mode="panelMode('motor-survey')" :comments="comments['motor-survey'] || []"
                :current-user-id="auth.user?.id" :claim-id="claim.id" @close="closePanel('motor-survey')"
                @save="(txt) => saveComment('motor-survey', txt)" @update="(d) => updateComment('motor-survey', d)"
                @delete="(id) => deleteComment('motor-survey', id)" />
            <p class="text-sm">This report is issued by the licensed surveyor without prejudice in respect of cause,
                nature and extent of loss / damage and strictly subject to the terms and conditions of the insurance
                policy.</p>

            <PolicyDetailsTable :client="client" :policy="policy" :claim="claim" :vehicle="vehicle"
                :hide-buttons="effectiveIsDownloading" :show-edit-button="showSectionActions"
                @edit="openEditor('policy-details')" />

            <div id="report-vehicle-driver" class="table-section mt-4 scroll-mt-24">
                <div class="text-sm font-semibold underline flex items-center justify-between w-full">
                    <span class="whitespace-nowrap">1.2. VEHICLE PARTICULARS</span>
                    <div class="flex items-center gap-2 no-print">
                        <AppButton v-if="showSectionActions" variant="secondary" size="xs"
                            @click="openEditor('vehicle-particulars')">
                            <Pencil class="w-3.5 h-3.5 mr-1" />
                            Edit
                        </AppButton>
                        <ReportComment section-id="vehicle-particulars" :claim-id="claim.id"
                            :comment-count="commentCount('vehicle-particulars')" :hide-buttons="effectiveIsDownloading"
                            @toggle-add="openAdd" @toggle-view="openView" />
                    </div>
                </div>
                <ReportCommentPanel :mode="panelMode('vehicle-particulars')"
                    :comments="comments['vehicle-particulars'] || []" :current-user-id="auth.user?.id"
                    :claim-id="claim.id" @close="closePanel('vehicle-particulars')"
                    @save="(txt) => saveComment('vehicle-particulars', txt)"
                    @update="(d) => updateComment('vehicle-particulars', d)"
                    @delete="(id) => deleteComment('vehicle-particulars', id)" />
                <div class="mt-1">
                    <ReportTable :headers="vehicleParticularsData.headers" :rows="vehicleParticularsData.rows"
                        :column-widths="['185px', '1fr', '1fr']" />
                </div>
            </div>

            <div id="report-quotation-bill" class="table-section mt-4 scroll-mt-24">
                <div class="text-sm font-semibold underline flex items-center justify-between w-full">
                    <span class="whitespace-nowrap">1.3. DRIVER AND DRIVING LICENSE</span>
                    <div class="flex items-center gap-2 no-print">
                        <AppButton v-if="showSectionActions" variant="secondary" size="xs"
                            @click="openEditor('driver-license')">
                            <Pencil class="w-3.5 h-3.5 mr-1" />
                            Edit
                        </AppButton>
                        <ReportComment section-id="driver-license" :claim-id="claim.id"
                            :comment-count="commentCount('driver-license')" :hide-buttons="effectiveIsDownloading"
                            @toggle-add="openAdd" @toggle-view="openView" />
                    </div>
                </div>
                <ReportCommentPanel :mode="panelMode('driver-license')" :comments="comments['driver-license'] || []"
                    :current-user-id="auth.user?.id" :claim-id="claim.id" @close="closePanel('driver-license')"
                    @save="(txt) => saveComment('driver-license', txt)"
                    @update="(d) => updateComment('driver-license', d)"
                    @delete="(id) => deleteComment('driver-license', id)" />
                <div class="mt-1">
                    <ReportTable :headers="driverLicenseData.headers" :rows="driverLicenseData.rows"
                        :column-widths="['185px', '1fr', '1fr']" />
                </div>
                <p class="text-sm mt-4">{{ client?.uploaded_documents?.length || 0 }} pictures Attached Here with in
                    Annex</p>
            </div>
        </section>

        <section id="report-survey-incident" class="report-page text-gray-900 font-serif scroll-mt-24">
            <div class="table-section">
                <div class="text-sm font-semibold underline flex items-center justify-between w-full">
                    <span class="whitespace-nowrap">1.4. SURVEY</span>
                    <ReportComment class="no-print" section-id="survey" :claim-id="claim.id"
                        :comment-count="commentCount('survey')" :hide-buttons="effectiveIsDownloading"
                        @toggle-add="openAdd" @toggle-view="openView" />
                </div>
                <ReportCommentPanel :mode="panelMode('survey')" :comments="comments['survey'] || []"
                    :current-user-id="auth.user?.id" :claim-id="claim.id" @close="closePanel('survey')"
                    @save="(txt) => saveComment('survey', txt)" @update="(d) => updateComment('survey', d)"
                    @delete="(id) => deleteComment('survey', id)" />
                <div class="mt-1">
                    <ReportTable :rows="incidentData.topDetail" />
                </div>
            </div>

            <div class="table-section mt-4">
                <div class="text-sm font-semibold underline flex items-center justify-between w-full">
                    <span class="whitespace-nowrap">1.5. INCIDENT DETAILS</span>
                    <div class="flex items-center gap-2 no-print">
                        <AppButton v-if="showSectionActions" variant="secondary" size="xs"
                            @click="openEditor('incident-details')">
                            <Pencil class="w-3.5 h-3.5 mr-1" />
                            Edit
                        </AppButton>
                        <ReportComment section-id="incident-details" :claim-id="claim.id"
                            :comment-count="commentCount('incident-details')" :hide-buttons="effectiveIsDownloading"
                            @toggle-add="openAdd" @toggle-view="openView" />
                    </div>
                </div>
                <ReportCommentPanel :mode="panelMode('incident-details')" :comments="comments['incident-details'] || []"
                    :current-user-id="auth.user?.id" :claim-id="claim.id" @close="closePanel('incident-details')"
                    @save="(txt) => saveComment('incident-details', txt)"
                    @update="(d) => updateComment('incident-details', d)"
                    @delete="(id) => deleteComment('incident-details', id)" />
                <div class="mt-1">
                    <ReportTable :rows="incidentData.bottomDetail" />
                </div>
                <div class="mt-1">
                    <p class="text-sm">Based on the following, we confirmed the cause of loss:</p>
                    <ul class="text-sm list-disc list-inside">
                        <li>Statement given by the representative of the insured party</li>
                        <li>Enquiries made from the insured party</li>
                        <li>Nature of damaged items observed</li>
                    </ul>
                </div>
            </div>

            <div class="table-section mt-4">
                <template v-if="isBoth">
                    <div class="text-sm font-semibold underline flex items-center justify-between w-full">
                        <span class="whitespace-nowrap">1.6. SURVEY DESCRIPTION (OD)</span>
                        <div class="flex items-center gap-2 no-print">
                            <AppButton v-if="showSectionActions" variant="secondary" size="xs"
                                @click="openEditor('survey-description')">
                                <Pencil class="w-3.5 h-3.5 mr-1" />
                                Edit
                            </AppButton>
                            <ReportComment section-id="survey-description-od" :claim-id="claim.id"
                                :comment-count="commentCount('survey-description-od')"
                                :hide-buttons="effectiveIsDownloading" @toggle-add="openAdd" @toggle-view="openView" />
                        </div>
                    </div>
                    <ReportCommentPanel :mode="panelMode('survey-description-od')"
                        :comments="comments['survey-description-od'] || []" :current-user-id="auth.user?.id"
                        :claim-id="claim.id" @close="closePanel('survey-description-od')"
                        @save="(txt) => saveComment('survey-description-od', txt)"
                        @update="(d) => updateComment('survey-description-od', d)"
                        @delete="(id) => deleteComment('survey-description-od', id)" />
                    <ReportTable :headers="surveyVisitsData.odTable.headers" :rows="surveyVisitsData.odTable.rows"
                        :column-widths="['140px', '1fr', '1fr', '1fr', '1fr', '1fr', '1fr']" />
                    <div class="text-sm font-semibold underline mt-2 flex items-center justify-between w-full">
                        <span class="whitespace-nowrap">SURVEY OF DESCRIPTION (TP)</span>
                        <div class="flex items-center gap-2 no-print">
                            <AppButton v-if="showSectionActions" variant="secondary" size="xs"
                                @click="openEditor('survey-description')">
                                <Pencil class="w-3.5 h-3.5 mr-1" />
                                Edit
                            </AppButton>
                            <ReportComment section-id="survey-description-tp" :claim-id="claim.id"
                                :comment-count="commentCount('survey-description-tp')"
                                :hide-buttons="effectiveIsDownloading" @toggle-add="openAdd" @toggle-view="openView" />
                        </div>
                    </div>
                    <ReportCommentPanel :mode="panelMode('survey-description-tp')"
                        :comments="comments['survey-description-tp'] || []" :current-user-id="auth.user?.id"
                        :claim-id="claim.id" @close="closePanel('survey-description-tp')"
                        @save="(txt) => saveComment('survey-description-tp', txt)"
                        @update="(d) => updateComment('survey-description-tp', d)"
                        @delete="(id) => deleteComment('survey-description-tp', id)" />
                    <ReportTable :headers="surveyVisitsData.tpTable.headers" :rows="surveyVisitsData.tpTable.rows"
                        :column-widths="['140px', '1fr', '1fr', '1fr', '1fr', '1fr', '1fr']" />
                </template>
                <template v-else>
                    <div class="text-sm font-semibold underline flex items-center justify-between w-full">
                        <span class="whitespace-nowrap">1.6. SURVEY DESCRIPTION</span>
                        <div class="flex items-center gap-2 no-print">
                            <AppButton v-if="showSectionActions" variant="secondary" size="xs"
                                @click="openEditor('survey-description')">
                                <Pencil class="w-3.5 h-3.5 mr-1" />
                                Edit
                            </AppButton>
                            <ReportComment section-id="survey-description" :claim-id="claim.id"
                                :comment-count="commentCount('survey-description')"
                                :hide-buttons="effectiveIsDownloading" @toggle-add="openAdd" @toggle-view="openView" />
                        </div>
                    </div>
                    <ReportCommentPanel :mode="panelMode('survey-description')"
                        :comments="comments['survey-description'] || []" :current-user-id="auth.user?.id"
                        :claim-id="claim.id" @close="closePanel('survey-description')"
                        @save="(txt) => saveComment('survey-description', txt)"
                        @update="(d) => updateComment('survey-description', d)"
                        @delete="(id) => deleteComment('survey-description', id)" />
                    <ReportTable :headers="surveyVisitsData.singleTable.headers"
                        :rows="surveyVisitsData.singleTable.rows"
                        :column-widths="['140px', '1fr', '1fr', '1fr', '1fr', '1fr', '1fr']" />
                </template>
            </div>

            <div class="table-section mt-4">
                <div class="text-sm font-semibold underline flex items-center justify-between w-full">
                    <span class="whitespace-nowrap">1.7. LAST DATE OF DOCUMENTS RECEIVED</span>
                    <ReportComment section-id="documents-received" :claim-id="claim.id"
                        :comment-count="commentCount('documents-received')" :hide-buttons="effectiveIsDownloading"
                        @toggle-add="openAdd" @toggle-view="openView" />
                </div>
                <ReportCommentPanel :mode="panelMode('documents-received')"
                    :comments="comments['documents-received'] || []" :current-user-id="auth.user?.id"
                    :claim-id="claim.id" @close="closePanel('documents-received')"
                    @save="(txt) => saveComment('documents-received', txt)"
                    @update="(d) => updateComment('documents-received', d)"
                    @delete="(id) => deleteComment('documents-received', id)" />
                <ReportTable :rows="deputationDataRows" />
            </div>

            <div class="table-section mt-4">
                <div class="text-sm font-semibold underline flex items-center justify-between w-full">
                    <span class="whitespace-nowrap">2. QUOTATION RECEIVED</span>
                    <div class="flex items-center gap-2 no-print">
                        <AppButton v-if="showSectionActions" variant="secondary" size="xs"
                            @click="openEditor('quotation-received')">
                            <Pencil class="w-3.5 h-3.5 mr-1" />
                            Edit
                        </AppButton>
                        <ReportComment section-id="quotation-received" :claim-id="claim.id"
                            :comment-count="commentCount('quotation-received')" :hide-buttons="effectiveIsDownloading"
                            @toggle-add="openAdd" @toggle-view="openView" />
                    </div>
                </div>
                <ReportCommentPanel :mode="panelMode('quotation-received')"
                    :comments="comments['quotation-received'] || []" :current-user-id="auth.user?.id"
                    :claim-id="claim.id" @close="closePanel('quotation-received')"
                    @save="(txt) => saveComment('quotation-received', txt)"
                    @update="(d) => updateComment('quotation-received', d)"
                    @delete="(id) => deleteComment('quotation-received', id)" />
                <template v-if="isBoth">
                    <div class="text-sm font-semibold mt-1">For OD</div>
                    <ReportTable :rows="quotationData?.odTable || []" />
                    <div class="text-sm font-semibold mt-1">For TP</div>
                    <ReportTable :rows="quotationData?.tpTable || []" />
                </template>
                <template v-else>
                    <ReportTable :rows="quotationData?.singleTable || []" />
                </template>
            </div>

            <div class="table-section mt-4">
                <div class="text-sm font-semibold underline flex items-center justify-between w-full">
                    <span class="whitespace-nowrap">3. BILL/INVOICE RECEIVED</span>
                    <div class="flex items-center gap-2 no-print">
                        <AppButton v-if="showSectionActions" variant="secondary" size="xs"
                            @click="openEditor('invoice-received')">
                            <Pencil class="w-3.5 h-3.5 mr-1" />
                            Edit
                        </AppButton>
                        <ReportComment section-id="invoice-received" :claim-id="claim.id"
                            :comment-count="commentCount('invoice-received')" :hide-buttons="effectiveIsDownloading"
                            @toggle-add="openAdd" @toggle-view="openView" />
                    </div>
                </div>
                <ReportCommentPanel :mode="panelMode('invoice-received')" :comments="comments['invoice-received'] || []"
                    :current-user-id="auth.user?.id" :claim-id="claim.id" @close="closePanel('invoice-received')"
                    @save="(txt) => saveComment('invoice-received', txt)"
                    @update="(d) => updateComment('invoice-received', d)"
                    @delete="(id) => deleteComment('invoice-received', id)" />
                <template v-if="isBoth">
                    <div class="text-sm font-semibold mt-1">For OD</div>
                    <ReportTable :rows="invoiceData?.odTable || []" />
                    <div class="text-sm font-semibold mt-1">For TP</div>
                    <ReportTable :rows="invoiceData?.tpTable || []" />
                </template>
                <template v-else>
                    <ReportTable :rows="invoiceData?.singleTable || []" />
                </template>
            </div>
        </section>

        <div id="report-loss-assessment" class="scroll-mt-24">
            <LossAssessment :isBoth="isBoth" :damageType="claim?.damage_type?.display_name ?? 'OD'"
                :assessmentSummaryRows="assessmentSummaryRows" :assessmentItems="client?.loss_assessment_items || []"
                :tp-vehicles="tpVehicleEntries" :comments="comments['loss-assessment'] || []"
                :panel-mode="panelMode('loss-assessment')" :current-user-id="auth.user?.id"
                :current-user-roles="auth.user?.role_names || (auth.user?.role ? [auth.user.role] : [])"
                :comment-count="commentCount('loss-assessment')" :hide-buttons="effectiveIsDownloading"
                :claim-id="claim.id" :show-market-average="isCheckReport" :show-edit-button="showSectionActions"
                @openAdd="openAdd('loss-assessment')" @openView="openView('loss-assessment')"
                @edit="openEditor('loss-assessment')" @closePanel="closePanel('loss-assessment')"
                @saveComment="(txt) => saveComment('loss-assessment', txt)"
                @updateComment="(d) => updateComment('loss-assessment', d)"
                @deleteComment="(id) => deleteComment('loss-assessment', id)" />
        </div>

        <section class="report-page text-gray-900 font-serif scroll-mt-24">
            <div class="text-sm font-semibold underline flex items-center justify-between w-full">
                <span class="whitespace-nowrap">4.3. OBSERVATION</span>
                <ReportComment section-id="observation" :claim-id="claim.id"
                    :comment-count="commentCount('observation')" :hide-buttons="effectiveIsDownloading"
                    @toggle-add="openAdd" @toggle-view="openView" />
            </div>
            <ReportCommentPanel :mode="panelMode('observation')" :comments="comments['observation'] || []"
                :current-user-id="auth.user?.id" :claim-id="claim.id" @close="closePanel('observation')"
                @save="(txt) => saveComment('observation', txt)" @update="(d) => updateComment('observation', d)"
                @delete="(id) => deleteComment('observation', id)" />
            <p class="mt-1 text-sm">The damage and loss incurred to the vehicle due to an accident was examined
                thoroughly and found that the accident was genuine and practical one.</p>
            <section class="no-break">
                <div class="text-sm font-semibold mt-2 underline flex items-center justify-between w-full">
                    <span class="whitespace-nowrap">4.4. CONCLUSION</span>
                    <ReportComment section-id="conclusion" :claim-id="claim.id"
                        :comment-count="commentCount('conclusion')" :hide-buttons="effectiveIsDownloading"
                        @toggle-add="openAdd" @toggle-view="openView" />
                </div>
                <ReportCommentPanel :mode="panelMode('conclusion')" :comments="comments['conclusion'] || []"
                    :current-user-id="auth.user?.id" :claim-id="claim.id" @close="closePanel('conclusion')"
                    @save="(txt) => saveComment('conclusion', txt)" @update="(d) => updateComment('conclusion', d)"
                    @delete="(id) => deleteComment('conclusion', id)" />
                <div class="mt-1 text-sm">
                    <p>The assessment was thoroughly discussed with {{ incident?.owner_name }} <span
                            v-if="incident?.phone_number">({{ incident?.phone_number }})</span>. The following terms
                        were
                        also
                        agreed upon:</p>
                    <ul class="list-alpha-paren">
                        <li>To produce relevant documents.</li>
                        <li>Not to submit supplementary estimate.</li>
                        <li>To provide salvage for verification of loss, if necessary.</li>
                    </ul>
                    <p class="mt-2">The foregoing statements, as true as far as we believe.</p>
                </div>
            </section>

            <div class="text-sm font-semibold underline mt-2 flex items-center justify-between w-full">
                <span class="whitespace-nowrap">5. PROFESSIONAL FEE AND BILLS</span>
                <div class="flex items-center gap-2 no-print">
                    <AppButton v-if="showSectionActions" variant="secondary" size="xs"
                        @click="openEditor('professional-fee')">
                        <Pencil class="w-3.5 h-3.5 mr-1" />
                        Edit
                    </AppButton>
                    <ReportComment section-id="professional-fee" :claim-id="claim.id"
                        :comment-count="commentCount('professional-fee')" :hide-buttons="effectiveIsDownloading"
                        @toggle-add="openAdd" @toggle-view="openView" />
                </div>
            </div>
            <ReportCommentPanel :mode="panelMode('professional-fee')" :comments="comments['professional-fee'] || []"
                :current-user-id="auth.user?.id" :claim-id="claim.id" @close="closePanel('professional-fee')"
                @save="(txt) => saveComment('professional-fee', txt)"
                @update="(d) => updateComment('professional-fee', d)"
                @delete="(id) => deleteComment('professional-fee', id)" />
            <div class="mt-1">
                <template v-if="performaInvoiceData.hasData">
                    <ReportTable :headers="performaInvoiceData.overview.headers"
                        :rows="performaInvoiceData.overview.rows" :column-widths="['140px', '1fr', '140px', '1fr']" />
                    <div class="mt-2">
                        <ReportTable :headers="performaInvoiceData.details.headers"
                            :rows="performaInvoiceData.details.rows"
                            :column-widths="['45px', '1.8fr', '70px', '95px', '110px', '1.2fr', '120px']" />
                    </div>
                    <div v-if="performaInvoiceData.remarks" class="mt-2">
                        <ReportTable :rows="[
                            {
                                cells: [
                                    { text: 'Remarks', class: 'font-semibold', width: '140px' },
                                    { text: performaInvoiceData.remarks }
                                ]
                            }
                        ]" :column-widths="['140px', '1fr']" />
                    </div>
                </template>
                <p v-else class="text-sm">Performa invoice details are not available.</p>
            </div>
            <section class="no-break">

                <div class="text-sm font-semibold underline mt-2 flex items-center justify-between w-full">
                    <span class="whitespace-nowrap">6. ANNEXES</span>
                    <ReportComment section-id="annexes" :claim-id="claim.id" :comment-count="commentCount('annexes')"
                        :hide-buttons="effectiveIsDownloading" @toggle-add="openAdd" @toggle-view="openView" />
                </div>
                <ReportCommentPanel :mode="panelMode('annexes')" :comments="comments['annexes'] || []"
                    :current-user-id="auth.user?.id" :claim-id="claim.id" @close="closePanel('annexes')"
                    @save="(txt) => saveComment('annexes', txt)" @update="(d) => updateComment('annexes', d)"
                    @delete="(id) => deleteComment('annexes', id)" />
                <p class="text-sm mt-1">Following documents are attached serially from another page:</p>
                <ul class="text-sm list-disc list-inside">
                    <li v-for="row in uploadedDocumentNames" :key="row">{{ row }}</li>
                </ul>

                <div class="mt-16 flex flex-col items-end text-sm font-semibold">
                    <template v-if="reportMeta.digitalSignature">
                        <img :src="reportMeta.digitalSignature" alt="Signature"
                            style="height: 50px; width: auto; object-fit: contain;" />
                    </template>
                    <p>..........................................</p>
                    <p class="whitespace-nowrap mt-1">Professionally Yours,</p>
                    <p class="whitespace-nowrap">{{ reportMeta.submittedBy }}</p>
                    <p class="whitespace-nowrap">{{ new Date().toISOString().slice(0, 10) }}</p>
                </div>
            </section>
        </section>
    </div>

    <div id="report-annex" v-if="hasAnnexContent" ref="annexContainer"
        :class="['report-document', { 'check-report-mode': isCheckReport }]">
        <Annexes
            :uploadedDocuments="uploadedDocuments"
            :workshopId="resolvedWorkshopId"
            :workshopName="resolvedWorkshopName"
        />
    </div>

    <div id="report-photos" v-if="uploadedPhotos.length > 0" ref="photoContainer"
        :class="['report-document', { 'check-report-mode': isCheckReport }]">
        <UploadedPhotos :uploadedPhotos="uploadedPhotos" />
    </div>

    <AppTeleport v-model="isEditorOpen" :title="currentEditor?.title || 'Edit Section'"
        :size="currentEditor?.size || 'xl'" @close="closeEditor">
        <component :is="currentEditor?.component" v-if="currentEditor?.component" v-bind="currentEditor.props"
            @saved="handleEditorSaved" />
        <template #footer>
            <AppButton variant="secondary" @click="closeEditor">Cancel</AppButton>
        </template>
    </AppTeleport>

    <AppTeleport v-model="showSubmitModal" title="Submit Report" size="md">
        <div class="space-y-3 text-sm text-gray-700 dark:text-gray-200">
            <p>After you submit this report, it will be overseen by the insurance staff and may be reverted if any fix
                is
                needed.</p>
            <p>This action marks the report as submitted.</p>
        </div>
        <template #footer>
            <AppButton variant="secondary" @click="showSubmitModal = false">Cancel</AppButton>
            <AppButton variant="success" color="green" :loading="isSubmitting" @click="submitReport">Submit</AppButton>
        </template>
    </AppTeleport>

    <AppTeleport v-model="showAlertModal" title="Alert" size="sm">
        <div class="space-y-3 text-sm text-gray-700 dark:text-gray-200">
            <p>{{ alertMessage }}</p>
        </div>
        <template #footer>
            <AppButton variant="primary" @click="showAlertModal = false">OK</AppButton>
        </template>
    </AppTeleport>
</template>

<script setup>
import { formatAdDate } from '@/lib/dateFormats'
import { ref, computed, onMounted, nextTick, watch } from 'vue'
import { usePdfGenerator } from '@/composables/usePdfGenerator'
import { useAuthStore } from '@/stores/auth'
import AppButton from '@/components/ui/AppButton.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import ReportTable from '@/components/reports/ReportTable.vue'
import PolicyDetailsTable from '@/components/reports/PolicyDetailsTable.vue'
import { getAssessmentSummaryRows } from './data/assessmentSummary.js'
import { getVehicleParticularsRows } from './data/vehicleParticulars.js'
import { getDriverLicenseRows } from './data/driverLicense.js'
import api from '../../lib/axios'
import { getEnclosuresRows } from './data/enclosures.js'
import { getIncidentDetailRows } from './data/incidentDetails.js'
import { getSurveyVisitsRows } from './data/surveyVisits.js'
import { getQuotationRows } from './data/quotationReceived.js'
import { getInvoiceRows } from './data/invoicesReceived.js'
import { getPerformaInvoiceRows } from './data/performaInvoice.js'
import LossAssessment from './LossAssessment.vue'
import PolicyDetailsForm from '@/components/forms/PolicyDetails.vue'
import AddItems from '@/components/forms/AddItems.vue'
import Enclosure from '@/components/forms/Enclosure.vue'
import ExecuteSummary from '@/components/forms/ExecuteSummary.vue'
import VehicleParticulars from '@/components/forms/VehicleParticulars.vue'
import DriverLicense from '@/components/forms/DriverLicense.vue'
import IncidentDetails from '@/components/forms/IncidentDetails.vue'
import SurveyVisits from '@/components/forms/SurveyVisits.vue'
import DeputationQuotation from '@/components/forms/DeputationQuotation.vue'
import LossAssessmentSection from '@/components/forms/LossAssessmentSection.vue'
import PerformaForm from '@/components/forms/PerformaForm.vue'
import { Download, Pencil, Link2 } from 'lucide-vue-next'
import Annexes from './Annexes.vue'
import UploadedPhotos from './UploadedPhotos.vue'
import ReportComment from './ReportComment.vue'
import ReportCommentPanel from './ReportCommentPanel.vue'
import { toast } from 'vue-sonner'

const props = defineProps({
    client: {
        type: Object,
        required: true
    },
    claim: {
        type: Object,
        required: true
    },
    policy: {
        type: Object,
        required: true
    },
    vehicle: {
        type: Object,
        required: true
    },
    license: {
        type: Object,
        required: true
    },
    policeReport: {
        type: Object,
        required: true
    },
    incident: {
        type: Object,
        required: true
    },
    surveyVisits: {
        type: Array,
        default: () => []
    },
    isCheckReport: {
        type: Boolean,
        default: false
    },
    isDownloading: {
        type: Boolean,
        default: false
    },
    showActions: {
        type: Boolean,
        default: true
    },
    refreshData: {
        type: Function,
        default: null
    }
})

const emit = defineEmits(['report-submitted'])
const auth = useAuthStore()
const client = ref(props.client)
const claim = ref(props.claim)
const policy = ref(props.policy)
const vehicle = ref(props.vehicle)
const license = ref(props.license)
const policeReport = ref(props.policeReport)
const incident = ref(props.incident)
const surveyVisits = ref(props.surveyVisits)

watch(() => props.client, (value) => { client.value = value })
watch(() => props.claim, (value) => { claim.value = value })
watch(() => props.policy, (value) => { policy.value = value })
watch(() => props.vehicle, (value) => { vehicle.value = value })
watch(() => props.license, (value) => { license.value = value })
watch(() => props.policeReport, (value) => { policeReport.value = value })
watch(() => props.incident, (value) => { incident.value = value })
watch(() => props.surveyVisits, (value) => { surveyVisits.value = value })

// ─── Comment state ────────────────────────────────────────────────────────────
const comments = ref({})

// Tracks which section has which panel open: 'hidden' | 'add' | 'view'
const panelState = ref({})

const commentCount = (sid) => (comments.value[sid] || []).length
const panelMode = (sid) => {
    if (effectiveIsDownloading.value) return 'hidden'
    return panelState.value[sid] || 'hidden'
}
const closePanel = (sid) => { panelState.value[sid] = 'hidden' }

const openAdd = (sid) => {
    Object.keys(panelState.value).forEach(k => { panelState.value[k] = 'hidden' })
    panelState.value[sid] = panelState.value[sid] === 'add' ? 'hidden' : 'add'
}

const openView = (sid) => {
    Object.keys(panelState.value).forEach(k => { panelState.value[k] = 'hidden' })
    panelState.value[sid] = panelState.value[sid] === 'view' ? 'hidden' : 'view'
}

const saveComment = async (sid, text) => {
    try {
        const response = await api.post(`/api/claims/${claim.value.id}/comments`, {
            section_id: sid,
            content: text
        })
        if (response.data.success) {
            if (!comments.value[sid]) comments.value[sid] = []
            comments.value[sid].push(response.data.comment)
            panelState.value[sid] = 'hidden'
            toast.success('Comment added successfully')
        } else {
            toast.error('Failed to save comment')
        }
    } catch (error) {
        console.error('Error saving comment:', error)
        toast.error('Failed to save comment: ' + (error.response?.data?.message || error.message))
    }
}

const updateComment = async (sid, { id, content }) => {
    try {
        const response = await api.put(`/api/claims/${claim.value.id}/comments/${id}`, { content })
        if (response.data.success) {
            const c = (comments.value[sid] || []).find(x => x.id === id)
            if (c) { c.content = content; c.updated_at = new Date().toISOString() }
            toast.success('Comment updated successfully')
        } else {
            toast.error('Failed to update comment')
        }
    } catch (error) {
        console.error('Error updating comment:', error)
        toast.error('Failed to update comment: ' + (error.response?.data?.message || error.message))
    }
}

const deleteComment = async (sid, id) => {
    try {
        const response = await api.delete(`/api/claims/${claim.value.id}/comments/${id}`)
        if (response.data.success) {
            comments.value[sid] = (comments.value[sid] || []).filter(x => x.id !== id)
            toast.success('Comment deleted successfully')
        } else {
            toast.error('Failed to delete comment')
        }
    } catch (error) {
        console.error('Error deleting comment:', error)
        toast.error('Failed to delete comment: ' + (error.response?.data?.message || error.message))
    }
}
// ─────────────────────────────────────────────────────────────────────────────

const activeEditor = ref(null)
// const isSubmitting = ref(false)
const showSubmitModal = ref(false)

const showAlertModal = ref(false)
const alertMessage = ref('')
const showAlert = (message) => {
    alertMessage.value = message
    showAlertModal.value = true
}

const damageTypeLabel = computed(() => claim.value?.damage_type?.display_name || 'OD')

const editorConfigs = computed(() => ({
    'policy-details': {
        title: 'Edit Policy Details',
        size: 'xl',
        component: PolicyDetailsForm,
        props: { clientId: client.value?.id },
    },
    'assessment-summary': {
        title: 'Edit Assessment Summary',
        size: 'xl',
        component: AddItems,
        props: { clientId: client.value?.id, claimId: claim.value?.id, damageType: damageTypeLabel.value },
    },
    'enclosures': {
        title: 'Edit Enclosures',
        size: 'xl',
        component: Enclosure,
        props: { clientId: client.value?.id, damageType: damageTypeLabel.value },
    },
    'executive-summary': {
        title: 'Edit Executive Summary',
        size: 'lg',
        component: ExecuteSummary,
        props: { clientId: client.value?.id },
    },
    'vehicle-particulars': {
        title: 'Edit Vehicle Particulars',
        size: 'xl',
        component: VehicleParticulars,
        props: { clientId: client.value?.id, damageType: damageTypeLabel.value },
    },
    'driver-license': {
        title: 'Edit Driver and Driving License',
        size: 'xl',
        component: DriverLicense,
        props: { clientId: client.value?.id, damageType: damageTypeLabel.value },
    },
    'incident-details': {
        title: 'Edit Incident Details',
        size: 'xl',
        component: IncidentDetails,
        props: { claimId: claim.value?.id },
    },
    'survey-description': {
        title: 'Edit Survey Description',
        size: 'xl',
        component: SurveyVisits,
        props: { claimId: claim.value?.id, damageType: damageTypeLabel.value },
    },
    'quotation-received': {
        title: 'Edit Quotation Received',
        size: 'xl',
        component: DeputationQuotation,
        props: { clientId: client.value?.id, damageType: damageTypeLabel.value },
    },
    'invoice-received': {
        title: 'Edit Bill/Invoice Received',
        size: 'xl',
        component: DeputationQuotation,
        props: { clientId: client.value?.id, damageType: damageTypeLabel.value },
    },
    'loss-assessment': {
        title: 'Edit Loss Assessment',
        size: 'xl',
        component: LossAssessmentSection,
        props: { clientId: client.value?.id, claimId: claim.value?.id, damageType: damageTypeLabel.value },
    },
    'professional-fee': {
        title: 'Edit Professional Fee and Bills',
        size: 'xl',
        component: PerformaForm,
        props: { clientId: client.value?.id },
    },
}))

const isEditorOpen = ref(false)
const currentEditor = computed(() => activeEditor.value ? editorConfigs.value[activeEditor.value] : null)

const openEditor = (sectionId) => {
    if (effectiveIsDownloading.value || !client.value?.id) return
    activeEditor.value = sectionId
    isEditorOpen.value = true
}

const closeEditor = () => {
    isEditorOpen.value = false
    activeEditor.value = null
}

const showSectionActions = computed(() => props.showActions && !effectiveIsDownloading.value)

const fetchClientSnapshot = async () => {
    const { data } = await api.get(`/api/claims/${client.value?.id}`)
    client.value = data
    claim.value = data?.claims?.[0] || {}
}

const fetchPolicyDetails = async () => {
    const { data } = await api.get(`/api/policy-details/${client.value?.id}`)
    policy.value = data
    vehicle.value = {
        ...vehicle.value,
        vehicle_number: data?.vehicle_number || vehicle.value?.vehicle_number || '',
    }
}

const fetchIncidentDetails = async () => {
    const { data } = await api.get(`/api/incident-details/${client.value?.id}`)
    incident.value = data
}

const fetchSurveyVisitDetails = async () => {
    const { data } = await api.get(`/api/survey-visits/${claim.value?.id}`)
    surveyVisits.value = Array.isArray(data) ? data : []
}

const fetchDeputationQuotationDetails = async () => {
    const { data } = await api.get(`/api/deputation-quotation/${client.value?.id}`)
    client.value = {
        ...client.value,
        deputation_quotation: data || {},
    }
}

const fetchVehicleReference = async () => {
    const primaryType = claim.value?.damage_type?.display_name === 'TP' ? 'TP' : 'OD'
    const { data } = await api.get(`/api/vehicle-particulars/${client.value?.id}/${primaryType}`)
    vehicle.value = data || {}
}

const syncEditorSection = async (sectionId) => {
    switch (sectionId) {
        case 'policy-details':
            await fetchPolicyDetails()
            break
        case 'incident-details':
            await fetchIncidentDetails()
            break
        case 'survey-description':
            await fetchSurveyVisitDetails()
            break
        case 'quotation-received':
        case 'invoice-received':
            await fetchDeputationQuotationDetails()
            break
        case 'vehicle-particulars':
            await Promise.all([fetchClientSnapshot(), fetchVehicleReference()])
            break
        case 'assessment-summary':
        case 'enclosures':
        case 'executive-summary':
        case 'driver-license':
        case 'loss-assessment':
        case 'professional-fee':
            await fetchClientSnapshot()
            break
        default:
            break
    }
}

const handleEditorSaved = async () => {
    const sectionId = activeEditor.value
    if (!sectionId) return
    await syncEditorSection(sectionId)
    closeEditor()
}

const displayAcValue = (value) => {
    if (value === null || value === undefined) return 'N/A'

    const normalized = String(value).trim().toLowerCase()

    if (!normalized || ['0', '1', 'true', 'false', 'yes', 'no', 'y', 'n', 'ac', 'n/a', 'na', 'none'].includes(normalized)) {
        return 'N/A'
    }

    return String(value).trim()
}

const assessmentSummaryRows = computed(() => getAssessmentSummaryRows(client.value, claim.value))
const vehicleParticularsData = computed(() => getVehicleParticularsRows(client.value, claim.value))
const driverLicenseData = computed(() => getDriverLicenseRows(client.value, claim.value))
const tpVehicleEntries = computed(() => (client.value?.vehicle_particulars || []).filter(vehicle => vehicle?.type === 'TP'))
const enclosuresData = computed(() => getEnclosuresRows(client.value, claim.value))
const incidentData = computed(() => getIncidentDetailRows(incident.value))
const isBoth = computed(() => claim.value?.damage_type?.display_name === 'OD & TP')
const surveyVisitsData = computed(() => getSurveyVisitsRows(claim.value, surveyVisits.value))
// const uploadedDocuments = computed(() => client.value?.uploaded_documents || []) //commented to solve issue in download pdf annex button clicking
const uploadedDocuments = computed(() => claim.value?.uploaded_documents || [])

const uploadedPhotos = computed(() => client.value?.uploaded_photos || [])

const hasImageDocuments = computed(() => {
    return uploadedDocuments.value.some(doc => {
        if (!doc.file_type) return false
        const v = String(doc.file_type).toLowerCase()
        return v.startsWith('image/') ||
            ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg'].some(ext => v.endsWith(ext))
    })
})

const resolvedWorkshopId = computed(() => {
    return claim.value?.deputation_quotation?.quotations?.[0]?.workshop_id
        ?? claim.value?.deputation_quotation?.invoices?.[0]?.workshop_id
        ?? client.value?.deputation_quotation?.quotations?.[0]?.workshop_id
        ?? client.value?.deputation_quotation?.invoices?.[0]?.workshop_id
})

const resolvedWorkshopName = computed(() => {
    return claim.value?.deputation_quotation?.quotations?.[0]?.workshop_name
        ?? claim.value?.deputation_quotation?.invoices?.[0]?.workshop_name
        ?? client.value?.deputation_quotation?.quotations?.[0]?.workshop_name
        ?? client.value?.deputation_quotation?.invoices?.[0]?.workshop_name 
        ?? ''
})

const hasAnnexContent = computed(() => {
    return hasImageDocuments.value || Boolean(resolvedWorkshopId.value)
})


const uploadedDocumentCategories = computed(() => {
    const categoryMap = {}
    uploadedDocuments.value.forEach(doc => {
        const category = doc.category ? doc.category.split('_').map(word => word.charAt(0).toUpperCase() + word.slice(1)).join(' ') : 'Uncategorized'
        categoryMap[category] = categoryMap[category] ? categoryMap[category] + 1 : 1
    })
    return categoryMap
})

const uploadedDocumentNames = computed(() => {
    const names = []
    for (const [category, count] of Object.entries(uploadedDocumentCategories.value)) {
        names.push(`${category} (${count})`)
    }
    return names
})

const deputationDataRows = computed(() => {
    return [
        {
            cells: [
                { text: '1.', width: '30px' },
                { text: 'Deputation Date' },
                { text: client.value?.deputation_quotation?.deputation_date ?? '' }
            ]
        },
        {
            cells: [
                { text: '2.', width: '30px' },
                { text: 'Last Day of Document Received from Insurer' },
                { text: client.value?.deputation_quotation?.document_received_date ?? '' }
            ]
        },
    ]
})

const formatDate = (date) => {
    if (!date) return ''
    return formatAdDate(date)
}

const quotationData = computed(() => getQuotationRows(claim.value, client.value))
const invoiceData = computed(() => getInvoiceRows(claim.value, client.value))
const performaInvoiceData = computed(() => getPerformaInvoiceRows(claim.value?.performa_invoice))
const showQuickLinks = ref(false)

const quickLinks = [
    ['#report-front-page', 'Front page'],
    ['#report-policy-summary', 'Policy Details / Enclosures'],
    ['#report-vehicle-driver', 'Vehicle + Driver Details'],
    ['#report-survey-incident', 'Survey + Incident Details'],
    ['#report-quotation-bill', 'Quotation + Bill'],
    ['#report-loss-assessment', 'Loss Assessment'],
    ['#report-annex', 'Annex'],
    ['#report-photos', 'Photos']
].map(([href, label]) => ({ href, label }))
const scrollTo = (href) => {
    const el = document.querySelector(href)
    el?.scrollIntoView({ behavior: 'smooth', block: 'start' })
}

const mainReportContainer = ref(null)
const annexContainer = ref(null)
const photoContainer = ref(null)

const { generatePDF } = usePdfGenerator()
const isGeneratingReport = ref(false)
const isGeneratingAnnex = ref(false)
const isGeneratingPhoto = ref(false)
const isSubmitting = ref(false)
const assignedSurveyor = computed(() => {
    // Try to get from claim's surveyors relationship (many-to-many)
    const surveyors = claim.value?.surveyors
    if (surveyors && surveyors.length > 0) {
        return surveyors[0]
    }
    // Fallback to client's assigned surveyor
    return client.value?.surveyor || null
})

const brandLogo = computed(() => {
    const stamp = assignedSurveyor.value?.digital_stamp_url || assignedSurveyor.value?.digital_stamp
    if (stamp) return stamp
    return import.meta.env.VITE_APP_LOGO || 'https://dummyimage.com/64x64/4f46e5/ffffff&text=GI'
})

const isDefaultLogo = computed(() => {
    const stamp = assignedSurveyor.value?.digital_stamp_url || assignedSurveyor.value?.digital_stamp
    return !stamp
})


const reportMeta = computed(() => {
    const surveyor = assignedSurveyor.value
    const user = surveyor || auth.user
    return {
        title: 'Final Survey Report',
        subjectTitle: claim.value?.damage_type?.name === 'TP' ? 'THIRD PARTY LOSS' : 'VEHICLE LOSS',
        insurerName: claim.value?.insurer || user?.company_name || 'Insurance Company',
        insurerAddress: user?.address || 'Shantinagar, Kathmandu',
        submittedBy: user?.name || 'Surveyor',
        submittedByOrg: surveyor?.company_name || user?.company_name || import.meta.env.VITE_APP_NAME || 'Generic Insurance',
        surveyorLine: user?.license_no ? `Lic No.: ${user.license_no}` : '',
        dateLabel: formatAdDate(),
        digitalSignature: surveyor?.digital_signature_url || surveyor?.digital_signature || null,
    }
})

const isAlreadySubmitted = computed(() => {
    return claim.value?.report_submitted === 1 || claim.value?.report_submitted === true
})

const formatMySQLDate = (date) => {
    const d = new Date(date)
    const year = d.getFullYear()
    const month = String(d.getMonth() + 1).padStart(2, '0')
    const day = String(d.getDate()).padStart(2, '0')
    const hours = String(d.getHours()).padStart(2, '0')
    const minutes = String(d.getMinutes()).padStart(2, '0')
    const seconds = String(d.getSeconds()).padStart(2, '0')
    return `${year}-${month}-${day} ${hours}:${minutes}:${seconds}`
}

const localIsDownloading = ref(false)

const effectiveIsDownloading = computed(() => {
    return (
        localIsDownloading.value ||
        props.isDownloading ||
        isGeneratingReport.value ||
        isGeneratingAnnex.value ||
        isGeneratingPhoto.value
    )
})

const extractPdfStyles = () => {
    let styles = ''
    Array.from(document.styleSheets).forEach(sheet => {
        try {
            Array.from(sheet.cssRules).forEach(rule => {
                styles += rule.cssText + '\n'
            })
        } catch {
            // Cross-origin stylesheets cannot be read; skip them.
        }
    })
    return styles
}
const downloadPDF = async (options = {}) => {
    if (!mainReportContainer.value) return false
    isGeneratingReport.value = true
    const openInNewTab = options.openInNewTab !== false

    // ✅ Open the tab IMMEDIATELY on the user click — before any await.
    // Browsers only permit window.open() as a direct result of a click event.
    const pdfWindow = openInNewTab ? window.open('', '_blank') : null
    if (pdfWindow) {
        pdfWindow.document.write(`
        <html>
        <body style="
            font-family:sans-serif;
            display:flex;
            flex-direction:column;
            align-items:center;
            justify-content:center;
            height:100vh;
            margin:0;
            background:#f8fafc;
            gap:16px;
        ">
            <div style="
                width:48px;
                height:48px;
                border:5px solid #cbd5e1;
                border-top:5px solid #2563eb;
                border-radius:50%;
                animation:spin 1s linear infinite;
            "></div>

            <p style="
                color:#475569;
                font-size:16px;
                margin:0;
                animation:pulse 1.5s ease-in-out infinite;
            ">
                Generating PDF, please wait...
            </p>

            <style>
                @keyframes spin {
                    0% { transform: rotate(0deg); }
                    100% { transform: rotate(360deg); }
                }

                @keyframes pulse {
                    0%, 100% { opacity: 0.5; }
                    50% { opacity: 1; }
                }
            </style>
        </body>
        </html>
    `)
    }

    try {
        const clientName = client.value?.c_name?.replace(/\s+/g, '_') || 'report'
        const date = new Date().toISOString().split('T')[0]

        const response = await api.post('/api/reports/generate-pdf', {
            html: mainReportContainer.value.innerHTML,
            styles: extractPdfStyles(),
            filename: `${clientName}_${date}`,
        }, { responseType: 'blob' })

        const blobUrl = URL.createObjectURL(
            new Blob([response.data], { type: 'application/pdf' })
        )

        if (pdfWindow) {
            // ✅ Redirect the already-open tab to the PDF blob
            pdfWindow.location.href = blobUrl
        } else {
            // Fallback: if the tab was somehow blocked, trigger a download instead
            const a = document.createElement('a')
            a.href = blobUrl
            a.download = `${clientName}_${date}_Report.pdf`
            document.body.appendChild(a)
            a.click()
            document.body.removeChild(a)
        }
        return true
    } catch (error) {
        pdfWindow?.close()
        toast.error('PDF generation failed: ' + (error.message || 'unknown error'))
        return false
    } finally {
        isGeneratingReport.value = false
    }
}
const downloadAnnexPDF = async () => {
   
    if (!annexContainer.value) return
    isGeneratingAnnex.value = true
    await nextTick()
    try {
        const clientName = client.value?.c_name?.replace(/\s+/g, '_') || 'survey';
        const date = new Date().toISOString().split('T')[0];
        await generatePDF(annexContainer.value, `${clientName}_Annexes_${date}.pdf`, { openInNewTab: true });
    } catch (error) {
        showAlert('Failed to generate Annex PDF: ' + error.message);
    } finally {
        isGeneratingAnnex.value = false;
    }
}

const downloadPhotoPDF = async () => {
    if (!photoContainer.value) return
    isGeneratingPhoto.value = true
    await nextTick()
    try {
        const clientName = client.value?.c_name?.replace(/\s+/g, '_') || 'survey';
        const date = new Date().toISOString().split('T')[0];
        await generatePDF(photoContainer.value, `${clientName}_Photos_${date}.pdf`, {
            openInNewTab: true,
            renderAnnexWithSnapdom: true
        });
    } catch (error) {
        showAlert('Failed to generate Photos PDF: ' + error.message);
    } finally {
        isGeneratingPhoto.value = false;
        localIsDownloading.value = false
    }
}

const submitReport = async () => {
    if (!claim.value?.id) {
        toast.error('Claim ID is missing. Cannot submit report.')
        return
    }

    if (isAlreadySubmitted.value) {
        toast.error('This report has already been submitted.')
        return
    }

    isSubmitting.value = true

    try {
        const now = new Date()
        const formattedDate = formatMySQLDate(now)
        // commented to skip the get api call when report is submited and call submit api only and added 4 lines code just after end of commented part
        // await nextTick()

        // const clientName = (client.value?.c_name || 'survey').replace(/\s+/g, '_')
        // const date = now.toISOString().split('T')[0]

        // const reportBlob = await generatePDFBlob(mainReportContainer.value, { allowEmpty: false })
        // if (!reportBlob) {
        //     toast.error('Failed to generate report PDF for submission')
        //     return
        // }

        // const annexBlob = await generatePDFBlob(annexContainer.value, { allowEmpty: true })
        // const photosBlob = await generatePDFBlob(photoContainer.value, { allowEmpty: true })

        // const formData = new FormData()
        // formData.append('_method', 'PUT')
        // formData.append('report_submitted', '1')
        // formData.append('report_submitted_at', formattedDate)
        // formData.append('report_pdf', reportBlob, `${clientName}_Survey_Report_${date}.pdf`)
        // if (annexBlob) formData.append('annex_pdf', annexBlob, `${clientName}_Annexes_${date}.pdf`)
        // if (photosBlob) formData.append('photos_pdf', photosBlob, `${clientName}_Photos_${date}.pdf`)

        // const response = await api.post(`/api/claims/${claim.value.id}/submit`, formData)

        const response = await api.post(`/api/claims/${claim.value.id}/submit`, {
            report_submitted: 1,
            report_submitted_at: formattedDate,
        })

        if (response.data.success) {
            showSubmitModal.value = false
            toast.success('Report submitted successfully')
            emit('report-submitted', response.data.claim)

            if (claim.value) {
                claim.value = {
                    ...claim.value,
                    report_submitted: 1,
                    report_submitted_at: formattedDate
                }
            }
        } else {
            toast.error(response.data.message || 'Failed to submit report')
        }
    } catch (error) {
        console.error('Error submitting report:', error)
        toast.error(error.response?.data?.message || 'An error occurred while submitting the report')
    } finally {
        isSubmitting.value = false
    }
}

const loadComments = async () => {
    if (!claim.value?.id) return

    try {
        const response = await api.get(`/api/claims/${claim.value.id}/comments`)

        if (response.data.success && response.data.comments) {
            comments.value = response.data.comments
        }
    } catch (error) {
        console.error('Error loading comments:', error)
    }
}

onMounted(() => {
    loadComments()
})

defineExpose({
    mainReportContainer,
    annexContainer,
    photoContainer,
    downloadPDF
})
</script>

<style>
.section-with-comments {
    position: relative;
}

.heading-with-comment {
    display: inline-flex;
    align-items: center;
}

.report-document {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    min-height: 100vh;
    padding: 20px;
}

.dark .report-document {
    background: linear-gradient(180deg, rgba(15, 23, 42, 0.72), rgba(15, 23, 42, 0.9)), #020617;
}

.check-report-mode {
    margin-top: 0;
    background: #ffffff;
    padding-bottom: 24px;
}

.check-report-mode .report-page {
    width: 100% !important;
    min-height: unset !important;
    margin: 0 !important;
    max-width: 100% !important;
    box-shadow: none !important;
    box-sizing: border-box !important;
}

.report-page {
    font-family: 'Aptos', Arial, sans-serif !important;
    width: min(210mm, calc(100vw - 40px));
    min-height: 297mm;
    margin: 0 0 20px;
    box-sizing: border-box;
    box-shadow: 0 14px 40px rgba(15, 23, 42, 0.08);
    overflow: hidden;
    background: #ffffff;
}

.report-cover-page {
    min-height: unset !important;
}

.report-page:not(.report-cover) {
    padding: 14mm 14mm 16mm;
}

.report-page.full-width {
    margin: 0 auto;
    max-width: 100%;
}

.report-annex-page {
    display: flex;
    flex-direction: column;
    gap: 8mm;
    width: 210mm;
    min-height: 297mm;
    height: 297mm;
    max-height: 297mm;
    padding: 14mm 14mm 16mm;
    box-sizing: border-box;
}

.annex-item {
    display: flex;
    flex-direction: column;
    width: 100%;
    flex: 1;
    min-height: 0;
    gap: 3mm;
    margin: 0;
}

.annex-image-frame {
    flex: 1;
    min-height: 0;
    display: flex;
    align-items: flex-start;
    justify-content: flex-start;
    overflow: hidden;
}

@media screen {
    .annex-image {
        width: 100%;
        height: auto;
        max-height: none;
    }
}

@media print {
    .annex-image {
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
    }
}

.report-annex-page-single .annex-item {
    flex: 0 0 auto;
}

.report-annex-page-single {
    justify-content: flex-start;
}

.report-annex-page .annex-image {
    display: block;
}

.report-cover {
    position: relative;
    border: 2px solid #333;
    margin: 0;
    box-sizing: border-box;
    padding: 0;
    width: 100%;
    /* min-height: 297mm;
    height: 297mm;
    display: flex;
    justify-content: center;
    align-items: center; */
    background: white;
    box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
}

.report-cover-inner {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    width: 100%;
    padding: 110px 20px 56px;
    font-family: Arial, Helvetica, sans-serif;
    font-size: 18px;
    font-weight: 500;
    box-sizing: border-box;
}

.cover-top-group,
.cover-mid-group,
.cover-bottom-group {
    display: flex;
    flex-direction: column;
    align-items: center;
}

.cover-top-group {
    gap: 14px;
    margin-bottom: 24px;
}

.cover-mid-group {
    gap: 24px;
    display: flex;
    flex-direction: column;
    padding: 20px 0;
}

.cover-bottom-group {
    margin-top: 24px;
}

.cover-title-block {
    text-align: center;
}

.cover-title-main {
    font-size: 26px;
    font-family: Garamond, Georgia, 'Times New Roman', serif;
    font-weight: 300;
    line-height: 1.6;
    margin: 0;
}

.cover-title-of {
    font-size: 19px;
    display: block;
    margin: 6px 0;
}

.cover-confidential {
    font-size: 16px;
    letter-spacing: 0.08em;
    font-family: Garamond, Georgia, 'Times New Roman', serif;
    margin: 0;
}

.cover-amp {
    font-size: 19px;
}

.cover-info-block {
    width: 100%;
    text-align: center;
}

.cover-section-label {
    font-family: Aptos, Arial, Helvetica, sans-serif;
    font-weight: 500;
    letter-spacing: 0.28em;
    font-size: 11px;
    text-transform: uppercase;
}

.cover-section-value {
    font-weight: 500;
    font-size: 18px;
    margin: 0.4em 0;
    line-height: 1.6;
}

.cover-date {
    text-align: center;
    font-size: 16px;
    margin: 0;
}

.report-cover-brand {
    position: absolute;
    right: 6px;
    bottom: 6px;
}

.report-cover-logo {
    height: 100px;
    width: 100px;
    object-fit: contain;
    padding: 10px;
}

.report-cover-mark {
    width: 56px;
    height: 56px;
    border-radius: 9999px;
    border: 2px solid #1d4ed8;
    color: #1d4ed8;
    display: grid;
    place-items: center;
    font-weight: 700;
    font-size: 18px;
}

@media (max-width: 640px) {
    .report-page {
        width: min(210mm, calc(100vw - 24px));
    }

    .report-document {
        width: 100%;
        padding: 12px 8px 20px;
    }

    .report-page:not(.report-cover) {
        padding: 10px;
    }

    .report-cover {
        padding: 0 0 80px 0;
        margin: 6px;
    }

    .report-cover-brand {
        right: 8px;
        bottom: 8px;
    }

    .cover-title-main {
        font-size: 20px;
    }

    .cover-confidential {
        font-size: 13px;
    }

    .cover-section-value {
        font-size: 15px;
    }
}

@media print {
    body.print-report-only #report-to-print .page-break-start {
        page-break-before: always !important;
        break-before: always !important;
    }

    /* Kill any gray background from parent wrappers */
    body.print-report-only,
    body.print-report-only>*,
    body.print-report-only>*>*,
    body.print-report-only>*>*>* {
        background: white !important;
    }

    /* Also force on the report itself */
    body.print-report-only #report-to-print {
        background: white !important;
        box-shadow: none !important;
        border: none !important;
    }

    body.print-report-only #report-to-print .report-page {
        background: white !important;
        box-shadow: none !important;
    }

    /* Fix 2 — full A4 white background */
    html,
    body {
        background: white !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    body.print-report-only * {
        visibility: hidden !important;
    }

    body.print-report-only #report-to-print,
    body.print-report-only #report-to-print * {
        visibility: visible !important;
    }

    body.print-report-only #report-to-print {
        position: absolute !important;
        top: 0 !important;
        left: 0 !important;
        width: 100% !important;
        margin: 0 !important;
        padding: 0.25in !important;
        /* Fix 1 — margin baked into content */
        box-sizing: border-box !important;
        background: white !important;
        min-height: 100% !important;
    }

    body.print-report-only #report-to-print .report-page {
        width: 100% !important;
        margin: 0 !important;
        padding: 0.25in !important;
        box-sizing: border-box !important;
        page-break-before: auto !important;
        page-break-after: auto !important;
        break-before: auto !important;
        break-after: auto !important;
        height: auto !important;
        min-height: unset !important;
        overflow: visible !important;
        background: white !important;
    }

    body.print-report-only .report-cover .cover-spacer {
        min-height: 0 !important;
        flex-grow: 0 !important;
    }

    body.print-report-only .report-cover-brand {
        right: 0 !important;
        bottom: 0 !important;
    }
  
    /* body.print-report-only .report-cover {
        height: 297mm !important;
        min-height: 297mm !important;
        overflow: hidden !important;
    }

    body.print-report-only .report-cover-inner {
        height: 100% !important;
        min-height: 0 !important;
    } */

    body.print-report-only {
        background: white !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    /* body.print-report-only .no-print {
        display: none !important;
        visibility: hidden !important;
    }

    .table-section {
        break-inside: auto !important;
        page-break-inside: auto !important;
    } */

    thead {
        display: table-header-group !important;
        break-after: avoid !important;
    }

    tr {
        break-inside: avoid !important;
    }

    body.print-report-only #report-to-print .report-page.page-break-start {
        page-break-before: always !important;
        break-before: page !important;
    }

    body.print-report-only .no-break {
        break-inside: avoid !important;
        page-break-inside: avoid !important;
    }

    /* Fix 1 — @page margin 0 so browser doesn't add its own */
    @page {
        size: A4 portrait;
        margin: 0.25in;
        background-color: white;
    }
}

/* .report-cover-page {
    height: calc(297mm - 0.5in);
    min-height: calc(297mm - 0.5in);
    max-height: calc(297mm - 0.5in);
    overflow: hidden;
    page-break-after: always;
    break-after: page;
}

@media print {
    .report-cover-page {
        height: calc(297mm - 0.5in) !important;
        min-height: calc(297mm - 0.5in) !important;
        max-height: calc(297mm - 0.5in) !important;
        page-break-after: always !important;
        break-after: page !important;
        overflow: hidden !important;
    }
} */

/* Force cover to occupy exactly one A4 page and never overflow into page 2 */
section.report-page.report-cover-page {
    min-height: auto !important;
    height: auto;
    max-height: none;
    overflow: visible;
    page-break-after: always;
    /* legacy */
    break-after: page;
    /* modern */
}

/* Also enforce inside the PDF backend where browser rendering applies */
@media print {
    .report-cover-page {
        height: auto !important;
        min-height: unset !important;
        max-height: none !important;
        page-break-after: always !important;
        break-after: page !important;
        overflow: visible !important;
    }
}
</style>

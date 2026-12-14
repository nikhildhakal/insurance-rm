<template>
    <AppLayout>
        <div class="p-4 md:p-6 space-y-6">
            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold">{{ pageTitle }}</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                        {{ pageSubtitle }}
                    </p>
                </div>
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                    <AppButton v-if="canCreateDocument && canViewDocuments" variant="primary" @click="openCreate"
                        title="Create a new document">
                        <PlusCircle class="w-4 h-4" /> Add Document
                    </AppButton>
                </div>
            </div>

            <div v-if="!canViewDocuments"
                class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-6">
                <h2 class="text-base font-semibold">Access denied</h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    You do not have permission to view documents.
                </p>
            </div>

            <template v-else>
                <!-- Search / Filter -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-3">
                    <div class="relative lg:col-span-2">
                        <Search class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" />
                        <input v-model="search" type="text" name="document-search"
                            placeholder="Search by name, description, file or category..." autocomplete="off"
                            autocapitalize="off" autocorrect="off" spellcheck="false" inputmode="search"
                            class="w-full pl-9 pr-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                    </div>
                    <div>
                        <select v-model="categoryFilter"
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition">
                            <option value="">All Categories</option>
                            <option v-for="category in categoryOptions" :key="category.id" :value="category.id">
                                {{ category.name }}
                            </option>
                        </select>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="px-2.5 py-1 rounded-full bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                        Total: {{ documents.length }}
                    </span>
                    <span class="px-2.5 py-1 rounded-full bg-indigo-100 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300">
                        Showing: {{ filteredDocuments.length }}
                    </span>
                    <span v-if="categories.length"
                        class="px-2.5 py-1 rounded-full bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-300">
                        Categories: {{ categories.length }}
                    </span>
                </div>

                <!-- Table -->
                <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
                    <div class="overflow-x-auto min-h-[100vh]">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-gray-200 dark:border-gray-800 text-left">
                                    <th class="px-5 py-3.5 font-semibold text-gray-500 dark:text-gray-400 w-24">Actions</th>
                                    <th class="px-5 py-3.5 font-semibold text-gray-500 dark:text-gray-400">Document</th>
                                    <th class="px-5 py-3.5 font-semibold text-gray-500 dark:text-gray-400">Category</th>
                                    <th class="px-5 py-3.5 font-semibold text-gray-500 dark:text-gray-400">File</th>
                                    <th class="px-5 py-3.5 font-semibold text-gray-500 dark:text-gray-400">Signature</th>
                                    <th class="px-5 py-3.5 font-semibold text-gray-500 dark:text-gray-400">Workflow</th>
                                    <th class="px-5 py-3.5 font-semibold text-gray-500 dark:text-gray-400 hidden lg:table-cell">
                                        Audit
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-if="loading">
                                    <td colspan="6" class="text-center py-12 text-gray-400">
                                        <Loader2 class="w-6 h-6 animate-spin mx-auto" />
                                    </td>
                                </tr>
                                <tr v-else-if="filteredDocuments.length === 0">
                                    <td colspan="6" class="text-center py-12 text-gray-400">
                                        No documents found
                                    </td>
                                </tr>
                                <tr v-for="document in filteredDocuments" :key="getDocumentKey(document)"
                                    class="border-b border-gray-100 dark:border-gray-800 last:border-0 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                                    <!-- Actions Column - First Column with Grouped Menu -->
                                    <td class="px-5 py-4 align-top w-24">
                                        <div class="relative">
                                            <button @click="toggleActionsMenu(document)"
                                                class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors group"
                                                title="Show document actions">
                                                <MoreVertical class="w-5 h-5 text-gray-500 group-hover:text-gray-700 dark:text-gray-400" />
                                            </button>
                                            
                                            <!-- Dropdown Menu -->
                                            <div v-if="activeMenuId === getDocumentKey(document)"
                                                class="absolute left-0 top-full mt-2 w-64 bg-white dark:bg-gray-800 rounded-xl shadow-lg border border-gray-200 dark:border-gray-700 z-50"
                                                @click.stop>
                                                <div class="py-2">
                                                    <!-- View Details -->
                                                    <button @click="openDocumentDetails(document); closeActionsMenu()"
                                                        class="w-full px-4 py-2.5 text-left hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors flex items-center gap-3">
                                                        <Eye class="w-4 h-4 text-indigo-500" />
                                                        <div class="flex-1">
                                                            <p class="text-sm font-medium">View Details</p>
                                                        </div>
                                                    </button>

                                                    <!-- Edit -->
                                                    <button v-if="document.document_type !== 'memo' && canEditDocumentItem(document)"
                                                        @click="openEdit(document); closeActionsMenu()"
                                                        class="w-full px-4 py-2.5 text-left hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors flex items-center gap-3">
                                                        <Pencil class="w-4 h-4 text-amber-500" />
                                                        <div class="flex-1">
                                                            <p class="text-sm font-medium">Edit</p>
                                                        </div>
                                                    </button>

                                                    <!-- Comments -->
                                                    <button v-if="canCommentDocument" @click="openComments(document); closeActionsMenu()"
                                                        class="w-full px-4 py-2.5 text-left hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors flex items-center gap-3">
                                                        <MessageSquare class="w-4 h-4 text-sky-500" />
                                                        <div class="flex-1">
                                                            <p class="text-sm font-medium">Comments</p>
                                                            <p class="text-xs text-gray-500">View and add comments</p>
                                                        </div>
                                                    </button>

                                                    <!-- Share -->
                                                    <button v-if="document.document_type !== 'memo'" @click="openShare(document); closeActionsMenu()"
                                                        class="w-full px-4 py-2.5 text-left hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors flex items-center gap-3">
                                                        <Share2 class="w-4 h-4 text-emerald-500" />
                                                        <div class="flex-1">
                                                            <p class="text-sm font-medium">Share</p>
                                                            <p class="text-xs text-gray-500">Generate a shareable link</p>
                                                        </div>
                                                    </button>

                                                    <!-- Apply Workflow -->
                                                    <button v-if="canApplyWorkflow(document)"
                                                        @click="openApplyWorkflow(document); closeActionsMenu()"
                                                        class="w-full px-4 py-2.5 text-left hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors flex items-center gap-3">
                                                        <GitBranch class="w-4 h-4 text-teal-500" />
                                                        <div class="flex-1">
                                                            <p class="text-sm font-medium">Apply Workflow</p>
                                                        </div>
                                                    </button>

                                                    <!-- Dynamic workflow transitions — replaces Forward / Recommend / Approve buttons -->
                                                    <template v-if="document.document_type !== 'memo'">
                                                    <template v-for="transition in getAvailableTransitions(document)" :key="transition.id">
                                                        <button
                                                            @click="openTransition(document, transition); closeActionsMenu()"
                                                            class="w-full px-4 py-2.5 text-left hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors flex items-center gap-3">
                                                            <ArrowRight class="w-4 h-4 text-indigo-500" />
                                                            <div class="flex-1">
                                                                <p class="text-sm font-medium">{{ transition.name }}</p>
                                                                <p class="text-xs text-gray-500">
                                                                    {{ transition.from_step?.name }} → {{ transition.to_step?.name }}
                                                                </p>
                                                            </div>
                                                        </button>
                                                    </template>
                                                    </template>

                                                    <button v-if="document.document_type !== 'memo'" @click="openSignature(document); closeActionsMenu()"
                                                        class="w-full px-4 py-2.5 text-left hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors flex items-center gap-3">
                                                        <PenLine class="w-4 h-4 text-violet-500" />
                                                        <div class="flex-1">
                                                            <p class="text-sm font-medium">Sign Document</p>
                                                            <p class="text-xs text-gray-500">Draw or upload a signature</p>
                                                        </div>
                                                    </button>

                                                    <!-- Version History -->
                                                    <button v-if="document.document_type !== 'memo'" @click="openVersions(document); closeActionsMenu()"
                                                        class="w-full px-4 py-2.5 text-left hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors flex items-center gap-3">
                                                        <History class="w-4 h-4 text-orange-500" />
                                                        <div class="flex-1">
                                                            <p class="text-sm font-medium">Version History</p>
                                                            <p class="text-xs text-gray-500">Upload new version or view history</p>
                                                        </div>
                                                    </button>

                                                    <div v-if="canEditDocumentItem(document) || canDeleteDocumentItem(document)" 
                                                        class="border-t border-gray-200 dark:border-gray-700 my-1"></div>

                                                    <!-- Archive -->
                                                    <button v-if="document.document_type !== 'memo' && canArchiveDocumentItem(document)"
                                                        @click="confirmArchive(document); closeActionsMenu()"
                                                        class="w-full px-4 py-2.5 text-left hover:bg-pink-50 dark:hover:bg-pink-900/20 transition-colors flex items-center gap-3">
                                                        <Archive class="w-4 h-4 text-pink-500" />
                                                        <div class="flex-1">
                                                            <p class="text-sm font-medium text-pink-600 dark:text-pink-400">Archive</p>
                                                        </div>
                                                    </button>

                                                    <!-- Delete -->
                                                    <button v-if="document.document_type !== 'memo' && canDeleteDocumentItem(document)"
                                                        @click="confirmDelete(document); closeActionsMenu()"
                                                        class="w-full px-4 py-2.5 text-left hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors flex items-center gap-3">
                                                        <Trash2 class="w-4 h-4 text-red-500" />
                                                        <div class="flex-1">
                                                            <p class="text-sm font-medium text-red-600 dark:text-red-400">Delete</p>
                                                        </div>
                                                    </button>

                                                    <!-- Permanently Delete -->
                                                    <button v-if="canPermanentlyDeleteDocumentItem(document)"
                                                        @click="confirmPermanentDelete(document); closeActionsMenu()"
                                                        class="w-full px-4 py-2.5 text-left hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors flex items-center gap-3">
                                                        <Trash2 class="w-4 h-4 text-red-600" />
                                                        <div class="flex-1">
                                                            <p class="text-sm font-medium text-red-600 dark:text-red-500">Delete Permanently</p>
                                                            <p class="text-xs text-gray-500">Remove all files and data forever</p>
                                                        </div>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    
                                    <!-- Document Column -->
                                    <td class="px-5 py-4 align-top">
                                        <div class="space-y-1">
                                            <p class="font-medium text-gray-900 dark:text-gray-100">
                                                {{ document.name }}
                                            </p>
                                            <span v-if="document.document_type === 'memo'"
                                                class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-indigo-50 text-indigo-600 dark:bg-indigo-900/30 dark:text-indigo-300">
                                                Memo
                                            </span>
                                            <p v-if="document.has_expiry" class="text-[11px] text-gray-500 dark:text-gray-200">
                                                Expires at {{ dmsUtils.formatDate(document.expires_at, false) }}
                                            </p>
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span v-if="isFinalized(document)"
                                                    class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300">
                                                    Approved by {{ document.approved_by?.name || '-' }}
                                                </span>
                                                <span v-else
                                                    class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium"
                                                    :class="dmsUtils.getWorkflowBadgeClass(document.workflow_status)">
                                                    {{ dmsUtils.formatWorkflowStatus(document.workflow_status) }}
                                                </span>
                                                <span v-if="isFinalized(document)"
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-medium bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300">
                                                    <Lock class="w-3 h-3" />
                                                    Locked
                                                </span>
                                            </div>
                                            <p class="text-xs text-gray-500 dark:text-gray-400 whitespace-normal break-words">
                                                {{ document.description }}
                                            </p>
                                        </div>
                                    </td>
                                    
                                    <!-- Category Column -->
                                    <td class="px-5 py-4 align-top">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium"
                                            :class="dmsUtils.getCategoryBadgeClass(document.category?.name)">
                                            {{ document.category?.name || 'Uncategorized' }}
                                        </span>
                                    </td>
                                    
                                    <!-- File Column -->
                                    <td class="px-5 py-4 align-top">
                                        <div v-if="document.document_type === 'memo'" class="space-y-1">
                                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                                {{ document.all_attachments_count || 0 }} attachment(s)
                                            </p>
                                            <button type="button" class="inline-flex items-center gap-1 text-xs text-indigo-600 hover:underline"
                                                @click="router.push(`/docs/memos/${getDocumentKey(document)}`)">
                                                <ExternalLink class="w-3.5 h-3.5" /> Open memo
                                            </button>
                                        </div>
                                        <div v-else class="space-y-1">
                                            <div class="flex items-center gap-2">
                                                <FileText class="w-4 h-4 text-gray-400 flex-shrink-0" />
                                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                                    {{ document.mime_type || 'application/octet-stream' }} ·
                                                    {{ dmsUtils.formatFileSize(document.file_size, document.file_size_human) }}
                                                </p>
                                            </div>
                                            <a v-if="document.file_url" :href="document.file_url" target="_blank"
                                                rel="noopener noreferrer" title="Open file in a new tab"
                                                class="inline-flex items-center gap-1 text-xs text-indigo-600 hover:underline">
                                                <ExternalLink class="w-3.5 h-3.5" />
                                                Open file
                                            </a>
                                        </div>
                                    </td>

                                    <!-- Signature Column -->
                                    <td class="px-5 py-4 align-top">
                                        <div v-if="document.signed_at" class="space-y-1">
                                            <div class="flex items-center gap-1.5">
                                                <PenLine class="w-3.5 h-3.5 text-violet-500 flex-shrink-0" />
                                                <span class="text-[12px] font-medium text-gray-900 dark:text-gray-100">
                                                    {{ document.signedBy?.name || document.signed_by?.name || '—' }}
                                                </span>
                                            </div>
                                            <a href="" @click.prevent="viewSignature(document.id)" rel="noopener noreferrer" :disabled="signatureLoading" title="Open file in a new tab"
                                                class="inline-flex items-center gap-1 text-xs text-indigo-600 hover:underline">
                                                <ExternalLink class="w-3.5 h-3.5" />
                                                {{ signatureLoading ? 'Loading...' : 'View Signature' }}
                                            </a>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                                {{ dmsUtils.formatDate(document.signed_at) }}
                                            </p>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium"
                                                :class="document.signature_type === 'drawn'
                                                    ? 'bg-violet-100 text-violet-700 dark:bg-violet-900/30 dark:text-violet-300'
                                                    : 'bg-sky-100 text-sky-700 dark:bg-sky-900/30 dark:text-sky-300'">
                                                {{ document.signature_type === 'drawn' ? 'Drawn' : 'Uploaded' }}
                                            </span>
                                            <p v-if="document.signature_remarks"
                                                class="text-xs text-gray-400 dark:text-gray-500 italic truncate max-w-[160px]"
                                                :title="document.signature_remarks">
                                                {{ document.signature_remarks }}
                                            </p>
                                        </div>
                                        <span v-else class="text-xs text-gray-400 dark:text-gray-500">—</span>
                                    </td>

                                    <!-- Workflow Column -->
                                    <td class="px-5 py-4 align-top">
                                        <span v-if="document.workflow?.name" class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium">
                                            {{ document.workflow?.name || 'N/A' }}
                                        </span>
                                        <button v-else @click="openApplyWorkflow(document)" class="cursor-pointer bg-indigo-500 hover:bg-indigo-600 px-2 py-1 rounded text-xs font-bold text-white">
                                            Apply
                                        </button>
                                    </td>
                                    
                                    <!-- Audit Column -->
                                    <td class="px-5 py-4 align-top hidden lg:table-cell">
                                        <div class="space-y-1">
                                            <p class="text-sm text-gray-900 dark:text-gray-100">
                                                Created by {{ document.creator?.name || '—' }}
                                            </p>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                                Updated by {{ document.modifier?.name || document.creator?.name || '—' }}
                                            </p>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                                {{ dmsUtils.formatDate(document.updated_at || document.created_at) }}
                                            </p>
                                            <p v-if="dmsUtils.getLatestWorkflowAction(document)" class="text-xs text-gray-500 dark:text-gray-400">
                                                {{ dmsUtils.formatWorkflowAction(dmsUtils.getLatestWorkflowAction(document)) }}
                                            </p>
                                        </div>
                                    </td>
                                 </tr>
                            </tbody>
                         </table>
                    </div>
                </div>

                <!-- Create / Edit Modal -->
                <AppTeleport v-model="showModal" :title="editMode ? 'Edit Document' : 'Create Document'" size="lg"
                    @close="closeModal">
                    <div class="space-y-5">
                        <div v-if="editMode && editSource" class="rounded-2xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 p-4">
                            <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Current File</p>
                            <div class="mt-2 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium truncate">
                                        {{ dmsUtils.getFileName(editSource) }}
                                    </p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ editSource.mime_type || 'application/octet-stream' }} ·
                                        {{ dmsUtils.formatFileSize(editSource.file_size, editSource.file_size_human) }}
                                    </p>
                                </div>
                                <a v-if="editSource.file_url" :href="editSource.file_url" target="_blank" rel="noopener noreferrer"
                                    title="Open file in a new tab"
                                    class="inline-flex items-center gap-1 text-xs text-indigo-600 hover:underline flex-shrink-0">
                                    <ExternalLink class="w-3.5 h-3.5" />
                                    Open
                                </a>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="space-y-1.5">
                                <label class="text-sm font-medium">Category <span class="text-red-500">*</span></label>
                                <select v-model="modalForm.category_id"
                                    class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition">
                                    <option value="">Select category</option>
                                    <option v-for="category in categoryOptions" :key="category.id" :value="category.id">
                                        {{ category.name }}
                                    </option>
                                </select>
                            </div>

                            <div class="space-y-1.5">
                                <label class="text-sm font-medium">Document Name <span class="text-red-500">*</span></label>
                                <input v-model="modalForm.name" type="text" placeholder="e.g. Survey Agreement"
                                    class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                            </div>

                            <div class="space-y-1.5 sm:col-span-2">
                                <label class="text-sm font-medium">
                                    File <span v-if="!editMode" class="text-red-500">*</span>
                                </label>
                                <label
                                    class="flex items-center gap-3 w-full rounded-xl border border-dashed border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 px-4 py-3 cursor-pointer hover:border-indigo-400 hover:bg-indigo-50/50 dark:hover:bg-indigo-900/10 transition">
                                    <Upload class="w-5 h-5 text-gray-400 flex-shrink-0" />
                                    <div class="min-w-0">
                                        <p class="text-sm font-medium">
                                            {{ modalForm.file?.name || (editMode ? 'Choose a file to replace the current one' : 'Choose a file to upload') }}
                                        </p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">
                                            Any file type up to 50MB
                                        </p>
                                    </div>
                                    <input :key="fileInputKey" type="file" class="hidden" @change="handleFileChange" />
                                </label>
                                <p class="text-xs text-gray-400">
                                    {{ editMode ? 'Leave this empty to keep the current file.' : 'A file is required for new documents.' }}
                                </p>
                            </div>

                            <div class="space-y-1.5">
                                <label class="text-sm font-medium">Has Expiry? <span class="text-red-500">*</span></label>
                                <select v-model="modalForm.has_expiry"
                                    class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition">
                                    <option value="0" :key="0">No</option>
                                    <option value="1" :key="1">Yes</option>
                                </select>
                            </div>

                            <div class="space-y-1.5">
                                <label class="text-sm font-medium">Expires At <span v-if="modalForm.has_expiry === '1'" class="text-red-500">*</span></label>
                                <AppInput v-model="modalForm.expires_at" :disabled="modalForm.has_expiry !== '1'" type="date" input-class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition disabled:opacity-50 disabled:cursor-not-allowed" />
                            </div>

                            <div class="space-y-1.5 sm:col-span-2">
                                <label class="text-sm font-medium">Description <span class="text-red-500">*</span></label>
                                <textarea v-model="modalForm.description" rows="4"
                                    placeholder="Brief description of the document"
                                    class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition resize-none" />
                            </div>
                        </div>
                        <p v-if="modalError" class="text-sm text-red-500">{{ modalError }}</p>
                    </div>
                    <template #footer>
                        <AppButton variant="secondary" @click="closeModal" title="Close document form">Cancel</AppButton>
                        <AppButton variant="primary" :loading="modalSaving" @click="saveDocument"
                            title="Save document">
                            {{ editMode ? 'Save Changes' : 'Create Document' }}
                        </AppButton>
                    </template>
                </AppTeleport>

                <!-- Delete Modal -->
                <AppTeleport v-model="showDeleteModal" title="Delete Document" size="sm" @close="closeDeleteModal">
                    <div class="flex items-center gap-3 mb-4">
                        <div
                            class="w-10 h-10 rounded-xl bg-red-100 dark:bg-red-900/30 flex items-center justify-center flex-shrink-0">
                            <Trash2 class="w-5 h-5 text-red-500" />
                        </div>
                        <p class="text-sm text-gray-500">This action cannot be undone.</p>
                    </div>
                    <p class="text-sm">
                        Are you sure you want to delete
                        <span class="font-semibold">{{ deleteTarget?.name }}</span>?
                    </p>
                    <template #footer>
                        <AppButton variant="secondary" @click="closeDeleteModal" title="Cancel delete">Cancel</AppButton>
                        <AppButton variant="danger" :loading="deleteSaving" @click="doDelete" title="Delete document">Delete</AppButton>
                    </template>
                </AppTeleport>

                <!-- Permanent Delete Modal -->
                <AppTeleport v-model="showPermanentDeleteModal" title="Delete Permanently" size="sm" @close="closePermanentDeleteModal">
                    <div class="space-y-4">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-red-100 dark:bg-red-900/30 flex items-center justify-center flex-shrink-0">
                                <Trash2 class="w-5 h-5 text-red-600" />
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-red-600 dark:text-red-400">This cannot be undone</p>
                                <p class="text-xs text-gray-500 mt-0.5">All versions, comments, workflow history and files will be erased.</p>
                            </div>
                        </div>

                        <p class="text-sm text-gray-700 dark:text-gray-300">
                            Type <span class="font-semibold">{{ permanentDeleteTarget?.name }}</span> to confirm.
                        </p>

                        <input
                            v-model="permanentDeleteConfirmText"
                            type="text"
                            placeholder="Type document name to confirm"
                            class="w-full px-3 py-2.5 rounded-xl border border-red-200 dark:border-red-800 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-red-500/50 transition" />
                    </div>
                    <template #footer>
                        <AppButton variant="secondary" @click="closePermanentDeleteModal">Cancel</AppButton>
                        <AppButton
                            variant="danger"
                            :loading="permanentDeleteSaving"
                            :disabled="permanentDeleteConfirmText !== permanentDeleteTarget?.name"
                            @click="doPermanentDelete">
                            Delete Permanently
                        </AppButton>
                    </template>
                </AppTeleport>

                <!-- Archive Modal -->
                <AppTeleport v-model="showArchiveModal" title="Archive Document" size="sm" @close="closeArchiveModal">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 rounded-xl bg-pink-100 dark:bg-pink-900/30 flex items-center justify-center flex-shrink-0">
                            <Archive class="w-5 h-5 text-pink-500" />
                        </div>
                        <p class="text-sm text-gray-500">The document will be moved to the archive.</p>
                    </div>
                    <p class="text-sm text-gray-700 dark:text-gray-300">
                        Are you sure you want to archive
                        <span class="font-semibold">{{ archiveTarget?.name }}</span>?
                    </p>
                    <div class="mt-4 space-y-1.5">
                        <label class="text-sm font-medium">Reason <span class="text-gray-400 font-normal">(optional)</span></label>
                        <textarea
                            v-model="archiveForm.reason"
                            rows="3"
                            placeholder="Why is this document being archived?"
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-pink-500/50 transition resize-none" />
                    </div>
                    <template #footer>
                        <AppButton variant="secondary" @click="closeArchiveModal">Cancel</AppButton>
                        <AppButton variant="danger" :loading="archiveSaving" @click="doArchive">
                            <Archive class="w-4 h-4" /> Archive
                        </AppButton>
                    </template>
                </AppTeleport>

                <!-- Workflow Modal -->
                <AppTeleport v-model="showWorkflowModal" :title="workflowTitle" size="md" @close="closeWorkflowModal">
                    <div class="space-y-4">
                        <div v-if="workflowTarget" class="rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 p-3">
                            <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Document</p>
                            <p class="mt-1 text-sm font-medium text-gray-900 dark:text-gray-100">
                                {{ workflowTarget.name }}
                            </p>
                        </div>

                        <div v-if="workflowAction !== 'approve'" class="space-y-1.5">
                            <label class="text-sm font-medium">Users <span class="text-red-500">*</span></label>
                            <select v-if="selectedTransition?.requires_recipient" v-model="workflowForm.user_ids" multiple size="8"
                                class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition">
                                <option v-if="transitionUsersLoading" disabled>Loading...</option>
                                <option v-for="user in transitionAssignableUsers" :key="user.id" :value="user.id">
                                    {{ user.name }}{{ user.role ? ` - ${user.role}` : '' }}
                                </option>
                            </select>
                            <p class="text-xs text-gray-400">
                                Hold Ctrl to select multiple users.
                            </p>
                        </div>

                        <div class="space-y-1.5">
                            <label class="text-sm font-medium">Remarks</label>
                            <textarea v-model="workflowForm.remarks" rows="4"
                                :placeholder="workflowAction === 'approve' ? 'Approval remarks' : 'Forwarding remarks'"
                                class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition resize-none" />
                        </div>

                        <p v-if="workflowError" class="text-sm text-red-500">{{ workflowError }}</p>
                    </div>
                    <template #footer>
                        <AppButton variant="secondary" @click="closeWorkflowModal" title="Close workflow form">Cancel</AppButton>
                        <AppButton :variant="workflowAction === 'approve' ? 'success' : 'primary'" :loading="workflowSaving"
                            @click="submitWorkflow" :title="workflowSubmitLabel">
                            {{ workflowSubmitLabel }}
                        </AppButton>
                    </template>
                </AppTeleport>

                <!-- Workflow Details Modal -->
                <AppTeleport v-model="showFlowModal" :title="flowModalTitle" size="lg" @close="closeFlowModal">
                    <div class="space-y-4">
                        <div v-if="flowTarget" class="rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 p-3">
                            <div class="flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <h3 class="text-base font-bold text-gray-900 dark:text-gray-100 truncate">
                                        {{ flowTarget.name }}
                                    </h3>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ flowTarget.category?.name || 'Uncategorized' }}
                                    </p>
                                </div>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold flex-shrink-0"
                                    :class="dmsUtils.getWorkflowBadgeClass(flowTarget.workflow_status)">
                                    {{ dmsUtils.formatWorkflowStatus(flowTarget.workflow_status) }}
                                </span>
                            </div>

                            <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                                <div class="rounded-lg bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 p-2">
                                    <p class="font-semibold text-gray-400 uppercase tracking-widest text-[10px]">Created By</p>
                                    <p class="mt-0.5 font-medium text-gray-900 dark:text-gray-100">
                                        {{ flowTarget.creator?.name || '-' }}
                                    </p>
                                    <p class="text-gray-500 dark:text-gray-400 mt-0.5">
                                        {{ dmsUtils.formatDate(flowTarget.created_at) }}
                                    </p>
                                </div>
                                <div class="rounded-lg bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 p-2">
                                    <p class="font-semibold text-gray-400 uppercase tracking-widest text-[10px]">Last Updated</p>
                                    <p class="mt-0.5 font-medium text-gray-900 dark:text-gray-100">
                                        {{ flowTarget.modifier?.name || '-' }}
                                    </p>
                                    <p class="text-gray-500 dark:text-gray-400 mt-0.5">
                                        {{ dmsUtils.formatDate(flowTarget.updated_at) }}
                                    </p>
                                </div>
                                <div v-if="flowTarget?.approvedBy || flowTarget?.approved_by"
                                    class="rounded-lg bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 p-2 sm:col-span-2">
                                    <p class="font-semibold text-gray-400 uppercase tracking-widest text-[10px]">Approved By</p>
                                    <p class="mt-0.5 font-medium text-emerald-600 dark:text-emerald-400">
                                        {{ flowTarget.approvedBy?.name || flowTarget.approved_by?.name || '-' }}
                                    </p>
                                    <p v-if="flowTarget.approved_at" class="text-gray-500 dark:text-gray-400 mt-0.5">
                                        {{ dmsUtils.formatDate(flowTarget.approved_at) }}
                                    </p>
                                    <p v-if="flowTarget.approval_remarks" class="mt-1.5 whitespace-pre-line text-xs text-gray-700 dark:text-gray-300 italic border-t border-gray-100 dark:border-gray-800 pt-1.5">
                                        {{ flowTarget.approval_remarks }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <div class="flex items-center justify-between gap-3">
                                <h4 class="text-sm font-semibold text-gray-900 dark:text-gray-100">Complete Flow</h4>
                                <span class="text-xs text-gray-500 dark:text-gray-400">
                                    {{ workflowFlowEntries.length }} step{{ workflowFlowEntries.length === 1 ? '' : 's' }}
                                </span>
                            </div>

                            <div v-if="workflowFlowEntries.length === 0"
                                class="rounded-xl border border-dashed border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 p-6 text-center text-sm text-gray-500 dark:text-gray-400">
                                No workflow activity recorded for this document yet.
                            </div>

                            <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2">
                                <div v-for="entry in workflowFlowEntries" :key="entry.key"
                                    class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-3">
                                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                        <div class="flex items-center gap-2 min-w-0">
                                            <span class="inline-flex w-5 h-5 items-center justify-center rounded-full bg-indigo-100 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300 text-[10px] font-bold flex-shrink-0">
                                                {{ entry.index + 1 }}
                                            </span>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-tight"
                                                :class="dmsUtils.getWorkflowBadgeClass(entry.action)">
                                                {{ entry.label }}
                                            </span>
                                        </div>
                                        <p class="text-[11px] text-gray-500 dark:text-gray-400 font-medium">
                                            {{ dmsUtils.formatDate(entry.date) }}
                                        </p>
                                    </div>

                                    <div class="mt-2 text-[13px] text-gray-700 dark:text-gray-300">
                                        <p v-if="entry.action === 'approve'">
                                            <span class="text-gray-400 font-medium">By:</span> {{ entry.from }}
                                        </p>
                                        <p v-else>
                                            <span class="text-gray-400 font-medium">From:</span> {{ entry.from }}
                                            <span v-if="entry.to">
                                                <span class="text-gray-400 font-medium mx-1">→</span>
                                                <span class="text-gray-400 font-medium">To:</span> {{ entry.to }}
                                            </span>
                                        </p>
                                        <p v-if="entry.remarks" class="mt-1.5 pl-3 border-l-2 border-gray-100 dark:border-gray-800 whitespace-pre-line leading-relaxed italic text-gray-500">
                                            {{ entry.remarks || 'No remarks' }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <template #footer>
                        <AppButton variant="secondary" @click="closeFlowModal" title="Close flow details">Close</AppButton>
                    </template>
                </AppTeleport>

                <!-- Apply Workflow Modal -->
                <AppTeleport v-model="showApplyWorkflowModal" title="Apply Workflow" size="md" @close="closeApplyWorkflowModal">
                    <div class="space-y-4">
                        <div v-if="applyWorkflowTarget" class="rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 p-3">
                            <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Document</p>
                            <p class="mt-1 text-sm font-medium text-gray-900 dark:text-gray-100">
                                {{ applyWorkflowTarget.name }}
                            </p>
                        </div>

                        <!-- Search -->
                        <div class="space-y-1.5">
                            <label class="text-sm font-medium">Select Workflow <span class="text-red-500">*</span></label>
                            <div class="relative">
                                <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 pointer-events-none" />
                                <input
                                    v-model="applyWorkflowSearch"
                                    type="text"
                                    placeholder="Search workflows..."
                                    class="w-full pl-9 pr-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                            </div>
                        </div>

                        <!-- Workflow list -->
                        <div class="space-y-2 max-h-72 overflow-y-auto pr-0.5">
                            <p v-if="filteredApplyWorkflows.length === 0" class="text-sm text-gray-400 italic text-center py-6">
                                {{ applyWorkflowSearch ? 'No workflows match your search.' : 'No active workflows available.' }}
                            </p>
                            <button
                                v-for="workflow in filteredApplyWorkflows"
                                :key="workflow.id"
                                type="button"
                                @click="applyWorkflowSelected = workflow.id"
                                :class="[
                                    'w-full text-left px-4 py-3 rounded-xl border transition-colors',
                                    applyWorkflowSelected === workflow.id
                                        ? 'border-indigo-500 bg-indigo-50 dark:bg-indigo-900/20'
                                        : 'border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 hover:border-indigo-300 dark:hover:border-indigo-700 hover:bg-gray-50 dark:hover:bg-gray-800/50',
                                ]">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center gap-2">
                                            <GitBranch :class="['w-4 h-4 flex-shrink-0', applyWorkflowSelected === workflow.id ? 'text-indigo-500' : 'text-gray-400']" />
                                            <p :class="['text-sm font-medium truncate', applyWorkflowSelected === workflow.id ? 'text-indigo-700 dark:text-indigo-300' : 'text-gray-900 dark:text-gray-100']">
                                                {{ workflow.name }}
                                            </p>
                                        </div>
                                        <p v-if="workflow.description" class="mt-1 text-xs text-gray-500 dark:text-gray-400 line-clamp-2 pl-6">
                                            {{ workflow.description }}
                                        </p>
                                    </div>
                                    <div class="flex-shrink-0 flex flex-col items-end gap-1">
                                        <span class="inline-flex items-center gap-1 bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 text-xs font-medium px-2 py-0.5 rounded-full">
                                            {{ workflow.steps_count ?? workflow.steps?.length ?? 0 }} steps
                                        </span>
                                        <div v-if="applyWorkflowSelected === workflow.id" class="w-4 h-4 rounded-full bg-indigo-500 flex items-center justify-center">
                                            <svg class="w-2.5 h-2.5 text-white" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                                            </svg>
                                        </div>
                                    </div>
                                </div>
                            </button>
                        </div>

                        <p v-if="applyWorkflowError" class="text-sm text-red-500">{{ applyWorkflowError }}</p>
                    </div>
                    <template #footer>
                        <AppButton variant="secondary" @click="closeApplyWorkflowModal">Cancel</AppButton>
                        <AppButton variant="primary" :loading="applyWorkflowSaving" :disabled="!applyWorkflowSelected" @click="submitApplyWorkflow">
                            <GitBranch class="w-4 h-4" /> Apply Workflow
                        </AppButton>
                    </template>
                </AppTeleport>

                <!-- Comments Modal -->
                <AppTeleport v-model="showCommentsModal" :title="`Comments — ${commentsTarget?.name || ''}`" size="lg" @close="closeCommentsModal">
                    <div class="space-y-4">

                        <!-- Comment thread -->
                        <div class="space-y-3 max-h-96 overflow-y-auto pr-0.5">
                            <div v-if="commentsLoading" class="flex items-center justify-center py-10">
                                <Loader2 class="w-5 h-5 animate-spin text-gray-400" />
                            </div>
                            <div v-else-if="comments.length === 0"
                                class="rounded-xl border border-dashed border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 p-6 text-center">
                                <MessageSquare class="w-7 h-7 text-gray-300 dark:text-gray-600 mx-auto mb-2" />
                                <p class="text-sm text-gray-400">No comments yet. Be the first to comment.</p>
                            </div>
                            <template v-else>
                                <div v-for="comment in comments" :key="comment.id"
                                    class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 overflow-hidden">

                                    <!-- Comment header -->
                                    <div class="flex items-center justify-between gap-3 px-4 py-2.5 bg-gray-50 dark:bg-gray-800 border-b border-gray-100 dark:border-gray-700">
                                        <div class="flex items-center gap-2">
                                            <div class="w-6 h-6 rounded-full bg-indigo-100 dark:bg-indigo-900/40 text-indigo-600 dark:text-indigo-400 flex items-center justify-center text-xs font-bold flex-shrink-0">
                                                {{ (comment.user?.name || '?').charAt(0).toUpperCase() }}
                                            </div>
                                            <span class="text-sm font-medium text-gray-900 dark:text-gray-100">
                                                {{ comment.user?.name || '—' }}
                                            </span>
                                            <span v-if="comment.is_edited"
                                                class="text-xs text-gray-400 italic">(edited)</span>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <span class="text-xs text-gray-400">{{ dmsUtils.formatDate(comment.created_at) }}</span>
                                            <!-- Edit / Delete own comment -->
                                            <button v-if="canEditComment(comment)"
                                                @click="startEditComment(comment)"
                                                class="p-1 rounded text-gray-400 hover:text-indigo-500 transition-colors">
                                                <Pencil class="w-3.5 h-3.5" />
                                            </button>
                                            <button v-if="canDeleteComment(comment)"
                                                @click="deleteComment(comment)"
                                                class="p-1 rounded text-gray-400 hover:text-red-500 transition-colors">
                                                <X class="w-3.5 h-3.5" />
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Comment body -->
                                    <div class="px-4 py-3">
                                        <!-- Edit inline -->
                                        <template v-if="editingCommentId === comment.id">
                                            <textarea
                                                v-model="editCommentBody"
                                                rows="3"
                                                class="w-full px-3 py-2 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition resize-none" />
                                            <div class="flex items-center gap-2 mt-2">
                                                <AppButton variant="primary" size="xs" :loading="commentSaving" @click="submitEditComment(comment)">
                                                    Save
                                                </AppButton>
                                                <AppButton variant="secondary" size="xs" @click="cancelEditComment">
                                                    Cancel
                                                </AppButton>
                                            </div>
                                        </template>
                                        <p v-else class="text-sm text-gray-700 dark:text-gray-300 whitespace-pre-wrap leading-relaxed">
                                            {{ comment.body }}
                                        </p>
                                    </div>

                                    <!-- Replies -->
                                    <div v-if="comment.replies?.length"
                                        class="border-t border-gray-100 dark:border-gray-800 divide-y divide-gray-100 dark:divide-gray-800">
                                        <div v-for="reply in comment.replies" :key="reply.id"
                                            class="px-4 py-3 pl-8 bg-gray-50/50 dark:bg-gray-800/30">
                                            <div class="flex items-center justify-between gap-2 mb-1.5">
                                                <div class="flex items-center gap-2">
                                                    <div class="w-5 h-5 rounded-full bg-sky-100 dark:bg-sky-900/40 text-sky-600 dark:text-sky-400 flex items-center justify-center text-[10px] font-bold flex-shrink-0">
                                                        {{ (reply.user?.name || '?').charAt(0).toUpperCase() }}
                                                    </div>
                                                    <span class="text-xs font-medium text-gray-800 dark:text-gray-200">
                                                        {{ reply.user?.name || '—' }}
                                                    </span>
                                                    <span v-if="reply.is_edited" class="text-xs text-gray-400 italic">(edited)</span>
                                                </div>
                                                <div class="flex items-center gap-1.5">
                                                    <span class="text-xs text-gray-400">{{ dmsUtils.formatDate(reply.created_at) }}</span>
                                                    <button v-if="canDeleteComment(reply)"
                                                        @click="deleteComment(reply)"
                                                        class="p-0.5 rounded text-gray-400 hover:text-red-500 transition-colors">
                                                        <X class="w-3 h-3" />
                                                    </button>
                                                </div>
                                            </div>
                                            <p class="text-xs text-gray-600 dark:text-gray-400 whitespace-pre-wrap leading-relaxed">
                                                {{ reply.body }}
                                            </p>
                                        </div>
                                    </div>

                                    <!-- Reply input -->
                                    <div class="border-t border-gray-100 dark:border-gray-800 px-4 py-2.5">
                                        <div v-if="replyingToId === comment.id" class="space-y-2">
                                            <textarea
                                                v-model="replyBody"
                                                rows="2"
                                                placeholder="Write a reply..."
                                                class="w-full px-3 py-2 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition resize-none" />
                                            <div class="flex items-center gap-2">
                                                <AppButton variant="primary" size="xs" :loading="commentSaving" @click="submitReply(comment)">
                                                    Reply
                                                </AppButton>
                                                <AppButton variant="secondary" size="xs" @click="replyingToId = null">
                                                    Cancel
                                                </AppButton>
                                            </div>
                                        </div>
                                        <button v-else
                                            @click="replyingToId = comment.id; replyBody = ''"
                                            class="text-xs text-gray-400 hover:text-indigo-500 dark:hover:text-indigo-400 transition-colors flex items-center gap-1">
                                            <CornerDownRight class="w-3.5 h-3.5" />
                                            Reply
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <!-- New comment input -->
                        <div class="border-t border-gray-200 dark:border-gray-700 pt-4 space-y-2">
                            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Add a comment</label>
                            <textarea
                                v-model="newCommentBody"
                                rows="3"
                                placeholder="Write a comment..."
                                class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition resize-none" />
                            <p v-if="commentError" class="text-xs text-red-500">{{ commentError }}</p>
                        </div>
                    </div>
                    <template #footer>
                        <AppButton variant="secondary" @click="closeCommentsModal">Close</AppButton>
                        <AppButton variant="primary" :loading="commentSaving" :disabled="!newCommentBody.trim()" @click="submitComment">
                            <MessageSquare class="w-4 h-4" /> Post Comment
                        </AppButton>
                    </template>
                </AppTeleport>

                <!-- Share Link Modal -->
                <AppTeleport v-model="showShareModal" :title="`Share — ${shareTarget?.name || ''}`" size="md" @close="showShareModal = false">
                    <div class="space-y-4">

                        <!-- Document info -->
                        <div v-if="shareTarget" class="rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 p-3">
                            <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Document</p>
                            <p class="mt-1 text-sm font-medium text-gray-900 dark:text-gray-100">{{ shareTarget.name }}</p>
                        </div>

                        <!-- Generate new link -->
                        <div class="flex items-end gap-3">
                            <div class="flex-1 space-y-1.5">
                                <label class="text-sm font-medium">Expires in (days)</label>
                                <select v-model="shareExpiryDays"
                                    class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition">
                                    <option :value="1">1 day</option>
                                    <option :value="3">3 days</option>
                                    <option :value="7">7 days</option>
                                    <option :value="14">14 days</option>
                                    <option :value="30">30 days</option>
                                    <option :value="null">Never</option>
                                </select>
                            </div>
                            <AppButton variant="primary" :loading="shareSaving" @click="generateShareLink">
                                <Link class="w-4 h-4" /> Generate Link
                            </AppButton>
                        </div>

                        <!-- Existing links -->
                        <div class="space-y-2">
                            <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Active Links</p>

                            <div v-if="shareLoading" class="flex items-center justify-center py-6">
                                <Loader2 class="w-5 h-5 animate-spin text-gray-400" />
                            </div>

                            <div v-else-if="shareLinks.length === 0"
                                class="rounded-xl border border-dashed border-gray-200 dark:border-gray-700 p-5 text-center">
                                <p class="text-sm text-gray-400">No active share links. Generate one above.</p>
                            </div>

                            <div v-else class="space-y-2">
                                <div v-for="link in shareLinks" :key="link.id"
                                    class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-3 space-y-2">
                                    <!-- Link URL -->
                                    <div class="flex items-center gap-2">
                                        <code class="flex-1 text-xs bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg px-3 py-2 truncate text-gray-600 dark:text-gray-400">
                                            {{ getShareUrl(link.token) }}
                                        </code>
                                        <button @click="copyShareLink(link.token)"
                                            class="p-2 rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800 text-gray-500 hover:text-indigo-600 transition-colors"
                                            title="Copy link">
                                            <Copy class="w-4 h-4" />
                                        </button>
                                    </div>
                                    <!-- Meta -->
                                    <div class="flex items-center justify-between gap-2 text-xs text-gray-500 dark:text-gray-400">
                                        <div class="flex items-center gap-3">
                                            <span>By {{ link.creator?.name || '—' }}</span>
                                            <span v-if="link.expires_at" class="flex items-center gap-1">
                                                Expires {{ dmsUtils.formatDate(link.expires_at) }}
                                            </span>
                                            <span v-else>Never expires</span>
                                            <span v-if="link.access_count > 0">
                                                {{ link.access_count }} view{{ link.access_count > 1 ? 's' : '' }}
                                            </span>
                                        </div>
                                        <button @click="revokeShareLink(link)"
                                            class="text-xs text-red-400 hover:text-red-600 transition-colors">
                                            Revoke
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <template #footer>
                        <AppButton variant="secondary" @click="showShareModal = false">Close</AppButton>
                    </template>
                </AppTeleport>

                <!-- Version History Modal -->
                <AppTeleport v-model="showVersionsModal" :title="`Version History — ${versionsTarget?.name || ''}`" size="lg"   
                @close="closeVersionsModal">
                    <div class="space-y-5">

                        <!-- Document info -->
                        <div v-if="versionsTarget" class="rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 p-3 flex items-center justify-between gap-3">
                            <div>
                                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Current Version</p>
                                <p class="mt-0.5 text-sm font-medium text-gray-900 dark:text-gray-100">
                                    {{ versionsTarget.name }}
                                </p>
                            </div>
                            <span v-if="currentVersion"
                                class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400">
                                {{ currentVersion.version_label ?? `v${currentVersion.major}.${currentVersion.minor}` }}
                            </span>
                        </div>

                        <!-- Upload new version form -->
                        <div class="rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
                            <div class="px-4 py-3 bg-gray-50 dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
                                <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">Upload New Version</p>
                                <button @click="showUploadForm = !showUploadForm"
                                    class="text-xs text-indigo-500 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors">
                                    {{ showUploadForm ? 'Cancel' : 'Upload' }}
                                </button>
                            </div>

                            <div v-if="showUploadForm" class="p-4 space-y-4">
                                <!-- File picker -->
                                <div class="space-y-1.5">
                                    <label class="text-sm font-medium">File <span class="text-red-500">*</span></label>
                                    <label class="flex items-center gap-3 w-full rounded-xl border border-dashed border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 px-4 py-3 cursor-pointer hover:border-indigo-400 hover:bg-indigo-50/50 dark:hover:bg-indigo-900/10 transition">
                                        <UploadIcon class="w-5 h-5 text-gray-400 flex-shrink-0" />
                                        <div class="min-w-0">
                                            <p class="text-sm font-medium truncate">
                                                {{ versionForm.file?.name || 'Choose a file to upload' }}
                                            </p>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">Any file type up to 50MB</p>
                                        </div>
                                        <input :key="versionFileInputKey" type="file" class="hidden" @change="handleVersionFileChange" />
                                    </label>
                                </div>

                                <!-- Change summary -->
                                <div class="space-y-1.5">
                                    <label class="text-sm font-medium">Change Summary</label>
                                    <input
                                        v-model="versionForm.change_summary"
                                        type="text"
                                        placeholder="e.g. Updated section 3, fixed typos"
                                        class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                                </div>

                                <!-- Bump type -->
                                <div class="space-y-1.5">
                                    <label class="text-sm font-medium">Version Bump</label>
                                    <div class="flex items-center gap-3">
                                        <label class="flex items-center gap-2 cursor-pointer">
                                            <input type="radio" v-model="versionForm.bump" value="minor"
                                                class="text-indigo-600 focus:ring-indigo-500/50" />
                                            <span class="text-sm text-gray-700 dark:text-gray-300">Minor</span>
                                            <span class="text-xs text-gray-400">
                                                ({{ nextMinorLabel }})
                                            </span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer">
                                            <input type="radio" v-model="versionForm.bump" value="major"
                                                class="text-indigo-600 focus:ring-indigo-500/50" />
                                            <span class="text-sm text-gray-700 dark:text-gray-300">Major</span>
                                            <span class="text-xs text-gray-400">
                                                ({{ nextMajorLabel }})
                                            </span>
                                        </label>
                                    </div>
                                    <p class="text-xs text-gray-400">
                                        Use major for significant rewrites, minor for small edits.
                                    </p>
                                </div>

                                <p v-if="versionError" class="text-sm text-red-500">{{ versionError }}</p>

                                <AppButton variant="primary" :loading="versionSaving" :disabled="!versionForm.file" @click="submitNewVersion">
                                    <UploadIcon class="w-4 h-4" /> Upload Version
                                </AppButton>
                            </div>
                        </div>

                        <!-- Version history list -->
                        <div class="space-y-2">
                            <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">History</p>

                            <div v-if="versionsLoading" class="flex items-center justify-center py-8">
                                <Loader2 class="w-5 h-5 animate-spin text-gray-400" />
                            </div>

                            <div v-else-if="versions.length === 0"
                                class="rounded-xl border border-dashed border-gray-200 dark:border-gray-700 p-5 text-center">
                                <p class="text-sm text-gray-400">No version history yet.</p>
                            </div>

                            <div v-else class="space-y-2">
                                <div v-for="version in versions" :key="version.id"
                                    :class="[
                                        'rounded-xl border p-3 transition-colors',
                                        version.is_current
                                            ? 'border-indigo-300 dark:border-indigo-700 bg-indigo-50/50 dark:bg-indigo-900/10'
                                            : 'border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900',
                                    ]">
                                    <div class="flex items-start justify-between gap-3">
                                        <!-- Left: version badge + current indicator -->
                                        <div class="flex items-center gap-2">
                                            <span :class="[
                                                'inline-flex items-center px-2 py-0.5 rounded text-xs font-bold',
                                                version.is_current
                                                    ? 'bg-indigo-100 dark:bg-indigo-900/40 text-indigo-600 dark:text-indigo-400'
                                                    : 'bg-gray-100 dark:bg-gray-800 text-gray-500 dark:text-gray-400',
                                            ]">
                                                {{ version.version_label ?? `v${version.major}.${version.minor}` }}
                                            </span>
                                            <span v-if="version.is_current"
                                                class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-green-50 dark:bg-green-900/30 text-green-600 dark:text-green-400">
                                                Current
                                            </span>
                                        </div>

                                        <!-- Right: action buttons -->
                                        <div class="flex items-center gap-1 flex-shrink-0">
                                            <!-- Download -->
                                            <a v-if="version.file_url"
                                                :href="version.file_url"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                title="Download this version"
                                                class="p-1.5 rounded-lg text-gray-400 hover:text-indigo-600 hover:bg-indigo-50 dark:hover:bg-indigo-900/20 dark:hover:text-indigo-400 transition-colors">
                                                <Download class="w-4 h-4" />
                                            </a>

                                            <!-- Restore (non-current, admin only) -->
                                            <button
                                                v-if="!version.is_current && isSuperAdmin"
                                                @click="confirmRestoreVersion(version)"
                                                title="Restore this version"
                                                class="p-1.5 rounded-lg text-gray-400 hover:text-amber-600 hover:bg-amber-50 dark:hover:bg-amber-900/20 dark:hover:text-amber-400 transition-colors">
                                                <RotateCcw class="w-4 h-4" />
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Meta -->
                                    <div class="mt-2 space-y-0.5">
                                        <p v-if="version.change_summary"
                                            class="text-xs text-gray-600 dark:text-gray-400 italic">
                                            {{ version.change_summary }}
                                        </p>
                                        <div class="flex items-center gap-2 text-xs text-gray-400">
                                            <span>{{ version.uploaded_by?.name || '—' }}</span>
                                            <span>·</span>
                                            <span>{{ dmsUtils.formatDate(version.created_at) }}</span>
                                            <span v-if="version.file_size">·</span>
                                            <span v-if="version.file_size">{{ dmsUtils.formatFileSize(version.file_size) }}</span>
                                        </div>
                                    </div>

                                    <!-- Inline restore confirmation replaces the separate block below -->
                                    <div v-if="restoreTarget?.id === version.id"
                                        class="mt-3 flex items-center gap-2 p-2.5 rounded-lg bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800">
                                        <AlertCircle class="w-4 h-4 text-amber-500 flex-shrink-0" />
                                        <p class="text-xs text-amber-700 dark:text-amber-400 flex-1">
                                            Restore {{ version.version_label ?? `v${version.major}.${version.minor}` }} as current?
                                        </p>
                                        <AppButton variant="primary" size="xs" :loading="versionSaving" @click="submitRestoreVersion">
                                            Confirm
                                        </AppButton>
                                        <AppButton variant="secondary" size="xs" @click="restoreTarget = null">
                                            Cancel
                                        </AppButton>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Restore confirmation -->
                        <div v-if="restoreTarget"
                            class="rounded-xl border border-amber-200 dark:border-amber-800 bg-amber-50 dark:bg-amber-900/20 p-4 space-y-3">
                            <p class="text-sm text-amber-700 dark:text-amber-400">
                                Restore <span class="font-semibold">{{ restoreTarget.version_label ?? `v${restoreTarget.major}.${restoreTarget.minor}` }}</span> as the current version?
                            </p>
                            <div class="flex items-center gap-2">
                                <AppButton variant="primary" size="xs" :loading="versionSaving" @click="submitRestoreVersion">
                                    Confirm Restore
                                </AppButton>
                                <AppButton variant="secondary" size="xs" @click="restoreTarget = null">
                                    Cancel
                                </AppButton>
                            </div>
                        </div>

                    </div>
                    <template #footer>
                        <AppButton variant="secondary" @click="closeVersionsModal">Close</AppButton>
                    </template>
                </AppTeleport>

                <DocumentSignatureModal
                    v-model="showSignatureModal"
                    :document="signatureTarget"
                    @signed="onSigned" />
            </template>
        </div>
    </AppLayout>
</template>

<script setup>
import AppInput from '@/components/ui/AppInput.vue'
import { ref, onMounted, onUnmounted, computed } from 'vue'
import { useRouter } from 'vue-router'
import AppLayout from '@/layouts/AppLayout.vue'
import DocumentSignatureModal from '@/components/dms/DocumentSignatureModal.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import { Archive, ExternalLink, Eye, FileText, GitBranch, Loader2, Lock, Pencil, PlusCircle, Search, PenLine, Trash2, Upload, MoreVertical, MessageSquare, CornerDownRight, Share2, Copy, Link, History, Upload as UploadIcon, Download, RotateCcw, AlertCircle } from 'lucide-vue-next'

import { useDocuments }            from '@/composables/dms/useDocuments'
import { useDocumentPermissions }  from '@/composables/dms/useDocumentPermissions'
import { useDocumentCrud }         from '@/composables/dms/useDocumentCrud'
import { useDocumentWorkflow }     from '@/composables/dms/useDocumentWorkflow'
import { useDocumentComments }     from '@/composables/dms/useDocumentComments'
import { useDocumentVersions } from '@/composables/dms/useDocumentVersions'
import * as dmsUtils from '@/utils/dms'
import api from '@/lib/axios'

const router = useRouter()

const pageTitle = computed(() => isMyDocumentsMode.value ? 'My Documents' : 'Manage Documents')
const pageSubtitle = computed(() => isMyDocumentsMode.value
    ? 'Documents assigned to you or created by you'
    : 'All document records')

const {
    documents, categories, loading, search, categoryFilter,
    categoryOptions, filteredDocuments,
    getDocumentKey, upsertDocument, removeDocument,
    fetchDocuments, fetchCategories,
} = useDocuments()

const {
    showCommentsModal, commentsTarget, comments, commentsLoading,
    commentSaving, commentError, newCommentBody,
    replyingToId, replyBody,
    editingCommentId, editCommentBody,
    openComments, closeCommentsModal, submitComment,
    submitReply, startEditComment, cancelEditComment, submitEditComment,
    deleteComment, canEditComment, canDeleteComment,
} = useDocumentComments()

const {
    showVersionsModal, versionsTarget, versions, versionsLoading,
    versionSaving, versionError, showUploadForm, versionFileInputKey,
    versionForm, currentVersion, nextMinorLabel, nextMajorLabel,
    restoreTarget,
    openVersions, closeVersionsModal, handleVersionFileChange,
    submitNewVersion, confirmRestoreVersion, submitRestoreVersion,
} = useDocumentVersions(getDocumentKey, upsertDocument)

const {
    isSuperAdmin, canViewDocuments, canCreateDocument,
    isFinalized, canEditDocumentItem, canDeleteDocumentItem, canCommentDocument,
    canApplyWorkflow, canArchiveDocumentItem, isMyDocumentsMode, canPermanentlyDeleteDocumentItem
} = useDocumentPermissions()

const {
    showModal, editMode, editSource, modalForm, modalSaving, modalError, fileInputKey,
    showDeleteModal, deleteTarget, deleteSaving,
    openCreate, openEdit, closeModal, handleFileChange, saveDocument,
    confirmDelete, closeDeleteModal, doDelete, showArchiveModal, archiveTarget, archiveSaving, archiveForm,
    confirmArchive, closeArchiveModal, doArchive,
    showPermanentDeleteModal, permanentDeleteTarget, permanentDeleteSaving,
    permanentDeleteConfirmText, confirmPermanentDelete,
    closePermanentDeleteModal, doPermanentDelete,
} = useDocumentCrud(getDocumentKey, upsertDocument, removeDocument)

const {
    getAvailableTransitions, fetchAvailableTransitions,
    showWorkflowModal, selectedTransition, transitionAssignableUsers,
    transitionUsersLoading, workflowSaving, workflowError, workflowForm,
    workflowTitle, workflowSubmitLabel, workflowTarget,
    openTransition, closeWorkflowModal, submitWorkflow,
    showFlowModal, flowTarget, flowModalTitle, workflowFlowEntries,
    openFlowDetails, closeFlowModal,
    showApplyWorkflowModal, applyWorkflowTarget,
    applyWorkflowSelected, applyWorkflowSearch, applyWorkflowSaving,
    applyWorkflowError, filteredApplyWorkflows,
    fetchWorkflows, openApplyWorkflow, closeApplyWorkflowModal, submitApplyWorkflow,
    showSignatureModal, signatureTarget, signatureLoading,
    openSignature, viewSignature, onSigned,
    showShareModal, shareTarget, shareLinks, shareLoading, shareSaving, shareExpiryDays,
    openShare, generateShareLink, revokeShareLink, copyShareLink
} = useDocumentWorkflow(getDocumentKey, upsertDocument)

const activeMenuId = ref(null)
const getShareUrl = (token) => `${api.defaults.baseURL}/api/share/${token}`

const toggleActionsMenu = async (doc) => {
    const key = getDocumentKey(doc)
    if (activeMenuId.value === key) { activeMenuId.value = null; return }
    activeMenuId.value = key
    await fetchAvailableTransitions(doc)
}

const closeActionsMenu = () => { activeMenuId.value = null }
const openDocumentDetails = document => {
    if (document.document_type === 'memo') {
        router.push(`/docs/memos/${getDocumentKey(document)}`)
        return
    }
    openFlowDetails(document)
}

const handleClickOutside = (e) => {
    if (activeMenuId.value && !e.target.closest('.relative'))
        activeMenuId.value = null
}

onMounted(async () => {
    await Promise.all([fetchCategories(), fetchDocuments(), fetchWorkflows()])
    document.addEventListener('click', handleClickOutside)
})

onUnmounted(() => {
    document.removeEventListener('click', handleClickOutside)
})
</script>

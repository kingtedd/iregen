<template>
    <div class="space-y-5">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl font-semibold text-gray-800">Data Sources</h1>
                <p class="text-gray-500 text-sm mt-0.5">Manage database connections for your data pipeline</p>
            </div>
            <button @click="openCreate" class="btn-primary">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Add Source
            </button>
        </div>

        <!-- Loading -->
        <div v-if="loading" class="text-center text-gray-400 py-12">Loading...</div>

        <!-- Table -->
        <div v-else class="bg-white border border-gray-200 rounded-lg shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-200">
                            <th class="text-left px-4 py-3 font-semibold text-gray-600">Name</th>
                            <th class="text-left px-4 py-3 font-semibold text-gray-600">Driver</th>
                            <th class="text-left px-4 py-3 font-semibold text-gray-600">Host</th>
                            <th class="text-left px-4 py-3 font-semibold text-gray-600">Port</th>
                            <th class="text-left px-4 py-3 font-semibold text-gray-600">Database</th>
                            <th class="text-center px-4 py-3 font-semibold text-gray-600">Status</th>
                            <th class="text-center px-4 py-3 font-semibold text-gray-600">Last Test</th>
                            <th class="text-right px-4 py-3 font-semibold text-gray-600">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="ds in sources" :key="ds.id" class="border-b border-gray-100 hover:bg-gray-50 transition">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <span class="text-base">{{ driverIcon(ds.config?.driver) }}</span>
                                    <span class="font-medium text-gray-800">{{ ds.name }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="badge bg-gray-100 text-gray-600 text-xs uppercase">{{ ds.config?.driver ?? '-' }}</span>
                            </td>
                            <td class="px-4 py-3 text-gray-600 font-mono text-xs">{{ ds.config?.host || '-' }}</td>
                            <td class="px-4 py-3 text-gray-600 font-mono text-xs">{{ ds.config?.port ?? '-' }}</td>
                            <td class="px-4 py-3 text-gray-600 font-mono text-xs">{{ ds.config?.database ?? '-' }}</td>
                            <td class="px-4 py-3 text-center">
                                <span :class="ds.is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500'"
                                      class="badge text-xs">{{ ds.is_active ? 'Active' : 'Inactive' }}</span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <template v-if="ds.last_tested_at">
                                    <span :class="ds.last_test_ok ? 'text-green-600' : 'text-red-500'" class="text-xs">
                                        {{ ds.last_test_ok ? '✓ OK' : '✗ Fail' }}
                                    </span>
                                    <span class="text-gray-400 text-xs block">{{ formatDate(ds.last_tested_at) }}</span>
                                </template>
                                <span v-else class="text-gray-400 text-xs">Never</span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-1">
                                    <button @click="testSource(ds)" :disabled="testingId === ds.id" 
                                            class="btn-icon text-blue-600 hover:bg-blue-50" 
                                            :title="testingId === ds.id ? 'Testing...' : 'Test Connection & Query'">
                                        <svg v-if="testingId !== ds.id" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5.25 5.653c0-.856.917-1.398 1.667-.986l11.54 6.348a1.125 1.125 0 010 1.971l-11.54 6.347a1.125 1.125 0 01-1.667-.985V5.653z" />
                                        </svg>
                                        <svg v-else class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                        </svg>
                                    </button>
                                    <button @click="openEdit(ds)" class="btn-icon" title="Edit">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125" />
                                        </svg>
                                    </button>
                                    <button @click="confirmDelete(ds)" class="btn-icon text-red-400 hover:bg-red-50" title="Delete">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!sources.length">
                            <td colspan="8" class="px-4 py-12 text-center text-gray-400">No data sources configured</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal -->
        <Modal v-if="showModal" :title="editing ? 'Edit Data Source' : 'New Data Source'" @close="showModal = false">
            <form @submit.prevent="save" class="space-y-4">
                <FormField label="Name">
                    <input v-model="form.name" type="text" class="input-field" placeholder="My Production DB" required />
                </FormField>

                <!-- Driver Template Selector -->
                <FormField label="Database Driver">
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        <button v-for="tpl in driverTemplates" :key="tpl.driver" type="button"
                                @click="applyDriverTemplate(tpl)"
                                :class="form.config.driver === tpl.driver ? 'border-blue-500 bg-blue-50' : 'border-gray-200 hover:border-gray-300'"
                                class="p-3 border rounded-lg text-center transition">
                            <div class="text-2xl mb-1">{{ tpl.icon }}</div>
                            <div class="text-xs font-medium text-gray-700">{{ tpl.label }}</div>
                            <div class="text-xs text-gray-400">Port: {{ tpl.port }}</div>
                        </button>
                    </div>
                </FormField>

                <!-- Database config fields -->
                <div class="grid grid-cols-2 gap-3">
                    <FormField label="Host" class="col-span-2">
                        <input v-model="form.config.host" type="text" class="input-field" placeholder="127.0.0.1" required />
                    </FormField>
                    <FormField label="Port">
                        <input v-model="form.config.port" type="number" class="input-field" placeholder="3306" />
                    </FormField>
                    <FormField label="Database">
                        <input v-model="form.config.database" type="text" class="input-field" placeholder="mydb" required />
                    </FormField>
                    <FormField label="Username">
                        <input v-model="form.config.username" type="text" class="input-field" placeholder="root" />
                    </FormField>
                    <FormField label="Password">
                        <input v-model="form.config.password" type="password" class="input-field" placeholder="••••••" />
                    </FormField>
                </div>

                <!-- SQL Query -->
                <FormField label="SQL Query (Optional)">
                    <div class="relative">
                        <textarea v-model="form.sql_query" rows="5" class="input-field font-mono text-sm" 
                                  placeholder="SELECT * FROM table_name WHERE date BETWEEN :start_date AND :end_date"></textarea>
                        <div class="absolute top-2 right-2">
                            <button type="button" @click="showGlobalVarPicker = !showGlobalVarPicker" 
                                    class="text-xs bg-teal-50 text-teal-700 px-2 py-1 rounded border border-teal-200 hover:bg-teal-100 transition" 
                                    title="Insert Global Variable">
                                🌐 Variables
                            </button>
                        </div>
                    </div>
                    <p class="text-xs text-gray-500 mt-1">Use <code class="bg-gray-100 px-1 rounded">🌐 Variables</code> button to insert registered global variables. Only registered global variables are allowed as parameters.</p>
                    
                    <!-- Global Variable Picker -->
                    <div v-if="showGlobalVarPicker" class="mt-2 bg-teal-50 border border-teal-200 rounded-lg p-3">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-semibold text-teal-800">Available Global Variables</span>
                            <button type="button" @click="showGlobalVarPicker = false" class="text-teal-600 hover:text-teal-800">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                            </button>
                        </div>
                        <div v-if="globalVariables.length === 0" class="text-xs text-teal-600 py-2">No global variables defined. <a href="/global-variables" class="underline" target="_blank">Create one</a></div>
                        <div v-else class="grid grid-cols-2 gap-2 max-h-40 overflow-y-auto">
                            <button v-for="gv in globalVariables" :key="gv.id" type="button"
                                    @click="insertGlobalVar(gv)"
                                    class="text-left text-xs bg-white border border-teal-200 rounded px-2 py-1.5 hover:bg-teal-50 transition">
                                <span class="font-mono font-semibold text-teal-700">:{{ gv.name }}</span>
                                <span class="text-gray-500 ml-1 truncate">({{ gv.type }})</span>
                            </button>
                        </div>
                    </div>

                    <!-- Unregistered Variables Warning (shown after test) -->
                    <div v-if="formUnregisteredVars.length > 0" class="mt-3 bg-red-50 border border-red-200 rounded-lg p-3">
                        <div class="flex items-center gap-2 mb-2">
                            <span class="text-xs font-semibold text-red-800">⚠ Unregistered Variables Found</span>
                        </div>
                        <p class="text-xs text-red-600 mb-2">The following variables in your query are not registered as global variables:</p>
                        <div class="flex flex-wrap gap-2">
                            <span v-for="v in formUnregisteredVars" :key="v" class="text-xs bg-red-100 text-red-700 px-2 py-1 rounded font-mono">:{{ v }}</span>
                        </div>
                        <p class="text-xs text-red-500 mt-2">Please register them in <a href="/global-variables" class="underline font-semibold" target="_blank">Global Variables</a> first, or use the 🌐 Variables button to insert registered ones.</p>
                    </div>
                </FormField>

                <FormField label="Status">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input v-model="form.is_active" type="checkbox" class="w-4 h-4 rounded accent-blue-600" />
                        <span class="text-gray-600 text-sm">Active</span>
                    </label>
                </FormField>

                <div v-if="formError" class="bg-red-50 border border-red-200 rounded px-4 py-3 text-sm text-red-600">{{ formError }}</div>
                <div class="flex justify-end gap-3 pt-2">
                    <button type="button" @click="showModal = false" class="btn-secondary">Cancel</button>
                    <button type="submit" :disabled="saving" class="btn-primary">{{ saving ? 'Saving...' : editing ? 'Update' : 'Create' }}</button>
                </div>
            </form>
        </Modal>

        <!-- Test Result Modal -->
        <Teleport to="body">
            <div v-if="testResult || testingId" class="fixed inset-0 bg-black/50 z-[9999] flex items-center justify-center p-4">
                <div :class="[
                    'bg-white rounded-lg shadow-xl border-2 w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden',
                    !testResult ? 'border-blue-200' : testResult.ok ? 'border-green-200' : 'border-red-200'
                ]">
                <!-- Header -->
                <div :class="[
                    'px-6 py-4 border-b',
                    !testResult ? 'bg-blue-50 border-blue-200' : testResult.ok ? 'bg-green-50 border-green-200' : 'bg-red-50 border-red-200'
                ]">
                    <div class="flex items-center gap-3">
                        <!-- Loading spinner -->
                        <div v-if="!testResult" class="w-10 h-10 rounded-full bg-blue-100 flex items-center justify-center">
                            <svg class="w-6 h-6 animate-spin text-blue-600" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </div>
                        <!-- Result icon -->
                        <div v-else :class="[
                            'w-10 h-10 rounded-full flex items-center justify-center text-xl font-bold',
                            testResult.ok ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'
                        ]">
                            {{ testResult.ok ? '✓' : '✗' }}
                        </div>
                        <div>
                            <h3 :class="[
                                'text-lg font-semibold',
                                !testResult ? 'text-blue-700' : testResult.ok ? 'text-green-700' : 'text-red-700'
                            ]">
                                {{ !testResult ? 'Testing Connection...' : testResult.ok ? 'Test Successful' : 'Test Failed' }}
                            </h3>
                            <p class="text-sm text-gray-600">{{ testResult?.source_name || testingSourceName }}</p>
                        </div>
                    </div>
                </div>

                <!-- Body - Scrollable -->
                <div class="px-6 py-4 space-y-4 overflow-y-auto flex-1">
                    <!-- Loading State -->
                    <div v-if="!testResult" class="flex flex-col items-center justify-center py-12 space-y-4">
                        <div class="w-16 h-16 rounded-full bg-blue-50 flex items-center justify-center">
                            <svg class="w-10 h-10 animate-spin text-blue-500" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </div>
                        <div class="text-center">
                            <p class="text-gray-600 font-medium">Connecting to database...</p>
                            <p class="text-gray-400 text-sm mt-1">Please wait while we test the connection</p>
                        </div>
                    </div>

                    <!-- Result State -->
                    <template v-else>
                        <!-- Connection Info -->
                        <div class="bg-blue-50 border border-blue-200 rounded p-4 space-y-2">
                            <p class="text-xs font-semibold text-blue-600 uppercase tracking-wide">Connection Details</p>
                            <div class="grid grid-cols-3 gap-3 text-sm">
                                <div>
                                    <p class="text-gray-500 text-xs uppercase tracking-wide">Driver</p>
                                    <p class="text-gray-800 font-mono font-semibold">{{ testResult.driver || 'N/A' }}</p>
                                </div>
                                <div>
                                    <p class="text-gray-500 text-xs uppercase tracking-wide">Host</p>
                                    <p class="text-gray-800 font-mono font-semibold">{{ testResult.host || 'N/A' }}</p>
                                </div>
                                <div>
                                    <p class="text-gray-500 text-xs uppercase tracking-wide">Database</p>
                                    <p class="text-gray-800 font-mono font-semibold">{{ testResult.database || 'N/A' }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Connection Message -->
                        <div class="bg-gray-50 border border-gray-200 rounded p-3">
                            <p class="text-xs font-semibold text-gray-600 uppercase tracking-wide mb-2">Connection Status</p>
                            <p class="text-sm text-gray-700 font-mono">{{ testResult.message }}</p>
                        </div>

                        <!-- Query Result (if success) -->
                        <div v-if="testResult.query_result" class="bg-green-50 border border-green-200 rounded p-3">
                            <p class="text-xs font-semibold text-green-600 uppercase tracking-wide mb-2">Query Result</p>
                            <p class="text-sm text-green-700 mb-2">{{ testResult.query_result.count || 0 }} rows returned</p>
                            <div v-if="testResult.query_result.rows && testResult.query_result.rows.length > 0" class="border border-green-200 rounded-lg overflow-hidden max-h-64 overflow-y-auto">
                                <table class="w-full text-xs">
                                    <thead class="bg-green-50 sticky top-0">
                                        <tr>
                                            <th v-for="col in testResult.query_result.columns" :key="col" class="text-left px-3 py-2 font-semibold text-gray-600 border-b">{{ col }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="(row, idx) in testResult.query_result.rows.slice(0, 10)" :key="idx" class="border-b border-gray-100">
                                            <td v-for="col in testResult.query_result.columns" :key="col" class="px-3 py-2 text-gray-700">{{ row[col] ?? '-' }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                                <p v-if="testResult.query_result.rows.length > 10" class="text-xs text-gray-500 text-center py-2">Showing first 10 of {{ testResult.query_result.rows.length }} rows</p>
                            </div>
                        </div>

                        <!-- Query Error -->
                        <div v-if="testResult.query_error" class="bg-red-50 border border-red-200 rounded p-3">
                            <p class="text-xs font-semibold text-red-600 uppercase tracking-wide mb-2">Query Error</p>
                            <p class="text-sm text-red-700 font-mono">{{ testResult.query_error }}</p>
                            
                            <!-- Unregistered Variables List -->
                            <div v-if="testResult.unregistered_variables && testResult.unregistered_variables.length > 0" class="mt-3 pt-3 border-t border-red-200">
                                <p class="text-xs font-semibold text-red-800 mb-2">Unregistered Variables:</p>
                                <div class="flex flex-wrap gap-2">
                                    <span v-for="v in testResult.unregistered_variables" :key="v" class="text-xs bg-red-100 text-red-700 px-2 py-1 rounded font-mono">:{{ v }}</span>
                                </div>
                                <p class="text-xs text-red-600 mt-2">
                                    Please register these variables in <a href="/global-variables" class="underline font-semibold" target="_blank">Global Variables</a> before using them in queries.
                                </p>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Footer -->
                <div class="px-6 py-3 border-t border-gray-200 bg-gray-50 flex gap-2">
                    <button @click="testResult = null; testingId = null" :disabled="!testResult" class="ml-auto px-4 py-2 rounded text-sm font-medium text-gray-700 hover:bg-gray-200 transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                        {{ !testResult ? 'Testing...' : 'Close' }}
                    </button>
                </div>
                </div>
            </div>
        </Teleport>

        <ConfirmDialog v-if="showDeleteConfirm" title="Delete Data Source" :message="`Delete '${deletingItem?.name}'?`" @confirm="deleteSource" @cancel="showDeleteConfirm = false" />

        <!-- Query Modal -->
        <Modal v-if="showQueryModal" :title="`Query: ${querySource?.name}`" @close="showQueryModal = false" size="xl">
            <div class="space-y-4">
                <FormField label="SQL Query">
                    <textarea v-model="querySql" rows="8" class="input-field font-mono text-sm" placeholder="SELECT * FROM table_name WHERE date BETWEEN :start AND :end" @input="detectParams"></textarea>
                </FormField>

                <!-- Detected Parameters -->
                <div v-if="queryParams.length > 0" class="bg-amber-50 border border-amber-200 rounded-lg p-4">
                    <div class="flex items-center gap-2 mb-3">
                        <svg class="w-4 h-4 text-amber-600" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6z" />
                        </svg>
                        <span class="text-sm font-semibold text-amber-800">Parameters Detected ({{ queryParams.length }})</span>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div v-for="param in queryParams" :key="param" class="space-y-1">
                            <label class="text-xs font-medium text-amber-700">:{{ param }}</label>
                            <input v-model="queryParamValues[param]" type="text" class="input-field text-sm"
                                   :placeholder="getParamPlaceholder(param)"
                                   :class="isDateParam(param) ? 'border-amber-300' : ''" />
                            <span v-if="isDateParam(param)" class="text-xs text-amber-500">📅 Date/Time</span>
                        </div>
                    </div>
                </div>

                <div class="flex gap-2">
                    <button @click="executeQuery" :disabled="queryExecuting || hasEmptyParams" class="btn-primary">
                        {{ queryExecuting ? 'Executing...' : '▶ Execute' }}
                    </button>
                    <button @click="saveAsVariable" :disabled="!queryResult || queryResult.count === 0" class="btn-secondary">
                        💾 Save as Variable
                    </button>
                </div>
                <div v-if="hasEmptyParams" class="text-xs text-amber-600">⚠ Please fill in all parameter values before executing</div>
                <div v-if="queryError" class="bg-red-50 border border-red-200 rounded px-4 py-3 text-sm text-red-600">
                    {{ queryError }}
                    <div v-if="queryUnregisteredVars && queryUnregisteredVars.length > 0" class="mt-2 pt-2 border-t border-red-200">
                        <p class="text-xs font-semibold text-red-800 mb-1">Unregistered Variables:</p>
                        <div class="flex flex-wrap gap-2">
                            <span v-for="v in queryUnregisteredVars" :key="v" class="text-xs bg-red-100 text-red-700 px-2 py-1 rounded font-mono">:{{ v }}</span>
                        </div>
                        <p class="text-xs text-red-600 mt-2">
                            Please register these in <a href="/global-variables" class="underline font-semibold" target="_blank">Global Variables</a> first.
                        </p>
                    </div>
                </div>
                <div v-if="queryResult" class="space-y-2">
                    <div class="text-sm text-gray-600">
                        <span class="font-medium">{{ queryResult.count }}</span> rows returned
                    </div>
                    <div class="border border-gray-200 rounded-lg overflow-hidden max-h-96 overflow-y-auto">
                        <table class="w-full text-xs">
                            <thead class="bg-gray-50 sticky top-0">
                                <tr>
                                    <th v-for="col in queryResult.columns" :key="col" class="text-left px-3 py-2 font-semibold text-gray-600 border-b">{{ col }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(row, idx) in queryResult.rows" :key="idx" class="border-b border-gray-100">
                                    <td v-for="col in queryResult.columns" :key="col" class="px-3 py-2 text-gray-700">{{ row[col] ?? '-' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </Modal>

        <!-- Save as Variable Modal -->
        <Modal v-if="showSaveVariableModal" title="Save Query as Variable" @close="showSaveVariableModal = false">
            <form @submit.prevent="createVariable" class="space-y-4">
                <FormField label="Variable Name">
                    <input v-model="variableForm.name" type="text" class="input-field" placeholder="my_variable" required />
                </FormField>
                <FormField label="SQL Query (read-only)">
                    <textarea :value="variableForm.sql_query" rows="4" class="input-field font-mono text-sm bg-gray-50" readonly></textarea>
                </FormField>
                <div v-if="variableError" class="bg-red-50 border border-red-200 rounded px-4 py-3 text-sm text-red-600">{{ variableError }}</div>
                <div class="flex justify-end gap-3">
                    <button type="button" @click="showSaveVariableModal = false" class="btn-secondary">Cancel</button>
                    <button type="submit" :disabled="savingVariable" class="btn-primary">{{ savingVariable ? 'Saving...' : 'Save Variable' }}</button>
                </div>
            </form>
        </Modal>

        <!-- Variables Modal -->
        <Modal v-if="showVariablesModal" :title="`Variables: ${variablesSource?.name}`" @close="showVariablesModal = false" size="xl">
            <div class="space-y-4">
                <div class="flex justify-between items-center">
                    <p class="text-sm text-gray-600">Saved queries that can be reused across your application</p>
                    <button @click="openCreateVariable" class="btn-primary">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        Add Variable
                    </button>
                </div>
                <div v-if="variablesLoading" class="text-center text-gray-400 py-8">Loading variables...</div>
                <div v-else-if="variables.length === 0" class="text-center text-gray-400 py-8">No variables defined</div>
                <div v-else class="space-y-3">
                    <div v-for="v in variables" :key="v.id" class="border border-gray-200 rounded-lg p-4">
                        <div class="flex items-start justify-between mb-2">
                            <div>
                                <h4 class="font-semibold text-gray-800">{{ v.name }}</h4>
                                <code class="text-xs text-gray-500 font-mono">{{ v.sql_query }}</code>
                            </div>
                            <div class="flex gap-1">
                                <button @click="executeVariable(v)" :disabled="executingVariableId === v.id" class="btn-icon text-emerald-600 hover:bg-emerald-50" title="Execute">
                                    <svg v-if="executingVariableId !== v.id" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5.25 5.653c0-.856.917-1.398 1.667-.986l11.54 6.348a1.125 1.125 0 010 1.971l-11.54 6.347a1.125 1.125 0 01-1.667-.985V5.653z" />
                                    </svg>
                                    <svg v-else class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                </button>
                                <button @click="openEditVariable(v)" class="btn-icon" title="Edit">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125" />
                                    </svg>
                                </button>
                                <button @click="confirmDeleteVariable(v)" class="btn-icon text-red-400 hover:bg-red-50" title="Delete">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                        <div v-if="v.last_executed_at" class="text-xs text-gray-500">
                            Last executed: {{ formatDate(v.last_executed_at) }}
                            <span v-if="v.last_result" class="ml-2">({{ v.last_result.count }} rows)</span>
                        </div>
                        
                        <!-- Parameter inputs for variable execution -->
                        <div v-if="variableParams[v.id] && variableParams[v.id].length > 0" class="mt-3 bg-amber-50 border border-amber-200 rounded-lg p-3">
                            <div class="text-xs font-semibold text-amber-800 mb-2">Parameters:</div>
                            <div class="grid grid-cols-2 gap-2">
                                <div v-for="param in variableParams[v.id]" :key="param" class="space-y-1">
                                    <label class="text-xs font-medium text-amber-700">:{{ param }}</label>
                                    <input v-model="variableParamValues[v.id][param]" type="text" class="input-field text-xs"
                                           :placeholder="getParamPlaceholder(param)" />
                                </div>
                            </div>
                        </div>
                        
                        <div v-if="variableResultId === v.id && variableResult" class="mt-3 border border-gray-200 rounded-lg overflow-hidden max-h-64 overflow-y-auto">
                            <table class="w-full text-xs">
                                <thead class="bg-gray-50 sticky top-0">
                                    <tr>
                                        <th v-for="col in variableResult.columns" :key="col" class="text-left px-3 py-2 font-semibold text-gray-600 border-b">{{ col }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(row, idx) in variableResult.rows" :key="idx" class="border-b border-gray-100">
                                        <td v-for="col in variableResult.columns" :key="col" class="px-3 py-2 text-gray-700">{{ row[col] ?? '-' }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </Modal>

        <!-- Create/Edit Variable Modal -->
        <Modal v-if="showVariableFormModal" :title="editingVariable ? 'Edit Variable' : 'New Variable'" @close="showVariableFormModal = false">
            <form @submit.prevent="saveVariable" class="space-y-4">
                <FormField label="Variable Name">
                    <input v-model="variableForm.name" type="text" class="input-field" placeholder="my_variable" required />
                </FormField>
                <FormField label="SQL Query">
                    <textarea v-model="variableForm.sql_query" rows="6" class="input-field font-mono text-sm" placeholder="SELECT * FROM table_name" required></textarea>
                </FormField>
                <div v-if="variableError" class="bg-red-50 border border-red-200 rounded px-4 py-3 text-sm text-red-600">{{ variableError }}</div>
                <div class="flex justify-end gap-3">
                    <button type="button" @click="showVariableFormModal = false" class="btn-secondary">Cancel</button>
                    <button type="submit" :disabled="savingVariable" class="btn-primary">{{ savingVariable ? 'Saving...' : editingVariable ? 'Update' : 'Create' }}</button>
                </div>
            </form>
        </Modal>

        <ConfirmDialog v-if="showDeleteVariableConfirm" title="Delete Variable" :message="`Delete variable '${deletingVariable?.name}'?`" @confirm="deleteVariable" @cancel="showDeleteVariableConfirm = false" />
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import api from '@/services/api'
import Modal from '@/components/ui/Modal.vue'
import FormField from '@/components/ui/FormField.vue'
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue'

const sources = ref([])
const loading = ref(true)
const showModal = ref(false)
const editing = ref(null)
const saving = ref(false)
const formError = ref(null)
const testingId = ref(null)
const testResult = ref(null)
const showDeleteConfirm = ref(false)
const deletingItem = ref(null)

// Driver templates with default configurations
const driverTemplates = [
    { driver: 'mysql', label: 'MySQL', icon: '🐬', port: 3306, host: '127.0.0.1' },
    { driver: 'pgsql', label: 'PostgreSQL', icon: '🐘', port: 5432, host: '127.0.0.1' },
    { driver: 'sqlsrv', label: 'SQL Server', icon: '🗄️', port: 1433, host: '127.0.0.1' },
    { driver: 'sqlite', label: 'SQLite', icon: '📦', port: null, host: '' },
]

const emptyForm = () => ({
    name: '',
    type: 'database',
    config: {
        driver: 'mysql',
        host: '127.0.0.1',
        port: 3306,
        database: '',
        username: '',
        password: ''
    },
    sql_query: '',
    is_active: true
})

const form = ref(emptyForm())

// ─── Global Variables ────────────────────────────────────────────────────────
const globalVariables = ref([])
const showGlobalVarPicker = ref(false)
const formUnregisteredVars = ref([])

async function fetchGlobalVariables() {
    try {
        const { data } = await api.get('/global-variables')
        globalVariables.value = (data.data || []).filter(gv => gv.is_active)
    } catch (err) {
        console.error('Failed to fetch global variables', err)
    }
}

function insertGlobalVar(gv) {
    // Insert :name at cursor position or append to end
    const textarea = document.querySelector('textarea[placeholder*="SELECT * FROM table_name"]')
    if (textarea) {
        const start = textarea.selectionStart
        const end = textarea.selectionEnd
        const text = form.value.sql_query || ''
        const insertion = `:${gv.name}`
        form.value.sql_query = text.substring(0, start) + insertion + text.substring(end)
    } else {
        form.value.sql_query = (form.value.sql_query || '') + ` :${gv.name}`
    }
    
    // Re-check unregistered vars
    checkFormUnregisteredVars()
}

function checkFormUnregisteredVars() {
    const matches = (form.value.sql_query || '').match(/:([a-zA-Z_][a-zA-Z0-9_]*)/g)
    if (!matches) {
        formUnregisteredVars.value = []
        return
    }
    const allVars = [...new Set(matches.map(m => m.substring(1)))]
    const registeredNames = globalVariables.value.map(gv => gv.name)
    formUnregisteredVars.value = allVars.filter(v => !registeredNames.includes(v))
}

function isDateParam(param) {
    const dateKeywords = ['start', 'end', 'date', 'time', 'from', 'to', 'begin', 'until']
    return dateKeywords.some(kw => param.toLowerCase().includes(kw))
}

function applyDriverTemplate(tpl) {
    form.value.config.driver = tpl.driver
    form.value.config.port = tpl.port
    form.value.config.host = tpl.host
}

function driverIcon(driver) {
    const icons = {
        mysql: '🐬',
        pgsql: '🐘',
        sqlsrv: '🗄️',
        sqlite: '📦'
    }
    return icons[driver] || '🗄️'
}

async function fetchSources() {
    loading.value = true
    const { data } = await api.get('/data-sources')
    sources.value = data.data
    loading.value = false
}

async function openCreate() {
    editing.value = null
    form.value = emptyForm()
    formError.value = null
    formUnregisteredVars.value = []
    showGlobalVarPicker.value = false
    showModal.value = true
    await fetchGlobalVariables()
}

async function openEdit(ds) {
    editing.value = ds
    form.value = {
        name: ds.name,
        type: ds.type,
        config: {
            driver: ds.config?.driver ?? 'mysql',
            host: ds.config?.host ?? '',
            port: ds.config?.port ?? 3306,
            database: ds.config?.database ?? '',
            username: ds.config?.username ?? '',
            password: ds.config?.password ?? ''
        },
        sql_query: ds.sql_query || '',
        is_active: ds.is_active
    }
    formError.value = null
    formUnregisteredVars.value = []
    showGlobalVarPicker.value = false
    showModal.value = true
    
    // Wait for global variables to be fetched before checking
    await fetchGlobalVariables()
    
    // Check unregistered vars from existing SQL
    checkFormUnregisteredVars()
}

async function save() {
    saving.value = true
    formError.value = null
    
    // Pre-check: if SQL has variables, ensure they are all registered global variables
    if (form.value.sql_query && form.value.sql_query.trim()) {
        // Make sure global variables are loaded
        if (globalVariables.value.length === 0) {
            await fetchGlobalVariables()
        }
        checkFormUnregisteredVars()
        if (formUnregisteredVars.value.length > 0) {
            formError.value = `Cannot save: the following variables are not registered as global variables: ${formUnregisteredVars.value.map(v => ':' + v).join(', ')}. Please register them first or use the 🌐 Variables button.`
            saving.value = false
            return
        }
    }
    
    try {
        if (editing.value) {
            await api.put(`/data-sources/${editing.value.id}`, form.value)
        } else {
            await api.post('/data-sources', form.value)
        }
        showModal.value = false
        fetchSources()
    } catch (err) {
        formError.value = err.response?.data?.message ?? 'Error saving'
    } finally {
        saving.value = false
    }
}

const testingSourceName = ref('')

async function testSource(ds) {
    testingId.value = ds.id
    testingSourceName.value = ds.name
    testResult.value = null
    try {
        // First test connection
        const { data } = await api.post(`/data-sources/${ds.id}/test`)
        ds.last_test_ok = data.ok
        ds.last_test_message = data.message
        ds.last_tested_at = new Date().toISOString()
        
        // Build test result object
        testResult.value = {
            ok: data.ok,
            message: data.message,
            source_name: ds.name,
            driver: ds.config?.driver,
            host: ds.config?.host,
            database: ds.config?.database,
            query_result: null,
            query_error: null
        }
        
        // If connection OK and there's a SQL query, also test the query
        if (data.ok && ds.sql_query) {
            try {
                const queryResult = await api.post(`/data-sources/${ds.id}/query`, {
                    sql: ds.sql_query,
                    params: {}
                })
                ds.last_test_message = `Connection OK. Query returned ${queryResult.data.count || 0} rows.`
                testResult.value.query_result = queryResult.data
            } catch (queryErr) {
                ds.last_test_ok = false
                const errData = queryErr.response?.data || {}
                const unregistered = errData.unregistered_variables || []
                if (unregistered.length > 0) {
                    const msg = `Unregistered variables: ${unregistered.map(v => ':' + v).join(', ')}. Please register them in Global Variables first.`
                    ds.last_test_message = `Connection OK, but query failed: ${msg}`
                    testResult.value.query_error = msg
                    testResult.value.unregistered_variables = unregistered
                } else {
                    ds.last_test_message = `Connection OK, but query failed: ${errData.message || 'Unknown error'}`
                    testResult.value.query_error = errData.message || 'Unknown error'
                }
            }
        }
    } catch (err) {
        testResult.value = {
            ok: false,
            message: err.response?.data?.message || err.message || 'Connection test failed',
            source_name: ds.name,
            driver: ds.config?.driver,
            host: ds.config?.host,
            database: ds.config?.database,
            query_result: null,
            query_error: null
        }
    } finally {
        testingId.value = null
    }
}

function confirmDelete(ds) {
    deletingItem.value = ds
    showDeleteConfirm.value = true
}

async function deleteSource() {
    await api.delete(`/data-sources/${deletingItem.value.id}`)
    showDeleteConfirm.value = false
    fetchSources()
}

// ─── Query ───────────────────────────────────────────────────────────────────
const showQueryModal = ref(false)
const querySource = ref(null)
const querySql = ref('')
const queryExecuting = ref(false)
const queryResult = ref(null)
const queryError = ref(null)
const queryParams = ref([])
const queryParamValues = ref({})
const queryUnregisteredVars = ref([])

function detectParams() {
    const matches = querySql.value.match(/:([a-zA-Z_][a-zA-Z0-9_]*)/g)
    if (matches) {
        const params = [...new Set(matches.map(m => m.substring(1)))]
        queryParams.value = params
        // Initialize param values if not already set
        params.forEach(p => {
            if (!(p in queryParamValues.value)) {
                queryParamValues.value[p] = ''
            }
        })
    } else {
        queryParams.value = []
        queryParamValues.value = {}
    }
}

function getParamPlaceholder(param) {
    if (isDateParam(param)) {
        return '2026-01-01 00:00:00'
    }
    return 'value'
}

const hasEmptyParams = computed(() => {
    return queryParams.value.some(p => !queryParamValues.value[p] || queryParamValues.value[p].trim() === '')
})

function openQuery(ds) {
    querySource.value = ds
    querySql.value = ''
    queryResult.value = null
    queryError.value = null
    queryParams.value = []
    queryParamValues.value = {}
    showQueryModal.value = true
}

async function executeQuery() {
    if (!querySql.value.trim()) return
    if (hasEmptyParams.value) return
    
    queryExecuting.value = true
    queryError.value = null
    queryResult.value = null
    queryUnregisteredVars.value = []
    try {
        const { data } = await api.post(`/data-sources/${querySource.value.id}/query`, {
            sql: querySql.value,
            params: queryParamValues.value
        })
        queryResult.value = data
    } catch (err) {
        const errData = err.response?.data || {}
        queryError.value = errData.message ?? 'Query execution failed'
        if (errData.unregistered_variables && Array.isArray(errData.unregistered_variables)) {
            queryUnregisteredVars.value = errData.unregistered_variables
        }
    } finally {
        queryExecuting.value = false
    }
}

// ─── Save as Variable ────────────────────────────────────────────────────────
const showSaveVariableModal = ref(false)
const showVariableFormModal = ref(false)
const savingVariable = ref(false)
const variableError = ref(null)
const editingVariable = ref(null)
const variableForm = ref({ name: '', sql_query: '' })

function saveAsVariable() {
    variableForm.value = { name: '', sql_query: querySql.value }
    variableError.value = null
    showSaveVariableModal.value = true
}

async function createVariable() {
    savingVariable.value = true
    variableError.value = null
    try {
        await api.post(`/data-sources/${querySource.value.id}/variables`, {
            name: variableForm.value.name,
            sql_query: variableForm.value.sql_query,
            is_active: true
        })
        showSaveVariableModal.value = false
    } catch (err) {
        variableError.value = err.response?.data?.message ?? 'Error saving variable'
    } finally {
        savingVariable.value = false
    }
}

// ─── Variables List ──────────────────────────────────────────────────────────
const showVariablesModal = ref(false)
const variablesSource = ref(null)
const variables = ref([])
const variablesLoading = ref(false)
const executingVariableId = ref(null)
const variableResultId = ref(null)
const variableResult = ref(null)
const showDeleteVariableConfirm = ref(false)
const deletingVariable = ref(null)
const variableParams = ref({})
const variableParamValues = ref({})

async function openVariables(ds) {
    variablesSource.value = ds
    variables.value = []
    variableResultId.value = null
    variableResult.value = null
    variableParams.value = {}
    variableParamValues.value = {}
    showVariablesModal.value = true
    await fetchVariables()
}

async function fetchVariables() {
    variablesLoading.value = true
    try {
        const { data } = await api.get(`/data-sources/${variablesSource.value.id}/variables`)
        variables.value = data.data
        
        // Detect parameters in each variable's SQL
        data.data.forEach(v => {
            const matches = v.sql_query.match(/:([a-zA-Z_][a-zA-Z0-9_]*)/g)
            if (matches) {
                const params = [...new Set(matches.map(m => m.substring(1)))]
                variableParams.value[v.id] = params
                // Initialize param values
                if (!variableParamValues.value[v.id]) {
                    variableParamValues.value[v.id] = {}
                }
                params.forEach(p => {
                    if (!(p in variableParamValues.value[v.id])) {
                        variableParamValues.value[v.id][p] = ''
                    }
                })
            } else {
                variableParams.value[v.id] = []
            }
        })
    } catch (err) {
        console.error('Failed to fetch variables', err)
    } finally {
        variablesLoading.value = false
    }
}

function openCreateVariable() {
    editingVariable.value = null
    variableForm.value = { name: '', sql_query: '' }
    variableError.value = null
    showVariableFormModal.value = true
}

function openEditVariable(v) {
    editingVariable.value = v
    variableForm.value = { name: v.name, sql_query: v.sql_query }
    variableError.value = null
    showVariableFormModal.value = true
}

async function saveVariable() {
    savingVariable.value = true
    variableError.value = null
    try {
        if (editingVariable.value) {
            await api.put(`/data-sources/${variablesSource.value.id}/variables/${editingVariable.value.id}`, variableForm.value)
        } else {
            await api.post(`/data-sources/${variablesSource.value.id}/variables`, { ...variableForm.value, is_active: true })
        }
        showVariableFormModal.value = false
        await fetchVariables()
    } catch (err) {
        variableError.value = err.response?.data?.message ?? 'Error saving variable'
    } finally {
        savingVariable.value = false
    }
}

async function executeVariable(v) {
    executingVariableId.value = v.id
    variableResultId.value = null
    variableResult.value = null
    
    // Get parameter values for this variable
    const params = variableParamValues.value[v.id] || {}
    
    try {
        const { data } = await api.post(`/data-sources/${variablesSource.value.id}/variables/${v.id}/execute`, {
            params: params
        })
        variableResultId.value = v.id
        variableResult.value = data.result
        // Update the variable in the list with fresh data
        const idx = variables.value.findIndex(x => x.id === v.id)
        if (idx !== -1 && data.variable) {
            variables.value[idx] = data.variable
        }
    } catch (err) {
        console.error('Variable execution failed', err)
    } finally {
        executingVariableId.value = null
    }
}

function confirmDeleteVariable(v) {
    deletingVariable.value = v
    showDeleteVariableConfirm.value = true
}

async function deleteVariable() {
    await api.delete(`/data-sources/${variablesSource.value.id}/variables/${deletingVariable.value.id}`)
    showDeleteVariableConfirm.value = false
    await fetchVariables()
}

function formatDate(dt) {
    return new Date(dt).toLocaleString()
}

onMounted(fetchSources)
</script>

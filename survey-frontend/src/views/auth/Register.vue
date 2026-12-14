<template>
  <div class="min-h-screen bg-gray-100 dark:bg-gray-950 flex items-center justify-center p-4">
    <div class="flex flex-col md:flex-row w-full max-w-6xl bg-white dark:bg-gray-900 shadow-2xl rounded-2xl overflow-hidden h-auto md:max-h-[95vh]">
      <!-- <div class="hidden md:block md:w-2/5 relative flex-shrink-0 bg-gray-100 dark:bg-gray-950">
        <img :src="siteSettings.registerPageImage" alt="Register" class="absolute inset-0 w-full h-full object-contain p-8" />
        <div class="absolute inset-0 bg-black/10 dark:bg-black/30"></div>
      </div> -->

      <!-- <div class="w-full md:w-3/5 flex flex-col md:h-screen md:overflow-y-auto"> -->
      <div class="w-full flex flex-col overflow-y-auto">
        <!-- Sticky header updated to include logo -->
        <div class="sticky top-0 z-10 bg-blue-600 dark:bg-blue-700 text-white text-center py-3 px-6 shadow-md flex-shrink-0">
          <!-- Logo added inside sticky header -->
          <div class="flex items-center justify-center gap-3 mb-1">
            <img :src="logoUrl" :alt="appName" class="w-10 h-10 rounded-full" />
            <div>
              <p class="text-xs font-medium uppercase tracking-widest opacity-80">Welcome to</p>
              <h1 class="text-lg md:text-xl font-bold leading-tight">{{ appName }}</h1>
            </div>
          </div>
        </div>

        <!-- Removed justify-center to allow container to shrink for shorter forms -->
        <div class="flex-1 flex flex-col p-6 sm:p-8 md:p-10">
          <div class="text-center mb-6">
            <h2 class="text-2xl font-bold text-gray-800 dark:text-gray-100">Create Your Account</h2>
            <p class="text-gray-500 dark:text-gray-400 text-sm mt-1">
              Register as a surveyor, branch office, or claim team user.
            </p>
          </div>

          <form class="space-y-4" novalidate @submit.prevent="handleRegister">

            <!-- Row 1: Account Type + Name + Email (always visible) -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
              <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                  Account Type <span class="text-red-500 dark:text-red-400">*</span>
                </label>
                <div class="relative mt-1.5">
                  <select
                    v-model="form.role"
                    :class="[
                      'appearance-none border rounded-lg p-3 pr-10 w-full focus:ring-2 focus:ring-blue-500 focus:outline-none transition-colors',
                      errors.role ? 'border-red-500 dark:border-red-500 bg-red-50 dark:bg-red-900/20' : 'border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-800',
                      'text-gray-900 dark:text-gray-100',
                    ]"
                    @blur="validateField('role')"
                    @change="validateField('role')"
                  >
                    <option value="" disabled>Select account type</option>
                    <option v-for="option in roleOptions" :key="option.value" :value="option.value">
                      {{ option.label }}
                    </option>
                  </select>
                  <ChevronDown class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 flex-shrink-0" />
                </div>
                <p v-if="errors.role" class="mt-1 text-xs text-red-500 dark:text-red-400">{{ errors.role }}</p>
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                  {{ nameLabel }} <span class="text-red-500 dark:text-red-400">*</span>
                </label>
                <input v-model="form.name" type="text" :class="inputClass(errors.name)" :placeholder="namePlaceholder"
                  @blur="validateField('name')" />
                <p v-if="errors.name" class="mt-1 text-xs text-red-500 dark:text-red-400">{{ errors.name }}</p>
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                  Email <span class="text-red-500 dark:text-red-400">*</span>
                </label>
                <input v-model="form.email" type="email" :class="inputClass(errors.email)" placeholder="Enter your email address"
                  @blur="validateField('email')" />
                <p v-if="errors.email" class="mt-1 text-xs text-red-500 dark:text-red-400">{{ errors.email }}</p>
              </div>
            </div>

            <!-- Row 2: Phone + role-specific fields (branch_office: branch_code, location | claim_team: designation, address | surveyor: empty cols) -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
              <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                  Phone <span class="text-red-500 dark:text-red-400">*</span>
                </label>
                <input v-model="form.phone" type="tel" :class="inputClass(errors.phone)" placeholder="98XXXXXXXX"
                  @blur="validateField('phone')" />
                <p v-if="errors.phone" class="mt-1 text-xs text-red-500 dark:text-red-400">{{ errors.phone }}</p>
              </div>

              <template v-if="form.role === 'branch_office'">
                <div>
                  <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                    Branch Code <span class="text-red-500 dark:text-red-400">*</span>
                  </label>
                  <input v-model="form.branch_code" type="text" :class="inputClass(errors.branch_code)" placeholder="Enter branch code"
                    @blur="validateField('branch_code')" />
                  <p v-if="errors.branch_code" class="mt-1 text-xs text-red-500 dark:text-red-400">{{ errors.branch_code }}</p>
                </div>
                <div>
                  <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                    Location <span class="text-red-500 dark:text-red-400">*</span>
                  </label>
                  <input v-model="form.location" type="text" :class="inputClass(errors.location)" placeholder="Enter branch location"
                    @blur="validateField('location')" />
                  <p v-if="errors.location" class="mt-1 text-xs text-red-500 dark:text-red-400">{{ errors.location }}</p>
                </div>
              </template>

              <template v-if="form.role === 'claim_team'">
                <div>
                  <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                    Designation <span class="text-red-500 dark:text-red-400">*</span>
                  </label>
                  <input v-model="form.designation" type="text" :class="inputClass(errors.designation)" placeholder="Enter designation"
                    @blur="validateField('designation')" />
                  <p v-if="errors.designation" class="mt-1 text-xs text-red-500 dark:text-red-400">{{ errors.designation }}</p>
                </div>
                <div>
                  <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                    Address <span class="text-red-500 dark:text-red-400">*</span>
                  </label>
                  <input v-model="form.address" type="text" :class="inputClass(errors.address)" placeholder="Enter address"
                    @blur="validateField('address')" />
                  <p v-if="errors.address" class="mt-1 text-xs text-red-500 dark:text-red-400">{{ errors.address }}</p>
                </div>
              </template>

              <template v-if="form.role === 'surveyor'">
                <div>
                  <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                    Registration Type <span class="text-red-500 dark:text-red-400">*</span>
                  </label>
                  <div class="relative mt-1.5">
                    <select
                      v-model="form.registration_type"
                      :class="[
                        'appearance-none border rounded-lg p-3 pr-10 w-full focus:ring-2 focus:ring-blue-500 focus:outline-none transition-colors',
                        errors.registration_type ? 'border-red-500 dark:border-red-500 bg-red-50 dark:bg-red-900/20' : 'border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-800',
                        'text-gray-900 dark:text-gray-100',
                      ]"
                      @blur="validateField('registration_type')"
                    >
                      <option value="individual">Individual</option>
                      <option value="firm">Firm</option>
                    </select>
                    <ChevronDown class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 flex-shrink-0" />
                  </div>
                  <p v-if="errors.registration_type" class="mt-1 text-xs text-red-500 dark:text-red-400">{{ errors.registration_type }}</p>
                </div>

                <!-- Continuous flow: Firm gets Contact Person here, Individual gets Surveyor Station -->
                <template v-if="form.registration_type === 'firm'">
                  <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                      Contact Person <span class="text-red-500 dark:text-red-400">*</span>
                    </label>
                    <input v-model="form.contact_person" type="text" :class="inputClass(errors.contact_person)" placeholder="Enter contact person"
                      @blur="validateField('contact_person')" />
                    <p v-if="errors.contact_person" class="mt-1 text-xs text-red-500 dark:text-red-400">{{ errors.contact_person }}</p>
                  </div>
                </template>
                <template v-else>
                  <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                      Surveyor Station <span class="text-red-500 dark:text-red-400">*</span>
                    </label>
                    <input v-model="form.surveyor_station" type="text" :class="inputClass(errors.surveyor_station)" placeholder="Enter surveyor station"
                      @blur="validateField('surveyor_station')" />
                    <p v-if="errors.surveyor_station" class="mt-1 text-xs text-red-500 dark:text-red-400">{{ errors.surveyor_station }}</p>
                  </div>
                </template>
              </template>
            </div>

            <!-- Surveyor-specific fields -->
            <template v-if="form.role === 'surveyor'">
              <!-- Row 3 for Surveyor -->
              <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <template v-if="form.registration_type === 'firm'">
                  <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                      Surveyor Station <span class="text-red-500 dark:text-red-400">*</span>
                    </label>
                    <input v-model="form.surveyor_station" type="text" :class="inputClass(errors.surveyor_station)" placeholder="Enter surveyor station"
                      @blur="validateField('surveyor_station')" />
                    <p v-if="errors.surveyor_station" class="mt-1 text-xs text-red-500 dark:text-red-400">{{ errors.surveyor_station }}</p>
                  </div>
                </template>
                <div id="district-wrapper" class="relative">
                  <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                    District <span class="text-red-500 dark:text-red-400">*</span>
                  </label>
                  <button type="button" :class="[
                    'mt-1.5 border rounded-lg p-3 w-full text-left flex items-center justify-between focus:ring-2 focus:ring-blue-500 focus:outline-none transition-colors',
                    errors.district_id ? 'border-red-500 dark:border-red-500 bg-red-50 dark:bg-red-900/20' : 'border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-800',
                    'text-gray-900 dark:text-gray-100'
                  ]" @click="districtDropdownOpen = !districtDropdownOpen" :disabled="districtsLoading">
                    <span :class="selectedDistrictName ? '' : 'text-gray-400 dark:text-gray-500'">
                      {{ districtsLoading ? 'Loading districts…' : (selectedDistrictName || 'Select district') }}
                    </span>
                    <ChevronDown class="w-4 h-4 text-gray-400 flex-shrink-0" :class="{ 'rotate-180': districtDropdownOpen }" />
                  </button>
                  <div v-if="districtDropdownOpen" class="absolute z-20 mt-1 w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 rounded-lg shadow-lg">
                    <div class="p-2 border-b border-gray-100 dark:border-gray-700">
                      <input v-model="districtSearch" type="text" placeholder="Search district…"
                        class="w-full px-3 py-2 text-sm rounded-md border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-100 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500" />
                    </div>
                    <ul class="max-h-48 overflow-y-auto">
                      <li v-if="filteredDistricts.length === 0" class="px-4 py-3 text-sm text-gray-400 dark:text-gray-500">No districts found.</li>
                      <li v-for="district in filteredDistricts" :key="district.id" @click="selectDistrict(district)" :class="[
                        'px-4 py-2.5 text-sm cursor-pointer transition-colors',
                        form.district_id === district.id ? 'bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 font-medium' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700'
                      ]">
                        {{ district.name }}
                      </li>
                    </ul>
                  </div>
                  <p v-if="errors.district_id" class="mt-1 text-xs text-red-500 dark:text-red-400">{{ errors.district_id }}</p>
                </div>
                <div id="municipality-wrapper" class="relative">
                  <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                    Municipality <span class="text-red-500 dark:text-red-400">*</span>
                  </label>
                  <button type="button" :class="[
                    'mt-1.5 border rounded-lg p-3 w-full text-left flex items-center justify-between focus:ring-2 focus:ring-blue-500 focus:outline-none transition-colors',
                    errors.municipality_id ? 'border-red-500 dark:border-red-500 bg-red-50 dark:bg-red-900/20' : 'border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-800',
                    !form.district_id ? 'opacity-50 cursor-not-allowed' : '',
                    'text-gray-900 dark:text-gray-100'
                  ]" @click="form.district_id && (municipalityDropdownOpen = !municipalityDropdownOpen)" :disabled="!form.district_id || municipalitiesLoading">
                    <span :class="selectedMunicipalityName ? '' : 'text-gray-400 dark:text-gray-500'">
                      {{ !form.district_id ? 'Select a district first' : municipalitiesLoading ? 'Loading municipalities…' : (selectedMunicipalityName || 'Select a municipality') }}
                    </span>
                    <ChevronDown class="w-4 h-4 text-gray-400 flex-shrink-0" :class="{ 'rotate-180': municipalityDropdownOpen }" />
                  </button>
                  <div v-if="municipalityDropdownOpen && form.district_id" class="absolute z-20 mt-1 w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 rounded-lg shadow-lg">
                    <div class="p-2 border-b border-gray-100 dark:border-gray-700">
                      <input v-model="municipalitySearch" type="text" placeholder="Search municipality…"
                        class="w-full px-3 py-2 text-sm rounded-md border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-100 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500" />
                    </div>
                    <ul class="max-h-48 overflow-y-auto">
                      <li v-if="filteredMunicipalities.length === 0" class="px-4 py-3 text-sm text-gray-400 dark:text-gray-500">No municipalities found.</li>
                      <li v-for="municipality in filteredMunicipalities" :key="municipality.id" @click="selectMunicipality(municipality)" :class="[
                        'px-4 py-2.5 text-sm cursor-pointer transition-colors',
                        form.municipality_id === municipality.id ? 'bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 font-medium' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700'
                      ]">
                        {{ municipality.name }}
                      </li>
                    </ul>
                  </div>
                  <p v-if="errors.municipality_id" class="mt-1 text-xs text-red-500 dark:text-red-400">{{ errors.municipality_id }}</p>
                </div>

                <div>
                  <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                    Ward No <span class="text-red-500 dark:text-red-400">*</span>
                  </label>
                  <input v-model="form.ward_no" type="text" :class="inputClass(errors.ward_no)" placeholder="Enter ward no"
                    @blur="validateField('ward_no')" />
                  <p v-if="errors.ward_no" class="mt-1 text-xs text-red-500 dark:text-red-400">{{ errors.ward_no }}</p>
                </div>
                <div>
                  <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                    Street <span class="text-red-500 dark:text-red-400">*</span>
                  </label>
                  <input v-model="form.street" type="text" :class="inputClass(errors.street)" placeholder="Enter street"
                    @blur="validateField('street')" />
                  <p v-if="errors.street" class="mt-1 text-xs text-red-500 dark:text-red-400">{{ errors.street }}</p>
                </div>
                <div>
  <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
    Relevant Education Degree <span class="text-red-500 dark:text-red-400">*</span>
  </label>
  <input v-model="form.education_degree" type="text" :class="inputClass(errors.education_degree)"
    placeholder="Enter your education degree" @blur="validateField('education_degree')" />
  <p v-if="errors.education_degree" class="mt-1 text-xs text-red-500 dark:text-red-400">{{ errors.education_degree }}</p>
</div>
<div id="expertise-wrapper" class="relative">
  <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
    Expertise <span class="text-red-500 dark:text-red-400">*</span>
  </label>
  <button type="button" :class="[
    'mt-1.5 border rounded-lg p-3 w-full text-left flex items-center justify-between focus:ring-2 focus:ring-blue-500 focus:outline-none transition-colors',
    errors.expertise ? 'border-red-500 dark:border-red-500 bg-red-50 dark:bg-red-900/20' : 'border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-800',
    'text-gray-900 dark:text-gray-100'
  ]" @click="expertiseDropdownOpen = !expertiseDropdownOpen">
    <span :class="form.expertise.length ? '' : 'text-gray-400 dark:text-gray-500'">
      {{ form.expertise.length ? form.expertise.join(', ') : 'Select expertise' }}
    </span>
    <ChevronDown class="w-4 h-4 text-gray-400 flex-shrink-0" :class="{ 'rotate-180': expertiseDropdownOpen }" />
  </button>
  <div v-if="expertiseDropdownOpen" class="absolute z-20 mt-1 w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 rounded-lg shadow-lg">
    <ul class="py-1">
      <li v-for="opt in expertiseOptions" :key="opt" @click="toggleExpertise(opt)" :class="[
        'px-4 py-2.5 text-sm cursor-pointer flex items-center gap-2 transition-colors',
        form.expertise.includes(opt) ? 'bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 font-medium' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700'
      ]">
        <input type="checkbox" :checked="form.expertise.includes(opt)" class="pointer-events-none" />
        {{ opt }}
      </li>
    </ul>
  </div>
  <p v-if="errors.expertise" class="mt-1 text-xs text-red-500 dark:text-red-400">{{ errors.expertise }}</p>
</div>

                <!-- Password and Confirm Password moved here, within the same row as Street -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                    Password <span class="text-red-500 dark:text-red-400">*</span>
                  </label>
                  <div class="relative mt-1.5">
                    <input v-model="form.password" :type="showPassword ? 'text' : 'password'" :class="inputClass(errors.password, true)"
                      placeholder="Create a password" @blur="validateField('password')" />
                    <span @click="showPassword = !showPassword"
                      class="absolute right-3 top-1/2 -translate-y-1/2 cursor-pointer text-gray-400 hover:text-gray-600 dark:text-gray-500 dark:hover:text-gray-300 transition-colors">
                      <Eye v-if="!showPassword" class="w-5 h-5" />
                      <EyeOff v-else class="w-5 h-5" />
                    </span>
                  </div>
                  <p v-if="errors.password" class="mt-1 text-xs text-red-500 dark:text-red-400">{{ errors.password }}</p>
                </div>

                <div>
                  <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                    Confirm Password <span class="text-red-500 dark:text-red-400">*</span>
                  </label>
                  <div class="relative mt-1.5">
                    <input v-model="form.password_confirmation" :type="showConfirmPassword ? 'text' : 'password'" :class="inputClass(errors.password_confirmation, true)"
                      placeholder="Confirm your password" @blur="validateField('password_confirmation')" />
                    <span @click="showConfirmPassword = !showConfirmPassword"
                      class="absolute right-3 top-1/2 -translate-y-1/2 cursor-pointer text-gray-400 hover:text-gray-600 dark:text-gray-500 dark:hover:text-gray-300 transition-colors">
                      <Eye v-if="!showConfirmPassword" class="w-5 h-5" />
                      <EyeOff v-else class="w-5 h-5" />
                    </span>
                  </div>
                  <p v-if="errors.password_confirmation" class="mt-1 text-xs text-red-500 dark:text-red-400">{{ errors.password_confirmation }}</p>
                </div>
              </div>
            </template>

            <!-- For non-surveyor roles, show password fields in their own row -->
            <template v-if="form.role !== 'surveyor'">
              <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                  <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                    Password <span class="text-red-500 dark:text-red-400">*</span>
                  </label>
                  <div class="relative mt-1.5">
                    <input v-model="form.password" :type="showPassword ? 'text' : 'password'" :class="inputClass(errors.password, true)"
                      placeholder="Create a password" @blur="validateField('password')" />
                    <span @click="showPassword = !showPassword"
                      class="absolute right-3 top-1/2 -translate-y-1/2 cursor-pointer text-gray-400 hover:text-gray-600 dark:text-gray-500 dark:hover:text-gray-300 transition-colors">
                      <Eye v-if="!showPassword" class="w-5 h-5" />
                      <EyeOff v-else class="w-5 h-5" />
                    </span>
                  </div>
                  <p v-if="errors.password" class="mt-1 text-xs text-red-500 dark:text-red-400">{{ errors.password }}</p>
                </div>

                <div>
                  <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                    Confirm Password <span class="text-red-500 dark:text-red-400">*</span>
                  </label>
                  <div class="relative mt-1.5">
                    <input v-model="form.password_confirmation" :type="showConfirmPassword ? 'text' : 'password'" :class="inputClass(errors.password_confirmation, true)"
                      placeholder="Confirm your password" @blur="validateField('password_confirmation')" />
                    <span @click="showConfirmPassword = !showConfirmPassword"
                      class="absolute right-3 top-1/2 -translate-y-1/2 cursor-pointer text-gray-400 hover:text-gray-600 dark:text-gray-500 dark:hover:text-gray-300 transition-colors">
                      <Eye v-if="!showConfirmPassword" class="w-5 h-5" />
                      <EyeOff v-else class="w-5 h-5" />
                    </span>
                  </div>
                  <p v-if="errors.password_confirmation" class="mt-1 text-xs text-red-500 dark:text-red-400">{{ errors.password_confirmation }}</p>
                </div>

                <div class="hidden md:block"></div>
              </div>
            </template>

            <p v-if="errors.general" class="text-center text-sm text-red-500 dark:text-red-400">{{ errors.general }}</p>

            <button type="submit" :disabled="loading" :class="[
              'w-full cursor-pointer py-3 rounded-lg font-semibold transition active:scale-[0.98]',
              loading ? 'bg-blue-400 dark:bg-blue-600 cursor-not-allowed opacity-60' : 'bg-blue-600 hover:bg-blue-700 dark:bg-blue-500 dark:hover:bg-blue-600',
              'text-white disabled:opacity-50'
            ]">
              {{ loading ? 'Registering...' : 'Register' }}
            </button>

            <p class="text-center text-sm text-gray-600 dark:text-gray-400">
              Already registered?
              <RouterLink to="/login" class="font-bold text-blue-600 dark:text-blue-400 hover:underline">Log in here</RouterLink>
            </p>
          </form>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, watch, onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import { Eye, EyeOff, ChevronDown } from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import { useSiteSettingsStore } from '@/stores/siteSettings'
import api from '@/lib/axios'

const router = useRouter()
const auth = useAuthStore()
const siteSettings = useSiteSettingsStore()

const loading = ref(false)
const showPassword = ref(false)
const showConfirmPassword = ref(false)
const districts = ref([])
const districtsLoading = ref(false)
const districtSearch = ref('')
const districtDropdownOpen = ref(false)
const municipalities = ref([])
const municipalitiesLoading = ref(false)
const municipalitySearch = ref('')
const municipalityDropdownOpen = ref(false)
const expertiseDropdownOpen = ref(false)

// Logo computed property similar to login.vue
// const cachedLogo = typeof window !== 'undefined' ? localStorage.getItem('app_logo') : null
// const logoUrl = computed(() => auth.user?.profile_photo_url || auth.user?.avatar || auth.user?.logo || cachedLogo || import.meta.env.VITE_APP_LOGO || '/img/logo.jpeg')
const cachedLogo = typeof window !== 'undefined' ? localStorage.getItem('app_logo') : null
const logoUrl = computed(() => siteSettings.siteLogo || cachedLogo || auth.user?.profile_photo_url || auth.user?.avatar || auth.user?.logo || import.meta.env.VITE_APP_LOGO || '/img/logo.jpeg')

const roleOptions = [
  { value: 'surveyor', label: 'Surveyor' },
  { value: 'branch_office', label: 'Branch Office' },
  { value: 'claim_team', label: 'Claim Team' },
]
const expertiseOptions = ['Automobile', 'Property', 'Marine', 'CAR', 'Engineering']

const form = reactive({
  role: 'surveyor',
  name: '',
  email: '',
  phone: '',
  password: '',
  password_confirmation: '',
  registration_type: 'individual',
  company_name: '',
  contact_person: '',
  surveyor_station: '',
  district_id: '',
  municipality_id: '',
  ward_no: '',
  street: '',
  branch_code: '',
  location: '',
  address: '',
  designation: '',
  education_degree: '',
expertise: [],
})

const errors = reactive({
  role: '',
  name: '',
  email: '',
  phone: '',
  password: '',
  password_confirmation: '',
  registration_type: '',
  company_name: '',
  contact_person: '',
  surveyor_station: '',
  district_id: '',
  municipality_id: '',
  ward_no: '',
  street: '',
  branch_code: '',
  location: '',
  address: '',
  designation: '',
  general: '',
  education_degree: '',
expertise: '',
})

const appName = computed(() => siteSettings.siteTitle)
const nameLabel = computed(() => form.role === 'branch_office' ? 'Branch Name' : form.role === 'claim_team' ? 'Name' : form.registration_type === 'firm' ? 'Company Name' : 'Full Name')
const namePlaceholder = computed(() => {
  if (form.role === 'branch_office') return 'Enter branch name'
  if (form.role === 'claim_team') return 'Enter your name'
  return form.registration_type === 'firm' ? 'Enter company name' : 'Enter your full name'
})

const filteredDistricts = computed(() => districts.value.filter(d => d.name.toLowerCase().includes(districtSearch.value.toLowerCase())))
const selectedDistrictName = computed(() => districts.value.find(d => d.id === form.district_id)?.name || '')
const filteredMunicipalities = computed(() => municipalities.value.filter(m => m.name.toLowerCase().includes(municipalitySearch.value.toLowerCase())))
const selectedMunicipalityName = computed(() => municipalities.value.find(m => m.id === form.municipality_id)?.name || '')

const inputClass = (error, hasIcon = false) => [
  'mt-1.5 border rounded-lg p-3 w-full focus:ring-2 focus:ring-blue-500 focus:outline-none transition-colors',
  hasIcon ? 'pr-10' : '',
  error ? 'border-red-500 dark:border-red-500 bg-red-50 dark:bg-red-900/20' : 'border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-800',
  'text-gray-900 dark:text-gray-100 placeholder-gray-400 dark:placeholder-gray-500',
]

async function fetchDistricts() {
  districtsLoading.value = true
  try {
    const response = await api.get('/api/districts')
    districts.value = response.data
  } catch {
    errors.district_id = 'Failed to load districts. Please refresh the page.'
  } finally {
    districtsLoading.value = false
  }
}

async function fetchMunicipalities(districtId) {
  municipalities.value = []
  form.municipality_id = ''
  errors.municipality_id = ''
  municipalitiesLoading.value = true
  try {
    const response = await api.get(`/api/municipalities/${districtId}`)
    municipalities.value = response.data
  } catch {
    errors.municipality_id = 'Failed to load municipalities. Please try again.'
  } finally {
    municipalitiesLoading.value = false
  }
}

function selectDistrict(district) {
  form.district_id = district.id
  districtSearch.value = ''
  districtDropdownOpen.value = false
}

function selectMunicipality(municipality) {
  form.municipality_id = municipality.id
  municipalitySearch.value = ''
  municipalityDropdownOpen.value = false
}

function toggleExpertise(opt) {
  const idx = form.expertise.indexOf(opt)
  if (idx === -1) form.expertise.push(opt)
  else form.expertise.splice(idx, 1)
}

function closeExpertiseDropdown(event) {
  if (!event.target.closest('#expertise-wrapper')) {
    expertiseDropdownOpen.value = false
  }
}

function closeDistrictDropdown(event) {
  if (!event.target.closest('#district-wrapper')) {
    districtDropdownOpen.value = false
  }
}

function closeMunicipalityDropdown(event) {
  if (!event.target.closest('#municipality-wrapper')) {
    municipalityDropdownOpen.value = false
  }
}

const RULES = {
  role(value) {
    return value ? '' : 'Please select an account type.'
  },
  name(value, currentForm) {
    if (currentForm.role === 'branch_office') return value?.trim() ? '' : 'Branch name is required.'
    if (currentForm.role === 'claim_team') return value?.trim() ? '' : 'Name is required.'
    if (currentForm.registration_type === 'firm') return value?.trim() ? '' : ''
    return value?.trim() ? '' : 'Full name is required.'
  },
  email(value) {
    if (!value?.trim()) return 'Email address is required.'
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value.trim()) ? '' : 'Please enter a valid email address.'
  },
  phone(value) {
    if (!value?.trim()) return 'Phone number is required.'
    const digits = value.replace(/\D/g, '')
    return /^9\d{9}$/.test(digits) ? '' : 'Enter a valid 10-digit phone number starting with 9.'
  },
  registration_type(value, currentForm) {
    if (currentForm.role !== 'surveyor') return ''
    return value ? '' : 'Please select a registration type.'
  },
  company_name(value, currentForm) {
    if (currentForm.role !== 'surveyor' || currentForm.registration_type !== 'firm') return ''
    return value?.trim() ? '' : 'Company name is required.'
  },
  contact_person(value, currentForm) {
    if (currentForm.role !== 'surveyor' || currentForm.registration_type !== 'firm') return ''
    return value?.trim() ? '' : 'Contact person is required.'
  },
  surveyor_station(value, currentForm) {
    if (currentForm.role !== 'surveyor') return ''
    return value?.trim() ? '' : 'Surveyor station is required.'
  },
  district_id(value, currentForm) {
    if (currentForm.role !== 'surveyor') return ''
    return value ? '' : 'Please select a district.'
  },
  municipality_id(value, currentForm) {
    if (currentForm.role !== 'surveyor') return ''
    return value ? '' : 'Please select a municipality.'
  },
  ward_no(value, currentForm) {
    if (currentForm.role !== 'surveyor') return ''
    return value?.trim() ? '' : 'Ward No is required.'
  },
  street(value, currentForm) {
    if (currentForm.role !== 'surveyor') return ''
    return value?.trim() ? '' : 'Street is required.'
  },
  branch_code(value, currentForm) {
    if (currentForm.role !== 'branch_office') return ''
    return value?.trim() ? '' : 'Branch code is required.'
  },
  location(value, currentForm) {
    if (currentForm.role !== 'branch_office') return ''
    return value?.trim() ? '' : 'Location is required.'
  },
  address(value, currentForm) {
    if (currentForm.role !== 'claim_team') return ''
    return value?.trim() ? '' : 'Address is required.'
  },
  designation(value, currentForm) {
    if (currentForm.role !== 'claim_team') return ''
    return value?.trim() ? '' : 'Designation is required.'
  },
  password(value) {
    if (!value) return 'Password is required.'
    if (value.length < 8) return 'Password must be at least 8 characters.'
    if (!/[A-Z]/.test(value)) return 'Password must contain at least one uppercase letter.'
    if (!/[a-z]/.test(value)) return 'Password must contain at least one lowercase letter.'
    if (!/[0-9]/.test(value)) return 'Password must contain at least one number.'
    return ''
  },
  password_confirmation(value, currentForm) {
    if (!value) return 'Please confirm your password.'
    return value === currentForm.password ? '' : 'Passwords do not match.'
  },
  education_degree(value, currentForm) {
  if (currentForm.role !== 'surveyor') return ''
  return value?.trim() ? '' : 'Education degree is required.'
},
expertise(value, currentForm) {
  if (currentForm.role !== 'surveyor') return ''
  return value?.length ? '' : 'Please select at least one expertise.'
},
}

function validateField(field) {
  if (RULES[field]) {
    errors[field] = RULES[field](form[field], form)
  }
}

function validateAll() {
  let valid = true
  for (const field of Object.keys(RULES)) {
    errors[field] = RULES[field](form[field], form)
    if (errors[field]) valid = false
  }
  return valid
}

watch(() => form.role, value => {
  if (value !== 'surveyor') {
    form.registration_type = 'individual'
    form.company_name = ''
    form.contact_person = ''
    form.surveyor_station = ''
    form.district_id = ''
    form.municipality_id = ''
    form.ward_no = ''
    form.street = ''
  }
  if (value !== 'branch_office') {
    form.branch_code = ''
    form.location = ''
  }
  if (value !== 'claim_team') {
    form.address = ''
    form.designation = ''
  }
  Object.keys(errors).forEach(key => {
    if (key !== 'general') errors[key] = ''
  })
})

watch(() => form.registration_type, value => {
  if (value !== 'firm') {
    form.company_name = ''
    form.contact_person = ''
  }
})

watch(() => form.district_id, value => {
  if (value) fetchMunicipalities(value)
  else {
    municipalities.value = []
    form.municipality_id = ''
  }
})

onMounted(() => {
  fetchDistricts()
  siteSettings.loadPublicSettings()
  document.addEventListener('click', closeDistrictDropdown)
  document.addEventListener('click', closeMunicipalityDropdown)
  document.addEventListener('click', closeExpertiseDropdown)
})

onUnmounted(() => {
  document.removeEventListener('click', closeDistrictDropdown)
  document.removeEventListener('click', closeMunicipalityDropdown)
  document.removeEventListener('click', closeExpertiseDropdown)
})

async function handleRegister() {
  errors.general = ''
  if (!validateAll()) return

  loading.value = true
  try {
    // If role is surveyor firm, the 'name' field in Row 1 is used for Company Name
    const isFirm = form.role === 'surveyor' && form.registration_type === 'firm'
    const finalCompanyName = isFirm ? form.name : ''

    const payload = {
      ...form,
      name: form.name,
      company_name: finalCompanyName,
      phone: form.phone,
    }

    // If role is surveyor or branch_office, we include it in the roles array 
    // for syncing with Spatie roles. For claim_team, we skip the roles sync.
    if (form.role !== 'claim_team') {
      payload.roles = [form.role]
    }

    const user = await auth.register(payload)
    const approved = user?.registration_status === 'approved' || user?.approved_at
    await router.replace(approved ? '/dashboard' : '/registration-status')
  } catch (error) {
    const errorBag = error.response?.data?.errors
    if (errorBag) {
      for (const [key, value] of Object.entries(errorBag)) {
        if (key in errors) errors[key] = Array.isArray(value) ? value[0] : value
      }
      errors.general = error.response?.data?.message || 'Registration failed. Please check the form.'
    } else {
      errors.general = error.response?.data?.message || error.message || 'Registration failed. Please try again.'
    }
  } finally {
    loading.value = false
  }
}
</script>

<style scoped>
input,
select,
button,
a,
label {
  transition: all 0.2s ease;
}

input:focus,
select:focus {
  outline: none;
}

input:-webkit-autofill,
input:-webkit-autofill:hover,
input:-webkit-autofill:focus {
  -webkit-box-shadow: 0 0 0 1000px #f9fafb inset !important;
  -webkit-text-fill-color: #111827 !important;
  caret-color: #111827;
}

.dark input:-webkit-autofill,
.dark input:-webkit-autofill:hover,
.dark input:-webkit-autofill:focus {
  -webkit-box-shadow: 0 0 0 1000px #1f2937 inset !important;
  -webkit-text-fill-color: #e5e7eb !important;
  caret-color: #e5e7eb;
}
</style>
<template>
  <section class="admin-dashboard">
    <header class="dashboard-header">
      <div>
        <p class="badge">Admin</p>
        <h1>Admin Dashboard</h1>
        <p class="subtitle">College Scheduling System</p>
      </div>
    </header>

    <div v-if="toastMessage" :class="['toast', toastType]">
      {{ toastMessage }}
    </div>

    <section class="stats-grid">
      <article class="stat-card">
        <span class="stat-icon">📚</span>
        <p class="stat-label">Courses</p>
        <p class="stat-value">{{ courses.length }}</p>
      </article>
      <article class="stat-card">
        <p class="stat-label">Departments</p>
        <p class="stat-value">{{ departments.length }}</p>
      </article>
      <article class="stat-card">
        <p class="stat-label">Levels</p>
        <p class="stat-value">{{ levels.length }}</p>
      </article>
      <article class="stat-card">
        <p class="stat-label">Groups</p>
        <p class="stat-value">{{ groups.length }}</p>
      </article>
      <article class="stat-card">
        <p class="stat-label">Rooms</p>
        <p class="stat-value">{{ rooms.length }}</p>
      </article>
      <article class="stat-card">
        <p class="stat-label">Schedules</p>
        <p class="stat-value">{{ schedules.length }}</p>
      </article>
    </section>

    <section class="import-panel">
      <h2>Upload Base Data</h2>
      <div class="import-fields">
        <label>
          Data type
          <select v-model="uploadType">
            <option v-for="option in uploadTypes" :key="option.value" :value="option.value">
              {{ option.label }}
            </option>
          </select>
        </label>

        <label>
          Excel file
          <input type="file" @change="handleUploadFile" accept=".xlsx,.csv" />
        </label>

        <button
          type="button"
          class="button-primary"
          @click="importBaseData"
          :disabled="uploadingBaseData"
        >
          {{ uploadingBaseData ? 'Uploading...' : 'Upload Data' }}
        </button>
      </div>

      <div v-if="uploadError" class="status error">{{ uploadError }}</div>
      <div v-if="uploadSuccess" class="status success">{{ uploadSuccess }}</div>

      <div v-if="uploadReport.length" class="import-report">
        <h3>Import Report</h3>
        <ul>
          <li v-for="(item, index) in uploadReport" :key="index">{{ item }}</li>
        </ul>
      </div>
    </section>

    <section class="tabs-panel">
      <div class="tabs">
        <button
          v-for="tab in tabs"
          :key="tab.key"
          :class="['tab-button', { active: activeTab === tab.key }]"
          @click="setActiveTab(tab.key)"
          type="button"
        >
          {{ tab.label }}
        </button>
      </div>

      <div class="tab-actions">
        <button class="button-primary" type="button" @click="generateSchedule">
          Generate Schedule
        </button>

        <label class="search-group">
          Semester
          <select v-model="selectedSemester">
            <option value="Fall">Fall</option>
            <option value="Spring">Spring</option>
            <option value="Summer">Summer</option>
          </select>
        </label>

        <button
          v-if="showCreateButton"
          class="button-primary"
          type="button"
          @click="openCreateModal"
        >
          Add {{ activeLabelSingular }}
        </button>

        <label class="search-group">
          Search
          <input type="search" v-model="searchQuery" :placeholder="`Search ${activeLabel}`" />
        </label>
      </div>

      <div v-if="skippedPreferences.length" class="skipped-preferences-panel">
        <h3>Skipped Preferences</h3>
        <table class="dashboard-table">
          <thead>
            <tr>
              <th>Doctor</th>
              <th>Course</th>
              <th>Day</th>
              <th>Start Time</th>
              <th>End Time</th>
              <th>Reason</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="pref in skippedPreferences"
              :key="pref.preference_id || pref.course_id + pref.doctor_id"
            >
              <td>{{ getDoctorName(pref.doctor_id) }}</td>
              <td>{{ getCourseName(pref.course_id) }}</td>
              <td>{{ pref.day || '-' }}</td>
              <td>{{ pref.start_time || '-' }}</td>
              <td>{{ pref.end_time || '-' }}</td>
              <td>{{ pref.reason || '-' }}</td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="tab-content">
        <table
          class="dashboard-table"
          v-if="activeTab === 'doctorPreferences' && doctorPreferences.length"
        >
          <thead>
            <tr>
              <th>Doctor</th>
              <th>Preferred Days</th>
              <th>Time Slots</th>
              <th>Preferred Courses</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="pref in doctorPreferences" :key="pref.id">
              <td>{{ pref.doctor?.name || `Doctor ${pref.doctor_id}` }}</td>
              <td>{{ pref.preferred_days?.join(', ') || '-' }}</td>
              <td>{{ pref.preferred_time_slots?.join(', ') || '-' }}</td>
              <td>
                <span v-if="pref.preferred_course_ids?.length">
                  {{ getCourseNames(pref.preferred_course_ids).join(', ') }}
                </span>
                <span v-else>-</span>
              </td>
            </tr>
          </tbody>
        </table>

        <table
          class="dashboard-table"
          v-else-if="activeTab !== 'doctorPreferences' && filteredRows.length"
        >
          <thead>
            <tr>
              <th v-for="header in activeHeaders" :key="header">{{ header }}</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="item in filteredRows" :key="item.id || item.name || item.code">
              <td v-for="field in activeFields" :key="field">
                <span v-if="field === 'course_id'">{{ getCourseName(item.course_id) }}</span>
                <span v-else-if="field === 'room_id'">{{ getRoomName(item.room_id) }}</span>
                <span v-else-if="field === 'group_id'">{{ getGroupName(item.group_id) }}</span>
                <span v-else>{{ formatValue(item[field]) }}</span>
              </td>
              <td class="actions-cell">
                <button type="button" @click="openEditModal(item)">Edit</button>
                <button type="button" class="button-danger" @click="deleteItem(item)">
                  Delete
                </button>
              </td>
            </tr>
          </tbody>
        </table>

        <div class="empty-state" v-else>No {{ activeLabel.toLowerCase() }} available.</div>
      </div>
    </section>

    <div v-if="modalOpen" class="modal-backdrop">
      <div class="modal-window">
        <div class="modal-header">
          <h2>{{ modalTitle }}</h2>
          <button type="button" class="modal-close" @click="closeModal">×</button>
        </div>

        <form class="modal-form" @submit.prevent="saveItem">
          <p class="modal-description">
            Use this form to {{ isEditing ? 'update' : 'create' }} a
            {{ activeLabelSingular.toLowerCase() }}.
          </p>

          <div v-for="field in activeFormFields" :key="field.key" class="modal-field">
            <label>
              {{ field.label }}
              <select v-if="field.type === 'select'" v-model="formData[field.key]" required>
                <option disabled value="">Select {{ field.label.toLowerCase() }}</option>
                <option v-for="option in getOptions(field)" :key="option.id" :value="option.id">
                  {{ option.name || option.id }}
                </option>
              </select>

              <input
                v-else
                :type="field.type"
                v-model="formData[field.key]"
                :placeholder="field.label"
                :required="field.required"
                :min="field.min"
              />
            </label>
          </div>

          <div class="modal-actions">
            <button type="button" class="button-secondary" @click="closeModal">Cancel</button>
            <button type="submit" class="button-primary">
              {{ isEditing ? 'Save Changes' : 'Create' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </section>
</template>

<script>
import api from '../services/api'

export default {
  name: 'AdminDashboard',
  data() {
    return {
      activeTab: 'courses',
      searchQuery: '',
      modalOpen: false,
      isEditing: false,
      toastMessage: '',
      toastType: 'success',
      toastTimer: null,
      formData: {
        id: null,
        name: '',
        code: '',
        credit_hours: '',
        department_id: '',
        level_id: '',
        students_count: '',
        course_id: '',
        room_id: '',
        group_id: '',
        day: '',
        start_time: '',
        end_time: '',
        type: '',
        note: '',
      },
      tabs: [
        { key: 'courses', label: 'Courses' },
        { key: 'departments', label: 'Departments' },
        { key: 'levels', label: 'Levels' },
        { key: 'groups', label: 'Groups' },
        { key: 'rooms', label: 'Rooms' },
        { key: 'schedules', label: 'Schedules' },
        { key: 'doctorPreferences', label: 'Doctor Preferences' },
      ],
      courses: [],
      departments: [],
      levels: [],
      groups: [],
      rooms: [],
      schedules: [],
      uploadType: 'departments',
      uploadFile: null,
      uploadingBaseData: false,
      uploadError: null,
      uploadSuccess: null,
      uploadReport: [],
      uploadTypes: [
        { value: 'departments', label: 'Departments' },
        { value: 'levels', label: 'Levels' },
        { value: 'rooms', label: 'Rooms' },
        { value: 'groups', label: 'Groups' },
        { value: 'courses', label: 'Courses' },
        { value: 'users', label: 'Users' },
      ],
      skippedPreferences: [],
      headersMap: {
        courses: ['ID', 'Name', 'Code', 'Credit Hours', 'Department ID', 'Level ID'],
        departments: ['ID', 'Name'],
        levels: ['ID', 'Name'],
        groups: ['ID', 'Name', 'Department ID', 'Level ID', 'Students Count'],
        rooms: ['ID', 'Name'],
        schedules: [
          'ID',
          'Course',
          'Room',
          'Group',
          'Day',
          'Start Time',
          'End Time',
          'Type',
          'Note',
        ],
        doctorPreferences: ['Doctor', 'Preferred Days', 'Time Slots', 'Courses'],
      },
      fieldsMap: {
        courses: ['id', 'name', 'code', 'credit_hours', 'department_id', 'level_id'],
        departments: ['id', 'name'],
        levels: ['id', 'name'],
        groups: ['id', 'name', 'department_id', 'level_id', 'students_count'],
        rooms: ['id', 'name'],
        schedules: [
          'id',
          'course_id',
          'room_id',
          'group_id',
          'day',
          'start_time',
          'end_time',
          'type',
          'note',
        ],
        doctorPreferences: [
          'doctor_name',
          'preferred_days',
          'preferred_time_slots',
          'preferred_course_ids',
        ],
      },
      selectedSemester: 'Fall',
      formFieldsMap: {
        courses: [
          { key: 'name', label: 'Name', type: 'text', required: true },
          { key: 'code', label: 'Code', type: 'text', required: true },
          { key: 'credit_hours', label: 'Credit Hours', type: 'number', required: true, min: 0 },
          { key: 'department_id', label: 'Department ID', type: 'number', required: false },
          { key: 'level_id', label: 'Level ID', type: 'number', required: false },
        ],
        departments: [{ key: 'name', label: 'Name', type: 'text', required: true }],
        levels: [{ key: 'name', label: 'Name', type: 'text', required: true }],
        groups: [
          { key: 'name', label: 'Name', type: 'text', required: true },
          { key: 'department_id', label: 'Department ID', type: 'number', required: false },
          { key: 'level_id', label: 'Level ID', type: 'number', required: false },
          {
            key: 'students_count',
            label: 'Students Count',
            type: 'number',
            required: true,
            min: 0,
          },
        ],
        rooms: [{ key: 'name', label: 'Name', type: 'text', required: true }],
        schedules: [
          { key: 'course_id', label: 'Course', type: 'select', required: true, options: 'courses' },
          { key: 'room_id', label: 'Room', type: 'select', required: true, options: 'rooms' },
          { key: 'group_id', label: 'Group', type: 'select', required: true, options: 'groups' },
          { key: 'day', label: 'Day', type: 'text', required: true },
          { key: 'start_time', label: 'Start Time', type: 'time', required: true },
          { key: 'end_time', label: 'End Time', type: 'time', required: true },
          { key: 'type', label: 'Type', type: 'text', required: true },
          { key: 'note', label: 'Note', type: 'text', required: false },
        ],
      },
    }
  },
  computed: {
    activeRows() {
      return this[this.activeTab] || []
    },
    activeHeaders() {
      return this.headersMap[this.activeTab] || []
    },
    showCreateButton() {
      return this.activeTab !== 'doctorPreferences'
    },
    activeFields() {
      return this.fieldsMap[this.activeTab] || []
    },
    activeFormFields() {
      return this.formFieldsMap[this.activeTab] || []
    },
    activeLabel() {
      const active = this.tabs.find((tab) => tab.key === this.activeTab)
      return active ? active.label : 'Records'
    },
    activeLabelSingular() {
      const map = {
        courses: 'Course',
        departments: 'Department',
        levels: 'Level',
        groups: 'Group',
        rooms: 'Room',
        schedules: 'Schedule',
        doctorPreferences: 'Doctor Preference',
      }
      return map[this.activeTab] || 'Record'
    },
    filteredRows() {
      const search = this.searchQuery.trim().toLowerCase()
      if (!search) {
        return this.activeRows
      }

      return this.activeRows.filter((item) => {
        return this.activeFields.some((field) => {
          let value = item[field]

          if (field === 'course_id') {
            value = this.getCourseName(item.course_id)
          } else if (field === 'room_id') {
            value = this.getRoomName(item.room_id)
          } else if (field === 'group_id') {
            value = this.getGroupName(item.group_id)
          }

          if (value === null || value === undefined) {
            return false
          }

          return String(value).toLowerCase().includes(search)
        })
      })
    },
    modalTitle() {
      return `${this.isEditing ? 'Edit' : 'Add'} ${this.activeLabelSingular}`
    },
  },
  async mounted() {
    await this.fetchAllResources()
  },
  methods: {
    setActiveTab(tabKey) {
      this.activeTab = tabKey
      this.searchQuery = ''
    },
    openCreateModal() {
      this.isEditing = false
      this.modalOpen = true
      this.resetForm()
    },
    openEditModal(item) {
      this.isEditing = true
      this.modalOpen = true
      this.formData = {
        id: item.id || null,
        name: item.name || '',
        code: item.code || '',
        credit_hours: item.credit_hours || '',
        department_id: item.department_id || '',
        level_id: item.level_id || '',
        students_count: item.students_count || '',
        course_id: item.course_id || '',
        room_id: item.room_id || '',
        group_id: item.group_id || '',
        day: item.day || '',
        start_time: item.start_time || '',
        end_time: item.end_time || '',
        type: item.type || '',
        note: item.note || '',
      }
    },
    closeModal() {
      this.modalOpen = false
      this.resetForm()
    },
    async saveItem() {
      const endpoint = this.getEndpoint(this.activeTab)
      const payload = {}

      this.activeFormFields.forEach((field) => {
        const value = this.formData[field.key]
        if (field.key === 'id') {
          return
        }

        if (field.type === 'number' || field.type === 'select') {
          payload[field.key] = value === '' ? null : Number(value)
        } else {
          payload[field.key] = value
        }
      })

      try {
        if (this.isEditing && this.formData.id) {
          await api.put(`${endpoint}/${this.formData.id}`, payload)
          this.showToast('success', `${this.activeLabelSingular} updated successfully.`)
        } else {
          await api.post(endpoint, payload)
          this.showToast('success', `${this.activeLabelSingular} created successfully.`)
        }

        await this.fetchAllResources()
        this.closeModal()
      } catch (error) {
        console.error(error)
        this.showToast('error', `Unable to save ${this.activeLabelSingular.toLowerCase()}.`)
      }
    },
    async deleteItem(item) {
      const confirmed = window.confirm(
        `Delete ${this.activeLabelSingular.toLowerCase()} ${item.id || item.name}?`,
      )
      if (!confirmed) {
        return
      }

      const endpoint = this.getEndpoint(this.activeTab)
      try {
        await api.delete(`${endpoint}/${item.id}`)
        await this.fetchAllResources()
        this.showToast('success', `${this.activeLabelSingular} deleted successfully.`)
      } catch (error) {
        console.error(error)
        this.showToast('error', `Unable to delete ${this.activeLabelSingular.toLowerCase()}.`)
      }
    },
    getEndpoint(key) {
      return `/${key}`
    },
    getOptions(field) {
      return this[field.options] || []
    },
    async fetchAllResources() {
      await Promise.all([
        this.fetchDepartments(),
        this.fetchLevels(),
        this.fetchCourses(),
        this.fetchRooms(),
        this.fetchGroups(),
        this.fetchSchedules(),
        this.fetchDoctorPreferences(),
      ])
    },
    async fetchDepartments() {
      const response = await api.get('/departments')
      this.departments = Array.isArray(response.data) ? response.data : response.data.data || []
    },
    async fetchLevels() {
      const response = await api.get('/levels')
      this.levels = Array.isArray(response.data) ? response.data : response.data.data || []
    },
    async fetchCourses() {
      const response = await api.get('/courses')
      this.courses = Array.isArray(response.data) ? response.data : response.data.data || []
    },
    async fetchRooms() {
      const response = await api.get('/rooms')
      this.rooms = Array.isArray(response.data) ? response.data : response.data.data || []
    },
    async fetchGroups() {
      const response = await api.get('/groups')
      this.groups = Array.isArray(response.data) ? response.data : response.data.data || []
    },
    async fetchSchedules() {
      const response = await api.get('/schedules')
      this.schedules = Array.isArray(response.data) ? response.data : response.data.data || []
    },
    async fetchDoctorPreferences() {
      const response = await api.get('/doctor-preferences')
      this.doctorPreferences = Array.isArray(response.data)
        ? response.data
        : response.data.data || []
    },
    handleUploadFile(event) {
      this.uploadError = null
      this.uploadSuccess = null
      this.uploadReport = []
      const file = event.target.files && event.target.files[0]
      this.uploadFile = file || null
    },
    async importBaseData() {
      if (!this.uploadFile) {
        this.uploadError = 'Please choose an Excel or CSV file to upload.'
        return
      }

      this.uploadingBaseData = true
      this.uploadError = null
      this.uploadSuccess = null
      this.uploadReport = []

      const formData = new FormData()
      formData.append('type', this.uploadType)
      formData.append('file', this.uploadFile)

      try {
        const response = await api.post('/import-base-data', formData, {
          headers: {
            'Content-Type': 'multipart/form-data',
          },
        })

        this.uploadSuccess = response.data.message || 'Base data uploaded successfully.'
        this.uploadReport = Array.isArray(response.data.report.errors)
          ? response.data.report.errors
          : []

        await this.fetchAllResources()
      } catch (error) {
        console.error(error)
        this.uploadError =
          error.response?.data?.message || 'Unable to import base data. Please try again.'
        if (error.response?.data?.report?.errors) {
          this.uploadReport = error.response.data.report.errors
        }
      } finally {
        this.uploadingBaseData = false
      }
    },
    async generateSchedule() {
      try {
        const response = await api.post('/generate-schedule', {
          semester: this.selectedSemester,
        })

        this.skippedPreferences = Array.isArray(response.data.skipped_preferences)
          ? response.data.skipped_preferences
          : []

        const successMessage = this.skippedPreferences.length
          ? 'Schedule generated successfully. Some preferences were skipped.'
          : 'Schedule generated successfully.'

        this.showToast('success', successMessage)
        await this.fetchSchedules()
      } catch (error) {
        console.error(error)
        this.showToast('error', 'Unable to generate schedule. Please try again.')
      }
    },
    formatValue(value) {
      if (value === null || value === undefined || value === '') {
        return '-'
      }
      return value
    },
    getCourseName(courseId) {
      const course = this.courses.find((item) => item.id === courseId)
      return course ? course.name : `Course ${courseId}`
    },
    getRoomName(roomId) {
      const room = this.rooms.find((item) => item.id === roomId)
      return room ? room.name : `Room ${roomId}`
    },
    getGroupName(groupId) {
      const group = this.groups.find((item) => item.id === groupId)
      return group ? group.name : `Group ${groupId}`
    },
    getCourseNames(courseIds) {
      return courseIds.map((id) => this.getCourseName(id))
    },
    showToast(type, message) {
      this.toastType = type
      this.toastMessage = message
      clearTimeout(this.toastTimer)
      this.toastTimer = setTimeout(() => {
        this.toastMessage = ''
      }, 4200)
    },
    resetForm() {
      this.formData = {
        id: null,
        name: '',
        code: '',
        credit_hours: '',
        department_id: '',
        level_id: '',
        students_count: '',
        course_id: '',
        room_id: '',
        group_id: '',
        day: '',
        start_time: '',
        end_time: '',
        type: '',
        note: '',
      }
    },
  },
}
</script>

<style scoped>
.admin-dashboard {
  max-width: 1180px;
  margin: 0 auto;
  padding: 2rem 1.5rem 3rem;
  min-height: 100vh;
  color: #f5f2e9;
  background:
    radial-gradient(circle at top, rgba(255, 221, 120, 0.12), transparent 28%),
    linear-gradient(180deg, #061827 0%, #071b35 100%);
}

.dashboard-header {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
  padding: 1.5rem;
  background: rgba(255, 255, 255, 0.06);
  border: 1px solid rgba(255, 255, 255, 0.12);
  border-radius: 1.75rem;
  box-shadow: 0 32px 80px rgba(0, 0, 0, 0.28);
  margin-bottom: 1.75rem;
}

.toast {
  position: fixed;
  top: 1rem;
  right: 1rem;
  padding: 1rem 1.25rem;
  border-radius: 1rem;
  border: 1px solid rgba(255, 255, 255, 0.15);
  background: rgba(10, 20, 45, 0.94);
  color: #fff;
  box-shadow: 0 20px 50px rgba(0, 0, 0, 0.35);
  z-index: 50;
  min-width: 220px;
}

.toast.success {
  border-color: rgba(255, 215, 103, 0.45);
  background: linear-gradient(180deg, rgba(13, 34, 67, 0.96), rgba(10, 20, 45, 0.95));
  color: #f8e2b0;
}

.toast.error {
  border-color: rgba(255, 92, 92, 0.45);
  background: linear-gradient(180deg, rgba(55, 18, 18, 0.95), rgba(10, 20, 45, 0.95));
  color: #fed7d7;
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 1rem;
  margin-bottom: 1.5rem;
}

.stat-card {
  position: relative;
  padding: 1.5rem;
  overflow: hidden;
  border-radius: 1.5rem;
  background: rgba(255, 255, 255, 0.06);
  border: 1px solid rgba(255, 255, 255, 0.12);
  backdrop-filter: blur(16px);
  box-shadow: 0 22px 50px rgba(0, 0, 0, 0.24);
}

.stat-card::before {
  content: '';
  position: absolute;
  inset: 0;
  background: radial-gradient(circle at top left, rgba(255, 215, 103, 0.22), transparent 35%);
  pointer-events: none;
}

.stat-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 3rem;
  height: 3rem;
  margin-bottom: 1rem;
  border-radius: 1rem;
  background: linear-gradient(135deg, rgba(255, 215, 103, 0.16), rgba(255, 255, 255, 0.1));
  color: #f4d876;
  font-size: 1.2rem;
}

.stat-label {
  margin: 0 0 0.75rem;
  color: rgba(255, 255, 255, 0.72);
  font-size: 0.85rem;
  letter-spacing: 0.12em;
  text-transform: uppercase;
}

.stat-value {
  margin: 0;
  font-size: 2.6rem;
  font-weight: 800;
  color: #fff;
}

.tabs {
  display: flex;
  flex-wrap: wrap;
  gap: 0.75rem;
  margin-bottom: 1rem;
}

.tab-button {
  padding: 0.95rem 1.35rem;
  border: 1px solid rgba(255, 255, 255, 0.12);
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.03);
  color: rgba(245, 242, 233, 0.88);
  font-weight: 600;
  cursor: pointer;
  transition: all 0.25s ease;
}

.tab-button.active {
  background: rgba(255, 215, 103, 0.18);
  border-color: rgba(255, 215, 103, 0.35);
  color: #fff;
}

.tab-button:hover {
  transform: translateY(-1px);
  background: rgba(255, 255, 255, 0.08);
}

.tab-actions {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 0.75rem;
  margin-bottom: 1rem;
}

.button-primary,
.button-secondary {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 140px;
  padding: 0.95rem 1.3rem;
  border-radius: 0.95rem;
  border: none;
  font-weight: 700;
  cursor: pointer;
  transition:
    transform 0.2s ease,
    opacity 0.2s ease;
}

.button-primary {
  background: linear-gradient(135deg, #d9b153, #f8e4a3);
  color: #08101b;
}

.button-primary:hover {
  transform: translateY(-1px);
}

.button-secondary {
  background: rgba(255, 255, 255, 0.08);
  color: #f5f2e9;
  border: 1px solid rgba(255, 255, 255, 0.16);
}

.search-group {
  display: grid;
  gap: 0.5rem;
  width: min(100%, 360px);
}

.search-group input {
  width: 100%;
  padding: 0.95rem 1rem;
  border-radius: 0.95rem;
  border: 1px solid rgba(255, 255, 255, 0.12);
  background: rgba(255, 255, 255, 0.05);
  color: #f5f2e9;
}

.search-group input:focus {
  outline: none;
  border-color: rgba(255, 215, 103, 0.45);
  box-shadow: 0 0 0 4px rgba(255, 215, 103, 0.12);
}

.tab-content {
  padding: 1.5rem;
  background: rgba(255, 255, 255, 0.06);
  border: 1px solid rgba(255, 255, 255, 0.12);
  border-radius: 1.5rem;
  backdrop-filter: blur(16px);
}

.dashboard-table {
  width: 100%;
  border-collapse: collapse;
  margin: 0 auto;
  background: transparent;
}

.dashboard-table th,
.dashboard-table td {
  padding: 1rem 1.1rem;
  border-bottom: 1px solid rgba(255, 255, 255, 0.08);
  text-align: left;
}

.dashboard-table th {
  background: rgba(255, 255, 255, 0.06);
  color: #f9e8ae;
  font-weight: 700;
}

.dashboard-table td {
  color: rgba(245, 242, 233, 0.92);
}

.dashboard-table tr:nth-child(even) {
  background: rgba(255, 255, 255, 0.03);
}

.dashboard-table tr:hover {
  background: rgba(255, 215, 103, 0.08);
}

.actions-cell {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
}

.actions-cell button {
  padding: 0.55rem 0.85rem;
  border: none;
  border-radius: 0.85rem;
  background: rgba(255, 255, 255, 0.08);
  color: #f5f2e9;
  cursor: pointer;
  transition:
    transform 0.2s ease,
    opacity 0.2s ease;
}

.actions-cell button:hover {
  transform: translateY(-1px);
}

.button-danger {
  background: #c34b3f;
  color: #fff;
}

.empty-state {
  padding: 2rem;
  text-align: center;
  color: rgba(245, 242, 233, 0.74);
}

.modal-backdrop {
  position: fixed;
  inset: 0;
  background: rgba(2, 12, 30, 0.9);
  display: grid;
  place-items: center;
  padding: 1.5rem;
  z-index: 50;
}

.modal-window {
  width: min(100%, 720px);
  background: rgba(10, 20, 40, 0.98);
  border: 1px solid rgba(255, 255, 255, 0.12);
  border-radius: 1.5rem;
  padding: 1.5rem;
  box-shadow: 0 32px 90px rgba(0, 0, 0, 0.45);
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  margin-bottom: 1rem;
}

.modal-header h2 {
  margin: 0;
  font-size: 1.6rem;
}

.modal-close {
  width: 2.5rem;
  height: 2.5rem;
  border: none;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.08);
  color: #f5f2e9;
  font-size: 1.25rem;
  cursor: pointer;
}

.modal-form {
  display: grid;
  gap: 1rem;
}

.modal-description {
  margin: 0 0 1rem;
  color: rgba(245, 242, 233, 0.72);
}

.modal-field {
  display: grid;
  gap: 0.5rem;
}

.modal-field label {
  display: grid;
  gap: 0.5rem;
  color: rgba(245, 242, 233, 0.88);
  font-weight: 600;
}

.modal-field input,
.modal-field select {
  width: 100%;
  padding: 0.95rem 1rem;
  border-radius: 0.95rem;
  border: 1px solid rgba(255, 255, 255, 0.12);
  background: rgba(255, 255, 255, 0.05);
  color: #f5f2e9;
}

.modal-field select {
  appearance: none;
}

.modal-actions {
  display: flex;
  justify-content: flex-end;
  gap: 0.75rem;
  flex-wrap: wrap;
}

@media (max-width: 850px) {
  .stats-grid {
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  }

  .tab-actions,
  .table-toolbar {
    justify-content: center;
  }
}
</style>

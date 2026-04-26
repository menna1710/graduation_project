<template>
  <section class="resource-page">
    <h1>Schedules</h1>

    <div class="generate-schedule-panel" v-if="currentUser?.role === 'admin'">
      <label>
        Semester
        <select v-model="selectedSemester">
          <option disabled value="">Select semester</option>
          <option v-for="semester in scheduleSemesters" :key="semester" :value="semester">
            {{ semester }}
          </option>
        </select>
      </label>
      <button
        type="button"
        class="button-primary"
        @click="generateSchedule"
        :disabled="generatingSchedule"
      >
        {{ generatingSchedule ? 'Generating...' : 'Generate Schedule' }}
      </button>
    </div>

    <form class="resource-form" @submit.prevent="submitSchedule">
      <label>
        Course
        <select v-model.number="form.course_id" required>
          <option disabled value="">Select a course</option>
          <option v-for="course in courses" :key="course.id" :value="course.id">
            {{ course.name || course.id }}
          </option>
        </select>
      </label>

      <label>
        Room
        <select v-model.number="form.room_id" required>
          <option disabled value="">Select a room</option>
          <option v-for="room in rooms" :key="room.id" :value="room.id">
            {{ room.name || room.id }}
          </option>
        </select>
      </label>

      <label>
        Group
        <select v-model.number="form.group_id" required>
          <option disabled value="">Select a group</option>
          <option v-for="group in groups" :key="group.id" :value="group.id">
            {{ group.name || group.id }}
          </option>
        </select>
      </label>

      <label>
        Doctor
        <select v-model.number="form.doctor_id" required>
          <option disabled value="">Select a doctor</option>
          <option v-for="doctor in doctors" :key="doctor.id" :value="doctor.id">
            {{ doctor.name || doctor.email || doctor.id }}
          </option>
        </select>
      </label>

      <label>
        Semester
        <select v-model="form.semester" required>
          <option disabled value="">Select a semester</option>
          <option v-for="semester in semesters" :key="semester" :value="semester">
            {{ semester }}
          </option>
        </select>
      </label>

      <label>
        Day
        <input type="text" v-model="form.day" placeholder="Enter day (e.g. Monday)" required />
      </label>

      <label>
        Start Time
        <input type="time" v-model="form.start_time" required />
      </label>

      <label>
        End Time
        <input type="time" v-model="form.end_time" required />
      </label>

      <label>
        Type
        <input type="text" v-model="form.type" placeholder="lecture or exam" required />
      </label>

      <label>
        Note
        <input type="text" v-model="form.note" placeholder="Optional note" />
      </label>

      <div class="form-actions">
        <button type="submit" :disabled="loading">
          {{ editing ? 'Update Schedule' : 'Create Schedule' }}
        </button>
        <button
          type="button"
          class="button-secondary"
          v-if="editing"
          @click="cancelEdit"
          :disabled="loading"
        >
          Cancel
        </button>
      </div>
    </form>

    <div v-if="loading" class="status">Loading schedules...</div>
    <div v-else-if="error" class="status error">
      <p>{{ error }}</p>
      <ul v-if="validationErrors.length" class="validation-errors">
        <li v-for="(message, index) in validationErrors" :key="index">{{ message }}</li>
      </ul>
    </div>
    <div v-else>
      <div v-if="success" class="status success">{{ success }}</div>
      <div
        v-if="generateResult && generateResult.skipped && generateResult.skipped.length"
        class="status error"
      >
        <strong>Skipped Reasons</strong>
        <ul>
          <li v-for="(item, index) in generateResult.skipped" :key="item.preference_id || index">
            {{ item.reason || 'Unknown reason' }}
          </li>
        </ul>
      </div>

      <section class="filters-panel">
        <div class="filters-grid">
          <label>
            Course
            <select v-model="filters.course_id">
              <option value="">All courses</option>
              <option v-for="course in courses" :key="course.id" :value="course.id">
                {{ course.name || course.id }}
              </option>
            </select>
          </label>

          <label>
            Room
            <select v-model="filters.room_id">
              <option value="">All rooms</option>
              <option v-for="room in rooms" :key="room.id" :value="room.id">
                {{ room.name || room.id }}
              </option>
            </select>
          </label>

          <label>
            Group
            <select v-model="filters.group_id">
              <option value="">All groups</option>
              <option v-for="group in groups" :key="group.id" :value="group.id">
                {{ group.name || group.id }}
              </option>
            </select>
          </label>

          <label>
            Day
            <select v-model="filters.day">
              <option value="">All days</option>
              <option v-for="day in days" :key="day" :value="day">{{ day }}</option>
            </select>
          </label>

          <label class="search-field">
            Search
            <input type="search" v-model="filters.search" placeholder="Search schedules" />
          </label>
        </div>

        <div class="filter-actions">
          <button type="button" class="button-secondary" @click="clearFilters">
            Clear Filters
          </button>
          <button type="button" @click="printSchedule">Print Schedule</button>
        </div>
      </section>

      <table v-if="displayedSchedules.length > 0" class="resource-table">
        <thead>
          <tr>
            <th v-for="header in headers" :key="header">{{ getHeaderLabel(header) }}</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(item, index) in displayedSchedules" :key="item.id || index">
            <td v-for="header in headers" :key="header">
              <span v-if="header === 'course_id'">{{ getCourseName(item.course_id) }}</span>
              <span v-else-if="header === 'doctor_id'">{{ getDoctorName(item.doctor_id) }}</span>
              <span v-else-if="header === 'room_id'">{{ getRoomName(item.room_id) }}</span>
              <span v-else-if="header === 'group_id'">{{ getGroupName(item.group_id) }}</span>
              <span v-else>{{ formatCell(item[header]) }}</span>
            </td>
            <td class="actions-cell">
              <button type="button" @click="startEdit(item)">Edit</button>
              <button type="button" class="button-danger" @click="deleteSchedule(item)">
                Delete
              </button>
            </td>
          </tr>
        </tbody>
      </table>

      <div v-else class="status">No schedules found.</div>
    </div>
  </section>
</template>

<script>
import api from '../services/api'
import { parseApiError } from '../services/apiError'

export default {
  data() {
    return {
      schedules: [],
      courses: [],
      rooms: [],
      groups: [],
      doctors: [],
      headers: [],
      loading: false,
      error: null,
      validationErrors: [],
      success: null,
      editing: false,
      form: {
        id: null,
        course_id: null,
        room_id: null,
        group_id: null,
        doctor_id: null,
        semester: '',
        day: '',
        start_time: '',
        end_time: '',
        type: '',
        note: '',
      },
      filters: {
        course_id: '',
        room_id: '',
        group_id: '',
        day: '',
        search: '',
      },
      days: ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
      semesters: ['Fall', 'Spring', 'Summer'],
      currentUser: null,
      selectedSemester: '',
      scheduleSemesters: ['First Semester', 'Second Semester', 'Summer Semester'],
      generatingSchedule: false,
      generateResult: null,
    }
  },
  async mounted() {
    this.currentUser = this.getCurrentUser()

    await Promise.all([
      this.fetchCourses(),
      this.fetchRooms(),
      this.fetchGroups(),
      this.fetchDoctors(),
    ])
    await this.fetchSchedules()
  },

  computed: {
    displayedSchedules() {
      return this.schedules.filter((schedule) => {
        if (this.filters.course_id && schedule.course_id !== Number(this.filters.course_id)) {
          return false
        }
        if (this.filters.room_id && schedule.room_id !== Number(this.filters.room_id)) {
          return false
        }
        if (this.filters.group_id && schedule.group_id !== Number(this.filters.group_id)) {
          return false
        }
        if (this.filters.day && schedule.day !== this.filters.day) {
          return false
        }

        const search = this.filters.search.trim().toLowerCase()
        if (search) {
          const values = [
            this.getCourseName(schedule.course_id),
            this.getDoctorName(schedule.doctor_id),
            this.getRoomName(schedule.room_id),
            this.getGroupName(schedule.group_id),
            schedule.semester,
            schedule.day,
            schedule.start_time,
            schedule.end_time,
            schedule.type,
            schedule.note,
          ]
            .filter(Boolean)
            .join(' ')
            .toLowerCase()
          return values.includes(search)
        }

        return true
      })
    },
  },

  methods: {
    async fetchSchedules() {
      this.loading = true
      this.error = null

      try {
        const response = await api.get('/schedules')
        this.schedules = Array.isArray(response.data) ? response.data : response.data.data || []

        if (this.schedules.length > 0) {
          this.headers = [
            'course_id',
            'doctor_id',
            'room_id',
            'group_id',
            'semester',
            'day',
            'start_time',
            'end_time',
          ]
        } else {
          this.headers = [
            'course_id',
            'doctor_id',
            'room_id',
            'group_id',
            'semester',
            'day',
            'start_time',
            'end_time',
          ]
        }
      } catch (err) {
        console.error(err)
        this.handleApiError(err, 'Unable to load schedules. Please try again.')
      } finally {
        this.loading = false
      }
    },

    getCurrentUser() {
      const rawUser = localStorage.getItem('user')
      return rawUser ? JSON.parse(rawUser) : null
    },

    async generateSchedule() {
      if (this.generatingSchedule) {
        return
      }

      this.error = null
      this.success = null
      this.generateResult = null

      if (!this.selectedSemester) {
        this.error = 'Please select a semester before generating the schedule.'
        return
      }

      this.generatingSchedule = true

      try {
        const response = await api.post('/generate-schedule', {
          semester: this.selectedSemester,
        })

        const result = response.data || {}
        this.generateResult = result
        this.success = result.message || 'Schedule generated successfully.'

        if (result.generated_count !== undefined && result.skipped_count !== undefined) {
          this.success += ` Generated: ${result.generated_count}, Skipped: ${result.skipped_count}.`
        }

        await this.fetchSchedules()
      } catch (err) {
        console.error(err)
        this.handleApiError(err, 'Unable to generate schedule. Please try again.')
      } finally {
        this.generatingSchedule = false
      }
    },

    async submitSchedule() {
      if (!this.form.course_id || !this.form.room_id || !this.form.group_id) {
        this.error = 'Course, room, and group are required.'
        return
      }
      if (!this.form.day.trim()) {
        this.error = 'Day is required.'
        return
      }
      if (!this.form.doctor_id) {
        this.error = 'Doctor is required.'
        return
      }
      if (!this.form.semester.trim()) {
        this.error = 'Semester is required.'
        return
      }
      if (!this.form.start_time || !this.form.end_time) {
        this.error = 'Start and end time are required.'
        return
      }
      if (!this.form.type.trim()) {
        this.error = 'Type is required.'
        return
      }

      this.loading = true
      this.error = null
      this.success = null

      const payload = {
        course_id: this.form.course_id,
        room_id: this.form.room_id,
        group_id: this.form.group_id,
        doctor_id: this.form.doctor_id,
        semester: this.form.semester,
        day: this.form.day,
        start_time: this.form.start_time,
        end_time: this.form.end_time,
        type: this.form.type,
        note: this.form.note,
      }

      try {
        if (this.editing && this.form.id) {
          await api.put(`/schedules/${this.form.id}`, payload)
          this.success = 'Schedule updated successfully.'
        } else {
          await api.post('/schedules', payload)
          this.success = 'Schedule created successfully.'
        }

        this.resetForm()
        await this.fetchSchedules()
      } catch (err) {
        console.error(err)
        this.handleApiError(err, 'Unable to save schedule. Please try again.')
      } finally {
        this.loading = false
      }
    },

    startEdit(schedule) {
      this.editing = true
      this.form.id = schedule.id
      this.form.course_id = schedule.course_id || null
      this.form.room_id = schedule.room_id || null
      this.form.group_id = schedule.group_id || null
      this.form.doctor_id = schedule.doctor_id || null
      this.form.semester = schedule.semester || ''
      this.form.day = schedule.day || ''
      this.form.start_time = schedule.start_time || ''
      this.form.end_time = schedule.end_time || ''
      this.form.type = schedule.type || ''
      this.form.note = schedule.note || ''
      this.error = null
      this.success = null
    },

    cancelEdit() {
      this.resetForm()
      this.error = null
      this.success = null
    },

    async deleteSchedule(schedule) {
      const confirmed = window.confirm(`Delete schedule #${schedule.id}?`)
      if (!confirmed) {
        return
      }

      this.loading = true
      this.error = null
      this.success = null

      try {
        await api.delete(`/schedules/${schedule.id}`)
        this.success = 'Schedule deleted successfully.'
        await this.fetchSchedules()
      } catch (err) {
        console.error(err)
        this.handleApiError(err, 'Unable to delete schedule. Please try again.')
      } finally {
        this.loading = false
      }
    },

    getCourseName(course_id) {
      const course = this.courses.find((item) => item.id === course_id)
      return course ? course.name : `Course ${course_id}`
    },

    getDoctorName(doctor_id) {
      const doctor = this.doctors.find((item) => item.id === doctor_id)
      return doctor ? doctor.name : `Doctor ${doctor_id}`
    },

    getHeaderLabel(header) {
      const labels = {
        course_id: 'Course',
        doctor_id: 'Doctor',
        room_id: 'Room',
        group_id: 'Group',
        semester: 'Semester',
        day: 'Day',
        start_time: 'Start Time',
        end_time: 'End Time',
      }
      return labels[header] || header
    },

    getRoomName(room_id) {
      const room = this.rooms.find((item) => item.id === room_id)
      return room ? room.name : `Room ${room_id}`
    },

    getGroupName(group_id) {
      const group = this.groups.find((item) => item.id === group_id)
      return group ? group.name : `Group ${group_id}`
    },

    async fetchCourses() {
      try {
        const response = await api.get('/courses')
        this.courses = Array.isArray(response.data) ? response.data : response.data.data || []
      } catch (err) {
        console.error(err)
      }
    },

    async fetchRooms() {
      try {
        const response = await api.get('/rooms')
        this.rooms = Array.isArray(response.data) ? response.data : response.data.data || []
      } catch (err) {
        console.error(err)
      }
    },

    async fetchGroups() {
      try {
        const response = await api.get('/groups')
        this.groups = Array.isArray(response.data) ? response.data : response.data.data || []
      } catch (err) {
        console.error(err)
      }
    },

    async fetchDoctors() {
      try {
        const response = await api.get('/doctors')
        this.doctors = Array.isArray(response.data) ? response.data : response.data.data || []
      } catch (err) {
        console.error(err)
      }
    },

    handleApiError(error, fallbackMessage) {
      const { summary, errors } = parseApiError(error, fallbackMessage)
      this.error = summary
      this.validationErrors = errors
    },

    resetForm() {
      this.editing = false
      this.form.id = null
      this.form.course_id = null
      this.form.room_id = null
      this.form.group_id = null
      this.form.day = ''
      this.form.start_time = ''
      this.form.end_time = ''
      this.form.type = ''
      this.form.note = ''
      this.validationErrors = []
    },

    clearFilters() {
      this.filters.course_id = ''
      this.filters.room_id = ''
      this.filters.group_id = ''
      this.filters.day = ''
      this.filters.search = ''
    },

    printSchedule() {
      window.print()
    },

    formatCell(value) {
      if (value === null || value === undefined) {
        return ''
      }
      if (typeof value === 'object') {
        return JSON.stringify(value)
      }
      return value
    },
  },
}
</script>

<style scoped>
.resource-page {
  max-width: 960px;
  margin: 0 auto;
  padding: 1.5rem;
}

.resource-page h1 {
  margin-bottom: 1rem;
  font-size: clamp(2rem, 2.2vw, 2.5rem);
  color: var(--text);
}

.resource-form {
  display: grid;
  gap: 1rem;
  margin-bottom: 1.5rem;
  padding: 1.5rem;
  background: rgba(255, 255, 255, 0.04);
  border: 1px solid rgba(255, 255, 255, 0.08);
  border-radius: 1.25rem;
  box-shadow: 0 24px 60px rgba(0, 0, 0, 0.18);
}

.resource-form label {
  display: grid;
  gap: 0.5rem;
  color: rgba(255, 255, 255, 0.85);
  font-weight: 600;
}

.resource-form input,
.resource-form select {
  width: 100%;
  padding: 0.95rem 1rem;
  border: 1px solid rgba(255, 255, 255, 0.12);
  border-radius: 0.85rem;
  background: rgba(255, 255, 255, 0.04);
  color: var(--text);
  font-size: 1rem;
}

.resource-form input:focus,
.resource-form select:focus {
  border-color: var(--accent);
  outline: none;
  box-shadow: 0 0 0 4px rgba(216, 171, 37, 0.14);
}

.form-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.75rem;
}

.filters-panel {
  display: grid;
  gap: 1rem;
  margin-bottom: 1rem;
  padding: 1.5rem;
  background: rgba(255, 255, 255, 0.04);
  border: 1px solid rgba(255, 255, 255, 0.08);
  border-radius: 1.25rem;
}

.filters-grid {
  display: grid;
  gap: 1rem;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
}

.filters-grid label {
  display: grid;
  gap: 0.5rem;
  color: rgba(255, 255, 255, 0.85);
  font-weight: 600;
}

.search-field input {
  width: 100%;
}

.filter-actions {
  display: flex;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 0.75rem;
}

.filter-actions button,
.resource-form button {
  padding: 0.9rem 1.25rem;
  border: none;
  border-radius: 0.95rem;
  cursor: pointer;
  background: linear-gradient(135deg, var(--accent), #f1c56c);
  color: #08101b;
  font-weight: 700;
  transition:
    transform 0.2s ease,
    opacity 0.2s ease;
}

.filter-actions button:hover:not(:disabled),
.resource-form button:hover:not(:disabled) {
  transform: translateY(-1px);
}

.button-secondary {
  background: rgba(255, 255, 255, 0.06);
  color: var(--text);
  border: 1px solid rgba(255, 255, 255, 0.14);
}

.button-danger {
  background: #d15b20;
  color: white;
}

.resource-form button:disabled,
.resource-table button:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

.generate-schedule-panel {
  display: flex;
  flex-wrap: wrap;
  gap: 1rem;
  align-items: flex-end;
  margin-bottom: 1.5rem;
}

.generate-schedule-panel label {
  display: grid;
  gap: 0.5rem;
  color: rgba(255, 255, 255, 0.85);
  font-weight: 600;
}

.generate-schedule-panel select {
  min-width: 220px;
  padding: 0.95rem 1rem;
  border: 1px solid rgba(255, 255, 255, 0.12);
  border-radius: 0.85rem;
  background: rgba(255, 255, 255, 0.04);
  color: var(--text);
}

.status {
  margin: 1rem 0;
  padding: 1rem 1.1rem;
  border-radius: 1rem;
  background: rgba(255, 255, 255, 0.04);
  border: 1px solid rgba(255, 255, 255, 0.08);
  color: var(--text);
}

.status.error {
  background: rgba(249, 115, 22, 0.16);
  border-color: rgba(249, 115, 22, 0.35);
  color: #fee2e2;
}

.status.success {
  background: rgba(34, 197, 94, 0.14);
  border-color: rgba(34, 197, 94, 0.35);
  color: #d1fae5;
}

.validation-errors {
  margin: 0.75rem 0 0;
  padding-left: 1.15rem;
  color: #fee2e2;
}

.validation-errors li {
  margin-bottom: 0.35rem;
}

.resource-table {
  width: 100%;
  border-collapse: collapse;
  margin-top: 1rem;
  background: rgba(255, 255, 255, 0.04);
  border: 1px solid rgba(255, 255, 255, 0.08);
  border-radius: 1rem;
  overflow: hidden;
}

.resource-table th,
.resource-table td {
  border: 1px solid rgba(255, 255, 255, 0.08);
  padding: 0.95rem 1rem;
  text-align: left;
}

.resource-table th {
  background: rgba(255, 255, 255, 0.06);
  color: #f3e2a7;
  font-weight: 700;
}

.resource-table td {
  color: rgba(255, 255, 255, 0.9);
}

.resource-table tr:nth-child(even) {
  background: rgba(255, 255, 255, 0.03);
}

.resource-table tr:hover {
  background: rgba(216, 171, 37, 0.08);
}

.actions-cell {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
}

.resource-table button {
  padding: 0.55rem 0.85rem;
  border: none;
  border-radius: 0.85rem;
  cursor: pointer;
  color: var(--text);
  background: rgba(255, 255, 255, 0.08);
  transition:
    transform 0.2s ease,
    opacity 0.2s ease;
}

.resource-table button:hover:not(:disabled) {
  transform: translateY(-1px);
}

.resource-table button.button-danger {
  background: #c33c1d;
}

.resource-table button.button-danger:hover:not(:disabled) {
  opacity: 0.95;
}

.resource-table button[type='button'] {
  background: rgba(255, 255, 255, 0.08);
}

@media (max-width: 640px) {
  .resource-page {
    padding: 1rem;
  }

  .resource-form,
  .filters-panel {
    padding: 1rem;
  }
}
</style>

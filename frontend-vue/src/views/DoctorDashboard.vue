<template>
  <section class="doctor-page">
    <div class="hero">
      <span class="badge">DOCTOR</span>
      <h1>Doctor Dashboard</h1>
      <p>Manage your teaching preferences and review submitted requests.</p>
    </div>

    <div class="panel">
      <div class="section-header">
        <h2>Doctor Preferences</h2>
        <span class="status-label" v-if="loading">Loading...</span>
        <span class="status-label success" v-if="successMessage">{{ successMessage }}</span>
        <span class="status-label error" v-if="errorMessage">{{ errorMessage }}</span>
      </div>

      <form class="preference-form" @submit.prevent="savePreference">
        <div class="form-grid">
          <label>
            Course
            <select v-model="preferenceForm.course_id" required>
              <option value="" disabled>Select course</option>
              <option v-for="course in courses" :key="course.id" :value="course.id">
                {{ course.name }}
              </option>
            </select>
          </label>

          <label>
            Semester
            <select v-model="preferenceForm.semester" required>
              <option value="" disabled>Select semester</option>
              <option value="First Semester">First Semester</option>
              <option value="Second Semester">Second Semester</option>
              <option value="Summer Semester">Summer Semester</option>
            </select>
          </label>

          <label>
            Day
            <select v-model="preferenceForm.day" required>
              <option value="" disabled>Select day</option>
              <option value="Saturday">Saturday</option>
              <option value="Sunday">Sunday</option>
              <option value="Monday">Monday</option>
              <option value="Tuesday">Tuesday</option>
              <option value="Wednesday">Wednesday</option>
              <option value="Thursday">Thursday</option>
            </select>
          </label>

          <label>
            Start Time
            <input type="time" v-model="preferenceForm.start_time" required />
          </label>

          <label>
            End Time
            <input type="time" v-model="preferenceForm.end_time" required />
          </label>
        </div>

        <div class="form-actions">
          <button type="submit" class="button-primary" :disabled="saving">
            {{ saving ? 'Saving...' : 'Save Preference' }}
          </button>
        </div>
      </form>

      <div class="preferences-table-wrapper">
        <table class="dashboard-table" v-if="preferences.length">
          <thead>
            <tr>
              <th>Course</th>
              <th>Semester</th>
              <th>Day</th>
              <th>Start</th>
              <th>End</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="preference in preferences" :key="preference.id">
              <td>{{ preference.course?.name || preference.course_id }}</td>
              <td>{{ preference.semester }}</td>
              <td>{{ preference.day }}</td>
              <td>{{ preference.start_time }}</td>
              <td>{{ preference.end_time }}</td>
              <td>
                <button
                  type="button"
                  class="button-secondary"
                  @click="deletePreference(preference.id)"
                >
                  Delete
                </button>
              </td>
            </tr>
          </tbody>
        </table>
        <p v-else class="muted">No preferences submitted yet.</p>
      </div>
    </div>

    <div class="panel">
      <h2>Final Schedule</h2>
      <p class="muted">Your generated schedule will appear here once available.</p>
    </div>
  </section>
</template>

<script>
import api from '../services/api'

export default {
  name: 'DoctorDashboard',
  data() {
    return {
      courses: [],
      preferences: [],
      preferenceForm: {
        course_id: '',
        semester: '',
        day: '',
        start_time: '',
        end_time: '',
      },
      loading: false,
      saving: false,
      successMessage: '',
      errorMessage: '',
    }
  },
  async mounted() {
    this.loading = true
    this.errorMessage = ''

    try {
      await Promise.all([this.loadCourses(), this.loadPreferences()])
    } catch (err) {
      this.errorMessage = 'Unable to load preferences. Please try again.'
      console.error(err)
    } finally {
      this.loading = false
    }
  },
  methods: {
    async loadCourses() {
      const response = await api.get('/courses')
      this.courses = Array.isArray(response.data) ? response.data : response.data.data || []
    },
    async loadPreferences() {
      const response = await api.get('/doctor-preferences')
      this.preferences = Array.isArray(response.data) ? response.data : response.data.data || []
    },
    async savePreference() {
      this.saving = true
      this.successMessage = ''
      this.errorMessage = ''

      try {
        await api.post('/doctor-preferences', {
          course_id: this.preferenceForm.course_id,
          semester: this.preferenceForm.semester,
          day: this.preferenceForm.day,
          start_time: this.preferenceForm.start_time,
          end_time: this.preferenceForm.end_time,
        })

        this.successMessage = 'Preference saved successfully.'
        this.preferenceForm = {
          course_id: '',
          semester: '',
          day: '',
          start_time: '',
          end_time: '',
        }
        await this.loadPreferences()
      } catch (err) {
        this.errorMessage = err.response?.data?.message || 'Could not save preference.'
        console.error(err)
      } finally {
        this.saving = false
      }
    },
    async deletePreference(id) {
      this.successMessage = ''
      this.errorMessage = ''

      try {
        await api.delete(`/doctor-preferences/${id}`)
        this.successMessage = 'Preference deleted successfully.'
        await this.loadPreferences()
      } catch (err) {
        this.errorMessage = err.response?.data?.message || 'Could not delete preference.'
        console.error(err)
      }
    },
  },
}
</script>

<style scoped>
.doctor-page {
  min-height: 100vh;
  padding: 32px;
  background: linear-gradient(180deg, #04101f 0%, #081b34 100%);
  color: #f5e4b3;
}

.hero,
.panel {
  background: rgba(255, 255, 255, 0.04);
  border: 1px solid rgba(201, 168, 76, 0.25);
  border-radius: 18px;
  padding: 28px;
  margin-bottom: 24px;
}

.badge {
  display: inline-block;
  background: rgba(201, 168, 76, 0.18);
  color: #f4d471;
  border: 1px solid rgba(201, 168, 76, 0.4);
  border-radius: 999px;
  padding: 8px 16px;
  font-weight: 700;
  margin-bottom: 14px;
}

.section-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  flex-wrap: wrap;
}

.section-header h2 {
  margin: 0;
  font-size: 1.6rem;
}

.status-label {
  color: #f5e4b3;
  font-size: 0.95rem;
}

.status-label.success {
  color: #d8c87b;
}

.status-label.error {
  color: #f3b192;
}

.preference-form {
  margin-top: 20px;
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px;
}

.form-grid label {
  display: grid;
  gap: 8px;
  color: #f5e4b3;
}

.form-grid select,
.form-grid input {
  width: 100%;
  padding: 12px 14px;
  border-radius: 12px;
  border: 1px solid rgba(255, 255, 255, 0.12);
  background: rgba(255, 255, 255, 0.05);
  color: #f5e4b3;
}

.form-actions {
  margin-top: 18px;
  display: flex;
  justify-content: flex-end;
}

.button-primary,
.button-secondary {
  border: none;
  border-radius: 999px;
  padding: 12px 20px;
  font-weight: 700;
  cursor: pointer;
}

.button-primary {
  background: #d8b44c;
  color: #081b34;
}

.button-primary:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.button-secondary {
  background: transparent;
  color: #f5e4b3;
  border: 1px solid rgba(255, 255, 255, 0.18);
}

.dashboard-table {
  width: 100%;
  border-collapse: collapse;
  margin-top: 22px;
  background: rgba(255, 255, 255, 0.03);
  border-radius: 14px;
  overflow: hidden;
}

.dashboard-table th,
.dashboard-table td {
  padding: 14px 16px;
  text-align: left;
  border-bottom: 1px solid rgba(255, 255, 255, 0.08);
}

.dashboard-table th {
  background: rgba(255, 255, 255, 0.05);
  color: #f4d471;
}

.dashboard-table tbody tr:hover {
  background: rgba(255, 255, 255, 0.04);
}

.muted {
  color: rgba(245, 228, 179, 0.7);
}

.preferences-table-wrapper {
  margin-top: 24px;
}

@media (max-width: 760px) {
  .form-grid {
    grid-template-columns: 1fr;
  }

  .form-actions {
    justify-content: stretch;
  }
}
</style>

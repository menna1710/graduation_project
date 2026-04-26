<template>
  <section class="timetable-page">
    <header class="page-header">
      <div>
        <p class="badge">Student</p>
        <h1>College Timetable</h1>
        <p class="subtitle">Select department, level, group, and semester to view your schedule</p>
      </div>
    </header>

    <div v-if="loading" class="status">Loading timetable options...</div>
    <div v-else-if="error" class="status error">{{ error }}</div>

    <div v-else>
      <section class="filters-panel">
        <div class="selection-card">
          <div class="filter-item">
            <label>
              Department
              <select v-model="selectedDepartment" @change="resetGroup">
                <option value="">All departments</option>
                <option
                  v-for="department in departments"
                  :key="department.id"
                  :value="department.id"
                >
                  {{ department.name }}
                </option>
              </select>
            </label>
          </div>

          <div class="filter-item">
            <label>
              Level
              <select v-model="selectedLevel" @change="resetGroup">
                <option value="">All levels</option>
                <option v-for="level in levels" :key="level.id" :value="level.id">
                  {{ level.name }}
                </option>
              </select>
            </label>
          </div>

          <div class="filter-item">
            <label>
              Group
              <select v-model="selectedGroup">
                <option value="">Select group</option>
                <option v-for="group in filteredGroups" :key="group.id" :value="group.id">
                  {{ group.name }}
                </option>
              </select>
            </label>
          </div>

          <div class="filter-item">
            <label>
              Semester
              <select v-model="selectedSemester">
                <option value="">Select semester</option>
                <option value="Fall">Fall</option>
                <option value="Spring">Spring</option>
                <option value="Summer">Summer</option>
              </select>
            </label>
          </div>

          <div class="filter-actions">
            <button
              class="button-primary"
              type="button"
              @click="showSchedule"
              :disabled="!selectedGroup || !selectedSemester || scheduleLoading"
            >
              Show Timetable
            </button>
            <button class="button-secondary" type="button" @click="printPage">Print</button>
          </div>
        </div>
      </section>

      <section class="schedule-panel">
        <div v-if="scheduleLoading" class="status">Loading timetable...</div>
        <div v-else-if="scheduleError" class="status error">{{ scheduleError }}</div>
        <div v-else-if="!displaySchedules" class="empty-state">
          Select a group and click "Show Timetable" to view the timetable.
        </div>

        <div v-else-if="displaySchedules && selectedSchedules.length === 0" class="empty-state">
          No schedules found for the selected group.
        </div>

        <table v-else class="schedule-table">
          <thead>
            <tr>
              <th>Subject</th>
              <th>Doctor</th>
              <th>Room</th>
              <th>Day</th>
              <th>Start Time</th>
              <th>End Time</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="schedule in selectedSchedules" :key="schedule.id">
              <td>{{ schedule.course?.name || '-' }}</td>
              <td>{{ schedule.doctor?.name || '-' }}</td>
              <td>{{ schedule.room?.name || '-' }}</td>
              <td>{{ schedule.day || '-' }}</td>
              <td>{{ schedule.start_time || '-' }}</td>
              <td>{{ schedule.end_time || '-' }}</td>
            </tr>
          </tbody>
        </table>
      </section>
    </div>
  </section>
</template>

<script>
import api from '../services/api'

export default {
  name: 'TimetableView',
  data() {
    return {
      departments: [],
      levels: [],
      groups: [],
      schedules: [],
      selectedDepartment: '',
      selectedLevel: '',
      selectedGroup: '',
      selectedSemester: '',
      displaySchedules: false,
      loading: false,
      error: null,
      scheduleLoading: false,
      scheduleError: null,
    }
  },
  computed: {
    filteredGroups() {
      if (!this.selectedDepartment && !this.selectedLevel) {
        return this.groups
      }

      return this.groups.filter((group) => {
        if (group.department_id == null || group.level_id == null) {
          return true
        }

        const matchesDepartment = this.selectedDepartment
          ? group.department_id === Number(this.selectedDepartment)
          : true
        const matchesLevel = this.selectedLevel
          ? group.level_id === Number(this.selectedLevel)
          : true

        return matchesDepartment && matchesLevel
      })
    },
    selectedSchedules() {
      return this.schedules
    },
  },
  async mounted() {
    this.loading = true
    this.error = null

    try {
      await Promise.all([this.loadDepartments(), this.loadLevels(), this.loadGroups()])
    } catch (err) {
      console.error(err)
      this.error = 'Unable to load timetable data. Please try again.'
    } finally {
      this.loading = false
    }
  },
  methods: {
    resetGroup() {
      this.selectedGroup = ''
      this.displaySchedules = false
      this.scheduleError = null
    },
    async showSchedule() {
      this.displaySchedules = false
      this.scheduleLoading = true
      this.scheduleError = null

      try {
        const response = await api.get('/timetable', {
          params: {
            department_id: this.selectedDepartment,
            level_id: this.selectedLevel,
            group_id: this.selectedGroup,
            semester: this.selectedSemester,
          },
        })

        this.schedules = Array.isArray(response.data) ? response.data : response.data.data || []
        this.displaySchedules = true
      } catch (err) {
        console.error(err)
        this.scheduleError = 'Unable to load timetable. Please try again.'
      } finally {
        this.scheduleLoading = false
      }
    },
    printPage() {
      window.print()
    },
    async loadDepartments() {
      const response = await api.get('/departments')
      this.departments = Array.isArray(response.data) ? response.data : response.data.data || []
    },
    async loadLevels() {
      const response = await api.get('/levels')
      this.levels = Array.isArray(response.data) ? response.data : response.data.data || []
    },
    async loadGroups() {
      const response = await api.get('/groups')
      this.groups = Array.isArray(response.data) ? response.data : response.data.data || []
    },
  },
}
</script>

<style scoped>
.timetable-page {
  max-width: 1180px;
  margin: 0 auto;
  padding: 2rem 1.5rem 3rem;
  min-height: 100vh;
  color: #f5f2e9;
  background:
    radial-gradient(circle at top, rgba(255, 221, 120, 0.12), transparent 28%),
    linear-gradient(180deg, #061827 0%, #071b35 100%);
}

.page-header {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
  padding: 1.75rem;
  background: rgba(255, 255, 255, 0.05);
  border: 1px solid rgba(255, 255, 255, 0.12);
  border-radius: 1.75rem;
  box-shadow: 0 30px 80px rgba(0, 0, 0, 0.25);
  margin-bottom: 1.75rem;
}

.badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 0.45rem 1rem;
  border-radius: 999px;
  background: rgba(216, 171, 37, 0.18);
  color: #f2d78d;
  font-size: 0.85rem;
  font-weight: 700;
  letter-spacing: 0.05em;
  text-transform: uppercase;
}

.page-header h1 {
  margin: 0;
  font-size: clamp(2rem, 2.5vw, 2.8rem);
}

.subtitle {
  margin: 0;
  color: rgba(255, 255, 255, 0.72);
  font-size: 1rem;
}

.status {
  margin-bottom: 1.5rem;
  padding: 1rem 1.25rem;
  border-radius: 1rem;
  background: rgba(255, 255, 255, 0.08);
  border: 1px solid rgba(255, 255, 255, 0.12);
  color: #f5f2e9;
}

.status.error {
  background: rgba(80, 15, 15, 0.9);
  border-color: rgba(255, 96, 96, 0.25);
  color: #ffdede;
}

.filters-panel {
  display: grid;
  gap: 1rem;
  margin-bottom: 1.75rem;
}

.selection-card {
  display: grid;
  grid-template-columns: repeat(3, minmax(220px, 1fr));
  gap: 1rem;
  padding: 1.5rem;
  border-radius: 1.5rem;
  background: rgba(255, 255, 255, 0.06);
  border: 1px solid rgba(255, 255, 255, 0.12);
  box-shadow: 0 25px 60px rgba(0, 0, 0, 0.18);
}

.filter-item {
  display: grid;
  gap: 0.75rem;
}

.filter-item label {
  display: grid;
  gap: 0.5rem;
  color: rgba(245, 242, 233, 0.88);
  font-weight: 600;
}

.filter-item select {
  width: 100%;
  padding: 0.95rem 1rem;
  border-radius: 1rem;
  border: 1px solid rgba(255, 255, 255, 0.14);
  background: rgba(255, 255, 255, 0.05);
  color: #f5f2e9;
}

.filter-actions {
  display: flex;
  align-items: flex-end;
  justify-content: flex-end;
}

.button-primary,
.button-secondary {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 150px;
  padding: 0.95rem 1.25rem;
  border-radius: 1rem;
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

.button-primary:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.button-secondary {
  background: rgba(255, 255, 255, 0.08);
  color: #f5f2e9;
  border: 1px solid rgba(255, 255, 255, 0.14);
}

.schedule-panel {
  padding: 1.5rem;
  background: rgba(255, 255, 255, 0.05);
  border: 1px solid rgba(255, 255, 255, 0.12);
  border-radius: 1.5rem;
  backdrop-filter: blur(14px);
  box-shadow: 0 20px 55px rgba(0, 0, 0, 0.16);
}

.schedule-table {
  width: 100%;
  border-collapse: collapse;
}

.schedule-table th,
.schedule-table td {
  padding: 1rem 1.1rem;
  border-bottom: 1px solid rgba(255, 255, 255, 0.08);
  text-align: left;
}

.schedule-table th {
  background: rgba(255, 255, 255, 0.06);
  color: #f9e8ae;
  font-weight: 700;
}

.schedule-table td {
  color: rgba(245, 242, 233, 0.92);
}

.schedule-table tr:nth-child(even) {
  background: rgba(255, 255, 255, 0.03);
}

.schedule-table tr:hover {
  background: rgba(255, 215, 103, 0.08);
}

.empty-state {
  padding: 2rem;
  text-align: center;
  color: rgba(245, 242, 233, 0.74);
}

@media (max-width: 980px) {
  .selection-card {
    grid-template-columns: 1fr;
  }

  .filter-actions {
    justify-content: flex-start;
  }
}

@media (max-width: 680px) {
  .button-primary,
  .button-secondary {
    width: 100%;
  }

  .filter-actions {
    flex-direction: column;
    align-items: stretch;
  }
}
</style>

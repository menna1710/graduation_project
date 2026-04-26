<template>
  <section class="import-data-page">
    <header class="page-header">
      <div>
        <p class="badge">Admin</p>
        <h1>Import Base Data</h1>
        <p class="subtitle">Upload Excel files for system data imports.</p>
      </div>
    </header>

    <div class="import-grid">
      <article v-for="section in importSections" :key="section.key" class="import-card">
        <h2>{{ section.label }}</h2>

        <label class="file-label">
          Choose file
          <input
            type="file"
            :accept="section.accept"
            @change="handleFileChange(section.key, $event)"
          />
        </label>

        <button
          type="button"
          class="button-primary"
          :disabled="state[section.key].loading || !state[section.key].file"
          @click="uploadFile(section.key)"
        >
          <span v-if="state[section.key].loading">Uploading...</span>
          <span v-else>Upload {{ section.label }}</span>
        </button>

        <div v-if="state[section.key].success" class="status success">
          {{ state[section.key].success }}
        </div>

        <div v-if="state[section.key].importedCount !== null" class="status success">
          Imported rows: {{ state[section.key].importedCount }}
        </div>

        <div v-if="state[section.key].error" class="status error">
          {{ state[section.key].error }}
        </div>

        <ul v-if="state[section.key].errors.length" class="error-list">
          <li v-for="(errorItem, idx) in state[section.key].errors" :key="idx">
            {{ errorItem }}
          </li>
        </ul>
      </article>
    </div>
  </section>
</template>

<script>
import api from '../services/api'

export default {
  name: 'ImportData',
  data() {
    return {
      importSections: [
        {
          key: 'departments',
          label: 'Departments Excel',
          endpoint: '/import/departments',
          accept: '.xlsx,.xls,.csv',
        },
        {
          key: 'levels',
          label: 'Levels Excel',
          endpoint: '/import/levels',
          accept: '.xlsx,.xls,.csv',
        },
        {
          key: 'rooms',
          label: 'Rooms Excel',
          endpoint: '/import/rooms',
          accept: '.xlsx,.xls,.csv',
        },
        {
          key: 'groups',
          label: 'Groups Excel',
          endpoint: '/import/groups',
          accept: '.xlsx,.xls,.csv',
        },
        {
          key: 'courses',
          label: 'Courses Excel',
          endpoint: '/import/courses',
          accept: '.xlsx,.xls,.csv',
        },
        {
          key: 'users',
          label: 'Users Excel',
          endpoint: '/import/users',
          accept: '.xlsx,.xls,.csv',
        },
      ],
      state: {
        departments: {
          file: null,
          loading: false,
          success: '',
          error: '',
          errors: [],
          importedCount: null,
        },
        levels: {
          file: null,
          loading: false,
          success: '',
          error: '',
          errors: [],
          importedCount: null,
        },
        rooms: {
          file: null,
          loading: false,
          success: '',
          error: '',
          errors: [],
          importedCount: null,
        },
        groups: {
          file: null,
          loading: false,
          success: '',
          error: '',
          errors: [],
          importedCount: null,
        },
        courses: {
          file: null,
          loading: false,
          success: '',
          error: '',
          errors: [],
          importedCount: null,
        },
        users: {
          file: null,
          loading: false,
          success: '',
          error: '',
          errors: [],
          importedCount: null,
        },
      },
    }
  },
  methods: {
    handleFileChange(key, event) {
      const file = event.target.files?.[0] || null
      this.state[key].file = file
      this.state[key].success = ''
      this.state[key].error = ''
      this.state[key].errors = []
      this.state[key].importedCount = null
    },
    async uploadFile(key) {
      const section = this.importSections.find((item) => item.key === key)
      if (!section) {
        return
      }

      const selectedFile = this.state[key].file
      if (!selectedFile) {
        this.state[key].error = 'Please select a file before uploading.'
        return
      }

      this.state[key].loading = true
      this.state[key].success = ''
      this.state[key].error = ''
      this.state[key].errors = []
      this.state[key].importedCount = null

      const formData = new FormData()
      formData.append('file', selectedFile)

      try {
        const response = await api.post(section.endpoint, formData, {
          headers: {
            'Content-Type': 'multipart/form-data',
          },
        })

        const message = response.data?.message || `${section.label} imported successfully.`
        const count = response.data?.imported_count
        this.state[key].importedCount = count !== undefined ? count : null
        this.state[key].errors = Array.isArray(response.data?.errors) ? response.data.errors : []
        this.state[key].success = count !== undefined ? `${message} (${count} rows)` : message
      } catch (error) {
        const backendMessage = error.response?.data?.message
        const backendErrors = Array.isArray(error.response?.data?.errors)
          ? error.response.data.errors
          : []

        this.state[key].error =
          backendMessage || 'Upload failed. Please check the file and try again.'
        this.state[key].errors = backendErrors
        this.state[key].importedCount = error.response?.data?.imported_count ?? null
      } finally {
        this.state[key].loading = false
      }
    },
  },
}
</script>

<style scoped>
.import-data-page {
  min-height: 100vh;
  padding: 2rem 1.5rem 3rem;
  color: #f5f2e9;
  background:
    radial-gradient(circle at top, rgba(255, 221, 120, 0.12), transparent 26%),
    linear-gradient(180deg, #061827 0%, #071b35 100%);
}

.page-header {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
  margin-bottom: 2rem;
  padding: 1.75rem;
  border-radius: 1.75rem;
  background: rgba(255, 255, 255, 0.05);
  border: 1px solid rgba(255, 255, 255, 0.1);
}

.badge {
  display: inline-flex;
  padding: 0.45rem 0.85rem;
  border-radius: 999px;
  background: rgba(255, 215, 103, 0.16);
  color: #fbe7a1;
  font-size: 0.85rem;
  text-transform: uppercase;
  letter-spacing: 0.12em;
}

.page-header h1 {
  margin: 0;
  font-size: 2.35rem;
  color: #fff;
}

.page-header .subtitle {
  margin: 0;
  color: rgba(245, 242, 233, 0.74);
}

.import-grid {
  display: grid;
  gap: 1.5rem;
  grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
}

.import-card {
  padding: 1.5rem;
  border-radius: 1.5rem;
  background: rgba(255, 255, 255, 0.05);
  border: 1px solid rgba(255, 255, 255, 0.12);
  box-shadow: 0 24px 60px rgba(0, 0, 0, 0.18);
}

.import-card h2 {
  margin-top: 0;
  margin-bottom: 1rem;
  color: #f5e5b7;
  font-size: 1.2rem;
}

.file-label {
  display: grid;
  gap: 0.65rem;
  margin-bottom: 1rem;
  color: rgba(245, 242, 233, 0.88);
  font-size: 0.95rem;
}

.file-label input[type='file'] {
  width: 100%;
  padding: 0.85rem 0.8rem;
  border-radius: 1rem;
  border: 1px solid rgba(255, 255, 255, 0.14);
  background: rgba(255, 255, 255, 0.04);
  color: #f5f2e9;
}

.button-primary {
  width: 100%;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
  margin-bottom: 1rem;
  padding: 0.95rem 1rem;
  border: none;
  border-radius: 999px;
  background: linear-gradient(135deg, #f5b636 0%, #f8d782 100%);
  color: #061827;
  font-weight: 700;
  cursor: pointer;
  transition:
    transform 0.2s ease,
    opacity 0.2s ease;
}

.button-primary:disabled {
  opacity: 0.55;
  cursor: not-allowed;
  transform: none;
}

.status {
  padding: 0.9rem 1rem;
  border-radius: 1rem;
  font-size: 0.95rem;
}

.status.success {
  background: rgba(165, 119, 15, 0.18);
  border: 1px solid rgba(245, 191, 76, 0.2);
  color: #fff8db;
}

.status.error {
  background: rgba(175, 45, 45, 0.18);
  border: 1px solid rgba(255, 92, 92, 0.24);
  color: #ffdbdb;
}

.error-list {
  margin: 0.75rem 0 0;
  padding-left: 1.25rem;
  color: #ffdbdb;
}

.error-list li {
  margin-bottom: 0.35rem;
}
</style>

<template>
  <section class="resource-page">
    <h1>Rooms</h1>

    <form class="resource-form" @submit.prevent="submitRoom">
      <label>
        Name
        <input type="text" v-model="form.name" placeholder="Enter room name" required />
      </label>

      <label>
        Code
        <input type="text" v-model="form.code" placeholder="Enter room code" required />
      </label>

      <label>
        Capacity
        <input
          type="number"
          v-model.number="form.capacity"
          placeholder="Enter capacity"
          required
          min="1"
        />
      </label>

      <label>
        Type
        <input type="text" v-model="form.type" placeholder="Enter room type" required />
      </label>

      <label>
        Location
        <input type="text" v-model="form.location" placeholder="Optional location" />
      </label>

      <div class="form-actions">
        <button type="submit" :disabled="loading">
          {{ editing ? 'Update Room' : 'Create Room' }}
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

    <div v-if="loading" class="status">Loading rooms...</div>
    <div v-else-if="error" class="status error">
      <p>{{ error }}</p>
      <ul v-if="validationErrors.length" class="validation-errors">
        <li v-for="(message, index) in validationErrors" :key="index">{{ message }}</li>
      </ul>
    </div>
    <div v-else-if="success" class="status success">{{ success }}</div>

    <table v-else-if="rooms.length > 0" class="resource-table">
      <thead>
        <tr>
          <th v-for="header in headers" :key="header">{{ header }}</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="(item, index) in rooms" :key="item.id || index">
          <td v-for="header in headers" :key="header">{{ formatCell(item[header]) }}</td>
          <td class="actions-cell">
            <button type="button" @click="startEdit(item)">Edit</button>
            <button type="button" class="button-danger" @click="deleteRoom(item)">Delete</button>
          </td>
        </tr>
      </tbody>
    </table>

    <div v-else-if="!loading && !error" class="status">No rooms found.</div>
  </section>
</template>

<script>
import api from '../services/api'
import { parseApiError } from '../services/apiError'

export default {
  data() {
    return {
      rooms: [],
      headers: [],
      loading: false,
      error: null,
      validationErrors: [],
      success: null,
      editing: false,
      form: {
        id: null,
        name: '',
        code: '',
        capacity: null,
        type: '',
        location: '',
      },
    }
  },

  async mounted() {
    await this.fetchRooms()
  },

  methods: {
    async fetchRooms() {
      this.loading = true
      this.error = null

      try {
        const response = await api.get('/rooms')
        this.rooms = Array.isArray(response.data) ? response.data : response.data.data || []

        if (this.rooms.length > 0) {
          this.headers = Object.keys(this.rooms[0])
        } else {
          this.headers = ['name', 'code', 'capacity', 'type', 'location']
        }
      } catch (err) {
        console.error(err)
        this.handleApiError(err, 'Unable to load rooms. Please try again.')
      } finally {
        this.loading = false
      }
    },

    async submitRoom() {
      if (
        !this.form.name.trim() ||
        !this.form.code.trim() ||
        this.form.capacity === null ||
        !this.form.type.trim()
      ) {
        this.error = 'Name, code, capacity, and type are required.'
        return
      }

      this.loading = true
      this.error = null
      this.success = null

      const payload = {
        name: this.form.name,
        code: this.form.code,
        capacity: this.form.capacity,
        type: this.form.type,
        location: this.form.location,
      }

      try {
        if (this.editing && this.form.id) {
          await api.put(`/rooms/${this.form.id}`, payload)
          this.success = 'Room updated successfully.'
        } else {
          await api.post('/rooms', payload)
          this.success = 'Room created successfully.'
        }

        this.resetForm()
        await this.fetchRooms()
      } catch (err) {
        console.error(err)
        this.handleApiError(err, 'Unable to save room. Please try again.')
      } finally {
        this.loading = false
      }
    },

    startEdit(room) {
      this.editing = true
      this.form.id = room.id
      this.form.name = room.name || ''
      this.form.code = room.code || ''
      this.form.capacity = room.capacity || null
      this.form.type = room.type || ''
      this.form.location = room.location || ''
      this.error = null
      this.success = null
    },

    cancelEdit() {
      this.resetForm()
      this.error = null
      this.success = null
    },

    async deleteRoom(room) {
      const confirmed = window.confirm(`Delete room "${room.name}"?`)
      if (!confirmed) {
        return
      }

      this.loading = true
      this.error = null
      this.success = null

      try {
        await api.delete(`/rooms/${room.id}`)
        this.success = 'Room deleted successfully.'
        await this.fetchRooms()
      } catch (err) {
        console.error(err)
        this.handleApiError(err, 'Unable to delete room. Please try again.')
      } finally {
        this.loading = false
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
      this.form.name = ''
      this.form.code = ''
      this.form.capacity = null
      this.form.type = ''
      this.form.location = ''
      this.validationErrors = []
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
  padding: 1.25rem;
}

.resource-page h1 {
  margin-bottom: 1rem;
  font-size: 1.75rem;
}

.resource-form {
  display: grid;
  gap: 1rem;
  margin-bottom: 1.5rem;
  padding: 1rem;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 0.75rem;
}

.resource-form label {
  display: grid;
  gap: 0.5rem;
  font-weight: 600;
}

.resource-form input {
  width: 100%;
  padding: 0.75rem 0.85rem;
  border: 1px solid #cbd5e1;
  border-radius: 0.5rem;
  font-size: 1rem;
}

.form-actions {
  display: flex;
  gap: 0.75rem;
  flex-wrap: wrap;
}

.resource-form button {
  padding: 0.75rem 1rem;
  border: none;
  border-radius: 0.65rem;
  background: #2563eb;
  color: white;
  cursor: pointer;
}

.button-secondary {
  background: #e2e8f0;
  color: #1f2937;
}

.button-danger {
  background: #dc2626;
  color: white;
}

.resource-form button:disabled,
.resource-table button:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.status {
  margin: 1rem 0;
  color: #333;
  font-weight: 500;
}

.status.error {
  color: #b91c1c;
}

.status.success {
  color: #166534;
}

.resource-table {
  width: 100%;
  border-collapse: collapse;
  margin-top: 1rem;
}

.resource-table th,
.resource-table td {
  border: 1px solid #d1d5db;
  padding: 0.85rem 1rem;
  text-align: left;
}

.resource-table th {
  background: #f3f4f6;
  font-weight: 700;
}

.resource-table tr:nth-child(even) {
  background: #f9fafb;
}

.actions-cell {
  display: flex;
  gap: 0.5rem;
}

.resource-table button {
  padding: 0.4rem 0.75rem;
  border: none;
  border-radius: 0.55rem;
  cursor: pointer;
}

.resource-table button:hover {
  opacity: 0.9;
}
</style>

<template>
  <div>
    <h1>Exam Schedules</h1>

    <button @click="getSchedules">Load Exam Schedules</button>

    <ul>
      <li v-for="item in schedules" :key="item.id">
        {{ item }}
      </li>
    </ul>
  </div>
</template>

<script>
import api from "../services/api";

export default {
  data() {
    return {
      schedules: [],
    };
  },

  methods: {
    async getSchedules() {
      try {
        const response = await api.get("/schedules");
        this.schedules = response.data;
        console.log(response.data);
      } catch (error) {
        console.error(error);
        alert("Error connecting to Laravel API");
      }
    },
  },
};
</script>

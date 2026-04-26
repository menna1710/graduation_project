import { createRouter, createWebHistory } from 'vue-router'
import HomeView from '../views/HomeView.vue'
import Schedules from '../views/Schedules.vue'
import Departments from '../views/Departments.vue'
import Levels from '../views/Levels.vue'
import Courses from '../views/Courses.vue'
import Rooms from '../views/Rooms.vue'
import Groups from '../views/Groups.vue'
import AdminDashboard from '../views/AdminDashboard.vue'
import Doctors from '../views/Doctors.vue'
import TimetableView from '../views/TimetableView.vue'
import LoginView from '../views/Login.vue'
import Register from '../views/Register.vue'
import DoctorDashboard from '../views/DoctorDashboard.vue'
import ImportData from '../views/ImportData.vue'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: '/',
      name: 'home',
      component: TimetableView,
      meta: {
        requiresAuth: true,
        role: 'student',
      },
    },
    {
      path: '/about',
      name: 'about',
      // route level code-splitting
      // this generates a separate chunk (About.[hash].js) for this route
      // which is lazy-loaded when the route is visited.
      component: () => import('../views/AboutView.vue'),
    },
    {
      path: '/schedules',
      name: 'schedules',
      component: Schedules,
      meta: {
        requiresAuth: true,
        role: 'admin',
      },
    },
    {
      path: '/departments',
      name: 'departments',
      component: Departments,
      meta: {
        requiresAuth: true,
        role: 'admin',
      },
    },
    {
      path: '/levels',
      name: 'levels',
      component: Levels,
      meta: {
        requiresAuth: true,
        role: 'admin',
      },
    },
    {
      path: '/courses',
      name: 'courses',
      component: Courses,
      meta: {
        requiresAuth: true,
        role: 'admin',
      },
    },
    {
      path: '/rooms',
      name: 'rooms',
      component: Rooms,
      meta: {
        requiresAuth: true,
        role: 'admin',
      },
    },
    {
      path: '/groups',
      name: 'groups',
      component: Groups,
      meta: {
        requiresAuth: true,
        role: 'admin',
      },
    },
    {
      path: '/timetable',
      name: 'timetable',
      component: TimetableView,
      meta: {
        requiresAuth: true,
        role: 'student',
      },
    },
    {
      path: '/login',
      name: 'login',
      component: LoginView,
    },
    {
      path: '/register',
      name: 'register',
      component: Register,
    },
    {
      path: '/doctor',
      name: 'doctor',
      component: DoctorDashboard,
      meta: {
        requiresAuth: true,
        role: 'doctor',
      },
    },
    {
      path: '/doctors',
      name: 'doctors',
      component: Doctors,
      meta: {
        requiresAuth: true,
        role: 'admin',
      },
    },
    {
      path: '/import',
      name: 'import-data',
      component: ImportData,
      meta: {
        requiresAuth: true,
        role: 'admin',
      },
    },
    {
      path: '/admin',
      name: 'admin',
      component: HomeView,
      meta: {
        requiresAuth: true,
        role: 'admin',
      },
    },
  ],
})

router.beforeEach((to, from, next) => {
  const token = localStorage.getItem('token')
  const userJson = localStorage.getItem('user')
  const user = userJson ? JSON.parse(userJson) : null

  if (to.meta.requiresAuth) {
    if (!token || !user) {
      return next({ name: 'login' })
    }

    const role = to.meta.role
    if (role && user.role !== role) {
      return next({ name: 'login' })
    }
  }

  return next()
})

export default router

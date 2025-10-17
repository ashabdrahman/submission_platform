import { createRouter, createWebHistory } from 'vue-router'
import ApplicationListPage from '../views/ApplicationListPage.vue'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: '/applications',
      name: 'applications',
      component: ApplicationListPage
    },
    {
      path: '/',
      name: 'login',
      component: () => import('../views/LoginPage.vue')
    },
    {
      path: '/bulk-submission',
      name: 'bulk-submission',
      component: () => import('../views/BulkSubmissionPage.vue')
    }
  ]
})

router.beforeEach((to, from, next) => {
  const publicPages = ['/', '/login']; // Define public routes
  const authRequired = !publicPages.includes(to.path);
  const loggedIn = localStorage.getItem('authToken');

  if (authRequired && !loggedIn) {
    return next('/'); // Redirect to login page if not logged in and trying to access a protected page
  }

  if (loggedIn && to.path === '/') {
    return next('/applications'); // Redirect to applications if already logged in and trying to access login page
  }

  next(); // Continue to the requested route
});

export default router

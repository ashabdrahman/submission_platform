<template>
  <el-container style="height: 100vh; width: 100%;">
    <el-aside width="200px" style="background-color: #545c64;">
      <el-menu
        :default-active="$route.path"
        class="el-menu-vertical-demo"
        background-color="#545c64"
        text-color="#fff"
        active-text-color="#ffd04b"
        router
      >
        <template v-if="isAuthenticated">
          <el-menu-item index="/applications">
            <el-icon><i class="el-icon-document"></i></el-icon>
            <span>Applications</span>
          </el-menu-item>
          <el-menu-item index="/bulk-submission">
            <el-icon><i class="el-icon-upload"></i></el-icon>
            <span>Bulk Submission</span>
          </el-menu-item>
          <el-menu-item @click="handleLogout">
            <el-icon><i class="el-icon-switch-button"></i></el-icon>
            <span>Logout</span>
          </el-menu-item>
        </template>
        <template v-else>
          <el-menu-item index="/">
            <el-icon><i class="el-icon-user"></i></el-icon>
            <span>Login</span>
          </el-menu-item>
        </template>
      </el-menu>
    </el-aside>
    <el-container class="main-content-wrapper">
      <el-header style="text-align: right; font-size: 12px; background-color: #B3C0D1;">
        <div class="toolbar">
          <span>Submission Platform</span>
        </div>
      </el-header>
      <el-main>
        <router-view />
      </el-main>
    </el-container>
  </el-container>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import axios from './utils/axios'
import { useAuthStore } from './stores/auth'

const router = useRouter()
const authStore = useAuthStore()

const isAuthenticated = computed(() => {
  return authStore.isAuthenticated()
})

const handleLogout = async () => {
  try {
    await axios.post('/api/logout')
    authStore.setToken(null)
    ElMessage.success('Logged out successfully')
    router.push('/')
  } catch (error) {
    console.error('Logout error:', error)
    // Clear token anyway in case of backend error
    authStore.setToken(null)
    router.push('/')
  }
}

// Check authentication on mount
onMounted(() => {
  if (!isAuthenticated.value && router.currentRoute.value.path !== '/') {
    router.push('/')
  }
})
</script>

<style>
html, body, #app {
  margin: 0;
  padding: 0;
  height: 100%;
  width: 100%;
  box-sizing: border-box;
}
.el-menu-vertical-demo:not(.el-menu--collapse) {
  width: 200px;
  min-height: 400px;
}
.el-header {
  background-color: #B3C0D1;
  color: var(--el-text-color-primary);
  line-height: 60px;
}
.el-aside {
  color: var(--el-text-color-primary);
}
.toolbar {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  height: 100%;
  right: 20px;
}
.main-content-wrapper {
  flex-grow: 1;
}
.el-main {
  padding: 0; /* Remove default padding */
  overflow-x: hidden; /* Prevent horizontal scrollbar */
  box-sizing: border-box;
}
</style>

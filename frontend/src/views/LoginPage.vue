<template>
  <div class="login-container">
    <el-card class="login-card">
      <template #header>
        <div class="card-header">
          <span>Login</span>
        </div>
      </template>
      <el-form @submit.prevent="handleLogin">
        <el-form-item>
          <el-input
            v-model="email"
            placeholder="Email"
            :prefix-icon="ElIconUser"
            type="email"
          ></el-input>
        </el-form-item>
        <el-form-item>
          <el-input
            v-model="password"
            placeholder="Password"
            :prefix-icon="ElIconLock"
            type="password"
            show-password
          ></el-input>
        </el-form-item>
        <el-form-item>
          <el-button type="primary" native-type="submit" style="width: 100%;">Login</el-button>
        </el-form-item>
      </el-form>
    </el-card>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import { User as ElIconUser, Lock as ElIconLock } from '@element-plus/icons-vue'
import axios from '../utils/axios'
import { useAuthStore } from '../stores/auth'

const authStore = useAuthStore()

const email = ref('staff@example.com')
const password = ref('password')
const router = useRouter()

const handleLogin = async () => {
  try {
    // Get CSRF cookie first
    await axios.get('/sanctum/csrf-cookie', { withCredentials: true });
    
    const response = await axios.post('/api/login', {
      email: email.value,
      password: password.value,
    }, { 
      withCredentials: true,
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
      }
    })

    if (response.data.access_token) {
      authStore.setToken(response.data.access_token)
      ElMessage.success('Login successful!')
      router.push('/applications') // Redirect to the application list page
    } else {
      ElMessage.error('Login failed: No token received.')
    }
  } catch (error) {
    console.error('Login error:', error)
    ElMessage.error(error.response?.data?.message || 'An error occurred during login.')
  }
}
</script>

<style scoped>
.login-container {
  display: flex;
  justify-content: center;
  align-items: center;
  height: 100%;
  background-color: #f0f2f5;
}

.login-card {
  width: 400px;
  max-width: 90%;
  text-align: center;
}

.card-header {
  font-size: 24px;
  font-weight: bold;
}
</style>

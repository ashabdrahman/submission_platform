<template>
  <div class="app-list-container">
    <h1>Application List</h1>

    <el-card class="filter-card">
      <el-row :gutter="20">
        <el-col :span="6">
          <el-input v-model="filter.applicant_name" placeholder="Search by Applicant Name" clearable></el-input>
        </el-col>
        <el-col :span="6">
          <el-select v-model="filter.status" placeholder="Filter by Status" clearable>
            <el-option label="New" value="new"></el-option>
            <el-option label="Verified" value="verified"></el-option>
            <el-option label="Rejected" value="rejected"></el-option>
            <el-option label="Approved" value="approved"></el-option>
          </el-select>
        </el-col>
        <el-col :span="6">
          <el-select v-model="filter.partner_id" placeholder="Filter by Partner" clearable>
            <el-option v-for="partner in partners" :key="partner.id" :label="partner.name" :value="partner.id"></el-option>
          </el-select>
        </el-col>
        <el-col :span="6">
          <el-button type="primary" @click="fetchApplications">Apply Filters</el-button>
          <el-button type="success" @click="openApplicationDialog()" style="margin-left: 10px;">Add New Application</el-button>
        </el-col>
      </el-row>
    </el-card>

    <el-table :data="filteredApplications" v-loading="loading" style="width: 100%; margin-top: 20px;" border>
      <el-table-column prop="id" label="ID" width="80"></el-table-column>
      <el-table-column prop="applicant_name" label="Applicant Name" min-width="150" show-overflow-tooltip></el-table-column>
      <el-table-column prop="applicant_email" label="Applicant Email" min-width="180" show-overflow-tooltip></el-table-column>
      <el-table-column label="Partner" min-width="120" show-overflow-tooltip>
        <template #default="scope">
          {{ scope.row.partner ? scope.row.partner.name : 'N/A' }}
        </template>
      </el-table-column>
      <el-table-column prop="status" label="Status" width="120">
        <template #default="scope">
          <el-tag :type="getStatusTagType(scope.row.status)">{{ scope.row.status }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="remarks" label="Remarks" min-width="150" show-overflow-tooltip></el-table-column>
      <el-table-column prop="created_at" label="Submission Date" min-width="160" show-overflow-tooltip></el-table-column>
      <el-table-column label="Actions" width="180">
        <template #default="scope">
          <el-button size="small" @click="openApplicationDialog(scope.row)">Edit</el-button>
          <el-button size="small" type="danger" @click="deleteApplication(scope.row.id)">Delete</el-button>
        </template>
      </el-table-column>
    </el-table>

    <el-pagination
      v-if="totalApplications > 0"
      @current-change="handlePageChange"
      :current-page="currentPage"
      :page-size="pageSize"
      :total="totalApplications"
      layout="prev, pager, next"
      background
      style="margin-top: 20px; text-align: right;"
    ></el-pagination>

    <el-dialog
      v-model="dialogVisible"
      :title="isEditMode ? 'Edit Application' : 'Add New Application'"
      width="500px"
    >
      <el-form :model="currentApplication" :rules="applicationFormRules" label-width="150px">
        <el-form-item label="Applicant Name" prop="applicant_name">
          <el-input v-model="currentApplication.applicant_name"></el-input>
        </el-form-item>
        <el-form-item label="Applicant Email" prop="applicant_email">
          <el-input v-model="currentApplication.applicant_email"></el-input>
        </el-form-item>
        <el-form-item label="Partner" prop="partner_id">
          <el-select v-model="currentApplication.partner_id" placeholder="Select Partner">
            <el-option v-for="partner in partners" :key="partner.id" :label="partner.name" :value="partner.id"></el-option>
          </el-select>
        </el-form-item>
        <el-form-item label="Status" prop="status">
          <el-select v-model="currentApplication.status" placeholder="Select Status">
            <el-option label="New" value="new"></el-option>
            <el-option label="Verified" value="verified"></el-option>
            <el-option label="Rejected" value="rejected"></el-option>
            <el-option label="Approved" value="approved"></el-option>
          </el-select>
        </el-form-item>
        <el-form-item label="Remarks">
          <el-input type="textarea" v-model="currentApplication.remarks"></el-input>
        </el-form-item>
      </el-form>
      <template #footer>
        <span class="dialog-footer">
          <el-button @click="dialogVisible = false">Cancel</el-button>
          <el-button type="primary" @click="saveApplication">
            {{ isEditMode ? 'Update' : 'Add' }}
          </el-button>
        </span>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import axios from '../utils/axios'

const applications = ref([])
const partners = ref([])
const loading = ref(false)

const filter = ref({
  applicant_name: '',
  status: '',
  partner_id: null,
})

const currentPage = ref(1)
const pageSize = ref(10) // You can adjust this

const dialogVisible = ref(false)
const isEditMode = ref(false)
const currentApplication = ref({
  id: null,
  applicant_name: '',
  applicant_email: '',
  partner_id: null,
  status: 'new',
  remarks: '',
})

const applicationFormRules = {
  applicant_name: [{ required: true, message: 'Please input applicant name', trigger: 'blur' }],
  applicant_email: [
    { required: true, message: 'Please input applicant email', trigger: 'blur' },
    { type: 'email', message: 'Please input a valid email address', trigger: 'blur' }
  ],
  partner_id: [{ required: true, message: 'Please select a partner', trigger: 'change' }],
  status: [{ required: true, message: 'Please select a status', trigger: 'change' }],
}

const fetchApplications = async () => {
  loading.value = true
  try {
    const response = await axios.get('/api/applications', {
      headers: {
        'Authorization': `Bearer ${localStorage.getItem('authToken')}`,
        'Accept': 'application/json',
      }
    })
    applications.value = response.data
  } catch (error) {
    console.error('Error fetching applications:', error)
    if (error.response?.status === 401) {
      ElMessage.error('Session expired. Please login again.')
      // Redirect to login page
      router.push('/login')
    } else {
      ElMessage.error('Failed to load applications.')
    }
  } finally {
    loading.value = false
  }
}

const fetchPartners = async () => {
  try {
    const response = await axios.get('/api/partners', {
      headers: {
        'Authorization': `Bearer ${localStorage.getItem('authToken')}`,
        'Accept': 'application/json',
      }
    })
    partners.value = response.data
  } catch (error) {
    console.error('Error fetching partners:', error)
    if (error.response?.status === 401) {
      ElMessage.error('Session expired. Please login again.')
      router.push('/login')
    } else {
      ElMessage.error('Failed to load partners for filter.')
    }
  }
}

const getStatusTagType = (status) => {
  switch (status) {
    case 'approved': return 'success'
    case 'rejected': return 'danger'
    case 'verified': return 'info'
    case 'new': return 'warning'
    default: return 'info'
  }
}

const filteredApplications = computed(() => {
  let filtered = applications.value

  if (filter.value.applicant_name) {
    filtered = filtered.filter(app =>
      app.applicant_name.toLowerCase().includes(filter.value.applicant_name.toLowerCase())
    )
  }
  if (filter.value.status) {
    filtered = filtered.filter(app => app.status === filter.value.status)
  }
  if (filter.value.partner_id) {
    filtered = filtered.filter(app => app.partner_id === filter.value.partner_id)
  }

  // Implement pagination logic here if filtering is done client-side
  const start = (currentPage.value - 1) * pageSize.value
  const end = start + pageSize.value
  return filtered.slice(start, end)
})

const totalApplications = computed(() => {
  // This should ideally be the total count from the backend after filtering
  // For client-side filtering, it's the length of the filtered array before pagination
  let filtered = applications.value
  if (filter.value.applicant_name) {
    filtered = filtered.filter(app =>
      app.applicant_name.toLowerCase().includes(filter.value.applicant_name.toLowerCase())
    )
  }
  if (filter.value.status) {
    filtered = filtered.filter(app => app.status === filter.value.status)
  }
  if (filter.value.partner_id) {
    filtered = filtered.filter(app => app.partner_id === filter.value.partner_id)
  }
  return filtered.length
})

const handlePageChange = (page) => {
  currentPage.value = page
}

onMounted(() => {
  fetchApplications()
  fetchPartners()
})

const openApplicationDialog = (application = null) => {
  if (application) {
    isEditMode.value = true
    currentApplication.value = { ...application }
  } else {
    isEditMode.value = false
    currentApplication.value = {
      id: null,
      applicant_name: '',
      applicant_email: '',
      partner_id: null,
      status: 'new',
      remarks: '',
    }
  }
  dialogVisible.value = true
}

const saveApplication = async () => {
  // Assuming form validation is handled by Element Plus form component
  // For now, a simple check
  if (!currentApplication.value.applicant_name || !currentApplication.value.applicant_email || !currentApplication.value.partner_id) {
    ElMessage.error('Please fill in all required fields.')
    return
  }

  try {
    if (isEditMode.value) {
      await axios.put(`http://localhost:8000/api/applications/${currentApplication.value.id}`, currentApplication.value)
      ElMessage.success('Application updated successfully!')
    } else {
      await axios.post('http://localhost:8000/api/applications', currentApplication.value)
      ElMessage.success('Application added successfully!')
    }
    dialogVisible.value = false
    fetchApplications() // Refresh the list
  } catch (error) {
    console.error('Error saving application:', error)
    ElMessage.error('Failed to save application.')
  }
}

const deleteApplication = async (id) => {
  ElMessageBox.confirm(
    'This will permanently delete the application. Continue?',
    'Warning',
    {
      confirmButtonText: 'OK',
      cancelButtonText: 'Cancel',
      type: 'warning',
    }
  )
    .then(async () => {
      try {
        await axios.delete(`http://localhost:8000/api/applications/${id}`)
        ElMessage.success('Application deleted successfully!')
        fetchApplications() // Refresh the list
      } catch (error) {
        console.error('Error deleting application:', error)
        ElMessage.error('Failed to delete application.')
      }
    })
    .catch(() => {
      ElMessage.info('Delete cancelled')
    })
}
</script>

<style scoped>
.app-list-container {
  padding: 20px;
  box-sizing: border-box;
  width: 100%;
}
.filter-card {
  margin-bottom: 20px;
  padding: 20px;
  width: 100%;
  box-sizing: border-box; /* Ensure padding is included in width */
  overflow: hidden; /* Contain negative margins from el-row */
}
</style>

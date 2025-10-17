<template>
  <div class="container">
    <h1>Bulk Submission Upload</h1>
    <form id="uploadForm" @submit.prevent="handleFileUpload" enctype="multipart/form-data">
      <div class="mb-3">
        <label for="fileInput" class="form-label">Choose a CSV file to upload:</label>
        <input type="file" id="fileInput" ref="fileInput" class="form-control" @change="onFileChange" accept=".csv">
      </div>
      <div v-if="message" :class="['alert', messageType === 'success' ? 'alert-success' : 'alert-danger']" role="alert">
        {{ message }}
      </div>
      <button type="submit" class="btn btn-primary" :disabled="!selectedFile || isUploading">
        {{ isUploading ? 'Uploading...' : 'Upload File' }}
      </button>
    </form>
  </div>
</template>

<script>
import axios from '../utils/axios';

export default {
  name: 'BulkSubmissionPage',
  data() {
    return {
      selectedFile: null,
      isUploading: false,
      message: '',
      messageType: 'info', // 'success', 'danger', 'info'
    };
  },
  methods: {
    onFileChange(event) {
      const file = event.target.files[0];
      if (file) {
        // Basic file validation: check extension
        if (!file.name.toLowerCase().endsWith('.csv')) {
          this.message = 'Invalid file type. Please upload a CSV file.';
          this.messageType = 'danger';
          this.selectedFile = null;
          event.target.value = ''; // Clear the input
        } else {
          this.selectedFile = file;
          this.message = ''; // Clear previous messages
        }
      } else {
        this.selectedFile = null;
        this.message = '';
      }
    },
    async handleFileUpload() {
      if (!this.selectedFile) {
        this.message = 'Please select a file first.';
        this.messageType = 'danger';
        return;
      }

      this.isUploading = true;
      this.message = 'Processing upload...';
      this.messageType = 'info';

      const formData = new FormData();
      formData.append('file', this.selectedFile);

      try {
        // Use the backend API endpoint through the proxy
        const response = await axios.post('/api/upload-bulk', formData, {
          headers: {
            'Content-Type': 'multipart/form-data'
          },
          // Optional: Add progress tracking if backend supports it
          // onUploadProgress: (progressEvent) => {
          //   const percentCompleted = Math.round((progressEvent.loaded * 100) / progressEvent.total);
          //   console.log(`Upload progress: ${percentCompleted}%`);
          //   // Update progress bar component here if available
          // }
        });

        if (response.data.message) {
          this.message = response.data.message;
          this.messageType = 'success';
          // Optionally display errors if any rows failed
          if (response.data.errors && response.data.errors.length > 0) {
            this.message += ' Some rows may have failed. Check details.';
            // You might want to display these errors in a more structured way
            console.warn("Bulk upload errors:", response.data.errors);
          }
          // Clear the file input after successful upload
          if (this.$refs.fileInput) {
            this.$refs.fileInput.value = '';
          }
          this.selectedFile = null;
        } else {
          // Handle cases where response.data.message is missing but status is OK
          this.message = 'Upload processed, but no specific message received.';
          this.messageType = 'info';
        }

      } catch (error) {
        console.error('Upload error:', error);
        let errorMessage = 'An error occurred during upload.';
        if (error.response) {
          // The request was made and the server responded with a status code
          // that falls out of the range of 2xx
          errorMessage = error.response.data.error || error.response.data.message || `Server error: ${error.response.status}`;
        } else if (error.request) {
          // The request was made but no response was received
          errorMessage = 'No response from server. Please check your connection or the server status.';
        } else {
          // Something happened in setting up the request that triggered an Error
          errorMessage = error.message;
        }
        this.message = errorMessage;
        this.messageType = 'danger';
      } finally {
        this.isUploading = false;
      }
    },
  },
  mounted() {
    // Removed simulated file upload
  }
};
</script>

<style scoped>
.container {
  max-width: 600px;
  margin: 40px auto;
  padding: 30px;
  background-color: #fff;
  border-radius: 8px;
  box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
  text-align: center;
}
h1 {
  color: #333;
  margin-bottom: 20px;
}
.form-label {
  display: block;
  margin-bottom: 8px;
  font-weight: bold;
  text-align: left;
}
.form-control {
  border: 1px solid #ccc;
  padding: 10px;
  border-radius: 4px;
  width: 100%;
  box-sizing: border-box;
  margin-bottom: 20px;
}
.alert {
  margin-top: 20px;
  padding: 15px;
  border-radius: 4px;
  margin-bottom: 20px;
}
.alert-success {
  color: #155724;
  background-color: #d4edda;
  border-color: #c3e6cb;
}
.alert-danger {
  color: #721c24;
  background-color: #f8d7da;
  border-color: #f5c6cb;
}
.alert-info {
  color: #0c5460;
  background-color: #d1ecf1;
  border-color: #bee5eb;
}
.btn {
  background-color: #007bff;
  color: white;
  padding: 10px 20px;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-size: 16px;
}
.btn:hover {
  background-color: #0056b3;
}
.btn:disabled {
  background-color: #cccccc;
  cursor: not-allowed;
}
</style>

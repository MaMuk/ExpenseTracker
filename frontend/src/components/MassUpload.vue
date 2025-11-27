<template>
  <div class="q-pa-md">
    <div class="row justify-center q-mb-lg">
      <q-btn
        color="primary"
        icon="cloud_upload"
        label="Select Files"
        @click="triggerFileSelection"
        size="lg"
      />
      <input
        type="file"
        ref="fileInput"
        multiple
        accept="image/*"
        style="display: none"
        @change="handleFileSelection"
      />
    </div>

    <div v-if="files.length > 0" class="q-mb-md">
      <div class="text-h6 q-mb-sm">Upload Queue ({{ completedCount }}/{{ files.length }})</div>
      
      <q-list bordered separator>
        <q-item v-for="(file, index) in files" :key="index">
          <q-item-section avatar>
            <q-icon :name="getFileIcon(file.status)" :color="getFileColor(file.status)" />
          </q-item-section>

          <q-item-section>
            <q-item-label>{{ file.file.name }}</q-item-label>
            <q-item-label caption>
              {{ formatFileSize(file.file.size) }} - {{ file.status }}
            </q-item-label>
            <q-linear-progress 
              v-if="file.status === 'Uploading'" 
              indeterminate 
              color="primary" 
              class="q-mt-xs" 
            />
          </q-item-section>

          <q-item-section side>
            <q-btn 
              v-if="file.status === 'Pending' || file.status === 'Error'"
              flat 
              round 
              color="negative" 
              icon="delete" 
              @click="removeFile(index)" 
              :disable="isUploading"
            />
          </q-item-section>
        </q-item>
      </q-list>

      <div class="row justify-end q-mt-md">
        <q-btn 
          label="Start Upload" 
          color="positive" 
          @click="startUpload" 
          :disable="isUploading || files.length === 0 || pendingCount === 0"
          :loading="isUploading"
        />
      </div>
    </div>

    <div v-else class="text-center text-grey q-mt-xl">
      <q-icon name="image" size="4rem" />
      <div class="text-body1 q-mt-sm">No files selected</div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'
import axios from 'axios'
import { useAuthStore } from '../stores/auth'
import { useAppStore } from '../stores/app'
import { useQuasar } from 'quasar'

const $q = useQuasar()
const authStore = useAuthStore()
const appStore = useAppStore()
const fileInput = ref(null)
const files = ref([])
const isUploading = ref(false)

const completedCount = computed(() => files.value.filter(f => f.status === 'Done').length)
const pendingCount = computed(() => files.value.filter(f => f.status === 'Pending').length)

function triggerFileSelection() {
  fileInput.value.click()
}

function handleFileSelection(event) {
  const selectedFiles = Array.from(event.target.files)
  selectedFiles.forEach(file => {
    files.value.push({
      file: file,
      status: 'Pending'
    })
  })
  event.target.value = ''
}

function removeFile(index) {
  files.value.splice(index, 1)
}

function formatFileSize(bytes) {
  if (bytes === 0) return '0 Bytes'
  const k = 1024
  const sizes = ['Bytes', 'KB', 'MB', 'GB']
  const i = Math.floor(Math.log(bytes) / Math.log(k))
  return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i]
}

function getFileIcon(status) {
  switch (status) {
    case 'Pending': return 'schedule'
    case 'Uploading': return 'upload'
    case 'Done': return 'check_circle'
    case 'Error': return 'error'
    default: return 'help'
  }
}

function getFileColor(status) {
  switch (status) {
    case 'Pending': return 'grey'
    case 'Uploading': return 'primary'
    case 'Done': return 'positive'
    case 'Error': return 'negative'
    default: return 'grey'
  }
}

async function startUpload() {
  isUploading.value = true
  
  for (let i = 0; i < files.value.length; i++) {
    const fileItem = files.value[i]
    
    if (fileItem.status === 'Pending') {
      fileItem.status = 'Uploading'
      
      try {
        const formData = new FormData()
        formData.append('receipt_image', fileItem.file)
        
        await axios.post(`${appStore.apiUrl}/api/receipts`, formData, {
          headers: {
            'Content-Type': 'multipart/form-data',
            'Authorization': `Bearer ${authStore.token}`
          }
        })
        
        fileItem.status = 'Done'
        
      } catch (error) {
        console.error(`Error uploading ${fileItem.file.name}`, error)
        fileItem.status = 'Error'
      }
    }
  }
  
  isUploading.value = false
  
  if (files.value.some(f => f.status === 'Error')) {
    $q.notify({
      color: 'warning',
      message: 'Some files failed to upload'
    })
  } else {
    $q.notify({
      color: 'positive',
      message: 'All files uploaded successfully'
    })
  }
}
</script>

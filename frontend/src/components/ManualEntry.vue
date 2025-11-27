<template>
  <q-form @submit="onSubmit" class="q-gutter-md">

    <q-input
      v-model="merchant"
      label="Merchant"
      :rules="[val => !!val || !!imageFile || 'Merchant is required if no photo']"
      outlined
    />

    <q-input
      v-model="amount"
      label="Amount"
      type="number"
      step="0.01"
      :rules="[val => !!val || !!imageFile || 'Amount is required if no photo']"
      outlined
    />

    <q-input
      v-model="date"
      label="Date"
      type="date"
      outlined
      stack-label
    />

    <div class="row justify-end">
      <q-btn label="Save Expense" type="submit" color="primary" :loading="loading" />
    </div>

    <div class="row justify-center q-mb-md">
      <q-btn
        color="primary"
        icon="camera_alt"
        label="Add Photo"
        @click="showImageSourceOptions"
        size="lg"
      />
      <!-- Hidden file input for upload -->
      <input
        type="file"
        ref="fileInput"
        accept="image/*"
        style="display: none"
        @change="handleFileUpload"
      />
    </div>

    <div v-if="imageSrc" class="row justify-center q-mb-md relative-position">
      <q-img
        :src="imageSrc"
        style="max-width: 300px; max-height: 300px"
        fit="contain"
      />
      <q-btn
        round
        color="negative"
        icon="close"
        size="sm"
        class="absolute-top-right q-ma-xs"
        @click="clearImage"
      />
    </div>

  </q-form>
</template>

<script setup>
import { ref } from 'vue'
import { Camera, CameraResultType, CameraSource } from '@capacitor/camera'
import { useQuasar } from 'quasar'
import axios from 'axios'
import { useAppStore } from '../stores/app'
import { useAuthStore } from '../stores/auth'

const $q = useQuasar()
const authStore = useAuthStore()
const appStore = useAppStore()

const merchant = ref('')
const amount = ref('')
const date = ref('')
const imageSrc = ref(null)
const imageFile = ref(null)
const loading = ref(false)
const fileInput = ref(null)

function showImageSourceOptions() {
  $q.bottomSheet({
    message: 'Choose Image Source',
    actions: [
      {
        label: 'Camera',
        icon: 'camera_alt',
        id: 'camera'
      },
      {
        label: 'Upload File',
        icon: 'upload_file',
        id: 'upload'
      }
    ]
  }).onOk(action => {
    if (action.id === 'camera') {
      takePhoto()
    } else if (action.id === 'upload') {
      triggerFileUpload()
    }
  })
}

function triggerFileUpload() {
  fileInput.value.click()
}

function handleFileUpload(event) {
  const file = event.target.files[0]
  if (file) {
    processFile(file)
  }
}

function processFile(file) {
  imageFile.value = file
  imageSrc.value = URL.createObjectURL(file)
}

function clearImage() {
  imageSrc.value = null
  imageFile.value = null
  if (fileInput.value) {
    fileInput.value.value = ''
  }
}

async function takePhoto() {
  try {
    const image = await Camera.getPhoto({
      quality: 90,
      allowEditing: false,
      resultType: CameraResultType.Uri,
      source: CameraSource.Camera
    })

    imageSrc.value = image.webPath

    // Convert blob to file for upload
    const response = await fetch(image.webPath)
    const blob = await response.blob()
    imageFile.value = new File([blob], 'receipt.jpg', { type: 'image/jpeg' })

  } catch (error) {
    console.error('Error taking photo', error)
    // User might have cancelled
  }
}

async function onSubmit() {
  if (!imageFile.value && (!merchant.value || !amount.value)) {
    $q.notify({
      color: 'negative',
      message: 'Please provide either a receipt photo OR both Merchant and Amount'
    })
    return
  }

  loading.value = true

  try {
    const formData = new FormData()
    if (merchant.value) formData.append('merchant_name', merchant.value)
    if (amount.value) formData.append('total_amount', amount.value)
    if (date.value) formData.append('receipt_date', date.value)
    if (imageFile.value) formData.append('receipt_image', imageFile.value)

    await axios.post(`${appStore.apiUrl}/api/receipts`, formData, {
      headers: {
        'Content-Type': 'multipart/form-data',
        'Authorization': `Bearer ${authStore.token}`
      }
    })

    $q.notify({
      color: 'positive',
      message: 'Expense saved successfully'
    })

    // Reset form
    merchant.value = ''
    amount.value = ''
    date.value = ''
    clearImage()

  } catch (error) {
    console.error('Error saving expense', error)
    $q.notify({
      color: 'negative',
      message: 'Failed to save expense'
    })
  } finally {
    loading.value = false
  }
}
</script>

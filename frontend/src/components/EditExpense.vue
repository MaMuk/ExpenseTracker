<template>
  <q-card style="width: 100vw; height: 100vh; max-width: 100vw; max-height: 100vh;" class="column no-wrap">
    <!-- Navigation Bar -->
    <q-bar style="height: 50px;" class="bg-primary text-white">
      <q-btn flat dense icon="close" v-close-popup />
      <q-space />
      <div class="text-subtitle2" style="padding-right: 10px;">
        Receipt {{ currentIndex + 1 }} of {{ totalReceipts }}
      </div>
      <q-btn color="white" text-color="primary" icon="arrow_back" @click="previousReceipt" :disable="!hasPrevious" />
      <q-btn color="white" text-color="primary" icon="arrow_forward" @click="nextReceipt" :disable="!hasNext" />
    </q-bar>

    <div class="col scroll">
      <q-card-section>
        <!-- Form -->
        <q-form @submit="onSave" class="q-gutter-md">
          <q-input
            v-model="form.merchant"
            label="Merchant"
            outlined
            dense
          />

          <q-input
            v-model="form.total_amount"
            label="Amount"
            type="number"
            step="0.01"
            outlined
            dense
          />

          <q-input
            v-model="form.receipt_date"
            label="Date"
            type="date"
            outlined
            dense
            stack-label
          />

          <q-select
            v-model="form.status"
            :options="statusOptions"
            label="Status"
            outlined
            dense
            emit-value
            map-options
            clearable
          />

          <q-checkbox
            v-model="manuallyChecked"
            label="Manually Checked"
          />

          <div class="row q-gutter-sm">
            <q-btn label="Save" type="submit" color="primary" :loading="saving" />
            <q-btn label="Cancel" flat @click="onCancel" />
          </div>
        </q-form>
      </q-card-section>

      <q-separator />

      <!-- Receipt Image -->
      <q-card-section>
        <div class="q-mb-md">
          <q-btn
            label="Process Receipt"
            color="secondary"
            icon="auto_awesome"
            @click="processReceipt"
            :disable="!currentReceipt.filename"
          />
        </div>

        <div v-if="imageUrl" class="flex flex-center cursor-pointer" @click="openImageInNativeViewer">
          <q-img
            :src="imageUrl"
            style="max-width: 100%; max-height: 500px"
            fit="contain"
            :loading="loadingImage"
          />
        </div>
        <div v-else class="text-center text-grey">
          No receipt image available
        </div>
      </q-card-section>
    </div>

    <!-- Image Viewer Dialog -->
    <q-dialog v-model="imageViewerDialog" maximized>
      <q-card class="bg-black column no-wrap">
        <q-bar style="height: 50px;" class="bg-primary text-white">
          <q-btn flat dense icon="close" v-close-popup />
          <q-space />
          <q-btn 
            v-if="canShowOcrOverlay" 
            flat 
            dense 
            :icon="showOcrOverlay ? 'visibility_off' : 'visibility'" 
            @click="showOcrOverlay = !showOcrOverlay"
          >
            <q-tooltip>{{ showOcrOverlay ? 'Hide' : 'Show' }} OCR Text</q-tooltip>
          </q-btn>
        </q-bar>
        <q-card-section 
          class="col scroll" 
          style="overflow: auto;"
        >
          <div style="min-height: 100%; display: flex; justify-content: center; align-items: flex-start; padding: 20px;">
            <div style="position: relative;">
              <img 
                :src="imageUrl" 
                style="width: 100%; height: auto; object-fit: contain;" 
                @load="onImgLoad"
              />
              <div 
                v-if="showOcrOverlay && ocrTextBoxes.length > 0" 
                style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; pointer-events: none;"
              >
                <div 
                  v-for="(box, idx) in ocrTextBoxes" 
                  :key="idx"
                  :style="{
                    position: 'absolute',
                    left: `${(box.centerX / imgNaturalWidth) * 100}%`,
                    top: `${(box.centerY / imgNaturalHeight) * 100}%`,
                    transform: 'translate(-50%, -50%)',
                    padding: '2px 4px',
                    backgroundColor: 'rgba(100, 120, 150, 0.4)',
                    border: '2px solid rgba(80, 100, 130, 0.9)',
                    borderRadius: '3px',
                    fontSize: ocrFontSize,
                    color: 'white',
                    textShadow: '1px 1px 2px black',
                    whiteSpace: 'nowrap',
                    pointerEvents: 'auto',
                    userSelect: 'text'
                  }"
                >
                  {{ box.text }}
                </div>
              </div>
            </div>
          </div>
        </q-card-section>
      </q-card>
    </q-dialog>
  </q-card>
</template>

<script setup>
import { ref, computed, watch } from 'vue'
import { useQuasar } from 'quasar'
import { useAuthStore } from '../stores/auth'
import { useAppStore } from '../stores/app'
import axios from 'axios'

const props = defineProps({
  receipt: {
    type: Object,
    required: true
  },
  receipts: {
    type: Array,
    required: true
  },
  currentIndex: {
    type: Number,
    required: true
  }
})

const emit = defineEmits(['update:receipt', 'navigate', 'save', 'cancel'])

const $q = useQuasar()
const authStore = useAuthStore()
const appStore = useAppStore()

const currentReceipt = ref({ ...props.receipt })

function formatDateForInput(dateString) {
  if (!dateString) return ''
  return dateString.split('T')[0].split(' ')[0]
}

const form = ref({
  merchant: currentReceipt.value.merchant || '',
  total_amount: currentReceipt.value.total_amount ? (currentReceipt.value.total_amount / 100).toFixed(2) : '',
  receipt_date: formatDateForInput(currentReceipt.value.receipt_date),
  status: currentReceipt.value.status || null
})

const statusOptions = [
  { label: 'Unprocessed', value: 1 },
  { label: 'Processed', value: 2 },
  { label: 'Checked', value: 3 },
  { label: 'Error', value: -1 }
]
const manuallyChecked = ref(currentReceipt.value.status === 3)
const saving = ref(false)
const imageUrl = ref(null)
const loadingImage = ref(false)
const isLoadingReceipt = ref(false) // Flag to prevent watch from triggering during navigation
const imageViewerDialog = ref(false)
const imgNaturalWidth = ref(0)
const imgNaturalHeight = ref(0)
const imgRenderedWidth = ref(0)
const imgRenderedHeight = ref(0)
const showOcrOverlay = ref(false)
const ocrData = ref(null)

const canShowOcrOverlay = computed(() => {
  return currentReceipt.value.status === 2 && ocrData.value && ocrData.value.data
})

const ocrFontSize = computed(() => {
  if (imgRenderedHeight.value === 0) return '14px'
  return `${imgRenderedHeight.value * 0.015}px`
})

const ocrTextBoxes = computed(() => {
  if (!ocrData.value || !ocrData.value.data || imgNaturalWidth.value === 0) return []

  let maxOcrX = 0
  let maxOcrY = 0
  ocrData.value.data.forEach(item => {
    if (item.box && item.box.length === 4) {
      item.box.forEach(point => {
        maxOcrX = Math.max(maxOcrX, point[0])
        maxOcrY = Math.max(maxOcrY, point[1])
      })
    }
  })

  const scaleX = maxOcrX > 0 ? imgNaturalWidth.value / maxOcrX : 1
  const scaleY = maxOcrY > 0 ? imgNaturalHeight.value / maxOcrY : 1

  return ocrData.value.data.map(item => {
    if (!item.box || item.box.length !== 4) return null

    const scaledBox = item.box.map(point => [
      point[0] * scaleX,
      point[1] * scaleY
    ])

    const centerX = scaledBox.reduce((sum, p) => sum + p[0], 0) / 4
    const centerY = scaledBox.reduce((sum, p) => sum + p[1], 0) / 4

    return {
      centerX,
      centerY,
      text: item.text
    }
  }).filter(box => box !== null)
})

const totalReceipts = computed(() => props.receipts.length)
const hasPrevious = computed(() => props.currentIndex > 0)
const hasNext = computed(() => props.currentIndex < props.receipts.length - 1)

watch(manuallyChecked, async (newValue) => {
  if (isLoadingReceipt.value) return
  
  try {
    const updateData = {
      merchant: currentReceipt.value.merchant,
      total_amount: currentReceipt.value.total_amount,
      receipt_date: currentReceipt.value.receipt_date,
      status: newValue ? 3 : 2 // Set to Checked (3) or Processed (2)
    }

    const response = await axios.put(
      `${appStore.apiUrl}/api/receipts/${currentReceipt.value.id}`,
      updateData,
      {
        headers: {
          Authorization: `Bearer ${authStore.token}`
        }
      }
    )

    currentReceipt.value.status = response.data.status
    form.value.status = response.data.status
    
    $q.notify({
      color: 'positive',
      message: newValue ? 'Marked as checked' : 'Unmarked as checked',
      icon: 'check',
      timeout: 1000
    })

    emit('save', response.data)
  } catch (error) {
    console.error('Failed to update status', error)
    isLoadingReceipt.value = true
    manuallyChecked.value = !newValue
    isLoadingReceipt.value = false
    $q.notify({
      color: 'negative',
      message: 'Failed to update status',
      icon: 'report_problem'
    })
  }
})

watch(() => props.receipt, (newReceipt) => {
  isLoadingReceipt.value = true
  
  currentReceipt.value = { ...newReceipt }
  form.value = {
    merchant: newReceipt.merchant || '',
    total_amount: newReceipt.total_amount ? (newReceipt.total_amount / 100).toFixed(2) : '',
    receipt_date: formatDateForInput(newReceipt.receipt_date),
    status: newReceipt.status || null
  }
  manuallyChecked.value = newReceipt.status === 3
  loadReceiptImage()
  
  setTimeout(() => {
    isLoadingReceipt.value = false
  }, 100)
}, { immediate: true })

async function loadReceiptImage() {
  if (!currentReceipt.value.filename) {
    imageUrl.value = null
    return
  }

  loadingImage.value = true
  try {
    const response = await axios.get(`${appStore.apiUrl}/api/receipts/${currentReceipt.value.id}/image`, {
      responseType: 'blob',
      headers: {
        Authorization: `Bearer ${authStore.token}`
      }
    })
    imageUrl.value = URL.createObjectURL(response.data)
  } catch (error) {
    console.error('Failed to load image', error)
    imageUrl.value = null
  } finally {
    loadingImage.value = false
  }
}

function previousReceipt() {
  if (hasPrevious.value) {
    emit('navigate', props.currentIndex - 1)
  }
}

function nextReceipt() {
  if (hasNext.value) {
    emit('navigate', props.currentIndex + 1)
  }
}

function onImgLoad(event) {
  imgNaturalWidth.value = event.target.naturalWidth
  imgNaturalHeight.value = event.target.naturalHeight
  imgRenderedWidth.value = event.target.offsetWidth
  imgRenderedHeight.value = event.target.offsetHeight
}

async function openImageInNativeViewer() {
  if (!imageUrl.value) return

  if (currentReceipt.value.status === 2 && !ocrData.value) {
    try {
      const response = await axios.get(`${appStore.apiUrl}/api/receipts/${currentReceipt.value.id}`, {
        headers: {
          Authorization: `Bearer ${authStore.token}`
        }
      })
      ocrData.value = response.data.data
    } catch (error) {
      console.error('Failed to load OCR data', error)
    }
  }

  imageViewerDialog.value = true
}

async function onSave() {
  saving.value = true
  try {
    const updateData = {
      merchant: form.value.merchant,
      total_amount: form.value.total_amount ? Math.round(parseFloat(form.value.total_amount) * 100) : null,
      receipt_date: form.value.receipt_date,
      status: form.value.status || currentReceipt.value.status
    }

    const response = await axios.put(
      `${appStore.apiUrl}/api/receipts/${currentReceipt.value.id}`,
      updateData,
      {
        headers: {
          Authorization: `Bearer ${authStore.token}`
        }
      }
    )

    $q.notify({
      color: 'positive',
      message: 'Receipt updated successfully',
      icon: 'check'
    })

    emit('save', response.data)
  } catch (error) {
    console.error('Failed to save receipt', error)
    $q.notify({
      color: 'negative',
      message: 'Failed to save receipt',
      icon: 'report_problem'
    })
  } finally {
    saving.value = false
  }
}

function onCancel() {
  emit('cancel')
}

async function processReceipt() {
  if (!currentReceipt.value.filename) {
    $q.notify({
      color: 'warning',
      message: 'No receipt image to process',
      icon: 'warning'
    })
    return
  }

  const processingNotif = $q.notify({
    color: 'info',
    message: 'Processing receipt...',
    icon: 'hourglass_empty',
    spinner: true,
    timeout: 0
  })

  try {
    await axios.post(
      `${appStore.apiUrl}/api/receipts/${currentReceipt.value.id}/ocr`,
      {},
      {
        headers: {
          Authorization: `Bearer ${authStore.token}`
        }
      }
    )

    const response = await axios.get(
      `${appStore.apiUrl}/api/receipts/${currentReceipt.value.id}`,
      {
        headers: {
          Authorization: `Bearer ${authStore.token}`
        }
      }
    )

    currentReceipt.value = response.data
    form.value = {
      merchant: response.data.merchant || '',
      total_amount: response.data.total_amount ? (response.data.total_amount / 100).toFixed(2) : '',
      receipt_date: formatDateForInput(response.data.receipt_date),
      status: response.data.status || null
    }
    manuallyChecked.value = response.data.status === 3

    processingNotif()
    $q.notify({
      color: 'positive',
      message: 'Receipt processed successfully',
      icon: 'check'
    })

    emit('save', response.data)
  } catch (error) {
    console.error('Failed to process receipt', error)
    processingNotif()
    $q.notify({
      color: 'negative',
      message: error.response?.data?.message || 'Failed to process receipt',
      icon: 'error'
    })
  }
}
</script>


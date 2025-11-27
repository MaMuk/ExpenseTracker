<template>
  <q-page class="q-pa-md">
    <div class="text-h4 q-mb-md">Process Expenses</div>

    <!-- Process All Button -->
    <div class="q-mb-md">
      <q-btn
        label="Process All"
        color="primary"
        icon="play_arrow"
        @click="processAll"
        :disable="receipts.length === 0 || isProcessingAll"
        :loading="isProcessingAll"
      />
      <span v-if="receipts.length > 0" class="q-ml-md text-grey">
        {{ receipts.length }} receipt(s) to process
      </span>
    </div>

    <!-- Receipts List -->
    <q-list bordered separator v-if="receipts.length > 0">
      <q-item
        v-for="receipt in receipts"
        :key="receipt.id"
        :class="getReceiptClass(receipt)"
      >
        <q-item-section>
          <q-item-label>{{ receipt.filename }}</q-item-label>
          <q-item-label caption v-if="receipt.error">
            Error: {{ receipt.error }}
          </q-item-label>
        </q-item-section>

        <q-item-section side>
          <div class="row q-gutter-sm">
            <q-btn
              flat
              dense
              round
              color="primary"
              icon="play_arrow"
              @click="processReceipt(receipt)"
              :disable="receipt.processing || receipt.processed"
              :loading="receipt.processing"
            >
              <q-tooltip>Process Receipt</q-tooltip>
            </q-btn>
            <q-btn
              flat
              dense
              round
              color="negative"
              icon="delete"
              @click="deleteReceipt(receipt)"
              :disable="receipt.processing || receipt.processed"
            >
              <q-tooltip>Delete Receipt</q-tooltip>
            </q-btn>
          </div>
        </q-item-section>
      </q-item>
    </q-list>

    <!-- Empty State -->
    <div v-else class="text-center text-grey q-pa-lg">
      <q-icon name="receipt_long" size="64px" class="q-mb-md" />
      <div class="text-h6">No receipts to process</div>
      <div class="text-body2">All receipts have been processed or there are no unprocessed receipts with files.</div>
    </div>
  </q-page>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useQuasar } from 'quasar'
import { useAuthStore } from '../stores/auth'
import { useAppStore } from '../stores/app'
import axios from 'axios'

const $q = useQuasar()
const authStore = useAuthStore()
const appStore = useAppStore()

const receipts = ref([])
const isProcessingAll = ref(false)

onMounted(() => {
  fetchReceipts()
})

async function fetchReceipts() {
  try {
    const params = {
      status: 1,
      has_filename: true,
    }
    const response = await axios.get(`${appStore.apiUrl}/api/receipts`, {
      params,
      headers: {
        Authorization: `Bearer ${authStore.token}`
      }
    })

    receipts.value = response.data.data
  } catch (error) {
    console.error('Failed to fetch receipts', error)
    $q.notify({
      color: 'negative',
      message: 'Failed to fetch receipts',
      icon: 'report_problem'
    })
  }
}

async function processReceipt(receipt) {
  receipt.processing = true
  receipt.error = null

  try {
    await axios.post(
      `${appStore.apiUrl}/api/receipts/${receipt.id}/ocr`,
      {},
      {
        headers: {
          Authorization: `Bearer ${authStore.token}`
        }
      }
    )

    // Success
    receipt.processed = true
    receipt.processing = false

    $q.notify({
      color: 'positive',
      message: `Successfully processed ${receipt.filename}`,
      icon: 'check'
    })
  } catch (error) {
    // Failure
    receipt.processing = false
    receipt.error = error.response?.data?.message || error.message || 'Unknown error'

    $q.notify({
      color: 'negative',
      message: `Failed to process ${receipt.filename}: ${receipt.error}`,
      icon: 'error'
    })
  }
}

async function processAll() {
  isProcessingAll.value = true

  // Process receipts sequentially
  for (const receipt of receipts.value) {
    if (!receipt.processed) {
      await processReceipt(receipt)
    }
  }

  isProcessingAll.value = false

  // Show summary
  const successCount = receipts.value.filter(r => r.processed).length
  const failCount = receipts.value.filter(r => r.error).length

  $q.notify({
    color: successCount > 0 ? 'positive' : 'negative',
    message: `Processing complete: ${successCount} succeeded, ${failCount} failed`,
    icon: 'info',
    timeout: 3000
  })
}

async function deleteReceipt(receipt) {
  $q.dialog({
    title: 'Confirm Delete',
    message: `Are you sure you want to delete ${receipt.filename}?`,
    cancel: true,
    persistent: true
  }).onOk(async () => {
    try {
      await axios.delete(`${appStore.apiUrl}/api/receipts/${receipt.id}`, {
        headers: {
          Authorization: `Bearer ${authStore.token}`
        }
      })

      // Remove from list
      receipts.value = receipts.value.filter(r => r.id !== receipt.id)

      $q.notify({
        color: 'positive',
        message: `Deleted ${receipt.filename}`,
        icon: 'check'
      })
    } catch (error) {
      console.error('Failed to delete receipt', error)
      $q.notify({
        color: 'negative',
        message: `Failed to delete ${receipt.filename}`,
        icon: 'error'
      })
    }
  })
}

function getReceiptClass(receipt) {
  if (receipt.processed) {
    return 'bg-green-1'
  } else if (receipt.error) {
    return 'bg-red-1'
  }
  return ''
}
</script>

<style scoped>
.bg-green-1 {
  background-color: #c8e6c9;
}

.bg-red-1 {
  background-color: #ffcdd2;
}
</style>
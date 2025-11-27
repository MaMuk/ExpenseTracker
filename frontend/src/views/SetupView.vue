<template>
  <q-page class="flex flex-center bg-grey-2">
    <q-card class="q-pa-md" style="width: 400px; max-width: 90vw">
      <q-card-section>
        <div class="text-h6 text-center">App Setup</div>
        <div class="text-subtitle2 text-center text-grey">Configure your backend connection</div>
      </q-card-section>

      <q-card-section>
        <q-input
          v-model="url"
          label="API Base URL"
          placeholder="https://api.example.com"
          outlined
          :rules="[val => !!val || 'URL is required']"
        >
          <template v-slot:prepend>
            <q-icon name="link" />
          </template>
        </q-input>
      </q-card-section>

      <q-card-section v-if="testStatus" :class="testStatusClass">
        <div class="row items-center justify-center">
          <q-icon :name="testIcon" size="sm" class="q-mr-sm" />
          <span>{{ testMessage }}</span>
        </div>
      </q-card-section>

      <q-card-actions align="center" class="q-gutter-md">
        <q-btn
          label="Test Connection"
          color="secondary"
          outline
          @click="testConnection"
          :loading="testing"
        />
        <q-btn
          label="Save & Continue"
          color="primary"
          @click="saveConfig"
          :disable="!canSave"
        />
        <q-btn
          v-if="appStore.apiUrl"
          label="Cancel"
          color="grey"
          outline 
          @click="cancel"
        />
      </q-card-actions>
    </q-card>
  </q-page>
</template>

<script setup>
import { ref, computed } from 'vue'
import { useRouter } from 'vue-router'
import { useAppStore } from '../stores/app'
import axios from 'axios'
import { useQuasar } from 'quasar'

const router = useRouter()
const appStore = useAppStore()
const $q = useQuasar()

const url = ref(appStore.apiUrl || '')
const testing = ref(false)
const testSuccess = ref(false)
const testMessage = ref('')

const canSave = computed(() => testSuccess.value && url.value)

const testStatus = computed(() => !!testMessage.value)
const testStatusClass = computed(() => testSuccess.value ? 'text-positive' : 'text-negative')
const testIcon = computed(() => testSuccess.value ? 'check_circle' : 'error')

async function testConnection() {
  if (!url.value) return
  
  testing.value = true
  testMessage.value = ''
  testSuccess.value = false

  const baseUrl = url.value.replace(/\/$/, '')

  try {
    await axios.get(`${baseUrl}/api/ping`, { timeout: 5000 })
    
    testSuccess.value = true
    testMessage.value = 'Connection successful!'
  } catch (error) {
    console.error(error)
    testSuccess.value = false
    testMessage.value = `Connection failed: ${error.message}`
  } finally {
    testing.value = false
  }
}

function saveConfig() {
  if (!canSave.value) return
  
  const baseUrl = url.value.replace(/\/$/, '')
  appStore.setApiUrl(baseUrl)
  
  $q.notify({
    type: 'positive',
    message: 'Configuration saved'
  })
  
  router.push('/login')
}

function cancel() {
  router.push('/login')
}
</script>

<template>
  <q-page class="flex flex-center bg-grey-2">
    <q-card class="q-pa-md" style="width: 400px; max-width: 90vw">
      <q-card-section>
        <div class="text-h6 text-center">Login</div>
      </q-card-section>

      <q-form @submit="onSubmit">
        <q-card-section>
          <q-input
            v-model="email"
            label="Email"
            type="email"
            outlined
            class="q-mb-md"
            :rules="[val => !!val || 'Email is required']"
          >
            <template v-slot:prepend>
              <q-icon name="email" />
            </template>
          </q-input>

          <q-input
            v-model="password"
            label="Password"
            type="password"
            outlined
            :rules="[val => !!val || 'Password is required']"
          >
            <template v-slot:prepend>
              <q-icon name="lock" />
            </template>
          </q-input>
        </q-card-section>

        <q-card-section v-if="error" class="text-negative text-center">
          {{ error }}
        </q-card-section>

        <q-card-actions align="center">
          <q-btn
            label="Login"
            type="submit"
            color="primary"
            class="full-width"
            :loading="loading"
          />
        </q-card-actions>
      </q-form>
      
      <q-card-section class="text-center">
        <q-btn flat label="Back to Setup" color="grey" to="/setup" size="sm" />
      </q-card-section>
    </q-card>
  </q-page>
</template>

<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { useAppStore } from '../stores/app'
import axios from 'axios'

const router = useRouter()
const authStore = useAuthStore()
const appStore = useAppStore()

const email = ref('')
const password = ref('')
const loading = ref(false)
const error = ref('')

async function onSubmit() {
  loading.value = true
  error.value = ''

  try {
    const response = await axios.post(`${appStore.apiUrl}/api/login`, {
      email: email.value,
      password: password.value
    })
    const data = response.data
    const token = data.token || data.access_token
    const user = data.user

    if (!token) {
      throw new Error('No access token received from server')
    }

    authStore.setToken(token)
    if (user) {
      authStore.setUser(user)
    }

    router.push('/')
  } catch (err) {
    console.error(err)
    if (err.response && err.response.data && err.response.data.message) {
      error.value = err.response.data.message
    } else {
      error.value = 'Login failed. Please check your credentials.'
    }
  } finally {
    loading.value = false
  }
}
</script>

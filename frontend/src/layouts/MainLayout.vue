<template>
  <q-layout view="hHh lpR fFf">
    <q-header elevated class="bg-primary text-white">

        <q-tabs align="left">
          <q-route-tab label="Expenses" icon="receipt" to="/" />
          <q-route-tab label="Add Expense" icon="add" to="/add-expense" />
          <q-route-tab label="Process Expenses" icon="auto_awesome" to="/process-expenses" />
          <q-space />
          <q-tab label="Logout" icon="logout" @click="logout" />
        </q-tabs>

    </q-header>

    <q-page-container>
      <router-view />
    </q-page-container>
  </q-layout>
</template>

<script setup>
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { onMounted } from 'vue'

const router = useRouter()
const authStore = useAuthStore()

onMounted(() => {
  console.debug('MainLayout mounted')
})

function logout() {
  authStore.logout()
  router.push('/login')
}
</script>

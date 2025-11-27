<template>
  <q-page class="q-pa-md">
    <div class="text-h4 q-mb-md">Add Expense</div>

    <q-card>
      <q-tabs
        v-model="tab"
        dense
        class="text-grey"
        active-color="primary"
        indicator-color="primary"
        align="justify"
        narrow-indicator
      >
        <q-tab name="manual" label="Manual Entry" />
        <q-tab name="mass" label="Mass Upload" />
      </q-tabs>

      <q-separator />

      <q-tab-panels v-model="tab" animated>
        <q-tab-panel name="manual">
          <ManualEntry />
        </q-tab-panel>

        <q-tab-panel name="mass">
          <MassUpload />
        </q-tab-panel>
      </q-tab-panels>
    </q-card>
  </q-page>
</template>

<script setup>
import { ref } from 'vue'
import ManualEntry from '../components/ManualEntry.vue'
import MassUpload from '../components/MassUpload.vue'

const tab = ref('manual')
</script>
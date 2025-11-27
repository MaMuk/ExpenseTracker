<template>
  <q-page class="q-pa-md">
    <div class="text-h4 q-mb-md">Expenses</div>

    <q-table
      v-model:pagination="pagination"
      :rows="rows"
      :columns="columns"
      :loading="loading"
      :filter="filter"
      row-key="id"
      binary-state-sort
      @request="onRequest"
    >
      <template v-slot:top-left>
        <q-input dense debounce="300" v-model="filter" placeholder="Search Merchant">
          <template v-slot:append>
            <q-icon name="search" />
          </template>
        </q-input>
        <q-select
          v-model="statusFilter"
          :options="statusOptions"
          label="Status"
          dense
          emit-value
          map-options
          class="q-mr-md"
          style="min-width: 150px"
          clearable
        />
      </template>

      <template v-slot:top-right>
        <q-btn dense flat color="primary" label="Add Expense" icon="add" to="/add-expense" />
      </template>

      <template v-slot:body-cell-status="props">
        <q-td :props="props">
          <q-chip
            :color="getStatusColor(props.row.status)"
            text-color="white"
            dense
          >
            {{ getStatusLabel(props.row.status) }}
          </q-chip>
        </q-td>
      </template>

      <template v-slot:body-cell-actions="props">
        <q-td :props="props">
          <q-btn flat round color="primary" icon="edit" @click="editExpense(props.row)" />
          <q-btn flat round color="negative" icon="delete" @click="confirmDelete(props.row)" />
        </q-td>
      </template>
    </q-table>

    <!-- Edit Expense Dialog -->
    <q-dialog v-model="editDialog" maximized>
      <EditExpense
        v-if="currentEditReceipt"
        :receipt="currentEditReceipt"
        :receipts="rows"
        :current-index="currentEditIndex"
        @navigate="navigateToReceipt"
        @save="handleSave"
        @cancel="editDialog = false"
      />
    </q-dialog>
  </q-page>
</template>

<script setup>
import { ref, onMounted, computed, watch } from 'vue'
import { useAuthStore } from '../stores/auth'
import { useAppStore } from '../stores/app'
import { useQuasar } from 'quasar'
import axios from 'axios'
import EditExpense from '../components/EditExpense.vue'

const $q = useQuasar()
const authStore = useAuthStore()
const appStore = useAppStore()

const rows = ref([])
const loading = ref(false)
const filter = ref('')
const statusFilter = ref(null)
const statusOptions = [
  { label: 'Unprocessed', value: 1 },
  { label: 'Processed', value: 2 },
  { label: 'Checked', value: 3 },
  { label: 'Error', value: -1 }
]
const pagination = ref({
  sortBy: 'receipt_date',
  descending: true,
  page: 1,
  rowsPerPage: 10,
  rowsNumber: 10
})

const columns = [
  // { name: 'id', label: 'ID', field: 'id', sortable: true, align: 'left'},
  { name: 'merchant', label: 'Merchant', field: 'merchant', sortable: true, align: 'left' },
  { name: 'receipt_date', label: 'Date', field: row => formatDate(row.receipt_date), sortable: true, align: 'left' },
  { name: 'total_amount', label: 'Total', field: row => formatCurrency(row.total_amount), sortable: true, align: 'right' },
  { name: 'status', label: 'Status', field: 'status', sortable: true, align: 'center' },
  { name: 'actions', label: 'Actions', field: 'actions', align: 'center' }
]

const editDialog = ref(false)
const currentEditReceipt = ref(null)
const currentEditIndex = ref(-1)

function formatDate(dateString) {
  if (!dateString) return '-'
  return new Date(dateString).toLocaleDateString()
}

function formatCurrency(amount) {
  if (amount === null) return '-'
  return (amount / 100).toFixed(2)
}

function getStatusColor(status) {
  switch (status) {
    case 1: return 'warning' // Unprocessed
    case 2: return 'grey' // Processed
    case 3: return 'positive' // Checked
    case -1: return 'negative' // Error
    default: return 'grey'
  }
}

function getStatusLabel(status) {
  switch (status) {
    case 1: return 'Unprocessed'
    case 2: return 'Processed'
    case 3: return 'Checked'
    default: return 'Unknown'
  }
}

async function onRequest(props) {
  const { page, rowsPerPage, sortBy, descending } = props.pagination
  const filter = props.filter
  const status = statusFilter.value

  loading.value = true

  try {
    const params = {
      page: page,
      limit: rowsPerPage === 0 ? 1000 : rowsPerPage, // Handle 'All'
      sort: sortBy,
      order: descending ? 'desc' : 'asc',
    }

    if (filter) {
      params.merchant = filter
    }
    
    if (status !== null && status !== undefined) {
      params.status = status
    }

    const response = await axios.get(`${appStore.apiUrl}/api/receipts`, {
      params,
      headers: {
        Authorization: `Bearer ${authStore.token}`
      }
    })

    // Update rows
    rows.value = response.data.data

    // Update pagination
    pagination.value.page = response.data.current_page
    pagination.value.rowsPerPage = response.data.per_page
    pagination.value.rowsNumber = response.data.total
    pagination.value.sortBy = sortBy
    pagination.value.descending = descending

  } catch (error) {
    console.error(error)
    $q.notify({
      color: 'negative',
      message: 'Failed to load receipts',
      icon: 'report_problem'
    })
  } finally {
    loading.value = false
  }
}

function editExpense(row) {
  const index = rows.value.findIndex(r => r.id === row.id)
  currentEditReceipt.value = row
  currentEditIndex.value = index
  editDialog.value = true
}

function navigateToReceipt(newIndex) {
  if (newIndex >= 0 && newIndex < rows.value.length) {
    currentEditIndex.value = newIndex
    currentEditReceipt.value = rows.value[newIndex]
  }
}

function handleSave(updatedReceipt) {
  // Update the receipt in the rows array
  const index = rows.value.findIndex(r => r.id === updatedReceipt.id)
  if (index !== -1) {
    rows.value[index] = updatedReceipt
  }
  // Optionally close the dialog or keep it open for further editing
  // editDialog.value = false
}

function confirmDelete(row) {
  $q.dialog({
    title: 'Confirm',
    message: 'Are you sure you want to delete this receipt?',
    cancel: true,
    persistent: true
  }).onOk(() => {
    deleteReceipt(row)
  })
}

async function deleteReceipt(row) {
  try {
    await axios.delete(`${appStore.apiUrl}/api/receipts/${row.id}`, {
      headers: {
        Authorization: `Bearer ${authStore.token}`
      }
    })
    $q.notify({
      color: 'positive',
      message: 'Receipt deleted',
      icon: 'check'
    })
    // Refresh table
    onRequest({ pagination: pagination.value, filter: filter.value })
  } catch (error) {
    console.error(error)
    $q.notify({
      color: 'negative',
      message: 'Failed to delete receipt',
      icon: 'report_problem'
    })
  }
}

onMounted(() => {
  onRequest({
    pagination: pagination.value,
    filter: undefined
  })
  
  // Watch for status filter changes
  watch(statusFilter, () => {
    onRequest({
      pagination: pagination.value,
      filter: filter.value
    })
  })
})
</script>

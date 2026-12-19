<template>
  <div
    v-if="isOpen"
    class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-75 p-4 overflow-y-auto"
    role="dialog"
    aria-modal="true"
    aria-labelledby="reminder-modal-title"
    @keydown.esc="closeModal"
  >
    <div class="card-elevated max-w-xl w-full bg-white relative my-8">
      <!-- Modal Header -->
      <div class="border-b-[3px] border-black pb-3 mb-5 flex justify-between items-center">
        <div>
          <span class="font-mono text-xs uppercase bg-black text-white px-2 py-0.5">
            PENGINGAT: {{ reminders.length }}/3 AKTIF
          </span>
          <h2 id="reminder-modal-title" class="font-headline text-2xl uppercase tracking-tight text-black mt-1">
            {{ bill?.nama_tagihan || 'JADWAL PENGINGAT' }}
          </h2>
        </div>
        <button
          @click="closeModal"
          type="button"
          class="font-mono text-xl font-bold px-3 py-1 hover:bg-black hover:text-white border-[2px] border-black"
          aria-label="Tutup"
        >
          X
        </button>
      </div>

      <!-- Error Alert -->
      <div
        v-if="errorMessage"
        class="border-[3px] border-raw-error bg-white p-3 mb-5 flex items-start space-x-2"
      >
        <span class="font-mono font-bold text-raw-error text-lg" aria-hidden="true">[!]</span>
        <div class="font-mono text-xs text-raw-error leading-relaxed">
          {{ errorMessage }}
        </div>
      </div>

      <!-- Existing Reminders List -->
      <div class="mb-6">
        <h3 class="font-mono text-xs font-bold uppercase tracking-wider text-black mb-2">
          DAFTAR JADWAL PENGINGAT
        </h3>

        <div v-if="loading" class="border-[2px] border-black bg-raw-sunken p-4 font-mono text-xs text-center">
          MEMUAT PENGINGAT...
        </div>

        <div
          v-else-if="reminders.length === 0"
          class="border-[2px] border-black bg-raw-sunken p-4 font-mono text-xs text-gray-700 text-center"
        >
          Belum ada jadwal pengingat untuk tagihan ini.
        </div>

        <ul v-else class="space-y-2">
          <li
            v-for="item in reminders"
            :key="item.id"
            class="border-[2px] border-black p-3 flex items-center justify-between gap-3 bg-white"
          >
            <div>
              <div class="flex items-center space-x-2">
                <span class="bg-black text-white font-mono text-xs font-bold px-2 py-0.5">
                  H-{{ item.remind_days_before }}
                </span>
                <span class="font-mono text-xs font-bold text-black">
                  {{ formatDate(item.remind_date) }}
                </span>
              </div>
              <p v-if="item.note" class="font-body text-xs text-gray-700 mt-1">
                {{ item.note }}
              </p>
            </div>
            <button
              @click="$emit('delete', item.id)"
              :disabled="actionLoading"
              type="button"
              class="btn-destructive btn-sm"
            >
              HAPUS
            </button>
          </li>
        </ul>
      </div>

      <!-- Add Reminder Form -->
      <form @submit.prevent="handleSubmit" class="space-y-4 pt-4 border-t-[3px] border-black">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
          <div>
            <label class="label-raw" for="remind_days_before">
              HARI (H-) *
            </label>
            <input
              id="remind_days_before"
              v-model.number="form.remind_days_before"
              type="number"
              min="1"
              max="30"
              required
              placeholder="3"
              class="input-raw"
            />
          </div>

          <div class="sm:col-span-2">
            <label class="label-raw" for="reminder_note">
              CATATAN PENGINGAT
            </label>
            <input
              id="reminder_note"
              v-model="form.note"
              type="text"
              maxlength="255"
              placeholder="OPSIONAL: SIAPKAN SALDO..."
              class="input-raw"
            />
          </div>
        </div>

        <div class="flex justify-end space-x-3 pt-2">
          <button
            type="button"
            @click="closeModal"
            :disabled="actionLoading"
            class="btn-secondary btn-md"
          >
            TUTUP
          </button>
          <button
            type="submit"
            :disabled="actionLoading"
            class="btn-primary btn-md"
          >
            {{ actionLoading ? 'MENYIMPAN...' : '+ TAMBAH PENGINGAT' }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { reactive, watch } from 'vue'

const props = defineProps({
  isOpen: {
    type: Boolean,
    default: false,
  },
  bill: {
    type: Object,
    default: null,
  },
  reminders: {
    type: Array,
    default: () => [],
  },
  loading: {
    type: Boolean,
    default: false,
  },
  actionLoading: {
    type: Boolean,
    default: false,
  },
  errorMessage: {
    type: String,
    default: null,
  },
})

const emit = defineEmits(['create', 'delete', 'close'])

const form = reactive({
  remind_days_before: 3,
  note: '',
})

watch(
  () => props.isOpen,
  (open) => {
    if (open) {
      form.remind_days_before = 3
      form.note = ''
    }
  }
)

const formatDate = (dateString) => {
  if (!dateString) return '-'
  const d = new Date(dateString)
  if (isNaN(d.getTime())) return dateString
  return d.toLocaleDateString('id-ID', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
  })
}

const closeModal = () => {
  if (!props.actionLoading) {
    emit('close')
  }
}

const handleSubmit = () => {
  emit('create', {
    remind_days_before: Number(form.remind_days_before),
    note: form.note.trim() || null,
  })
}
</script>

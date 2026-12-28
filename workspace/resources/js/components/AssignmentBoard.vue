<script setup>
import { ref } from 'vue'

const tasks = ref([])
const agentId = ref('')
const message = ref('')

async function claim(taskId) {
  const res = await fetch(`/api/tasks/${taskId}/claim`, { method: 'POST' })
  const data = await res.json()
  message.value = data.ok ? 'Claimed' : (data.error || 'failed')
}
</script>

<template>
  <section class="board">
    <h1>Assignment board</h1>
    <input v-model="agentId" placeholder="Agent id" />
    <p>{{ message }}</p>
    <ul>
      <li v-for="t in tasks" :key="t.id">
        {{ t.title }}
        <button @click="claim(t.id)">Claim</button>
      </li>
    </ul>
  </section>
</template>

<script setup>
import { ref } from 'vue'

const tasks = ref([])
const agentId = ref('')
const message = ref('')
const requestIds = new Map()

function requestId(taskId) {
  if (!requestIds.has(taskId)) requestIds.set(taskId, `${agentId.value || 'anon'}-${taskId}-${Date.now()}`)
  return requestIds.get(taskId)
}

async function claim(taskId) {
  const res = await fetch(`/api/tasks/${taskId}/claim`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-Request-Id': requestId(taskId) },
    body: JSON.stringify({ agent_id: agentId.value }),
  })
  const data = await res.json()
  if (data.ok) message.value = 'Claimed'
  else if (data.error === 'task_not_available') message.value = 'Conflict: task already claimed'
  else message.value = data.error || 'failed'
}
</script>

<template>
  <section class="board">
    <h1>Assignment board</h1>
    <input v-model="agentId" placeholder="Agent id" />
    <p role="status">{{ message }}</p>
    <ul>
      <li v-for="t in tasks" :key="t.id">
        {{ t.title }}
        <button @click="claim(t.id)">Claim</button>
      </li>
    </ul>
  </section>
</template>

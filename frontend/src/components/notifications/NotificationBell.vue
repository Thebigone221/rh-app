<script setup lang="ts">
import { ref, onMounted, onUnmounted, computed, type Component } from 'vue'
import { useRouter } from 'vue-router'
import { useNotificationsStore, type NotificationItem } from '@/stores/notifications'
import { useEcho } from '@/services/echo'
import { useAuthStore } from '@/stores/auth'
import {
  Bell, CalendarCheck, CalendarX, Calendar, MessageSquare, ClipboardCheck, FileText,
  CheckCheck,
} from '@lucide/vue'

const store = useNotificationsStore()
const router = useRouter()
const auth = useAuthStore()
const open = ref(false)
const dropdownRef = ref<HTMLElement | null>(null)

const typeConfig: Record<string, { icon: Component; badge: string }> = {
  conge_approuve: { icon: CalendarCheck, badge: 'badge-success' },
  conge_refuse: { icon: CalendarX, badge: 'badge-danger' },
  conge_soumis: { icon: Calendar, badge: 'badge-primary' },
  conge_fin: { icon: Calendar, badge: 'badge-primary' },
  communication: { icon: MessageSquare, badge: 'badge-neutral' },
  evaluation: { icon: ClipboardCheck, badge: 'badge-primary' },
  bulletin: { icon: FileText, badge: 'badge-neutral' },
}

function cfg(type: string | undefined) {
  if (!type) return { icon: Bell, badge: 'badge-primary' }
  if (typeConfig[type]) return typeConfig[type]
  const matched = Object.keys(typeConfig).find(k => type.startsWith(k))
  if (matched) return typeConfig[matched]
  return { icon: Bell, badge: 'badge-primary' }
}

const displayList = computed(() => store.list.slice(0, 10))

function isToday(d: Date): boolean {
  const now = new Date()
  return d.getFullYear() === now.getFullYear()
    && d.getMonth() === now.getMonth()
    && d.getDate() === now.getDate()
}

function isThisWeek(d: Date): boolean {
  const now = new Date()
  const today = new Date(now.getFullYear(), now.getMonth(), now.getDate())
  const monday = new Date(today)
  monday.setDate(monday.getDate() - ((monday.getDay() + 6) % 7))
  const dDay = new Date(d.getFullYear(), d.getMonth(), d.getDate())
  return dDay >= monday && !isToday(d)
}

type GroupLabel = 'today' | 'week' | 'older'

function groupKey(dateStr: string): GroupLabel {
  const d = new Date(dateStr)
  if (isToday(d)) return 'today'
  if (isThisWeek(d)) return 'week'
  return 'older'
}

const groupLabels: Record<GroupLabel, string> = {
  today: "AUJOURD'HUI",
  week: 'CETTE SEMAINE',
  older: 'PLUS ANCIEN',
}

const grouped = computed(() => {
  const groups: { label: string; items: NotificationItem[] }[] = []
  let current: GroupLabel | null = null
  for (const n of displayList.value) {
    const g = groupKey(n.created_at)
    if (g !== current) {
      groups.push({ label: groupLabels[g], items: [] })
      current = g
    }
    groups.at(-1)!.items.push(n)
  }
  return groups
})

function timeAgo(dateStr: string): string {
  const diff = Date.now() - new Date(dateStr).getTime()
  const mins = Math.floor(diff / 60000)
  if (mins < 1) return "à l'instant"
  if (mins < 60) return `il y a ${mins} min`
  const hours = Math.floor(mins / 60)
  if (hours < 24) return `il y a ${hours}h`
  const days = Math.floor(hours / 24)
  if (days < 7) return `il y a ${days}j`
  return new Date(dateStr).toLocaleDateString('fr-FR', { day: 'numeric', month: 'short' })
}

async function handleClick(n: NotificationItem) {
  const url = n.data?.url
  if (url) {
    if (!n.read_at) {
      await store.markAsRead(n.id)
    }
    open.value = false
    router.push(url)
  }
}

async function handleMarkAllRead() {
  await store.markAllAsRead()
}

function onClickAway(e: MouseEvent) {
  if (!open.value) return
  if (dropdownRef.value && !dropdownRef.value.contains(e.target as Node)) {
    open.value = false
  }
}

let echoCleanup: (() => void) | null = null

onMounted(async () => {
  document.addEventListener('click', onClickAway)
  if (auth.user?.id) {
    const userId = auth.user.id
    store.fetchUnreadCount()
    const echo = useEcho()
    if (echo) {
      const channel = echo.private(`App.Models.User.${userId}`)
      channel.notification((notification: Parameters<typeof store.addFromBroadcast>[0]) => {
        store.addFromBroadcast(notification)
      })
      echoCleanup = () => { echo!.leaveChannel(`App.Models.User.${userId}`) }
    }
  }
})

onUnmounted(() => {
  document.removeEventListener('click', onClickAway)
  if (echoCleanup) echoCleanup()
})
</script>

<template>
  <div ref="dropdownRef" class="notif-bell-wrapper">
    <button class="notif-bell-btn" @click="open = !open" title="Notifications">
      <Bell :size="20" />
      <span v-if="store.unreadCount > 0" class="notif-badge">{{ store.unreadCount > 99 ? '99+' : store.unreadCount }}</span>
    </button>

    <Teleport to="body">
      <Transition name="dropdown">
        <div v-if="open" class="notif-dropdown">
          <div class="notif-dropdown-header">
            <span class="notif-dropdown-title">Notifications</span>
            <button
              v-if="store.unreadCount > 0"
              class="notif-mark-all-header"
              @click="handleMarkAllRead"
            >
              <CheckCheck :size="14" />
              Tout marquer comme lu
            </button>
          </div>

          <div class="notif-dropdown-body">
            <div v-if="displayList.length === 0" class="notif-empty">
              Aucune notification
            </div>

            <div v-for="(group, gi) in grouped" :key="gi" class="notif-group">
              <div class="notif-group-label">{{ group.label }}</div>
              <div
                v-for="n in group.items"
                :key="n.id"
                class="notif-item"
                :class="{ unread: !n.read_at }"
                @click="handleClick(n)"
              >
                <div class="notif-item-badge" :class="cfg(n.data?.type)!.badge">
                  <component :is="cfg(n.data?.type)!.icon" :size="18" />
                </div>
                <div class="notif-content">
                  <p class="notif-title-line">{{ n.data?.title }}</p>
                  <p class="notif-preview">{{ n.data?.message }}</p>
                  <span class="notif-time">{{ timeAgo(n.created_at) }}</span>
                </div>
                <div v-if="!n.read_at" class="notif-item-dot" />
              </div>
            </div>
          </div>

          <div class="notif-dropdown-footer">
            <router-link to="/notifications" class="see-all-link" @click="open = false">
              Voir toutes les notifications
            </router-link>
          </div>
        </div>
      </Transition>
    </Teleport>
  </div>
</template>

<style scoped>
.notif-bell-wrapper {
  position: relative;
}

.notif-bell-btn {
  position: relative;
  background: none;
  border: none;
  cursor: pointer;
  color: var(--text-muted);
  padding: 6px;
  border-radius: var(--radius-md);
  display: flex;
  align-items: center;
  justify-content: center;
  transition: background var(--transition), color var(--transition);
}
.notif-bell-btn:hover {
  background: var(--gray-100);
  color: var(--text-primary);
}

.notif-badge {
  position: absolute;
  top: 0;
  right: 0;
  min-width: 16px;
  height: 16px;
  padding: 0 4px;
  font-size: 10px;
  font-weight: 700;
  line-height: 16px;
  text-align: center;
  border-radius: var(--radius-md);
  background: var(--danger);
  color: #fff;
  pointer-events: none;
  transform: translate(30%, -30%);
}

.notif-dropdown {
  position: fixed;
  top: 56px;
  right: 16px;
  width: 380px;
  max-height: 520px;
  background: var(--background-card);
  border-radius: var(--radius-lg);
  box-shadow: 0 8px 32px rgba(0, 0, 0, 0.15);
  border: 1px solid var(--gray-100);
  z-index: 9999;
  display: flex;
  flex-direction: column;
  overflow: hidden;
}

.notif-dropdown-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 14px 16px;
  border-bottom: 1px solid var(--gray-100);
}
.notif-dropdown-title {
  font-size: 15px;
  font-weight: 700;
  color: var(--text-primary);
}
.notif-mark-all-header {
  display: flex;
  align-items: center;
  gap: 4px;
  background: none;
  border: none;
  font-size: 12px;
  color: var(--primary);
  cursor: pointer;
  font-weight: 600;
  padding: 4px 8px;
  border-radius: var(--radius-sm);
  transition: background var(--transition);
}
.notif-mark-all-header:hover {
  background: var(--primary-surface);
}

.notif-dropdown-body {
  flex: 1;
  overflow-y: auto;
}

.notif-group {
  padding-top: 4px;
}

.notif-group-label {
  font-size: 11px;
  font-weight: 700;
  color: var(--text-muted);
  letter-spacing: 0.04em;
  padding: 10px 16px 6px;
  text-transform: uppercase;
}

.notif-empty {
  padding: 32px 16px;
  text-align: center;
  color: var(--text-muted);
  font-size: 14px;
}

.notif-item {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 12px 16px;
  cursor: pointer;
  transition: background var(--transition);
  position: relative;
  border-radius: var(--radius-sm);
  margin: 0 6px;
}
.notif-item:hover {
  background: var(--gray-50);
}
.notif-item.unread {
  background: var(--primary-surface);
}
.notif-item.unread:hover {
  background: var(--primary-hover-surface, var(--primary-surface));
}
.notif-item:last-child {
  margin-bottom: 6px;
}

.notif-item-badge {
  width: 40px;
  height: 40px;
  border-radius: var(--radius-lg);
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  color: #fff;
}
.notif-item-badge.badge-primary {
  background: var(--primary);
}
.notif-item-badge.badge-success {
  background: var(--success);
}
.notif-item-badge.badge-danger {
  background: var(--danger);
}
.notif-item-badge.badge-neutral {
  background: var(--gray-400);
}

.notif-content {
  flex: 1;
  min-width: 0;
  padding-right: 8px;
}
.notif-title-line {
  font-size: 13px;
  font-weight: 600;
  color: var(--text-primary);
  margin: 0 0 2px;
  line-height: 1.3;
}
.notif-item.unread .notif-title-line {
  font-weight: 700;
}
.notif-preview {
  font-size: 12px;
  color: var(--text-muted);
  margin: 0 0 4px;
  line-height: 1.4;
  display: -webkit-box;
  -webkit-line-clamp: 1;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
.notif-item.unread .notif-preview {
  font-weight: 500;
}
.notif-time {
  font-size: 11px;
  color: var(--text-muted);
}

.notif-item-dot {
  position: absolute;
  top: 14px;
  right: 14px;
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: var(--primary);
  flex-shrink: 0;
}

.notif-dropdown-footer {
  border-top: 1px solid var(--gray-100);
  padding: 10px 16px;
  text-align: center;
}
.see-all-link {
  font-size: 13px;
  font-weight: 600;
  color: var(--primary);
  text-decoration: none;
}
.see-all-link:hover {
  text-decoration: underline;
}

.dropdown-enter-active,
.dropdown-leave-active {
  transition: opacity 0.15s ease, transform 0.15s ease;
}
.dropdown-enter-from,
.dropdown-leave-to {
  opacity: 0;
  transform: translateY(-6px);
}
</style>

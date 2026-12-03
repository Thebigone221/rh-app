<script setup lang="ts">
import { ref, onMounted, computed, type Component } from 'vue'
import { useRouter } from 'vue-router'
import { useNotificationsStore, type NotificationItem } from '@/stores/notifications'
import { useEcho } from '@/services/echo'
import { useAuthStore } from '@/stores/auth'
import BaseCard from '@/components/ui/BaseCard.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import {
  Bell, CalendarCheck, CalendarX, Calendar, MessageSquare, ClipboardCheck, FileText,
  CheckCheck, ChevronDown,
} from '@lucide/vue'

const store = useNotificationsStore()
const router = useRouter()
const auth = useAuthStore()
const page = ref(1)
const perPage = 20

const paginated = computed(() => store.list.slice(0, page.value * perPage))
const hasMore = computed(() => paginated.value.length < store.list.length)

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
  for (const n of paginated.value) {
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
  if (mins < 1) return "À l'instant"
  if (mins < 60) return `Il y a ${mins} min`
  const hours = Math.floor(mins / 60)
  if (hours < 24) return `Il y a ${hours}h`
  const days = Math.floor(hours / 24)
  if (days < 7) return `Il y a ${days}j`
  return new Date(dateStr).toLocaleDateString('fr-FR', { dateStyle: 'long' })
}

async function handleClick(n: NotificationItem) {
  const url = n.data?.url
  if (url) {
    if (!n.read_at) {
      await store.markAsRead(n.id)
    }
    router.push(url)
  }
}

async function handleMarkAllRead() {
  await store.markAllAsRead()
}

function loadMore() {
  page.value++
}

onMounted(async () => {
  await store.fetchNotifications()
  store.fetchUnreadCount()
  if (auth.user?.id) {
    const echo = useEcho()
    if (echo) {
      const channel = echo.private(`App.Models.User.${auth.user.id}`)
      channel.notification((notification: NotificationItem) => {
        store.addFromBroadcast(notification)
      })
    }
  }
})
</script>

<template>
  <div class="notifications-page">
    <div class="page-header">
      <h1 class="page-title">Notifications</h1>
      <BaseButton v-if="store.unreadCount > 0" variant="primary" :disabled="false" @click="handleMarkAllRead">
        <CheckCheck :size="16" />
        Tout marquer comme lu
      </BaseButton>
    </div>

    <BaseCard class="notif-card">
      <div v-if="paginated.length === 0" class="empty-state">
        <Bell :size="48" class="empty-icon" />
        <p class="empty-text">Aucune notification pour le moment.</p>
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
            <component :is="cfg(n.data?.type)!.icon" :size="20" />
          </div>
          <div class="notif-content">
            <p class="notif-title-line">{{ n.data?.title }}</p>
            <p class="notif-preview">{{ n.data?.message }}</p>
            <span class="notif-time">{{ timeAgo(n.created_at) }}</span>
          </div>
          <div v-if="!n.read_at" class="notif-item-dot" />
        </div>
      </div>

      <div v-if="hasMore" class="load-more">
        <button class="load-more-btn" @click="loadMore">
          <ChevronDown :size="18" />
          Afficher plus
        </button>
      </div>
    </BaseCard>
  </div>
</template>

<style scoped>
.notifications-page {
  max-width: 720px;
  margin: 0 auto;
}
.page-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 24px;
}
.page-title {
  font-size: 22px;
  font-weight: 800;
  color: var(--text-primary);
  margin: 0;
}

.notif-card {
  padding: 0;
  overflow: hidden;
}

.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 48px 24px;
}
.empty-icon {
  color: var(--text-muted);
  margin-bottom: 12px;
  opacity: 0.5;
}
.empty-text {
  font-size: 15px;
  color: var(--text-muted);
  margin: 0;
}

.notif-group {
  padding-top: 4px;
}

.notif-group-label {
  font-size: 11px;
  font-weight: 700;
  color: var(--text-muted);
  letter-spacing: 0.04em;
  padding: 14px 20px 6px;
  text-transform: uppercase;
}

.notif-item {
  display: flex;
  align-items: flex-start;
  gap: 14px;
  padding: 14px 20px;
  cursor: pointer;
  transition: background var(--transition);
  position: relative;
  border-bottom: 1px solid var(--gray-100);
}
.notif-item:last-of-type {
  border-bottom: none;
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

.notif-item-badge {
  width: 44px;
  height: 44px;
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
  padding-right: 16px;
}
.notif-title-line {
  font-size: 14px;
  font-weight: 600;
  color: var(--text-primary);
  margin: 0 0 3px;
  line-height: 1.3;
}
.notif-item.unread .notif-title-line {
  font-weight: 700;
}
.notif-preview {
  font-size: 13px;
  color: var(--text-muted);
  margin: 0 0 6px;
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
  font-size: 12px;
  color: var(--text-muted);
}

.notif-item-dot {
  position: absolute;
  top: 18px;
  right: 20px;
  width: 10px;
  height: 10px;
  border-radius: 50%;
  background: var(--primary);
  flex-shrink: 0;
}

.load-more {
  display: flex;
  justify-content: center;
  padding: 16px;
}
.load-more-btn {
  display: flex;
  align-items: center;
  gap: 6px;
  background: none;
  border: none;
  font-size: 13px;
  font-weight: 600;
  color: var(--primary);
  cursor: pointer;
  padding: 8px 16px;
  border-radius: var(--radius-md);
}
.load-more-btn:hover {
  background: var(--primary-surface);
}
</style>

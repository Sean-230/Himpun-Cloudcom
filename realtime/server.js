// Realtime for Himpun: Supabase tells this server about database changes, this server tells open browsers (SSE).
// Run: npm start (from this folder), then open http://localhost:3000
import { createClient } from '@supabase/supabase-js'
import { createRelay } from './relay.js'

const {
  SUPABASE_URL,
  SUPABASE_SECRET_KEY,
  DB_SCHEMA = 'public',
  REALTIME_PORT = 3000,
  APP_PORT = 8000,
} = process.env

if (!SUPABASE_URL || !SUPABASE_SECRET_KEY) {
  console.error('Isi SUPABASE_URL dan SUPABASE_SECRET_KEY di file .env Himpun dulu.')
  process.exit(1)
}

// Same list as the enable_realtime_all_tables migration. Never add sessions or cache: they change on every
// page view, which would reload pages forever.
const TABLES = [
  'approvals', 'budget_entries', 'division_requests', 'divisions', 'documents', 'interns', 'jobdescs',
  'memberships', 'oprec_applicants', 'oprec_vacancies', 'organisations', 'proker_assignments',
  'proker_division_jobdescs', 'proker_divisions', 'proker_meetings', 'prokers', 'task_assignees', 'tasks',
  'terms', 'timeline_items', 'users',
]

const { server, broadcast } = createRelay({ appPort: Number(APP_PORT) })
const supabase = createClient(SUPABASE_URL, SUPABASE_SECRET_KEY)
const channel = supabase.channel('realtime-himpun')

for (const table of TABLES) {
  channel.on('postgres_changes', { event: '*', schema: DB_SCHEMA, table }, (payload) => {
    console.log(`📡 ${payload.eventType} di ${table}`)
    if (payload.errors) console.log('Errors:', payload.errors)
    broadcast(table)
  })
}

channel
  .on('system', {}, (message) => console.log('⚙️ ', message.status, message.message))
  .subscribe((status, error) => console.log('🔔 Supabase channel status:', status, error?.message ?? ''))

// Local machine only. On a server, put nginx in front (see docs/DEPLOY.md).
server.listen(Number(REALTIME_PORT), '127.0.0.1', () => {
  console.log(`Himpun realtime di http://localhost:${REALTIME_PORT}`)
})
